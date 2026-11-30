<?php
/**
 * MODUL LAPORAN
 * Tiga jenis laporan: stok barang, transaksi, dan rekap per kategori.
 */

$jenis = input('jenis', 'stok', 'GET');
if (!in_array($jenis, ['stok', 'transaksi', 'kategori'], true)) {
    $jenis = 'stok';
}

$fKategori = input_int('kategori', 0, 'GET');
$fStatus   = input('status_stok', '', 'GET');
$fDari     = input('dari', '', 'GET');
$fSampai   = input('sampai', '', 'GET');
$fJenisTrx = input('jenis_trx', '', 'GET');

$daftarKategori = q_all($koneksi, 'SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori');

/* ---------- LAPORAN STOK ---------- */
$whereStok  = ['1 = 1'];
$paramsStok = [];
if ($fKategori > 0) {
    $whereStok[] = 'b.kategori_id = ?';
    $paramsStok[] = $fKategori;
}
if ($fStatus === 'aman') {
    $whereStok[] = 'b.stok > b.stok_minimum';
} elseif ($fStatus === 'rendah') {
    $whereStok[] = 'b.stok > 0 AND b.stok <= b.stok_minimum';
} elseif ($fStatus === 'habis') {
    $whereStok[] = 'b.stok <= 0';
}
$whereStokSql = implode(' AND ', $whereStok);

