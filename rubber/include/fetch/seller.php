<?php
require_once __DIR__.'/../../function/db.php';

function selected_seller(mysqli $con): array
{
    $name = trim((string)($_POST['name'] ?? ''));
    $id = (int)($_POST['seller_id'] ?? 0);
    $loc = str_replace(' ', '', $_SESSION['loc'] ?? '');
    if ($name === '' || $loc === '' || empty($_SESSION['user'])) return [];
    $stmt = $con->prepare('SELECT address,cash_advance,bales_cash_advance FROM rubber_seller
        WHERE loc=? AND name=? AND (?=0 OR id=?) LIMIT 2');
    $stmt->bind_param('ssii', $loc, $name, $id, $id);
    $stmt->execute();
    $rows = $stmt->get_result();
    return $rows->num_rows === 1 ? $rows->fetch_assoc() : [];
}
