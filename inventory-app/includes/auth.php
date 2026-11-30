<?php
/**
 * Autentikasi: session, login, logout, dan fungsi user aktif.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('SIINVENTORYSESSID');
    session_start();
}

/**
 * Cek kredensial lalu buat session.
 * @return array [bool sukses, string pesan]
 */
function coba_login(mysqli $koneksi, string $username, string $password): array
{
    $user = q_row($koneksi, 'SELECT u.*, r.nama_role, r.level
                            FROM users u
                            JOIN roles r ON r.id = u.role_id
                            WHERE u.username = ? LIMIT 1', [$username]);

    if (!$user) {
        return [false, 'Username tidak terdaftar.'];
    }
    if ($user['status'] !== 'aktif') {
        return [false, 'Akun Anda sedang dinonaktifkan. Hubungi Administrator.'];
    }
    if (!password_verify($password, $user['password'])) {
        return [false, 'Password yang Anda masukkan salah.'];
    }

    session_regenerate_id(true);

    $permissions = [];
    $hasil = q($koneksi, 'SELECT p.kode FROM role_permissions rp
                          JOIN permissions p ON p.id = rp.permission_id
                          WHERE rp.role_id = ?', [(int) $user['role_id']]);
    while ($baris = $hasil->fetch_assoc()) {
        $permissions[] = $baris['kode'];
    }
    $hasil->free();

    $_SESSION['user'] = [
        'id'          => (int) $user['id'],
        'nama'        => $user['nama_lengkap'],
        'username'    => $user['username'],
        'email'       => $user['email'],
        'telepon'     => $user['telepon'],
        'role_id'     => (int) $user['role_id'],
        'role'        => $user['nama_role'],
        'level'       => (int) $user['level'],
        'permissions' => $permissions,
        'login_at'    => date('Y-m-d H:i:s'),
    ];

    q($koneksi, 'UPDATE users SET last_login = NOW() WHERE id = ?', [(int) $user['id']]);
    catat_log($koneksi, 'LOGIN', 'Autentikasi', 'Login berhasil sebagai ' . $user['nama_role']);

    return [true, 'Selamat datang, <strong>' . e($user['nama_lengkap']) . '</strong>!'];
}

function logout(mysqli $koneksi): void
{
    catat_log($koneksi, 'LOGOUT', 'Autentikasi', 'Keluar dari aplikasi');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function sudah_login(): bool
{
    return !empty($_SESSION['user']['id']);
}

function user_aktif(): array
{
    return $_SESSION['user'] ?? [];
}

/** Paksa login; jika belum login arahkan ke halaman login. */
function wajib_login(): void
{
    if (!sudah_login()) {
        set_flash('warn', 'Silakan login terlebih dahulu untuk mengakses aplikasi.');
        header('Location: login.php');
        exit;
    }
}
