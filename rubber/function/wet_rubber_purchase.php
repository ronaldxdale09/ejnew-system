<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';

function wet_post(string $key, $default = ''): string
{
    if (!isset($_POST[$key])) {
        return (string) $default;
    }
    return is_scalar($_POST[$key]) ? trim((string) $_POST[$key]) : (string) $default;
}

function wet_num(string $key): float
{
    return purchase_value(wet_post($key, '0'));
}

$id = (int) wet_post('m_invoice', '0');
if ($id <= 0) {
    echo json_encode(['result' => 'error', 'message' => 'Invalid purchase ID. Reload the page and try again.']);
    exit;
}

$loc = str_replace(' ', '', (string) ($_SESSION['loc'] ?? ''));
if ($loc === '') {
    echo json_encode(['result' => 'error', 'message' => 'Session expired. Please sign in again.']);
    exit;
}

$date = wet_post('m_date');
$address = wet_post('m_address');
$contract = wet_post('m_contract', 'SPOT');
$supplier_type = wet_post('m_supplier_type', '0');
$seller = wet_post('m_name');

if ($date === '' || $seller === '') {
    echo json_encode(['result' => 'error', 'message' => 'Date and seller are required.']);
    exit;
}

require_once __DIR__.'/purchase-support.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $gross = wet_num('m_gross');
    $tare = wet_num('m_tare');
    $net_weight = wet_num('m_net');
    $first_price = wet_num('m_1price');
    $sec_price = wet_num('m_2price');
    $total_first = wet_num('m_total_first');
    $total_sec = wet_num('m_total_sec');
    $weight_1 = wet_num('m_weight_1');
    $weight_2 = wet_num('m_weight_2');
    $total_amount = wet_num('m_total-amount');
    $less = wet_num('m_less');
    $amount_paid = wet_num('m_total-paid');
    $words_amount = wet_post('m_total-words');

    $locEsc = mysqli_real_escape_string($con, $loc);
    $idEsc = mysqli_real_escape_string($con, (string) $id);
    $sellerEsc = mysqli_real_escape_string($con, $seller);
    $contractEsc = mysqli_real_escape_string($con, $contract);

    purchase_date($date);
    $con->begin_transaction();
    $old = purchase_lock($con, 'WET', $id, $loc);
    $net_weight = round($gross - $tare, 2);
    $less = round($less, 2);
    purchase_require($net_weight > 0 && $first_price > 0, 'Check price and net weight.');
    $oldContract = trim((string)$old['contract']);
    $oldWeight = (float)$old['total_weight_1'];
    if ($oldContract !== $contract) {
        purchase_contract($con, 'WET', $loc, $oldContract, -$oldWeight, trim((string)$old['seller']));
        $oldWeight = 0;
    }
    $weight_1 = $net_weight;
    if ($contract !== '' && $contract !== 'SPOT') {
        $stmt = $con->prepare("SELECT balance,seller FROM rubber_contract WHERE type='WET' AND loc=? AND contract_no=? FOR UPDATE");
        $stmt->bind_param('ss', $loc, $contract);
        $stmt->execute();
        $contracts = $stmt->get_result();
        purchase_require($contracts->num_rows === 1, 'Contract missing or ambiguous.');
        $terms = $contracts->fetch_assoc();
        purchase_require(strcasecmp(trim($terms['seller']), $seller) === 0, 'Supplier does not match the contract.');
        $weight_1 = min($net_weight, round($terms['balance'] + $oldWeight, 2));
        purchase_require($weight_1 > 0, 'No remaining contract weight.');
        purchase_contract($con, 'WET', $loc, $contract, $weight_1-$oldWeight, $seller);
    }
    $weight_2 = round($net_weight - $weight_1, 2);
    purchase_require($weight_2 == 0 || $sec_price > 0, 'Enter a second price for excess weight.');
    $total_first = round($weight_1 * $first_price, 2);
    $total_sec = round($weight_2 * $sec_price, 2);
    $calculated = round($total_first + $total_sec, 2);
    purchase_require($less <= $calculated && abs($calculated-$total_amount)<0.005
        && abs($calculated-$less-$amount_paid)<0.005, 'Totals changed. Recalculate before confirming.');
    $total_amount = $calculated;
    $amount_paid = round($calculated-$less,2);
    [$sellerId, $wetDebit] = purchase_advances($con, $old, 'WET', $seller, $loc, $less);

    $dateEsc = mysqli_real_escape_string($con, $date);
    $addressEsc = mysqli_real_escape_string($con, $address);
    $wordsEsc = mysqli_real_escape_string($con, $words_amount);
    $supplierEsc = mysqli_real_escape_string($con, $supplier_type);

    $query = "UPDATE rubber_transaction SET
        contract='$contractEsc',
        date='$dateEsc',
        address='$addressEsc',
        seller='$sellerEsc',
        gross='$gross',
        tare='$tare',
        net_weight='$net_weight',
        price_1='$first_price',
        price_2='$sec_price',
        total_weight_1='$weight_1',
        total_weight_2='$weight_2',
        total_amount='$total_amount',
        less='$less',
        amount_paid='$amount_paid',
        amount_words='$wordsEsc',
        type='WET',
        loc='$locEsc',
        planta_status=COALESCE(planta_status, 1),
        supplier_type='$supplierEsc'
    WHERE id='$idEsc' AND loc='$locEsc'";

    $con->query($query);
    purchase_metadata($con, 'WET', $old, $sellerId, $wetDebit);
    $lots = $con->query("SELECT recording_id,purchase_cost,production_expense,produce_total_weight,source
        FROM planta_recording WHERE purchased_id=$id AND trans_type='SALE' FOR UPDATE");
    if ($lots->num_rows > 1) {
        purchase_require(abs((float)$old['total_amount']-$total_amount)<0.005,
            'Multiple production lots. Reconcile their cost allocation before changing the invoice total.');
    } elseif ($lot = $lots->fetch_assoc()) {
        $sameLocation = strcasecmp((string)$lot['source'], $loc) === 0;
        purchase_require($sameLocation || abs((float)$old['total_amount']-$total_amount)<0.005,
            'Production lot location needs review before changing cost.');
        $weight = (float)$lot['produce_total_weight'];
        if ($sameLocation && $weight > 0 && ((float)$lot['purchase_cost'] == 0 || abs((float)$old['total_amount']-$total_amount)>=0.005)) {
            purchase_require((float)$lot['purchase_cost'] == 0 || abs((float)$lot['purchase_cost']-(float)$old['total_amount'])<0.005,
                'Production cost has a separate allocation. Reconcile before changing the invoice total.');
            $cost = round($total_amount + $lot['production_expense'], 2);
            $unit = $cost / $weight;
            $stmt = $con->prepare('UPDATE planta_recording SET purchase_cost=?,total_production_cost=?,bales_average_cost=? WHERE recording_id=?');
            $stmt->bind_param('dddi', $total_amount, $cost, $unit, $lot['recording_id']);
            $stmt->execute();
        }
    }
    $con->commit();
} catch (Throwable $e) {
    $con->rollback();
    echo json_encode(['result'=>'error','message'=>purchase_error($e)]);
    exit;
}

$_SESSION['print_invoice'] = $id;
$_SESSION['print_seller'] = $seller;
$_SESSION['print_date'] = $date;
$_SESSION['print_address'] = $address;
$_SESSION['print_gross_weight'] = $gross;
$_SESSION['print_tare'] = $tare;
$_SESSION['print_net_weight'] = $net_weight;
$_SESSION['print_price1'] = $first_price;
$_SESSION['print_price2'] = $sec_price;
$_SESSION['print_total_first'] = $total_first;
$_SESSION['print_total_sec'] = $total_sec;
$_SESSION['print_less'] = $less;
$_SESSION['print_total'] = $total_amount;
$_SESSION['print_paid'] = $amount_paid;
$_SESSION['print_words'] = $words_amount;
$_SESSION['transaction'] = 'COMPLETED';

echo json_encode(['result' => 'success', 'message' => 'Transaction was successful!']);
