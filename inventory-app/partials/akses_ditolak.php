<?php
/** Halaman 403 - akses ditolak. */
$flash = ambil_flash();
require __DIR__ . '/header.php';
?>
<div class="page-head">
    <div>
        <h2><?= ikon('role') ?> Akses Ditolak</h2>
        <p>Role <strong><?= e(user_aktif()['role'] ?? '-') ?></strong> tidak diizinkan membuka halaman ini.</p>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="empty-state">
            <div class="empty-ikon"><?= ikon('role', 'ico ico-xl') ?></div>
            <h3>Hak akses tidak mencukupi (HTTP 403)</h3>
            <p>Aplikasi ini menerapkan <strong>RBAC (Role Based Access Control)</strong>. Setiap halaman hanya dapat
                dibuka jika role Anda memiliki permission yang sesuai.</p>
            <p class="text-muted"><code><?= e($pesanAkses ?? '') ?></code></p>
            <a class="btn btn-primary" href="<?= e(url('dashboard')) ?>"><?= ikon('kembali', 'ico ico-xs') ?> Kembali ke Dashboard</a>
        </div>
    </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
