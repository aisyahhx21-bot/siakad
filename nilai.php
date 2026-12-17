<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.php?login=1");
    exit;
}

$uid    = (int) $_SESSION['user_id'];
$nama   = $_SESSION['nama_lengkap'] ?? 'Pengguna SIAKAD';
$role   = $_SESSION['role'] ?? 'mahasiswa';
$id_num = $_SESSION['username'] ?? '';

$nilai_cols = [];
$res_nc = $conn->query("SHOW COLUMNS FROM nilai");
if ($res_nc) {
    while ($nc = $res_nc->fetch_assoc()) {
        $nilai_cols[] = $nc['Field'];
    }
}

$mk_cols = [];
$res_mc = $conn->query("SHOW COLUMNS FROM matakuliah");
if ($res_mc) {
    while ($mc = $res_mc->fetch_assoc()) {
        $mk_cols[] = $mc['Field'];
    }
}

$daftar_nilai = [];
$bobot_map = ['A' => 4.0, 'B+' => 3.5, 'B' => 3.0, 'C+' => 2.5, 'C' => 2.0, 'D' => 1.0, 'E' => 0.0];
$total_sks = 0;
$total_bobot = 0.0;

if (!empty($nilai_cols)) {
    $join_sql = '';
    if (!empty($mk_cols)) {
        if (in_array('matakuliah_id', $nilai_cols, true) && in_array('id', $mk_cols, true)) {
            $join_sql = " LEFT JOIN matakuliah m ON n.matakuliah_id = m.id";
        } elseif (in_array('mk_id', $nilai_cols, true) && in_array('id', $mk_cols, true)) {
            $join_sql = " LEFT JOIN matakuliah m ON n.mk_id = m.id";
        } elseif (in_array('kode_mk', $nilai_cols, true) && in_array('kode_mk', $mk_cols, true)) {
            $join_sql = " LEFT JOIN matakuliah m ON n.kode_mk = m.kode_mk";
        }
    }

    $where_n = [];
    if ($role === 'mahasiswa') {
        if (in_array('mahasiswa_id', $nilai_cols, true)) $where_n[] = "n.mahasiswa_id = $uid";
        if (in_array('user_id', $nilai_cols, true))      $where_n[] = "n.user_id = $uid";
        if (in_array('nim', $nilai_cols, true) && $id_num !== '') {
            $where_n[] = "n.nim = '" . $conn->real_escape_string((string) $id_num) . "'";
        }
    }

    $where_sql = !empty($where_n) ? " WHERE (" . implode(" OR ", $where_n) . ")" : "";
    $order_sql = in_array('id', $nilai_cols, true) ? " ORDER BY n.id ASC" : "";

    $select_sql = ($join_sql !== '') ? "SELECT n.*, m.kode_mk, m.nama_mk, m.sks FROM nilai n" : "SELECT n.* FROM nilai n";
    $res_n = $conn->query($select_sql . $join_sql . $where_sql . $order_sql);

    if ($res_n) {
        while ($rn = $res_n->fetch_assoc()) {
            $sks_val = (int) ($rn['sks'] ?? 0);
            $grade_val = strtoupper(trim((string) ($rn['grade'] ?? ($rn['nilai_huruf'] ?? ($rn['huruf'] ?? '')))));
            $angka_val = (isset($rn['nilai_angka']) && is_numeric($rn['nilai_angka'])) ? (float) $rn['nilai_angka'] : null;

            if ($grade_val === '' && $angka_val !== null) {
                if ($angka_val >= 85) $grade_val = 'A';
                elseif ($angka_val >= 80) $grade_val = 'B+';
                elseif ($angka_val >= 75) $grade_val = 'B';
                elseif ($angka_val >= 70) $grade_val = 'C+';
                elseif ($angka_val >= 65) $grade_val = 'C';
                elseif ($angka_val >= 55) $grade_val = 'D';
                else $grade_val = 'E';
            }

            $bobot_satuan = $bobot_map[$grade_val] ?? 0.0;
            $mutu_baris = ($sks_val > 0 && isset($bobot_map[$grade_val])) ? ($sks_val * $bobot_satuan) : 0.0;

            if ($sks_val > 0 && isset($bobot_map[$grade_val])) {
                $total_sks += $sks_val;
                $total_bobot += $mutu_baris;
            }

            $rn['_kode_mk'] = (string) ($rn['kode_mk'] ?? ($rn['kode'] ?? '-'));
            $rn['_nama_mk'] = (string) ($rn['nama_mk'] ?? ($rn['nama_matakuliah'] ?? ($rn['matakuliah'] ?? 'Mata Kuliah')));
            $rn['_sks']     = $sks_val;
            $rn['_angka']   = $angka_val !== null ? number_format($angka_val, 2) : '-';
            $rn['_grade']   = $grade_val !== '' ? $grade_val : '-';
            $rn['_mutu']    = number_format($mutu_baris, 2);

            $daftar_nilai[] = $rn;
        }
    }
}

$ips_ipk = $total_sks > 0 ? round($total_bobot / $total_sks, 2) : 0.00;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Hasil Studi (KHS) — SIAKAD STMIK PESAT NABIRE</title>
    <link rel="stylesheet" href="../../assets/style.css?v=5">
</head>
<body>

<div class="topbar">
    <a href="../../dashboard.php">&larr; Kembali ke Dashboard</a>
    <span>KHS &amp; Nilai — <?= htmlspecialchars($nama) ?></span>
</div>

<div class="bungkus">
    <div class="kotak">
        <div class="baris-judul">
            <h1>Kartu Hasil Studi (KHS)</h1>
            <span class="label-status">Total SKS: <?= $total_sks ?> | IP: <?= number_format($ips_ipk, 2) ?></span>
        </div>

        <?php if (!empty($daftar_nilai)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Kode MK</th>
                        <th>Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Nilai Angka</th>
                        <th>Huruf</th>
                        <th>Bobot x SKS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_nilai as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['_kode_mk']) ?></td>
                            <td><?= htmlspecialchars($row['_nama_mk']) ?></td>
                            <td><?= (int) $row['_sks'] ?></td>
                            <td><?= htmlspecialchars($row['_angka']) ?></td>
                            <td><?= htmlspecialchars($row['_grade']) ?></td>
                            <td><?= htmlspecialchars($row['_mutu']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="kartu-item">
                Belum ada data nilai pada tabel <code>nilai</code> untuk akun ini.
            </div>
        <?php endif; ?>

        <div class="bar-tombol">
            <a href="transkrip.php" class="tombol-biru">Transkrip Nilai</a>
            <a href="krs.php" class="tombol-biru">Pengisian KRS</a>
            <button type="button" class="btn-cetak" onclick="window.print()">Cetak KHS</button>
            <a href="../../dashboard.php" class="tombol-kuning">Kembali ke Dashboard</a>
        </div>
    </div>
</div>

</body>
</html>