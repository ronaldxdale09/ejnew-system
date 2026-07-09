<?php
include('../../../function/db.php');

header('Content-Type: text/plain; charset=utf-8');

$container_id = isset($_POST['container_id']) ? (int) $_POST['container_id'] : 0;
if ($container_id <= 0) {
    echo 'Invalid container ID';
    exit;
}

mysqli_begin_transaction($con);

try {
    $record = mysqli_query($con, "SELECT status, total_cuplump_weight, total_cuplump_cost, ship_exp, ave_cuplump_cost FROM cuplump_container WHERE container_id = '$container_id' LIMIT 1");
    if (!$record || mysqli_num_rows($record) === 0) {
        throw new Exception('Container not found');
    }

    $row = mysqli_fetch_assoc($record);
    $status = $row['status'] ?? '';

    $reopenable = ['Sold', 'Shipped Out', 'Complete', 'Awaiting Shipment'];
    if (!in_array($status, $reopenable, true)) {
        throw new Exception('Only finalized containers can be reopened (current: ' . $status . ')');
    }

    // Block if linked to a completed cuplump sale — reopen the sale first.
    $saleLink = mysqli_query($con, "
        SELECT sc.cuplump_sales_id, r.status AS sale_status
        FROM sales_cuplump_selected_container sc
        INNER JOIN sales_cuplump_record r ON r.cuplump_sales_id = sc.cuplump_sales_id
        WHERE sc.container_id = '$container_id'
          AND r.status = 'Complete'
        LIMIT 1
    ");
    if ($saleLink && mysqli_num_rows($saleLink) > 0) {
        throw new Exception('This container is on a completed cuplump sale. Reopen the sale first.');
    }

    // Block Shipped Out if still on a completed shipment — reopen the shipment first.
    if ($status === 'Shipped Out') {
        $shipLink = mysqli_query($con, "
            SELECT sc.shipment_id
            FROM sales_cuplump_shipment_container sc
            INNER JOIN sales_cuplump_shipment s ON s.shipment_id = sc.shipment_id
            WHERE sc.container_id = '$container_id'
              AND s.status IN ('Complete', 'Shipped Out')
            LIMIT 1
        ");
        if ($shipLink && mysqli_num_rows($shipLink) > 0) {
            throw new Exception('This container is on a completed shipment. Reopen the shipment first.');
        }
    }

    if ($status === 'Sold') {
        $newStatus = 'Sold-Update';
    } elseif ($status === 'Shipped Out') {
        $newStatus = 'Awaiting Shipment';
        // Reverse shipping expense baked into average cost when reopening outside a shipment confirm.
        $weight = (float) ($row['total_cuplump_weight'] ?? 0);
        $totalCost = (float) ($row['total_cuplump_cost'] ?? 0);
        $shipExp = (float) ($row['ship_exp'] ?? 0);
        $ave = $weight > 0 ? $totalCost / $weight : (float) ($row['ave_cuplump_cost'] ?? 0);
        $shipExpEsc = mysqli_real_escape_string($con, '0');
        $aveEsc = mysqli_real_escape_string($con, (string) $ave);
        if (!mysqli_query($con, "UPDATE cuplump_container SET status = '$newStatus', ship_exp = '$shipExpEsc', ave_cuplump_cost = '$aveEsc' WHERE container_id = '$container_id'")) {
            throw new Exception('Could not reopen container: ' . mysqli_error($con));
        }
        mysqli_commit($con);
        echo 'success';
        exit;
    } elseif ($status === 'Awaiting Shipment' || $status === 'Complete') {
        $newStatus = 'In Progress';
    } else {
        throw new Exception('Unsupported status for reopen');
    }

    if (!mysqli_query($con, "UPDATE cuplump_container SET status = '$newStatus' WHERE container_id = '$container_id'")) {
        throw new Exception('Could not reopen container: ' . mysqli_error($con));
    }

    mysqli_commit($con);
    echo 'success';
} catch (Exception $e) {
    mysqli_rollback($con);
    echo $e->getMessage();
}
