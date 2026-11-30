<?php
/**
 * MODUL PROFIL SAYA
 * Menampilkan data akun, daftar hak akses, dan form ubah password.
 */

$user = user_aktif();
$error = [];
$sukses = '';

/* ---------- UBAH PASSWORD ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && input('aksi') === 'password') {
    wajib_csrf();
    $lama     = (string) ($_POST['password_lama'] ?? '');
    $baru     = (string) ($_POST['password_baru'] ?? '');
    $konfirm  = (string) ($_POST['password_konfirmasi'] ?? '');

    $cek = q_row($koneksi, 'SELECT password FROM users WHERE id = ?', [(int) $user['id']]);
    if (!$cek || !password_verify($lama, $cek['password'])) {
        $error[] = 'Password lama tidak sesuai.';
    }
    if (strlen($baru) < 6) {
        $error[] = 'Password baru minimal 6 karakter.';
    }
    if ($baru !== $konfirm) {
        $error[] = 'Konfirmasi password baru tidak sama.';
    }
    if ($baru !== '' && $baru === $lama) {
        $error[] = 'Password baru tidak boleh sama dengan password lama.';
    }

    if (!$error) {
        q($koneksi, 'UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?',
            [password_hash($baru, PASSWORD_DEFAULT), (int) $user['id']]);
        catat_log($koneksi, 'UBAH', 'Profil', 'Mengubah password akun sendiri');
        set_flash('success', 'Password berhasil diubah. Gunakan password baru pada login berikutnya.');
        redirect(url('profil'));
    }
}

/* ---------- DATA ---------- */
$detailUser = q_row($koneksi, 'SELECT u.*, r.nama_role, r.deskripsi AS deskripsi_role, r.level
                               FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [(int) $user['id']]);
