<?php
require_once __DIR__.'/db.php';
require_once __DIR__.'/purchase-support.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function bales_post(string $key, $default = ''): string
{
    if (!isset($_POST[$key])) {
        return (string) $default;
    }

    return is_scalar($_POST[$key]) ? trim((string) $_POST[$key]) : (string) $default;
}

function bales_num(string $key): float
{
    return purchase_value(bales_post($key, '0'));
}

function bales_esc(string $value): string
{
    global $con;
    return mysqli_real_escape_string($con, $value);
}

function bales_resolve_purchase_id(): int
{
    foreach (['m_invoice', 'purchase_id', 'invoice'] as $key) {
        $id = (int) preg_replace('/\D/', '', bales_post($key, '0'));
        if ($id > 0) {
            return $id;
        }
    }

    return 0;
}

function bales_is_completed_record(array $row): bool
{
    return trim((string) ($row['seller'] ?? '')) !== ''
        && (float) ($row['total_amount'] ?? 0) > 0;
}

function bales_apply_planta_cost(mysqli $con, int $prodId, float $totalAmount, bool $markForSale, string $loc, float $weight, bool $newLot = false): void
{
    if ($prodId <= 0) {
        return;
    }

    $result = mysqli_query(
        $con,
        "SELECT production_expense, produce_total_weight, source, status FROM planta_recording WHERE recording_id='$prodId' FOR UPDATE"
    );
    $prow = $result ? mysqli_fetch_assoc($result) : null;

    purchase_require($prow && strcasecmp($prow['source'], $loc) === 0, 'Check the production lot and location.');
    purchase_require($prow['status'] === ($newLot ? 'Purchase' : 'For Sale'), 'The production status changed. Review the lot.');
    if ($markForSale) {
        purchase_require(abs($prow['produce_total_weight'] - $weight) < 0.005, 'Production weight changed. Reload the lot.');
    }

    $expenses = (float) ($prow['production_expense'] ?? 0);
    $produceTotalWeight = (float) ($prow['produce_total_weight'] ?? 0);

    if ($markForSale && $produceTotalWeight > 0) {
        $totalProdCost = $totalAmount + $expenses;
        $unitCost = $totalProdCost / $produceTotalWeight;
        $status = 'For Sale';
    } else {
        $totalProdCost = $expenses;
        $unitCost = $produceTotalWeight > 0 ? $expenses / $produceTotalWeight : 0;
        $status = 'Purchase';
    }

    mysqli_query(
        $con,
        "UPDATE planta_recording SET
            purchase_cost = '$totalAmount',
            total_production_cost = '$totalProdCost',
            bales_average_cost = '$unitCost',
            status = '$status'
         WHERE recording_id = '$prodId'"
    );
}

