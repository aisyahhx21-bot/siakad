<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.php?login=1");
    exit;
}

$uid    = (int) $_SESSION['user_id'];
$nama   = $_SESSION['nama_lengkap'] ?? 'Pengguna SIAKAD';
$role   = strtolower(trim((string) ($_SESSION['role'] ?? 'mahasiswa')));
$id_num = $_SESSION['username'] ?? '';

$boleh_validasi = in_array($role, ['dosen', 'kaprodi', 'admin'], true);
$pesan = '';
$error = '';

$has_krs_tb = false;
$krs_cols = [];
$cek_krs = $conn->query("SHOW TABLES LIKE 'krs'");
if ($cek_krs && $cek_krs->num_rows > 0) {
    $has_krs_tb = true;
    $res_kc = $conn->query("SHOW COLUMNS FROM krs");
    if ($res_kc) {
        while ($kc = $res_kc->fetch_assoc()) {
            $krs_cols[] = $kc['Field'];
        }
    }
}

$has_mk_tb = false;
$mk_cols = [];
$cek_mk = $conn->query("SHOW TABLES LIKE 'matakuliah'");
if ($cek_mk && $cek_mk->num_rows > 0) {
    $has_mk_tb = true;
    $res_mc = $conn->query("SHOW COLUMNS FROM matakuliah");
    if ($res_mc) {
        while ($mc = $res_mc->fetch_assoc()) {
            $mk_cols[] = $mc['Field'];
        }
    }
}

