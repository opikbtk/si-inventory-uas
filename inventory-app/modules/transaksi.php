<?php
/**
 * MODUL TRANSAKSI STOK (CRUD + persetujuan)
 * Satu transaksi = satu pergerakan stok barang masuk atau keluar.
 */

require_once __DIR__ . '/../includes/transaksi_proses.php';

$aksi = $_GET['aksi'] ?? 'daftar';
$id   = input_int('id', 0, 'GET');
$error = [];

// ---- penjagaan hak akses per aksi (RBAC) ----
$aksiMinta = ($_SERVER['REQUEST_METHOD'] === 'POST') ? input('aksi') : $aksi;
if ($aksiMinta === 'tambah') {
    wajib_akses('transaksi.create');
}
if ($aksiMinta === 'ubah') {
    wajib_akses('transaksi.update');
}
if ($aksi === 'hapus') {
    wajib_akses('transaksi.delete');
}
if (in_array($aksi, ['setuju', 'tolak'], true)) {
    wajib_akses('transaksi.approve');
}

/* =================================================================
 * 1. SIMPAN TRANSAKSI (CREATE / UPDATE)
 * ================================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(input('aksi'), ['tambah', 'ubah'], true)) {
    wajib_csrf();

    $mode       = input('aksi');
    $idEdit     = input_int('id');
    $jenis      = input('jenis', 'masuk');
    $tanggal    = input('tanggal', date('Y-m-d'));
    $barangId   = input_int('barang_id');
    $jumlah     = input_int('jumlah');
    $supplierId = input_int('supplier_id');
    $harga      = (float) str_replace(['.', ','], ['', '.'], input('harga_satuan', '0'));
    $catatan    = input('catatan');

    if (!in_array($jenis, ['masuk', 'keluar'], true)) {
        $error[] = 'Jenis transaksi tidak valid.';
    }
    if ($barangId <= 0) {
        $error[] = 'Barang wajib dipilih.';
    }
    if ($jumlah <= 0) {
        $error[] = 'Jumlah harus lebih besar dari 0.';
    }
    if ($tanggal === '' || !strtotime($tanggal)) {
        $error[] = 'Tanggal transaksi tidak valid.';
    }
    if ($jenis === 'masuk' && $harga <= 0) {
        $error[] = 'Harga satuan wajib diisi untuk transaksi barang masuk.';
    }

    // validasi edit: hanya transaksi berstatus menunggu
    $lama = null;
    if ($mode === 'ubah') {
        $lama = q_row($koneksi, 'SELECT * FROM transaksi WHERE id = ?', [$idEdit]);
        if (!$lama) {
            $error[] = 'Transaksi yang akan diubah tidak ditemukan.';
        } elseif ($lama['status'] !== 'menunggu') {
            $error[] = 'Hanya transaksi berstatus "menunggu" yang boleh diubah.';
        }
    }

    if (!$error) {
        $supplierParam = ($jenis === 'masuk' && $supplierId > 0) ? $supplierId : null;
        if ($mode === 'tambah') {
            $kode = buat_kode_transaksi($koneksi, $jenis, $tanggal);
            q($koneksi, "INSERT INTO transaksi (kode_transaksi, jenis, tanggal, barang_id, jumlah, harga_satuan,
                            supplier_id, user_id, status, catatan)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'menunggu', ?)",
                [$kode, $jenis, $tanggal, $barangId, $jumlah, $harga, $supplierParam,
                 (int) user_aktif()['id'], $catatan]);
            catat_log($koneksi, 'TAMBAH', 'Transaksi', 'Menambahkan transaksi ' . $kode);
            set_flash('success', 'Transaksi <strong>' . e($kode) . '</strong> berhasil dicatat dan menunggu persetujuan.');
        } else {
            q($koneksi, 'UPDATE transaksi SET jenis = ?, tanggal = ?, barang_id = ?, jumlah = ?, harga_satuan = ?,
                            supplier_id = ?, catatan = ?, updated_at = NOW() WHERE id = ?',
                [$jenis, $tanggal, $barangId, $jumlah, $harga, $supplierParam, $catatan, $idEdit]);
            catat_log($koneksi, 'UBAH', 'Transaksi', 'Mengubah transaksi ' . $lama['kode_transaksi']);
            set_flash('success', 'Transaksi <strong>' . e($lama['kode_transaksi']) . '</strong> berhasil diperbarui.');
        }
        redirect(url('transaksi'));
    }
    $aksi = $mode;
    $id = $idEdit;
}

/* =================================================================
 * 2. HAPUS TRANSAKSI
 * ================================================================= */
