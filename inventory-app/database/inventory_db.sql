-- =====================================================================
--  SI-INVENTORY - Sistem Informasi Inventory
--  UAS Pemrograman Web 2
--  Nama  : Mohamad Taufik Wibowo
--  NIM   : 231011400164
--  Kelas : 07TPLE004
-- ---------------------------------------------------------------------
--  PETUNJUK IMPORT
--  A. XAMPP / lokal
--     1. Jalankan Apache + MySQL pada XAMPP Control Panel.
--     2. Buka http://localhost/phpmyadmin
--     3. Menu Import -> pilih file inventory_db.sql -> Go.
--     (Database db_inventory_uas akan dibuat otomatis oleh skrip ini)
--
--  B. Hosting (InfinityFree / cPanel)
--     1. Buat database terlebih dahulu melalui control panel hosting,
--        misalnya: if0_xxxxxxx_inventory
--     2. Buka phpMyAdmin hosting -> pilih database tersebut.
--     3. HAPUS / beri komentar pada 2 baris berikut sebelum import:
--            CREATE DATABASE ...
--            USE db_inventory_uas;
--     4. Import file ini, lalu sesuaikan config/config.php.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `db_inventory_uas`
    DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `db_inventory_uas`;

-- ---------------------------------------------------------------------
-- Hapus tabel lama (urutan mengikuti foreign key)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `log_aktivitas`;
DROP TABLE IF EXISTS `transaksi`;
DROP TABLE IF EXISTS `barang`;
DROP TABLE IF EXISTS `supplier`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `role_permissions`;
DROP TABLE IF EXISTS `permissions`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `roles`;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- 1. TABEL ROLES
--    Menyimpan daftar role (kelompok hak akses) pengguna.
-- =====================================================================
CREATE TABLE `roles` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama_role`  VARCHAR(50)  NOT NULL,
    `deskripsi`  VARCHAR(255) DEFAULT NULL,
    `level`      TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Semakin besar = wewenang semakin tinggi',
    `is_sistem`  TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = role bawaan, tidak boleh dihapus',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_nama_role` (`nama_role`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- =====================================================================
-- 2. TABEL PERMISSIONS
--    Daftar hak akses (kode: modul.aksi).
-- =====================================================================
CREATE TABLE `permissions` (
    `id`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kode`  VARCHAR(60)  NOT NULL COMMENT 'Contoh: barang.create',
    `nama`  VARCHAR(100) NOT NULL COMMENT 'Label pada form RBAC',
    `modul` VARCHAR(40)  NOT NULL COMMENT 'Pengelompokan menu',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_kode_permission` (`kode`),
    KEY `idx_modul` (`modul`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- =====================================================================
-- 3. TABEL ROLE_PERMISSIONS
--    Tabel pivot: permission apa saja yang dimiliki sebuah role.
-- =====================================================================
CREATE TABLE `role_permissions` (
    `role_id`       INT UNSIGNED NOT NULL,
    `permission_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`role_id`, `permission_id`),
    KEY `idx_rp_permission` (`permission_id`),
    CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_rp_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- =====================================================================
-- 4. TABEL USERS
--    Pengguna aplikasi. Satu user memiliki tepat satu role.
-- =====================================================================
CREATE TABLE `users` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama_lengkap` VARCHAR(100) NOT NULL,
    `username`     VARCHAR(50)  NOT NULL,
    `email`        VARCHAR(100) NOT NULL,
    `password`     VARCHAR(255) NOT NULL COMMENT 'Hash bcrypt (password_hash)',
    `role_id`      INT UNSIGNED NOT NULL,
    `telepon`      VARCHAR(20)  DEFAULT NULL,
    `status`       ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
    `last_login`   DATETIME DEFAULT NULL,
    `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_username` (`username`),
    UNIQUE KEY `uq_email` (`email`),
    KEY `idx_users_role` (`role_id`),
    CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- =====================================================================
-- 5. TABEL KATEGORI
-- =====================================================================
CREATE TABLE `kategori` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kode_kategori` VARCHAR(20)  NOT NULL,
    `nama_kategori` VARCHAR(100) NOT NULL,
    `deskripsi`     VARCHAR(255) DEFAULT NULL,
    `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_kode_kategori` (`kode_kategori`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- =====================================================================
-- 6. TABEL SUPPLIER
-- =====================================================================
CREATE TABLE `supplier` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kode_supplier` VARCHAR(20)  NOT NULL,
    `nama_supplier` VARCHAR(120) NOT NULL,
    `nama_kontak`   VARCHAR(100) DEFAULT NULL,
    `telepon`       VARCHAR(25)  DEFAULT NULL,
    `email`         VARCHAR(100) DEFAULT NULL,
    `alamat`        VARCHAR(255) DEFAULT NULL,
    `kota`          VARCHAR(60)  DEFAULT NULL,
    `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_kode_supplier` (`kode_supplier`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- =====================================================================
-- 7. TABEL BARANG
-- =====================================================================
CREATE TABLE `barang` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kode_barang`  VARCHAR(20)  NOT NULL,
    `nama_barang`  VARCHAR(150) NOT NULL,
    `kategori_id`  INT UNSIGNED NOT NULL,
    `supplier_id`  INT UNSIGNED DEFAULT NULL,
    `satuan`       VARCHAR(20)  NOT NULL DEFAULT 'Pcs',
    `stok`         INT NOT NULL DEFAULT 0,
    `stok_minimum` INT NOT NULL DEFAULT 0,
    `harga_beli`   DECIMAL(15, 2) NOT NULL DEFAULT 0,
    `harga_jual`   DECIMAL(15, 2) NOT NULL DEFAULT 0,
    `lokasi_rak`   VARCHAR(30) DEFAULT NULL,
    `keterangan`   VARCHAR(255) DEFAULT NULL,
    `status`       ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
    `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_kode_barang` (`kode_barang`),
    KEY `idx_barang_kategori` (`kategori_id`),
    KEY `idx_barang_supplier` (`supplier_id`),
    KEY `idx_barang_nama` (`nama_barang`),
    CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_barang_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `supplier` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- =====================================================================
-- 8. TABEL TRANSAKSI
--    Satu baris = satu transaksi stok masuk / keluar.
--    Stok barang hanya berubah setelah transaksi DISETUJUI.
-- =====================================================================
CREATE TABLE `transaksi` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kode_transaksi` VARCHAR(30) NOT NULL,
    `jenis`          ENUM('masuk', 'keluar') NOT NULL,
    `tanggal`        DATE NOT NULL,
    `barang_id`      INT UNSIGNED NOT NULL,
    `jumlah`         INT NOT NULL,
    `harga_satuan`   DECIMAL(15, 2) NOT NULL DEFAULT 0,
    `supplier_id`    INT UNSIGNED DEFAULT NULL COMMENT 'Hanya untuk transaksi masuk',
    `user_id`        INT UNSIGNED NOT NULL COMMENT 'User pencatat transaksi',
    `status`         ENUM('menunggu', 'disetujui', 'ditolak') NOT NULL DEFAULT 'menunggu',
    `catatan`        VARCHAR(255) DEFAULT NULL,
    `disetujui_oleh` INT UNSIGNED DEFAULT NULL,
    `disetujui_at`   DATETIME DEFAULT NULL,
    `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_kode_transaksi` (`kode_transaksi`),
    KEY `idx_trx_barang` (`barang_id`),
    KEY `idx_trx_status` (`status`),
    KEY `idx_trx_tanggal` (`tanggal`),
    KEY `idx_trx_jenis` (`jenis`),
    CONSTRAINT `fk_trx_barang` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_trx_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `supplier` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_trx_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_trx_approver` FOREIGN KEY (`disetujui_oleh`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- =====================================================================
-- 9. TABEL LOG_AKTIVITAS
--    Mencatat jejak aktivitas pengguna (audit trail).
-- =====================================================================
CREATE TABLE `log_aktivitas` (
    `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED DEFAULT NULL,
    `aksi`       VARCHAR(40)  NOT NULL COMMENT 'LOGIN, TAMBAH, UBAH, HAPUS, SETUJUI, TOLAK',
    `modul`      VARCHAR(40)  NOT NULL,
    `deskripsi`  VARCHAR(255) DEFAULT NULL,
    `ip_address` VARCHAR(45)  DEFAULT NULL,
    `user_agent` VARCHAR(200) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_log_user` (`user_id`),
    KEY `idx_log_waktu` (`created_at`),
    CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- =====================================================================
--  MULAI DATA AWAL (SEEDER)
-- =====================================================================

-- ---------- ROLES ----------
INSERT INTO `roles` (`id`, `nama_role`, `deskripsi`, `level`, `is_sistem`) VALUES
(1, 'Administrator', 'Akses penuh ke seluruh modul termasuk manajemen user, role, dan permission.', 3, 1),
(2, 'Staff Gudang', 'Mengelola data barang, kategori, supplier, dan mencatat transaksi stok masuk/keluar.', 2, 1),
(3, 'Manajer', 'Memantau data, menyetujui/menolak transaksi, dan melihat seluruh laporan (read only).', 1, 1);

-- ---------- PERMISSIONS ----------
INSERT INTO `permissions` (`id`, `kode`, `nama`, `modul`) VALUES
(1,  'dashboard.view',   'Melihat dashboard',        'Dashboard'),
(2,  'barang.view',      'Melihat data barang',      'Barang'),
(3,  'barang.create',    'Menambah data barang',     'Barang'),
(4,  'barang.update',    'Mengubah data barang',     'Barang'),
(5,  'barang.delete',    'Menghapus data barang',    'Barang'),
(6,  'kategori.view',    'Melihat kategori',         'Kategori'),
(7,  'kategori.create',  'Menambah kategori',        'Kategori'),
(8,  'kategori.update',  'Mengubah kategori',        'Kategori'),
(9,  'kategori.delete',  'Menghapus kategori',       'Kategori'),
(10, 'supplier.view',    'Melihat supplier',         'Supplier'),
(11, 'supplier.create',  'Menambah supplier',        'Supplier'),
(12, 'supplier.update',  'Mengubah supplier',        'Supplier'),
(13, 'supplier.delete',  'Menghapus supplier',       'Supplier'),
(14, 'transaksi.view',   'Melihat transaksi stok',   'Transaksi'),
(15, 'transaksi.create', 'Mencatat transaksi stok',  'Transaksi'),
(16, 'transaksi.update', 'Mengubah transaksi stok',  'Transaksi'),
(17, 'transaksi.delete', 'Menghapus transaksi stok', 'Transaksi'),
(18, 'transaksi.approve','Menyetujui transaksi',     'Transaksi'),
(19, 'laporan.view',     'Melihat & cetak laporan',  'Laporan'),
(20, 'user.view',        'Melihat data user',        'Pengguna'),
(21, 'user.create',      'Menambah user',            'Pengguna'),
(22, 'user.update',      'Mengubah user',            'Pengguna'),
(23, 'user.delete',      'Menghapus user',           'Pengguna'),
(24, 'role.view',        'Melihat role & permission','Role'),
(25, 'role.create',      'Menambah role',            'Role'),
(26, 'role.update',      'Mengubah role/permission', 'Role'),
(27, 'role.delete',      'Menghapus role',           'Role'),
(28, 'log.view',         'Melihat log aktivitas',    'Log');

-- ---------- ROLE_PERMISSIONS ----------
-- Administrator: seluruh permission
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 1, `id` FROM `permissions`;

-- Staff Gudang: operasional gudang (tanpa hapus master, tanpa approve, tanpa manajemen user)
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(2, 1), (2, 2), (2, 3), (2, 4),
(2, 6),
(2, 10), (2, 11), (2, 12),
(2, 14), (2, 15), (2, 16), (2, 17),
(2, 19);

-- Manajer: pemantauan + persetujuan (read only pada master data)
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(3, 1), (3, 2), (3, 6), (3, 10),
(3, 14), (3, 18), (3, 19),
(3, 20), (3, 24), (3, 28);

-- ---------- USERS (password bcrypt) ----------
-- admin/Admin#123 | gudang/Gudang#123 | manajer/Manajer#123 | budi/Staf#123
INSERT INTO `users` (`id`, `nama_lengkap`, `username`, `email`, `password`, `role_id`, `telepon`, `status`, `last_login`) VALUES
(1, 'Mohamad Taufik Wibowo', 'admin', 'admin@si-inventory.test',
 '$2y$10$4Z6fpSbxoc3zIrhIV7K8HuSVcBLByUALNwlVYEyuh2msKn0ojNvYe', 1, '081234567890', 'aktif', '2026-11-29 08:15:00'),
(2, 'Rizky Pratama', 'gudang', 'gudang@si-inventory.test',
 '$2y$10$4xOaZlrUNVXZMtq1z.VaLOYmeqqaqB8IPy4W9T0dr5RykCv.YRgOq', 2, '081298765432', 'aktif', '2026-11-28 09:42:00'),
(3, 'Dewi Anggraini', 'manajer', 'manajer@si-inventory.test',
 '$2y$10$bRA1CfK4QkJpqyXuGvLv4.jtEmZgsFoD3ZW5hSjrpROg5cjMEEzJm', 3, '081377788899', 'aktif', '2026-11-27 14:05:00'),
(4, 'Budi Santoso', 'budi', 'budi@si-inventory.test',
 '$2y$10$l7M2MraCd6KDmHlgAj/bR.TbF6C0KOWhntZ7VpGGAs5SlfRWJPMjG', 2, '085611122233', 'nonaktif', NULL);

-- ---------- KATEGORI ----------
INSERT INTO `kategori` (`id`, `kode_kategori`, `nama_kategori`, `deskripsi`) VALUES
(1, 'KAT-001', 'Alat Tulis Kantor', 'Kebutuhan tulis-menulis dan perlengkapan kantor harian.'),
(2, 'KAT-002', 'Elektronik & Komputer', 'Perangkat keras komputer, aksesoris, dan kabel.'),
(3, 'KAT-003', 'Kertas & Cetakan', 'Kertas HVS, formulir, dan kebutuhan cetak lainnya.'),
(4, 'KAT-004', 'Kebersihan & Sanitasi', 'Perlengkapan kebersihan untuk seluruh area kantor.'),
(5, 'KAT-005', 'Furnitur & Mebel', 'Perabot kantor seperti meja, kursi, dan lemari.'),
(6, 'KAT-006', 'Suku Cadang Printer', 'Tinta, toner, dan komponen printer.');

-- ---------- SUPPLIER ----------
INSERT INTO `supplier` (`id`, `kode_supplier`, `nama_supplier`, `nama_kontak`, `telepon`, `email`, `alamat`, `kota`) VALUES
(1, 'SUP-001', 'PT Sinar Jaya Stationery', 'Hendra Wijaya', '021-5566771', 'sales@sinarjaya.co.id', 'Jl. Pintu Besar Selatan No. 22', 'Jakarta Barat'),
(2, 'SUP-002', 'CV Mitra Elektronik Nusantara', 'Lina Kartika', '021-7788992', 'order@mitraelektronik.id', 'Jl. Raya Serpong KM 8 No. 45', 'Tangerang Selatan'),
(3, 'SUP-003', 'PT Kertas Prima Nusantara', 'Agus Setiawan', '021-8899003', 'penjualan@kertasprima.co.id', 'Kawasan Industri Jababeka Blok C-12', 'Bekasi'),
(4, 'SUP-004', 'CV Bersih Sentosa', 'Sri Wahyuni', '021-3344556', 'cs@bersihsentosa.com', 'Jl. Margonda Raya No. 88', 'Depok'),
(5, 'SUP-005', 'PT Kayu Jati Mebel', 'Bambang Sutrisno', '0291-445577', 'marketing@kayujati.co.id', 'Jl. Raya Jepara-Kudus KM 5', 'Jepara'),
(6, 'SUP-006', 'CV Tinta Digital Indonesia', 'Rudi Hartono', '022-6677889', 'support@tintadigital.id', 'Jl. Soekarno Hatta No. 312', 'Bandung');

-- ---------- BARANG ----------
INSERT INTO `barang` (`id`, `kode_barang`, `nama_barang`, `kategori_id`, `supplier_id`, `satuan`, `stok`, `stok_minimum`, `harga_beli`, `harga_jual`, `lokasi_rak`, `keterangan`) VALUES
(1,  'BRG-0001', 'Pulpen Gel Hitam 0.5 mm',        1, 1, 'Pcs',  480, 100,   2500.00,   4000.00, 'A-01', 'Merk Snowman BG-1'),
(2,  'BRG-0002', 'Pulpen Gel Biru 0.5 mm',         1, 1, 'Pcs',  350, 100,   2500.00,   4000.00, 'A-02', 'Merk Snowman BG-1'),
(3,  'BRG-0003', 'Spidol Whiteboard Hitam',        1, 1, 'Pcs',   96,  24,   8000.00,  12000.00, 'A-03', 'Boardmarker refillable'),
(4,  'BRG-0004', 'Kertas HVS A4 70 gsm',           3, 3, 'Rim',  210,  50,  38000.00,  48000.00, 'B-01', 'Isi 500 lembar per rim'),
(5,  'BRG-0005', 'Kertas HVS F4 70 gsm',           3, 3, 'Rim',   44,  40,  41000.00,  52000.00, 'B-02', 'Isi 500 lembar per rim'),
(6,  'BRG-0006', 'Tinta Printer Epson 003 Hitam',  6, 6, 'Botol', 62,  20,  42000.00,  58000.00, 'C-01', 'Volume 65 ml'),
(7,  'BRG-0007', 'Tinta Printer Epson 003 Warna',  6, 6, 'Botol', 18,  20,  45000.00,  62000.00, 'C-02', 'Volume 65 ml'),
(8,  'BRG-0008', 'Kabel Roll 5 Meter',             2, 2, 'Unit',  30,  10,  65000.00,  89000.00, 'D-01', 'Dengan 4 lubang stop kontak'),
(9,  'BRG-0009', 'Mouse Wireless USB',             2, 2, 'Unit',  55,  15,  55000.00,  79000.00, 'D-02', '2.4 GHz, silent click'),
(10, 'BRG-0010', 'Keyboard USB Standard',          2, 2, 'Unit',  12,  15,  62000.00,  88000.00, 'D-03', 'Layout QWERTY, kabel 1,5 m'),
(11, 'BRG-0011', 'Sabun Cuci Tangan Refill 500 ml',4, 4, 'Botol',140,  40,  12000.00,  17500.00, 'E-01', 'Aroma jeruk nipis'),
(12, 'BRG-0012', 'Tisu Gulung Jumbo',              4, 4, 'Pak',   88,  30,  15000.00,  22000.00, 'E-02', 'Isi 4 roll per pak'),
(13, 'BRG-0013', 'Sapu Ijuk Premium',              4, 4, 'Unit',   0,  10,  18000.00,  26000.00, 'E-03', 'Gagang kayu 120 cm'),
(14, 'BRG-0014', 'Kursi Kerja Ergonomis',          5, 5, 'Unit',   9,   3, 850000.00,1150000.00, 'F-01', 'Sandaran mesh, tinggi adjustable'),
(15, 'BRG-0015', 'Meja Rapat Lipat 120 cm',        5, 5, 'Unit',   6,   2,1200000.00,1650000.00, 'F-02', 'Rangka besi, permukaan HPL'),
(16, 'BRG-0016', 'Map Plastik F4 (Pack isi 12)',   1, 1, 'Pack', 175,  40,   9500.00,  14000.00, 'A-04', 'Warna acak'),
(17, 'BRG-0017', 'Sticky Notes 76 x 76 mm',        1, 1, 'Pcs',  220,  50,   5000.00,   8000.00, 'A-05', 'Isi 100 lembar'),
(18, 'BRG-0018', 'Toner Printer Laserjet 85A',     6, 6, 'Unit',   7,   5, 320000.00, 420000.00, 'C-03', 'Kompatibel HP P1102');

-- ---------- TRANSAKSI ----------
INSERT INTO `transaksi`
(`kode_transaksi`, `jenis`, `tanggal`, `barang_id`, `jumlah`, `harga_satuan`, `supplier_id`, `user_id`, `status`, `catatan`, `disetujui_oleh`, `disetujui_at`, `created_at`) VALUES
('TRX-IN-20261005-0001',  'masuk',  '2026-10-05',  4, 100,  38000.00, 3, 2, 'disetujui', 'Pengadaan rutin bulan Oktober',      3, '2026-10-05 13:20:00', '2026-10-05 10:12:00'),
('TRX-IN-20261005-0002',  'masuk',  '2026-10-05',  1, 200,   2500.00, 1, 2, 'disetujui', 'Restock alat tulis kantor',           3, '2026-10-05 13:25:00', '2026-10-05 10:15:00'),
('TRX-OUT-20261006-0001', 'keluar', '2026-10-06',  1,  24,   4000.00, NULL, 2, 'disetujui', 'Permintaan Divisi Keuangan',       3, '2026-10-06 09:10:00', '2026-10-06 08:40:00'),
('TRX-IN-20261007-0001',  'masuk',  '2026-10-07',  6,  40,  42000.00, 6, 2, 'disetujui', 'Pengadaan tinta printer',             3, '2026-10-07 11:05:00', '2026-10-07 09:30:00'),
('TRX-OUT-20261008-0001', 'keluar', '2026-10-08',  4,  15,  48000.00, NULL, 2, 'disetujui', 'Kebutuhan cetak laporan bulanan',  3, '2026-10-08 14:22:00', '2026-10-08 13:50:00'),
('TRX-OUT-20261010-0001', 'keluar', '2026-10-10', 11,  20,  17500.00, NULL, 2, 'disetujui', 'Perlengkapan toilet lantai 2',     3, '2026-10-10 10:02:00', '2026-10-10 09:35:00'),
('TRX-IN-20261012-0001',  'masuk',  '2026-10-12', 14,   5, 850000.00, 5, 2, 'disetujui', 'Penambahan kursi ruang rapat',        3, '2026-10-12 15:40:00', '2026-10-12 11:20:00'),
('TRX-OUT-20261013-0001', 'keluar', '2026-10-13',  6,   8,  58000.00, NULL, 2, 'disetujui', 'Penggantian tinta printer HR',     3, '2026-10-13 09:15:00', '2026-10-13 08:55:00'),
('TRX-IN-20261014-0001',  'masuk',  '2026-10-14',  9,  30,  55000.00, 2, 2, 'disetujui', 'Pengadaan mouse wireless',            3, '2026-10-14 13:11:00', '2026-10-14 10:05:00'),
('TRX-OUT-20261016-0001', 'keluar', '2026-10-16',  2,  30,   4000.00, NULL, 2, 'disetujui', 'Permintaan Divisi Marketing',      3, '2026-10-16 10:45:00', '2026-10-16 10:20:00'),
('TRX-IN-20261103-0001',  'masuk',  '2026-11-03',  4,  60,  38500.00, 3, 2, 'disetujui', 'Tambahan stok kertas HVS A4',         3, '2026-11-03 14:00:00', '2026-11-03 09:45:00'),
('TRX-IN-20261103-0002',  'masuk',  '2026-11-03', 17, 150,   5000.00, 1, 2, 'disetujui', 'Sticky notes untuk seluruh divisi',   3, '2026-11-03 14:10:00', '2026-11-03 10:00:00'),
('TRX-OUT-20261104-0001', 'keluar', '2026-11-04',  5,   6,  52000.00, NULL, 2, 'disetujui', 'Cetak dokumen legal F4',           3, '2026-11-04 11:30:00', '2026-11-04 11:00:00'),
('TRX-OUT-20261105-0001', 'keluar', '2026-11-05', 12,  12,  22000.00, NULL, 2, 'disetujui', 'Perlengkapan pantry',              3, '2026-11-05 08:55:00', '2026-11-05 08:30:00'),
('TRX-IN-20261109-0001',  'masuk',  '2026-11-09', 18,   6, 320000.00, 6, 2, 'disetujui', 'Toner pengganti printer lantai 1',    3, '2026-11-09 15:20:00', '2026-11-09 11:10:00'),
('TRX-OUT-20261110-0001', 'keluar', '2026-11-10',  9,  10,  79000.00, NULL, 2, 'disetujui', 'Permintaan Divisi IT',             3, '2026-11-10 09:40:00', '2026-11-10 09:10:00'),
('TRX-OUT-20261110-0002', 'keluar', '2026-11-10', 16,  25,  14000.00, NULL, 2, 'disetujui', 'Distribusi map ke divisi',         3, '2026-11-10 13:05:00', '2026-11-10 12:40:00'),
('TRX-IN-20261116-0001',  'masuk',  '2026-11-16', 13,  20,  18000.00, 4, 2, 'menunggu',  'Stok sapu ijuk sudah habis',        NULL, NULL, '2026-11-16 10:05:00'),
('TRX-OUT-20261117-0001', 'keluar', '2026-11-17',  7,  12,  62000.00, NULL, 2, 'menunggu', 'Permintaan tinta warna divisi desain', NULL, NULL, '2026-11-17 09:25:00'),
('TRX-OUT-20261118-0001', 'keluar', '2026-11-18', 10,   5,  88000.00, NULL, 2, 'menunggu', 'Penggantian keyboard rusak',        NULL, NULL, '2026-11-18 14:10:00'),
('TRX-IN-20261120-0001',  'masuk',  '2026-11-20', 15,   3, 1200000.00, 5, 2, 'menunggu', 'Meja rapat tambahan aula',          NULL, NULL, '2026-11-20 11:35:00'),
('TRX-OUT-20261121-0001', 'keluar', '2026-11-21',  3,  10,  12000.00, NULL, 2, 'ditolak',  'Jumlah melebihi kebutuhan divisi',  3, '2026-11-21 10:15:00', '2026-11-21 09:05:00'),
('TRX-IN-20261123-0001',  'masuk',  '2026-11-23',  8,  15,  65000.00, 2, 2, 'disetujui', 'Pengadaan kabel roll',                3, '2026-11-23 13:40:00', '2026-11-23 10:50:00'),
('TRX-OUT-20261124-0001', 'keluar', '2026-11-24',  1,  40,   4000.00, NULL, 2, 'disetujui', 'Paket alat tulis rapat koordinasi', 3, '2026-11-24 09:20:00', '2026-11-24 08:45:00'),
('TRX-OUT-20261125-0001', 'keluar', '2026-11-25', 12,   8,  22000.00, NULL, 2, 'disetujui', 'Perlengkapan kebersihan bulanan',   3, '2026-11-25 10:30:00', '2026-11-25 10:00:00'),
('TRX-IN-20261127-0001',  'masuk',  '2026-11-27',  6,  20,  42500.00, 6, 2, 'menunggu',  'Restock tinta hitam',               NULL, NULL, '2026-11-27 15:00:00');

-- ---------- TRANSAKSI (riwayat bulan sebelumnya, untuk tren 6 bulan) ----------
INSERT INTO `transaksi`
(`kode_transaksi`, `jenis`, `tanggal`, `barang_id`, `jumlah`, `harga_satuan`, `supplier_id`, `user_id`, `status`, `catatan`, `disetujui_oleh`, `disetujui_at`, `created_at`) VALUES
('TRX-IN-20260608-0001',  'masuk',  '2026-06-08',  1, 150,   2500.00, 1, 2, 'disetujui', 'Pengadaan alat tulis semester II',   3, '2026-06-08 13:10:00', '2026-06-08 09:20:00'),
('TRX-OUT-20260610-0001', 'keluar', '2026-06-10',  1,  30,   4000.00, NULL, 2, 'disetujui', 'Distribusi ATK divisi operasional', 3, '2026-06-10 10:05:00', '2026-06-10 09:30:00'),
('TRX-IN-20260707-0001',  'masuk',  '2026-07-07',  4,  80,  38000.00, 3, 2, 'disetujui', 'Restock kertas HVS A4',               3, '2026-07-07 14:15:00', '2026-07-07 10:40:00'),
('TRX-OUT-20260709-0001', 'keluar', '2026-07-09',  4,  25,  48000.00, NULL, 2, 'disetujui', 'Kebutuhan cetak laporan tengah tahun', 3, '2026-07-09 11:20:00', '2026-07-09 10:50:00'),
('TRX-IN-20260811-0001',  'masuk',  '2026-08-11',  9,  20,  55000.00, 2, 2, 'disetujui', 'Pengadaan mouse wireless',            3, '2026-08-11 15:05:00', '2026-08-11 11:35:00'),
('TRX-OUT-20260814-0001', 'keluar', '2026-08-14',  9,   6,  79000.00, NULL, 2, 'disetujui', 'Penggantian mouse rusak',           3, '2026-08-14 09:45:00', '2026-08-14 09:15:00'),
('TRX-IN-20260908-0001',  'masuk',  '2026-09-08',  6,  30,  42000.00, 6, 2, 'disetujui', 'Pengadaan tinta printer',             3, '2026-09-08 13:30:00', '2026-09-08 10:10:00'),
('TRX-OUT-20260915-0001', 'keluar', '2026-09-15',  6,  12,  58000.00, NULL, 2, 'disetujui', 'Penggantian tinta printer HR',      3, '2026-09-15 10:25:00', '2026-09-15 10:00:00'),
('TRX-IN-20260922-0001',  'masuk',  '2026-09-22', 11,  60,  12000.00, 4, 2, 'disetujui', 'Pengadaan perlengkapan kebersihan',   3, '2026-09-22 14:40:00', '2026-09-22 11:05:00'),
('TRX-OUT-20260925-0001', 'keluar', '2026-09-25', 11,  15,  17500.00, NULL, 2, 'disetujui', 'Perlengkapan toilet dan pantry',    3, '2026-09-25 09:35:00', '2026-09-25 09:05:00');

-- ---------- LOG AKTIVITAS ----------
INSERT INTO `log_aktivitas` (`user_id`, `aksi`, `modul`, `deskripsi`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 'LOGIN',  'Autentikasi', 'Login berhasil sebagai Administrator',            '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-27 14:00:12'),
(3, 'LOGIN',  'Autentikasi', 'Login berhasil sebagai Manajer',                  '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-27 14:05:44'),
(3, 'SETUJUI','Transaksi',   'Menyetujui transaksi TRX-IN-20261123-0001',       '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-23 13:40:22'),
(2, 'LOGIN',  'Autentikasi', 'Login berhasil sebagai Staff Gudang',             '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-28 09:42:05'),
(2, 'TAMBAH', 'Transaksi',   'Menambahkan transaksi TRX-IN-20261127-0001',      '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-27 15:00:31'),
(2, 'UBAH',   'Barang',      'Mengubah data barang BRG-0010 Keyboard USB Standard', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-28 09:55:10'),
(1, 'TAMBAH', 'Pengguna',    'Menambahkan user baru: Rizky Pratama',            '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-28 10:12:48'),
(1, 'LOGIN',  'Autentikasi', 'Login berhasil sebagai Administrator',            '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-29 08:15:03'),
(3, 'TOLAK',  'Transaksi',   'Menolak transaksi TRX-OUT-20261121-0001',         '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-21 10:15:37'),
(1, 'UBAH',   'Role',        'Memperbarui permission role Staff Gudang',        '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-29 08:40:19');

-- =====================================================================
--  SELESAI. Aplikasi siap dijalankan.
--  Akun demo:
--    admin   / Admin#123    (Administrator)
--    gudang  / Gudang#123   (Staff Gudang)
--    manajer / Manajer#123  (Manajer)
-- =====================================================================
