<?php
/**
 * Kumpulan fungsi bantu (helper) yang dipakai di seluruh aplikasi.
 */

/* ---------------------------------------------------------------
 * 1. UTILITAS DASAR
 * --------------------------------------------------------------- */

/** Escape output HTML (mencegah XSS). */
function e($nilai): string
{
    return htmlspecialchars((string) ($nilai ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Ambil nilai dari array dengan default. */
function ambil(array $sumber, string $kunci, $default = null)
{
    return array_key_exists($kunci, $sumber) ? $sumber[$kunci] : $default;
}

/** URI halaman berdasarkan parameter page + query tambahan. */
function url(string $page = 'dashboard', array $params = []): string
{
    $params = array_merge(['page' => $page], $params);
    return 'index.php?' . http_build_query($params);
}

/** Redirect lalu hentikan eksekusi. */
function redirect(string $tujuan): void
{
    // buang seluruh output yang belum terkirim agar header Location tetap valid
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        header('Location: ' . $tujuan);
    }
    exit;
}

/** Ambil nilai string dari POST/GET yang sudah di-trim. */
function input(string $kunci, $default = '', string $metode = 'POST'): string
{
    $sumber = ($metode === 'GET') ? $_GET : $_POST;
    return trim((string) (isset($sumber[$kunci]) ? $sumber[$kunci] : $default));
}

/** Ambil nilai integer dari POST/GET. */
function input_int(string $kunci, int $default = 0, string $metode = 'POST'): int
{
    $sumber = ($metode === 'GET') ? $_GET : $_POST;
    return (int) (isset($sumber[$kunci]) ? $sumber[$kunci] : $default);
}

/* ---------------------------------------------------------------
 * 2. FLASH MESSAGE (pesan sekali tampil)
 * --------------------------------------------------------------- */

function set_flash(string $tipe, string $pesan): void
{
    $_SESSION['flash'][] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function ambil_flash(): array
{
    $data = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $data;
}

/* ---------------------------------------------------------------
 * 3. CSRF TOKEN
 * --------------------------------------------------------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $token = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
    return $token !== '' && hash_equals(csrf_token(), $token);
}

/** Hentikan aksi POST jika token CSRF tidak valid. */
function wajib_csrf(): void
{
    if (!csrf_valid()) {
        set_flash('danger', 'Sesi formulir kedaluwarsa. Silakan ulangi proses.');
        redirect(url('dashboard'));
    }
}

/* ---------------------------------------------------------------
 * 4. FORMAT TAMPILAN
 * --------------------------------------------------------------- */

function rupiah($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

function tanggal_id($tanggal, bool $denganHari = false): string
{
    if (!$tanggal) {
        return '-';
    }
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    $ts = strtotime((string) $tanggal);
    if ($ts === false) {
        return '-';
    }
    $teks = date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    if ($denganHari) {
        $teks = $hari[(int) date('w', $ts)] . ', ' . $teks;
    }
    return $teks;
}

function tanggal_jam_id($tanggal): string
{
    if (!$tanggal) {
        return '-';
    }
    $ts = strtotime((string) $tanggal);
    if ($ts === false) {
        return '-';
    }
    return date('d/m/Y H:i', $ts) . ' WIB';
}

function potong($teks, int $panjang = 45): string
{
    $teks = (string) $teks;
    return mb_strlen($teks) > $panjang ? mb_substr($teks, 0, $panjang - 1) . '…' : $teks;
}

/* ---------------------------------------------------------------
 * 5. BADGE / LABEL
 * --------------------------------------------------------------- */

function badge_status_transaksi(string $status): string
{
    $peta = [
        'menunggu'  => ['Menunggu Persetujuan', 'warn'],
        'disetujui' => ['Disetujui', 'ok'],
        'ditolak'   => ['Ditolak', 'danger'],
    ];
    [$label, $kelas] = $peta[$status] ?? [$status, 'muted'];
    return '<span class="badge badge-' . $kelas . '">' . e($label) . '</span>';
}

function badge_jenis(string $jenis): string
{
    if ($jenis === 'masuk') {
        return '<span class="badge badge-in"><span class="dot"></span>Barang Masuk</span>';
    }
    return '<span class="badge badge-out"><span class="dot"></span>Barang Keluar</span>';
}

function badge_stok(int $stok, int $minimum): string
{
    if ($stok <= 0) {
        return '<span class="badge badge-danger">Habis</span>';
    }
    if ($stok <= $minimum) {
        return '<span class="badge badge-warn">Stok Rendah</span>';
    }
    return '<span class="badge badge-ok">Aman</span>';
}

function badge_status_user(string $status): string
{
    return $status === 'aktif'
        ? '<span class="badge badge-ok">Aktif</span>'
        : '<span class="badge badge-muted">Nonaktif</span>';
}

/* ---------------------------------------------------------------
 * 6. IKON SVG (inline, tanpa library eksternal)
 * --------------------------------------------------------------- */

function ikon(string $nama, string $kelas = 'ico'): string
{
    $path = [
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'barang'    => '<path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5v-9z"/><path d="M3 7.5 12 12l9-4.5M12 12v9"/>',
        'kategori'  => '<path d="M4 12V4h8l8 8-8 8-8-8z"/><circle cx="8" cy="8" r="1.4"/>',
        'supplier'  => '<path d="M3 7h11v8H3z"/><path d="M14 10h4l3 3v2h-7z"/><circle cx="7" cy="18" r="2"/><circle cx="17.5" cy="18" r="2"/>',
        'transaksi' => '<path d="M4 8h13l-3.5-3.5M20 16H7l3.5 3.5"/><path d="M17 8l-3.5 3.5M7 16l3.5-3.5" opacity="0"/>',
        'laporan'   => '<path d="M4 20V4"/><path d="M4 20h16"/><rect x="7" y="12" width="3" height="5" rx="1"/><rect x="12" y="8" width="3" height="9" rx="1"/><rect x="17" y="5" width="3" height="12" rx="1"/>',
        'user'      => '<circle cx="12" cy="8" r="3.6"/><path d="M5 20c0-3.6 3-6 7-6s7 2.4 7 6"/>',
        'role'      => '<path d="M12 3 20 6v6c0 4.2-3.3 7.4-8 9-4.7-1.6-8-4.8-8-9V6l8-3z"/><path d="M9 12l2 2 4-4"/>',
        'log'       => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'logout'    => '<path d="M14 4h5v16h-5"/><path d="M10.5 8 7 12l3.5 4"/><path d="M7 12h8"/>',
        'plus'      => '<path d="M12 5v14M5 12h14"/>',
        'edit'      => '<path d="M4 20h4l10-10-4-4L4 16v4z"/><path d="M14.5 5.5 18 9"/>',
        'hapus'     => '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v6M14 11v6"/>',
        'lihat'     => '<path d="M2.5 12S6 6 12 6s9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6z"/><circle cx="12" cy="12" r="2.6"/>',
        'cari'      => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4 4"/>',
        'setuju'    => '<path d="M4 12.5 9 17.5 20 6.5"/>',
        'tolak'     => '<path d="M6 6l12 12M18 6 6 18"/>',
        'kembali'   => '<path d="M11 6 5 12l6 6"/><path d="M5 12h9a5 5 0 0 1 5 5v1"/>',
        'unduh'     => '<path d="M12 4v10"/><path d="M8 11l4 4 4-4"/><path d="M5 19h14"/>',
        'menu'      => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'stok'      => '<path d="M4 8h16v12H4z"/><path d="M4 8l2-4h12l2 4"/><path d="M10 12h4"/>',
    ];
    $isi = $path[$nama] ?? $path['dashboard'];
    return '<svg class="' . e($kelas) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $isi . '</svg>';
}

/* ---------------------------------------------------------------
 * 7. QUERY PENDEKATAN AMAN (prepared statement)
 * --------------------------------------------------------------- */

/**
 * Jalankan query dengan parameter terikat.
 * @return mysqli_result|bool
 */
function q(mysqli $koneksi, string $sql, array $params = [], string $tipe = '')
{
    $stmt = $koneksi->prepare($sql);
    if ($params) {
        if ($tipe === '') {
            $tipe = '';
            foreach ($params as $p) {
                if (is_int($p)) {
                    $tipe .= 'i';
                } elseif (is_float($p)) {
                    $tipe .= 'd';
                } else {
                    $tipe .= 's';
                }
            }
        }
        $stmt->bind_param($tipe, ...$params);
    }
    $stmt->execute();
    $hasil = $stmt->get_result();
    $stmt->close();
    return $hasil;
}

/** Ambil satu baris hasil query (atau null). */
function q_row(mysqli $koneksi, string $sql, array $params = [], string $tipe = '')
{
    $hasil = q($koneksi, $sql, $params, $tipe);
    if ($hasil instanceof mysqli_result) {
        $baris = $hasil->fetch_assoc();
        $hasil->free();
        return $baris ?: null;
    }
    return null;
}

/** Ambil semua baris hasil query. */
function q_all(mysqli $koneksi, string $sql, array $params = [], string $tipe = ''): array
{
    $hasil = q($koneksi, $sql, $params, $tipe);
    if ($hasil instanceof mysqli_result) {
        $data = $hasil->fetch_all(MYSQLI_ASSOC);
        $hasil->free();
        return $data;
    }
    return [];
}

/** Ambil satu nilai skalar (COUNT, SUM, dsb). */
function q_val(mysqli $koneksi, string $sql, array $params = [], string $tipe = '')
{
    $baris = q_row($koneksi, $sql, $params, $tipe);
    return $baris ? array_values($baris)[0] : null;
}

/* ---------------------------------------------------------------
 * 8. AUDIT LOG / LOG AKTIVITAS
 * --------------------------------------------------------------- */

function catat_log(mysqli $koneksi, string $aksi, string $modul, string $deskripsi = ''): void
{
    try {
        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        if ($userId === 0) {
            return;
        }
        $ip = $_SERVER['REMOTE_ADDR'] ?? '-';
        $ua = mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '-', 0, 180);
        q($koneksi, 'INSERT INTO log_aktivitas (user_id, aksi, modul, deskripsi, ip_address, user_agent)
                     VALUES (?, ?, ?, ?, ?, ?)', [$userId, $aksi, $modul, $deskripsi, $ip, $ua]);
    } catch (Throwable $e) {
        // log tidak boleh mengganggu proses utama
    }
}

/* ---------------------------------------------------------------
 * 9. PAGINASI SEDERHANA
 * --------------------------------------------------------------- */

function render_paginasi(int $halaman, int $totalData, int $perHalaman, string $page, array $query = []): string
{
    $totalHalaman = max(1, (int) ceil($totalData / max(1, $perHalaman)));
    if ($totalHalaman < 2) {
        return '';
    }
    $html = '<nav class="paginasi" aria-label="Navigasi halaman"><span class="paginasi-info">';
    $html .= 'Halaman ' . $halaman . ' dari ' . $totalHalaman . ' &middot; ' . number_format($totalData, 0, ',', '.') . ' data';
    $html .= '</span><div class="paginasi-tombol">';

    $buat = function (int $nomor, string $label, bool $aktif = false, bool $disabled = false) use ($page, $query) {
        $kelas = 'btn btn-sm ' . ($aktif ? 'btn-primary' : 'btn-light') . ($disabled ? ' disabled' : '');
        $href = e(url($page, array_merge($query, ['hal' => $nomor])));
        if ($disabled) {
            return '<span class="' . $kelas . '">' . $label . '</span>';
        }
        return '<a class="' . $kelas . '" href="' . $href . '">' . $label . '</a>';
    };

    $html .= $buat(max(1, $halaman - 1), '&larr; Sebelumnya', false, $halaman <= 1);

    $mulai = max(1, $halaman - 2);
    $akhir = min($totalHalaman, $mulai + 4);
    $mulai = max(1, $akhir - 4);
    for ($i = $mulai; $i <= $akhir; $i++) {
        $html .= $buat($i, (string) $i, $i === $halaman);
    }

    $html .= $buat(min($totalHalaman, $halaman + 1), 'Berikutnya &rarr;', false, $halaman >= $totalHalaman);
    $html .= '</div></nav>';
    return $html;
}

/* ---------------------------------------------------------------
 * 10. UTILITAS TRANSAKSI STOK
 * --------------------------------------------------------------- */

/** Buat kode transaksi otomatis: TRX-IN/OUT-YYYYMMDD-0001 */
function buat_kode_transaksi(mysqli $koneksi, string $jenis, string $tanggal): string
{
    $prefix = ($jenis === 'masuk') ? 'TRX-IN' : 'TRX-OUT';
    $tgl = date('Ymd', strtotime($tanggal));
    $awalan = $prefix . '-' . $tgl . '-';
    $nomor = (int) q_val($koneksi, 'SELECT COUNT(*) FROM transaksi WHERE kode_transaksi LIKE ?', [$awalan . '%']);
    do {
        $nomor++;
        $kode = $awalan . str_pad((string) $nomor, 4, '0', STR_PAD_LEFT);
    } while (q_val($koneksi, 'SELECT COUNT(*) FROM transaksi WHERE kode_transaksi = ?', [$kode]) > 0);
    return $kode;
}

/**
 * Terapkan pengaruh transaksi terhadap stok barang.
 * @param int $arah 1 = tambah stok, -1 = kurangi stok
 */
function ubah_stok(mysqli $koneksi, int $barangId, int $jumlah, int $arah): bool
{
    if ($arah > 0) {
        q($koneksi, 'UPDATE barang SET stok = stok + ?, updated_at = NOW() WHERE id = ?', [$jumlah, $barangId]);
        return true;
    }
    $stokSekarang = (int) q_val($koneksi, 'SELECT stok FROM barang WHERE id = ?', [$barangId]);
    if ($stokSekarang < $jumlah) {
        return false;
    }
    q($koneksi, 'UPDATE barang SET stok = stok - ?, updated_at = NOW() WHERE id = ?', [$jumlah, $barangId]);
    return true;
}
