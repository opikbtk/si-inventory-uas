<?php
/**
 * MODUL MANAJEMEN USER (CRUD + pengaturan role)
 */

$aksi  = $_GET['aksi'] ?? 'daftar';
$id    = input_int('id', 0, 'GET');
$error = [];
$userLogin = user_aktif();

// ---- penjagaan hak akses per aksi (RBAC) ----
$aksiMinta = ($_SERVER['REQUEST_METHOD'] === 'POST') ? input('aksi') : $aksi;
if ($aksiMinta === 'tambah') {
    wajib_akses('user.create');
}
if ($aksiMinta === 'ubah') {
    wajib_akses('user.update');
}
if ($aksi === 'hapus') {
    wajib_akses('user.delete');
}

$daftarRole = q_all($koneksi, 'SELECT * FROM roles ORDER BY level DESC');

/* ---------- SIMPAN ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(input('aksi'), ['tambah', 'ubah'], true)) {
    wajib_csrf();
    $mode     = input('aksi');
    $idEdit   = input_int('id');
    $nama     = input('nama_lengkap');
    $username = strtolower(input('username'));
    $email    = input('email');
    $telepon  = input('telepon');
    $roleId   = input_int('role_id');
    $status   = input('status', 'aktif');
    $password = (string) ($_POST['password'] ?? '');

    if ($nama === '') {
        $error[] = 'Nama lengkap wajib diisi.';
    }
    if ($username === '') {
        $error[] = 'Username wajib diisi.';
    } elseif (!preg_match('/^[a-z0-9_.]{3,50}$/', $username)) {
        $error[] = 'Username hanya boleh huruf kecil, angka, titik, dan garis bawah (3-50 karakter).';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error[] = 'Email wajib diisi dengan format yang benar.';
    }
    if ($roleId <= 0 || !q_row($koneksi, 'SELECT id FROM roles WHERE id = ?', [$roleId])) {
        $error[] = 'Role wajib dipilih.';
    }
    if (q_row($koneksi, 'SELECT id FROM users WHERE username = ? AND id <> ?', [$username, $idEdit])) {
        $error[] = 'Username "' . $username . '" sudah digunakan.';
    }
    if (q_row($koneksi, 'SELECT id FROM users WHERE email = ? AND id <> ?', [$email, $idEdit])) {
        $error[] = 'Email "' . $email . '" sudah terdaftar.';
    }
    if ($mode === 'tambah' && strlen($password) < 6) {
        $error[] = 'Password minimal 6 karakter.';
    }
    if ($mode === 'ubah' && $password !== '' && strlen($password) < 6) {
        $error[] = 'Password baru minimal 6 karakter.';
    }
    if (!in_array($status, ['aktif', 'nonaktif'], true)) {
        $status = 'aktif';
    }
    // jangan sampai admin menonaktifkan atau mengubah role akunnya sendiri
    if ($mode === 'ubah' && $idEdit === (int) $userLogin['id']) {
        if ($status !== 'aktif') {
            $error[] = 'Anda tidak dapat menonaktifkan akun sendiri.';
        }
        if ($roleId !== (int) $userLogin['role_id']) {
            $error[] = 'Anda tidak dapat mengubah role akun sendiri.';
        }
    }
    // minimal harus ada satu administrator aktif
    if ($mode === 'ubah' && $status === 'nonaktif') {
        $adminAktif = (int) q_val($koneksi, "SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id
                                             WHERE r.nama_role = 'Administrator' AND u.status = 'aktif'");
        $targetAdmin = q_row($koneksi, "SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id
                                        WHERE u.id = ? AND r.nama_role = 'Administrator'", [$idEdit]);
        if ($targetAdmin && $adminAktif <= 1) {
            $error[] = 'Minimal harus ada satu akun Administrator yang aktif.';
        }
    }

    if (!$error) {
        if ($mode === 'tambah') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            q($koneksi, 'INSERT INTO users (nama_lengkap, username, email, password, role_id, telepon, status)
                         VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$nama, $username, $email, $hash, $roleId, $telepon, $status]);
            catat_log($koneksi, 'TAMBAH', 'Pengguna', 'Menambahkan user ' . $username);
            set_flash('success', 'User <strong>' . e($nama) . '</strong> berhasil ditambahkan.');
        } else {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                q($koneksi, 'UPDATE users SET nama_lengkap = ?, username = ?, email = ?, password = ?,
                                role_id = ?, telepon = ?, status = ?, updated_at = NOW() WHERE id = ?',
                    [$nama, $username, $email, $hash, $roleId, $telepon, $status, $idEdit]);
            } else {
                q($koneksi, 'UPDATE users SET nama_lengkap = ?, username = ?, email = ?, role_id = ?,
                                telepon = ?, status = ?, updated_at = NOW() WHERE id = ?',
                    [$nama, $username, $email, $roleId, $telepon, $status, $idEdit]);
            }
            catat_log($koneksi, 'UBAH', 'Pengguna', 'Mengubah user ' . $username);
            set_flash('success', 'Data user <strong>' . e($nama) . '</strong> berhasil diperbarui.');
            // jika mengubah role sendiri, sinkronkan hak akses di session
            if ($idEdit === (int) $userLogin['id']) {
                muat_ulang_akses($koneksi);
            }
        }
        redirect(url('users'));
    }
    $aksi = $mode;
    $id = $idEdit;
}

/* ---------- HAPUS ---------- */
if ($aksi === 'hapus' && $id > 0) {
    wajib_akses('user.delete');
    $target = q_row($koneksi, 'SELECT * FROM users WHERE id = ?', [$id]);
    if (!$target) {
        set_flash('danger', 'User tidak ditemukan.');
        redirect(url('users'));
    }
    if ((int) $target['id'] === (int) $userLogin['id']) {
        set_flash('danger', 'Anda tidak dapat menghapus akun sendiri.');
        redirect(url('users'));
    }
    $punyaTrx = (int) q_val($koneksi, 'SELECT COUNT(*) FROM transaksi WHERE user_id = ?', [$id]);
    if ($punyaTrx > 0) {
        set_flash('danger', 'User tidak dapat dihapus karena memiliki ' . $punyaTrx
            . ' transaksi. Nonaktifkan akun ini sebagai gantinya.');
        redirect(url('users'));
    }
    q($koneksi, 'DELETE FROM users WHERE id = ?', [$id]);
    catat_log($koneksi, 'HAPUS', 'Pengguna', 'Menghapus user ' . $target['username']);
    set_flash('success', 'User <strong>' . e($target['nama_lengkap']) . '</strong> berhasil dihapus.');
    redirect(url('users'));
}

