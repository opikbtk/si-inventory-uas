<?php
/**
 * RBAC (Role Based Access Control)
 * ---------------------------------------------------------------
 * Setiap user memiliki satu role. Role memiliki banyak permission.
 * Penanda permission berbentuk "modul.aksi", contoh: barang.create
 * Pengecekan dilakukan dengan can('barang.create').
 */

/** Daftar permission milik user aktif. */
function daftar_akses(): array
{
    return $_SESSION['user']['permissions'] ?? [];
}

/** Cek apakah user aktif punya satu permission. */
function can(string $kode): bool
{
    return in_array($kode, daftar_akses(), true);
}

/** Cek apakah user aktif punya salah satu permission. */
function can_any(array $kode): bool
{
    foreach ($kode as $satu) {
        if (can($satu)) {
            return true;
        }
    }
    return false;
}

/** Cek apakah user aktif memiliki role tertentu (berdasarkan nama). */
function punya_role(string ...$namaRole): bool
{
    $role = $_SESSION['user']['role'] ?? '';
    foreach ($namaRole as $r) {
        if (strcasecmp($role, $r) === 0) {
            return true;
        }
    }
    return false;
}

/** Hentikan akses jika permission tidak dimiliki. */
function wajib_akses(string $kode, string $pesan = ''): void
{
    if (can($kode)) {
        return;
    }
    http_response_code(403);
    $halaman_judul = 'Akses Ditolak';
    $halaman_sub = 'Anda tidak memiliki hak akses untuk halaman ini.';
    $pesanAkses = $pesan !== ''
        ? $pesan
        : 'Permission yang dibutuhkan: ' . $kode;
    require __DIR__ . '/../partials/akses_ditolak.php';
    exit;
}

/**
 * Sinkronkan ulang daftar permission pada session
 * (dipakai setelah admin mengubah hak akses role).
 */
function muat_ulang_akses(mysqli $koneksi): void
{
    if (!sudah_login()) {
        return;
    }
    $roleId = (int) $_SESSION['user']['role_id'];
    $data = [];
    $hasil = q($koneksi, 'SELECT p.kode FROM role_permissions rp
                          JOIN permissions p ON p.id = rp.permission_id
                          WHERE rp.role_id = ?', [$roleId]);
    while ($baris = $hasil->fetch_assoc()) {
        $data[] = $baris['kode'];
    }
    $hasil->free();
    $_SESSION['user']['permissions'] = $data;

    $role = q_row($koneksi, 'SELECT nama_role, level FROM roles WHERE id = ?', [$roleId]);
    if ($role) {
        $_SESSION['user']['role'] = $role['nama_role'];
        $_SESSION['user']['level'] = (int) $role['level'];
    }
}

/**
 * Struktur menu sidebar.
 * Setiap item wajib memiliki permission agar tampil.
 */
function menu_sidebar(): array
{
    return [
        [
            'judul' => 'Ringkasan',
            'items' => [
                ['page' => 'dashboard', 'label' => 'Dashboard', 'ikon' => 'dashboard', 'perm' => 'dashboard.view'],
            ],
        ],
        [
            'judul' => 'Data Master',
            'items' => [
                ['page' => 'barang',   'label' => 'Data Barang',   'ikon' => 'barang',   'perm' => 'barang.view'],
                ['page' => 'kategori', 'label' => 'Kategori',      'ikon' => 'kategori', 'perm' => 'kategori.view'],
                ['page' => 'supplier', 'label' => 'Supplier',      'ikon' => 'supplier', 'perm' => 'supplier.view'],
            ],
        ],
        [
            'judul' => 'Transaksi',
            'items' => [
                ['page' => 'transaksi', 'label' => 'Transaksi Stok', 'ikon' => 'transaksi', 'perm' => 'transaksi.view'],
                ['page' => 'persetujuan', 'label' => 'Persetujuan', 'ikon' => 'setuju', 'perm' => 'transaksi.approve'],
            ],
        ],
        [
            'judul' => 'Analisis',
            'items' => [
                ['page' => 'laporan', 'label' => 'Laporan', 'ikon' => 'laporan', 'perm' => 'laporan.view'],
            ],
        ],
        [
            'judul' => 'Administrasi',
            'items' => [
                ['page' => 'users', 'label' => 'Manajemen User', 'ikon' => 'user', 'perm' => 'user.view'],
                ['page' => 'roles', 'label' => 'Role & Permission', 'ikon' => 'role', 'perm' => 'role.view'],
                ['page' => 'log',   'label' => 'Log Aktivitas', 'ikon' => 'log', 'perm' => 'log.view'],
            ],
        ],
    ];
}

/** Daftar permission dikelompokkan per modul (untuk form RBAC). */
function permission_per_modul(mysqli $koneksi): array
{
    $data = q_all($koneksi, 'SELECT id, kode, nama, modul FROM permissions ORDER BY modul, id');
    $hasil = [];
    foreach ($data as $baris) {
        $hasil[$baris['modul']][] = $baris;
    }
    return $hasil;
}