$has_users_tb = false;
$u_cols = [];
$cek_u = $conn->query("SHOW TABLES LIKE 'users'");
if ($cek_u && $cek_u->num_rows > 0) {
    $has_users_tb = true;
    $res_uc = $conn->query("SHOW COLUMNS FROM users");
    if ($res_uc) {
        while ($uc = $res_uc->fetch_assoc()) {
            $u_cols[] = $uc['Field'];
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $boleh_validasi && $has_krs_tb && in_array('id', $krs_cols, true) && in_array('status', $krs_cols, true)) {
    $krs_id = (int) ($_POST['krs_id'] ?? 0);
    $aksi   = trim((string) ($_POST['aksi_validasi'] ?? ''));

    $status_baru = '';
    if ($aksi === 'setujui') {
        $status_baru = 'Disetujui';
    } elseif ($aksi === 'tolak') {
        $status_baru = 'Ditolak';
    }

    if ($krs_id <= 0 || $status_baru === '') {
        $error = "Data pengajuan KRS atau aksi validasi tidak valid.";
    } else {
        $stmt_v = $conn->prepare("UPDATE krs SET status = ? WHERE id = ? LIMIT 1");
        if ($stmt_v) {
            $stmt_v->bind_param("si", $status_baru, $krs_id);
            if ($stmt_v->execute()) {
                $pesan = "Status KRS ID #$krs_id berhasil diubah menjadi $status_baru.";
            } else {
                $error = "Gagal memperbarui status validasi KRS.";
            }
            $stmt_v->close();
        } else {
            $error = "Gagal menyiapkan query validasi KRS.";
        }
    }
}

$daftar_krs = [];
if ($has_krs_tb && !empty($krs_cols)) {
    $mhs_col = in_array('mahasiswa_id', $krs_cols, true) ? 'mahasiswa_id' : (in_array('user_id', $krs_cols, true) ? 'user_id' : '');
    $mk_col  = in_array('matakuliah_id', $krs_cols, true) ? 'matakuliah_id' : (in_array('mk_id', $krs_cols, true) ? 'mk_id' : '');

    $select_parts = ["k.*"];
    $join_parts   = [];

    if ($has_users_tb && $mhs_col !== '' && in_array('id', $u_cols, true)) {
        $select_parts[] = "u.nama_lengkap AS nama_mhs, u.username AS nim_user";
        $join_parts[]   = " LEFT JOIN users u ON k.`$mhs_col` = u.id";
    }

    if ($has_mk_tb && $mk_col !== '' && in_array('id', $mk_cols, true)) {
        $select_parts[] = "m.kode_mk, m.nama_mk, m.sks";
        $join_parts[]   = " LEFT JOIN matakuliah m ON k.`$mk_col` = m.id";
    }

    $where_sql = "";
    if (!$boleh_validasi) {
        $conds = [];
        if ($mhs_col !== '') $conds[] = "k.`$mhs_col` = $uid";
        if (in_array('nim', $krs_cols, true) && $id_num !== '') {
            $conds[] = "k.`nim` = '" . $conn->real_escape_string((string) $id_num) . "'";
        }
        if (!empty($conds)) {
            $where_sql = " WHERE (" . implode(" OR ", $conds) . ")";
        }
    }

    $order_sql = in_array('id', $krs_cols, true) ? " ORDER BY k.id DESC" : "";
    $sql_list  = "SELECT " . implode(", ", $select_parts) . " FROM krs k" . implode("", $join_parts) . $where_sql . $order_sql;

    $res_list = $conn->query($sql_list);
    if ($res_list) {
        while ($row = $res_list->fetch_assoc()) {
            $st_raw = trim((string) ($row['status'] ?? 'Diajukan'));
            $st_low = strtolower($st_raw);
            $badge_cls = 'badge-validasi';
            if (strpos($st_low, 'setuju') !== false || strpos($st_low, 'valid') !== false || strpos($st_low, 'acc') !== false) {
                $badge_cls .= ' disetujui';
            } elseif (strpos($st_low, 'tolak') !== false) {
                $badge_cls .= ' ditolak';
            }

            $row['_id']        = (int) ($row['id'] ?? 0);
            $row['_nim']       = (string) ($row['nim'] ?? ($row['nim_user'] ?? '-'));
            $row['_nama_mhs']  = (string) ($row['nama_mhs'] ?? ($row['mahasiswa_id'] ?? '-'));
            $row['_kode_mk']   = (string) ($row['kode_mk'] ?? '-');
            $row['_nama_mk']   = (string) ($row['nama_mk'] ?? ($row['matakuliah_id'] ?? ($row['mk_id'] ?? 'Mata Kuliah')));
            $row['_sks']       = (int) ($row['sks'] ?? 0);
            $row['_status']    = $st_raw !== '' ? $st_raw : 'Diajukan';
            $row['_badge_cls'] = $badge_cls;

            $daftar_krs[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validasi KRS — SIAKAD STMIK PESAT NABIRE</title>
    <link rel="stylesheet" href="../../assets/style.css?v=5">
</head>
<body>

<div class="topbar">
    <a href="../../dashboard.php">&larr; Kembali ke Dashboard</a>
    <span>Validasi KRS — <?= htmlspecialchars($nama) ?> (<?= htmlspecialchars(strtoupper($role)) ?>)</span>
</div>

<div class="bungkus">
    <div class="kotak">
        <div class="baris-judul">
            <h1>Validasi Kartu Rencana Studi (KRS)</h1>
            <span class="label-status">Ganjil 2026/2027</span>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="notif-ok"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="notif-err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (!$boleh_validasi): ?>
            <div class="catatan-kunci">
                Tampilan ini menampilkan status persetujuan KRS Anda. Persetujuan atau penolakan KRS dilakukan oleh <strong>Dosen PA / Kaprodi / Admin</strong>.
            </div>
        <?php endif; ?>

        <?php if (!empty($daftar_krs)): ?>
            <table>
                <thead>
                    <tr>
                        <th>NIM</th>
                        <th>Mahasiswa</th>
                        <th>Kode MK</th>
                        <th>Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Status</th>
                        <?php if ($boleh_validasi && in_array('id', $krs_cols, true) && in_array('status', $krs_cols, true)): ?>
                            <th>Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_krs as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['_nim']) ?></td>
                            <td><?= htmlspecialchars($r['_nama_mhs']) ?></td>
                            <td><?= htmlspecialchars($r['_kode_mk']) ?></td>
                            <td><?= htmlspecialchars($r['_nama_mk']) ?></td>
                            <td><?= (int) $r['_sks'] ?></td>
                            <td>
                                <span class="<?= htmlspecialchars($r['_badge_cls']) ?>">
                                    <?= htmlspecialchars($r['_status']) ?>
                                </span>
                            </td>
                            <?php if ($boleh_validasi && in_array('id', $krs_cols, true) && in_array('status', $krs_cols, true)): ?>
                                <td>
                                    <form method="POST" class="aksi-krs">
                                        <input type="hidden" name="krs_id" value="<?= (int) $r['_id'] ?>">
                                        <button type="submit" name="aksi_validasi" value="setujui" class="btn-setuju">Setujui</button>
                                        <button type="submit" name="aksi_validasi" value="tolak" class="btn-tolak">Tolak</button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="kartu-item">
                Belum ada data pengajuan KRS pada tabel <code>krs</code>.
            </div>
        <?php endif; ?>

        <div class="bar-tombol">
            <a href="krs.php" class="tombol-biru">Pengisian KRS</a>
            <a href="jadwal.php" class="tombol-biru">Jadwal Kuliah</a>
            <a href="../../dashboard.php" class="tombol-kuning">Kembali ke Dashboard</a>
        </div>
    </div>
</div>

</body>
</html>