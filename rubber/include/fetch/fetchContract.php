<?php
require_once __DIR__.'/../../function/db.php';
$number = trim((string)($_REQUEST['contract'] ?? ''));
$kind = $_REQUEST['kind'] ?? '';
$loc = str_replace(' ', '', $_SESSION['loc'] ?? '');
$row = ['', '', '', '', ''];
if (!empty($_SESSION['user']) && $loc !== '' && $number !== '' && $number !== 'SPOT') {
    $stmt = $con->prepare("SELECT contract_quantity,delivered,balance,price,seller FROM rubber_contract
        WHERE contract_no=? AND loc=? AND (?='' OR type=?) LIMIT 2");
    $stmt->bind_param('ssss', $number, $loc, $kind, $kind);
    $stmt->execute();
    $rows = $stmt->get_result();
    if ($rows->num_rows === 1) $row = array_map('strval', $rows->fetch_row());
}
echo json_encode($row);
