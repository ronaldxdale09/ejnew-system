<?php
include 'db.php';

function ca_esc(string $value): string
{
    global $con;
    return mysqli_real_escape_string($con, $value);
}

function ca_wants_json(): bool
{
    return isset($_POST['ajax']) && (string) $_POST['ajax'] === '1';
}

function ca_safe_return(string $candidate, string $fallback): string
{
    $candidate = trim(str_replace('\\', '/', $candidate));
    if ($candidate === '') {
        return $fallback;
    }
    if (preg_match('#^https?://#i', $candidate)) {
        return $fallback;
    }
    if (preg_match('#^\.\./[a-zA-Z0-9_\-]+\.php(\?[a-zA-Z0-9_=&\-\.]+)?$#', $candidate)) {
        return $candidate;
    }
    if (preg_match('#^[a-zA-Z0-9_\-]+\.php(\?[a-zA-Z0-9_=&\-\.]+)?$#', $candidate)) {
        return '../' . $candidate;
    }

    return $fallback;
}

function ca_json_response(bool $success, string $message, array $extra = []): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message,
    ], $extra));
    exit;
}

function ca_fail(string $message, string $returnTo): void
{
    if (ca_wants_json()) {
        ca_json_response(false, $message);
    }

    $_SESSION['ca_error'] = $message;
    header('Location: ' . $returnTo);
    exit;
}

function ca_success(string $seller, array $balances, string $returnTo, string $type): void
{
    if (ca_wants_json()) {
        ca_json_response(true, 'Cash advance saved successfully.', [
            'seller' => $seller,
            'type' => $type,
            'wet_ca' => $balances['wet'],
            'bales_ca' => $balances['bales'],
            'available_total' => $balances['total'],
        ]);
    }

    $_SESSION['new'] = 'successful';
    header('Location: ' . $returnTo);
    exit;
}

if (isset($_POST['submit'])) {
    $loc = str_replace(' ', '', (string) ($_SESSION['loc'] ?? ''));
    if ($loc === '') {
        if (ca_wants_json()) {
            ca_json_response(false, 'Session expired. Please sign in again.');
        }
        http_response_code(403);
        exit('Session expired. Please sign in again.');
    }

    $returnTo = ca_safe_return($_POST['return_to'] ?? '', '../cash-advance.php');
    $date = trim((string) ($_POST['date'] ?? ''));
    $seller = trim((string) ($_POST['name'] ?? ''));
    $category = trim((string) ($_POST['ca_category'] ?? ''));
    $type = strtoupper(trim((string) ($_POST['type'] ?? '')));
    $amount = (float) str_replace(',', '', (string) ($_POST['ca_amount'] ?? '0'));

    if ($date === '' || $seller === '' || $category === '' || $amount <= 0) {
        ca_fail('Date, seller, category, and amount are required.', $returnTo);
    }

    if ($type !== 'WET' && $type !== 'BALES') {
        ca_fail('Invalid cash advance type.', $returnTo);
    }

    require_once __DIR__.'/purchase-support.php';
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        purchase_require(!empty($_SESSION['user']), 'Please sign in again.');
        $amount = round(purchase_value($_POST['ca_amount']), 2);
        purchase_require($amount > 0, 'Check the amount.');
        purchase_date($date);
        $con->begin_transaction();
        $row = purchase_seller($con, $seller, $loc, (int)($_POST['seller_id'] ?? 0));
        $id = (int)$row['id'];
        $wet = round((float)$row['cash_advance'] + ($type === 'WET' ? $amount : 0), 2);
        $bales = round((float)$row['bales_cash_advance'] + ($type === 'BALES' ? $amount : 0), 2);
        $withId = $con->query("SHOW COLUMNS FROM rubber_cashadvance LIKE 'ejn_seller_id'")->num_rows > 0;
        if ($withId) {
            $stmt = $con->prepare('INSERT INTO rubber_cashadvance (date,seller,category,amount,type,loc,ejn_seller_id)
                VALUES (?,?,?,?,?,?,?)');
            $stmt->bind_param('sssdssi', $date, $seller, $category, $amount, $type, $loc, $id);
        } else {
            $stmt = $con->prepare('INSERT INTO rubber_cashadvance (date,seller,category,amount,type,loc)
                VALUES (?,?,?,?,?,?)');
            $stmt->bind_param('sssdss', $date, $seller, $category, $amount, $type, $loc);
        }
        $stmt->execute();
        purchase_balance($con, $id, $wet, $bales);
        $con->commit();
    } catch (Throwable $error) {
        $con->rollback();
        ca_fail($error instanceof DomainException ? $error->getMessage() : 'Cash advance could not be saved. Check its status.', $returnTo);
    }
    ca_success($seller, ['wet'=>$wet,'bales'=>$bales,'total'=>$wet+$bales], $returnTo, $type);
}

if (isset($_POST['update'])) {
    $loc = str_replace(' ', '', (string) ($_SESSION['loc'] ?? ''));
    $returnTo = ca_safe_return($_POST['return_to'] ?? '', '../cash-advance.php');

    if ($loc === '') {
        if (ca_wants_json()) {
            ca_json_response(false, 'Session expired. Please sign in again.');
        }
        http_response_code(403);
        exit('Session expired. Please sign in again.');
    }

    $id = (int) ($_POST['id'] ?? 0);
    $bales = (float) str_replace(',', '', (string) ($_POST['bales'] ?? '0'));
    $wet = (float) str_replace(',', '', (string) ($_POST['wet'] ?? '0'));

    if ($id <= 0) {
        ca_fail('Invalid seller selected for update.', $returnTo);
    }

    $locEsc = ca_esc($loc);
    $updateOk = mysqli_query(
        $con,
        "UPDATE rubber_seller
         SET cash_advance='$wet', bales_cash_advance='$bales'
         WHERE id='$id' AND loc='$locEsc'"
    );

    if (!$updateOk) {
        ca_fail('Could not update cash advance balances: ' . mysqli_error($con), $returnTo);
    }

    if (ca_wants_json()) {
        ca_json_response(true, 'Cash advance balances updated.');
    }

    $_SESSION['update'] = 'successful';
    header('Location: ' . $returnTo);
    exit;
}

if (ca_wants_json()) {
    ca_json_response(false, 'Invalid cash advance request.');
}

http_response_code(400);
exit('Invalid request.');
