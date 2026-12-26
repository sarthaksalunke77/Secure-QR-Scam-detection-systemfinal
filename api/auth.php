<?php
// Shared authentication & environment helpers for FraudEye

if (!function_exists('fraudeyeIsProduction')) {
    function fraudeyeIsProduction(): bool {
        $env = strtolower(trim((string)(getenv('APP_ENV') ?: 'development')));
        return $env === 'production' || $env === 'prod';
    }
}

if (!function_exists('fraudeyeStartSession')) {
    function fraudeyeStartSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            $isHttps = (
                (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
                (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
            );
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => $isHttps,
            ]);
            session_start();
        }
    }
}

if (!function_exists('fraudeyeRequireAuthJson')) {
    function fraudeyeRequireAuthJson(): void {
        fraudeyeStartSession();
        if (empty($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Authentication required']);
            exit;
        }
    }
}

if (!function_exists('fraudeyeRequireAuthPage')) {
    function fraudeyeRequireAuthPage(): void {
        fraudeyeStartSession();
        if (empty($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
            header('Location: login.php');
            exit;
        }
    }
}

if (!function_exists('fraudeyeRequirePostJson')) {
    function fraudeyeRequirePostJson(): void {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Method Not Allowed. Use POST.']);
            exit;
        }
    }
}

if (!function_exists('fraudeyeGetConfigValue')) {
    function fraudeyeGetConfigValue(string $envName, string $jsonKey, string $default = ''): string {
        $envVal = getenv($envName);
        if ($envVal !== false && trim($envVal) !== '') {
            return trim($envVal);
        }

        $keysFile = __DIR__ . '/keys.json';
        if (file_exists($keysFile)) {
            $keys = json_decode(file_get_contents($keysFile), true) ?: [];
            if (isset($keys[$jsonKey]) && trim((string)$keys[$jsonKey]) !== '') {
                return trim((string)$keys[$jsonKey]);
            }
        }

        return $default;
    }
}

