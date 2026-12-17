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

$boleh_crud_penuh = in_array($role, ['admin', 'dosen', 'kaprodi'], true);
$is_staf_akademik = in_array($role, ['admin', 'dosen', 'kaprodi', 'administrasi', 'baak', 'staf'], true);

$pesan = '';
$error = '';

$mk_cols = [];
$cek_mk = $conn->query("SHOW TABLES LIKE 'matakuliah'");
if ($cek_mk && $cek_mk->num_rows > 0) {
    $res_mk_cols = $conn->query("SHOW COLUMNS FROM matakuliah");
    if ($res_mk_cols) {
        while ($mc = $res_mk_cols->fetch_assoc()) {
            $mk_cols[] = $mc['Field'];
        }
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

$u_cols = [];
$res_uc = $conn->query("SHOW COLUMNS FROM users");
if ($res_uc) {
    while ($uc = $res_uc->fetch_assoc()) {
        $u_cols[] = $uc['Field'];
    }
}

$daftar_mhs = [];
if ($is_staf_akademik && in_array('id', $u_cols, true)) {
    $res_mhs = $conn->query("SELECT id, username, nama_lengkap FROM users WHERE role = 'mahasiswa' ORDER BY nama_lengkap ASC");
    if ($res_mhs) {
        while ($rm = $res_mhs->fetch_assoc()) {
            $daftar_mhs[] = $rm;
        }
    }
}

$has_presensi_tb = false;
$p_cols = [];
$cek_p = $conn->query("SHOW TABLES LIKE 'presensi'");
if ($cek_p && $cek_p->num_rows > 0) {
    $has_presensi_tb = true;
    $res_pc = $conn->query("SHOW COLUMNS FROM presensi");
    if ($res_pc) {
        while ($pc = $res_pc->fetch_assoc()) {
            $p_cols[] = $pc['Field'];
        }
    }
}

$edit_presensi = null;
if ($boleh_crud_penuh && $has_presensi_tb && in_array('id', $p_cols, true) && isset($_GET['edit_id']) && (int) $_GET['edit_id'] > 0) {
    $epid = (int) $_GET['edit_id'];
    $stmt_ep = $conn->prepare("SELECT * FROM presensi WHERE id = ? LIMIT 1");
    if ($stmt_ep) {
        $stmt_ep->bind_param("i", $epid);
        $stmt_ep->execute();
        $edit_presensi = $stmt_ep->get_result()->fetch_assoc() ?: null;
        $stmt_ep->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $has_presensi_tb && !empty($p_cols)) {
    $aksi = trim((string) ($_POST['aksi'] ?? 'catat_presensi'));

    if ($aksi === 'hapus_presensi' && $boleh_crud_penuh && in_array('id', $p_cols, true)) {
        $hapus_id = (int) ($_POST['hapus_id'] ?? 0);
        if ($hapus_id <= 0) {
            $error = "ID presensi yang akan dihapus tidak valid.";
        } else {
            $stmt_dp = $conn->prepare("DELETE FROM presensi WHERE id = ? LIMIT 1");
            if ($stmt_dp) {
                $stmt_dp->bind_param("i", $hapus_id);
                if ($stmt_dp->execute() && $stmt_dp->affected_rows > 0) {
                    $pesan = "Data presensi ID #$hapus_id berhasil dihapus.";
                    if ($edit_presensi && (int) ($edit_presensi['id'] ?? 0) === $hapus_id) {
                        $edit_presensi = null;
                    }
                } else {
                    $error = "Data presensi tidak ditemukan atau gagal dihapus.";
                }
                $stmt_dp->close();
            } else {
                $error = "Gagal menyiapkan query hapus presensi.";
            }
        }
    } elseif ($aksi === 'catat_presensi') {
        $presensi_id = $boleh_crud_penuh ? (int) ($_POST['presensi_id'] ?? 0) : 0;
        $target_uid  = ($is_staf_akademik && !empty($_POST['mahasiswa_id'])) ? (int) $_POST['mahasiswa_id'] : $uid;
        $mk_id_pilih = (int) ($_POST['matakuliah_id'] ?? 0);
        $pertemuan   = (int) ($_POST['pertemuan'] ?? 1);
        $status_hdr  = trim((string) ($_POST['status_kehadiran'] ?? 'Hadir'));
        $tanggal_in  = trim((string) ($_POST['tanggal'] ?? date('Y-m-d')));
        $keterangan  = trim((string) ($_POST['keterangan'] ?? ''));

        $allowed_status = ['Hadir', 'Izin', 'Sakit', 'Alpa'];
        if (!in_array($status_hdr, $allowed_status, true)) {
            $status_hdr = 'Hadir';
        }
        if ($pertemuan < 1) {
            $pertemuan = 1;
        }
        if ($tanggal_in === '') {
            $tanggal_in = date('Y-m-d');
        }

        if ($mk_id_pilih <= 0) {
            $error = "Pilih mata kuliah terlebih dahulu.";
        } else {
            $mhs_col = in_array('mahasiswa_id', $p_cols, true) ? 'mahasiswa_id' : (in_array('user_id', $p_cols, true) ? 'user_id' : '');
            $mk_col  = in_array('matakuliah_id', $p_cols, true) ? 'matakuliah_id' : (in_array('mk_id', $p_cols, true) ? 'mk_id' : '');
            $st_col  = in_array('status', $p_cols, true) ? 'status' : (in_array('status_kehadiran', $p_cols, true) ? 'status_kehadiran' : (in_array('kehadiran', $p_cols, true) ? 'kehadiran' : ''));

            if ($mhs_col === '' || $mk_col === '' || $st_col === '') {
                $error = "Struktur kolom pada tabel 'presensi' belum sesuai.";
            } else {
                $target_nim = $id_num;
                if ($target_uid !== $uid) {
                    $stmt_tn = $conn->prepare("SELECT username FROM users WHERE id = ? LIMIT 1");
                    if ($stmt_tn) {
                        $stmt_tn->bind_param("i", $target_uid);
                        $stmt_tn->execute();
                        $rtn = $stmt_tn->get_result()->fetch_assoc();
                        if ($rtn && !empty($rtn['username'])) {
                            $target_nim = (string) $rtn['username'];
                        }
                        $stmt_tn->close();
                    }
                }

                if ($presensi_id > 0 && $boleh_crud_penuh && in_array('id', $p_cols, true)) {
                    $sets = ["`$mhs_col` = ?", "`$mk_col` = ?", "`$st_col` = ?"];
                    $types_u = "iis";
                    $params_u = [$target_uid, $mk_id_pilih, $status_hdr];

                    if (in_array('nim', $p_cols, true) && $target_nim !== '') {
                        $sets[] = "`nim` = ?";
                        $types_u .= "s";
                        $params_u[] = $target_nim;
                    }
                    if (in_array('pertemuan', $p_cols, true)) {
                        $sets[] = "`pertemuan` = ?";
                        $types_u .= "i";
                        $params_u[] = $pertemuan;
                    }
                    if (in_array('tanggal', $p_cols, true)) {
                        $sets[] = "`tanggal` = ?";
                        $types_u .= "s";
                        $params_u[] = $tanggal_in;
                    }
                    if (in_array('keterangan', $p_cols, true)) {
                        $sets[] = "`keterangan` = ?";
                        $types_u .= "s";
                        $params_u[] = $keterangan;
                    }

                    $types_u .= "i";
                    $params_u[] = $presensi_id;

                    $stmt_up = $conn->prepare("UPDATE presensi SET " . implode(", ", $sets) . " WHERE id = ? LIMIT 1");
                    if ($stmt_up) {
                        $stmt_up->bind_param($types_u, ...$params_u);
                        if ($stmt_up->execute()) {
                            $pesan = "Presensi ID #$presensi_id berhasil diperbarui.";
                            $edit_presensi = null;
                        } else {
                            $error = "Gagal memperbarui data presensi.";
                        }
                        $stmt_up->close();
                    } else {
                        $error = "Gagal menyiapkan query update presensi.";
                    }
                } else {
                    $kol_ins = ["`$mhs_col`", "`$mk_col`", "`$st_col`"];
                    $ph_ins  = ["?", "?", "?"];
                    $types_i = "iis";
                    $vals_i  = [$target_uid, $mk_id_pilih, $status_hdr];

                    if (in_array('nim', $p_cols, true) && $target_nim !== '') {
                        $kol_ins[] = "`nim`";
                        $ph_ins[]  = "?";
                        $types_i  .= "s";
                        $vals_i[]  = $target_nim;
                    }
                    if (in_array('pertemuan', $p_cols, true)) {
                        $kol_ins[] = "`pertemuan`";
                        $ph_ins[]  = "?";
                        $types_i  .= "i";
                        $vals_i[]  = $pertemuan;
                    }
                    if (in_array('tanggal', $p_cols, true)) {
                        $kol_ins[] = "`tanggal`";
                        $ph_ins[]  = "?";
                        $types_i  .= "s";
                        $vals_i[]  = $tanggal_in;
                    }
                    if (in_array('keterangan', $p_cols, true) && $keterangan !== '') {
                        $kol_ins[] = "`keterangan`";
                        $ph_ins[]  = "?";
                        $types_i  .= "s";
                        $vals_i[]  = $keterangan;
                    }

                    $stmt_ins = $conn->prepare("INSERT INTO presensi (" . implode(", ", $kol_ins) . ") VALUES (" . implode(", ", $ph_ins) . ")");
                    if ($stmt_ins) {
                        $stmt_ins->bind_param($types_i, ...$vals_i);
                        if ($stmt_ins->execute()) {
                            $pesan = "Presensi pertemuan ke-$pertemuan ($status_hdr) berhasil dicatat.";
                        } else {
                            $error = "Gagal menyimpan data presensi.";
                        }
                        $stmt_ins->close();
                    } else {
                        $error = "Gagal menyiapkan query presensi.";
                    }
                }
            }
        }
    }
}

$filter_mhs_id = isset($_GET['mahasiswa_id']) ? (int) $_GET['mahasiswa_id'] : 0;

$riwayat_presensi = [];
if ($has_presensi_tb && !empty($p_cols)) {
    $mhs_col = in_array('mahasiswa_id', $p_cols, true) ? 'mahasiswa_id' : (in_array('user_id', $p_cols, true) ? 'user_id' : '');
    $mk_col  = in_array('matakuliah_id', $p_cols, true) ? 'matakuliah_id' : (in_array('mk_id', $p_cols, true) ? 'mk_id' : '');

    $select_p = ["p.*"];
    $join_p   = [];

    if (!empty($u_cols) && in_array('id', $u_cols, true)) {
        if ($mhs_col !== '') {
            $select_p[] = "u.nama_lengkap AS nama_mhs, u.username AS nim_user";
            $join_p[]   = " LEFT JOIN users u ON p.`$mhs_col` = u.id";
        } elseif (in_array('nim', $p_cols, true) && in_array('username', $u_cols, true)) {
            $select_p[] = "u.nama_lengkap AS nama_mhs, u.username AS nim_user";
            $join_p[]   = " LEFT JOIN users u ON p.`nim` = u.username";
        }
    }

    if ($mk_col !== '' && !empty($mk_cols) && in_array('id', $mk_cols, true)) {
        $select_p[] = "m.kode_mk, m.nama_mk";
        $join_p[]   = " LEFT JOIN matakuliah m ON p.`$mk_col` = m.id";
    }

    $where_p = [];
    if (!$is_staf_akademik) {
        $mhs_conds = [];
        if ($mhs_col !== '') $mhs_conds[] = "p.`$mhs_col` = $uid";
        if (in_array('nim', $p_cols, true) && $id_num !== '') {
            $mhs_conds[] = "p.`nim` = '" . $conn->real_escape_string($id_num) . "'";
        }
        if (!empty($mhs_conds)) {
            $where_p[] = "(" . implode(" OR ", $mhs_conds) . ")";
        }
    } elseif ($filter_mhs_id > 0 && $mhs_col !== '') {
        $where_p[] = "p.`$mhs_col` = $filter_mhs_id";
    }

    $where_sql = !empty($where_p) ? " WHERE " . implode(" AND ", $where_p) : "";
    $order_sql = in_array('id', $p_cols, true) ? " ORDER BY p.id DESC" : "";

    $sql_p = "SELECT " . implode(", ", $select_p) . " FROM presensi p" . implode("", $join_p) . $where_sql . $order_sql;
    $res_p = $conn->query($sql_p);
    if ($res_p) {
        while ($rp = $res_p->fetch_assoc()) {
            $riwayat_presensi[] = $rp;
        }
    }
}

$mhs_col_p = in_array('mahasiswa_id', $p_cols, true) ? 'mahasiswa_id' : (in_array('user_id', $p_cols, true) ? 'user_id' : 'mahasiswa_id');
$mk_col_p  = in_array('matakuliah_id', $p_cols, true) ? 'matakuliah_id' : (in_array('mk_id', $p_cols, true) ? 'mk_id' : 'matakuliah_id');
$st_col_p  = in_array('status', $p_cols, true) ? 'status' : (in_array('status_kehadiran', $p_cols, true) ? 'status_kehadiran' : (in_array('kehadiran', $p_cols, true) ? 'kehadiran' : 'status'));
$sel_mhs_p = (int) ($edit_presensi[$mhs_col_p] ?? $uid);
$sel_mk_p  = (int) ($edit_presensi[$mk_col_p] ?? 0);
$sel_pert  = (int) ($edit_presensi['pertemuan'] ?? 1);
$sel_st_p  = (string) ($edit_presensi[$st_col_p] ?? 'Hadir');
$sel_tgl_p = (string) ($edit_presensi['tanggal'] ?? date('Y-m-d'));
$sel_ket_p = (string) ($edit_presensi['keterangan'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD Presensi Kuliah — SIAKAD STMIK PESAT NABIRE</title>
    <link rel="stylesheet" href="../../assets/style.css?v=5">
</head>
<body>

<div class="topbar">
    <a href="../../dashboard.php">&larr; Kembali ke Dashboard</a>
    <span>Presensi Kuliah — <?= htmlspecialchars($nama) ?> (<?= htmlspecialchars(strtoupper($role)) ?>)</span>
</div>

<div class="bungkus">
    <div class="kotak">
        <div class="baris-judul">
            <h1><?= $edit_presensi ? 'Edit Presensi Kuliah' : 'Presensi Kuliah' ?></h1>
            <span class="label-status">Ganjil 2026/2027</span>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="notif-ok"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="notif-err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($is_staf_akademik && !empty($daftar_mhs)): ?>
            <form method="GET" style="margin-bottom:16px;">
                <div class="form-row">
                    <label for="filter_mhs">Filter Data Presensi Mahasiswa</label>
                    <select id="filter_mhs" name="mahasiswa_id" onchange="this.form.submit()">
                        <option value="0">-- Semua Mahasiswa --</option>
                        <?php foreach ($daftar_mhs as $dm): ?>
                            <?php $dmid = (int) ($dm['id'] ?? 0); ?>
                            <option value="<?= $dmid ?>" <?= $filter_mhs_id === $dmid ? 'selected' : '' ?>>
                                <?= htmlspecialchars(($dm['username'] ?? '') . ' - ' . strtoupper((string) ($dm['nama_lengkap'] ?? 'Mahasiswa'))) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        <?php endif; ?>

        <?php if (!empty($daftar_mk) && $has_presensi_tb): ?>
            <form method="POST">
                <input type="hidden" name="aksi" value="catat_presensi">
                <input type="hidden" name="presensi_id" value="<?= (int) ($edit_presensi['id'] ?? 0) ?>">

                <?php if ($is_staf_akademik && !empty($daftar_mhs)): ?>
                    <div class="form-row">
                        <label for="mahasiswa_id_in">Mahasiswa</label>
                        <select id="mahasiswa_id_in" name="mahasiswa_id">
                            <option value="<?= $uid ?>" <?= $sel_mhs_p === $uid ? 'selected' : '' ?>>Diri Sendiri (<?= htmlspecialchars($nama) ?>)</option>
                            <?php foreach ($daftar_mhs as $dm): ?>
                                <?php $dm_opt = (int) ($dm['id'] ?? 0); ?>
                                <option value="<?= $dm_opt ?>" <?= $sel_mhs_p === $dm_opt ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(($dm['username'] ?? '') . ' - ' . strtoupper((string) ($dm['nama_lengkap'] ?? 'Mahasiswa'))) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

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
                            <option value="<?= $mid ?>" <?= $sel_mk_p === $mid ? 'selected' : '' ?>>
                                <?= htmlspecialchars(($kd !== '' ? $kd . ' - ' : '') . $nm) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <label for="pertemuan">Pertemuan Ke-</label>
                    <input type="number" id="pertemuan" name="pertemuan" min="1" max="16" value="<?= $sel_pert ?>" required>
                </div>

                <div class="form-row">
                    <label for="tanggal">Tanggal</label>
                    <input type="date" id="tanggal" name="tanggal" value="<?= htmlspecialchars($sel_tgl_p) ?>" required>
                </div>

                <div class="form-row">
                    <label for="status_kehadiran">Status Kehadiran</label>
                    <select id="status_kehadiran" name="status_kehadiran" required>
                        <?php foreach (['Hadir', 'Izin', 'Sakit', 'Alpa'] as $st_opt): ?>
                            <option value="<?= $st_opt ?>" <?= $sel_st_p === $st_opt ? 'selected' : '' ?>><?= $st_opt ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <label for="keterangan">Keterangan (Opsional)</label>
                    <input type="text" id="keterangan" name="keterangan" value="<?= htmlspecialchars($sel_ket_p) ?>" placeholder="Contoh: Perkuliahan tatap muka / izin">
                </div>

                <div class="bar-tombol" style="margin-top:0;">
                    <button type="submit"><?= $edit_presensi ? 'Update Presensi' : 'Simpan Presensi' ?></button>
                    <?php if ($edit_presensi): ?>
                        <a href="presensi.php" class="tombol-kuning">Batal Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        <?php endif; ?>

        <h2 style="margin-top:22px; color:#1e3a8a;">Riwayat &amp; Data Presensi</h2>
        <?php if (!empty($riwayat_presensi)): ?>
            <table>
                <thead>
                    <tr>
                        <th>NIM</th>
                        <th>Mahasiswa</th>
                        <th>Mata Kuliah</th>
                        <th>Pertemuan</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                        <?php if ($boleh_crud_penuh && in_array('id', $p_cols, true)): ?>
                            <th>Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($riwayat_presensi as $p): ?>
                        <?php
                        $pid_val   = (int) ($p['id'] ?? 0);
                        $nim_val   = (string) ($p['nim'] ?? ($p['nim_user'] ?? ($id_num !== '' ? $id_num : '-')));
                        $mhs_val   = strtoupper((string) ($p['nama_mhs'] ?? ($role === 'mahasiswa' ? $nama : ($p['mahasiswa_id'] ?? ($p['user_id'] ?? '-')))));
                        $mk_label  = (string) (($p['kode_mk'] ?? '') !== '' ? ($p['kode_mk'] . ' - ' . ($p['nama_mk'] ?? '')) : ($p['nama_mk'] ?? ($p['matakuliah_id'] ?? ($p['mk_id'] ?? '-'))));
                        $pert_val  = (string) ($p['pertemuan'] ?? '-');
                        $tgl_val   = (string) ($p['tanggal'] ?? ($p['created_at'] ?? '-'));
                        $st_val    = (string) ($p['status'] ?? ($p['status_kehadiran'] ?? ($p['kehadiran'] ?? '-')));
                        $ket_val   = (string) ($p['keterangan'] ?? '-');
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($nim_val) ?></td>
                            <td><?= htmlspecialchars($mhs_val) ?></td>
                            <td><?= htmlspecialchars($mk_label) ?></td>
                            <td><?= htmlspecialchars($pert_val) ?></td>
                            <td><?= htmlspecialchars($tgl_val) ?></td>
                            <td><?= htmlspecialchars($st_val) ?></td>
                            <td><?= htmlspecialchars($ket_val) ?></td>
                            <?php if ($boleh_crud_penuh && in_array('id', $p_cols, true)): ?>
                                <td>
                                    <div class="aksi-krs">
                                        <a href="presensi.php?edit_id=<?= $pid_val ?>" class="tombol-biru">Edit</a>
                                        <form method="POST" onsubmit="return confirm('Hapus data presensi ini?');" style="display:inline;">
                                            <input type="hidden" name="aksi" value="hapus_presensi">
                                            <input type="hidden" name="hapus_id" value="<?= $pid_val ?>">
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
                Belum ada riwayat presensi tercatat.
            </div>
        <?php endif; ?>

        <div class="bar-tombol">
            <a href="jadwal.php" class="tombol-biru">Jadwal Kuliah</a>
            <a href="kartu_ujian.php" class="tombol-biru">Cetak Kartu Ujian</a>
            <a href="../../dashboard.php" class="tombol-kuning">Kembali ke Dashboard</a>
        </div>
    </div>
</div>

</body>
</html>