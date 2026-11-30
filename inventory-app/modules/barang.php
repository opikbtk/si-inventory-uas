<?php
/**
 * MODUL DATA BARANG
 * Fitur: Create, Read, Update, Delete (CRUD) + pencarian, filter, paginasi.
 */

$aksi = $_GET['aksi'] ?? 'daftar';
$id   = input_int('id', 0, 'GET');
$error = [];

// ---- penjagaan hak akses per aksi (RBAC) ----
$aksiMinta = ($_SERVER['REQUEST_METHOD'] === 'POST') ? input('aksi') : $aksi;
if ($aksiMinta === 'tambah') {
    wajib_akses('barang.create');
}
if ($aksiMinta === 'ubah') {
    wajib_akses('barang.update');
}
if ($aksi === 'hapus') {
    wajib_akses('barang.delete');
}

/* =================================================================
 * 1. PROSES SIMPAN (CREATE / UPDATE)
 * ================================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(input('aksi'), ['tambah', 'ubah'], true)) {
    wajib_csrf();

    $mode       = input('aksi');
    $idEdit     = input_int('id');
    $kodeBarang = strtoupper(input('kode_barang'));
    $namaBarang = input('nama_barang');
    $kategoriId = input_int('kategori_id');
    $supplierId = input_int('supplier_id');
    $satuan     = input('satuan', 'Pcs');
    $stok       = input_int('stok');
    $stokMin    = input_int('stok_minimum');
    $hargaBeli  = (float) str_replace(['.', ','], ['', '.'], input('harga_beli', '0'));
    $hargaJual  = (float) str_replace(['.', ','], ['', '.'], input('harga_jual', '0'));
    $lokasiRak  = input('lokasi_rak');
    $keterangan = input('keterangan');
    $status     = input('status', 'aktif');

    if (can('barang.create') === false && $mode === 'tambah') {
        $error[] = 'Anda tidak berhak menambah data barang.';
    }
    if (can('barang.update') === false && $mode === 'ubah') {
        $error[] = 'Anda tidak berhak mengubah data barang.';
    }
    if ($kodeBarang === '') {
        $error[] = 'Kode barang wajib diisi.';
    }
    if ($namaBarang === '') {
        $error[] = 'Nama barang wajib diisi.';
    }
    if ($kategoriId <= 0) {
        $error[] = 'Kategori wajib dipilih.';
    }
    if ($stok < 0 || $stokMin < 0) {
        $error[] = 'Stok dan stok minimum tidak boleh negatif.';
    }
    if ($hargaBeli < 0 || $hargaJual < 0) {
        $error[] = 'Harga tidak boleh negatif.';
    }
    if (!in_array($status, ['aktif', 'nonaktif'], true)) {
        $status = 'aktif';
    }

    // cek keunikan kode barang
    $cek = q_row($koneksi, 'SELECT id FROM barang WHERE kode_barang = ? AND id <> ?', [$kodeBarang, $idEdit]);
    if ($cek) {
        $error[] = 'Kode barang "' . $kodeBarang . '" sudah dipakai barang lain.';
    }

    if (!$error) {
        $supplierParam = $supplierId > 0 ? $supplierId : null;

        if ($mode === 'tambah') {
            q($koneksi, 'INSERT INTO barang (kode_barang, nama_barang, kategori_id, supplier_id, satuan, stok, stok_minimum,
                            harga_beli, harga_jual, lokasi_rak, keterangan, status)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$kodeBarang, $namaBarang, $kategoriId, $supplierParam, $satuan, $stok, $stokMin,
                 $hargaBeli, $hargaJual, $lokasiRak, $keterangan, $status]);
            catat_log($koneksi, 'TAMBAH', 'Barang', 'Menambahkan barang ' . $kodeBarang . ' - ' . $namaBarang);
            set_flash('success', 'Data barang <strong>' . e($namaBarang) . '</strong> berhasil ditambahkan.');
        } else {
            q($koneksi, 'UPDATE barang SET kode_barang = ?, nama_barang = ?, kategori_id = ?, supplier_id = ?,
                            satuan = ?, stok = ?, stok_minimum = ?, harga_beli = ?, harga_jual = ?,
                            lokasi_rak = ?, keterangan = ?, status = ?, updated_at = NOW()
                         WHERE id = ?',
                [$kodeBarang, $namaBarang, $kategoriId, $supplierParam, $satuan, $stok, $stokMin,
                 $hargaBeli, $hargaJual, $lokasiRak, $keterangan, $status, $idEdit]);
            catat_log($koneksi, 'UBAH', 'Barang', 'Mengubah barang ' . $kodeBarang . ' - ' . $namaBarang);
            set_flash('success', 'Data barang <strong>' . e($namaBarang) . '</strong> berhasil diperbarui.');
        }
        redirect(url('barang'));
    }
    $aksi = ($mode === 'tambah') ? 'tambah' : 'ubah';
    $_GET['aksi'] = $aksi;
    $id = $idEdit;
}

/* =================================================================
 * 2. PROSES HAPUS (DELETE)
 * ================================================================= */
