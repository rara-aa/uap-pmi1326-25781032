<?php
require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, ['ok' => false, 'message' => 'Gunakan metode POST']);
}

$in = getJsonInput();
$budget = (int)($in['budget'] ?? 0);
$kebutuhan = trim($in['kebutuhan'] ?? 'paket kebutuhan kuliah');

if ($budget <= 0) {
    jsonResponse(400, ['ok' => false, 'message' => 'Budget harus lebih dari 0']);
}

$pdo = getDb();
$stmt = $pdo->query('SELECT id, nama_barang, kategori, harga, stok FROM barang WHERE stok > 0 ORDER BY harga ASC');
$tersedia = $stmt->fetchAll();

// Fallback lokal (selalu pakai stok > 0 dan tidak melebihi budget)
$fallbackItems = [];
$sisa = $budget;
foreach ($tersedia as $b) {
    $harga = (int)$b['harga'];
    if ($harga <= $sisa) {
        $fallbackItems[] = [
            'barang_id' => (int)$b['id'],
            'nama_barang' => $b['nama_barang'],
            'harga' => $harga,
            'qty' => 1,
        ];
        $sisa -= $harga;
    }
}

$env = require __DIR__ . '/../config/env.php';
$baseUrl = rtrim((string)($env['OMNI_BASE_URL'] ?? 'https://omni.ib-center.com/v1'), '/');
$apiKey = trim((string)($env['OMNI_API_KEY'] ?? ''));
$model = trim((string)($env['OMNI_MODEL'] ?? ''));

if ($apiKey === '' || str_starts_with($apiKey, 'sk-...') || $apiKey === 'ISI_DARI_RUANG_UJIAN' || $model === '' || $model === '...') {
    jsonResponse(200, [
        'ok' => true,
        'source' => 'fallback',
        'warning' => 'API key / model OmniRoute belum diisi; menampilkan rekomendasi manual dari stok tersedia.',
        'rekomendasi' => $fallbackItems,
    ]);
}

$prompt = "Budget pembeli: Rp{$budget}. Kebutuhan: {$kebutuhan}. "
    . "Pilih rekomendasi paket HANYA dari daftar stok tersedia berikut (jangan pakai barang stok 0): "
    . json_encode($tersedia, JSON_UNESCAPED_UNICODE);

$payload = json_encode([
    'model' => $model,
    'messages' => [
        ['role' => 'system', 'content' => 'Kamu asisten kasir koperasi kampus. Jawab ringkas dalam bahasa Indonesia.'],
        ['role' => 'user', 'content' => $prompt],
    ],
    'temperature' => 0.3,
]);

$ch = curl_init($baseUrl . '/chat/completions');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 12,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $apiKey,
        'Content-Type: application/json',
    ],
]);

$rawRes = curl_exec($ch);
$curlErr = curl_error($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($rawRes === false || $httpCode >= 400) {
    jsonResponse(200, [
        'ok' => true,
        'source' => 'fallback',
        'warning' => 'OmniRoute gagal/timeout (' . ($curlErr ?: "HTTP {$httpCode}") . '). Pakai saran manual.',
        'rekomendasi' => $fallbackItems,
    ]);
}

$decoded = json_decode($rawRes, true);
$aiText = $decoded['choices'][0]['message']['content'] ?? '';

jsonResponse(200, [
    'ok' => true,
    'source' => 'omniroute',
    'ai_text' => $aiText,
    'rekomendasi' => $fallbackItems,
]);