try {
    $id = bales_resolve_purchase_id();
    if ($id <= 0) {
        throw new DomainException('Invalid purchase ID. Reload the page from Bales Purchase Record and try again.');
    }

    $loc = str_replace(' ', '', (string) ($_SESSION['loc'] ?? ''));
    if ($loc === '') {
        throw new DomainException('Session expired. Please sign in again.');
    }

    $locEsc = bales_esc($loc);
    $idEsc = bales_esc((string) $id);

    $date = bales_post('m_date');
    purchase_date($date);
    $con->begin_transaction();
    $existing = purchase_lock($con, 'BALES', $id, $loc);

    $isUpdate = bales_is_completed_record($existing);

    $seller = bales_post('m_name');
    $address = bales_post('m_address');
    $contract = bales_post('m_contract', 'SPOT');
    $lot_number = bales_post('m_lot_number');
    $delivery_date = bales_post('m_delivery_date');
    $words_amount = bales_post('m_total-words');
    $prepared_by = bales_post('prepared_by');
    $approved_by = bales_post('approved_by');
    $received_by = bales_post('received_by');

    if ($date === '' || $seller === '') {
        throw new DomainException('Date and seller are required.');
    }

    $bales_count = (int) bales_num('m_bales_count');
    $entry = bales_num('m_entry');
    $total_net_weight = bales_num('m_total_net_weight');

    if ($total_net_weight <= 0 && $entry <= 0) {
        throw new DomainException('Select a production record with weight before saving.');
    }

    $drc = bales_num('m_drc');
    $excess = bales_num('m_excess');
    $price_1 = bales_num('m_price_1');
    $price_2 = bales_num('m_price_2');
    $first_total = bales_num('m_first_total');
    $second_total = bales_num('m_second_total');
    $prod_id = (int) bales_num('m_prod_id');
    $total_amount = bales_num('m_total_amount');
    $less = bales_num('m_less');
    $amount_paid = bales_num('m_total-paid');

    if ($price_1 <= 0 || $total_amount <= 0) {
        throw new DomainException('Price and total amount must be greater than zero.');
    }

    $less = round($less, 2);
    $first_total = round($price_1 * $total_net_weight, 2);
    purchase_require($prod_id > 0 && $total_net_weight > 0 && $less <= $first_total
        && abs($total_amount - $first_total) < 0.005 && abs($amount_paid - ($first_total - $less)) < 0.005,
        'The production weight, price or deduction changed. Review and recalculate.');
    $total_amount = $first_total;
    $amount_paid = round($first_total-$less,2);
    $oldProdId = (int)($existing['production_id'] ?? 0);
    $changingLot = !$isUpdate || $oldProdId !== $prod_id;
    if (!$changingLot && $delivery_date === '') {
        $delivery_date = $existing['delivery_date'] ?? '';
    }
    if ($delivery_date !== '' && $delivery_date !== '0000-00-00') {
        $delivery = DateTimeImmutable::createFromFormat('!Y-m-d', $delivery_date);
        purchase_require($delivery && $delivery->format('Y-m-d') === $delivery_date, 'Check the delivery date.');
    }

    if (!$changingLot) {
        purchase_require(abs((float)$existing['total_net_weight'] - $total_net_weight) < 0.005,
            'Reselect the correct production lot before changing the weight.');
    }
    if ($isUpdate) {
        $oldWeight = (float)($existing['total_net_weight'] ?: $existing['entry']);
        purchase_contract($con, 'BALES', $loc, trim((string)$existing['contract']), -$oldWeight, trim($existing['seller']));
    }
    purchase_contract($con, 'BALES', $loc, $contract, $total_net_weight, $seller);
    [$sellerId, $wetDebit] = purchase_advances($con, $existing, 'BALES', $seller, $loc, $less);

    if ($changingLot && $oldProdId > 0 && $isUpdate) {
        bales_apply_planta_cost($con, $oldProdId, 0, false, $loc, 0);
    }
    if ($changingLot || abs((float)$existing['total_amount'] - $total_amount) >= 0.005) {
        bales_apply_planta_cost($con, $prod_id, $total_amount, true, $loc, $total_net_weight, $changingLot);
    }
    if ($changingLot) {
        // Only replace saved inventory after locking and validating the new lot.
        $production = $con->query("SELECT number_bales,bales_excess FROM planta_bales_production
            WHERE recording_id=$prod_id FOR UPDATE");
        purchase_require($production->num_rows > 0, 'The selected lot has no bale inventory.');
        $parts = $production->fetch_all(MYSQLI_ASSOC);
        $bales_count = array_sum(array_column($parts, 'number_bales'));
        $excess = array_sum(array_column($parts, 'bales_excess'));
        $con->query("DELETE FROM bales_purchase_inventory WHERE purchase_id=$id");
        $precise = $con->query("SHOW COLUMNS FROM bales_purchase_inventory LIKE 'ejn_excess'")->num_rows > 0;
        $extraFields = $precise ? ',ejn_excess,ejn_weight,ejn_kilo_bale' : '';
        $extraValues = $precise ? ',bales_excess,rubber_weight,kilo_per_bale' : '';
        $con->query("INSERT INTO bales_purchase_inventory
            (purchase_id,number_bales,type,bales_id,kilo_bale,weight,excess$extraFields)
            SELECT $id, number_bales,bales_type,bales_prod_id,kilo_per_bale,rubber_weight,bales_excess$extraValues
            FROM planta_bales_production WHERE recording_id=$prod_id");
        purchase_require($con->affected_rows === count($parts), 'Inventory changed. Please reselect the lot.');
    } else {
        $bales_count = $existing['total_bales_pcs'];
        $excess = $existing['excess'];
    }

    $dateEsc = bales_esc($date);
    $sellerEsc = bales_esc($seller);
    $addressEsc = bales_esc($address);
    $contractEsc = bales_esc($contract);
    $lotEsc = bales_esc($lot_number);
    $wordsEsc = bales_esc($words_amount);
    $deliveryEsc = bales_esc($delivery_date);

    $query = "UPDATE bales_transaction SET
        production_id = '$prod_id',
        invoice = '$idEsc',
        contract = '$contractEsc',
        date = '$dateEsc',
        address = '$addressEsc',
        seller = '$sellerEsc',
        entry = '$entry',
        excess = '$excess',
        total_net_weight = '$total_net_weight',
        drc = '$drc',
        total_bales_pcs = '$bales_count',
        price_1 = '$price_1',
        price_2 = '$price_2',
        first_total = '$first_total',
        second_total = '$second_total',
        total_amount = '$total_amount',
        less = '$less',
        amount_paid = '$amount_paid',
        words_amount = '$wordsEsc',
        delivery_date = " . ($delivery_date !== '' ? "'$deliveryEsc'" : 'NULL') . ",
        lot_code = '$lotEsc'
    WHERE id = '$idEsc' AND loc = '$locEsc'";

    if (!mysqli_query($con, $query)) {
        throw new DomainException('Transaction failed: ' . mysqli_error($con));
    }

    purchase_metadata($con, 'BALES', $existing, $sellerId, $wetDebit);

    mysqli_commit($con);

    $_SESSION['invoice'] = $id;
    $_SESSION['lot_code'] = $lot_number;
    $_SESSION['print_invoice'] = $id;
    $_SESSION['print_seller'] = $seller;
    $_SESSION['print_date'] = $date;
    $_SESSION['print_address'] = $address;
    $_SESSION['print_total'] = $total_amount;
    $_SESSION['print_less'] = $less;
    $_SESSION['print_paid'] = $amount_paid;
    $_SESSION['print_words'] = $words_amount;
    $_SESSION['print_approved'] = $approved_by;
    $_SESSION['print_recorded'] = $prepared_by;
    $_SESSION['prepared_by'] = $prepared_by;
    $_SESSION['approved_by'] = $approved_by;
    $_SESSION['received_by'] = $received_by;
    $_SESSION['transaction'] = 'COMPLETED';

    echo $isUpdate ? 'updated' : 'success';
} catch (Throwable $e) {
    mysqli_rollback($con);
    echo 'ERROR: ' . purchase_error($e);
}
