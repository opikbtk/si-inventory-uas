<?php
/**
 * MODUL KATEGORI BARANG (CRUD)
 */

$aksi = $_GET['aksi'] ?? 'daftar';
$id   = input_int('id', 0, 'GET');
$error = [];

// ---- penjagaan hak akses per aksi (RBAC) ----
$aksiMinta = ($_SERVER['REQUEST_METHOD'] === 'POST') ? input('aksi') : $aksi;
if ($aksiMinta === 'tambah') {
    wajib_akses('kategori.create');
}
if ($aksiMinta === 'ubah') {
    wajib_akses('kategori.update');
}
if ($aksi === 'hapus') {
    wajib_akses('kategori.delete');
}

/* ---------- SIMPAN ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(input('aksi'), ['tambah', 'ubah'], true)) {
    wajib_csrf();
    $mode     = input('aksi');
    $idEdit   = input_int('id');
    $kode     = strtoupper(input('kode_kategori'));
    $nama     = input('nama_kategori');
    $deskripsi = input('deskripsi');

    if ($kode === '') {
        $error[] = 'Kode kategori wajib diisi.';
    }
    if ($nama === '') {
        $error[] = 'Nama kategori wajib diisi.';
    }
    if (q_row($koneksi, 'SELECT id FROM kategori WHERE kode_kategori = ? AND id <> ?', [$kode, $idEdit])) {
        $error[] = 'Kode kategori "' . $kode . '" sudah digunakan.';
    }
    if (q_row($koneksi, 'SELECT id FROM kategori WHERE nama_kategori = ? AND id <> ?', [$nama, $idEdit])) {
        $error[] = 'Nama kategori "' . $nama . '" sudah ada.';
    }

    if (!$error) {
        if ($mode === 'tambah') {
            q($koneksi, 'INSERT INTO kategori (kode_kategori, nama_kategori, deskripsi) VALUES (?, ?, ?)',
                [$kode, $nama, $deskripsi]);
            catat_log($koneksi, 'TAMBAH', 'Kategori', 'Menambahkan kategori ' . $kode . ' - ' . $nama);
            set_flash('success', 'Kategori <strong>' . e($nama) . '</strong> berhasil ditambahkan.');
        } else {
            q($koneksi, 'UPDATE kategori SET kode_kategori = ?, nama_kategori = ?, deskripsi = ?, updated_at = NOW() WHERE id = ?',
                [$kode, $nama, $deskripsi, $idEdit]);
            catat_log($koneksi, 'UBAH', 'Kategori', 'Mengubah kategori ' . $kode . ' - ' . $nama);
            set_flash('success', 'Kategori <strong>' . e($nama) . '</strong> berhasil diperbarui.');
        }
        redirect(url('kategori'));
    }
    $aksi = $mode;
    $id = $idEdit;
}

/* ---------- HAPUS ---------- */
if ($aksi === 'hapus' && $id > 0) {
    wajib_akses('kategori.delete');
    $data = q_row($koneksi, 'SELECT * FROM kategori WHERE id = ?', [$id]);
    if (!$data) {
        set_flash('danger', 'Kategori tidak ditemukan.');
        redirect(url('kategori'));
    }
    $dipakai = (int) q_val($koneksi, 'SELECT COUNT(*) FROM barang WHERE kategori_id = ?', [$id]);
    if ($dipakai > 0) {
        set_flash('danger', 'Kategori tidak dapat dihapus karena masih dipakai oleh ' . $dipakai . ' barang.');
        redirect(url('kategori'));
    }
    q($koneksi, 'DELETE FROM kategori WHERE id = ?', [$id]);
    catat_log($koneksi, 'HAPUS', 'Kategori', 'Menghapus kategori ' . $data['kode_kategori']);
    set_flash('success', 'Kategori <strong>' . e($data['nama_kategori']) . '</strong> berhasil dihapus.');
    redirect(url('kategori'));
}

/* ---------- DATA ---------- */
$edit = null;
if ($aksi === 'ubah' && $id > 0) {
    $edit = q_row($koneksi, 'SELECT * FROM kategori WHERE id = ?', [$id]);
    if (!$edit) {
        set_flash('danger', 'Kategori tidak ditemukan.');
        redirect(url('kategori'));
    }
}

$cari = input('cari', '', 'GET');
$where = '1=1';
$params = [];
if ($cari !== '') {
    $where = '(k.kode_kategori LIKE ? OR k.nama_kategori LIKE ?)';
    $params = ['%' . $cari . '%', '%' . $cari . '%'];
}

