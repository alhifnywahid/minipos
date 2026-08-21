-- =====================================================================
--  POS Kasir Mini - data awal (demo)
--  Jalankan SETELAH pos_mysql.sql.
--  Password kedua akun: admin123 dan kasir123
--  Hash dibuat dengan password_hash(..., PASSWORD_DEFAULT) - bcrypt cost 12.
-- =====================================================================

SET NAMES utf8mb4;

-- --- users -----------------------------------------------------------
INSERT INTO `users` (`username`, `password`, `nama`, `role`) VALUES
('admin', '$2y$12$qd0PqwWbqO8vr4WQz372HuUtUo7oR9y.pBp2wIHKq4XmflSEOUPta', 'Administrator', 'admin'),
('kasir', '$2y$12$xk0hDwvWRyUKEmSTJc3P1uTtvw/NYaq76lXP0mntneQ37eiSkisPa', 'Kasir Toko',    'kasir');

-- --- kategori --------------------------------------------------------
INSERT INTO `kategori` (`id`, `nama`) VALUES
(1, 'Minuman'),
(2, 'Makanan Ringan'),
(3, 'Sembako'),
(4, 'Perawatan Diri'),
(5, 'Alat Tulis');

-- --- produk ----------------------------------------------------------
INSERT INTO `produk` (`kode`, `nama`, `kategori_id`, `harga`, `stok`, `stok_min`) VALUES
('MNM001', 'Air Mineral 600ml',            1,  4000.00, 120,  20),
('MNM002', 'Teh Kotak 250ml',              1,  5500.00,  84,  15),
('MNM003', 'Kopi Sachet Susu',             1,  2500.00, 200,  30),
('MNM004', 'Susu UHT Coklat 250ml',        1,  7500.00,  46,  12),
('MNM005', 'Minuman Isotonik 500ml',       1,  9000.00,   8,  10),
('SNK001', 'Keripik Kentang 68g',          2, 12000.00,  40,  10),
('SNK002', 'Biskuit Coklat 120g',          2,  9500.00,  55,  12),
('SNK003', 'Wafer Vanila 75g',             2,  6000.00,  70,  15),
('SNK004', 'Kacang Atom 90g',              2,  8000.00,   4,   8),
('SMB001', 'Beras Premium 5kg',            3, 68000.00,  25,   5),
('SMB002', 'Minyak Goreng 1L',             3, 18500.00,  38,   8),
('SMB003', 'Gula Pasir 1kg',               3, 15000.00,  42,  10),
('SMB004', 'Telur Ayam 1kg',               3, 28000.00,  18,   6),
('SMB005', 'Mie Instan Goreng',            3,  3500.00, 240,  40),
('PRW001', 'Sabun Mandi Batang',           4,  4500.00,  60,  12),
('PRW002', 'Sampo Sachet 12ml',            4,  1500.00, 150,  25),
('PRW003', 'Pasta Gigi 120g',              4, 14000.00,  32,   8),
('PRW004', 'Tisu Wajah 250 lembar',        4, 13500.00,   6,  10),
('ATK001', 'Pulpen Hitam',                 5,  3000.00,  95,  20),
('ATK002', 'Buku Tulis 38 lembar',         5,  4500.00,  78,  15),
('ATK003', 'Pensil 2B',                    5,  2500.00,  88,  20),
('ATK004', 'Penghapus Karet',              5,  2000.00,  64,  15);

-- --- stok awal masuk ke jejak audit ---------------------------------
INSERT INTO `stok_log` (`produk_id`, `tipe`, `jumlah`, `keterangan`)
SELECT `id`, 'masuk', `stok`, 'Stok awal (data demo)' FROM `produk` WHERE `stok` > 0;
