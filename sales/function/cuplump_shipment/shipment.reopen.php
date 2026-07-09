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
    $record = mysqli_query($con, "SELECT status FROM sales_cuplump_shipment WHERE shipment_id = '$ship_id' LIMIT 1");
    if (!$record || mysqli_num_rows($record) === 0) {
        throw new Exception('Shipment not found');
    }

    $status = mysqli_fetch_assoc($record)['status'] ?? '';
    if (!in_array($status, ['Complete', 'Shipped Out'], true)) {
        throw new Exception('Only completed shipments can be reopened');
    }

    if (!mysqli_query($con, "UPDATE sales_cuplump_shipment SET status = 'Draft' WHERE shipment_id = '$ship_id'")) {
        throw new Exception('Could not reopen shipment: ' . mysqli_error($con));
    }

    $containers = mysqli_query($con, "SELECT container_id FROM sales_cuplump_shipment_container WHERE shipment_id = '$ship_id'");
    if ($containers) {
        while ($row = mysqli_fetch_assoc($containers)) {
            $container_id = (int) $row['container_id'];

            // Do not pull containers that are already sold / reserved to a sale.
            $cRes = mysqli_query($con, "SELECT status, total_cuplump_weight, total_cuplump_cost, ship_exp, ave_cuplump_cost FROM cuplump_container WHERE container_id = '$container_id' LIMIT 1");
            if (!$cRes || mysqli_num_rows($cRes) === 0) {
                continue;
            }
            $c = mysqli_fetch_assoc($cRes);
            $cStatus = $c['status'] ?? '';
            if (in_array($cStatus, ['Sold', 'Sold-Update'], true)) {
                continue;
            }

            $weight = (float) ($c['total_cuplump_weight'] ?? 0);
            $totalCost = (float) ($c['total_cuplump_cost'] ?? 0);
            $ave = $weight > 0 ? $totalCost / $weight : (float) ($c['ave_cuplump_cost'] ?? 0);
            $aveEsc = mysqli_real_escape_string($con, (string) $ave);

            mysqli_query($con, "
                UPDATE cuplump_container
                SET status = 'Awaiting Shipment',
                    ship_exp = '0',
                    ave_cuplump_cost = '$aveEsc'
                WHERE container_id = '$container_id'
                  AND status IN ('Shipped Out', 'In Shipment')
            ");
        }
    }

    mysqli_commit($con);
    echo 'success';
} catch (Exception $e) {
    mysqli_rollback($con);
    echo $e->getMessage();
}
