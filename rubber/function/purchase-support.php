<?php
// Purchase writes run on InnoDB. Call these helpers inside the invoice transaction.
function purchase_require(bool $valid, string $reason): void
{
    if (!$valid) throw new DomainException($reason);
}

function purchase_value(string $raw): float
{
    $value = str_replace(',', '', trim($raw));
    if ($value === '') return 0;
    purchase_require(is_numeric($value) && is_finite((float)$value) && (float)$value >= 0, 'Check the numeric fields.');
    return (float)$value;
}

function purchase_date(string $day): void
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $day);
    purchase_require($date && $date->format('Y-m-d') === $day, 'Enter a valid transaction date.');
}

function purchase_version(array $row): string
{
    ksort($row);
    foreach ($row as $key=>$value) {
        if ($value !== null) $row[$key] = (string)$value;
    }
    return hash('sha256', serialize($row));
}

function purchase_lock(mysqli $db, string $kind, int $id, string $loc): array
{
    purchase_require(!empty($_SESSION['user']) && ($_SESSION['type'] ?? '') === 'rubber' && $loc !== '', 'Please sign in again.');
    $table = $kind === 'WET' ? 'rubber_transaction' : 'bales_transaction';
    $stmt = $db->prepare("SELECT * FROM $table WHERE id=? AND loc=? FOR UPDATE");
    $stmt->bind_param('is', $id, $loc);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    purchase_require((bool)$row, 'Purchase unavailable for this location.');
    purchase_require(hash_equals(purchase_version($row), (string)($_POST['version'] ?? '')),
        'This invoice changed or was already saved. Reload it before continuing.');
    return $row;
}

function purchase_seller(mysqli $db, string $name, string $loc, int $id): array
{
    $stmt = $db->prepare('SELECT id,cash_advance,bales_cash_advance FROM rubber_seller
        WHERE loc=? AND name=? AND (?=0 OR id=?) LIMIT 2 FOR UPDATE');
    $stmt->bind_param('ssii', $loc, $name, $id, $id);
    $stmt->execute();
    $rows = $stmt->get_result();
    purchase_require($rows->num_rows === 1, 'Seller missing or ambiguous. Check the supplier ID and location.');
    return $rows->fetch_assoc();
}

function purchase_balance(mysqli $db, int $id, float $wet, float $bales): void
{
    $wet = round($wet, 2);
    $bales = round($bales, 2);
    purchase_require($wet >= 0 && $bales >= 0, 'The deduction exceeds the available advance.');
    $stmt = $db->prepare('UPDATE rubber_seller SET cash_advance=?, bales_cash_advance=? WHERE id=?');
    $stmt->bind_param('ddi', $wet, $bales, $id);
    $stmt->execute();
}

// Restore only the exact pools previously used. Historical bales splits were never stored.
function purchase_advances(mysqli $db, array $old, string $kind, string $name, string $loc, float $less): array
{
    $seller = purchase_seller($db, $name, $loc, (int)($_POST['seller_id'] ?? 0));
    $oldLess = round((float)($old['less'] ?? 0),2);
    $oldWet = $kind === 'WET' ? $oldLess : ($old['ejn_wet_debit'] ?? null);
    if ($oldLess > 0) {
        $previous = purchase_seller($db, $old['seller'], $loc, (int)($old['ejn_seller_id'] ?? 0));
        if ($previous['id'] === $seller['id'] && $oldLess === $less) {
            return [(int)$seller['id'], $oldWet];
        }
        purchase_require($oldWet !== null, 'Historical advance split unknown. Reconcile the previous deduction before changing it.');
        $previous['cash_advance'] += (float)$oldWet;
        $previous['bales_cash_advance'] += $oldLess - (float)$oldWet;
        if ($previous['id'] === $seller['id']) {
            $seller = $previous;
        } else {
            purchase_balance($db, $previous['id'], $previous['cash_advance'], $previous['bales_cash_advance']);
        }
    }
    $balesPart = $kind === 'BALES' ? min(round((float)$seller['bales_cash_advance'],2), $less) : 0;
    $wetPart = round($less - $balesPart, 2);
    if ($less > 0 || $oldLess > 0) {
        purchase_balance($db, $seller['id'], $seller['cash_advance'] - $wetPart, $seller['bales_cash_advance'] - $balesPart);
    }
    return [(int)$seller['id'], $wetPart];
}

function purchase_contract(mysqli $db, string $kind, string $loc, string $number, float $delta, string $name): void
{
    if ($number === '' || strcasecmp($number, 'SPOT') === 0 || abs($delta) < 0.0001) return;
    $stmt = $db->prepare('SELECT id,seller,balance,delivered,status FROM rubber_contract WHERE type=? AND loc=? AND contract_no=? FOR UPDATE');
    $stmt->bind_param('sss', $kind, $loc, $number);
    $stmt->execute();
    $rows = $stmt->get_result();
    purchase_require($rows->num_rows === 1, 'Contract missing or ambiguous.');
    $row = $rows->fetch_assoc();
    purchase_require(strcasecmp(trim($row['seller']), $name) === 0, 'Supplier does not match the contract.');
    if ($delta > 0) purchase_require(in_array($row['status'], ['PENDING','UPDATED'], true), 'Reload the contract before saving.');
    $balance = round($row['balance'] - $delta, 2);
    $delivered = round($row['delivered'] + $delta, 2);
    purchase_require($balance >= 0 && $delivered >= 0, 'Contract balance changed. Reload the purchase.');
    $status = $balance == 0 ? 'COMPLETED' : ($delivered == 0 ? 'PENDING' : 'UPDATED');
    $stmt = $db->prepare('UPDATE rubber_contract SET delivered=?, balance=?, status=? WHERE id=?');
    $stmt->bind_param('ddsi', $delivered, $balance, $status, $row['id']);
    $stmt->execute();
}

function purchase_error(Throwable $e): string
{
    if ($e instanceof DomainException) return $e->getMessage();
    error_log('Purchase rollback '.get_class($e).' code '.$e->getCode().' at '.basename($e->getFile()).':'.$e->getLine());
    return 'Purchase could not be saved. Reload the invoice and check its status.';
}

// The additive migration is staged separately. Keep older schemas readable during rollout.
function purchase_metadata(mysqli $db, string $kind, array $old, int $sellerId, ?float $wet): void
{
    if (!array_key_exists('ejn_seller_id', $old)) return;
    $table = $kind === 'WET' ? 'rubber_transaction' : 'bales_transaction';
    $stmt = $db->prepare("UPDATE $table SET ejn_seller_id=?,ejn_wet_debit=?,ejn_revision=ejn_revision+1 WHERE id=?");
    $stmt->bind_param('idi', $sellerId, $wet, $old['id']);
    $stmt->execute();
}
