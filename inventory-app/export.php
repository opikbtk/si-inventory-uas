<?php
/**
 * Export laporan ke file CSV (dapat dibuka di Excel).
 * Diakses melalui export.php?jenis=...&...
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/rbac.php';

wajib_login();
wajib_akses('laporan.view');

$jenis     = input('jenis', 'stok', 'GET');
$fKategori = input_int('kategori', 0, 'GET');
$fStatus   = input('status_stok', '', 'GET');
$fDari     = input('dari', '2020-01-01', 'GET');
$fSampai   = input('sampai', date('Y-m-d'), 'GET');
$fJenisTrx = input('jenis_trx', '', 'GET');

$namaFile = 'laporan-' . $jenis . '-' . date('Ymd-His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $namaFile . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8

fputcsv($out, [APP_LONG_NAME . ' - ' . APP_INSTANSI]);
fputcsv($out, ['Jenis Laporan', strtoupper($jenis)]);
fputcsv($out, ['Dicetak Oleh', user_aktif()['nama'] . ' (' . user_aktif()['role'] . ')']);
fputcsv($out, ['Waktu Cetak', date('d/m/Y H:i')]);
fputcsv($out, []);

if ($jenis === 'transaksi') {
    $where  = ['t.tanggal BETWEEN ? AND ?'];
    $params = [$fDari, $fSampai];
    if (in_array($fJenisTrx, ['masuk', 'keluar'], true)) {
        $where[]  = 't.jenis = ?';
        $params[] = $fJenisTrx;
    }
    $sql = 'SELECT t.kode_transaksi, t.tanggal, t.jenis, b.kode_barang, b.nama_barang, b.satuan,
                   t.jumlah, t.harga_satuan, (t.jumlah * t.harga_satuan) AS total, k.nama_kategori,
                   s.nama_supplier, u.nama_lengkap, t.status, t.catatan
            FROM transaksi t
            JOIN barang b ON b.id = t.barang_id
            JOIN kategori k ON k.id = b.kategori_id
            LEFT JOIN supplier s ON s.id = t.supplier_id
            JOIN users u ON u.id = t.user_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY t.tanggal, t.id';
    $data = q_all($koneksi, $sql, $params);

    fputcsv($out, ['Kode Transaksi', 'Tanggal', 'Jenis', 'Kode Barang', 'Nama Barang', 'Satuan',
        'Jumlah', 'Harga Satuan', 'Total', 'Kategori', 'Supplier', 'Pencatat', 'Status', 'Catatan']);
    foreach ($data as $d) {
        fputcsv($out, [
            $d['kode_transaksi'], date('d/m/Y', strtotime($d['tanggal'])), $d['jenis'], $d['kode_barang'],
            $d['nama_barang'], $d['satuan'], $d['jumlah'], $d['harga_satuan'], $d['total'],
            $d['nama_kategori'], $d['nama_supplier'] ?: '-', $d['nama_lengkap'], $d['status'], $d['catatan'],
        ]);
    }
} elseif ($jenis === 'kategori') {
    $data = q_all($koneksi, 'SELECT k.kode_kategori, k.nama_kategori, COUNT(b.id) AS jumlah_barang,
                                   COALESCE(SUM(b.stok),0) AS total_stok,
                                   COALESCE(SUM(b.stok * b.harga_beli),0) AS nilai_beli,
                                   COALESCE(SUM(b.stok * b.harga_jual),0) AS nilai_jual
                            FROM kategori k LEFT JOIN barang b ON b.kategori_id = k.id
                            GROUP BY k.id, k.kode_kategori, k.nama_kategori ORDER BY nilai_beli DESC');
    fputcsv($out, ['Kode Kategori', 'Nama Kategori', 'Jumlah Barang', 'Total Stok', 'Nilai Beli', 'Nilai Jual']);
    foreach ($data as $d) {
        fputcsv($out, [$d['kode_kategori'], $d['nama_kategori'], $d['jumlah_barang'],
            $d['total_stok'], $d['nilai_beli'], $d['nilai_jual']]);
    }
} else {
    $where  = ['1 = 1'];
    $params = [];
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
    $data = q_all($koneksi, 'SELECT b.kode_barang, b.nama_barang, k.nama_kategori, s.nama_supplier,
                                    b.satuan, b.stok, b.stok_minimum, b.harga_beli, b.harga_jual,
                                    (b.stok * b.harga_beli) AS nilai_stok, b.lokasi_rak, b.status
                             FROM barang b
                             JOIN kategori k ON k.id = b.kategori_id
                             LEFT JOIN supplier s ON s.id = b.supplier_id
                             WHERE ' . implode(' AND ', $where) . '
                             ORDER BY k.nama_kategori, b.nama_barang', $params);
    fputcsv($out, ['Kode Barang', 'Nama Barang', 'Kategori', 'Supplier', 'Satuan', 'Stok',
        'Stok Minimum', 'Harga Beli', 'Harga Jual', 'Nilai Stok', 'Lokasi Rak', 'Status']);
    foreach ($data as $d) {
        fputcsv($out, [$d['kode_barang'], $d['nama_barang'], $d['nama_kategori'], $d['nama_supplier'] ?: '-',
            $d['satuan'], $d['stok'], $d['stok_minimum'], $d['harga_beli'], $d['harga_jual'],
            $d['nilai_stok'], $d['lokasi_rak'], $d['status']]);
    }
}

catat_log($koneksi, 'UNDUH', 'Laporan', 'Mengunduh laporan ' . $jenis . ' (CSV)');
fclose($out);
exit;
