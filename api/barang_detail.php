<?php
require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(405, ['ok' => false, 'message' => 'Gunakan metode GET']);
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    jsonResponse(400, ['ok' => false, 'message' => 'Parameter id wajib diisi']);
}

$pdo = getDb();
$stmt = $pdo->prepare('SELECT * FROM barang WHERE id = ?');
$stmt->execute([$id]);
$barang = $stmt->fetch();

if (!$barang) {
    jsonResponse(404, ['ok' => false, 'message' => 'Barang tidak ditemukan']);
}

$histStmt = $pdo->prepare(
    'SELECT t.id AS transaksi_id, t.status, t.created_at, ti.qty, ti.harga_satuan
     FROM transaksi_item ti
     JOIN transaksi t ON t.id = ti.transaksi_id
     WHERE ti.barang_id = ?
     ORDER BY t.created_at DESC'
);
$histStmt->execute([$id]);

jsonResponse(200, [
    'ok' => true,
    'barang' => $barang,
    'riwayat' => $histStmt->fetchAll(),
]);
