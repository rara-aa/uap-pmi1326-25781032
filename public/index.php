<?php
session_start();
$currentUser = $_SESSION['user'] ?? null;
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Koperasi Kampus — UAP</title>
  <style>
    body { font-family: Arial, sans-serif; max-width: 1100px; margin: 24px auto; padding: 0 16px; background: #f7f7f7; color: #222; }
    .card { background: #fff; border: 1px solid #ddd; border-radius: 8px; padding: 16px; margin-bottom: 16px; }
    .row { display: flex; gap: 12px; flex-wrap: wrap; align-items: end; }
    label { display: flex; flex-direction: column; font-size: 13px; gap: 4px; }
    input, select, button { padding: 8px 10px; border: 1px solid #bbb; border-radius: 6px; font-size: 14px; }
    button { cursor: pointer; background: #1f4e79; color: #fff; border: none; }
    button.secondary { background: #666; }
    button.danger { background: #b3261e; }
    button:disabled { background: #ccc; cursor: not-allowed; }
    table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 14px; }
    th, td { border: 1px solid #e0e0e0; padding: 8px; text-align: left; }
    th { background: #f0f4f8; }
    .badge { padding: 2px 8px; border-radius: 12px; font-size: 12px; font-weight: bold; }
    .aman { background: #e3f5e8; color: #1b6e32; }
    .menipis { background: #fff4d6; color: #8a5a00; }
    .habis { background: #fde2e1; color: #9e1c17; }
    .msg { padding: 10px; border-radius: 6px; background: #eef4fa; margin-bottom: 12px; font-size: 14px; }
    pre { background: #1e1e1e; color: #d4d4d4; padding: 10px; border-radius: 6px; overflow: auto; font-size: 12px; }
  </style>
</head>
<body>
  <h2>Koperasi Kampus — Panel Kasir & AI</h2>
  <div id="notif" class="msg">
    Status sesi: <strong id="sessionInfo"><?= $currentUser ? htmlspecialchars($currentUser['username'] . ' (' . $currentUser['role'] . ')') : 'Belum login (mode pembeli / baca saja)' ?></strong>
  </div>

  <!-- 1. Login Pengurus/Penjaga -->
  <div class="card">
    <h3>1. Login Pengurus / Penjaga</h3>
    <form id="loginForm" class="row">
      <label>Username <input type="text" name="username" value="admin_koperasi" required></label>
      <label>Password <input type="password" name="password" required></label>
      <button type="submit">Login</button>
    </form>
  </div>

  <!-- 2. Daftar & Filter Barang -->
  <div class="card">
    <h3>2. Daftar Barang</h3>
    <div class="row">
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
      <button type="button" onclick="loadBarang()">Filter</button>
    </div>
    <table>
      <thead>
        <tr>
          <th>ID</th><th>Nama</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Min</th><th>Status</th><th>Aksi</th>
        </tr>
      </thead>
      <tbody id="barangBody"></tbody>
    </table>
  </div>

  <!-- 3. Form Tambah / Edit Barang -->
  <div class="card">
    <h3>3. Tambah / Edit Barang</h3>
    <form id="barangForm" class="row">
      <input type="hidden" name="id" id="barangId">
      <label>Nama Barang <input type="text" name="nama_barang" id="namaBarang" required></label>
      <label>Kategori <input type="text" name="kategori" id="kategoriBarang" placeholder="alat tulis" required></label>
      <label>Harga <input type="number" name="harga" id="hargaBarang" min="0" required></label>
      <label>Stok <input type="number" name="stok" id="stokBarang" min="0" required></label>
      <label>Stok Minimum <input type="number" name="stok_minimum" id="stokMinBarang" min="0" value="5" required></label>
      <button type="submit">Simpan Barang</button>
      <button type="button" class="secondary" onclick="resetBarangForm()">Reset</button>
    </form>
  </div>

  <!-- 4. Transaksi & Pembatalan -->
  <div class="card">
    <h3>4. Keranjang Transaksi & Pembatalan</h3>
    <div id="keranjangList">Belum ada item dipilih.</div>
    <div style="margin-top:10px;" class="row">
      <button type="button" onclick="submitTransaksi()">Proses Transaksi (POST)</button>
      <label>ID Transaksi Batal <input type="number" id="batalTrxId" min="1" placeholder="contoh: 1"></label>
      <button type="button" class="danger" onclick="batalkanTransaksi()">Batalkan Transaksi (PATCH)</button>
    </div>
    <pre id="trxOutput">Hasil transaksi akan tampil di sini.</pre>
  </div>

  <!-- 5. Rekomendasi AI -->
  <div class="card">
    <h3>5. Rekomendasi Paket AI (OmniRoute)</h3>
    <form id="aiForm" class="row">
      <label>Budget (Rp) <input type="number" id="aiBudget" value="30000" min="1" required></label>
      <label>Kebutuhan <input type="text" id="aiKebutuhan" value="kebutuhan kuliah & praktikum" required></label>
      <button type="submit">Minta Rekomendasi</button>
    </form>
    <div id="aiWarning" style="margin-top:8px;color:#8a5a00;"></div>
    <pre id="aiText" style="margin-top:8px;">Belum ada rekomendasi.</pre>
    <h4>Draft Item (bisa diedit sebelum masuk keranjang)</h4>
    <div id="aiDrafts"></div>
    <button type="button" style="margin-top:8px;" onclick="applyDraftToCart()">Pindahkan Draft ke Keranjang</button>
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

const showNotif = (text) => { document.getElementById('notif').innerHTML = text; };

document.getElementById('loginForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  const { status, data } = await reqJson(`${API}/auth/login.php`, {
    method: 'POST',
    body: JSON.stringify(Object.fromEntries(fd.entries())),
  });
  if (data.ok) {
    document.getElementById('sessionInfo').textContent = `${data.user.username} (${data.user.role})`;
    showNotif(`Login sukses sebagai <strong>${data.user.username}</strong>`);
  } else {
    showNotif(`Login gagal (${status}): ${data.message || 'error'}`);
  }
});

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
  const tbody = document.getElementById('barangBody');
  tbody.innerHTML = barangCache.map(b => {
    const stok = Number(b.stok);
    const badgeClass = b.status_stok === 'habis' ? 'habis' : (b.status_stok === 'menipis' ? 'menipis' : 'aman');
    return `
      <tr>
        <td>${b.id}</td>
        <td>${b.nama_barang}</td>
        <td>${b.kategori}</td>
        <td>Rp${Number(b.harga).toLocaleString('id-ID')}</td>
        <td>${stok}</td>
        <td>${b.stok_minimum}</td>
        <td><span class="badge ${badgeClass}">${b.status_stok}</span></td>
        <td>
          <button type="button" ${stok === 0 ? 'disabled' : ''} onclick="addCart(${b.id})">+ Jual</button>
          <button type="button" class="secondary" onclick='editBarang(${JSON.stringify(b)})'>Edit</button>
        </td>
      </tr>
    `;
  }).join('');
}

function editBarang(b) {
  document.getElementById('barangId').value = b.id;
  document.getElementById('namaBarang').value = b.nama_barang;
  document.getElementById('kategoriBarang').value = b.kategori;
  document.getElementById('hargaBarang').value = b.harga;
  document.getElementById('stokBarang').value = b.stok;
  document.getElementById('stokMinBarang').value = b.stok_minimum;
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
  showNotif(data.ok ? `Barang tersimpan (HTTP ${status})` : `Gagal simpan barang: ${data.message}`);
  if (data.ok) { resetBarangForm(); loadBarang(); }
});

function addCart(id) {
  const b = barangCache.find(x => Number(x.id) === Number(id));
  if (!b || Number(b.stok) <= 0) return;
  const found = cart.find(x => x.barang_id === Number(id));
  if (found) found.qty += 1;
  else cart.push({ barang_id: Number(id), nama: b.nama_barang, harga: Number(b.harga), qty: 1 });
  renderCart();
}

function renderCart() {
  const el = document.getElementById('keranjangList');
  if (!cart.length) { el.textContent = 'Belum ada item dipilih.'; return; }
  el.innerHTML = cart.map((c, i) =>
    `<div>${c.nama} — qty: <input type="number" min="1" value="${c.qty}" onchange="cart[${i}].qty=Number(this.value)" style="width:65px"> (Rp${c.harga.toLocaleString('id-ID')})</div>`
  ).join('');
}

async function submitTransaksi() {
  if (!cart.length) return showNotif('Keranjang masih kosong.');
  const { status, data } = await reqJson(`${API}/transaksi.php`, {
    method: 'POST',
    body: JSON.stringify({ items: cart.map(c => ({ barang_id: c.barang_id, qty: c.qty })) }),
  });
  document.getElementById('trxOutput').textContent = JSON.stringify({ status, ...data }, null, 2);
  if (data.ok) {
    if (data.transaksi_id) document.getElementById('batalTrxId').value = data.transaksi_id;
    cart = [];
    renderCart();
    loadBarang();
  }
}

async function batalkanTransaksi() {
  const trxId = Number(document.getElementById('batalTrxId').value);
  if (!trxId) return showNotif('Masukkan ID transaksi yang mau dibatalkan.');
  const { status, data } = await reqJson(`${API}/transaksi.php`, {
    method: 'PATCH',
    body: JSON.stringify({ transaksi_id: trxId, status: 'batal' }),
  });
  document.getElementById('trxOutput').textContent = JSON.stringify({ status, ...data }, null, 2);
  if (data.ok) loadBarang();
}

document.getElementById('aiForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const { status, data } = await reqJson(`${API}/ai_rekomendasi.php`, {
    method: 'POST',
    body: JSON.stringify({
      budget: Number(document.getElementById('aiBudget').value),
      kebutuhan: document.getElementById('aiKebutuhan').value.trim(),
    }),
  });
  document.getElementById('aiWarning').textContent = data.warning || (data.source ? `Sumber: ${data.source}` : '');
  document.getElementById('aiText').textContent = data.ai_text || JSON.stringify(data, null, 2);
  aiDraft = Array.isArray(data.rekomendasi) ? data.rekomendasi : [];
  renderAiDrafts();
});

function renderAiDrafts() {
  const el = document.getElementById('aiDrafts');
  if (!aiDraft.length) { el.textContent = 'Tidak ada draft item.'; return; }
  el.innerHTML = aiDraft.map((d, i) =>
    `<div style="margin-bottom:6px;">
      ${d.nama_barang} (Rp${Number(d.harga).toLocaleString('id-ID')}) — qty:
      <input type="number" min="1" value="${d.qty || 1}" onchange="aiDraft[${i}].qty=Number(this.value)" style="width:65px">
    </div>`
  ).join('');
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
