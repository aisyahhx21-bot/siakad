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

$boleh_crud = in_array($role, ['admin', 'kaprodi'], true);
$pesan = '';
$error = '';

$has_jd_tb = false;
$jd_cols = [];
$cek_jd = $conn->query("SHOW TABLES LIKE 'jadwal'");
if ($cek_jd && $cek_jd->num_rows > 0) {
    $has_jd_tb = true;
} else {
    $sql_create_jd = "CREATE TABLE IF NOT EXISTS `jadwal` (
        `id` INT NOT NULL AUTO_INCREMENT,
        `matakuliah_id` INT DEFAULT NULL,
        `hari` VARCHAR(30) NOT NULL,
        `jam` VARCHAR(40) NOT NULL,
        `ruang` VARCHAR(60) DEFAULT NULL,
        `dosen` VARCHAR(120) DEFAULT NULL,
        `kelas` VARCHAR(30) DEFAULT NULL,
        `semester` INT DEFAULT 1,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    if ($conn->query($sql_create_jd)) {
        $cek_jd2 = $conn->query("SHOW TABLES LIKE 'jadwal'");
        if ($cek_jd2 && $cek_jd2->num_rows > 0) {
            $has_jd_tb = true;
        }
    }
}

if ($has_jd_tb) {
    $res_jc = $conn->query("SHOW COLUMNS FROM `jadwal`");
    if ($res_jc) {
        while ($jc = $res_jc->fetch_assoc()) {
            $jd_cols[] = $jc['Field'];
        }
    }
}

$has_mk_tb = false;
$mk_cols = [];
$cek_mk = $conn->query("SHOW TABLES LIKE 'matakuliah'");
if ($cek_mk && $cek_mk->num_rows > 0) {
    $has_mk_tb = true;
    $res_mc = $conn->query("SHOW COLUMNS FROM `matakuliah`");
    if ($res_mc) {
        while ($mc = $res_mc->fetch_assoc()) {
            $mk_cols[] = $mc['Field'];
        }
    }
}

$has_dosen_tb = false;
$dosen_cols = [];
$cek_dosen = $conn->query("SHOW TABLES LIKE 'dosen'");
if ($cek_dosen && $cek_dosen->num_rows > 0) {
    $has_dosen_tb = true;
    $res_dc = $conn->query("SHOW COLUMNS FROM `dosen`");
    if ($res_dc) {
        while ($dc = $res_dc->fetch_assoc()) {
            $dosen_cols[] = $dc['Field'];
        }
    }
}

$daftar_mk = [];
if ($has_mk_tb && !empty($mk_cols)) {
    $order_mk = in_array('kode_mk', $mk_cols, true) ? " ORDER BY kode_mk ASC" : (in_array('id', $mk_cols, true) ? " ORDER BY id ASC" : "");
    $res_mk = $conn->query("SELECT * FROM `matakuliah`" . $order_mk);
    if ($res_mk) {
        while ($m = $res_mk->fetch_assoc()) {
            $daftar_mk[] = $m;
        }
    }
}

$opsi_dosen = [];
$res_od = $conn->query("SELECT DISTINCT nama_lengkap FROM users WHERE role IN ('dosen', 'kaprodi') AND nama_lengkap IS NOT NULL AND nama_lengkap <> '' ORDER BY nama_lengkap ASC");
if ($res_od) {
    while ($rod = $res_od->fetch_assoc()) {
        $nd_u = strtoupper(trim((string) ($rod['nama_lengkap'] ?? '')));
        if ($nd_u !== '' && !in_array($nd_u, $opsi_dosen, true)) {
            $opsi_dosen[] = $nd_u;
        }
    }
}
if ($has_dosen_tb && !empty($dosen_cols)) {
    $d_nama_col = in_array('nama_lengkap', $dosen_cols, true) ? 'nama_lengkap' : (in_array('nama_dosen', $dosen_cols, true) ? 'nama_dosen' : '');
    if ($d_nama_col !== '') {
        $res_od2 = $conn->query("SELECT DISTINCT `$d_nama_col` AS nd FROM `dosen` WHERE `$d_nama_col` IS NOT NULL AND `$d_nama_col` <> '' ORDER BY `$d_nama_col` ASC");
        if ($res_od2) {
            while ($rod2 = $res_od2->fetch_assoc()) {
                $nd_d = strtoupper(trim((string) ($rod2['nd'] ?? '')));
                if ($nd_d !== '' && !in_array($nd_d, $opsi_dosen, true)) {
                    $opsi_dosen[] = $nd_d;
                }
            }
        }
    }
}

