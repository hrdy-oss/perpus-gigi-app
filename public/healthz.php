<?php
// Endpoint health check untuk ALB Target Group: HTTP 200 jika web + database sehat.
header('Content-Type: application/json');
header('Cache-Control: no-store');
define('NO_SESSION', true);
require __DIR__ . '/../src/bootstrap.php';
try {
    db()->query('SELECT 1');
    echo json_encode(['status' => 'ok', 'db' => 'up', 'instance' => instance_id()]);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['status' => 'error', 'db' => 'down', 'instance' => instance_id()]);
}
