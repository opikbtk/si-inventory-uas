<?php
/**
 * Proses persetujuan transaksi stok.
 * Dipakai oleh modul transaksi.php dan persetujuan.php.
 */

/**
 * Setujui transaksi: stok barang ikut diperbarui.
 * @return array [bool berhasil, string pesan]
 */
function setujui_transaksi(mysqli $koneksi, int $id): array
{
    $trx = q_row($koneksi, 'SELECT t.*, b.nama_barang, b.satuan FROM transaksi t
                            JOIN barang b ON b.id = t.barang_id WHERE t.id = ?', [$id]);
    if (!$trx) {
        return [false, 'Transaksi tidak ditemukan.'];
    }
    if ($trx['status'] !== 'menunggu') {
        return [false, 'Transaksi dengan status "' . $trx['status'] . '" tidak dapat disetujui lagi.'];
    }
    if ((int) $trx['user_id'] === (int) user_aktif()['id'] && !punya_role('Administrator')) {
        return [false, 'Anda tidak dapat menyetujui transaksi yang Anda catat sendiri.'];
    }

    $jumlah = (int) $trx['jumlah'];
    if ($trx['jenis'] === 'keluar') {
        $stok = (int) q_val($koneksi, 'SELECT stok FROM barang WHERE id = ?', [(int) $trx['barang_id']]);
        if ($stok < $jumlah) {
            return [false, 'Stok tidak mencukupi. Stok tersedia ' . $stok . ' ' . e($trx['satuan'])
                . ', dibutuhkan ' . $jumlah . ' ' . e($trx['satuan']) . '.'];
        }
        ubah_stok($koneksi, (int) $trx['barang_id'], $jumlah, -1);
    } else {
        ubah_stok($koneksi, (int) $trx['barang_id'], $jumlah, 1);
    }

    q($koneksi, "UPDATE transaksi SET status = 'disetujui', disetujui_oleh = ?, disetujui_at = NOW(),
                    updated_at = NOW() WHERE id = ?", [(int) user_aktif()['id'], $id]);

    catat_log($koneksi, 'SETUJUI', 'Transaksi', 'Menyetujui transaksi ' . $trx['kode_transaksi']);
    return [true, 'Transaksi <strong>' . e($trx['kode_transaksi']) . '</strong> disetujui. Stok '
        . e($trx['nama_barang']) . ' telah diperbarui.'];
}

/**
 * Tolak transaksi (stok tidak berubah).
 * @return array [bool berhasil, string pesan]
 */
function tolak_transaksi(mysqli $koneksi, int $id, string $alasan = ''): array
{
    $trx = q_row($koneksi, 'SELECT * FROM transaksi WHERE id = ?', [$id]);
    if (!$trx) {
        return [false, 'Transaksi tidak ditemukan.'];
    }
    if ($trx['status'] !== 'menunggu') {
        return [false, 'Transaksi dengan status "' . $trx['status'] . '" tidak dapat ditolak.'];
    }
    if ((int) $trx['user_id'] === (int) user_aktif()['id'] && !punya_role('Administrator')) {
        return [false, 'Anda tidak dapat menolak transaksi yang Anda catat sendiri.'];
    }

    $catatan = $trx['catatan'];
    if ($alasan !== '') {
        $catatan = trim(($catatan ? $catatan . ' | ' : '') . 'Alasan penolakan: ' . $alasan);
    }

    q($koneksi, "UPDATE transaksi SET status = 'ditolak', catatan = ?, disetujui_oleh = ?,
                    disetujui_at = NOW(), updated_at = NOW() WHERE id = ?",
        [$catatan, (int) user_aktif()['id'], $id]);

    catat_log($koneksi, 'TOLAK', 'Transaksi', 'Menolak transaksi ' . $trx['kode_transaksi']);
    return [true, 'Transaksi <strong>' . e($trx['kode_transaksi']) . '</strong> telah ditolak.'];
}