if ($aksi === 'hapus' && $id > 0) {
    wajib_akses('transaksi.delete');
    $trx = q_row($koneksi, 'SELECT * FROM transaksi WHERE id = ?', [$id]);
    if (!$trx) {
        set_flash('danger', 'Transaksi tidak ditemukan.');
        redirect(url('transaksi'));
    }
    if ($trx['status'] === 'disetujui') {
        set_flash('danger', 'Transaksi yang sudah disetujui tidak dapat dihapus karena stok sudah diperbarui.');
        redirect(url('transaksi'));
    }
    q($koneksi, 'DELETE FROM transaksi WHERE id = ?', [$id]);
    catat_log($koneksi, 'HAPUS', 'Transaksi', 'Menghapus transaksi ' . $trx['kode_transaksi']);
    set_flash('success', 'Transaksi <strong>' . e($trx['kode_transaksi']) . '</strong> berhasil dihapus.');
    redirect(url('transaksi'));
}

/* =================================================================
 * 3. SETUJUI / TOLAK (dari halaman transaksi)
 * ================================================================= */
if (in_array($aksi, ['setuju', 'tolak'], true) && $id > 0) {
    wajib_akses('transaksi.approve');
    if ($aksi === 'setuju') {
        [$ok, $pesan] = setujui_transaksi($koneksi, $id);
    } else {
        [$ok, $pesan] = tolak_transaksi($koneksi, $id);
    }
    set_flash($ok ? 'success' : 'danger', $pesan);
    redirect(url('transaksi'));
}

/* =================================================================
 * 4. DATA PENDUKUNG
 * ================================================================= */
