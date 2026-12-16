CREATE DATABASE IF NOT EXISTS sellora CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sellora;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('owner', 'staf') DEFAULT 'staf',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL,
    deskripsi TEXT NULL,
    UNIQUE KEY uk_nama_kategori (nama_kategori),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS produk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kategori_id INT NOT NULL,
    nama VARCHAR(100) NOT NULL,
    harga INT UNSIGNED NOT NULL DEFAULT 0,
    stok INT UNSIGNED NOT NULL DEFAULT 0,
    deskripsi TEXT NULL,
    foto VARCHAR(255) NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_kategori_id (kategori_id),
    CONSTRAINT fk_produk_kategori FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sesi_live (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(100) NOT NULL,
    platform ENUM('TikTok', 'Shopee') NOT NULL,
    tanggal DATE NOT NULL,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NULL,
    status ENUM('Direncanakan', 'Berlangsung', 'Selesai') DEFAULT 'Direncanakan',
    catatan TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pesanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sesi_live_id INT NOT NULL,
    produk_id INT NOT NULL,
    nama_pembeli VARCHAR(100) NOT NULL,
    jumlah INT UNSIGNED NOT NULL DEFAULT 1,
    harga_satuan DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0.00,
    total_harga DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0.00,
    catatan TEXT NULL,
    status_pembayaran ENUM('Belum Dibayar', 'Dibayar') DEFAULT 'Belum Dibayar',
    status_pesanan ENUM('Baru', 'Dikemas', 'Dikirim', 'Selesai', 'Batal') DEFAULT 'Baru',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_sesi_live_id (sesi_live_id),
    KEY idx_produk_id (produk_id),
    CONSTRAINT fk_pesanan_sesi FOREIGN KEY (sesi_live_id) REFERENCES sesi_live(id) ON DELETE RESTRICT,
    CONSTRAINT fk_pesanan_produk FOREIGN KEY (produk_id) REFERENCES produk(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staf (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('owner', 'staf') DEFAULT 'staf',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE OR REPLACE VIEW view_omzet_per_sesi AS
SELECT
    s.id AS sesi_live_id,
    s.judul,
    s.tanggal,
    COALESCE(SUM(p.total_harga), 0) AS omzet
FROM sesi_live s
LEFT JOIN pesanan p
    ON p.sesi_live_id = s.id
    AND p.status_pembayaran = 'Dibayar'
    AND p.status_pesanan != 'Batal'
GROUP BY s.id, s.judul, s.tanggal;

CREATE OR REPLACE VIEW view_produk_terlaris AS
SELECT
    p.id AS produk_id,
    p.nama,
    COALESCE(SUM(po.jumlah), 0) AS total_terjual
FROM produk p
LEFT JOIN pesanan po
    ON po.produk_id = p.id
    AND po.status_pesanan != 'Batal'
GROUP BY p.id, p.nama
ORDER BY total_terjual DESC
LIMIT 5;