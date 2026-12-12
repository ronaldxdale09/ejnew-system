<?php
require __DIR__.'/../function/db.php';
if (empty($_SESSION['user']) || ($_SESSION['type'] ?? '') !== 'admin') {
    http_response_code(403);
    exit;
}
session_write_close();
header('Cache-Control: private, no-store');
$panel = $_GET['panel'] ?? '';
if (!in_array($panel, ['inventory', 'expense', 'copra'], true)) {
    http_response_code(404);
    exit;
}
require_once __DIR__.'/include/ops-helpers.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
ob_start();
try {
    require __DIR__."/tab/report.$panel.php";
    ob_end_flush();
} catch (Throwable $error) {
    ob_end_clean();
    http_response_code(500);
    error_log("Dashboard $panel failed with code ".$error->getCode());
}
