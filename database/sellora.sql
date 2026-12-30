CREATE DATABASE IF NOT EXISTS sellora CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sellora;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('owner','staf') NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL UNIQUE,
    deskripsi VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE produk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kategori_id INT NOT NULL,
    nama VARCHAR(100) NOT NULL,
    harga INT NOT NULL,
    stok INT NOT NULL,
    deskripsi TEXT NULL,
    foto VARCHAR(255) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_produk_kategori FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE sesi_live (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    judul VARCHAR(100) NOT NULL,
    platform ENUM('TikTok','Shopee') NOT NULL,
    tanggal DATE NOT NULL,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NULL,
    status ENUM('Direncanakan','Berlangsung','Selesai') NOT NULL,
    catatan TEXT NULL,
    CONSTRAINT fk_sesi_live_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pesanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sesi_live_id INT NOT NULL,
    produk_id INT NOT NULL,
    user_id INT NULL,
    nama_pembeli VARCHAR(100) NOT NULL,
    jumlah INT NOT NULL,
    harga_satuan INT NOT NULL,
    total_harga INT NOT NULL,
    status_pembayaran ENUM('Belum Dibayar','Dibayar') NOT NULL DEFAULT 'Belum Dibayar',
    status_pesanan ENUM('Baru','Dikemas','Dikirim','Selesai','Batal') NOT NULL DEFAULT 'Baru',
    catatan TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pesanan_sesi FOREIGN KEY (sesi_live_id) REFERENCES sesi_live(id) ON DELETE RESTRICT,
    CONSTRAINT fk_pesanan_produk FOREIGN KEY (produk_id) REFERENCES produk(id) ON DELETE RESTRICT,
    CONSTRAINT fk_pesanan_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE refresh_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    CONSTRAINT fk_refresh_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE OR REPLACE VIEW view_omzet_per_sesi AS
SELECT s.id AS sesi_live_id, s.judul, s.tanggal,
       COALESCE(SUM(p.total_harga), 0) AS omzet
FROM sesi_live s
LEFT JOIN pesanan p ON p.sesi_live_id = s.id
    AND p.status_pembayaran = 'Dibayar'
    AND p.status_pesanan <> 'Batal'
GROUP BY s.id, s.judul, s.tanggal;

CREATE OR REPLACE VIEW view_produk_terlaris AS
SELECT p.id AS produk_id, p.nama,
       COALESCE(SUM(po.jumlah), 0) AS total_terjual
FROM produk p
LEFT JOIN pesanan po ON po.produk_id = p.id
    AND po.status_pesanan <> 'Batal'
GROUP BY p.id, p.nama
ORDER BY total_terjual DESC
LIMIT 5;
