-- =====================================================================
--  POS Kasir Mini - struktur basis data
--  Target: MySQL 8.0+ ATAU MariaDB 10.6+ (kompatibel keduanya)
--  Catatan: sengaja memakai utf8mb4_unicode_ci, BUKAN utf8mb4_0900_ai_ci,
--  karena collation 0900 hanya ada di MySQL 8 dan akan gagal di MariaDB.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `stok_log`;
DROP TABLE IF EXISTS `detail_transaksi`;
DROP TABLE IF EXISTS `transaksi`;
DROP TABLE IF EXISTS `produk`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. users - login kasir & admin
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`   VARCHAR(50)  NOT NULL,
  `password`   VARCHAR(255) NOT NULL COMMENT 'hasil password_hash(), bukan plain text',
  `nama`       VARCHAR(100) NOT NULL,
  `role`       ENUM('admin','kasir') NOT NULL DEFAULT 'kasir',
  `aktif`      TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. kategori
-- ---------------------------------------------------------------------
CREATE TABLE `kategori` (
  `id`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(60)  NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kategori_nama` (`nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. produk
--    CHECK (stok >= 0) ditegakkan di level database, bukan hanya di PHP.
--    MySQL 8.0 dan MariaDB 10.2+ dua-duanya benar-benar menegakkan ini.
-- ---------------------------------------------------------------------
CREATE TABLE `produk` (
  `id`          INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `kode`        VARCHAR(30)    NOT NULL,
  `nama`        VARCHAR(120)   NOT NULL,
  `kategori_id` INT UNSIGNED   NULL,
  `harga`       DECIMAL(12,2)  NOT NULL DEFAULT 0.00,
  `stok`        INT            NOT NULL DEFAULT 0,
  `stok_min`    INT            NOT NULL DEFAULT 5 COMMENT 'batas notifikasi stok menipis',
  `gambar`      VARCHAR(160)   NULL,
  `aktif`       TINYINT(1)     NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_produk_kode` (`kode`),
  KEY `idx_produk_kategori` (`kategori_id`),
  KEY `idx_produk_nama` (`nama`),
  CONSTRAINT `chk_produk_stok`  CHECK (`stok` >= 0),
  CONSTRAINT `chk_produk_harga` CHECK (`harga` >= 0),
  CONSTRAINT `fk_produk_kategori` FOREIGN KEY (`kategori_id`)
    REFERENCES `kategori` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. transaksi - header penjualan
-- ---------------------------------------------------------------------
CREATE TABLE `transaksi` (
  `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `no_invoice` VARCHAR(30)   NOT NULL,
  `user_id`    INT UNSIGNED  NOT NULL,
  `subtotal`   DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `diskon`     DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `pajak`      DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total`      DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `bayar`      DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `kembalian`  DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `metode`     ENUM('cash','qris','debit') NOT NULL DEFAULT 'cash',
  `waktu`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_transaksi_invoice` (`no_invoice`),
  KEY `idx_transaksi_waktu` (`waktu`),
  KEY `idx_transaksi_user` (`user_id`),
  CONSTRAINT `fk_transaksi_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. detail_transaksi - baris item
-- ---------------------------------------------------------------------
CREATE TABLE `detail_transaksi` (
  `id`            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `transaksi_id`  INT UNSIGNED  NOT NULL,
  `produk_id`     INT UNSIGNED  NOT NULL,
  `nama_produk`   VARCHAR(120)  NOT NULL COMMENT 'disalin agar struk lama tetap benar walau produk diubah',
  `harga_satuan`  DECIMAL(12,2) NOT NULL,
  `qty`           INT           NOT NULL,
  `subtotal`      DECIMAL(14,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_detail_transaksi` (`transaksi_id`),
  KEY `idx_detail_produk` (`produk_id`),
  CONSTRAINT `chk_detail_qty` CHECK (`qty` > 0),
  CONSTRAINT `fk_detail_transaksi` FOREIGN KEY (`transaksi_id`)
    REFERENCES `transaksi` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_produk` FOREIGN KEY (`produk_id`)
    REFERENCES `produk` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. stok_log - jejak audit pergerakan stok
-- ---------------------------------------------------------------------
CREATE TABLE `stok_log` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `produk_id`  INT UNSIGNED NOT NULL,
  `tipe`       ENUM('masuk','keluar') NOT NULL,
  `jumlah`     INT          NOT NULL,
  `keterangan` VARCHAR(160) NULL,
  `waktu`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_stoklog_produk` (`produk_id`),
  KEY `idx_stoklog_waktu` (`waktu`),
  CONSTRAINT `fk_stoklog_produk` FOREIGN KEY (`produk_id`)
    REFERENCES `produk` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