$edit_jd = null;
if ($boleh_crud && $has_jd_tb && in_array('id', $jd_cols, true) && isset($_GET['edit_id']) && (int) $_GET['edit_id'] > 0) {
    $eid = (int) $_GET['edit_id'];
    $stmt_e = $conn->prepare("SELECT * FROM `jadwal` WHERE id = ? LIMIT 1");
    if ($stmt_e) {
        $stmt_e->bind_param("i", $eid);
        $stmt_e->execute();
        $edit_jd = $stmt_e->get_result()->fetch_assoc() ?: null;
        $stmt_e->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $boleh_crud) {
    $aksi = trim((string) ($_POST['aksi'] ?? 'simpan_jadwal'));

    if ($aksi === 'hapus_jadwal' && $has_jd_tb && in_array('id', $jd_cols, true)) {
        $hapus_id = (int) ($_POST['hapus_id'] ?? 0);
        if ($hapus_id <= 0) {
            $error = "ID jadwal tidak valid.";
        } else {
            $stmt_d = $conn->prepare("DELETE FROM `jadwal` WHERE id = ? LIMIT 1");
            if ($stmt_d) {
                $stmt_d->bind_param("i", $hapus_id);
                if ($stmt_d->execute() && $stmt_d->affected_rows > 0) {
                    $pesan = "Jadwal kuliah ID #$hapus_id berhasil dihapus.";
                    if ($edit_jd && (int) ($edit_jd['id'] ?? 0) === $hapus_id) {
                        $edit_jd = null;
                    }
                } else {
                    $error = "Gagal menghapus jadwal kuliah.";
                }
                $stmt_d->close();
            } else {
                $error = "Gagal menyiapkan query hapus jadwal.";
            }
        }
    } elseif ($aksi === 'simpan_jadwal') {
        $jadwal_id_in = (int) ($_POST['jadwal_id'] ?? 0);
        $mk_id_in     = (int) ($_POST['matakuliah_id'] ?? 0);
        $hari_in      = trim((string) ($_POST['hari'] ?? ''));
        $jam_in       = trim((string) ($_POST['jam'] ?? ''));
        $ruang_in     = trim((string) ($_POST['ruang'] ?? ''));
        $dosen_pilih  = trim((string) ($_POST['dosen_pilih'] ?? ''));
        $dosen_manual = trim((string) ($_POST['dosen_manual'] ?? ''));
        $dosen_in     = strtoupper($dosen_manual !== '' ? $dosen_manual : $dosen_pilih);
        $kelas_in     = trim((string) ($_POST['kelas'] ?? ''));
        $semester_in  = (int) ($_POST['semester'] ?? 1);

        if ($hari_in === '' || $jam_in === '') {
            $error = "Hari dan Jam Kuliah wajib diisi.";
        } elseif (!$has_jd_tb || empty($jd_cols)) {
            $error = "Tabel 'jadwal' gagal dibuat atau tidak tersedia di basis data.";
        } else {
            $mk_col_jd    = in_array('matakuliah_id', $jd_cols, true) ? 'matakuliah_id' : (in_array('mk_id', $jd_cols, true) ? 'mk_id' : '');
            $hari_col_jd  = in_array('hari', $jd_cols, true) ? 'hari' : '';
            $jam_col_jd   = in_array('jam', $jd_cols, true) ? 'jam' : (in_array('waktu', $jd_cols, true) ? 'waktu' : (in_array('jam_kuliah', $jd_cols, true) ? 'jam_kuliah' : ''));
            $ruang_col_jd = in_array('ruang', $jd_cols, true) ? 'ruang' : (in_array('ruangan', $jd_cols, true) ? 'ruangan' : '');
            $dosen_col_jd = in_array('dosen', $jd_cols, true) ? 'dosen' : (in_array('nama_dosen', $jd_cols, true) ? 'nama_dosen' : '');

            if ($jadwal_id_in > 0 && in_array('id', $jd_cols, true)) {
                $sets = [];
                $types_u = "";
                $params_u = [];

                if ($mk_col_jd !== '' && $mk_id_in > 0) {
                    $sets[] = "`$mk_col_jd` = ?";
                    $types_u .= "i";
                    $params_u[] = $mk_id_in;
                }
                if ($hari_col_jd !== '') {
                    $sets[] = "`$hari_col_jd` = ?";
                    $types_u .= "s";
                    $params_u[] = $hari_in;
                }
                if ($jam_col_jd !== '') {
                    $sets[] = "`$jam_col_jd` = ?";
                    $types_u .= "s";
                    $params_u[] = $jam_in;
                }
                if ($ruang_col_jd !== '') {
                    $sets[] = "`$ruang_col_jd` = ?";
                    $types_u .= "s";
                    $params_u[] = $ruang_in;
                }
                if ($dosen_col_jd !== '') {
                    $sets[] = "`$dosen_col_jd` = ?";
                    $types_u .= "s";
                    $params_u[] = $dosen_in;
                }
                if (in_array('kelas', $jd_cols, true)) {
                    $sets[] = "`kelas` = ?";
                    $types_u .= "s";
                    $params_u[] = $kelas_in;
                }
                if (in_array('semester', $jd_cols, true)) {
                    $sets[] = "`semester` = ?";
                    $types_u .= "i";
                    $params_u[] = $semester_in;
                }

                if (empty($sets)) {
                    $error = "Tidak ada kolom yang dapat diperbarui pada tabel 'jadwal'.";
                } else {
                    $types_u .= "i";
                    $params_u[] = $jadwal_id_in;
                    $stmt_u = $conn->prepare("UPDATE `jadwal` SET " . implode(", ", $sets) . " WHERE id = ? LIMIT 1");
                    if ($stmt_u) {
                        $stmt_u->bind_param($types_u, ...$params_u);
                        if ($stmt_u->execute()) {
                            $pesan = "Jadwal kuliah ID #$jadwal_id_in berhasil diperbarui.";
                            $edit_jd = null;
                        } else {
                            $error = "Gagal memperbarui jadwal kuliah.";
                        }
                        $stmt_u->close();
                    } else {
                        $error = "Gagal menyiapkan query update jadwal.";
                    }
                }
            } else {
                $kol_i = [];
                $ph_i  = [];
                $types_i = "";
                $vals_i  = [];

                if ($mk_col_jd !== '' && $mk_id_in > 0) {
                    $kol_i[] = "`$mk_col_jd`";
                    $ph_i[]  = "?";
                    $types_i .= "i";
                    $vals_i[] = $mk_id_in;
                }
                if ($hari_col_jd !== '') {
                    $kol_i[] = "`$hari_col_jd`";
                    $ph_i[]  = "?";
                    $types_i .= "s";
                    $vals_i[] = $hari_in;
                }
                if ($jam_col_jd !== '') {
                    $kol_i[] = "`$jam_col_jd`";
                    $ph_i[]  = "?";
                    $types_i .= "s";
                    $vals_i[] = $jam_in;
                }
                if ($ruang_col_jd !== '' && $ruang_in !== '') {
                    $kol_i[] = "`$ruang_col_jd`";
                    $ph_i[]  = "?";
                    $types_i .= "s";
                    $vals_i[] = $ruang_in;
                }
                if ($dosen_col_jd !== '' && $dosen_in !== '') {
                    $kol_i[] = "`$dosen_col_jd`";
                    $ph_i[]  = "?";
                    $types_i .= "s";
                    $vals_i[] = $dosen_in;
                }
                if (in_array('kelas', $jd_cols, true) && $kelas_in !== '') {
                    $kol_i[] = "`kelas`";
                    $ph_i[]  = "?";
                    $types_i .= "s";
                    $vals_i[] = $kelas_in;
                }
                if (in_array('semester', $jd_cols, true)) {
                    $kol_i[] = "`semester`";
                    $ph_i[]  = "?";
                    $types_i .= "i";
                    $vals_i[] = $semester_in;
                }

                if (empty($kol_i)) {
                    $error = "Struktur kolom tabel 'jadwal' belum sesuai.";
                } else {
                    $stmt_i = $conn->prepare("INSERT INTO `jadwal` (" . implode(", ", $kol_i) . ") VALUES (" . implode(", ", $ph_i) . ")");
                    if ($stmt_i) {
                        $stmt_i->bind_param($types_i, ...$vals_i);
                        if ($stmt_i->execute()) {
                            $pesan = "Jadwal kuliah berhasil ditambahkan.";
                        } else {
                            $error = "Gagal menyimpan jadwal kuliah baru.";
                        }
                        $stmt_i->close();
                    } else {
                        $error = "Gagal menyiapkan query insert jadwal.";
                    }
                }
            }

            if ($pesan !== '' && $has_mk_tb && $mk_id_in > 0 && in_array('id', $mk_cols, true)) {
                $sets_m = [];
                $tp_m   = "";
                $vl_m   = [];
                if (in_array('hari', $mk_cols, true)) {
                    $sets_m[] = "`hari` = ?";
                    $tp_m    .= "s";
                    $vl_m[]   = $hari_in;
                }
                if (in_array('jam', $mk_cols, true)) {
                    $sets_m[] = "`jam` = ?";
                    $tp_m    .= "s";
                    $vl_m[]   = $jam_in;
                }
                if (in_array('ruang', $mk_cols, true) && $ruang_in !== '') {
                    $sets_m[] = "`ruang` = ?";
                    $tp_m    .= "s";
                    $vl_m[]   = $ruang_in;
                }
                $mk_dosen_col = in_array('dosen', $mk_cols, true) ? 'dosen' : (in_array('nama_dosen', $mk_cols, true) ? 'nama_dosen' : '');
                if ($mk_dosen_col !== '' && $dosen_in !== '') {
                    $sets_m[] = "`$mk_dosen_col` = ?";
                    $tp_m    .= "s";
                    $vl_m[]   = $dosen_in;
                }
                if (!empty($sets_m)) {
                    $tp_m  .= "i";
                    $vl_m[] = $mk_id_in;
                    $stmt_m = $conn->prepare("UPDATE `matakuliah` SET " . implode(", ", $sets_m) . " WHERE id = ? LIMIT 1");
                    if ($stmt_m) {
                        $stmt_m->bind_param($tp_m, ...$vl_m);
                        $stmt_m->execute();
                        $stmt_m->close();
                    }
                }
            }
        }
    }
}

$daftar_jadwal = [];
$sumber_jadwal = 'jadwal';

if ($has_jd_tb && !empty($jd_cols)) {
    $mk_col_jd = in_array('matakuliah_id', $jd_cols, true) ? 'matakuliah_id' : (in_array('mk_id', $jd_cols, true) ? 'mk_id' : '');
    $select_j = ["j.*"];
    $join_j   = "";
    if ($mk_col_jd !== '' && $has_mk_tb && in_array('id', $mk_cols, true)) {
        $select_j[] = "m.kode_mk, m.nama_mk, m.sks";
        $join_j     = " LEFT JOIN `matakuliah` m ON j.`$mk_col_jd` = m.id";
    }
    $order_j = in_array('id', $jd_cols, true) ? " ORDER BY j.id DESC" : "";
    $res_j = $conn->query("SELECT " . implode(", ", $select_j) . " FROM `jadwal` j" . $join_j . $order_j);
    if ($res_j) {
        while ($rj = $res_j->fetch_assoc()) {
            $daftar_jadwal[] = $rj;
        }
    }
}

if (empty($daftar_jadwal) && !empty($daftar_mk)) {
    $sumber_jadwal = 'matakuliah';
    foreach ($daftar_mk as $mk_item) {
        $h_val = trim((string) ($mk_item['hari'] ?? ''));
        $j_val = trim((string) ($mk_item['jam'] ?? ($mk_item['waktu'] ?? '')));
        $r_val = trim((string) ($mk_item['ruang'] ?? ($mk_item['ruangan'] ?? '')));
        $d_val = trim((string) ($mk_item['dosen'] ?? ($mk_item['nama_dosen'] ?? '')));
        if ($h_val !== '' || $j_val !== '' || $r_val !== '' || $d_val !== '') {
            $daftar_jadwal[] = $mk_item;
        }
    }
}

$mk_col_form  = in_array('matakuliah_id', $jd_cols, true) ? 'matakuliah_id' : (in_array('mk_id', $jd_cols, true) ? 'mk_id' : 'matakuliah_id');
$v_jid        = (int) ($edit_jd['id'] ?? 0);
$v_mk_id      = (int) ($edit_jd[$mk_col_form] ?? 0);
$v_hari       = (string) ($edit_jd['hari'] ?? '');
$v_jam        = (string) ($edit_jd['jam'] ?? ($edit_jd['waktu'] ?? ($edit_jd['jam_kuliah'] ?? '')));
$v_ruang      = (string) ($edit_jd['ruang'] ?? ($edit_jd['ruangan'] ?? ''));
$v_dosen      = strtoupper((string) ($edit_jd['dosen'] ?? ($edit_jd['nama_dosen'] ?? '')));
$v_kelas      = (string) ($edit_jd['kelas'] ?? '');
$v_semester   = (int) ($edit_jd['semester'] ?? 1);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Kuliah — SIAKAD STMIK PESAT NABIRE</title>
    <link rel="stylesheet" href="../../assets/style.css?v=5">
</head>
<body>

<div class="topbar">
    <a href="../../dashboard.php">&larr; Kembali ke Dashboard</a>
    <span>Jadwal Kuliah — <?= htmlspecialchars($nama) ?> (<?= htmlspecialchars(strtoupper($role)) ?>)</span>
</div>

<div class="bungkus">
    <div class="kotak">
        <div class="baris-judul">
            <h1><?= $edit_jd ? 'Edit Jadwal Kuliah' : 'Jadwal Kuliah' ?></h1>
            <span class="label-status">Ganjil 2026/2027</span>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="notif-ok"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="notif-err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($boleh_crud): ?>
            <form method="POST" autocomplete="off">
                <input type="hidden" name="aksi" value="simpan_jadwal">
                <input type="hidden" name="jadwal_id" value="<?= $v_jid ?>">

                <?php if (!empty($daftar_mk)): ?>
                    <div class="form-row">
                        <label for="matakuliah_id">Mata Kuliah</label>
                        <select id="matakuliah_id" name="matakuliah_id" required>
                            <option value="">-- Pilih Mata Kuliah --</option>
                            <?php foreach ($daftar_mk as $mk): ?>
                                <?php
                                $mid = (int) ($mk['id'] ?? 0);
                                $kd  = (string) ($mk['kode_mk'] ?? '');
                                $nm  = (string) ($mk['nama_mk'] ?? ($mk['nama_matakuliah'] ?? 'Mata Kuliah'));
                                ?>
                                <option value="<?= $mid ?>" <?= $v_mk_id === $mid ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(($kd !== '' ? $kd . ' - ' : '') . $nm) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="form-row">
                    <label for="hari">Hari</label>
                    <input type="text" id="hari" name="hari" value="<?= htmlspecialchars($v_hari) ?>" placeholder="Contoh: Senin" required>
                </div>

                <div class="form-row">
                    <label for="jam">Jam Kuliah</label>
                    <input type="text" id="jam" name="jam" value="<?= htmlspecialchars($v_jam) ?>" placeholder="Contoh: 08:00 - 10:30" required>
                </div>

                <div class="form-row">
                    <label for="ruang">Ruang Kuliah</label>
                    <input type="text" id="ruang" name="ruang" value="<?= htmlspecialchars($v_ruang) ?>" placeholder="Contoh: Lab Komputer 1">
                </div>

                <div class="form-row">
                    <label for="dosen_pilih">Dosen Pengampu</label>
                    <select id="dosen_pilih" name="dosen_pilih">
                        <option value="">-- Pilih Dosen Pengampu --</option>
                        <?php foreach ($opsi_dosen as $od): ?>
                            <option value="<?= htmlspecialchars($od) ?>" <?= $v_dosen === $od ? 'selected' : '' ?>>
                                <?= htmlspecialchars($od) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <label for="dosen_manual">Atau Ketik Nama Dosen Baru (Opsional)</label>
                    <input type="text" id="dosen_manual" name="dosen_manual" value="<?= ($v_dosen !== '' && !in_array($v_dosen, $opsi_dosen, true)) ? htmlspecialchars($v_dosen) : '' ?>" placeholder="Contoh: GUNAWAN PRAYITNO, M.KOM">
                </div>

                <div class="form-row">
                    <label for="kelas">Kelas (Opsional)</label>
                    <input type="text" id="kelas" name="kelas" value="<?= htmlspecialchars($v_kelas) ?>" placeholder="Contoh: TI-3A">
                </div>

                <div class="form-row">
                    <label for="semester">Semester</label>
                    <input type="number" id="semester" name="semester" min="1" max="14" value="<?= $v_semester ?>">
                </div>

                <div class="bar-tombol" style="margin-top:0;">
                    <button type="submit"><?= $edit_jd ? 'Update Jadwal' : 'Simpan Jadwal' ?></button>
                    <?php if ($edit_jd): ?>
                        <a href="jadwal.php" class="tombol-kuning">Batal Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        <?php endif; ?>

        <h2 style="margin-top:22px; color:#1e3a8a;">Daftar Jadwal Kuliah</h2>
        <?php if (!empty($daftar_jadwal)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Mata Kuliah</th>
                        <th>Hari</th>
                        <th>Jam</th>
                        <th>Ruang</th>
                        <th>Dosen</th>
                        <?php if ($boleh_crud && $sumber_jadwal === 'jadwal' && in_array('id', $jd_cols, true)): ?>
                            <th>Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_jadwal as $jd): ?>
                        <?php
                        $jid_row  = (int) ($jd['id'] ?? 0);
                        $mk_teks  = (string) (($jd['kode_mk'] ?? '') !== '' ? ($jd['kode_mk'] . ' - ' . ($jd['nama_mk'] ?? '')) : ($jd['nama_mk'] ?? ($jd['nama_matakuliah'] ?? 'Mata Kuliah')));
                        $hari_teks = (string) ($jd['hari'] ?? '-');
                        $jam_teks  = (string) ($jd['jam'] ?? ($jd['waktu'] ?? ($jd['jam_kuliah'] ?? '-')));
                        $ruang_teks = (string) ($jd['ruang'] ?? ($jd['ruangan'] ?? '-'));
                        $dosen_teks = (string) ($jd['dosen'] ?? ($jd['nama_dosen'] ?? '-'));
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($mk_teks) ?></td>
                            <td><?= htmlspecialchars($hari_teks) ?></td>
                            <td><?= htmlspecialchars($jam_teks) ?></td>
                            <td><?= htmlspecialchars($ruang_teks) ?></td>
                            <td><?= htmlspecialchars($dosen_teks) ?></td>
                            <?php if ($boleh_crud && $sumber_jadwal === 'jadwal' && in_array('id', $jd_cols, true)): ?>
                                <td>
                                    <div class="aksi-krs">
                                        <a href="jadwal.php?edit_id=<?= $jid_row ?>" class="tombol-biru">Edit</a>
                                        <form method="POST" onsubmit="return confirm('Hapus jadwal kuliah ini?');" style="display:inline;">
                                            <input type="hidden" name="aksi" value="hapus_jadwal">
                                            <input type="hidden" name="hapus_id" value="<?= $jid_row ?>">
                                            <button type="submit" class="btn-tolak">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="kartu-item">
                Belum ada data jadwal kuliah pada tabel <code>jadwal</code> atau <code>matakuliah</code>.
            </div>
        <?php endif; ?>

        <div class="bar-tombol">
            <a href="krs.php" class="tombol-biru">Pengisian KRS</a>
            <a href="presensi.php" class="tombol-biru">Presensi Kuliah</a>
            <a href="../../dashboard.php" class="tombol-kuning">Kembali ke Dashboard</a>
        </div>
    </div>
</div>

</body>
</html>