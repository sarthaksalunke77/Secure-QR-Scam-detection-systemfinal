<?php
header('Content-Type: application/json');
echo json_encode([
    'status' => 'ok',
    'service' => 'FraudEye',
    'php' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
    'timestamp' => gmdate('c')
]);

