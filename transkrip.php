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
$id_num = (string) ($_SESSION['username'] ?? '');
$is_staf = in_array($role, ['admin', 'dosen', 'kaprodi', 'administrasi', 'baak', 'staf'], true);

$u_cols = [];
$res_uc = $conn->query("SHOW COLUMNS FROM users");
if ($res_uc) {
    while ($uc = $res_uc->fetch_assoc()) {
        $u_cols[] = $uc['Field'];
    }
}

$daftar_mhs = [];
if ($is_staf && in_array('id', $u_cols, true)) {
    $res_mhs = $conn->query("SELECT id, username, nama_lengkap FROM users WHERE role = 'mahasiswa' ORDER BY nama_lengkap ASC");
    if ($res_mhs) {
        while ($rm = $res_mhs->fetch_assoc()) {
            $daftar_mhs[] = $rm;
        }
    }
}

$target_uid  = $uid;
$target_nama = $nama;
$target_nim  = $id_num;

if ($is_staf && isset($_GET['mahasiswa_id']) && (int) $_GET['mahasiswa_id'] > 0) {
    $pilih_id = (int) $_GET['mahasiswa_id'];
    $stmt_m = $conn->prepare("SELECT id, username, nama_lengkap FROM users WHERE id = ? LIMIT 1");
    if ($stmt_m) {
        $stmt_m->bind_param("i", $pilih_id);
        $stmt_m->execute();
        $rm_sel = $stmt_m->get_result()->fetch_assoc();
        if ($rm_sel) {
            $target_uid  = (int) $rm_sel['id'];
            $target_nim  = (string) ($rm_sel['username'] ?? '');
            $target_nama = (string) ($rm_sel['nama_lengkap'] ?? $target_nama);
        }
        $stmt_m->close();
    }
}

$n_cols = [];
$cek_n = $conn->query("SHOW TABLES LIKE 'nilai'");
if ($cek_n && $cek_n->num_rows > 0) {
    $res_nc = $conn->query("SHOW COLUMNS FROM nilai");
    if ($res_nc) {
        while ($nc = $res_nc->fetch_assoc()) {
            $n_cols[] = $nc['Field'];
        }
    }
}

$mk_cols = [];
$cek_mk = $conn->query("SHOW TABLES LIKE 'matakuliah'");
if ($cek_mk && $cek_mk->num_rows > 0) {
    $res_mc = $conn->query("SHOW COLUMNS FROM matakuliah");
    if ($res_mc) {
        while ($mc = $res_mc->fetch_assoc()) {
            $mk_cols[] = $mc['Field'];
        }
    }
}

$rows_transkrip = [];
$total_sks      = 0;
$total_bobot    = 0.0;
$ipk_hitung     = 0.00;
$bobot_map      = ['A' => 4.0, 'B+' => 3.5, 'B' => 3.0, 'C+' => 2.5, 'C' => 2.0, 'D' => 1.0, 'E' => 0.0];

if (!empty($n_cols)) {
    $mhs_col = in_array('mahasiswa_id', $n_cols, true) ? 'mahasiswa_id' : (in_array('user_id', $n_cols, true) ? 'user_id' : '');
    $mk_col  = in_array('matakuliah_id', $n_cols, true) ? 'matakuliah_id' : (in_array('mk_id', $n_cols, true) ? 'mk_id' : '');

    $select_p = ["n.*"];
    $join_p   = [];

    if ($mk_col !== '' && !empty($mk_cols) && in_array('id', $mk_cols, true)) {
        $select_p[] = "m.kode_mk, m.nama_mk, m.sks, m.semester";
        $join_p[]   = " LEFT JOIN matakuliah m ON n.`$mk_col` = m.id";
    } elseif (in_array('kode_mk', $n_cols, true) && !empty($mk_cols) && in_array('kode_mk', $mk_cols, true)) {
        $select_p[] = "m.kode_mk, m.nama_mk, m.sks, m.semester";
        $join_p[]   = " LEFT JOIN matakuliah m ON n.`kode_mk` = m.kode_mk";
    }

    $mhs_conds = [];
    if ($mhs_col !== '') $mhs_conds[] = "n.`$mhs_col` = $target_uid";
    if (in_array('nim', $n_cols, true) && $target_nim !== '') {
        $mhs_conds[] = "n.`nim` = '" . $conn->real_escape_string($target_nim) . "'";
    }

    $where_sql = !empty($mhs_conds) ? " WHERE (" . implode(" OR ", $mhs_conds) . ")" : "";
    $order_sql = in_array('id', $n_cols, true) ? " ORDER BY n.id ASC" : "";

    $res_t = $conn->query("SELECT " . implode(", ", $select_p) . " FROM nilai n" . implode("", $join_p) . $where_sql . $order_sql);
    if ($res_t) {
        while ($rt = $res_t->fetch_assoc()) {
            $sks = (int) ($rt['sks'] ?? 2);
            if ($sks < 1) $sks = 2;

            $angka_txt = '-';
            $na_val = null;
            if (isset($rt['nilai_angka']) && is_numeric($rt['nilai_angka'])) {
                $na_val = (float) $rt['nilai_angka'];
                $angka_txt = number_format($na_val, 2);
            }

            $grade = strtoupper(trim((string) ($rt['grade'] ?? ($rt['nilai_huruf'] ?? ($rt['huruf'] ?? '')))));
            if ($grade === '' && $na_val !== null) {
                if ($na_val >= 85) $grade = 'A';
                elseif ($na_val >= 80) $grade = 'B+';
                elseif ($na_val >= 75) $grade = 'B';
                elseif ($na_val >= 70) $grade = 'C+';
                elseif ($na_val >= 65) $grade = 'C';
                elseif ($na_val >= 55) $grade = 'D';
                else $grade = 'E';
            }
            if ($grade === '') $grade = '-';

            $bobot_satuan = $bobot_map[$grade] ?? 0.0;
            $mutu_baris   = $sks * $bobot_satuan;

            if (isset($bobot_map[$grade])) {
                $total_sks   += $sks;
                $total_bobot += $mutu_baris;
            }

            $rows_transkrip[] = [
                'kode_mk' => (string) ($rt['kode_mk'] ?? ($rt['matakuliah_id'] ?? '-')),
                'nama_mk' => (string) ($rt['nama_mk'] ?? 'Mata Kuliah'),
                'sks'     => $sks,
                'angka'   => $angka_txt,
                'grade'   => $grade,
                'mutu'    => number_format($mutu_baris, 2),
            ];
        }
    }
}

