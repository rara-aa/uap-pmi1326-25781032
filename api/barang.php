<?php
require_once __DIR__ . '/_bootstrap.php';

$pdo = getDb();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $q = trim($_GET['q'] ?? '');
    $kategori = trim($_GET['kategori'] ?? '');
    $lowStock = ($_GET['low_stock'] ?? '') === '1';

    $sql = 'SELECT id, nama_barang, kategori, harga, stok, stok_minimum, updated_at FROM barang WHERE 1=1';
    $params = [];

    if ($q !== '') {
        $sql .= ' AND nama_barang LIKE ?';
        $params[] = '%' . $q . '%';
    }
    if ($kategori !== '') {
        $sql .= ' AND kategori = ?';
        $params[] = $kategori;
    }
    if ($lowStock) {
        $sql .= ' AND stok <= stok_minimum';
    }
    $sql .= ' ORDER BY nama_barang ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();

    foreach ($items as &$row) {
        $row['status_stok'] = ((int)$row['stok'] === 0)
            ? 'habis'
            : (((int)$row['stok'] <= (int)$row['stok_minimum']) ? 'menipis' : 'aman');
    }

    jsonResponse(200, ['ok' => true, 'data' => $items]);
}

if ($method === 'POST') {
    requireStaff();
    $in = getJsonInput();

    $id = isset($in['id']) ? (int)$in['id'] : 0;
    $nama = trim($in['nama_barang'] ?? '');
    $kategori = trim($in['kategori'] ?? '');
    $harga = (int)($in['harga'] ?? -1);
    $stok = (int)($in['stok'] ?? -1);
    $stokMin = (int)($in['stok_minimum'] ?? 5);

    if ($nama === '' || $kategori === '' || $harga < 0 || $stok < 0 || $stokMin < 0) {
        jsonResponse(400, ['ok' => false, 'message' => 'Data barang tidak valid']);
    }

    if ($id > 0) {
        $stmt = $pdo->prepare(
            'UPDATE barang SET nama_barang = ?, kategori = ?, harga = ?, stok = ?, stok_minimum = ? WHERE id = ?'
        );
        $stmt->execute([$nama, $kategori, $harga, $stok, $stokMin, $id]);
        jsonResponse(200, ['ok' => true, 'message' => 'Barang diperbarui', 'id' => $id]);
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO barang (nama_barang, kategori, harga, stok, stok_minimum) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$nama, $kategori, $harga, $stok, $stokMin]);
        jsonResponse(201, ['ok' => true, 'message' => 'Barang ditambahkan', 'id' => (int)$pdo->lastInsertId()]);
    }
}

jsonResponse(405, ['ok' => false, 'message' => 'Metode tidak didukung']);
