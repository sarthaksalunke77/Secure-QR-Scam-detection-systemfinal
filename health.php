<?php
header('Content-Type: application/json');

$required = ['pdo', 'pdo_sqlite', 'curl', 'openssl', 'mbstring', 'json', 'filter'];
$missing = array_values(array_filter($required, fn($ext) => !extension_loaded($ext)));

$envDbPath = getenv('DB_PATH');
$dbPath = ($envDbPath !== false && trim($envDbPath) !== '') ? trim($envDbPath) : (__DIR__ . '/api/db/fraudeye.db');
$dbDir = dirname($dbPath);
$storageStatus = 'unavailable';
try {
    if (!is_dir($dbDir)) {
        @mkdir($dbDir, 0775, true);
    }
    $pdo = new PDO("sqlite:" . $dbPath);
    $pdo->query('SELECT 1');
    $storageStatus = 'ok';
    $pdo = null;
} catch (Throwable $e) {
    error_log('FraudEye healthcheck DB error: ' . $e->getMessage());
}

$ok = empty($missing) && $storageStatus === 'ok';
if (!$ok) {
    http_response_code(503);
}

echo json_encode([
    'status' => $ok ? 'ok' : 'degraded',
    'service' => 'FraudEye',
    'php' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
    'storage' => $storageStatus,
    'missing_extensions' => $missing,
    'timestamp' => gmdate('c')
]);