if ($aksi === 'hapus' && $id > 0) {
    wajib_akses('barang.delete');
    $barang = q_row($koneksi, 'SELECT * FROM barang WHERE id = ?', [$id]);
    if (!$barang) {
        set_flash('danger', 'Data barang tidak ditemukan.');
        redirect(url('barang'));
    }
    $dipakai = (int) q_val($koneksi, 'SELECT COUNT(*) FROM transaksi WHERE barang_id = ?', [$id]);
    if ($dipakai > 0) {
        set_flash('danger', 'Barang tidak dapat dihapus karena memiliki ' . $dipakai
            . ' transaksi. Nonaktifkan status barang jika sudah tidak digunakan.');
        redirect(url('barang'));
    }
    q($koneksi, 'DELETE FROM barang WHERE id = ?', [$id]);
    catat_log($koneksi, 'HAPUS', 'Barang', 'Menghapus barang ' . $barang['kode_barang']);
    set_flash('success', 'Barang <strong>' . e($barang['nama_barang']) . '</strong> berhasil dihapus.');
    redirect(url('barang'));
}

/* =================================================================
 * 3. AMBIL DATA UNTUK FORM / DAFTAR
 * ================================================================= */
$daftarKategori = q_all($koneksi, 'SELECT id, kode_kategori, nama_kategori FROM kategori ORDER BY nama_kategori');
$daftarSupplier = q_all($koneksi, 'SELECT id, kode_supplier, nama_supplier FROM supplier ORDER BY nama_supplier');

$edit = null;
if ($aksi === 'ubah' && $id > 0) {
    $edit = q_row($koneksi, 'SELECT * FROM barang WHERE id = ?', [$id]);
    if (!$edit) {
        set_flash('danger', 'Data barang tidak ditemukan.');
        redirect(url('barang'));
    }
}

/* ---------- DAFTAR + FILTER + PAGINASI ---------- */
$cari      = input('cari', '', 'GET');
$fKategori = input_int('kategori', 0, 'GET');
$fStatus   = input('status_stok', '', 'GET');
$hal       = max(1, input_int('hal', 1, 'GET'));
$perHal    = APP_ITEM_PER_PAGE;

$where  = ['1 = 1'];
$params = [];
if ($cari !== '') {
    $where[]  = '(b.kode_barang LIKE ? OR b.nama_barang LIKE ? OR b.lokasi_rak LIKE ?)';
    $kunci    = '%' . $cari . '%';
    $params[] = $kunci;
    $params[] = $kunci;
    $params[] = $kunci;
}
if ($fKategori > 0) {
    $where[]  = 'b.kategori_id = ?';
    $params[] = $fKategori;
}
if ($fStatus === 'aman') {
    $where[] = 'b.stok > b.stok_minimum';
} elseif ($fStatus === 'rendah') {
    $where[] = 'b.stok > 0 AND b.stok <= b.stok_minimum';
} elseif ($fStatus === 'habis') {
    $where[] = 'b.stok <= 0';
}

$whereSql = implode(' AND ', $where);
$total    = (int) q_val($koneksi, "SELECT COUNT(*) FROM barang b WHERE $whereSql", $params);
$offset   = ($hal - 1) * $perHal;

