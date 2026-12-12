<?php
require __DIR__ . '/../../../function/db.php';
require_once __DIR__ . '/../../expense/query.php';
header('Content-Type: application/json');
[$results, $totalRecords, $totalFilteredRecords] = expense_rows($con, expense_context(), $_POST);
$data = [];
while ($row = mysqli_fetch_assoc($results)) {

    $actionButtons = "<div style='display:flex; gap:5px;'>"; // Wrap buttons in a div with flex display

    $actionButtons .= "<button class='btn btn-sm btn-primary btnPressUpdate' 
        data-id='" . $row['id'] . "' 
        data-voucher_no='" . $row['voucher_no'] . "' 
        data-date='" . $row['date'] . "' 
        data-particulars='" . $row['particulars'] . "' 
        data-category='" . $row['category'] . "' 
        data-type_expense='" . $row['type_expense'] . "' 
        data-total_amount='" . $row['total_amount'] . "' 
        data-remarks='" . $row['remarks'] . "' 
        data-location='" . $row['location'] . "' 
        data-mode_transact='" . $row['mode_transact'] . "' 
        data-less='" . $row['less'] . "' 
        data-amount='" . $row['amount'] . "'>
            <i class='fa fa-edit'></i>
        </button>"; // Edit button with icon

    $actionButtons .= "<button class='btn btn-sm btn-danger btnExpenseDelete' data-id='" . $row['id'] . "'>
            <i class='fa fa-trash'></i>
        </button>"; // Delete button with icon

    $actionButtons .= "</div>"; // Close the flex container



    $data[] = array(
        "date" => date('M j, Y', strtotime($row['date'])),
        "particulars" => $row['particulars'],
        "voucher_no" => $row['voucher_no'],
        "category" => $row['category'],
        "type_expense" => $row['type_expense'],
        "total_amount" => number_format($row['total_amount'], 2),
        "action" => $actionButtons        // Modify as per your action buttons
    );
}

// JSON response
$response = array(
    "draw" => intval($_POST['draw'] ?? 0),
    "recordsTotal" => (int) $totalRecords,
    "recordsFiltered" => (int) $totalFilteredRecords,
    "data" => $data,
    // legacy fallback
    "iTotalRecords" => (int) $totalRecords,
    "iTotalDisplayRecords" => (int) $totalFilteredRecords,
    "aaData" => $data,
);

echo json_encode($response);
?>