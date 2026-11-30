<?php
/**
 * MODUL SUPPLIER (CRUD)
 */

$aksi = $_GET['aksi'] ?? 'daftar';
$id   = input_int('id', 0, 'GET');
$error = [];

// ---- penjagaan hak akses per aksi (RBAC) ----
$aksiMinta = ($_SERVER['REQUEST_METHOD'] === 'POST') ? input('aksi') : $aksi;
if ($aksiMinta === 'tambah') {
    wajib_akses('supplier.create');
}
if ($aksiMinta === 'ubah') {
    wajib_akses('supplier.update');
}
if ($aksi === 'hapus') {
    wajib_akses('supplier.delete');
}

/* ---------- SIMPAN ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(input('aksi'), ['tambah', 'ubah'], true)) {
    wajib_csrf();
    $mode     = input('aksi');
    $idEdit   = input_int('id');
    $kode     = strtoupper(input('kode_supplier'));
    $nama     = input('nama_supplier');
    $kontak   = input('nama_kontak');
    $telepon  = input('telepon');
    $email    = input('email');
    $alamat   = input('alamat');
    $kota     = input('kota');

    if ($kode === '') {
        $error[] = 'Kode supplier wajib diisi.';
    }
    if ($nama === '') {
        $error[] = 'Nama supplier wajib diisi.';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error[] = 'Format email tidak valid.';
    }
    if (q_row($koneksi, 'SELECT id FROM supplier WHERE kode_supplier = ? AND id <> ?', [$kode, $idEdit])) {
        $error[] = 'Kode supplier "' . $kode . '" sudah digunakan.';
    }

    if (!$error) {
        if ($mode === 'tambah') {
            q($koneksi, 'INSERT INTO supplier (kode_supplier, nama_supplier, nama_kontak, telepon, email, alamat, kota)
                         VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$kode, $nama, $kontak, $telepon, $email, $alamat, $kota]);
            catat_log($koneksi, 'TAMBAH', 'Supplier', 'Menambahkan supplier ' . $kode . ' - ' . $nama);
            set_flash('success', 'Supplier <strong>' . e($nama) . '</strong> berhasil ditambahkan.');
        } else {
            q($koneksi, 'UPDATE supplier SET kode_supplier = ?, nama_supplier = ?, nama_kontak = ?, telepon = ?,
                            email = ?, alamat = ?, kota = ?, updated_at = NOW() WHERE id = ?',
                [$kode, $nama, $kontak, $telepon, $email, $alamat, $kota, $idEdit]);
            catat_log($koneksi, 'UBAH', 'Supplier', 'Mengubah supplier ' . $kode . ' - ' . $nama);
            set_flash('success', 'Supplier <strong>' . e($nama) . '</strong> berhasil diperbarui.');
        }
        redirect(url('supplier'));
    }
    $aksi = $mode;
    $id = $idEdit;
}

/* ---------- HAPUS ---------- */
if ($aksi === 'hapus' && $id > 0) {
    wajib_akses('supplier.delete');
    $data = q_row($koneksi, 'SELECT * FROM supplier WHERE id = ?', [$id]);
    if (!$data) {
        set_flash('danger', 'Supplier tidak ditemukan.');
        redirect(url('supplier'));
    }
    $dipakaiBarang = (int) q_val($koneksi, 'SELECT COUNT(*) FROM barang WHERE supplier_id = ?', [$id]);
    $dipakaiTrx    = (int) q_val($koneksi, 'SELECT COUNT(*) FROM transaksi WHERE supplier_id = ?', [$id]);
    if ($dipakaiBarang > 0 || $dipakaiTrx > 0) {
        set_flash('danger', 'Supplier tidak dapat dihapus karena masih terkait ' . $dipakaiBarang
            . ' barang dan ' . $dipakaiTrx . ' transaksi.');
        redirect(url('supplier'));
    }
    q($koneksi, 'DELETE FROM supplier WHERE id = ?', [$id]);
    catat_log($koneksi, 'HAPUS', 'Supplier', 'Menghapus supplier ' . $data['kode_supplier']);
    set_flash('success', 'Supplier <strong>' . e($data['nama_supplier']) . '</strong> berhasil dihapus.');
    redirect(url('supplier'));
}

