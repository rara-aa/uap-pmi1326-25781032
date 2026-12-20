<?php
// api/ai.php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method tidak diizinkan. Gunakan POST.']);
    exit;
}

// 1. Baca konfigurasi dari config/env.php (tidak di-commit)
$envPath = __DIR__ . '/../config/env.php';
if (!file_exists($envPath)) {
    http_response_code(500);
    echo json_encode(['error' => 'File config/env.php tidak ditemukan.']);
    exit;
}
$env = require $envPath;

// 2. Ambil & validasi input JSON
$rawBody = file_get_contents('php://input');
$input   = json_decode($rawBody, true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['error' => 'Body harus berupa JSON yang valid.']);
    exit;
}

$prompt = trim($input['prompt'] ?? '');
if ($prompt === '') {
    http_response_code(422);
    echo json_encode(['error' => 'Field prompt wajib diisi.']);
    exit;
}

$baseUrl = rtrim($env['OMNI_BASE_URL'] ?? 'http://127.0.0.1:20128/v1', '/');
$apiKey  = trim($env['OMNI_API_KEY'] ?? '');
$model   = trim($env['OMNI_MODEL'] ?? '');

if ($apiKey === '' || $model === '') {
    http_response_code(500);
    echo json_encode(['error' => 'OMNI_API_KEY atau OMNI_MODEL belum diisi di config/env.php.']);
    exit;
}

// 3. Susun payload OpenAI-compatible untuk OmniRoute
$payload = [
    'model' => $model,
    'messages' => [
        ['role' => 'system', 'content' => 'Jawab ringkas, jelas, dan dalam Bahasa Indonesia.'],
        ['role' => 'user', 'content' => $prompt],
    ],
];

// 4. Kirim request via cURL
$ch = curl_init($baseUrl . '/chat/completions');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey,
    ],
    CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
    CURLOPT_TIMEOUT        => 30,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

// 5. Error handling JSON yang rapi
if ($response === false || $curlErr !== '') {
    http_response_code(502);
    echo json_encode([
        'error'  => 'Gagal terhubung ke OmniRoute',
        'detail' => $curlErr,
    ]);
    exit;
}

$decoded = json_decode($response, true);
if ($httpCode < 200 || $httpCode >= 300) {
    http_response_code($httpCode ?: 500);
    echo json_encode([
        'error'  => 'OmniRoute mengembalikan error',
        'status' => $httpCode,
        'detail' => $decoded ?? $response,
    ]);
    exit;
}

$reply = $decoded['choices'][0]['message']['content'] ?? '';

echo json_encode([
    'success' => true,
    'model'   => $model,
    'reply'   => $reply,
], JSON_UNESCAPED_UNICODE);
