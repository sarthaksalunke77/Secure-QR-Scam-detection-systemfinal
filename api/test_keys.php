<?php
require_once 'auth.php';
fraudeyeRequireAuthJson();
header('Content-Type: application/json');

$vtKey = fraudeyeGetConfigValue('VT_API_KEY', 'virustotal');
$gsbKey = fraudeyeGetConfigValue('GSB_API_KEY', 'google_safe_browsing');
$abuseKey = fraudeyeGetConfigValue('ABUSEIPDB_API_KEY', 'abuseipdb');

$placeholders = ['Google Cloud Console', 'virustotal.com'];
$hasGoogle = !empty($gsbKey) && !in_array($gsbKey, $placeholders, true);
$hasVt = !empty($vtKey) && !in_array($vtKey, $placeholders, true);
$hasAbuse = !empty($abuseKey) && !in_array($abuseKey, $placeholders, true);

if ($hasGoogle || $hasVt || $hasAbuse) {
    echo json_encode([
        'success' => true,
        'message' => 'API keys detected and ready.'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'No API keys configured. Running with Local Heuristic Engine.'
    ]);
}
?>