if ($total_sks > 0) {
    $ipk_hitung = round($total_bobot / $total_sks, 2);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transkrip Nilai — SIAKAD STMIK PESAT NABIRE</title>
    <link rel="stylesheet" href="../../assets/style.css?v=5">
</head>
<body>

<div class="topbar">
    <a href="../../dashboard.php">&larr; Kembali ke Dashboard</a>
    <span>Transkrip Nilai — <?= htmlspecialchars($nama) ?></span>
</div>

<div class="bungkus">
    <div class="kotak">
        <div class="baris-judul">
            <h1>Transkrip Akademik</h1>
            <span class="label-status">IPK: <?= number_format($ipk_hitung, 2) ?> | Total SKS: <?= $total_sks ?></span>
        </div>

        <?php if ($is_staf && !empty($daftar_mhs)): ?>
            <form method="GET" style="margin-bottom:16px;">
                <div class="form-row">
                    <label for="mhs_pilih">Pilih Mahasiswa</label>
                    <select id="mhs_pilih" name="mahasiswa_id" onchange="this.form.submit()">
                        <?php foreach ($daftar_mhs as $dm): ?>
                            <?php $dmid = (int) ($dm['id'] ?? 0); ?>
                            <option value="<?= $dmid ?>" <?= $target_uid === $dmid ? 'selected' : '' ?>>
                                <?= htmlspecialchars(($dm['username'] ?? '') . ' - ' . strtoupper((string) ($dm['nama_lengkap'] ?? 'Mahasiswa'))) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        <?php endif; ?>

        <div class="info-grid" style="margin-bottom:16px;">
            <div class="info-item">
                <div class="info-label">Mahasiswa</div>
                <div class="info-val"><?= htmlspecialchars(strtoupper($target_nama)) ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">NIM / Username</div>
                <div class="info-val"><?= htmlspecialchars($target_nim !== '' ? $target_nim : '-') ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Total SKS</div>
                <div class="info-val"><?= $total_sks ?> SKS</div>
            </div>
            <div class="info-item">
                <div class="info-label">IP Kumulatif (IPK)</div>
                <div class="info-val"><?= number_format($ipk_hitung, 2) ?></div>
            </div>
        </div>

        <?php if (!empty($rows_transkrip)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Kode MK</th>
                        <th>Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Nilai Angka</th>
                        <th>Grade</th>
                        <th>Bobot x SKS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows_transkrip as $rt): ?>
                        <tr>
                            <td><?= htmlspecialchars($rt['kode_mk']) ?></td>
                            <td><?= htmlspecialchars($rt['nama_mk']) ?></td>
                            <td><?= (int) $rt['sks'] ?></td>
                            <td><?= htmlspecialchars($rt['angka']) ?></td>
                            <td><?= htmlspecialchars($rt['grade']) ?></td>
                            <td><?= htmlspecialchars($rt['mutu']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="kartu-item">
                Belum ada nilai yang masuk untuk ditampilkan pada transkrip. Inputkan nilai terlebih dahulu melalui menu <strong>Input Nilai</strong>.
            </div>
        <?php endif; ?>

        <div class="bar-tombol">
            <button type="button" class="btn-cetak" onclick="window.print()">Cetak Transkrip</button>
            <a href="input_nilai.php" class="tombol-biru">Input Nilai</a>
            <a href="nilai.php" class="tombol-biru">KHS &amp; Nilai</a>
            <a href="../../dashboard.php" class="tombol-kuning">Kembali ke Dashboard</a>
        </div>
    </div>
</div>

</body>
</html>