/* ---------- DATA ---------- */
$edit = null;
if ($aksi === 'ubah' && $id > 0) {
    $edit = q_row($koneksi, 'SELECT * FROM users WHERE id = ?', [$id]);
    if (!$edit) {
        set_flash('danger', 'User tidak ditemukan.');
        redirect(url('users'));
    }
}

$cari    = input('cari', '', 'GET');
$fRole   = input_int('role', 0, 'GET');
$where   = ['1 = 1'];
$params  = [];
if ($cari !== '') {
    $where[] = '(u.nama_lengkap LIKE ? OR u.username LIKE ? OR u.email LIKE ?)';
    $kunci = '%' . $cari . '%';
    $params = [$kunci, $kunci, $kunci];
}
if ($fRole > 0) {
    $where[] = 'u.role_id = ?';
    $params[] = $fRole;
}
$whereSql = implode(' AND ', $where);

$daftarUser = q_all($koneksi, "SELECT u.*, r.nama_role, r.level
                               FROM users u JOIN roles r ON r.id = u.role_id
                               WHERE $whereSql
                               ORDER BY r.level DESC, u.nama_lengkap", $params);
?>

<?php if ($aksi === 'tambah' || $aksi === 'ubah'): ?>
    <?php $data = $edit ?: ['id' => 0, 'nama_lengkap' => '', 'username' => '', 'email' => '', 'role_id' => 0,
        'telepon' => '', 'status' => 'aktif']; ?>
    <div class="page-head">
        <div>
            <h2><?= ikon('user') ?> <?= $edit ? 'Ubah' : 'Tambah' ?> User</h2>
            <p>User akan memperoleh hak akses sesuai role yang dipilih.</p>
        </div>
        <div class="page-head-aksi">
            <a class="btn btn-light" href="<?= e(url('users')) ?>"><?= ikon('kembali', 'ico ico-xs') ?> Kembali</a>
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

    <div class="card" style="max-width:820px;">
        <div class="card-head"><h3><?= ikon('user') ?> Formulir User</h3></div>
        <div class="card-body">
            <form method="post" action="index.php?page=users">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="<?= $edit ? 'ubah' : 'tambah' ?>">
                <input type="hidden" name="id" value="<?= (int) $data['id'] ?>">

                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="nama_lengkap">Nama Lengkap <span class="wajib">*</span></label>
                        <input class="form-control" type="text" id="nama_lengkap" name="nama_lengkap"
                            value="<?= e($data['nama_lengkap']) ?>" maxlength="100" required>
                    </div>
                    <div class="form-group">
                        <label for="username">Username <span class="wajib">*</span></label>
                        <input class="form-control" type="text" id="username" name="username"
                            value="<?= e($data['username']) ?>" maxlength="50" required>
                        <p class="form-help">Huruf kecil, angka, titik, garis bawah.</p>
                    </div>
                </div>

                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="email">Email <span class="wajib">*</span></label>
                        <input class="form-control" type="email" id="email" name="email"
                            value="<?= e($data['email']) ?>" maxlength="100" required>
                    </div>
                    <div class="form-group">
                        <label for="telepon">Telepon</label>
                        <input class="form-control" type="text" id="telepon" name="telepon"
                            value="<?= e($data['telepon']) ?>" maxlength="20">
                    </div>
                </div>

                <div class="form-row form-row-3">
                    <div class="form-group">
                        <label for="role_id">Role <span class="wajib">*</span></label>
                        <select class="form-select" id="role_id" name="role_id" required>
                            <option value="">-- Pilih Role --</option>
                            <?php foreach ($daftarRole as $r): ?>
                                <option value="<?= (int) $r['id'] ?>" <?= (int) $data['role_id'] === (int) $r['id'] ? 'selected' : '' ?>>
                                    <?= e($r['nama_role']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="status">Status Akun</label>
                        <select class="form-select" id="status" name="status">
                            <option value="aktif" <?= $data['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="nonaktif" <?= $data['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="password">Password <?= $edit ? '' : '<span class="wajib">*</span>' ?></label>
                        <input class="form-control" type="text" id="password" name="password"
                            placeholder="<?= $edit ? 'Kosongkan jika tidak diubah' : 'Minimal 6 karakter' ?>">
                        <p class="form-help">Password disimpan dalam bentuk hash bcrypt.</p>
                    </div>
                </div>

                <div class="form-aksi">
                    <button class="btn btn-primary" type="submit"><?= ikon('setuju', 'ico ico-xs') ?> Simpan</button>
                    <a class="btn btn-light" href="<?= e(url('users')) ?>">Batal</a>
                </div>
            </form>
        </div>
    </div>

<?php else: ?>
    <div class="page-head">
        <div>
            <h2><?= ikon('user') ?> Manajemen User</h2>
            <p>Total <strong><?= count($daftarUser) ?></strong> akun &middot; masing-masing memiliki satu role dengan
                hak akses berbeda.</p>
        </div>
        <div class="page-head-aksi">
            <?php if (can('user.create')): ?>
                <a class="btn btn-primary" href="<?= e(url('users', ['aksi' => 'tambah'])) ?>">
                    <?= ikon('plus', 'ico ico-xs') ?> Tambah User
                </a>
            <?php endif; ?>
            <?php if (can('role.view')): ?>
                <a class="btn btn-light" href="<?= e(url('roles')) ?>"><?= ikon('role', 'ico ico-xs') ?> Kelola Role</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="toolbar">
            <form method="get" action="index.php">
                <input type="hidden" name="page" value="users">
                <input class="form-control input-cari" type="search" name="cari" value="<?= e($cari) ?>"
                    placeholder="Cari nama / username / email...">
                <select class="form-select" name="role">
                    <option value="">Semua Role</option>
                    <?php foreach ($daftarRole as $r): ?>
                        <option value="<?= (int) $r['id'] ?>" <?= $fRole === (int) $r['id'] ? 'selected' : '' ?>>
                            <?= e($r['nama_role']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-light" type="submit"><?= ikon('cari', 'ico ico-xs') ?> Cari</button>
                <?php if ($cari !== '' || $fRole > 0): ?>
                    <a class="btn btn-ghost" href="<?= e(url('users')) ?>">Reset</a>
                <?php endif; ?>
            </form>
        </div>
        <div class="tabel-wrap">
            <table class="tabel">
                <thead>
                    <tr>
                        <th class="nomor">No</th>
                        <th>Nama / Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Login Terakhir</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$daftarUser): ?>
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <div class="empty-ikon"><?= ikon('user', 'ico ico-xl') ?></div>
                                    <h3>User tidak ditemukan</h3>
                                    <p>Ubah kata kunci pencarian atau tambahkan user baru.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($daftarUser as $i => $u): ?>
                            <tr>
                                <td class="nomor"><?= $i + 1 ?></td>
                                <td>
                                    <div class="nama-utama"><?= e($u['nama_lengkap']) ?>
                                        <?php if ((int) $u['id'] === (int) $userLogin['id']): ?>
                                            <span class="badge badge-info">Anda</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="sub-teks">@<?= e($u['username']) ?></div>
                                </td>
                                <td class="sub-teks"><?= e($u['email']) ?></td>
                                <td><span class="badge badge-role"><?= e($u['nama_role']) ?></span></td>
                                <td><?= badge_status_user($u['status']) ?></td>
                                <td class="sub-teks nowrap"><?= e($u['last_login'] ? tanggal_jam_id($u['last_login']) : 'Belum pernah') ?></td>
                                <td class="aksi">
                                    <div class="aksi-grup">
                                        <?php if (can('user.update')): ?>
                                            <a class="btn btn-light btn-xs"
                                                href="<?= e(url('users', ['aksi' => 'ubah', 'id' => $u['id']])) ?>"
                                                title="Ubah"><?= ikon('edit', 'ico ico-xs') ?></a>
                                        <?php endif; ?>
                                        <?php if (can('user.delete') && (int) $u['id'] !== (int) $userLogin['id']): ?>
                                            <a class="btn btn-danger btn-xs"
                                                href="<?= e(url('users', ['aksi' => 'hapus', 'id' => $u['id']])) ?>"
                                                data-konfirmasi="Hapus user <?= e($u['nama_lengkap']) ?>?"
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
