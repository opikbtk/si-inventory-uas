<?php
/**
 * =============================================================
 *  SI-INVENTORY - Front Controller
 *  Semua halaman diakses melalui index.php?page=nama-halaman
 *  sehingga pengecekan login & hak akses terpusat di sini.
 * =============================================================
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/rbac.php';

wajib_login();

// ---------- DAFTAR HALAMAN (whitelist) ----------
// format: 'page' => [judul, permission, file modul]
$daftarHalaman = [
    'dashboard'    => ['Dashboard',            'dashboard.view',    'modules/dashboard.php'],
    'barang'       => ['Data Barang',          'barang.view',       'modules/barang.php'],
    'kategori'     => ['Kategori Barang',      'kategori.view',     'modules/kategori.php'],
    'supplier'     => ['Data Supplier',        'supplier.view',     'modules/supplier.php'],
    'transaksi'    => ['Transaksi Stok',       'transaksi.view',    'modules/transaksi.php'],
    'persetujuan'  => ['Persetujuan Transaksi','transaksi.approve', 'modules/persetujuan.php'],
    'laporan'      => ['Laporan Inventory',    'laporan.view',      'modules/laporan.php'],
    'users'        => ['Manajemen User',       'user.view',         'modules/users.php'],
    'roles'        => ['Role & Permission',    'role.view',         'modules/roles.php'],
    'log'          => ['Log Aktivitas',        'log.view',          'modules/log.php'],
    'profil'       => ['Profil Saya',          null,                'modules/profil.php'],
];

$page = isset($_GET['page']) ? (string) $_GET['page'] : 'dashboard';

if (!isset($daftarHalaman[$page])) {
    http_response_code(404);
    $halaman_judul = 'Halaman Tidak Ditemukan';
    $halaman_sub = 'Alamat yang Anda tuju tidak tersedia.';
    require __DIR__ . '/partials/tidak_ditemukan.php';
    exit;
}

[$judul, $permission, $fileModul] = $daftarHalaman[$page];

if ($permission !== null) {
    wajib_akses($permission);
}

// ---------- RENDER ----------
// Modul dijalankan lebih dahulu di dalam output buffer agar proses POST/redirect
// (PRG) tetap dapat mengirim header Location sebelum ada output terkirim.
$halaman_judul = $judul;
$flash = ambil_flash();

ob_start();
require __DIR__ . '/' . $fileModul;
$konten_modul = ob_get_clean();

require __DIR__ . '/partials/header.php';
echo $konten_modul;
require __DIR__ . '/partials/footer.php';
