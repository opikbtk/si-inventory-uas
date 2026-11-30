<?php
/** Layout bagian atas: <head>, sidebar, dan topbar. */
if (!isset($halaman_judul)) {
    $halaman_judul = 'Dashboard';
}
$user = user_aktif();
$flash = $flash ?? [];
$pageAktif = isset($_GET['page']) ? (string) $_GET['page'] : 'dashboard';
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($halaman_judul) ?> &middot; <?= e(APP_NAME) ?></title>
    <meta name="description" content="<?= e(APP_LONG_NAME) ?> - UAS Pemrograman Web 2">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
</head>

<body>
    <div class="app" id="app">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-brand">
                <div class="brand-logo">
                    <?= ikon('barang', 'ico ico-brand') ?>
                </div>
                <div class="brand-text">
                    <strong><?= e(APP_NAME) ?></strong>
                    <span><?= e(APP_INSTANSI) ?></span>
                </div>
            </div>

            <nav class="sidebar-nav">
                <?php foreach (menu_sidebar() as $grup): ?>
                    <?php
                    // saring menu sesuai hak akses
                    $itemTampil = array_filter($grup['items'], fn($it) => $it['perm'] === null || can($it['perm']));
                    if (!$itemTampil) {
                        continue;
                    }
                    ?>
                    <div class="nav-grup">
                        <p class="nav-judul"><?= e($grup['judul']) ?></p>
                        <?php foreach ($itemTampil as $item): ?>
                            <a class="nav-link <?= $pageAktif === $item['page'] ? 'active' : '' ?>"
                                href="<?= e(url($item['page'])) ?>">
                                <?= ikon($item['ikon']) ?>
                                <span><?= e($item['label']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </nav>

            <div class="sidebar-footer">
                <div class="user-mini">
                    <div class="avatar"><?= e(strtoupper(mb_substr($user['nama'] ?? 'U', 0, 1))) ?></div>
                    <div class="user-mini-info">
                        <strong><?= e(potong($user['nama'] ?? '-', 18)) ?></strong>
                        <span><?= e($user['role'] ?? '-') ?></span>
                    </div>
                </div>
                <p class="versi">v<?= e(APP_VERSION) ?> &middot; UAS PW2</p>
            </div>
        </aside>

        <div class="main">
            <header class="topbar">
                <button class="btn-icon" id="tombolMenu" type="button" aria-label="Buka menu">
                    <?= ikon('menu') ?>
                </button>
                <div class="topbar-judul">
                    <h1><?= e($halaman_judul) ?></h1>
                    <p><?= e(APP_LONG_NAME) ?> &middot; <?= e(APP_INSTANSI) ?></p>
                </div>
                <div class="topbar-aksi">
                    <span class="badge badge-role"><?= ikon('role', 'ico ico-xs') ?> <?= e($user['role'] ?? '-') ?></span>
                    <a class="btn-icon" href="<?= e(url('profil')) ?>" title="Profil saya">
                        <?= ikon('user') ?>
                    </a>
                    <a class="btn btn-light btn-sm" href="logout.php"
                        data-konfirmasi="Keluar dari aplikasi sekarang?">
                        <?= ikon('logout', 'ico ico-xs') ?> Keluar
                    </a>
                </div>
            </header>

            <main class="content">
                <?php foreach ($flash as $f): ?>
                    <?php /* pesan flash disusun di modul dan seluruh data dinamisnya
                             sudah di-escape dengan e() pada sumbernya, sehingga boleh
                             ditampilkan apa adanya agar tag <strong> ikut ter-render */ ?>
                    <div class="alert alert-<?= e($f['tipe']) ?>">
                        <span><?= $f['pesan'] ?></span>
                        <button class="alert-close" type="button" aria-label="Tutup">&times;</button>
                    </div>
                <?php endforeach; ?>
