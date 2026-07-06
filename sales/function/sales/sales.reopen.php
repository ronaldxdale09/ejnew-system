<?php
include('../../../function/db.php');

header('Content-Type: text/plain; charset=utf-8');

$sales_id = isset($_POST['sales_id']) ? (int) $_POST['sales_id'] : 0;
if ($sales_id <= 0) {
    echo 'Invalid sales ID';
    exit;
}

mysqli_begin_transaction($con);

try {
    $record = mysqli_query($con, "SELECT status FROM bales_sales_record WHERE bales_sales_id = '$sales_id' LIMIT 1");
    if (!$record || mysqli_num_rows($record) === 0) {
        throw new Exception('Sale record not found');
    }

    $status = mysqli_fetch_assoc($record)['status'] ?? '';
    if ($status !== 'Complete') {
        throw new Exception('Only completed sales can be reopened');
    }

    if (!mysqli_query($con, "UPDATE bales_sales_record SET status = 'Draft' WHERE bales_sales_id = '$sales_id'")) {
        throw new Exception('Could not reopen sale: ' . mysqli_error($con));
    }

    $containers = mysqli_query($con, "SELECT container_id FROM bales_sales_container WHERE sales_id = '$sales_id'");
    if ($containers) {
        while ($row = mysqli_fetch_assoc($containers)) {
            $container_id = (int) $row['container_id'];
            mysqli_query($con, "UPDATE bales_container_record SET status = 'Sold-Update' WHERE container_id = '$container_id'");
        }
    }

    mysqli_commit($con);
    echo 'success';
} catch (Exception $e) {
    mysqli_rollback($con);
    echo $e->getMessage();
}