$daftarBarang = q_all($koneksi, "SELECT b.*, k.nama_kategori, k.kode_kategori, s.nama_supplier
                                 FROM barang b
                                 JOIN kategori k ON k.id = b.kategori_id
                                 LEFT JOIN supplier s ON s.id = b.supplier_id
                                 WHERE $whereSql
                                 ORDER BY b.kode_barang ASC
                                 LIMIT $perHal OFFSET $offset", $params);

$queryFilter = array_filter([
    'cari'        => $cari,
    'kategori'    => $fKategori ?: null,
    'status_stok' => $fStatus ?: null,
], fn($v) => $v !== null && $v !== '');

$totalSemua = (int) q_val($koneksi, 'SELECT COUNT(*) FROM barang');
$totalRendah = (int) q_val($koneksi, 'SELECT COUNT(*) FROM barang WHERE stok <= stok_minimum');
?>

<?php if ($aksi === 'tambah' || $aksi === 'ubah'): ?>
    <!-- ================= FORM TAMBAH / UBAH ================= -->
    <?php
    $data = $edit ?: [
        'id' => 0, 'kode_barang' => 'BRG-' . str_pad((string) ($totalSemua + 1), 4, '0', STR_PAD_LEFT),
        'nama_barang' => '', 'kategori_id' => 0, 'supplier_id' => 0, 'satuan' => 'Pcs', 'stok' => 0,
        'stok_minimum' => 0, 'harga_beli' => 0, 'harga_jual' => 0, 'lokasi_rak' => '',
        'keterangan' => '', 'status' => 'aktif',
    ];
    $judulForm = $edit ? 'Ubah Data Barang' : 'Tambah Data Barang';
    ?>
    <div class="page-head">
        <div>
            <h2><?= ikon('barang') ?> <?= e($judulForm) ?></h2>
            <p>Lengkapi informasi barang di bawah ini. Kolom bertanda <span class="wajib">*</span> wajib diisi.</p>
        </div>
        <div class="page-head-aksi">
            <a class="btn btn-light" href="<?= e(url('barang')) ?>"><?= ikon('kembali', 'ico ico-xs') ?> Kembali ke Daftar</a>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <div>
                <strong>Data belum dapat disimpan:</strong>
                <ul style="margin:6px 0 0 16px;">
                    <?php foreach ($error as $pesan): ?>
                        <li><?= e($pesan) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <form method="post" action="index.php?page=barang">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="<?= $edit ? 'ubah' : 'tambah' ?>">
        <input type="hidden" name="id" value="<?= (int) $data['id'] ?>">

        <div class="card">
            <div class="card-head">
                <h3><?= ikon('barang') ?> Identitas Barang</h3>
                <?php if ($edit): ?><span class="badge badge-muted">ID #<?= (int) $data['id'] ?></span><?php endif; ?>
            </div>
            <div class="card-body">
                <div class="form-row form-row-3">
                    <div class="form-group">
                        <label for="kode_barang">Kode Barang <span class="wajib">*</span></label>
                        <input class="form-control" type="text" id="kode_barang" name="kode_barang"
                            value="<?= e($data['kode_barang']) ?>" maxlength="20" required>
                        <p class="form-help">Contoh: BRG-0001 (harus unik)</p>
                    </div>
                    <div class="form-group" style="grid-column: span 2;">
                        <label for="nama_barang">Nama Barang <span class="wajib">*</span></label>
                        <input class="form-control" type="text" id="nama_barang" name="nama_barang"
                            value="<?= e($data['nama_barang']) ?>" maxlength="150" required>
                    </div>
                </div>

                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="kategori_id">Kategori <span class="wajib">*</span></label>
                        <select class="form-select" id="kategori_id" name="kategori_id" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($daftarKategori as $kat): ?>
                                <option value="<?= (int) $kat['id'] ?>"
                                    <?= (int) $data['kategori_id'] === (int) $kat['id'] ? 'selected' : '' ?>>
                                    <?= e($kat['kode_kategori'] . ' - ' . $kat['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="supplier_id">Supplier Utama</label>
                        <select class="form-select" id="supplier_id" name="supplier_id">
                            <option value="0">-- Tanpa Supplier --</option>
                            <?php foreach ($daftarSupplier as $sup): ?>
                                <option value="<?= (int) $sup['id'] ?>"
                                    <?= (int) $data['supplier_id'] === (int) $sup['id'] ? 'selected' : '' ?>>
                                    <?= e($sup['kode_supplier'] . ' - ' . $sup['nama_supplier']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row form-row-3">
                    <div class="form-group">
                        <label for="satuan">Satuan <span class="wajib">*</span></label>
                        <input class="form-control" type="text" id="satuan" name="satuan"
                            value="<?= e($data['satuan']) ?>" maxlength="20" required>
                        <p class="form-help">Pcs, Rim, Box, Botol, Unit, dll.</p>
                    </div>
                    <div class="form-group">
                        <label for="lokasi_rak">Lokasi Rak</label>
                        <input class="form-control" type="text" id="lokasi_rak" name="lokasi_rak"
                            value="<?= e($data['lokasi_rak']) ?>" maxlength="30" placeholder="Contoh: A-01">
                    </div>
                    <div class="form-group">
                        <label for="status">Status Barang</label>
                        <select class="form-select" id="status" name="status">
                            <option value="aktif" <?= $data['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="nonaktif" <?= $data['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <h3><?= ikon('stok') ?> Stok &amp; Harga</h3>
            </div>
            <div class="card-body">
                <div class="form-row form-row-3">
                    <div class="form-group">
                        <label for="stok">Stok Saat Ini <span class="wajib">*</span></label>
                        <input class="form-control" type="number" id="stok" name="stok" min="0"
                            value="<?= (int) $data['stok'] ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="stok_minimum">Stok Minimum <span class="wajib">*</span></label>
                        <input class="form-control" type="number" id="stok_minimum" name="stok_minimum" min="0"
                            value="<?= (int) $data['stok_minimum'] ?>" required>
                        <p class="form-help">Batas peringatan stok rendah.</p>
                    </div>
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <div class="alert alert-info" style="margin:0; font-size:12px;">
                            Stok akan berkurang/bertambah otomatis saat transaksi <strong>disetujui</strong>.
                        </div>
                    </div>
                </div>
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="harga_beli">Harga Beli (Rp) <span class="wajib">*</span></label>
                        <input class="form-control" type="number" id="harga_beli" name="harga_beli" min="0" step="100"
                            value="<?= (float) $data['harga_beli'] ?>" required>
                        <p class="form-help">Tampil: <?= rupiah($data['harga_beli']) ?></p>
                    </div>
                    <div class="form-group">
                        <label for="harga_jual">Harga Jual (Rp) <span class="wajib">*</span></label>
                        <input class="form-control" type="number" id="harga_jual" name="harga_jual" min="0" step="100"
                            value="<?= (float) $data['harga_jual'] ?>" required>
                        <p class="form-help">Tampil: <?= rupiah($data['harga_jual']) ?></p>
                    </div>
                </div>
                <div class="form-group">
                    <label for="keterangan">Keterangan</label>
                    <textarea class="form-control" id="keterangan" name="keterangan"
                        maxlength="255" placeholder="Informasi tambahan mengenai barang (opsional)"><?= e($data['keterangan']) ?></textarea>
                </div>
                <div class="form-aksi">
                    <button class="btn btn-primary" type="submit"><?= ikon('setuju', 'ico ico-xs') ?> Simpan Data</button>
                    <a class="btn btn-light" href="<?= e(url('barang')) ?>">Batal</a>
                </div>
            </div>
        </div>
    </form>

<?php else: ?>
    <!-- ================= DAFTAR BARANG ================= -->
    <div class="page-head">
        <div>
            <h2><?= ikon('barang') ?> Data Barang</h2>
            <p>Total <strong><?= number_format($totalSemua, 0, ',', '.') ?></strong> barang terdaftar &middot;
                <span class="badge badge-warn"><?= $totalRendah ?> perlu restock</span></p>
        </div>
        <div class="page-head-aksi">
            <?php if (can('barang.create')): ?>
                <a class="btn btn-primary" href="<?= e(url('barang', ['aksi' => 'tambah'])) ?>">
                    <?= ikon('plus', 'ico ico-xs') ?> Tambah Barang
                </a>
            <?php endif; ?>
            <a class="btn btn-light" href="<?= e(url('laporan', ['jenis' => 'stok'])) ?>">
                <?= ikon('laporan', 'ico ico-xs') ?> Laporan Stok
            </a>
        </div>
    </div>

    <div class="card">
        <div class="toolbar">
            <form method="get" action="index.php">
                <input type="hidden" name="page" value="barang">
                <input class="form-control input-cari" type="search" name="cari"
                    value="<?= e($cari) ?>" placeholder="Cari kode / nama barang / rak...">
                <select class="form-select" name="kategori">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($daftarKategori as $kat): ?>
                        <option value="<?= (int) $kat['id'] ?>" <?= $fKategori === (int) $kat['id'] ? 'selected' : '' ?>>
                            <?= e($kat['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select class="form-select" name="status_stok">
                    <option value="">Semua Status Stok</option>
                    <option value="aman" <?= $fStatus === 'aman' ? 'selected' : '' ?>>Stok Aman</option>
                    <option value="rendah" <?= $fStatus === 'rendah' ? 'selected' : '' ?>>Stok Rendah</option>
                    <option value="habis" <?= $fStatus === 'habis' ? 'selected' : '' ?>>Stok Habis</option>
                </select>
                <button class="btn btn-light" type="submit"><?= ikon('cari', 'ico ico-xs') ?> Cari</button>
                <?php if ($queryFilter): ?>
                    <a class="btn btn-ghost" href="<?= e(url('barang')) ?>">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="tabel-wrap">
            <table class="tabel">
                <thead>
                    <tr>
                        <th class="nomor">No</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Supplier</th>
                        <th>Rak</th>
                        <th class="text-right">Stok</th>
                        <th class="text-right">Harga Jual</th>
                        <th>Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$daftarBarang): ?>
                        <tr>
                            <td colspan="10">
                                <div class="empty-state">
                                    <div class="empty-ikon"><?= ikon('barang', 'ico ico-xl') ?></div>
                                    <h3>Belum ada data barang</h3>
                                    <p>Data barang tidak ditemukan untuk filter yang dipilih.</p>
                                    <?php if (can('barang.create')): ?>
                                        <a class="btn btn-primary" href="<?= e(url('barang', ['aksi' => 'tambah'])) ?>">
                                            Tambah Barang Pertama
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($daftarBarang as $i => $b): ?>
                            <tr>
                                <td class="nomor"><?= $offset + $i + 1 ?></td>
                                <td><span class="kode-sel"><?= e($b['kode_barang']) ?></span></td>
                                <td>
                                    <div class="nama-utama"><?= e($b['nama_barang']) ?></div>
                                    <div class="sub-teks">Min. <?= (int) $b['stok_minimum'] ?> <?= e($b['satuan']) ?></div>
                                </td>
                                <td><?= e($b['nama_kategori']) ?></td>
                                <td><?= e($b['nama_supplier'] ?? '-') ?></td>
                                <td><?= e($b['lokasi_rak'] ?: '-') ?></td>
                                <td class="text-right nowrap">
                                    <strong><?= number_format((int) $b['stok'], 0, ',', '.') ?></strong>
                                    <?= e($b['satuan']) ?>
                                </td>
                                <td class="text-right nowrap"><?= rupiah($b['harga_jual']) ?></td>
                                <td><?= badge_stok((int) $b['stok'], (int) $b['stok_minimum']) ?></td>
                                <td class="aksi">
                                    <div class="aksi-grup">
                                        <?php if (can('barang.update')): ?>
                                            <a class="btn btn-light btn-xs" href="<?= e(url('barang', ['aksi' => 'ubah', 'id' => $b['id']])) ?>"
                                                title="Ubah"><?= ikon('edit', 'ico ico-xs') ?></a>
                                        <?php endif; ?>
                                        <?php if (can('barang.delete')): ?>
                                            <a class="btn btn-danger btn-xs" href="<?= e(url('barang', ['aksi' => 'hapus', 'id' => $b['id']])) ?>"
                                                data-konfirmasi="Hapus barang <?= e($b['nama_barang']) ?>? Data yang dihapus tidak dapat dikembalikan."
                                                title="Hapus"><?= ikon('hapus', 'ico ico-xs') ?></a>
                                        <?php endif; ?>
                                        <?php if (!can('barang.update') && !can('barang.delete')): ?>
                                            <span class="sub-teks">read only</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?= render_paginasi($hal, $total, $perHal, 'barang', $queryFilter) ?>
    </div>
<?php endif; ?>
