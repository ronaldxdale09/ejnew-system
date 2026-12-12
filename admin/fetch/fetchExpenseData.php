<?php
require __DIR__ . '/../../function/db.php';
require_once __DIR__ . '/../../ledger/expense/query.php';
header('Content-Type: application/json');
[$results, $totalRecords, $filtered] = expense_rows($con, expense_context(true), $_POST);
$data = [];

while ($row = mysqli_fetch_assoc($results)) {

    $data[] = array(
        "date" =>  date('M j, Y', strtotime($row['date'])),
        "particulars" => $row['particulars'],
        "voucher_no" => $row['voucher_no'],
        "category" => $row['category'],
        "type_expense" => $row['type_expense'],
        "total_amount" => number_format($row['total_amount'], 2)
    );
}

// JSON response
$response = array(
    "draw" => intval($_POST['draw']),
    "iTotalRecords" => $totalRecords,
    "iTotalDisplayRecords" => $filtered,
    "aaData" => $data
);

echo json_encode($response);
?>