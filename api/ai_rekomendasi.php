<?php
require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, ['ok' => false, 'message' => 'Gunakan metode POST']);
}

$in = getJsonInput();
$budget = (int)($in['budget'] ?? 0);
$kebutuhan = trim((string)($in['kebutuhan'] ?? 'paket kebutuhan kuliah'));
$forceFallback = !empty($in['disable_ai']) || (($in['mode'] ?? '') === 'fallback');

if ($budget <= 0) {
    jsonResponse(400, ['ok' => false, 'message' => 'Budget harus lebih dari 0']);
}

$pdo = getDb();
$stmt = $pdo->query('SELECT id, nama_barang, kategori, harga, stok FROM barang WHERE stok > 0 ORDER BY harga ASC');
$tersedia = $stmt->fetchAll();

function buildManualRecommendation(array $tersedia, int $budget, string $kebutuhan): array {
    $keywords = preg_split('/[\s,&+\/-]+/', mb_strtolower($kebutuhan));
    $keywords = array_values(array_filter($keywords, fn($w) => mb_strlen($w) >= 3));

    // Prioritaskan barang yang cocok dengan kebutuhan, lalu harga termurah
    usort($tersedia, function ($a, $b) use ($keywords) {
        $scoreA = 0;
        $scoreB = 0;
        $hayA = mb_strtolower(($a['nama_barang'] ?? '') . ' ' . ($a['kategori'] ?? ''));
        $hayB = mb_strtolower(($b['nama_barang'] ?? '') . ' ' . ($b['kategori'] ?? ''));
        foreach ($keywords as $kw) {
            if (str_contains($hayA, $kw)) $scoreA++;
            if (str_contains($hayB, $kw)) $scoreB++;
        }
        if ($scoreA !== $scoreB) return $scoreB <=> $scoreA;
        return ((int)$a['harga']) <=> ((int)$b['harga']);
    });

    $items = [];
    $sisa = $budget;
    foreach ($tersedia as $b) {
        $harga = (int)$b['harga'];
        if ($harga > 0 && $harga <= $sisa) {
            $items[] = [
                'barang_id' => (int)$b['id'],
                'nama_barang' => $b['nama_barang'],
                'harga' => $harga,
                'qty' => 1,
            ];
            $sisa -= $harga;
        }
    }

    $total = $budget - $sisa;
    $names = array_map(fn($x) => "{$x['nama_barang']} (Rp" . number_format($x['harga'], 0, ',', '.') . ")", $items);
    $summary = $items
        ? "Rekomendasi manual untuk \"{$kebutuhan}\": " . implode(', ', $names) . ". Total: Rp" . number_format($total, 0, ',', '.') . " (sisa budget Rp" . number_format($sisa, 0, ',', '.') . ")."
        : "Tidak ada barang dengan stok tersedia yang muat dalam budget Rp" . number_format($budget, 0, ',', '.') . ".";

    return ['items' => $items, 'summary' => $summary];
}

$manual = buildManualRecommendation($tersedia, $budget, $kebutuhan);
$fallbackItems = $manual['items'];

$env = require __DIR__ . '/../config/env.php';
$baseUrl = rtrim((string)($env['OMNI_BASE_URL'] ?? 'https://omni.ib-center.com/v1'), '/');
$apiKey = trim((string)($env['OMNI_API_KEY'] ?? ''));
$model = trim((string)($env['OMNI_MODEL'] ?? ''));

$missingConfig = (
    $apiKey === '' ||
    str_starts_with($apiKey, 'sk-...') ||
    $apiKey === 'ISI_DARI_RUANG_UJIAN' ||
    $model === '' ||
    $model === '...'
);

if ($forceFallback || $missingConfig) {
    jsonResponse(200, [
        'ok' => true,
        'source' => 'fallback',
        'warning' => $forceFallback
            ? 'AI dimatikan (mode fallback aktif); menampilkan rekomendasi manual dari stok tersedia.'
            : 'API key / model OmniRoute belum diisi; menampilkan rekomendasi manual dari stok tersedia.',
        'ai_text' => $manual['summary'],
        'rekomendasi' => $fallbackItems,
    ]);
}

$ringkasStok = array_map(fn($b) => [
    'id' => (int)$b['id'],
    'nama' => $b['nama_barang'],
    'kategori' => $b['kategori'],
    'harga' => (int)$b['harga'],
    'stok' => (int)$b['stok'],
], array_slice($tersedia, 0, 25));

$prompt = "Budget pembeli: Rp{$budget}. Kebutuhan: {$kebutuhan}. "
    . "Pilih rekomendasi paket HANYA dari stok berikut (stok > 0, total <= budget): "
    . json_encode($ringkasStok, JSON_UNESCAPED_UNICODE);

$payload = json_encode([
    'model' => $model,
    'messages' => [
        ['role' => 'system', 'content' => 'Kamu asisten kasir koperasi kampus. Jawab ringkas dalam bahasa Indonesia.'],
        ['role' => 'user', 'content' => $prompt],
    ],
    'temperature' => 0.3,
    'max_tokens' => 250,
]);

$maxAttempts = 2;
$rawRes = false;
$curlErr = '';
$httpCode = 0;

for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
    $ch = curl_init($baseUrl . '/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
        ],
    ]);

    $rawRes = curl_exec($ch);
    $curlErr = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $isTransient = ($rawRes === false) || in_array($httpCode, [429, 502, 503, 504], true);
    if (!$isTransient || $attempt === $maxAttempts) {
        break;
    }
    usleep(500000); // jeda 0.5 detik sebelum 1x retry
}

if ($rawRes === false || $httpCode >= 400) {
    $reason = $curlErr ?: "HTTP {$httpCode}";
    $hint = $httpCode === 429 ? 'Rate limit OmniRoute tercapai; coba lagi beberapa saat.' : 'OmniRoute gagal/timeout.';
    jsonResponse(200, [
        'ok' => true,
        'source' => 'fallback',
        'warning' => "{$hint} ({$reason}). Pakai saran manual.",
        'ai_text' => $manual['summary'],
        'rekomendasi' => $fallbackItems,
    ]);
}

$decoded = json_decode($rawRes, true);
$aiText = trim((string)($decoded['choices'][0]['message']['content'] ?? ''));

jsonResponse(200, [
    'ok' => true,
    'source' => 'omniroute',
    'ai_text' => $aiText !== '' ? $aiText : $manual['summary'],
    'rekomendasi' => $fallbackItems,
]);
