<?php
/**
 * MODUL DASHBOARD
 * Ringkasan kondisi inventory, transaksi terbaru, dan peringatan stok.
 */

$user = user_aktif();

/* ---------- STATISTIK UTAMA ---------- */
$totalBarang    = (int) q_val($koneksi, 'SELECT COUNT(*) FROM barang');
$totalStok      = (int) q_val($koneksi, 'SELECT COALESCE(SUM(stok),0) FROM barang');
$nilaiInventory = (float) q_val($koneksi, 'SELECT COALESCE(SUM(stok * harga_beli),0) FROM barang');
$stokRendah     = (int) q_val($koneksi, 'SELECT COUNT(*) FROM barang WHERE stok > 0 AND stok <= stok_minimum');
$stokHabis      = (int) q_val($koneksi, 'SELECT COUNT(*) FROM barang WHERE stok <= 0');
$menunggu       = (int) q_val($koneksi, "SELECT COUNT(*) FROM transaksi WHERE status = 'menunggu'");

$awalBulan    = date('Y-m-01');
$trxBulanIni  = (int) q_val($koneksi, 'SELECT COUNT(*) FROM transaksi WHERE tanggal >= ?', [$awalBulan]);
$masukBulanIni  = (int) q_val($koneksi, "SELECT COUNT(*) FROM transaksi WHERE jenis = 'masuk' AND tanggal >= ?", [$awalBulan]);
$keluarBulanIni = (int) q_val($koneksi, "SELECT COUNT(*) FROM transaksi WHERE jenis = 'keluar' AND tanggal >= ?", [$awalBulan]);
$totalKategori  = (int) q_val($koneksi, 'SELECT COUNT(*) FROM kategori');
$totalSupplier  = (int) q_val($koneksi, 'SELECT COUNT(*) FROM supplier');
$totalUser      = (int) q_val($koneksi, 'SELECT COUNT(*) FROM users');

