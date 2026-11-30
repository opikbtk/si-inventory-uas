<?php
/**
 * MODUL ROLE & PERMISSION (pengelolaan RBAC)
 * Di sinilah hak akses setiap role diatur (Role Based Access Control).
 */

$aksi  = $_GET['aksi'] ?? 'daftar';
$id    = input_int('id', 0, 'GET');
$error = [];

// ---- penjagaan hak akses per aksi (RBAC) ----
$aksiMinta = ($_SERVER['REQUEST_METHOD'] === 'POST') ? input('aksi') : $aksi;
if ($aksiMinta === 'tambah') {
    wajib_akses('role.create');
}
if ($aksiMinta === 'ubah') {
    wajib_akses('role.update');
}
if ($aksi === 'hapus') {
    wajib_akses('role.delete');
}

$semuaPermission = permission_per_modul($koneksi);
$daftarRole      = q_all($koneksi, 'SELECT r.*,
                                  (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) AS jumlah_user,
                                  (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS jumlah_permission
                           FROM roles r ORDER BY r.level DESC, r.id ASC');

/* ---------- SIMPAN ROLE + PERMISSION ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(input('aksi'), ['tambah', 'ubah'], true)) {
    wajib_csrf();
    $mode       = input('aksi');
    $idEdit     = input_int('id');
    $namaRole   = input('nama_role');
    $deskripsi  = input('deskripsi');
    $level      = input_int('level', 1);
    $permission = $_POST['permission'] ?? [];

    if ($namaRole === '') {
        $error[] = 'Nama role wajib diisi.';
    }
    if (!preg_match('/^[A-Za-z0-9 _-]{3,50}$/', $namaRole)) {
        $error[] = 'Nama role hanya boleh huruf, angka, spasi, minus, dan garis bawah (3-50 karakter).';
    }
    if (q_row($koneksi, 'SELECT id FROM roles WHERE nama_role = ? AND id <> ?', [$namaRole, $idEdit])) {
        $error[] = 'Nama role "' . $namaRole . '" sudah ada.';
    }
    if ($level < 1 || $level > 9) {
        $error[] = 'Level role harus antara 1 sampai 9.';
    }
    if (!$permission) {
        $error[] = 'Pilih minimal satu permission untuk role ini.';
    }

    if (!$error) {
        $koneksi->begin_transaction();
        try {
            if ($mode === 'tambah') {
                q($koneksi, 'INSERT INTO roles (nama_role, deskripsi, level, is_sistem) VALUES (?, ?, ?, 0)',
                    [$namaRole, $deskripsi, $level]);
                $idRole = (int) $koneksi->insert_id;
                catat_log($koneksi, 'TAMBAH', 'Role', 'Menambahkan role ' . $namaRole);
            } else {
                q($koneksi, 'UPDATE roles SET nama_role = ?, deskripsi = ?, level = ?, updated_at = NOW() WHERE id = ?',
                    [$namaRole, $deskripsi, $level, $idEdit]);
                $idRole = $idEdit;
                q($koneksi, 'DELETE FROM role_permissions WHERE role_id = ?', [$idRole]);
                catat_log($koneksi, 'UBAH', 'Role', 'Memperbarui role ' . $namaRole);
            }

            foreach ($permission as $permId) {
                $permId = (int) $permId;
                if ($permId > 0) {
                    q($koneksi, 'INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)',
                        [$idRole, $permId]);
                }
            }
            $koneksi->commit();
            muat_ulang_akses($koneksi); // jika role sendiri yang diubah
            set_flash('success', 'Role <strong>' . e($namaRole) . '</strong> berhasil '
                . ($mode === 'tambah' ? 'ditambahkan' : 'diperbarui') . ' beserta hak aksesnya.');
            redirect(url('roles'));
        } catch (Throwable $ex) {
            $koneksi->rollback();
            $error[] = 'Gagal menyimpan role: ' . $ex->getMessage();
        }
    }
    $aksi = $mode;
    $id = $idEdit;
}

/* ---------- HAPUS ROLE ---------- */
if ($aksi === 'hapus' && $id > 0) {
    wajib_akses('role.delete');
    $role = q_row($koneksi, 'SELECT * FROM roles WHERE id = ?', [$id]);
    if (!$role) {
        set_flash('danger', 'Role tidak ditemukan.');
        redirect(url('roles'));
    }
    if ((int) $role['is_sistem'] === 1) {
        set_flash('danger', 'Role bawaan sistem tidak dapat dihapus.');
        redirect(url('roles'));
    }
    $jumlahUser = (int) q_val($koneksi, 'SELECT COUNT(*) FROM users WHERE role_id = ?', [$id]);
    if ($jumlahUser > 0) {
        set_flash('danger', 'Role tidak dapat dihapus karena masih dipakai oleh ' . $jumlahUser . ' user.');
        redirect(url('roles'));
    }
    q($koneksi, 'DELETE FROM roles WHERE id = ?', [$id]);
    catat_log($koneksi, 'HAPUS', 'Role', 'Menghapus role ' . $role['nama_role']);
    set_flash('success', 'Role <strong>' . e($role['nama_role']) . '</strong> berhasil dihapus.');
    redirect(url('roles'));
}

/* ---------- DATA FORM ---------- */
$edit = null;
$permissionTerpilih = [];
if ($aksi === 'ubah' && $id > 0) {
    $edit = q_row($koneksi, 'SELECT * FROM roles WHERE id = ?', [$id]);
    if (!$edit) {
        set_flash('danger', 'Role tidak ditemukan.');
        redirect(url('roles'));
    }
    $hasil = q($koneksi, 'SELECT permission_id FROM role_permissions WHERE role_id = ?', [$id]);
    while ($baris = $hasil->fetch_assoc()) {
        $permissionTerpilih[] = (int) $baris['permission_id'];
    }
    $hasil->free();
}

/* ---------- MATRIKS ROLE x PERMISSION ---------- */
$matriks = [];
$hasil = q($koneksi, 'SELECT rp.role_id, rp.permission_id FROM role_permissions rp');
while ($baris = $hasil->fetch_assoc()) {
    $matriks[(int) $baris['permission_id']][(int) $baris['role_id']] = true;
}
$hasil->free();
?>

<?php if ($aksi === 'tambah' || $aksi === 'ubah'): ?>
    <?php $data = $edit ?: ['id' => 0, 'nama_role' => '', 'deskripsi' => '', 'level' => 1]; ?>
    <div class="page-head">
        <div>
            <h2><?= ikon('role') ?> <?= $edit ? 'Ubah' : 'Tambah' ?> Role &amp; Hak Akses</h2>
            <p>Centang permission yang boleh dilakukan oleh role ini (RBAC).</p>
        </div>
        <div class="page-head-aksi">
            <a class="btn btn-light" href="<?= e(url('roles')) ?>"><?= ikon('kembali', 'ico ico-xs') ?> Kembali</a>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <div>
                <strong>Role belum dapat disimpan:</strong>
                <ul style="margin:6px 0 0 16px;">
                    <?php foreach ($error as $pesan): ?><li><?= e($pesan) ?></li><?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <form method="post" action="index.php?page=roles">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="<?= $edit ? 'ubah' : 'tambah' ?>">
        <input type="hidden" name="id" value="<?= (int) $data['id'] ?>">

        <div class="card">
            <div class="card-head"><h3><?= ikon('role') ?> Identitas Role</h3></div>
            <div class="card-body">
                <div class="form-row form-row-3">
                    <div class="form-group">
                        <label for="nama_role">Nama Role <span class="wajib">*</span></label>
                        <input class="form-control" type="text" id="nama_role" name="nama_role"
                            value="<?= e($data['nama_role']) ?>" maxlength="50" required>
                    </div>
                    <div class="form-group">
                        <label for="level">Level Wewenang <span class="wajib">*</span></label>
                        <input class="form-control" type="number" id="level" name="level" min="1" max="9"
                            value="<?= (int) $data['level'] ?>" required>
                        <p class="form-help">Semakin besar, semakin tinggi (1&ndash;9).</p>
                    </div>
                    <div class="form-group">
                        <label for="deskripsi">Deskripsi</label>
                        <input class="form-control" type="text" id="deskripsi" name="deskripsi"
                            value="<?= e($data['deskripsi']) ?>" maxlength="255">
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <h3><?= ikon('setuju') ?> Permission</h3>
                <button class="btn btn-light btn-sm" type="button" data-pilih-semua="kotakPermission">
                    Pilih / Batal Semua
                </button>
            </div>
            <div class="card-body" id="kotakPermission">
                <?php foreach ($semuaPermission as $modul => $daftar): ?>
                    <div class="permission-blok">
                        <div class="permission-blok-head">
                            <strong><?= e($modul) ?></strong>
                            <span class="badge badge-muted"><?= count($daftar) ?> permission</span>
                        </div>
                        <div class="permission-blok-body">
                            <div class="checkbox-grid">
                                <?php foreach ($daftar as $perm): ?>
                                    <label class="check-item">
                                        <input type="checkbox" name="permission[]" value="<?= (int) $perm['id'] ?>"
                                            <?= in_array((int) $perm['id'], $permissionTerpilih, true) ? 'checked' : '' ?>>
                                        <span>
                                            <?= e($perm['nama']) ?>
                                            <small><code><?= e($perm['kode']) ?></code></small>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="card-body" style="padding-top:0;">
                <div class="form-aksi" style="margin-top:0;">
                    <button class="btn btn-primary" type="submit"><?= ikon('setuju', 'ico ico-xs') ?> Simpan Role</button>
                    <a class="btn btn-light" href="<?= e(url('roles')) ?>">Batal</a>
                </div>
            </div>
        </div>
    </form>

<?php else: ?>
    <div class="page-head">
        <div>
            <h2><?= ikon('role') ?> Role &amp; Permission</h2>
            <p>Total <strong><?= count($daftarRole) ?></strong> role dengan total
                <strong><?= (int) q_val($koneksi, 'SELECT COUNT(*) FROM permissions') ?></strong> permission.</p>
        </div>
        <div class="page-head-aksi">
            <?php if (can('role.create')): ?>
                <a class="btn btn-primary" href="<?= e(url('roles', ['aksi' => 'tambah'])) ?>">
                    <?= ikon('plus', 'ico ico-xs') ?> Tambah Role
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h3><?= ikon('role') ?> Daftar Role</h3>
        </div>
        <div class="tabel-wrap">
            <table class="tabel">
                <thead>
                    <tr>
                        <th class="nomor">No</th>
                        <th>Nama Role</th>
                        <th>Deskripsi</th>
                        <th class="text-center">Level</th>
                        <th class="text-center">Jumlah User</th>
                        <th class="text-center">Permission</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftarRole as $i => $r): ?>
                        <tr>
                            <td class="nomor"><?= $i + 1 ?></td>
                            <td>
                                <div class="nama-utama"><?= e($r['nama_role']) ?></div>
                                <?php if ((int) $r['is_sistem'] === 1): ?>
                                    <span class="badge badge-info">role sistem</span>
                                <?php endif; ?>
                            </td>
                            <td class="sub-teks"><?= e(potong($r['deskripsi'] ?: '-', 62)) ?></td>
                            <td class="text-center"><span class="badge badge-muted"><?= (int) $r['level'] ?></span></td>
                            <td class="text-center"><?= (int) $r['jumlah_user'] ?> user</td>
                            <td class="text-center">
                                <span class="badge badge-ok"><?= (int) $r['jumlah_permission'] ?> izin</span>
                            </td>
                            <td class="aksi">
                                <div class="aksi-grup">
                                    <?php if (can('role.update')): ?>
                                        <a class="btn btn-light btn-xs"
                                            href="<?= e(url('roles', ['aksi' => 'ubah', 'id' => $r['id']])) ?>"
                                            title="Atur hak akses"><?= ikon('edit', 'ico ico-xs') ?> Atur</a>
                                    <?php endif; ?>
                                    <?php if (can('role.delete') && (int) $r['is_sistem'] === 0 && (int) $r['jumlah_user'] === 0): ?>
                                        <a class="btn btn-danger btn-xs"
                                            href="<?= e(url('roles', ['aksi' => 'hapus', 'id' => $r['id']])) ?>"
                                            data-konfirmasi="Hapus role <?= e($r['nama_role']) ?>?">
                                            <?= ikon('hapus', 'ico ico-xs') ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h3><?= ikon('setuju') ?> Matriks Hak Akses (Role Based Access Control)</h3>
            <span class="badge badge-muted">&#10003; = diizinkan</span>
        </div>
        <div class="tabel-wrap">
            <table class="tabel">
                <thead>
                    <tr>
                        <th>Modul</th>
                        <th>Permission</th>
                        <?php foreach ($daftarRole as $r): ?>
                            <th class="text-center"><?= e($r['nama_role']) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($semuaPermission as $modul => $daftar): ?>
                        <?php foreach ($daftar as $idx => $perm): ?>
                            <tr>
                                <td class="sub-teks"><?= $idx === 0 ? e($modul) : '' ?></td>
                                <td>
                                    <div class="nama-utama" style="font-size:12.5px;"><?= e($perm['nama']) ?></div>
                                    <div class="sub-teks"><code><?= e($perm['kode']) ?></code></div>
                                </td>
                                <?php foreach ($daftarRole as $r): ?>
                                    <td class="text-center">
                                        <?php if (!empty($matriks[(int) $perm['id']][(int) $r['id']])): ?>
                                            <span style="color:#16a34a; font-weight:700;">&#10003;</span>
                                        <?php else: ?>
                                            <span style="color:#cbd5e1;">&ndash;</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