$perModul = [];
$hasil = q($koneksi, 'SELECT p.kode, p.nama, p.modul FROM role_permissions rp
                      JOIN permissions p ON p.id = rp.permission_id
                      WHERE rp.role_id = ? ORDER BY p.modul, p.id', [(int) $user['role_id']]);
while ($baris = $hasil->fetch_assoc()) {
    $perModul[$baris['modul']][] = $baris;
}
$hasil->free();

$totalTrxSaya = (int) q_val($koneksi, 'SELECT COUNT(*) FROM transaksi WHERE user_id = ?', [(int) $user['id']]);
$totalLogSaya = (int) q_val($koneksi, 'SELECT COUNT(*) FROM log_aktivitas WHERE user_id = ?', [(int) $user['id']]);
?>

<div class="page-head">
    <div>
        <h2><?= ikon('user') ?> Profil Saya</h2>
        <p>Informasi akun, hak akses yang melekat pada role Anda, dan pengaturan keamanan.</p>
    </div>
</div>

<div class="grid-2">
    <div>
        <div class="card">
            <div class="card-head"><h3><?= ikon('user') ?> Data Akun</h3></div>
            <div class="card-body">
                <div style="display:flex; align-items:center; gap:14px; margin-bottom:18px;">
                    <div class="avatar" style="width:58px; height:58px; font-size:22px;">
                        <?= e(strtoupper(mb_substr($detailUser['nama_lengkap'], 0, 1))) ?>
                    </div>
                    <div>
                        <h3 style="font-size:16px;"><?= e($detailUser['nama_lengkap']) ?></h3>
                        <p class="sub-teks">@<?= e($detailUser['username']) ?> &middot;
                            <span class="badge badge-role"><?= e($detailUser['nama_role']) ?></span></p>
                    </div>
                </div>
                <div class="detail-list">
                    <div class="dl-item"><dt>Email</dt><dd><?= e($detailUser['email']) ?></dd></div>
                    <div class="dl-item"><dt>Telepon</dt><dd><?= e($detailUser['telepon'] ?: '-') ?></dd></div>
                    <div class="dl-item"><dt>Status Akun</dt><dd><?= badge_status_user($detailUser['status']) ?></dd></div>
                    <div class="dl-item"><dt>Level Wewenang</dt><dd><?= (int) $detailUser['level'] ?></dd></div>
                    <div class="dl-item"><dt>Login Terakhir</dt><dd><?= e(tanggal_jam_id($detailUser['last_login'])) ?></dd></div>
                    <div class="dl-item"><dt>Transaksi Dicatat</dt><dd><?= $totalTrxSaya ?> transaksi</dd></div>
                    <div class="dl-item"><dt>Aktivitas Tercatat</dt><dd><?= $totalLogSaya ?> log</dd></div>
                    <div class="dl-item"><dt>Deskripsi Role</dt><dd><?= e($detailUser['deskripsi_role'] ?: '-') ?></dd></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h3><?= ikon('role') ?> Hak Akses Saya (<?= count(daftar_akses()) ?> permission)</h3></div>
            <div class="card-body">
                <?php foreach ($perModul as $modul => $daftar): ?>
                    <div class="permission-blok">
                        <div class="permission-blok-head">
                            <strong><?= e($modul) ?></strong>
                            <span class="badge badge-muted"><?= count($daftar) ?></span>
                        </div>
                        <div class="permission-blok-body" style="padding:10px 14px;">
                            <?php foreach ($daftar as $p): ?>
                                <div style="display:flex; align-items:center; gap:8px; padding:4px 0; font-size:12.6px;">
                                    <span style="color:#16a34a; font-weight:700;">&#10003;</span>
                                    <span><?= e($p['nama']) ?></span>
                                    <code style="margin-left:auto;"><?= e($p['kode']) ?></code>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (!$perModul): ?>
                    <p class="text-muted">Role Anda belum memiliki permission.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div>
        <div class="card">
            <div class="card-head"><h3><?= ikon('role') ?> Ubah Password</h3></div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <div>
                            <ul style="margin:0 0 0 16px;">
                                <?php foreach ($error as $pesan): ?><li><?= e($pesan) ?></li><?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="post" action="index.php?page=profil" autocomplete="off">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="password">
                    <div class="form-group">
                        <label for="password_lama">Password Lama <span class="wajib">*</span></label>
                        <input class="form-control" type="password" id="password_lama" name="password_lama" required>
                    </div>
                    <div class="form-group">
                        <label for="password_baru">Password Baru <span class="wajib">*</span></label>
                        <input class="form-control" type="password" id="password_baru" name="password_baru"
                            minlength="6" required>
                        <p class="form-help">Minimal 6 karakter.</p>
                    </div>
                    <div class="form-group">
                        <label for="password_konfirmasi">Konfirmasi Password Baru <span class="wajib">*</span></label>
                        <input class="form-control" type="password" id="password_konfirmasi"
                            name="password_konfirmasi" minlength="6" required>
                    </div>
                    <div class="form-aksi">
                        <button class="btn btn-primary" type="submit"><?= ikon('setuju', 'ico ico-xs') ?> Simpan Password</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h3><?= ikon('log') ?> Informasi Aplikasi</h3></div>
            <div class="card-body">
                <div class="detail-list">
                    <div class="dl-item"><dt>Aplikasi</dt><dd><?= e(APP_LONG_NAME) ?></dd></div>
                    <div class="dl-item"><dt>Versi</dt><dd><?= e(APP_VERSION) ?></dd></div>
                    <div class="dl-item"><dt>Instansi</dt><dd><?= e(APP_INSTANSI) ?></dd></div>
                    <div class="dl-item"><dt>Pengembang</dt><dd><?= e(APP_PEMILIK) ?></dd></div>
                    <div class="dl-item"><dt>NIM / Kelas</dt><dd><?= e(APP_NIM) ?> / <?= e(APP_KELAS) ?></dd></div>
                    <div class="dl-item"><dt>Mata Kuliah</dt><dd><?= e(APP_MATAKULIAH) ?></dd></div>
                </div>
            </div>
        </div>
    </div>
</div>