/* ---------- DATA ---------- */
$edit = null;
if ($aksi === 'ubah' && $id > 0) {
    $edit = q_row($koneksi, 'SELECT * FROM supplier WHERE id = ?', [$id]);
    if (!$edit) {
        set_flash('danger', 'Supplier tidak ditemukan.');
        redirect(url('supplier'));
    }
}

$cari = input('cari', '', 'GET');
$where = '1=1';
$params = [];
if ($cari !== '') {
    $where = '(s.kode_supplier LIKE ? OR s.nama_supplier LIKE ? OR s.kota LIKE ? OR s.nama_kontak LIKE ?)';
    $kunci = '%' . $cari . '%';
    $params = [$kunci, $kunci, $kunci, $kunci];
}

$daftar = q_all($koneksi, "SELECT s.*,
                                  (SELECT COUNT(*) FROM barang b WHERE b.supplier_id = s.id) AS jumlah_barang,
                                  (SELECT COUNT(*) FROM transaksi t WHERE t.supplier_id = s.id) AS jumlah_transaksi
                           FROM supplier s WHERE $where ORDER BY s.kode_supplier", $params);
?>

<?php if ($aksi === 'tambah' || $aksi === 'ubah'): ?>
    <?php $data = $edit ?: ['id' => 0, 'kode_supplier' => 'SUP-', 'nama_supplier' => '', 'nama_kontak' => '',
        'telepon' => '', 'email' => '', 'alamat' => '', 'kota' => '']; ?>
    <div class="page-head">
        <div>
            <h2><?= ikon('supplier') ?> <?= $edit ? 'Ubah' : 'Tambah' ?> Supplier</h2>
            <p>Data pemasok barang untuk transaksi stok masuk.</p>
        </div>
        <div class="page-head-aksi">
            <a class="btn btn-light" href="<?= e(url('supplier')) ?>"><?= ikon('kembali', 'ico ico-xs') ?> Kembali</a>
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

    <div class="card">
        <div class="card-head"><h3><?= ikon('supplier') ?> Formulir Supplier</h3></div>
        <div class="card-body">
            <form method="post" action="index.php?page=supplier">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="<?= $edit ? 'ubah' : 'tambah' ?>">
                <input type="hidden" name="id" value="<?= (int) $data['id'] ?>">

                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="kode_supplier">Kode Supplier <span class="wajib">*</span></label>
                        <input class="form-control" type="text" id="kode_supplier" name="kode_supplier"
                            value="<?= e($data['kode_supplier']) ?>" maxlength="20" required>
                    </div>
                    <div class="form-group">
                        <label for="nama_supplier">Nama Supplier <span class="wajib">*</span></label>
                        <input class="form-control" type="text" id="nama_supplier" name="nama_supplier"
                            value="<?= e($data['nama_supplier']) ?>" maxlength="120" required>
                    </div>
                </div>

                <div class="form-row form-row-3">
                    <div class="form-group">
                        <label for="nama_kontak">Nama Kontak</label>
                        <input class="form-control" type="text" id="nama_kontak" name="nama_kontak"
                            value="<?= e($data['nama_kontak']) ?>" maxlength="100">
                    </div>
                    <div class="form-group">
                        <label for="telepon">Telepon</label>
                        <input class="form-control" type="text" id="telepon" name="telepon"
                            value="<?= e($data['telepon']) ?>" maxlength="25" placeholder="021-xxxxxxx">
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input class="form-control" type="email" id="email" name="email"
                            value="<?= e($data['email']) ?>" maxlength="100">
                    </div>
                </div>

                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="alamat">Alamat</label>
                        <textarea class="form-control" id="alamat" name="alamat" maxlength="255"><?= e($data['alamat']) ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="kota">Kota</label>
                        <input class="form-control" type="text" id="kota" name="kota"
                            value="<?= e($data['kota']) ?>" maxlength="60">
                    </div>
                </div>

                <div class="form-aksi">
                    <button class="btn btn-primary" type="submit"><?= ikon('setuju', 'ico ico-xs') ?> Simpan</button>
                    <a class="btn btn-light" href="<?= e(url('supplier')) ?>">Batal</a>
                </div>
            </form>
        </div>
    </div>

<?php else: ?>
    <div class="page-head">
        <div>
            <h2><?= ikon('supplier') ?> Data Supplier</h2>
            <p>Total <strong><?= count($daftar) ?></strong> supplier terdaftar.</p>
        </div>
        <div class="page-head-aksi">
            <?php if (can('supplier.create')): ?>
                <a class="btn btn-primary" href="<?= e(url('supplier', ['aksi' => 'tambah'])) ?>">
                    <?= ikon('plus', 'ico ico-xs') ?> Tambah Supplier
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="toolbar">
            <form method="get" action="index.php">
                <input type="hidden" name="page" value="supplier">
                <input class="form-control input-cari" type="search" name="cari" value="<?= e($cari) ?>"
                    placeholder="Cari kode / nama / kota supplier...">
                <button class="btn btn-light" type="submit"><?= ikon('cari', 'ico ico-xs') ?> Cari</button>
                <?php if ($cari !== ''): ?>
                    <a class="btn btn-ghost" href="<?= e(url('supplier')) ?>">Reset</a>
                <?php endif; ?>
            </form>
        </div>
        <div class="tabel-wrap">
            <table class="tabel">
                <thead>
                    <tr>
                        <th class="nomor">No</th>
                        <th>Kode</th>
                        <th>Nama Supplier</th>
                        <th>Kontak</th>
                        <th>Kota</th>
                        <th class="text-center">Barang</th>
                        <th class="text-center">Transaksi</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$daftar): ?>
                        <tr>
                            <td colspan="8">
                                <div class="empty-state">
                                    <div class="empty-ikon"><?= ikon('supplier', 'ico ico-xl') ?></div>
                                    <h3>Belum ada supplier</h3>
                                    <p>Data supplier dipakai saat mencatat transaksi barang masuk.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($daftar as $i => $s): ?>
                            <tr>
                                <td class="nomor"><?= $i + 1 ?></td>
                                <td><span class="kode-sel"><?= e($s['kode_supplier']) ?></span></td>
                                <td>
                                    <div class="nama-utama"><?= e($s['nama_supplier']) ?></div>
                                    <div class="sub-teks"><?= e(potong($s['alamat'] ?: '-', 46)) ?></div>
                                </td>
                                <td>
                                    <div><?= e($s['nama_kontak'] ?: '-') ?></div>
                                    <div class="sub-teks"><?= e($s['telepon'] ?: '-') ?></div>
                                </td>
                                <td><?= e($s['kota'] ?: '-') ?></td>
                                <td class="text-center"><span class="badge badge-info"><?= (int) $s['jumlah_barang'] ?></span></td>
                                <td class="text-center"><span class="badge badge-muted"><?= (int) $s['jumlah_transaksi'] ?></span></td>
                                <td class="aksi">
                                    <div class="aksi-grup">
                                        <?php if (can('supplier.update')): ?>
                                            <a class="btn btn-light btn-xs"
                                                href="<?= e(url('supplier', ['aksi' => 'ubah', 'id' => $s['id']])) ?>"
                                                title="Ubah"><?= ikon('edit', 'ico ico-xs') ?></a>
                                        <?php endif; ?>
                                        <?php if (can('supplier.delete')): ?>
                                            <a class="btn btn-danger btn-xs"
                                                href="<?= e(url('supplier', ['aksi' => 'hapus', 'id' => $s['id']])) ?>"
                                                data-konfirmasi="Hapus supplier <?= e($s['nama_supplier']) ?>?"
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
