<?php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/clases/BaseDatos.php';
require_once __DIR__ . '/clases/ApiClient.php';

$api = new ApiClient();
if ($api->isEnabled()) {
    $res = $api->request('GET', '/api/health');
    if ($res['ok'] && is_array($res['data']) && ($res['data']['status'] ?? '') === 'ok') {
        echo json_encode(['status' => 'ok', 'mode' => 'api', 'api' => $res['data']]);
        exit;
    }
    http_response_code(503);
    echo json_encode([
        'status' => 'error',
        'mode'   => 'api',
        'error'  => $res['error'] ?: 'api_unavailable',
    ]);
    exit;
}

$bd = new BaseDatos();
$pdo = $bd->conectar();
if (!$pdo) {
    http_response_code(503);
    echo json_encode(['status' => 'error', 'mode' => 'db', 'db' => 'disconnected']);
    exit;
}

try {
    $pdo->query('SELECT 1');
    echo json_encode(['status' => 'ok', 'mode' => 'db', 'db' => 'connected']);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['status' => 'error', 'mode' => 'db', 'db' => 'query_failed']);
}
