<?php
require_once __DIR__ . '/db.config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = ejn_get_db_config();

// Legacy variable names used across the codebase
$DATABASE_HOST = $db['host'];
$DATABASE_USER = $db['user'];
$DATABASE_PASS = $db['pass'];
$DATABASE_NAME = $db['name'];

$con = ejn_create_connection(true);

if (getenv('EJN_REQUEST_METRICS') === '1') {
    $route = basename($_SERVER['SCRIPT_FILENAME'] ?? '');
    register_shutdown_function(static function () use ($con, $route) {
        try {
            $stats = mysqli_get_connection_stats($con);
        } catch (Throwable $ignored) {
            $stats = [];
        }
        error_log(json_encode([
            'ejn_route' => $route,
            'status' => http_response_code(),
            'ms' => round((microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) * 1000, 1),
            'peak_bytes' => memory_get_peak_usage(true),
            'sql_commands' => isset($stats['com_query'], $stats['com_stmt_execute'])
                ? $stats['com_query'] + $stats['com_stmt_execute'] : null,
            'response_bytes' => ob_get_length() ?: null,
        ]));
    });
}
