<?php
/**
 * Halaman Login
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/rbac.php';

if (sudah_login()) {
    redirect(url('dashboard'));
}

$error = '';
$username = '';
$flash = ambil_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $error = 'Sesi formulir kedaluwarsa. Silakan coba lagi.';
    } else {
        $username = input('username');
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $error = 'Username dan password wajib diisi.';
        } else {
            [$berhasil, $pesan] = coba_login($koneksi, $username, $password);
            if ($berhasil) {
                set_flash('success', $pesan);
                redirect(url('dashboard'));
            }
            $error = $pesan;
        }
    }
}
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login &middot; <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
</head>

<body class="halaman-login">
    <div class="login-wrap">
        <section class="login-brand">
            <div class="login-brand-inner">
                <div class="brand-logo brand-logo-lg"><?= ikon('barang', 'ico ico-brand') ?></div>
                <h1><?= e(APP_LONG_NAME) ?></h1>
                <p class="login-tagline">Kelola data barang, transaksi stok masuk/keluar, dan laporan inventory
                    dalam satu aplikasi terpadu dengan pengaturan hak akses berbasis role.</p>

                <ul class="login-fitur">
                    <li><span class="tick">&#10003;</span> CRUD Barang, Kategori, Supplier, Transaksi &amp; User</li>
                    <li><span class="tick">&#10003;</span> 3 Role: Administrator, Staff Gudang, Manajer</li>
                    <li><span class="tick">&#10003;</span> Pengelolaan RBAC (Role Based Access Control)</li>
                    <li><span class="tick">&#10003;</span> Persetujuan transaksi &amp; log aktivitas</li>
                    <li><span class="tick">&#10003;</span> Laporan stok, transaksi, dan cetak</li>
                </ul>

                <div class="login-identitas">
                    <span><?= e(APP_INSTANSI) ?></span>
                    <span><?= e(APP_MATAKULIAH) ?> &middot; <?= e(APP_KELAS) ?></span>
                </div>
            </div>
        </section>

        <section class="login-form-area">
            <div class="login-card">
                <h2>Masuk ke Aplikasi</h2>
                <p class="login-sub">Silakan gunakan akun yang telah terdaftar.</p>

                <?php foreach ($flash as $f): ?>
                    <div class="alert alert-<?= e($f['tipe']) ?>">
                        <span><?= e($f['pesan']) ?></span>
                    </div>
                <?php endforeach; ?>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger">
                        <span><?= e($error) ?></span>
                    </div>
                <?php endif; ?>

                <form method="post" action="login.php" autocomplete="off">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input class="form-control" type="text" id="username" name="username"
                            value="<?= e($username) ?>" placeholder="contoh: admin" required autofocus>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-grup">
                            <input class="form-control" type="password" id="password" name="password"
                                placeholder="Masukkan password" required>
                            <button class="btn btn-light" type="button" id="tombolLiatPassword">Lihat</button>
                        </div>
                    </div>
                    <button class="btn btn-primary btn-block" type="submit">Masuk</button>
                </form>

                <div class="akun-demo">
                    <p class="akun-demo-judul">Akun demo untuk penilaian</p>
                    <div class="akun-demo-list">
                        <button type="button" class="akun-demo-item" data-user="admin" data-pass="Admin#123">
                            <strong>Administrator</strong>
                            <span>admin / Admin#123</span>
                        </button>
                        <button type="button" class="akun-demo-item" data-user="gudang" data-pass="Gudang#123">
                            <strong>Staff Gudang</strong>
                            <span>gudang / Gudang#123</span>
                        </button>
                        <button type="button" class="akun-demo-item" data-user="manajer" data-pass="Manajer#123">
                            <strong>Manajer</strong>
                            <span>manajer / Manajer#123</span>
                        </button>
                    </div>
                </div>

                <p class="login-catatan">
                    &copy; <?= date('Y') ?> <?= e(APP_PEMILIK) ?> &middot; <?= e(APP_NIM) ?> &middot; <?= e(APP_KELAS) ?>
                </p>
            </div>
        </section>
    </div>
    <script src="assets/js/app.js"></script>
</body>

</html>
