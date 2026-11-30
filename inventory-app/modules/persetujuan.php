<?php
/**
 * MODUL PERSETUJUAN TRANSAKSI (khusus pemegang permission transaksi.approve)
 */

require_once __DIR__ . '/../includes/transaksi_proses.php';

$aksi = $_GET['aksi'] ?? 'daftar';
$id   = input_int('id', 0, 'GET');

/* ---------- SETUJUI ---------- */
if ($aksi === 'setuju' && $id > 0) {
    [$ok, $pesan] = setujui_transaksi($koneksi, $id);
    set_flash($ok ? 'success' : 'danger', $pesan);
    redirect(url('persetujuan'));
}

/* ---------- FORM PENOLAKAN ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && input('aksi') === 'tolak') {
    wajib_csrf();
    [$ok, $pesan] = tolak_transaksi($koneksi, input_int('id'), input('alasan'));
    set_flash($ok ? 'success' : 'danger', $pesan);
    redirect(url('persetujuan'));
}

$jumlahMenunggu   = (int) q_val($koneksi, "SELECT COUNT(*) FROM transaksi WHERE status = 'menunggu'");
$jumlahDisetujui  = (int) q_val($koneksi, "SELECT COUNT(*) FROM transaksi WHERE status = 'disetujui' AND DATE(disetujui_at) = CURDATE()");
$jumlahDitolak    = (int) q_val($koneksi, "SELECT COUNT(*) FROM transaksi WHERE status = 'ditolak'");

$menunggu = q_all($koneksi, "SELECT t.*, b.nama_barang, b.kode_barang, b.satuan, b.stok,
                                    k.nama_kategori, s.nama_supplier, u.nama_lengkap AS pencatat
                             FROM transaksi t
                             JOIN barang b ON b.id = t.barang_id
                             JOIN kategori k ON k.id = b.kategori_id
                             LEFT JOIN supplier s ON s.id = t.supplier_id
                             JOIN users u ON u.id = t.user_id
                             WHERE t.status = 'menunggu'
                             ORDER BY t.tanggal ASC, t.id ASC");

$terakhir = q_all($koneksi, "SELECT t.*, b.nama_barang, b.satuan, a.nama_lengkap AS penyetuju
                             FROM transaksi t
                             JOIN barang b ON b.id = t.barang_id
                             LEFT JOIN users a ON a.id = t.disetujui_oleh
                             WHERE t.status IN ('disetujui','ditolak')
                             ORDER BY t.disetujui_at DESC, t.id DESC LIMIT 5");

/* ---------- FORM TOLAK ---------- */
if ($aksi === 'tolak' && $id > 0):
    $trx = q_row($koneksi, 'SELECT t.*, b.nama_barang, b.satuan FROM transaksi t
                            JOIN barang b ON b.id = t.barang_id WHERE t.id = ?', [$id]);
    if (!$trx) {
        set_flash('danger', 'Transaksi tidak ditemukan.');
        redirect(url('persetujuan'));
    }
    ?>
    <div class="page-head">
        <div>
            <h2><?= ikon('tolak') ?> Tolak Transaksi</h2>
            <p><?= e($trx['kode_transaksi']) ?> &middot; <?= e($trx['nama_barang']) ?></p>
        </div>
        <div class="page-head-aksi">
            <a class="btn btn-light" href="<?= e(url('persetujuan')) ?>"><?= ikon('kembali', 'ico ico-xs') ?> Kembali</a>
        </div>
    </div>

    <div class="card" style="max-width:640px;">
        <div class="card-head"><h3><?= badge_jenis($trx['jenis']) ?> <?= e($trx['kode_transaksi']) ?></h3></div>
        <div class="card-body">
            <div class="detail-list mb-4">
                <div class="dl-item"><dt>Barang</dt><dd><?= e($trx['nama_barang']) ?></dd></div>
                <div class="dl-item"><dt>Jumlah</dt><dd><?= number_format((int) $trx['jumlah'], 0, ',', '.') ?> <?= e($trx['satuan']) ?></dd></div>
                <div class="dl-item"><dt>Tanggal</dt><dd><?= e(tanggal_id($trx['tanggal'])) ?></dd></div>
            </div>
            <form method="post" action="index.php?page=persetujuan">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="tolak">
                <input type="hidden" name="id" value="<?= (int) $trx['id'] ?>">
                <div class="form-group">
                    <label for="alasan">Alasan Penolakan <span class="wajib">*</span></label>
                    <textarea class="form-control" id="alasan" name="alasan" maxlength="180" required
                        placeholder="Contoh: Jumlah melebihi kebutuhan divisi"></textarea>
                </div>
                <div class="form-aksi">
                    <button class="btn btn-danger" type="submit"><?= ikon('tolak', 'ico ico-xs') ?> Tolak Transaksi</button>
                    <a class="btn btn-light" href="<?= e(url('persetujuan')) ?>">Batal</a>
                </div>
            </form>
        </div>
    </div>
    <?php
    return;
endif;
?>

<div class="page-head">
    <div>
        <h2><?= ikon('setuju') ?> Persetujuan Transaksi</h2>
        <p>Tinjau transaksi yang dicatat Staff Gudang sebelum stok diperbarui.</p>
    </div>
    <div class="page-head-aksi">
        <a class="btn btn-light" href="<?= e(url('transaksi', ['status' => 'menunggu'])) ?>">
            <?= ikon('transaksi', 'ico ico-xs') ?> Lihat di Daftar Transaksi
        </a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat">
        <div class="stat-ikon kuning"><?= ikon('log') ?></div>
        <div class="stat-info">
            <span>MENUNGGU PERSETUJUAN</span>
            <strong><?= $jumlahMenunggu ?></strong>
            <small>transaksi perlu ditinjau</small>
        </div>
    </div>
    <div class="stat">
        <div class="stat-ikon hijau"><?= ikon('setuju') ?></div>
        <div class="stat-info">
            <span>DISETUJUI HARI INI</span>
            <strong><?= $jumlahDisetujui ?></strong>
            <small>stok telah diperbarui</small>
        </div>
    </div>
    <div class="stat">
        <div class="stat-ikon merah"><?= ikon('tolak') ?></div>
        <div class="stat-info">
            <span>TOTAL DITOLAK</span>
            <strong><?= $jumlahDitolak ?></strong>
            <small>sepanjang periode</small>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <h3><?= ikon('log') ?> Daftar Menunggu Persetujuan</h3>
        <span class="badge badge-warn"><?= $jumlahMenunggu ?> transaksi</span>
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
                    <th class="text-right">Stok Saat Ini</th>
                    <th>Pencatat</th>
                    <th class="text-center">Keputusan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$menunggu): ?>
                    <tr>
                        <td colspan="9">
                            <div class="empty-state">
                                <div class="empty-ikon"><?= ikon('setuju', 'ico ico-xl') ?></div>
                                <h3>Tidak ada transaksi menunggu</h3>
                                <p>Semua transaksi sudah ditinjau. Terima kasih!</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($menunggu as $i => $t): ?>
                        <tr>
                            <td class="nomor"><?= $i + 1 ?></td>
                            <td>
                                <span class="kode-sel"><?= e($t['kode_transaksi']) ?></span>
                                <?php if ($t['catatan']): ?>
                                    <div class="sub-teks"><?= e(potong($t['catatan'], 40)) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="nowrap"><?= e(date('d/m/Y', strtotime($t['tanggal']))) ?></td>
                            <td>
                                <div class="nama-utama"><?= e(potong($t['nama_barang'], 26)) ?></div>
                                <div class="sub-teks"><?= e($t['kode_barang'] . ' · ' . $t['nama_kategori']) ?></div>
                            </td>
                            <td><?= badge_jenis($t['jenis']) ?></td>
                            <td class="text-right nowrap">
                                <strong><?= number_format((int) $t['jumlah'], 0, ',', '.') ?></strong>
                                <span class="sub-teks"><?= e($t['satuan']) ?></span>
                            </td>
                            <td class="text-right nowrap <?= (int) $t['stok'] < (int) $t['jumlah'] && $t['jenis'] === 'keluar' ? 'text-muted' : '' ?>">
                                <?= number_format((int) $t['stok'], 0, ',', '.') ?> <?= e($t['satuan']) ?>
                                <?php if ($t['jenis'] === 'keluar' && (int) $t['stok'] < (int) $t['jumlah']): ?>
                                    <div class="sub-teks">stok tidak cukup</div>
                                <?php endif; ?>
                            </td>
                            <td class="sub-teks"><?= e(potong($t['pencatat'], 18)) ?></td>
                            <td class="aksi">
                                <div class="aksi-grup">
                                    <a class="btn btn-success btn-xs"
                                        href="<?= e(url('persetujuan', ['aksi' => 'setuju', 'id' => $t['id']])) ?>"
                                        data-konfirmasi="Setujui transaksi <?= e($t['kode_transaksi']) ?>? Stok barang akan diperbarui.">
                                        <?= ikon('setuju', 'ico ico-xs') ?> Setujui
                                    </a>
                                    <a class="btn btn-danger btn-xs"
                                        href="<?= e(url('persetujuan', ['aksi' => 'tolak', 'id' => $t['id']])) ?>">
                                        <?= ikon('tolak', 'ico ico-xs') ?> Tolak
                                    </a>
                                    <a class="btn btn-light btn-xs"
                                        href="<?= e(url('transaksi', ['aksi' => 'detail', 'id' => $t['id']])) ?>"
                                        title="Detail"><?= ikon('lihat', 'ico ico-xs') ?></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-head"><h3><?= ikon('log') ?> Riwayat Keputusan Terakhir</h3></div>
    <div class="tabel-wrap">
        <table class="tabel">
            <thead>
                <tr>
                    <th>Kode Transaksi</th>
                    <th>Barang</th>
                    <th class="text-right">Jumlah</th>
                    <th>Status</th>
                    <th>Diputuskan Oleh</th>
                    <th>Waktu</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$terakhir): ?>
                    <tr><td colspan="6" class="text-center text-muted" style="padding:18px;">Belum ada riwayat keputusan.</td></tr>
                <?php else: ?>
                    <?php foreach ($terakhir as $t): ?>
                        <tr>
                            <td><span class="kode-sel"><?= e($t['kode_transaksi']) ?></span></td>
                            <td><?= e(potong($t['nama_barang'], 30)) ?></td>
                            <td class="text-right"><?= number_format((int) $t['jumlah'], 0, ',', '.') ?> <?= e($t['satuan']) ?></td>
                            <td><?= badge_status_transaksi($t['status']) ?></td>
                            <td><?= e($t['penyetuju'] ?: '-') ?></td>
                            <td class="sub-teks nowrap"><?= e(tanggal_jam_id($t['disetujui_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