$dataStok = q_all($koneksi, "SELECT b.*, k.nama_kategori, s.nama_supplier
                             FROM barang b
                             JOIN kategori k ON k.id = b.kategori_id
                             LEFT JOIN supplier s ON s.id = b.supplier_id
                             WHERE $whereStokSql
                             ORDER BY k.nama_kategori, b.nama_barang", $paramsStok);

/* ---------- LAPORAN TRANSAKSI ---------- */
$whereTrx  = ['1 = 1'];
$paramsTrx = [];
if ($fDari !== '' && strtotime($fDari)) {
    $whereTrx[] = 't.tanggal >= ?';
    $paramsTrx[] = $fDari;
} else {
    $fDari = date('Y-m-01');
    $whereTrx[] = 't.tanggal >= ?';
    $paramsTrx[] = $fDari;
}
if ($fSampai !== '' && strtotime($fSampai)) {
    $whereTrx[] = 't.tanggal <= ?';
    $paramsTrx[] = $fSampai;
} else {
    $fSampai = date('Y-m-d');
    $whereTrx[] = 't.tanggal <= ?';
    $paramsTrx[] = $fSampai;
}
if (in_array($fJenisTrx, ['masuk', 'keluar'], true)) {
    $whereTrx[] = 't.jenis = ?';
    $paramsTrx[] = $fJenisTrx;
}
$whereTrxSql = implode(' AND ', $whereTrx);

$dataTrx = q_all($koneksi, "SELECT t.*, b.nama_barang, b.kode_barang, b.satuan, k.nama_kategori,
                                   u.nama_lengkap AS pencatat, s.nama_supplier
                            FROM transaksi t
                            JOIN barang b ON b.id = t.barang_id
                            JOIN kategori k ON k.id = b.kategori_id
                            JOIN users u ON u.id = t.user_id
                            LEFT JOIN supplier s ON s.id = t.supplier_id
                            WHERE $whereTrxSql
                            ORDER BY t.tanggal ASC, t.id ASC", $paramsTrx);

$rekapTrx = ['masuk' => 0, 'keluar' => 0, 'nilai_masuk' => 0.0, 'nilai_keluar' => 0.0];
foreach ($dataTrx as $t) {
    if ($t['status'] !== 'disetujui') {
        continue;
    }
    if ($t['jenis'] === 'masuk') {
        $rekapTrx['masuk'] += (int) $t['jumlah'];
        $rekapTrx['nilai_masuk'] += (float) $t['jumlah'] * (float) $t['harga_satuan'];
    } else {
        $rekapTrx['keluar'] += (int) $t['jumlah'];
        $rekapTrx['nilai_keluar'] += (float) $t['jumlah'] * (float) $t['harga_satuan'];
    }
}

/* ---------- REKAP PER KATEGORI ---------- */
$dataKategori = q_all($koneksi, 'SELECT k.kode_kategori, k.nama_kategori,
                                       COUNT(b.id) AS jumlah_barang,
                                       COALESCE(SUM(b.stok),0) AS total_stok,
                                       COALESCE(SUM(b.stok * b.harga_beli),0) AS nilai_beli,
                                       COALESCE(SUM(b.stok * b.harga_jual),0) AS nilai_jual,
                                       SUM(CASE WHEN b.stok <= b.stok_minimum THEN 1 ELSE 0 END) AS jumlah_kritis
                                FROM kategori k
                                LEFT JOIN barang b ON b.kategori_id = k.id
                                GROUP BY k.id, k.kode_kategori, k.nama_kategori
                                ORDER BY nilai_beli DESC');

$totalNilaiBeli = 0;
$totalNilaiJual = 0;
foreach ($dataKategori as $dk) {
    $totalNilaiBeli += (float) $dk['nilai_beli'];
    $totalNilaiJual += (float) $dk['nilai_jual'];
}

$tautanExport = url('laporan', ['jenis' => 'x']) . '&x=1'; // placeholder, ditimpa di bawah
$paramExport = 'export.php?jenis=' . urlencode($jenis)
    . '&kategori=' . $fKategori
    . '&status_stok=' . urlencode($fStatus)
    . '&dari=' . urlencode($fDari)
    . '&sampai=' . urlencode($fSampai)
    . '&jenis_trx=' . urlencode($fJenisTrx);
?>

<div class="page-head">
    <div>
        <h2><?= ikon('laporan') ?> Laporan Inventory</h2>
        <p>Cetak atau unduh laporan sesuai kebutuhan, lalu serahkan ke pihak terkait.</p>
    </div>
    <div class="page-head-aksi">
        <a class="btn btn-light" href="<?= e($paramExport) ?>"><?= ikon('unduh', 'ico ico-xs') ?> Unduh CSV</a>
        <button class="btn btn-primary" type="button" onclick="window.print()">
            <?= ikon('laporan', 'ico ico-xs') ?> Cetak Laporan
        </button>
    </div>
</div>

<div class="card">
    <div class="toolbar">
        <form method="get" action="index.php" style="align-items:flex-end;">
            <input type="hidden" name="page" value="laporan">
            <select class="form-select" name="jenis" style="max-width:180px;">
                <option value="stok" <?= $jenis === 'stok' ? 'selected' : '' ?>>Laporan Stok Barang</option>
                <option value="transaksi" <?= $jenis === 'transaksi' ? 'selected' : '' ?>>Laporan Transaksi</option>
                <option value="kategori" <?= $jenis === 'kategori' ? 'selected' : '' ?>>Rekap per Kategori</option>
            </select>
            <?php if ($jenis === 'stok'): ?>
                <select class="form-select" name="kategori" style="max-width:170px;">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($daftarKategori as $kat): ?>
                        <option value="<?= (int) $kat['id'] ?>" <?= $fKategori === (int) $kat['id'] ? 'selected' : '' ?>>
                            <?= e($kat['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select class="form-select" name="status_stok" style="max-width:170px;">
                    <option value="">Semua Kondisi</option>
                    <option value="aman" <?= $fStatus === 'aman' ? 'selected' : '' ?>>Stok Aman</option>
                    <option value="rendah" <?= $fStatus === 'rendah' ? 'selected' : '' ?>>Stok Rendah</option>
                    <option value="habis" <?= $fStatus === 'habis' ? 'selected' : '' ?>>Stok Habis</option>
                </select>
            <?php elseif ($jenis === 'transaksi'): ?>
                <input class="form-control" type="date" name="dari" value="<?= e($fDari) ?>" style="max-width:150px;">
                <input class="form-control" type="date" name="sampai" value="<?= e($fSampai) ?>" style="max-width:150px;">
                <select class="form-select" name="jenis_trx" style="max-width:160px;">
                    <option value="">Semua Jenis</option>
                    <option value="masuk" <?= $fJenisTrx === 'masuk' ? 'selected' : '' ?>>Barang Masuk</option>
                    <option value="keluar" <?= $fJenisTrx === 'keluar' ? 'selected' : '' ?>>Barang Keluar</option>
                </select>
            <?php endif; ?>
            <button class="btn btn-light" type="submit"><?= ikon('cari', 'ico ico-xs') ?> Tampilkan</button>
        </form>
    </div>

    <div class="card-body">
        <div class="laporan-kop mb-4" style="border-bottom:2px solid #e5e7f0; padding-bottom:12px;">
            <h3 style="font-size:16px;"><?= e(APP_LONG_NAME) ?> &mdash; <?= e(APP_INSTANSI) ?></h3>
            <p class="sub-teks">
                <?php if ($jenis === 'stok'): ?>
                    Laporan Stok Barang per <?= e(tanggal_id(date('Y-m-d'), true)) ?>
                <?php elseif ($jenis === 'transaksi'): ?>
                    Laporan Transaksi Stok periode <?= e(tanggal_id($fDari)) ?> s.d. <?= e(tanggal_id($fSampai)) ?>
                <?php else: ?>
                    Rekap Nilai Inventory per Kategori per <?= e(tanggal_id(date('Y-m-d'), true)) ?>
                <?php endif; ?>
                &middot; Dicetak oleh <?= e(user_aktif()['nama']) ?> (<?= e(user_aktif()['role']) ?>)
            </p>
        </div>

        <?php if ($jenis === 'stok'): ?>
            <div class="stat-grid">
                <div class="stat">
                    <div class="stat-ikon"><?= ikon('barang') ?></div>
                    <div class="stat-info"><span>JUMLAH BARANG</span>
                        <strong><?= count($dataStok) ?></strong><small>item pada laporan ini</small></div>
                </div>
                <div class="stat">
                    <div class="stat-ikon biru"><?= ikon('stok') ?></div>
                    <div class="stat-info"><span>TOTAL STOK</span>
                        <strong><?= number_format(array_sum(array_column($dataStok, 'stok')), 0, ',', '.') ?></strong>
                        <small>unit</small></div>
                </div>
                <div class="stat">
                    <div class="stat-ikon hijau"><?= ikon('laporan') ?></div>
                    <div class="stat-info"><span>NILAI INVENTORY (BELI)</span>
                        <strong style="font-size:16px;"><?= rupiah(array_sum(array_map(
                            fn($b) => (float) $b['stok'] * (float) $b['harga_beli'], $dataStok))) ?></strong>
                        <small>harga pokok</small></div>
                </div>
            </div>

            <div class="tabel-wrap">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th class="nomor">No</th>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th class="text-right">Stok</th>
                            <th class="text-right">Min</th>
                            <th class="text-center">Satuan</th>
                            <th class="text-right">Harga Beli</th>
                            <th class="text-right">Harga Jual</th>
                            <th class="text-right">Nilai Stok</th>
                            <th>Kondisi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$dataStok): ?>
                            <tr><td colspan="11" class="text-center text-muted" style="padding:22px;">Tidak ada data sesuai filter.</td></tr>
                        <?php else: ?>
                            <?php foreach ($dataStok as $i => $b): ?>
                                <tr>
                                    <td class="nomor"><?= $i + 1 ?></td>
                                    <td><span class="kode-sel"><?= e($b['kode_barang']) ?></span></td>
                                    <td><?= e($b['nama_barang']) ?></td>
                                    <td class="sub-teks"><?= e($b['nama_kategori']) ?></td>
                                    <td class="text-right"><?= number_format((int) $b['stok'], 0, ',', '.') ?></td>
                                    <td class="text-right sub-teks"><?= (int) $b['stok_minimum'] ?></td>
                                    <td class="text-center sub-teks"><?= e($b['satuan']) ?></td>
                                    <td class="text-right nowrap"><?= rupiah($b['harga_beli']) ?></td>
                                    <td class="text-right nowrap"><?= rupiah($b['harga_jual']) ?></td>
                                    <td class="text-right nowrap"><strong><?= rupiah((float) $b['stok'] * (float) $b['harga_beli']) ?></strong></td>
                                    <td><?= badge_stok((int) $b['stok'], (int) $b['stok_minimum']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($jenis === 'transaksi'): ?>
            <div class="stat-grid">
                <div class="stat">
                    <div class="stat-ikon hijau"><?= ikon('transaksi') ?></div>
                    <div class="stat-info"><span>TOTAL MASUK (DISETUJUI)</span>
                        <strong><?= number_format($rekapTrx['masuk'], 0, ',', '.') ?></strong>
                        <small><?= rupiah($rekapTrx['nilai_masuk']) ?></small></div>
                </div>
                <div class="stat">
                    <div class="stat-ikon merah"><?= ikon('transaksi') ?></div>
                    <div class="stat-info"><span>TOTAL KELUAR (DISETUJUI)</span>
                        <strong><?= number_format($rekapTrx['keluar'], 0, ',', '.') ?></strong>
                        <small><?= rupiah($rekapTrx['nilai_keluar']) ?></small></div>
                </div>
                <div class="stat">
                    <div class="stat-ikon"><?= ikon('log') ?></div>
                    <div class="stat-info"><span>JUMLAH TRANSAKSI</span>
                        <strong><?= count($dataTrx) ?></strong><small>termasuk yang belum disetujui</small></div>
                </div>
            </div>

            <div class="tabel-wrap">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th class="nomor">No</th>
                            <th>Kode Transaksi</th>
                            <th>Tanggal</th>
                            <th>Barang</th>
                            <th>Jenis</th>
                            <th class="text-right">Jumlah</th>
                            <th class="text-right">Harga</th>
                            <th class="text-right">Total</th>
                            <th>Supplier</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$dataTrx): ?>
                            <tr><td colspan="10" class="text-center text-muted" style="padding:22px;">Tidak ada transaksi pada periode ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($dataTrx as $i => $t): ?>
                                <tr>
                                    <td class="nomor"><?= $i + 1 ?></td>
                                    <td><span class="kode-sel"><?= e($t['kode_transaksi']) ?></span></td>
                                    <td class="nowrap"><?= e(date('d/m/Y', strtotime($t['tanggal']))) ?></td>
                                    <td><?= e($t['nama_barang']) ?></td>
                                    <td><?= badge_jenis($t['jenis']) ?></td>
                                    <td class="text-right nowrap"><?= number_format((int) $t['jumlah'], 0, ',', '.') ?> <?= e($t['satuan']) ?></td>
                                    <td class="text-right nowrap"><?= rupiah($t['harga_satuan']) ?></td>
                                    <td class="text-right nowrap"><?= rupiah((float) $t['jumlah'] * (float) $t['harga_satuan']) ?></td>
                                    <td class="sub-teks"><?= e($t['nama_supplier'] ?: '-') ?></td>
                                    <td><?= badge_status_transaksi($t['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>
            <div class="tabel-wrap">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th class="nomor">No</th>
                            <th>Kode</th>
                            <th>Kategori</th>
                            <th class="text-center">Jumlah Barang</th>
                            <th class="text-right">Total Stok</th>
                            <th class="text-right">Nilai Beli</th>
                            <th class="text-right">Nilai Jual</th>
                            <th class="text-center">Item Kritis</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dataKategori as $i => $k): ?>
                            <tr>
                                <td class="nomor"><?= $i + 1 ?></td>
                                <td><span class="kode-sel"><?= e($k['kode_kategori']) ?></span></td>
                                <td class="nama-utama"><?= e($k['nama_kategori']) ?></td>
                                <td class="text-center"><?= (int) $k['jumlah_barang'] ?></td>
                                <td class="text-right"><?= number_format((int) $k['total_stok'], 0, ',', '.') ?></td>
                                <td class="text-right nowrap"><?= rupiah($k['nilai_beli']) ?></td>
                                <td class="text-right nowrap"><?= rupiah($k['nilai_jual']) ?></td>
                                <td class="text-center">
                                    <?= (int) $k['jumlah_kritis'] > 0
                                        ? '<span class="badge badge-warn">' . (int) $k['jumlah_kritis'] . '</span>'
                                        : '<span class="badge badge-ok">0</span>' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background:#f8fafc; font-weight:700;">
                            <td colspan="5" class="text-right">TOTAL</td>
                            <td class="text-right nowrap"><?= rupiah($totalNilaiBeli) ?></td>
                            <td class="text-right nowrap"><?= rupiah($totalNilaiJual) ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>

        <p class="sub-teks mt-4">
            Catatan: laporan ini dihasilkan otomatis oleh <?= e(APP_NAME) ?> v<?= e(APP_VERSION) ?> pada
            <?= e(tanggal_jam_id(date('Y-m-d H:i:s'))) ?>.
        </p>
    </div>
</div>
