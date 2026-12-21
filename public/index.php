<?php
require_once __DIR__ . '/../api/_bootstrap.php';
header('Content-Type: text/html; charset=utf-8');

if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
$currentUser = $_SESSION['user'];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Koperasi Kampus — Dashboard UAP</title>
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: Arial, sans-serif;
      background: linear-gradient(180deg, #eef4fa 0%, #f7f7f7 220px);
      color: #222;
    }
    .wrap {
      max-width: 960px;
      margin: 24px auto 48px;
      padding: 0 16px;
      display: flex;
      flex-direction: column;
      gap: 16px;
    }
    .topbar {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      background: #fff;
      border: 1px solid #dde4ec;
      border-radius: 12px;
      padding: 14px 18px;
      box-shadow: 0 6px 20px rgba(31, 78, 121, 0.06);
    }
    .brand { display: flex; align-items: center; gap: 12px; }
    .logo {
      width: 42px; height: 42px; border-radius: 10px;
      background: #1f4e79; color: #fff;
      display: flex; align-items: center; justify-content: center;
      font-weight: bold; font-size: 17px;
    }
    .brand h2 { margin: 0; font-size: 19px; color: #1f4e79; }
    .brand p { margin: 2px 0 0; font-size: 12px; color: #666; }
    .session-box { display: flex; align-items: center; gap: 10px; font-size: 13px; }
    .logout-btn {
      padding: 8px 12px; border-radius: 8px;
      background: #fde2e1; color: #9e1c17;
      text-decoration: none; font-weight: bold; border: 1px solid #f5c2c0;
    }
    .logout-btn:hover { background: #fad0ce; }

    .msg {
      padding: 10px 14px; border-radius: 10px;
      background: #eef4fa; border: 1px solid #cfe0f0; color: #1f4e79;
      font-size: 13px;
    }
    .msg.error { background: #fde2e1; border-color: #f5c2c0; color: #9e1c17; }

    .stats {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .stat {
      background: #fff; border: 1px solid #dde4ec; border-radius: 10px;
      padding: 12px 16px;
      display: flex; justify-content: space-between; align-items: center;
    }
    .stat .label { font-size: 13px; color: #555; }
    .stat .val { font-size: 18px; font-weight: bold; color: #1f4e79; }

    .card {
      background: #fff; border: 1px solid #dde4ec;
      border-radius: 12px; padding: 18px;
      box-shadow: 0 4px 14px rgba(31, 78, 121, 0.04);
    }
    .card h3 { margin: 0 0 12px; font-size: 16px; color: #1f4e79; }
    .card h4 { margin: 14px 0 6px; font-size: 13px; color: #333; }

    .stack-form {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
    label { display: flex; flex-direction: column; font-size: 12px; font-weight: bold; color: #444; gap: 4px; }
    input, select, button {
      padding: 8px 10px; border: 1px solid #c5cdd6; border-radius: 8px; font-size: 13px;
    }
    input:focus, select:focus {
      outline: none; border-color: #1f4e79; box-shadow: 0 0 0 3px rgba(31, 78, 121, 0.12);
    }
    button { cursor: pointer; background: #1f4e79; color: #fff; border: none; font-weight: bold; }
    button:hover { background: #183d60; }
    button.secondary { background: #64748b; }
    button.secondary:hover { background: #475569; }
    button.danger { background: #b3261e; }
    button.danger:hover { background: #8f1d17; }
    button:disabled { background: #9fb3c8; cursor: not-allowed; }

    .table-wrap { overflow-x: auto; margin-top: 12px; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { border-bottom: 1px solid #e6ebf0; padding: 9px 8px; text-align: left; vertical-align: middle; }
    th { background: #f3f7fb; color: #1f4e79; font-weight: bold; white-space: nowrap; }
    tbody tr:hover { background: #f9fbfe; }
    .actions { display: flex; gap: 6px; flex-wrap: nowrap; }

    .badge { padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: bold; display: inline-block; }
    .aman { background: #e3f5e8; color: #1b6e32; }
    .menipis { background: #fff4d6; color: #8a5a00; }
    .habis { background: #fde2e1; color: #9e1c17; }
    .ai-omni { background: #e0f0ff; color: #154c79; }
    .ai-fallback { background: #fff4d6; color: #8a5a00; }

    .cart-item {
      display: flex; justify-content: space-between; align-items: center; gap: 8px;
      padding: 8px 10px; border: 1px solid #e6ebf0; border-radius: 8px; margin-bottom: 8px; font-size: 13px;
    }
    .cart-meta { display: flex; align-items: center; gap: 6px; }
    .warning { margin-top: 10px; font-size: 12px; color: #8a5a00; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    pre {
      background: #16202a; color: #e2e8f0; padding: 12px;
      border-radius: 8px; overflow: auto; font-size: 12px; margin: 10px 0 0;
    }
  </style>
</head>
<body>
  <div class="wrap">
    <header class="topbar">
      <div class="brand">
        <div class="logo">KK</div>
        <div>
          <h2>Koperasi Kampus</h2>
          <p>Panel Kasir, Stok &amp; Asisten AI (UAP)</p>
        </div>
      </div>
      <div class="session-box">
        <span class="badge aman"><?= htmlspecialchars($currentUser['username'] . ' · ' . $currentUser['role']) ?></span>
        <a href="logout.php" class="logout-btn">Logout</a>
      </div>
    </header>

    <div id="notif" class="msg">Siap digunakan. Sesi aktif untuk <strong><?= htmlspecialchars($currentUser['username']) ?></strong>.</div>

    <!-- Ringkasan ke bawah -->
    <section class="stats">
      <div class="stat"><span class="label">Total Barang</span><span class="val" id="statBarang">0</span></div>
      <div class="stat"><span class="label">Stok Menipis / Habis</span><span class="val" id="statLow">0</span></div>
      <div class="stat"><span class="label">Item Keranjang</span><span class="val" id="statCart">0</span></div>
      <div class="stat"><span class="label">Status AI Terakhir</span><span class="val" id="statAi" style="font-size:15px;">Belum diuji</span></div>
    </section>

    <!-- 1. Daftar & Filter Barang -->
    <section class="card">
      <h3>1. Daftar Barang</h3>
      <div class="stack-form">
        <label>Cari Nama <input type="text" id="filterQ" placeholder="pulpen, buku..."></label>
        <label>Kategori
          <select id="filterKat">
            <option value="">Semua</option>
            <option value="alat tulis">alat tulis</option>
            <option value="perlengkapan praktikum">perlengkapan praktikum</option>
            <option value="makanan">makanan</option>
          </select>
        </label>
        <label style="flex-direction:row;align-items:center;gap:6px;">
          <input type="checkbox" id="filterLow"> Stok menipis (low_stock=1)
        </label>
        <div class="row">
          <button type="button" onclick="loadBarang()">Filter</button>
        </div>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>No</th><th>Nama</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Min</th><th>Status</th><th>Aksi</th>
            </tr>
          </thead>
          <tbody id="barangBody"></tbody>
        </table>
      </div>
    </section>

    <!-- 2. Form Tambah / Edit Barang -->
    <section class="card">
      <h3>2. Tambah / Edit Barang</h3>
      <form id="barangForm" class="stack-form">
        <input type="hidden" name="id" id="barangId">
        <label>Nama Barang <input type="text" name="nama_barang" id="namaBarang" required></label>
        <label>Kategori <input type="text" name="kategori" id="kategoriBarang" placeholder="alat tulis" required></label>
        <label>Harga <input type="number" name="harga" id="hargaBarang" min="0" required></label>
        <label>Stok <input type="number" name="stok" id="stokBarang" min="0" required></label>
        <label>Stok Minimum <input type="number" name="stok_minimum" id="stokMinBarang" min="0" value="5" required></label>
        <div class="row">
          <button type="submit">Simpan Barang</button>
          <button type="button" class="secondary" onclick="resetBarangForm()">Reset</button>
        </div>
      </form>
    </section>

    <!-- 3. Transaksi & Pembatalan -->
    <section class="card">
      <h3>3. Keranjang Transaksi &amp; Pembatalan</h3>
      <div id="keranjangList">Belum ada item dipilih.</div>
      <div style="margin-top:10px;font-weight:bold;font-size:13px;" id="cartTotal">Total: Rp0</div>
      <div class="row" style="margin-top:12px;">
        <button type="button" onclick="submitTransaksi()">Proses Transaksi (POST)</button>
        <button type="button" class="secondary" onclick="clearCart()">Kosongkan</button>
      </div>
      <div class="stack-form" style="margin-top:14px;">
        <label>ID Transaksi Batal <input type="number" id="batalTrxId" min="1" placeholder="contoh: 1"></label>
        <div class="row">
          <button type="button" class="danger" onclick="batalkanTransaksi()">Batalkan Transaksi (PATCH)</button>
        </div>
      </div>
      <pre id="trxOutput">Hasil transaksi akan tampil di sini.</pre>
    </section>

    <!-- 4. Rekomendasi AI -->
    <section class="card">
      <h3>4. Rekomendasi Paket AI (OmniRoute)</h3>
      <form id="aiForm" class="stack-form">
        <label>Budget (Rp) <input type="number" id="aiBudget" value="30000" min="1" required></label>
        <label>Kebutuhan <input type="text" id="aiKebutuhan" value="kebutuhan kuliah & praktikum" required></label>
        <label style="flex-direction:row;align-items:center;gap:6px;">
          <input type="checkbox" id="aiDisable"> Matikan AI (simulasi fallback)
        </label>
        <div class="row">
          <button type="submit" id="aiSubmitBtn">Minta Rekomendasi</button>
        </div>
      </form>
      <div class="warning">
        <span id="aiSourceBadge"></span>
        <span id="aiWarning"></span>
      </div>
      <pre id="aiText">Belum ada rekomendasi.</pre>
      <h4>Draft Item (bisa diedit sebelum masuk keranjang)</h4>
      <div id="aiDrafts"></div>
      <button type="button" style="margin-top:10px;" onclick="applyDraftToCart()">Pindahkan Draft ke Keranjang</button>
    </section>
  </div>

<script>
const API = '../api';
let barangCache = [];
let cart = [];
let aiDraft = [];

const reqJson = async (url, opts = {}) => {
  const res = await fetch(url, {
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', ...(opts.headers || {}) },
    ...opts,
  });
  const data = await res.json().catch(() => ({}));
  return { status: res.status, data };
};

const showNotif = (text, isError = false) => {
  const el = document.getElementById('notif');
  el.textContent = text;
  el.classList.toggle('error', isError);
};

const fmtRp = (n) => 'Rp' + Number(n || 0).toLocaleString('id-ID');

function updateStats() {
  document.getElementById('statBarang').textContent = barangCache.length;
  const lowCount = barangCache.filter(b => b.status_stok === 'menipis' || b.status_stok === 'habis').length;
  document.getElementById('statLow').textContent = lowCount;
  const totalQty = cart.reduce((acc, c) => acc + Number(c.qty || 0), 0);
  document.getElementById('statCart').textContent = totalQty;
}

async function loadBarang() {
  const params = new URLSearchParams();
  const q = document.getElementById('filterQ').value.trim();
  const kat = document.getElementById('filterKat').value;
  const low = document.getElementById('filterLow').checked;
  if (q) params.set('q', q);
  if (kat) params.set('kategori', kat);
  if (low) params.set('low_stock', '1');

  const { data } = await reqJson(`${API}/barang.php?${params.toString()}`);
  barangCache = data.data || [];
  updateStats();

  const tbody = document.getElementById('barangBody');
  tbody.innerHTML = barangCache.map((b, i) => {
    const stok = Number(b.stok);
    const badgeClass = b.status_stok === 'habis' ? 'habis' : (b.status_stok === 'menipis' ? 'menipis' : 'aman');
    return `
      <tr>
        <td>${i + 1}</td>
        <td><strong>${b.nama_barang}</strong><br><span style="color:#777;font-size:11px;">ID #${b.id}</span></td>
        <td>${b.kategori}</td>
        <td>${fmtRp(b.harga)}</td>
        <td>${stok}</td>
        <td>${b.stok_minimum}</td>
        <td><span class="badge ${badgeClass}">${b.status_stok}</span></td>
        <td>
          <div class="actions">
            <button type="button" ${stok === 0 ? 'disabled' : ''} onclick="addCart(${b.id})">+ Jual</button>
            <button type="button" class="secondary" onclick='editBarang(${JSON.stringify(b)})'>Edit</button>
          </div>
        </td>
      </tr>
    `;
  }).join('') || '<tr><td colspan="8">Tidak ada data barang.</td></tr>';
}

function editBarang(b) {
  document.getElementById('barangId').value = b.id;
  document.getElementById('namaBarang').value = b.nama_barang;
  document.getElementById('kategoriBarang').value = b.kategori;
  document.getElementById('hargaBarang').value = b.harga;
  document.getElementById('stokBarang').value = b.stok;
  document.getElementById('stokMinBarang').value = b.stok_minimum;
  document.getElementById('namaBarang').focus();
}

function resetBarangForm() {
  document.getElementById('barangForm').reset();
  document.getElementById('barangId').value = '';
}

document.getElementById('barangForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const payload = Object.fromEntries(new FormData(e.target).entries());
  const { status, data } = await reqJson(`${API}/barang.php`, {
    method: 'POST',
    body: JSON.stringify(payload),
  });
  showNotif(data.ok ? `Barang tersimpan (HTTP ${status})` : `Gagal simpan barang: ${data.message}`, !data.ok);
  if (data.ok) { resetBarangForm(); loadBarang(); }
});

function addCart(id) {
  const b = barangCache.find(x => Number(x.id) === Number(id));
  if (!b || Number(b.stok) <= 0) return;
  const found = cart.find(x => x.barang_id === Number(id));
  if (found) found.qty = Math.min(Number(b.stok), found.qty + 1);
  else cart.push({ barang_id: Number(id), nama: b.nama_barang, harga: Number(b.harga), qty: 1 });
  renderCart();
}

function clearCart() {
  cart = [];
  renderCart();
}

function renderCart() {
  updateStats();
  const el = document.getElementById('keranjangList');
  if (!cart.length) {
    el.textContent = 'Belum ada item dipilih.';
    document.getElementById('cartTotal').textContent = 'Total: Rp0';
    return;
  }
  let total = 0;
  el.innerHTML = cart.map((c, i) => {
    const subtotal = Number(c.harga) * Number(c.qty);
    total += subtotal;
    return `
      <div class="cart-item">
        <div><strong>${c.nama}</strong><br><span style="color:#666;font-size:12px;">${fmtRp(c.harga)} · Subtotal ${fmtRp(subtotal)}</span></div>
        <div class="cart-meta">
          <input type="number" min="1" value="${c.qty}" onchange="cart[${i}].qty=Math.max(1,Number(this.value));renderCart()" style="width:62px">
          <button type="button" class="danger" onclick="cart.splice(${i},1);renderCart()">x</button>
        </div>
      </div>
    `;
  }).join('');
  document.getElementById('cartTotal').textContent = `Total: ${fmtRp(total)}`;
}

async function submitTransaksi() {
  if (!cart.length) return showNotif('Keranjang masih kosong.', true);
  const { status, data } = await reqJson(`${API}/transaksi.php`, {
    method: 'POST',
    body: JSON.stringify({ items: cart.map(c => ({ barang_id: c.barang_id, qty: c.qty })) }),
  });
  document.getElementById('trxOutput').textContent = JSON.stringify({ status, ...data }, null, 2);
  if (data.ok) {
    if (data.transaksi_id) document.getElementById('batalTrxId').value = data.transaksi_id;
    clearCart();
    loadBarang();
    showNotif(`Transaksi berhasil (HTTP ${status})`);
  } else {
    showNotif(data.message || `Transaksi gagal (HTTP ${status})`, true);
  }
}

async function batalkanTransaksi() {
  const trxId = Number(document.getElementById('batalTrxId').value);
  if (!trxId) return showNotif('Masukkan ID transaksi yang mau dibatalkan.', true);
  const { status, data } = await reqJson(`${API}/transaksi.php`, {
    method: 'PATCH',
    body: JSON.stringify({ transaksi_id: trxId, status: 'batal' }),
  });
  document.getElementById('trxOutput').textContent = JSON.stringify({ status, ...data }, null, 2);
  if (data.ok) {
    loadBarang();
    showNotif(`Transaksi #${trxId} dibatalkan & stok dikembalikan.`);
  } else {
    showNotif(data.message || `Gagal membatalkan transaksi (HTTP ${status})`, true);
  }
}

document.getElementById('aiForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = document.getElementById('aiSubmitBtn');
  btn.disabled = true;
  btn.textContent = 'Memproses...';
  const disableAi = document.getElementById('aiDisable').checked;

  try {
    const { data } = await reqJson(`${API}/ai_rekomendasi.php`, {
      method: 'POST',
      body: JSON.stringify({
        budget: Number(document.getElementById('aiBudget').value),
        kebutuhan: document.getElementById('aiKebutuhan').value.trim(),
        disable_ai: disableAi,
      }),
    });

    const source = data.source || 'unknown';
    const badge = document.getElementById('aiSourceBadge');
    badge.className = 'badge ' + (source === 'omniroute' ? 'ai-omni' : 'ai-fallback');
    badge.textContent = source.toUpperCase();
    document.getElementById('statAi').textContent = source.toUpperCase();

    document.getElementById('aiWarning').textContent = data.warning || '';
    document.getElementById('aiText').textContent = data.ai_text || JSON.stringify(data, null, 2);
    aiDraft = Array.isArray(data.rekomendasi) ? data.rekomendasi : [];
    renderAiDrafts();
  } finally {
    btn.disabled = false;
    btn.textContent = 'Minta Rekomendasi';
  }
});

function renderAiDrafts() {
  const el = document.getElementById('aiDrafts');
  if (!aiDraft.length) { el.textContent = 'Tidak ada draft item.'; return; }
  el.innerHTML = aiDraft.map((d, i) => `
    <div class="cart-item">
      <div>${d.nama_barang} (${fmtRp(d.harga)})</div>
      <input type="number" min="1" value="${d.qty || 1}" onchange="aiDraft[${i}].qty=Math.max(1,Number(this.value))" style="width:62px">
    </div>
  `).join('');
}

function applyDraftToCart() {
  for (const d of aiDraft) {
    const qty = Math.max(1, Number(d.qty || 1));
    const found = cart.find(c => c.barang_id === Number(d.barang_id));
    if (found) found.qty += qty;
    else cart.push({ barang_id: Number(d.barang_id), nama: d.nama_barang, harga: Number(d.harga), qty });
  }
  renderCart();
  showNotif('Draft AI dipindahkan ke keranjang.');
}

loadBarang();
</script>
</body>
</html>
