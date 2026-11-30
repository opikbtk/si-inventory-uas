<?php
/**
 * =============================================================
 *  SI-INVENTORY - Sistem Informasi Inventory
 *  UAS Pemrograman Web 2
 *  Nama  : Mohamad Taufik Wibowo
 *  NIM   : 231011400164
 *  Kelas : 07TPLE004
 * =============================================================
 *  File ini berisi konfigurasi utama aplikasi.
 *  Untuk hosting (InfinityFree / cPanel), cukup ubah nilai
 *  pada bagian KONFIGURASI DATABASE di bawah ini.
 * =============================================================
 */

// ---------- IDENTITAS APLIKASI ----------
define('APP_NAME',        'SI-INVENTORY');
define('APP_LONG_NAME',   'Sistem Informasi Inventory');
define('APP_INSTANSI',    'CV Berkah Jaya Mandiri');
define('APP_VERSION',     '1.0.0');
define('APP_PEMILIK',     'Mohamad Taufik Wibowo');
define('APP_NIM',         '231011400164');
define('APP_KELAS',       '07TPLE004');
define('APP_MATAKULIAH',  'Pemrograman Web 2');

// ---------- KONFIGURASI DATABASE ----------
// Default = XAMPP lokal. Ubah saat upload ke hosting.
$DB_CONFIG = [
    'host'    => '127.0.0.1',
    'port'    => 3306,
    'user'    => 'root',
    'pass'    => '',
    'name'    => 'db_inventory_uas',
    'charset' => 'utf8mb4',
];

// ---------- PENGATURAN APLIKASI ----------
define('APP_TIMEZONE',      'Asia/Jakarta');
define('APP_ITEM_PER_PAGE', 10);   // jumlah baris per halaman tabel
define('APP_MIN_STOK_PERSEN', 0);  // cadangan konfigurasi ambang stok

// ---------- OVERRIDE LOKAL (tidak ikut diunggah ke hosting) ----------
// Berguna saat pengembangan: file ini opsional.
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

date_default_timezone_set(APP_TIMEZONE);
