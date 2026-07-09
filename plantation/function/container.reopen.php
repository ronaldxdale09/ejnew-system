<?php
include '../../function/db.php';
require_once __DIR__ . '/../include/plantation-helpers.php';

header('Content-Type: text/plain; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo 'Method not allowed';
    exit;
}

plantation_require_post_auth();
$loc = plantation_loc_sql();

$container_id = isset($_POST['container_id']) ? (int) $_POST['container_id'] : 0;
if ($container_id <= 0) {
    echo 'Invalid container ID';
    exit;
}

mysqli_begin_transaction($con);

try {
    $locEsc = mysqli_real_escape_string($con, $loc);
    $record = mysqli_query($con, "SELECT status FROM bales_container_record WHERE container_id = {$container_id} AND source = '{$locEsc}' LIMIT 1");
    if (!$record || mysqli_num_rows($record) === 0) {
        throw new Exception('Container not found');
    }

    $status = mysqli_fetch_assoc($record)['status'] ?? '';
    $reopenable = ['Sold', 'Released', 'Shipped Out', 'Awaiting Release'];
    if (!in_array($status, $reopenable, true)) {
        throw new Exception('Only finalized containers can be reopened (current: ' . $status . ')');
    }

    // Block if linked to a completed bale sale — reopen the sale first.
    $saleLink = mysqli_query($con, "
        SELECT sc.sales_id
        FROM bales_sales_container sc
        INNER JOIN bales_sales_record r ON r.bales_sales_id = sc.sales_id
        WHERE sc.container_id = {$container_id}
          AND r.status = 'Complete'
        LIMIT 1
    ");
    if ($saleLink && mysqli_num_rows($saleLink) > 0) {
        throw new Exception('This container is on a completed bale sale. Reopen the sale first.');
    }

    // Block Shipped Out if still on a completed shipment — reopen the shipment first.
    if ($status === 'Shipped Out') {
        $shipLink = mysqli_query($con, "
            SELECT sc.shipment_id
            FROM bales_shipment_container sc
            INNER JOIN bale_shipment_record s ON s.shipment_id = sc.shipment_id
            WHERE sc.container_id = {$container_id}
              AND s.status = 'Complete'
            LIMIT 1
        ");
        if ($shipLink && mysqli_num_rows($shipLink) > 0) {
            throw new Exception('This container is on a completed shipment. Reopen the shipment first.');
        }
    }

    if ($status === 'Sold') {
        $newStatus = 'Sold-Update';
    } elseif ($status === 'Shipped Out') {
        $newStatus = 'Released';
    } elseif ($status === 'Released' || $status === 'Awaiting Release') {
        $newStatus = 'In Progress';
    } else {
        throw new Exception('Unsupported status for reopen');
    }

    if ($status === 'Shipped Out') {
        $ok = mysqli_query($con, "UPDATE bales_container_record SET status = '{$newStatus}', shipping_expense = 0 WHERE container_id = {$container_id}");
    } else {
        $ok = mysqli_query($con, "UPDATE bales_container_record SET status = '{$newStatus}' WHERE container_id = {$container_id}");
    }

    if (!$ok) {
        throw new Exception('Could not reopen container: ' . mysqli_error($con));
    }

    mysqli_commit($con);
    echo 'success';
} catch (Exception $e) {
    mysqli_rollback($con);
    echo $e->getMessage();
}
