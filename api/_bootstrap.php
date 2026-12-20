<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function jsonResponse(int $status, array $payload): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function getJsonInput(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function getDb(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $envFile = __DIR__ . '/../config/env.php';
    if (!file_exists($envFile)) {
        jsonResponse(500, ['ok' => false, 'message' => 'config/env.php tidak ditemukan']);
    }
    $env = require $envFile;

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $env['DB_HOST'] ?? '127.0.0.1',
        $env['DB_PORT'] ?? '3307',
        $env['DB_NAME'] ?? 'koperasi_uap'
    );

    $pdo = new PDO($dsn, $env['DB_USER'] ?? 'root', $env['DB_PASS'] ?? '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdo;
}

function requireStaff(): array {
    if (empty($_SESSION['user'])) {
        jsonResponse(401, ['ok' => false, 'message' => 'Login pengurus/penjaga diperlukan']);
    }
    return $_SESSION['user'];
}