$daftarBarang   = q_all($koneksi, 'SELECT id, kode_barang, nama_barang, satuan, stok, harga_beli
                                   FROM barang WHERE status = "aktif" ORDER BY nama_barang');
$daftarSupplier = q_all($koneksi, 'SELECT id, kode_supplier, nama_supplier FROM supplier ORDER BY nama_supplier');

/* ---------- DETAIL TRANSAKSI ---------- */
if ($aksi === 'detail' && $id > 0) {
    $detail = q_row($koneksi, 'SELECT t.*, b.nama_barang, b.kode_barang, b.satuan, b.stok AS stok_sekarang,
                                     b.harga_beli, k.nama_kategori, s.nama_supplier,
                                     u.nama_lengkap AS pencatat, a.nama_lengkap AS penyetuju
                              FROM transaksi t
                              JOIN barang b ON b.id = t.barang_id
                              JOIN kategori k ON k.id = b.kategori_id
                              LEFT JOIN supplier s ON s.id = t.supplier_id
                              JOIN users u ON u.id = t.user_id
                              LEFT JOIN users a ON a.id = t.disetujui_oleh
                              WHERE t.id = ?', [$id]);
    if (!$detail) {
        set_flash('danger', 'Transaksi tidak ditemukan.');
        redirect(url('transaksi'));
    }
    ?>
    <div class="page-head">
        <div>
            <h2><?= ikon('transaksi') ?> Detail Transaksi</h2>
            <p><?= e($detail['kode_transaksi']) ?> &middot; <?= e(tanggal_id($detail['tanggal'], true)) ?></p>
        </div>
        <div class="page-head-aksi">
            <a class="btn btn-light" href="<?= e(url('transaksi')) ?>"><?= ikon('kembali', 'ico ico-xs') ?> Kembali</a>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h3><?= badge_jenis($detail['jenis']) ?> <?= e($detail['kode_transaksi']) ?></h3>
            <div><?= badge_status_transaksi($detail['status']) ?></div>
        </div>
        <div class="card-body">
            <div class="detail-list">
                <div class="dl-item"><dt>Kode Transaksi</dt><dd><span class="kode-sel"><?= e($detail['kode_transaksi']) ?></span></dd></div>
                <div class="dl-item"><dt>Tanggal</dt><dd><?= e(tanggal_id($detail['tanggal'], true)) ?></dd></div>
                <div class="dl-item"><dt>Barang</dt><dd><?= e($detail['nama_barang']) ?>
                        <span class="sub-teks">(<?= e($detail['kode_barang']) ?> &middot; <?= e($detail['nama_kategori']) ?>)</span></dd></div>
                <div class="dl-item"><dt>Jumlah</dt><dd>
                        <strong><?= number_format((int) $detail['jumlah'], 0, ',', '.') ?></strong> <?= e($detail['satuan']) ?></dd></div>
                <div class="dl-item"><dt>Harga Satuan</dt><dd><?= rupiah($detail['harga_satuan']) ?></dd></div>
                <div class="dl-item"><dt>Total Nilai</dt><dd><strong><?= rupiah((float) $detail['jumlah'] * (float) $detail['harga_satuan']) ?></strong></dd></div>
                <div class="dl-item"><dt>Supplier</dt><dd><?= e($detail['nama_supplier'] ?: '-') ?></dd></div>
                <div class="dl-item"><dt>Stok Barang Saat Ini</dt><dd><?= number_format((int) $detail['stok_sekarang'], 0, ',', '.') ?> <?= e($detail['satuan']) ?></dd></div>
                <div class="dl-item"><dt>Dicatat Oleh</dt><dd><?= e($detail['pencatat']) ?></dd></div>
                <div class="dl-item"><dt>Catatan</dt><dd><?= e($detail['catatan'] ?: '-') ?></dd></div>
                <div class="dl-item"><dt>Disetujui/Ditolak Oleh</dt><dd><?= e($detail['penyetuju'] ?: '-') ?>
                        <?= $detail['disetujui_at'] ? '<span class="sub-teks">(' . e(tanggal_jam_id($detail['disetujui_at'])) . ')</span>' : '' ?></dd></div>
                <div class="dl-item"><dt>Dibuat</dt><dd><?= e(tanggal_jam_id($detail['created_at'])) ?></dd></div>
            </div>

            <?php if ($detail['status'] === 'menunggu' && can('transaksi.approve')): ?>
                <div class="form-aksi">
                    <a class="btn btn-success" href="<?= e(url('transaksi', ['aksi' => 'setuju', 'id' => $detail['id']])) ?>"
                        data-konfirmasi="Setujui transaksi ini? Stok barang akan diperbarui.">
                        <?= ikon('setuju', 'ico ico-xs') ?> Setujui
                    </a>
                    <a class="btn btn-danger" href="<?= e(url('transaksi', ['aksi' => 'tolak', 'id' => $detail['id']])) ?>"
                        data-konfirmasi="Tolak transaksi ini?">
                        <?= ikon('tolak', 'ico ico-xs') ?> Tolak
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
    return;
}

/* ---------- FORM TAMBAH / UBAH ---------- */
$edit = null;
if ($aksi === 'ubah' && $id > 0) {
    $edit = q_row($koneksi, 'SELECT * FROM transaksi WHERE id = ?', [$id]);
    if (!$edit) {
        set_flash('danger', 'Transaksi tidak ditemukan.');
        redirect(url('transaksi'));
    }
}

$cari       = input('cari', '', 'GET');
$fJenis     = input('jenis', '', 'GET');
$fStatus    = input('status', '', 'GET');
$fDari      = input('dari', '', 'GET');
$fSampai    = input('sampai', '', 'GET');
$hal        = max(1, input_int('hal', 1, 'GET'));
$perHal     = APP_ITEM_PER_PAGE;

$where  = ['1 = 1'];
$params = [];
if ($cari !== '') {
    $where[]  = '(t.kode_transaksi LIKE ? OR b.nama_barang LIKE ? OR b.kode_barang LIKE ?)';
    $kunci    = '%' . $cari . '%';
    $params[] = $kunci;
    $params[] = $kunci;
    $params[] = $kunci;
}
if (in_array($fJenis, ['masuk', 'keluar'], true)) {
    $where[]  = 't.jenis = ?';
    $params[] = $fJenis;
}
if (in_array($fStatus, ['menunggu', 'disetujui', 'ditolak'], true)) {
    $where[]  = 't.status = ?';
    $params[] = $fStatus;
}
if ($fDari !== '' && strtotime($fDari)) {
    $where[]  = 't.tanggal >= ?';
    $params[] = $fDari;
}
if ($fSampai !== '' && strtotime($fSampai)) {
    $where[]  = 't.tanggal <= ?';
    $params[] = $fSampai;
}
$whereSql = implode(' AND ', $where);
$total    = (int) q_val($koneksi, "SELECT COUNT(*) FROM transaksi t JOIN barang b ON b.id = t.barang_id WHERE $whereSql", $params);
$offset   = ($hal - 1) * $perHal;

$daftarTrx = q_all($koneksi, "SELECT t.*, b.nama_barang, b.kode_barang, b.satuan, u.nama_lengkap AS pencatat,
                                     s.nama_supplier
                              FROM transaksi t
                              JOIN barang b ON b.id = t.barang_id
                              JOIN users u ON u.id = t.user_id
                              LEFT JOIN supplier s ON s.id = t.supplier_id
                              WHERE $whereSql
                              ORDER BY t.tanggal DESC, t.id DESC
                              LIMIT $perHal OFFSET $offset", $params);

$queryFilter = array_filter([
    'cari' => $cari, 'jenis' => $fJenis, 'status' => $fStatus, 'dari' => $fDari, 'sampai' => $fSampai,
], fn($v) => $v !== null && $v !== '');

$jumlahMenunggu = (int) q_val($koneksi, "SELECT COUNT(*) FROM transaksi WHERE status = 'menunggu'");
?>

<?php if ($aksi === 'tambah' || $aksi === 'ubah'): ?>
    <?php
    $data = $edit ?: [
        'id' => 0, 'kode_transaksi' => '(otomatis)', 'jenis' => 'masuk', 'tanggal' => date('Y-m-d'),
        'barang_id' => 0, 'jumlah' => 1, 'harga_satuan' => 0, 'supplier_id' => 0, 'catatan' => '',
    ];
    ?>
    <div class="page-head">
        <div>
            <h2><?= ikon('transaksi') ?> <?= $edit ? 'Ubah' : 'Catat' ?> Transaksi Stok</h2>
            <p>Transaksi akan berstatus <strong>menunggu</strong> sampai disetujui oleh Manajer/Administrator.</p>
        </div>
        <div class="page-head-aksi">
            <a class="btn btn-light" href="<?= e(url('transaksi')) ?>"><?= ikon('kembali', 'ico ico-xs') ?> Kembali</a>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <div>
                <strong>Transaksi belum dapat disimpan:</strong>
                <ul style="margin:6px 0 0 16px;">
                    <?php foreach ($error as $pesan): ?><li><?= e($pesan) ?></li><?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <form method="post" action="index.php?page=transaksi">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="<?= $edit ? 'ubah' : 'tambah' ?>">
        <input type="hidden" name="id" value="<?= (int) $data['id'] ?>">

        <div class="card">
            <div class="card-head">
                <h3><?= ikon('transaksi') ?> Informasi Transaksi</h3>
                <span class="badge badge-muted">Kode: <?= e($data['kode_transaksi']) ?></span>
            </div>
            <div class="card-body">
                <div class="form-row form-row-3">
                    <div class="form-group">
                        <label for="jenis">Jenis Transaksi <span class="wajib">*</span></label>
                        <select class="form-select" id="jenis" name="jenis" required>
                            <option value="masuk" <?= $data['jenis'] === 'masuk' ? 'selected' : '' ?>>Barang Masuk</option>
                            <option value="keluar" <?= $data['jenis'] === 'keluar' ? 'selected' : '' ?>>Barang Keluar</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="tanggal">Tanggal <span class="wajib">*</span></label>
                        <input class="form-control" type="date" id="tanggal" name="tanggal"
                            value="<?= e($data['tanggal']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="barang_id">Barang <span class="wajib">*</span></label>
                        <select class="form-select" id="barang_id" name="barang_id" required>
                            <option value="">-- Pilih Barang --</option>
                            <?php foreach ($daftarBarang as $b): ?>
                                <option value="<?= (int) $b['id'] ?>"
                                    <?= (int) $data['barang_id'] === (int) $b['id'] ? 'selected' : '' ?>>
                                    <?= e($b['kode_barang'] . ' - ' . $b['nama_barang'] . ' (stok ' . $b['stok'] . ' ' . $b['satuan'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row form-row-3">
                    <div class="form-group">
                        <label for="jumlah">Jumlah <span class="wajib">*</span></label>
                        <input class="form-control" type="number" id="jumlah" name="jumlah" min="1"
                            value="<?= (int) $data['jumlah'] ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="harga_satuan">Harga Satuan (Rp) <span class="wajib">*</span></label>
                        <input class="form-control" type="number" id="harga_satuan" name="harga_satuan" min="0" step="100"
                            value="<?= (float) $data['harga_satuan'] ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="supplier_id">Supplier (untuk barang masuk)</label>
                        <select class="form-select" id="supplier_id" name="supplier_id">
                            <option value="0">-- Tanpa Supplier --</option>
                            <?php foreach ($daftarSupplier as $s): ?>
                                <option value="<?= (int) $s['id'] ?>"
                                    <?= (int) $data['supplier_id'] === (int) $s['id'] ? 'selected' : '' ?>>
                                    <?= e($s['kode_supplier'] . ' - ' . $s['nama_supplier']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="catatan">Catatan / Keterangan</label>
                    <textarea class="form-control" id="catatan" name="catatan" maxlength="255"
                        placeholder="Contoh: Permintaan Divisi Keuangan"><?= e($data['catatan']) ?></textarea>
                </div>

                <div class="form-aksi">
                    <button class="btn btn-primary" type="submit"><?= ikon('setuju', 'ico ico-xs') ?> Simpan Transaksi</button>
                    <a class="btn btn-light" href="<?= e(url('transaksi')) ?>">Batal</a>
                </div>
            </div>
        </div>
    </form>

<?php else: ?>
    <div class="page-head">
        <div>
            <h2><?= ikon('transaksi') ?> Transaksi Stok</h2>
            <p><?= number_format($total, 0, ',', '.') ?> transaksi ditemukan &middot;
                <?php if ($jumlahMenunggu > 0): ?>
                    <span class="badge badge-warn"><?= $jumlahMenunggu ?> menunggu persetujuan</span>
                <?php else: ?>
                    <span class="badge badge-ok">semua transaksi telah diproses</span>
                <?php endif; ?>
            </p>
        </div>
        <div class="page-head-aksi">
            <?php if (can('transaksi.create')): ?>
                <a class="btn btn-primary" href="<?= e(url('transaksi', ['aksi' => 'tambah'])) ?>">
                    <?= ikon('plus', 'ico ico-xs') ?> Catat Transaksi
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="toolbar">
            <form method="get" action="index.php">
                <input type="hidden" name="page" value="transaksi">
                <input class="form-control input-cari" type="search" name="cari" value="<?= e($cari) ?>"
                    placeholder="Cari kode transaksi / barang...">
                <select class="form-select" name="jenis">
                    <option value="">Semua Jenis</option>
                    <option value="masuk" <?= $fJenis === 'masuk' ? 'selected' : '' ?>>Barang Masuk</option>
                    <option value="keluar" <?= $fJenis === 'keluar' ? 'selected' : '' ?>>Barang Keluar</option>
                </select>
                <select class="form-select" name="status">
                    <option value="">Semua Status</option>
                    <option value="menunggu" <?= $fStatus === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                    <option value="disetujui" <?= $fStatus === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                    <option value="ditolak" <?= $fStatus === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                </select>
                <input class="form-control" type="date" name="dari" value="<?= e($fDari) ?>" style="max-width:150px;" title="Dari tanggal">
                <input class="form-control" type="date" name="sampai" value="<?= e($fSampai) ?>" style="max-width:150px;" title="Sampai tanggal">
                <button class="btn btn-light" type="submit"><?= ikon('cari', 'ico ico-xs') ?> Filter</button>
                <?php if ($queryFilter): ?>
                    <a class="btn btn-ghost" href="<?= e(url('transaksi')) ?>">Reset</a>
                <?php endif; ?>
            </form>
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
                        <th>Supplier</th>
                        <th>Pencatat</th>
                        <th>Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$daftarTrx): ?>
                        <tr>
                            <td colspan="10">
                                <div class="empty-state">
                                    <div class="empty-ikon"><?= ikon('transaksi', 'ico ico-xl') ?></div>
                                    <h3>Belum ada transaksi</h3>
                                    <p>Catat transaksi stok masuk atau keluar untuk memulai pencatatan inventory.</p>
                                    <?php if (can('transaksi.create')): ?>
                                        <a class="btn btn-primary" href="<?= e(url('transaksi', ['aksi' => 'tambah'])) ?>">
                                            Catat Transaksi
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($daftarTrx as $i => $t): ?>
                            <tr>
                                <td class="nomor"><?= $offset + $i + 1 ?></td>
                                <td><span class="kode-sel"><?= e($t['kode_transaksi']) ?></span></td>
                                <td class="nowrap"><?= e(date('d/m/Y', strtotime($t['tanggal']))) ?></td>
                                <td>
                                    <div class="nama-utama"><?= e(potong($t['nama_barang'], 26)) ?></div>
                                    <div class="sub-teks"><?= e($t['kode_barang']) ?></div>
                                </td>
                                <td><?= badge_jenis($t['jenis']) ?></td>
                                <td class="text-right nowrap">
                                    <strong><?= number_format((int) $t['jumlah'], 0, ',', '.') ?></strong>
                                    <span class="sub-teks"><?= e($t['satuan']) ?></span>
                                </td>
                                <td class="sub-teks"><?= e(potong($t['nama_supplier'] ?: '-', 22)) ?></td>
                                <td class="sub-teks"><?= e(potong($t['pencatat'], 18)) ?></td>
                                <td><?= badge_status_transaksi($t['status']) ?></td>
                                <td class="aksi">
                                    <div class="aksi-grup">
                                        <a class="btn btn-light btn-xs"
                                            href="<?= e(url('transaksi', ['aksi' => 'detail', 'id' => $t['id']])) ?>"
                                            title="Detail"><?= ikon('lihat', 'ico ico-xs') ?></a>
                                        <?php if ($t['status'] === 'menunggu' && can('transaksi.update')): ?>
                                            <a class="btn btn-light btn-xs"
                                                href="<?= e(url('transaksi', ['aksi' => 'ubah', 'id' => $t['id']])) ?>"
                                                title="Ubah"><?= ikon('edit', 'ico ico-xs') ?></a>
                                        <?php endif; ?>
                                        <?php if ($t['status'] === 'menunggu' && can('transaksi.approve')): ?>
                                            <a class="btn btn-success btn-xs"
                                                href="<?= e(url('transaksi', ['aksi' => 'setuju', 'id' => $t['id']])) ?>"
                                                data-konfirmasi="Setujui transaksi <?= e($t['kode_transaksi']) ?>?"
                                                title="Setujui"><?= ikon('setuju', 'ico ico-xs') ?></a>
                                        <?php endif; ?>
                                        <?php if ($t['status'] !== 'disetujui' && can('transaksi.delete')): ?>
                                            <a class="btn btn-danger btn-xs"
                                                href="<?= e(url('transaksi', ['aksi' => 'hapus', 'id' => $t['id']])) ?>"
                                                data-konfirmasi="Hapus transaksi <?= e($t['kode_transaksi']) ?>?"
                                                title="Hapus"><?= ikon('hapus', 'ico ico-xs') ?></a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?= render_paginasi($hal, $total, $perHal, 'transaksi', $queryFilter) ?>
    </div>
<?php endif; ?>
