<?php
/**
 * Logout - mengakhiri session pengguna.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/rbac.php';

if (sudah_login()) {
    logout($koneksi);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
set_flash('success', 'Anda telah keluar dari aplikasi.');
redirect('login.php');
