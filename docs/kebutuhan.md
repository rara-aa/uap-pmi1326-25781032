# Kebutuhan & Aturan Koperasi Kampus

- **Nama / NPM:** Ezra Trinada Ganesia / 25781032
- **Database:** `koperasi_uap` (MySQL/MariaDB port `3307`), setting koneksi ada di `config/env.php` (tidak di-push ke GitHub).

## Aturan Sistem
1. **Login khusus pengurus:** Yang perlu login cuma pengurus/penjaga koperasi (`admin_koperasi`) pakai session (`PHPSESSID`). Pembeli/mahasiswa nggak perlu login buat lihat daftar barang.
2. **Stok 0 tetap kelihatan:** Barang yang stoknya `0` tetap tampil di daftar barang dengan status `habis`, tapi tombol jualnya mati jadi nggak bisa dibeli. Kalau stok di bawah `stok_minimum`, ditandai `menipis` (filter `low_stock=1`).
3. **Transaksi & pembatalan:** Saat transaksi masuk, sistem cek stok dulu (stok `0` atau kurang bakal ditolak) lalu otomatis mengurangi stok. Kalau transaksi dibatalkan (`status = 'batal'`), stok balik lagi ke barang, tapi data transaksinya nggak dihapus biar riwayat tetap ada.
4. **Rekomendasi AI:** Fitur rekomendasi paket pakai stok yang tersedia dan budget dari input user. Kalau OmniRoute lagi belum nyambung/error, sistem otomatis pakai fallback lokal dan draft-nya tetap bisa diedit sebelum masuk ke keranjang.
