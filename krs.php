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
$profil = $_SESSION['profil'] ?? [];

$jatah_sks = (int) ($profil['jatah_sks'] ?? ($profil['max_sks'] ?? 24));
$pesan     = '';
$error     = '';

$mk_cols = [];
$res_mk_cols = $conn->query("SHOW COLUMNS FROM matakuliah");
if ($res_mk_cols) {
    while ($mc = $res_mk_cols->fetch_assoc()) {
        $mk_cols[] = $mc['Field'];
    }
}

$daftar_mk = [];
if (!empty($mk_cols)) {
    $order_mk = in_array('kode_mk', $mk_cols, true) ? " ORDER BY kode_mk ASC" : (in_array('id', $mk_cols, true) ? " ORDER BY id ASC" : "");
    $res_mk = $conn->query("SELECT * FROM matakuliah" . $order_mk);
    if ($res_mk) {
        while ($m = $res_mk->fetch_assoc()) {
            $daftar_mk[] = $m;
        }
    }
}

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

$dipilih_ids = [];
if ($has_krs_tb && !empty($krs_cols)) {
    $mhs_col = in_array('mahasiswa_id', $krs_cols, true) ? 'mahasiswa_id' : (in_array('user_id', $krs_cols, true) ? 'user_id' : '');
    $mk_col  = in_array('matakuliah_id', $krs_cols, true) ? 'matakuliah_id' : (in_array('mk_id', $krs_cols, true) ? 'mk_id' : '');

    if ($mhs_col !== '' && $mk_col !== '') {
        $stmt_k = $conn->prepare("SELECT `$mk_col` AS mk_id FROM krs WHERE `$mhs_col` = ?");
        if ($stmt_k) {
            $stmt_k->bind_param("i", $uid);
            $stmt_k->execute();
            $rk = $stmt_k->get_result();
            while ($row_k = $rk->fetch_assoc()) {
                $dipilih_ids[] = (int) $row_k['mk_id'];
            }
            $stmt_k->close();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected_raw = $_POST['mk_ids'] ?? [];
    if (!is_array($selected_raw)) {
        $selected_raw = [];
    }
    $selected_ids = array_values(array_unique(array_map('intval', $selected_raw)));

    $map_sks = [];
    foreach ($daftar_mk as $m) {
        $mid = (int) ($m['id'] ?? 0);
        if ($mid > 0) {
            $map_sks[$mid] = (int) ($m['sks'] ?? 0);
        }
    }

    $total_sks_baru = 0;
    foreach ($selected_ids as $sid) {
        if (isset($map_sks[$sid])) {
            $total_sks_baru += $map_sks[$sid];
        }
    }

    if ($total_sks_baru > $jatah_sks) {
        $error = "Total SKS dipilih ($total_sks_baru SKS) melebihi jatah SKS kamu ($jatah_sks SKS).";
    } elseif (!$has_krs_tb || empty($krs_cols)) {
        $dipilih_ids = $selected_ids;
        $pesan = "Pilihan KRS diperbarui di sesi (total $total_sks_baru SKS). Tabel 'krs' belum ditemukan di database.";
    } else {
        $mhs_col = in_array('mahasiswa_id', $krs_cols, true) ? 'mahasiswa_id' : (in_array('user_id', $krs_cols, true) ? 'user_id' : '');
        $mk_col  = in_array('matakuliah_id', $krs_cols, true) ? 'matakuliah_id' : (in_array('mk_id', $krs_cols, true) ? 'mk_id' : '');

        if ($mhs_col === '' || $mk_col === '') {
            $error = "Struktur kolom tabel 'krs' belum sesuai untuk menyimpan data.";
        } else {
            $conn->begin_transaction();
            try {
                $del_k = $conn->prepare("DELETE FROM krs WHERE `$mhs_col` = ?");
                if (!$del_k) {
                    throw new Exception("Gagal menghapus KRS lama.");
                }
                $del_k->bind_param("i", $uid);
                $del_k->execute();
                $del_k->close();

                if (!empty($selected_ids)) {
                    $has_status_krs = in_array('status', $krs_cols, true);
                    $has_nim_krs    = in_array('nim', $krs_cols, true);

                    foreach ($selected_ids as $sid) {
                        if (!isset($map_sks[$sid])) {
                            continue;
                        }
                        $kol_ins = ["`$mhs_col`", "`$mk_col`"];
                        $ph_ins  = ["?", "?"];
                        $types_i = "ii";
                        $vals_i  = [$uid, $sid];

                        if ($has_nim_krs && $id_num !== '') {
                            $kol_ins[] = "`nim`";
                            $ph_ins[]  = "?";
                            $types_i  .= "s";
                            $vals_i[]  = (string) $id_num;
                        }
                        if ($has_status_krs) {
                            $kol_ins[] = "`status`";
                            $ph_ins[]  = "?";
                            $types_i  .= "s";
                            $vals_i[]  = 'Diajukan';
                        }

                        $ins_k = $conn->prepare("INSERT INTO krs (" . implode(", ", $kol_ins) . ") VALUES (" . implode(", ", $ph_ins) . ")");
                        if (!$ins_k) {
                            throw new Exception("Gagal menyiapkan insert KRS.");
                        }
                        $ins_k->bind_param($types_i, ...$vals_i);
                        $ins_k->execute();
                        $ins_k->close();
                    }
                }

                $conn->commit();
                $dipilih_ids = $selected_ids;
                $pesan = "KRS berhasil disimpan ($total_sks_baru dari $jatah_sks SKS).";
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Gagal menyimpan data KRS. Silakan periksa kembali.";
            }
        }
    }
}

$sks_terpilih_saat_ini = 0;
foreach ($daftar_mk as $m) {
    if (in_array((int) ($m['id'] ?? 0), $dipilih_ids, true)) {
        $sks_terpilih_saat_ini += (int) ($m['sks'] ?? 0);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengisian KRS — SIAKAD STMIK PESAT NABIRE</title>
    <link rel="stylesheet" href="../../assets/style.css?v=5">
</head>
<body>

<div class="topbar">
    <a href="../../dashboard.php">&larr; Kembali ke Dashboard</a>
    <span>Pengisian KRS — <?= htmlspecialchars($nama) ?></span>
</div>

<div class="bungkus">
    <div class="kotak">
        <div class="baris-judul">
            <h1>Pengisian Kartu Rencana Studi (KRS)</h1>
            <span class="label-status">SKS Dipilih: <?= $sks_terpilih_saat_ini ?> / <?= $jatah_sks ?> SKS</span>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="notif-ok"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="notif-err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (!empty($daftar_mk)): ?>
            <form method="POST">
                <table>
                    <thead>
                        <tr>
                            <th>Pilih</th>
                            <th>Kode MK</th>
                            <th>Mata Kuliah</th>
                            <th>SKS</th>
                            <th>Semester</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar_mk as $mk): ?>
                            <?php
                            $mk_id_row = (int) ($mk['id'] ?? 0);
                            $kode_row  = (string) ($mk['kode_mk'] ?? ($mk['kode'] ?? '-'));
                            $nama_row  = (string) ($mk['nama_mk'] ?? ($mk['nama_matakuliah'] ?? ($mk['nama'] ?? 'Mata Kuliah')));
                            $sks_row   = (int) ($mk['sks'] ?? 0);
                            $smt_row   = (string) ($mk['semester'] ?? '-');
                            $checked   = in_array($mk_id_row, $dipilih_ids, true) ? 'checked' : '';
                            ?>
                            <tr>
                                <td>
                                    <input type="checkbox" name="mk_ids[]" value="<?= $mk_id_row ?>" <?= $checked ?>>
                                </td>
                                <td><?= htmlspecialchars($kode_row) ?></td>
                                <td><?= htmlspecialchars($nama_row) ?></td>
                                <td><?= $sks_row ?></td>
                                <td><?= htmlspecialchars($smt_row) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="bar-tombol">
                    <button type="submit">Simpan KRS</button>
                    <a href="../../dashboard.php" class="tombol-kuning">Kembali ke Dashboard</a>
                </div>
            </form>
        <?php else: ?>
            <div class="kartu-item">
                Belum ada data mata kuliah pada tabel <code>matakuliah</code>.
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>