$daftar = q_all($koneksi, "SELECT k.*, COUNT(b.id) AS jumlah_barang, COALESCE(SUM(b.stok),0) AS total_stok
                           FROM kategori k LEFT JOIN barang b ON b.kategori_id = k.id
                           WHERE $where
                           GROUP BY k.id
                           ORDER BY k.kode_kategori", $params);
?>

<?php if ($aksi === 'tambah' || $aksi === 'ubah'): ?>
    <?php $data = $edit ?: ['id' => 0, 'kode_kategori' => 'KAT-', 'nama_kategori' => '', 'deskripsi' => '']; ?>
    <div class="page-head">
        <div>
            <h2><?= ikon('kategori') ?> <?= $edit ? 'Ubah' : 'Tambah' ?> Kategori</h2>
            <p>Kategori digunakan untuk mengelompokkan barang inventory.</p>
        </div>
        <div class="page-head-aksi">
            <a class="btn btn-light" href="<?= e(url('kategori')) ?>"><?= ikon('kembali', 'ico ico-xs') ?> Kembali</a>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <div>
                <strong>Data belum dapat disimpan:</strong>
                <ul style="margin:6px 0 0 16px;">
                    <?php foreach ($error as $pesan): ?><li><?= e($pesan) ?></li><?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <div class="card" style="max-width: 720px;">
        <div class="card-head"><h3><?= ikon('kategori') ?> Formulir Kategori</h3></div>
        <div class="card-body">
            <form method="post" action="index.php?page=kategori">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="<?= $edit ? 'ubah' : 'tambah' ?>">
                <input type="hidden" name="id" value="<?= (int) $data['id'] ?>">

                <div class="form-group">
                    <label for="kode_kategori">Kode Kategori <span class="wajib">*</span></label>
                    <input class="form-control" type="text" id="kode_kategori" name="kode_kategori"
                        value="<?= e($data['kode_kategori']) ?>" maxlength="20" required>
                    <p class="form-help">Contoh: KAT-001. Harus unik.</p>
                </div>
                <div class="form-group">
                    <label for="nama_kategori">Nama Kategori <span class="wajib">*</span></label>
                    <input class="form-control" type="text" id="nama_kategori" name="nama_kategori"
                        value="<?= e($data['nama_kategori']) ?>" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label for="deskripsi">Deskripsi</label>
                    <textarea class="form-control" id="deskripsi" name="deskripsi" maxlength="255"><?= e($data['deskripsi']) ?></textarea>
                </div>
                <div class="form-aksi">
                    <button class="btn btn-primary" type="submit"><?= ikon('setuju', 'ico ico-xs') ?> Simpan</button>
                    <a class="btn btn-light" href="<?= e(url('kategori')) ?>">Batal</a>
                </div>
            </form>
        </div>
    </div>

<?php else: ?>
    <div class="page-head">
        <div>
            <h2><?= ikon('kategori') ?> Kategori Barang</h2>
            <p>Total <strong><?= count($daftar) ?></strong> kategori terdaftar.</p>
        </div>
        <div class="page-head-aksi">
            <?php if (can('kategori.create')): ?>
                <a class="btn btn-primary" href="<?= e(url('kategori', ['aksi' => 'tambah'])) ?>">
                    <?= ikon('plus', 'ico ico-xs') ?> Tambah Kategori
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="toolbar">
            <form method="get" action="index.php">
                <input type="hidden" name="page" value="kategori">
                <input class="form-control input-cari" type="search" name="cari" value="<?= e($cari) ?>"
                    placeholder="Cari kode / nama kategori...">
                <button class="btn btn-light" type="submit"><?= ikon('cari', 'ico ico-xs') ?> Cari</button>
                <?php if ($cari !== ''): ?>
                    <a class="btn btn-ghost" href="<?= e(url('kategori')) ?>">Reset</a>
                <?php endif; ?>
            </form>
        </div>
        <div class="tabel-wrap">
            <table class="tabel">
                <thead>
                    <tr>
                        <th class="nomor">No</th>
                        <th>Kode</th>
                        <th>Nama Kategori</th>
                        <th>Deskripsi</th>
                        <th class="text-center">Jumlah Barang</th>
                        <th class="text-right">Total Stok</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$daftar): ?>
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <div class="empty-ikon"><?= ikon('kategori', 'ico ico-xl') ?></div>
                                    <h3>Belum ada kategori</h3>
                                    <p>Tambahkan kategori terlebih dahulu sebelum menambah data barang.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($daftar as $i => $k): ?>
                            <tr>
                                <td class="nomor"><?= $i + 1 ?></td>
                                <td><span class="kode-sel"><?= e($k['kode_kategori']) ?></span></td>
                                <td class="nama-utama"><?= e($k['nama_kategori']) ?></td>
                                <td class="sub-teks"><?= e(potong($k['deskripsi'] ?: '-', 60)) ?></td>
                                <td class="text-center">
                                    <span class="badge badge-info"><?= (int) $k['jumlah_barang'] ?> barang</span>
                                </td>
                                <td class="text-right"><?= number_format((int) $k['total_stok'], 0, ',', '.') ?></td>
                                <td class="aksi">
                                    <div class="aksi-grup">
                                        <?php if (can('barang.view')): ?>
                                            <a class="btn btn-light btn-xs"
                                                href="<?= e(url('barang', ['kategori' => $k['id']])) ?>"
                                                title="Lihat barang"><?= ikon('lihat', 'ico ico-xs') ?></a>
                                        <?php endif; ?>
                                        <?php if (can('kategori.update')): ?>
                                            <a class="btn btn-light btn-xs"
                                                href="<?= e(url('kategori', ['aksi' => 'ubah', 'id' => $k['id']])) ?>"
                                                title="Ubah"><?= ikon('edit', 'ico ico-xs') ?></a>
                                        <?php endif; ?>
                                        <?php if (can('kategori.delete')): ?>
                                            <a class="btn btn-danger btn-xs"
                                                href="<?= e(url('kategori', ['aksi' => 'hapus', 'id' => $k['id']])) ?>"
                                                data-konfirmasi="Hapus kategori <?= e($k['nama_kategori']) ?>?"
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
    </div>
<?php endif; ?>
