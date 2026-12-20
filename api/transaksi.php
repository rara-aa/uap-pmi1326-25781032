<?php
require_once __DIR__ . '/_bootstrap.php';

$pdo = getDb();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $staff = requireStaff();
    $in = getJsonInput();
    $items = $in['items'] ?? [];

    if (!is_array($items) || count($items) === 0) {
        jsonResponse(400, ['ok' => false, 'message' => 'Items transaksi wajib diisi']);
    }

    $pdo->beginTransaction();
    try {
        $total = 0;
        $resolved = [];

        foreach ($items as $item) {
            $barangId = (int)($item['barang_id'] ?? 0);
            $qty = (int)($item['qty'] ?? 0);
            if ($barangId <= 0 || $qty <= 0) {
                throw new RuntimeException('barang_id atau qty tidak valid');
            }

            $stmt = $pdo->prepare('SELECT id, nama_barang, harga, stok FROM barang WHERE id = ? FOR UPDATE');
            $stmt->execute([$barangId]);
            $barang = $stmt->fetch();

            if (!$barang) {
                throw new RuntimeException("Barang ID {$barangId} tidak ditemukan");
            }
            if ((int)$barang['stok'] === 0) {
                throw new RuntimeException("Stok {$barang['nama_barang']} habis (0), tidak bisa dijual");
            }
            if ((int)$barang['stok'] < $qty) {
                throw new RuntimeException("Stok {$barang['nama_barang']} tidak cukup");
            }

            $harga = (int)$barang['harga'];
            $total += $harga * $qty;
            $resolved[] = ['barang_id' => $barangId, 'qty' => $qty, 'harga' => $harga];

            $upd = $pdo->prepare('UPDATE barang SET stok = stok - ? WHERE id = ?');
            $upd->execute([$qty, $barangId]);
        }

        $insTrx = $pdo->prepare('INSERT INTO transaksi (user_id, status, total_harga) VALUES (?, "selesai", ?)');
        $insTrx->execute([(int)$staff['id'], $total]);
        $trxId = (int)$pdo->lastInsertId();

        $insItem = $pdo->prepare(
            'INSERT INTO transaksi_item (transaksi_id, barang_id, qty, harga_satuan) VALUES (?, ?, ?, ?)'
        );
        foreach ($resolved as $r) {
            $insItem->execute([$trxId, $r['barang_id'], $r['qty'], $r['harga']]);
        }

        $pdo->commit();
        jsonResponse(201, ['ok' => true, 'transaksi_id' => $trxId, 'total_harga' => $total]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonResponse(400, ['ok' => false, 'message' => $e->getMessage()]);
    }
}

if ($method === 'PATCH') {
    requireStaff();
    $in = getJsonInput();
    $trxId = (int)($in['transaksi_id'] ?? 0);
    $status = $in['status'] ?? '';

    if ($trxId <= 0 || $status !== 'batal') {
        jsonResponse(400, ['ok' => false, 'message' => 'transaksi_id dan status=batal wajib diisi']);
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id, status FROM transaksi WHERE id = ? FOR UPDATE');
        $stmt->execute([$trxId]);
        $trx = $stmt->fetch();

        if (!$trx) {
            throw new RuntimeException('Transaksi tidak ditemukan');
        }
        if ($trx['status'] === 'batal') {
            throw new RuntimeException('Transaksi sudah dibatalkan');
        }

        $itemsStmt = $pdo->prepare('SELECT barang_id, qty FROM transaksi_item WHERE transaksi_id = ?');
        $itemsStmt->execute([$trxId]);
        $items = $itemsStmt->fetchAll();

        $updStok = $pdo->prepare('UPDATE barang SET stok = stok + ? WHERE id = ?');
        foreach ($items as $it) {
            $updStok->execute([(int)$it['qty'], (int)$it['barang_id']]);
        }

        $updTrx = $pdo->prepare('UPDATE transaksi SET status = "batal" WHERE id = ?');
        $updTrx->execute([$trxId]);

        $pdo->commit();
        jsonResponse(200, ['ok' => true, 'message' => 'Transaksi dibatalkan & stok dikembalikan']);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonResponse(400, ['ok' => false, 'message' => $e->getMessage()]);
    }
}

jsonResponse(405, ['ok' => false, 'message' => 'Metode tidak didukung']);