/* ---------- TRANSAKSI TERBARU ---------- */
$transaksiTerbaru = q_all($koneksi, 'SELECT t.*, b.nama_barang, b.kode_barang, b.satuan, u.nama_lengkap
                                     FROM transaksi t
                                     JOIN barang b ON b.id = t.barang_id
                                     JOIN users u ON u.id = t.user_id
                                     ORDER BY t.tanggal DESC, t.id DESC
                                     LIMIT 6');

/* ---------- BARANG STOK KRITIS ---------- */
$stokKritis = q_all($koneksi, 'SELECT b.*, k.nama_kategori
                               FROM barang b JOIN kategori k ON k.id = b.kategori_id
                               WHERE b.stok <= b.stok_minimum
                               ORDER BY (b.stok - b.stok_minimum) ASC, b.stok ASC
                               LIMIT 6');

/* ---------- DISTRIBUSI PER KATEGORI ---------- */
$perKategori = q_all($koneksi, 'SELECT k.nama_kategori, COUNT(b.id) AS jumlah_barang,
                                       COALESCE(SUM(b.stok),0) AS total_stok
                                FROM kategori k
                                LEFT JOIN barang b ON b.kategori_id = k.id
                                GROUP BY k.id, k.nama_kategori
                                ORDER BY total_stok DESC');
$maxStokKategori = 1;
foreach ($perKategori as $pk) {
    $maxStokKategori = max($maxStokKategori, (int) $pk['total_stok']);
}

/* ---------- TREN 6 BULAN TERAKHIR ---------- */
$tren = [];
for ($i = 5; $i >= 0; $i--) {
    $awal = date('Y-m-01', strtotime("-$i month"));
    $akhir = date('Y-m-t', strtotime("-$i month"));
    $masuk = (int) q_val($koneksi, "SELECT COALESCE(SUM(jumlah),0) FROM transaksi
                                    WHERE jenis='masuk' AND status='disetujui' AND tanggal BETWEEN ? AND ?",
        [$awal, $akhir]);
    $keluar = (int) q_val($koneksi, "SELECT COALESCE(SUM(jumlah),0) FROM transaksi
                                     WHERE jenis='keluar' AND status='disetujui' AND tanggal BETWEEN ? AND ?",
        [$awal, $akhir]);
    $tren[] = [
        'label'  => date('M', strtotime($awal)),
        'masuk'  => $masuk,
        'keluar' => $keluar,
    ];
}
$maxTren = 1;
foreach ($tren as $t) {
    $maxTren = max($maxTren, $t['masuk'], $t['keluar']);
}
?>

<div class="page-head">
    <div>
        <h2><?= ikon('dashboard') ?> Selamat datang, <?= e(explode(' ', $user['nama'])[0]) ?>!</h2>
        <p>Ringkasan kondisi inventory per <strong><?= e(tanggal_id(date('Y-m-d'), true)) ?></strong>
            &middot; Anda masuk sebagai <strong><?= e($user['role']) ?></strong></p>
    </div>
    <div class="page-head-aksi">
        <?php if (can('transaksi.create')): ?>
            <a class="btn btn-primary" href="<?= e(url('transaksi', ['aksi' => 'tambah'])) ?>">
                <?= ikon('plus', 'ico ico-xs') ?> Catat Transaksi
            </a>
        <?php endif; ?>
        <?php if (can('laporan.view')): ?>
            <a class="btn btn-light" href="<?= e(url('laporan')) ?>">
                <?= ikon('laporan', 'ico ico-xs') ?> Lihat Laporan
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($menunggu > 0 && can('transaksi.approve')): ?>
    <div class="alert alert-warn">
        <span><?= ikon('setuju', 'ico ico-sm') ?> Terdapat <strong><?= $menunggu ?> transaksi</strong> yang menunggu
            persetujuan Anda.
            <a href="<?= e(url('persetujuan')) ?>">Buka halaman persetujuan &rarr;</a></span>
    </div>
<?php endif; ?>

<div class="stat-grid">
    <div class="stat">
        <div class="stat-ikon"><?= ikon('barang') ?></div>
        <div class="stat-info">
            <span>TOTAL BARANG</span>
            <strong><?= number_format($totalBarang, 0, ',', '.') ?></strong>
            <small><?= $totalKategori ?> kategori &middot; <?= $totalSupplier ?> supplier</small>
        </div>
    </div>
    <div class="stat">
        <div class="stat-ikon biru"><?= ikon('stok') ?></div>
        <div class="stat-info">
            <span>TOTAL STOK TERSEDIA</span>
            <strong><?= number_format($totalStok, 0, ',', '.') ?></strong>
            <small>Nilai inventory <?= rupiah($nilaiInventory) ?></small>
        </div>
    </div>
    <div class="stat">
        <div class="stat-ikon hijau"><?= ikon('transaksi') ?></div>
        <div class="stat-info">
            <span>TRANSAKSI BULAN INI</span>
            <strong><?= number_format($trxBulanIni, 0, ',', '.') ?></strong>
            <small><?= $masukBulanIni ?> masuk &middot; <?= $keluarBulanIni ?> keluar</small>
        </div>
    </div>
    <div class="stat">
        <div class="stat-ikon <?= ($stokRendah + $stokHabis) > 0 ? 'merah' : 'kuning' ?>"><?= ikon('setuju') ?></div>
        <div class="stat-info">
            <span>PERLU PERHATIAN</span>
            <strong><?= $stokRendah + $stokHabis ?></strong>
            <small><?= $stokRendah ?> stok rendah &middot; <?= $stokHabis ?> stok habis</small>
        </div>
    </div>
</div>

<div class="grid-3">
    <div>
        <div class="card">
            <div class="card-head">
                <h3><?= ikon('transaksi') ?> Transaksi Terbaru</h3>
                <a class="btn btn-light btn-sm" href="<?= e(url('transaksi')) ?>">Lihat semua</a>
            </div>
            <div class="tabel-wrap">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Barang</th>
                            <th>Jenis</th>
                            <th class="text-right">Jumlah</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$transaksiTerbaru): ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <div class="empty-ikon"><?= ikon('transaksi', 'ico ico-xl') ?></div>
                                        <h3>Belum ada transaksi</h3>
                                        <p>Transaksi stok masuk/keluar akan tampil di sini.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($transaksiTerbaru as $t): ?>
                                <tr>
                                    <td><span class="kode-sel"><?= e($t['kode_transaksi']) ?></span></td>
                                    <td>
                                        <div class="nama-utama"><?= e(potong($t['nama_barang'], 28)) ?></div>
                                        <div class="sub-teks"><?= e($t['kode_barang']) ?></div>
                                    </td>
                                    <td><?= badge_jenis($t['jenis']) ?></td>
                                    <td class="text-right nowrap">
                                        <?= $t['jenis'] === 'masuk' ? '+' : '-' ?><?= number_format((int) $t['jumlah'], 0, ',', '.') ?>
                                        <span class="sub-teks"><?= e($t['satuan']) ?></span>
                                    </td>
                                    <td class="nowrap"><?= e(date('d/m/Y', strtotime($t['tanggal']))) ?></td>
                                    <td><?= badge_status_transaksi($t['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <h3><?= ikon('laporan') ?> Tren Stok Masuk &amp; Keluar (6 Bulan)</h3>
            </div>
            <div class="card-body">
                <div class="mini-chart">
                    <?php foreach ($tren as $t): ?>
                        <div class="kolom">
                            <div class="batang masuk" style="height: <?= max(3, (int) round($t['masuk'] / $maxTren * 100)) ?>%"
                                title="Masuk: <?= $t['masuk'] ?> unit"></div>
                            <div class="batang keluar" style="height: <?= max(3, (int) round($t['keluar'] / $maxTren * 100)) ?>%"
                                title="Keluar: <?= $t['keluar'] ?> unit"></div>
                            <span class="label"><?= e($t['label']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="mt-3" style="display:flex; gap:16px; font-size:12px; color:#64748b;">
                    <span><span class="badge badge-in"><span class="dot"></span>Masuk</span></span>
                    <span><span class="badge badge-out"><span class="dot"></span>Keluar</span></span>
                    <span class="text-muted">Satuan: unit barang (transaksi disetujui)</span>
                </div>
            </div>
        </div>
    </div>

    <div>
        <div class="card">
            <div class="card-head">
                <h3><?= ikon('barang') ?> Stok Kritis</h3>
                <span class="badge badge-warn"><?= count($stokKritis) ?></span>
            </div>
            <div class="card-body">
                <?php if (!$stokKritis): ?>
                    <div class="empty-state" style="padding:14px 6px;">
                        <div class="empty-ikon" style="width:56px;height:56px;"><?= ikon('setuju', 'ico ico-lg') ?></div>
                        <h3 style="font-size:14px;">Semua stok aman</h3>
                        <p>Tidak ada barang di bawah stok minimum.</p>
                    </div>
                <?php else: ?>
                    <div class="bar-chart">
                        <?php foreach ($stokKritis as $sk): ?>
                            <?php
                            $rasio = (int) $sk['stok_minimum'] > 0
                                ? min(100, (int) round((int) $sk['stok'] / (int) $sk['stok_minimum'] * 100))
                                : 0;
                            $kelas = (int) $sk['stok'] <= 0 ? 'merah' : ($rasio < 50 ? 'merah' : 'kuning');
                            ?>
                            <div class="bar-item">
                                <span title="<?= e($sk['nama_barang']) ?>"><?= e(potong($sk['nama_barang'], 16)) ?></span>
                                <div class="bar-track">
                                    <div class="bar-fill <?= $kelas ?>" style="width: <?= max(3, $rasio) ?>%"></div>
                                </div>
                                <span class="bar-nilai"><?= (int) $sk['stok'] ?>/<?= (int) $sk['stok_minimum'] ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <a class="btn btn-light btn-sm mt-3 btn-block" href="<?= e(url('barang', ['status_stok' => 'rendah'])) ?>">
                        Lihat barang bermasalah
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <h3><?= ikon('kategori') ?> Stok per Kategori</h3>
            </div>
            <div class="card-body">
                <div class="bar-chart">
                    <?php foreach ($perKategori as $pk): ?>
                        <div class="bar-item">
                            <span title="<?= e($pk['nama_kategori']) ?>"><?= e(potong($pk['nama_kategori'], 16)) ?></span>
                            <div class="bar-track">
                                <div class="bar-fill hijau"
                                    style="width: <?= max(2, (int) round((int) $pk['total_stok'] / $maxStokKategori * 100)) ?>%"></div>
                            </div>
                            <span class="bar-nilai"><?= number_format((int) $pk['total_stok'], 0, ',', '.') ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <h3><?= ikon('role') ?> Ringkasan Akses</h3>
            </div>
            <div class="card-body">
                <div class="detail-list">
                    <div class="dl-item">
                        <dt>Role Anda</dt>
                        <dd><span class="badge badge-role"><?= e($user['role']) ?></span></dd>
                    </div>
                    <div class="dl-item">
                        <dt>Jumlah permission</dt>
                        <dd><?= count(daftar_akses()) ?> dari <?= (int) q_val($koneksi, 'SELECT COUNT(*) FROM permissions') ?></dd>
                    </div>
                    <div class="dl-item">
                        <dt>Total pengguna</dt>
                        <dd><?= $totalUser ?> akun</dd>
                    </div>
                    <div class="dl-item">
                        <dt>Login terakhir</dt>
                        <dd><?= e(tanggal_jam_id($user['login_at'] ?? null)) ?></dd>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
