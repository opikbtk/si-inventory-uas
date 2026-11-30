<?php
/** Halaman 404 - halaman tidak ditemukan. */
$flash = ambil_flash();
require __DIR__ . '/header.php';
?>
<div class="page-head">
    <div>
        <h2>Halaman Tidak Ditemukan</h2>
        <p>Alamat yang Anda tuju tidak tersedia di aplikasi ini.</p>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="empty-state">
            <div class="empty-ikon"><?= ikon('cari', 'ico ico-xl') ?></div>
            <h3>Galat 404</h3>
            <p>Periksa kembali tautan atau gunakan menu di samping untuk berpindah halaman.</p>
            <a class="btn btn-primary" href="<?= e(url('dashboard')) ?>"><?= ikon('kembali', 'ico ico-xs') ?> Kembali ke Dashboard</a>
        </div>
    </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
