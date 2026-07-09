<?php
include('../../../function/db.php');

header('Content-Type: text/plain; charset=utf-8');

$ship_id = isset($_POST['ship_id']) ? (int) $_POST['ship_id'] : 0;
if ($ship_id <= 0) {
    echo 'Invalid shipment ID';
    exit;
}

mysqli_begin_transaction($con);

try {
    $record = mysqli_query($con, "SELECT status FROM bale_shipment_record WHERE shipment_id = '$ship_id' LIMIT 1");
    if (!$record || mysqli_num_rows($record) === 0) {
        throw new Exception('Shipment not found');
    }

    $status = mysqli_fetch_assoc($record)['status'] ?? '';
    if ($status !== 'Complete') {
        throw new Exception('Only completed shipments can be reopened');
    }

    if (!mysqli_query($con, "UPDATE bale_shipment_record SET status = 'Draft' WHERE shipment_id = '$ship_id'")) {
        throw new Exception('Could not reopen shipment: ' . mysqli_error($con));
    }

    $containers = mysqli_query($con, "SELECT container_id FROM bales_shipment_container WHERE shipment_id = '$ship_id'");
    if ($containers) {
        while ($row = mysqli_fetch_assoc($containers)) {
            $container_id = (int) $row['container_id'];

            $cRes = mysqli_query($con, "SELECT status FROM bales_container_record WHERE container_id = '$container_id' LIMIT 1");
            if (!$cRes || mysqli_num_rows($cRes) === 0) {
                continue;
            }
            $cStatus = mysqli_fetch_assoc($cRes)['status'] ?? '';

            // Keep sold / sale-reserved containers; only reverse shipped ones.
            if (in_array($cStatus, ['Sold', 'Sold-Update'], true)) {
                continue;
            }

            mysqli_query($con, "
                UPDATE bales_container_record
                SET status = 'Released',
                    shipping_expense = 0
                WHERE container_id = '$container_id'
                  AND status = 'Shipped Out'
            ");
        }
    }

    mysqli_commit($con);
    echo 'success';
} catch (Exception $e) {
    mysqli_rollback($con);
    echo $e->getMessage();
}
