CREATE DATABASE IF NOT EXISTS koperasi_uap CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE koperasi_uap;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('pengurus','penjaga') NOT NULL DEFAULT 'penjaga',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE barang (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_barang VARCHAR(120) NOT NULL,
  kategori VARCHAR(60) NOT NULL,
  harga INT NOT NULL CHECK (harga >= 0),
  stok INT NOT NULL DEFAULT 0 CHECK (stok >= 0),
  stok_minimum INT NOT NULL DEFAULT 5 CHECK (stok_minimum >= 0),
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE transaksi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  status ENUM('selesai','batal') NOT NULL DEFAULT 'selesai',
  total_harga INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE transaksi_item (
  id INT AUTO_INCREMENT PRIMARY KEY,
  transaksi_id INT NOT NULL,
  barang_id INT NOT NULL,
  qty INT NOT NULL CHECK (qty > 0),
  harga_satuan INT NOT NULL,
  FOREIGN KEY (transaksi_id) REFERENCES transaksi(id),
  FOREIGN KEY (barang_id) REFERENCES barang(id)
);

INSERT INTO barang (nama_barang, kategori, harga, stok, stok_minimum) VALUES
('Pulpen Gel Hitam', 'alat tulis', 3500, 3, 5),
('Kertas Folio Bergaris (10 lbr)', 'alat tulis', 5000, 50, 20),
('Buku Praktikum API', 'perlengkapan praktikum', 18000, 12, 5),
('Flashdisk 16GB', 'perlengkapan praktikum', 45000, 0, 2),
('Air Mineral 600ml', 'makanan', 4000, 24, 10),
('Roti Isi Coklat', 'makanan', 6000, 2, 6);
