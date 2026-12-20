# Dokumentasi Endpoints API — Koperasi Kampus

Base URL: `http://localhost/uap-pmi1326-25781032/api`  
Format data: `application/json` (kecuali endpoint `GET`).  
Auth: Session cookie `PHPSESSID` (wajib untuk endpoint transaksi).

---

## 1. Login Staff
- **Endpoint:** `POST /auth/login.php`
- **Fungsi:** Login staff untuk membuat sesi (`PHPSESSID`) sebelum mengakses endpoint transaksi.
- **Request Body:**
```json
{
  "username": "admin_koperasi",
  "password": "password_kamu"
}
```
- **Hasil Tes (`200 OK`):** Login berhasil dan cookie sesi `PHPSESSID` tersimpan.

---

## 2. Daftar Barang
- **Endpoint:** `GET /barang.php`
- **Filter Stok Menipis:** `GET /barang.php?low_stock=1`
- **Fungsi:**
  - Tanpa filter: menampilkan semua barang (termasuk yang stoknya `0`).
  - Pakai `?low_stock=1`: hanya menampilkan barang dengan stok di bawah `stok_minimum` (termasuk stok `0`).
- **Hasil Tes (`200 OK`):** Semua barang tampil sesuai isi database, dan filter `low_stock=1` bekerja normal.

---

## 3. Detail Barang
- **Endpoint:** `GET /barang_detail.php?id=1`
- **Fungsi:** Menampilkan detail satu barang (harga, stok, dll.) beserta riwayat transaksinya.
- **Hasil Tes (`200 OK`):** Data detail barang `id=1` tampil lengkap.

---

## 4. Rekomendasi AI
- **Endpoint:** `POST /ai_rekomendasi.php`
- **Fungsi:** Membuat draf rekomendasi stok/pengadaan menggunakan AI berdasarkan data barang.
- **Hasil Tes:** Berhasil memproses request dan mengembalikan rekomendasi.

---

## 5. Transaksi & Pembatalan (`transaksi.php`)
Wajib login dulu (`PHPSESSID` harus ikut terkirim).

### a. Tolak Barang Stok 0
- **Endpoint:** `POST /transaksi.php`
- **Request Body:**
```json
{
  "items": [{ "barang_id": 4, "qty": 1 }]
}
```
- **Hasil Tes (`400 Bad Request`):**
```json
{
  "ok": false,
  "message": "Stok Flashdisk 16GB habis (0), tidak bisa dijual"
}
```

### b. Transaksi Normal (Sukses)
- **Endpoint:** `POST /transaksi.php`
- **Request Body:**
```json
{
  "items": [{ "barang_id": 1, "qty": 1 }]
}
```
- **Hasil Tes (`201 Created`):**
```json
{
  "ok": true,
  "transaksi_id": 1,
  "total_harga": 3500
}
```

### c. Batalkan Transaksi (Rollback Stok)
- **Endpoint:** `PATCH /transaksi.php`
- **Request Body:**
```json
{
  "transaksi_id": 1,
  "status": "batal"
}
```
- **Hasil Tes (`200 OK`):**
```json
{
  "ok": true,
  "message": "Transaksi dibatalkan & stok dikembalikan"
}
```

---

## Catatan Aturan & Error Umum
- **`401 Unauthorized`:** Muncul jika akses `transaksi.php` tanpa sesi login (`PHPSESSID`).
- **Stok 0:** Barang tetap tampil di katalog (`GET /barang.php`), tapi otomatis ditolak saat dijual (`400 Bad Request`).
- **Pembatalan (`PATCH`):** Mengubah status menjadi `batal` dan mengembalikan stok ke database. Transaksi yang sudah `batal` tidak bisa dibatalkan ulang (`400 Bad Request`).
