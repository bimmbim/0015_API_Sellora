-- ================================================================
-- Migration script: align sellora database with AGENTS.md SRS
-- Run this against the local `sellora` database only.
-- IMPORTANT: 
--   - Tables kategori, produk, sesi_live, pesanan are empty
--     (can be DROP + CREATEd safely)
--   - users has 1 row (owner), so ALTER TABLE only
--   - refresh_tokens has 1 row, so ALTER TABLE only
-- ================================================================

-- -----------------------------------------------------------------
-- 1. Fix users table (has 1 existing row: owner with id=1)
--    - Remove updated_at column
--    - Ensure role is NOT NULL (remove DEFAULT 'staf')
--    - Ensure created_at is DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
-- -----------------------------------------------------------------
ALTER TABLE users
  DROP COLUMN updated_at,
  MODIFY role ENUM('owner','staf') NOT NULL;

-- Verify: users should now have role ENUM NOT NULL without default
-- created_at stays as DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP (MySQL 8)

-- -----------------------------------------------------------------
-- 2. Fix refresh_tokens table (has 1 existing row with user_id=1)
--    - Already matches SRS: id AI PK, user_id NOT NULL FK CASCADE,
--      token_hash VARCHAR(255) NOT NULL, expires_at DATETIME NOT NULL
--    - No changes needed (verified: constraint and columns are correct)
-- -----------------------------------------------------------------
-- (refresh_tokens already correct - no ALTER needed)

-- -----------------------------------------------------------------
-- 3. Fix kategori table (empty: can DROP + RECREATE)
--    - Remove updated_at
--    - Change deskripsi from TEXT to VARCHAR(255)
--    - Change created_at from TIMESTAMP to DATETIME
-- -----------------------------------------------------------------
DROP TABLE kategori;
CREATE TABLE kategori (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_kategori VARCHAR(50) NOT NULL UNIQUE,
  deskripsi VARCHAR(255),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------
-- 4. Fix produk table (empty: can DROP + RECREATE)
--    - Remove updated_at
--    - Change harga/stok from int unsigned to int NOT NULL
--    - Change created_at from TIMESTAMP to DATETIME
-- -----------------------------------------------------------------
DROP TABLE produk;
CREATE TABLE produk (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kategori_id INT NOT NULL,
  nama VARCHAR(100) NOT NULL,
  harga INT NOT NULL,
  stok INT NOT NULL,
  deskripta TEXT,
  foto VARCHAR(255),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_produk_kategori FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------
-- 5. Fix sesi_live table (empty, but MISSING user_id column)
--    - ADD user_id INT NOT NULL FK -> users(id) ON DELETE RESTRICT
--    - Remove updated_at
--    - Change created_at from TIMESTAMP to DATETIME
--    - Make status ENUM NOT NULL (remove DEFAULT 'Direncanakan')
-- -----------------------------------------------------------------
DROP TABLE sesi_live;
CREATE TABLE sesi_live (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  judul VARCHAR(100) NOT NULL,
  platform ENUM('TikTok','Shopee') NOT NULL,
  tanggal DATE NOT NULL,
  jam_mulai TIME NOT NULL,
  jam_selesai TIME,
  status ENUM('Direncanakan','Berlangsung','Selesai') NOT NULL,
  catatan TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sesi_live_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------
-- 6. Fix pesanan table (empty: can DROP + RECREATE)
--    - Change harga_satuan/total_harga from DECIMAL to INT
--    - Change jumlah from INT UNSIGNED to INT NOT NULL
--    - Remove updated_at
--    - Change created_at from TIMESTAMP to DATETIME
--    - Keep FK constraints with ON DELETE SET NULL for user_id
-- -----------------------------------------------------------------
DROP TABLE pesanan;
CREATE TABLE pesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sesi_live_id INT NOT NULL,
  produk_id INT NOT NULL,
  user_id INT,
  nama_pembeli VARCHAR(100) NOT NULL,
  jumlah INT NOT NULL,
  harga_satuan INT NOT NULL,
  total_harga INT NOT NULL,
  status_pembayaran ENUM('Belum Dibayar','Dibayar') NOT NULL DEFAULT 'Belum Dibayar',
  status_pesanan ENUM('Baru','Dikemas','Dikirim','Selesai','Batal') NOT NULL DEFAULT 'Baru',
  catatan TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pesanan_sesi FOREIGN KEY (sesi_live_id) REFERENCES sesi_live(id) ON DELETE RESTRICT,
  CONSTRAINT fk_pesanan_produk FOREIGN KEY (produk_id) REFERENCES produk(id) ON DELETE RESTRICT,
  CONSTRAINT fk_pesanan_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------
-- 7. Verify: show all tables and create the fresh install script
-- -----------------------------------------------------------------
SELECT '=== TABLES ===' AS info;
SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='sellora' ORDER BY TABLE_NAME;
SELECT '=== VIEWS ===' AS info;
SELECT TABLE_NAME FROM information_schema.VIEWS WHERE TABLE_SCHEMA='sellora';
