<?php
/**
 * MODUL LOG AKTIVITAS (audit trail)
 */

$cari   = input('cari', '', 'GET');
$fAksi  = input('aksi_log', '', 'GET');
$fModul = input('modul', '', 'GET');
$hal    = max(1, input_int('hal', 1, 'GET'));
$perHal = 15;

$daftarAksi  = q_all($koneksi, 'SELECT DISTINCT aksi FROM log_aktivitas ORDER BY aksi');
$daftarModul = q_all($koneksi, 'SELECT DISTINCT modul FROM log_aktivitas ORDER BY modul');

$where  = ['1 = 1'];
$params = [];
if ($cari !== '') {
    $where[]  = '(l.deskripsi LIKE ? OR u.nama_lengkap LIKE ? OR l.ip_address LIKE ?)';
    $kunci    = '%' . $cari . '%';
    $params[] = $kunci;
    $params[] = $kunci;
    $params[] = $kunci;
}
if ($fAksi !== '') {
    $where[]  = 'l.aksi = ?';
    $params[] = $fAksi;
}
if ($fModul !== '') {
    $where[]  = 'l.modul = ?';
    $params[] = $fModul;
}
$whereSql = implode(' AND ', $where);

$total  = (int) q_val($koneksi, "SELECT COUNT(*) FROM log_aktivitas l
                                 LEFT JOIN users u ON u.id = l.user_id WHERE $whereSql", $params);
$offset = ($hal - 1) * $perHal;
$data   = q_all($koneksi, "SELECT l.*, u.nama_lengkap, r.nama_role
                           FROM log_aktivitas l
                           LEFT JOIN users u ON u.id = l.user_id
                           LEFT JOIN roles r ON r.id = u.role_id
                           WHERE $whereSql
                           ORDER BY l.created_at DESC, l.id DESC
                           LIMIT $perHal OFFSET $offset", $params);

$queryFilter = array_filter(['cari' => $cari, 'aksi_log' => $fAksi, 'modul' => $fModul],
    fn($v) => $v !== null && $v !== '');

$warnaAksi = [
    'LOGIN'   => 'badge-ok',
    'LOGOUT'  => 'badge-muted',
    'TAMBAH'  => 'badge-info',
    'UBAH'    => 'badge-warn',
    'HAPUS'   => 'badge-danger',
    'SETUJUI' => 'badge-ok',
    'TOLAK'   => 'badge-danger',
    'UNDUH'   => 'badge-muted',
];
?>

<div class="page-head">
    <div>
        <h2><?= ikon('log') ?> Log Aktivitas</h2>
        <p>Jejak audit seluruh aktivitas pengguna. Total <strong><?= number_format($total, 0, ',', '.') ?></strong> catatan.</p>
    </div>
</div>

<div class="card">
    <div class="toolbar">
        <form method="get" action="index.php">
            <input type="hidden" name="page" value="log">
            <input class="form-control input-cari" type="search" name="cari" value="<?= e($cari) ?>"
                placeholder="Cari deskripsi / nama user / IP...">
            <select class="form-select" name="aksi_log">
                <option value="">Semua Aksi</option>
                <?php foreach ($daftarAksi as $a): ?>
                    <option value="<?= e($a['aksi']) ?>" <?= $fAksi === $a['aksi'] ? 'selected' : '' ?>>
                        <?= e($a['aksi']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select class="form-select" name="modul">
                <option value="">Semua Modul</option>
                <?php foreach ($daftarModul as $m): ?>
                    <option value="<?= e($m['modul']) ?>" <?= $fModul === $m['modul'] ? 'selected' : '' ?>>
                        <?= e($m['modul']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-light" type="submit"><?= ikon('cari', 'ico ico-xs') ?> Filter</button>
            <?php if ($queryFilter): ?>
                <a class="btn btn-ghost" href="<?= e(url('log')) ?>">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="tabel-wrap">
        <table class="tabel">
            <thead>
                <tr>
                    <th class="nomor">No</th>
                    <th>Waktu</th>
                    <th>User</th>
                    <th>Aksi</th>
                    <th>Modul</th>
                    <th>Deskripsi</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$data): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <div class="empty-ikon"><?= ikon('log', 'ico ico-xl') ?></div>
                                <h3>Belum ada log</h3>
                                <p>Aktivitas pengguna akan tercatat otomatis di sini.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($data as $i => $l): ?>
                        <tr>
                            <td class="nomor"><?= $offset + $i + 1 ?></td>
                            <td class="nowrap sub-teks"><?= e(tanggal_jam_id($l['created_at'])) ?></td>
                            <td>
                                <div class="nama-utama" style="font-size:12.5px;"><?= e($l['nama_lengkap'] ?: 'Sistem') ?></div>
                                <div class="sub-teks"><?= e($l['nama_role'] ?: '-') ?></div>
                            </td>
                            <td><span class="badge <?= $warnaAksi[$l['aksi']] ?? 'badge-muted' ?>"><?= e($l['aksi']) ?></span></td>
                            <td class="sub-teks"><?= e($l['modul']) ?></td>
                            <td><?= e($l['deskripsi'] ?: '-') ?></td>
                            <td class="sub-teks nowrap"><?= e($l['ip_address'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?= render_paginasi($hal, $total, $perHal, 'log', $queryFilter) ?>
</div>
