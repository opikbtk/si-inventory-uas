<?php
/**
 * Koneksi database menggunakan ekstensi mysqli.
 * Menghasilkan variabel global $koneksi.
 */

if (!defined('APP_NAME')) {
    require_once __DIR__ . '/config.php';
}

global $DB_CONFIG;

if (!function_exists('buat_koneksi')) {
    /**
     * Membuat koneksi mysqli baru.
     * @return mysqli
     */
    function buat_koneksi(): mysqli
    {
        global $DB_CONFIG;

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {
            $koneksi = new mysqli(
                $DB_CONFIG['host'],
                $DB_CONFIG['user'],
                $DB_CONFIG['pass'],
                $DB_CONFIG['name'],
                (int) $DB_CONFIG['port']
            );
            $koneksi->set_charset($DB_CONFIG['charset']);
            return $koneksi;
        } catch (mysqli_sql_exception $e) {
            http_response_code(500);
            $pesan = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            echo '<!doctype html><html lang="id"><head><meta charset="utf-8">';
            echo '<title>Koneksi Database Gagal</title>';
            echo '<style>body{font-family:system-ui,Segoe UI,Arial,sans-serif;background:#f1f5f9;padding:40px;color:#0f172a}';
            echo '.box{max-width:680px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-left:6px solid #dc2626;';
            echo 'border-radius:12px;padding:28px;box-shadow:0 10px 30px rgba(15,23,42,.08)}';
            echo 'code{background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;padding:2px 6px;font-size:13px}';
            echo 'h1{margin-top:0;font-size:20px}h2{font-size:15px;margin-bottom:6px}ul{line-height:1.7;font-size:14px}</style></head><body>';
            echo '<div class="box"><h1>&#9888; Koneksi Database Gagal</h1>';
            echo '<p>Pesan sistem: <code>' . $pesan . '</code></p>';
            echo '<h2>Kemungkinan penyebab</h2><ul>';
            echo '<li>MySQL/MariaDB belum dijalankan (buka XAMPP Control Panel &rarr; Start MySQL).</li>';
            echo '<li>Nama database <code>' . htmlspecialchars($DB_CONFIG['name']) . '</code> belum dibuat (import file <code>database/inventory_db.sql</code>).</li>';
            echo '<li>Username / password / nama database pada <code>config/config.php</code> tidak sesuai.</li>';
            echo '</ul></div></body></html>';
            exit;
        }
    }
}

$koneksi = buat_koneksi();
