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

$boleh_kelola = in_array($role, ['admin', 'dosen', 'kaprodi'], true);
$pesan = '';
$error = '';

$has_nilai_tb = false;
$n_cols = [];
$cek_n = $conn->query("SHOW TABLES LIKE 'nilai'");
if ($cek_n && $cek_n->num_rows > 0) {
    $has_nilai_tb = true;
    $res_nc = $conn->query("SHOW COLUMNS FROM nilai");
    if ($res_nc) {
        while ($nc = $res_nc->fetch_assoc()) {
            $n_cols[] = $nc['Field'];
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

$daftar_mhs = [];
if ($has_users_tb && in_array('id', $u_cols, true) && in_array('role', $u_cols, true)) {
    $res_mhs = $conn->query("SELECT id, username, nama_lengkap FROM users WHERE role = 'mahasiswa' ORDER BY nama_lengkap ASC");
    if ($res_mhs) {
        while ($rm = $res_mhs->fetch_assoc()) {
            $daftar_mhs[] = $rm;
        }
    }
}

$daftar_mk = [];
if ($has_mk_tb && !empty($mk_cols)) {
    $order_mk = in_array('kode_mk', $mk_cols, true) ? " ORDER BY kode_mk ASC" : (in_array('id', $mk_cols, true) ? " ORDER BY id ASC" : "");
    $res_mk = $conn->query("SELECT * FROM matakuliah" . $order_mk);
    if ($res_mk) {
        while ($mm = $res_mk->fetch_assoc()) {
            $daftar_mk[] = $mm;
        }
    }
}

function hitung_grade_otomatis(float $angka): string
{
    if ($angka >= 85) return 'A';
    if ($angka >= 80) return 'B+';
    if ($angka >= 75) return 'B';
    if ($angka >= 70) return 'C+';
    if ($angka >= 65) return 'C';
    if ($angka >= 55) return 'D';
    return 'E';
}

$edit_data = null;
if ($boleh_kelola && $has_nilai_tb && in_array('id', $n_cols, true) && isset($_GET['edit_id']) && (int) $_GET['edit_id'] > 0) {
    $eid = (int) $_GET['edit_id'];
    $stmt_ed = $conn->prepare("SELECT * FROM nilai WHERE id = ? LIMIT 1");
    if ($stmt_ed) {
        $stmt_ed->bind_param("i", $eid);
        $stmt_ed->execute();
        $edit_data = $stmt_ed->get_result()->fetch_assoc() ?: null;
        $stmt_ed->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $boleh_kelola && $has_nilai_tb && !empty($n_cols)) {
    $aksi = trim((string) ($_POST['aksi'] ?? 'simpan_nilai'));

    if ($aksi === 'hapus_nilai' && in_array('id', $n_cols, true)) {
        $hapus_id = (int) ($_POST['hapus_id'] ?? 0);
        if ($hapus_id <= 0) {
            $error = "ID nilai yang akan dihapus tidak valid.";
        } else {
            $stmt_dn = $conn->prepare("DELETE FROM nilai WHERE id = ? LIMIT 1");
            if ($stmt_dn) {
                $stmt_dn->bind_param("i", $hapus_id);
                if ($stmt_dn->execute() && $stmt_dn->affected_rows > 0) {
                    $pesan = "Data nilai ID #$hapus_id berhasil dihapus.";
                    if ($edit_data && (int) ($edit_data['id'] ?? 0) === $hapus_id) {
                        $edit_data = null;
                    }
                } else {
                    $error = "Data nilai tidak ditemukan atau gagal dihapus.";
                }
                $stmt_dn->close();
            } else {
                $error = "Gagal menyiapkan query hapus nilai.";
            }
        }
    } else {
        $nilai_id_in = (int) ($_POST['nilai_id'] ?? 0);
        $mhs_id_in   = (int) ($_POST['mahasiswa_id'] ?? 0);
        $mk_id_in    = (int) ($_POST['matakuliah_id'] ?? 0);
        $angka_raw   = trim((string) ($_POST['nilai_angka'] ?? ''));
        $grade_raw   = strtoupper(trim((string) ($_POST['grade'] ?? '')));

        $allowed_grades = ['A', 'B+', 'B', 'C+', 'C', 'D', 'E'];

        if ($mhs_id_in <= 0 || $mk_id_in <= 0) {
            $error = "Pilih mahasiswa dan mata kuliah terlebih dahulu.";
        } elseif ($angka_raw === '' || !is_numeric($angka_raw)) {
            $error = "Nilai angka wajib diisi berupa angka (0 - 100).";
        } else {
            $angka_val = (float) $angka_raw;
            if ($angka_val < 0 || $angka_val > 100) {
                $error = "Nilai angka harus berada pada rentang 0 sampai 100.";
            } else {
                $grade_val = ($grade_raw === '' || !in_array($grade_raw, $allowed_grades, true))
                    ? hitung_grade_otomatis($angka_val)
                    : $grade_raw;

                $mhs_col   = in_array('mahasiswa_id', $n_cols, true) ? 'mahasiswa_id' : (in_array('user_id', $n_cols, true) ? 'user_id' : '');
                $mk_col    = in_array('matakuliah_id', $n_cols, true) ? 'matakuliah_id' : (in_array('mk_id', $n_cols, true) ? 'mk_id' : '');
                $angka_col = in_array('nilai_angka', $n_cols, true) ? 'nilai_angka' : '';
                $grade_col = in_array('grade', $n_cols, true) ? 'grade' : (in_array('nilai_huruf', $n_cols, true) ? 'nilai_huruf' : (in_array('huruf', $n_cols, true) ? 'huruf' : ''));

                if ($mhs_col === '' || $mk_col === '' || ($angka_col === '' && $grade_col === '')) {
                    $error = "Struktur kolom tabel 'nilai' belum sesuai untuk menyimpan nilai.";
                } else {
                    $nim_mhs = '';
                    foreach ($daftar_mhs as $dm) {
                        if ((int) ($dm['id'] ?? 0) === $mhs_id_in) {
                            $nim_mhs = (string) ($dm['username'] ?? '');
                            break;
                        }
                    }

                    $target_row_id = $nilai_id_in;
                    if ($target_row_id <= 0 && in_array('id', $n_cols, true)) {
                        $cek_ada = $conn->prepare("SELECT id FROM nilai WHERE `$mhs_col` = ? AND `$mk_col` = ? LIMIT 1");
                        if ($cek_ada) {
                            $cek_ada->bind_param("ii", $mhs_id_in, $mk_id_in);
                            $cek_ada->execute();
                            $r_ada = $cek_ada->get_result()->fetch_assoc();
                            if ($r_ada) {
                                $target_row_id = (int) $r_ada['id'];
                            }
                            $cek_ada->close();
                        }
                    }

                    if ($target_row_id > 0 && in_array('id', $n_cols, true)) {
                        $sets = ["`$mhs_col` = ?", "`$mk_col` = ?"];
                        $types_u = "ii";
                        $params_u = [$mhs_id_in, $mk_id_in];

                        if ($angka_col !== '') {
                            $sets[] = "`$angka_col` = ?";
                            $types_u .= "d";
                            $params_u[] = $angka_val;
                        }
                        if ($grade_col !== '') {
                            $sets[] = "`$grade_col` = ?";
                            $types_u .= "s";
                            $params_u[] = $grade_val;
                        }
                        if (in_array('nim', $n_cols, true) && $nim_mhs !== '') {
                            $sets[] = "`nim` = ?";
                            $types_u .= "s";
                            $params_u[] = $nim_mhs;
                        }

                        $types_u .= "i";
                        $params_u[] = $target_row_id;

                        $stmt_u = $conn->prepare("UPDATE nilai SET " . implode(", ", $sets) . " WHERE id = ? LIMIT 1");
                        if ($stmt_u) {
                            $stmt_u->bind_param($types_u, ...$params_u);
                            if ($stmt_u->execute()) {
                                $pesan = "Nilai ID #$target_row_id berhasil diperbarui (" . number_format($angka_val, 2) . " / $grade_val).";
                                $edit_data = null;
                            } else {
                                $error = "Gagal memperbarui nilai.";
                            }
                            $stmt_u->close();
                        } else {
                            $error = "Gagal menyiapkan query update nilai.";
                        }
                    } else {
                        $kol_i = ["`$mhs_col`", "`$mk_col`"];
                        $ph_i  = ["?", "?"];
                        $types_i = "ii";
                        $vals_i  = [$mhs_id_in, $mk_id_in];

                        if (in_array('nim', $n_cols, true) && $nim_mhs !== '') {
                            $kol_i[] = "`nim`";
                            $ph_i[]  = "?";
                            $types_i .= "s";
                            $vals_i[] = $nim_mhs;
                        }
                        if ($angka_col !== '') {
                            $kol_i[] = "`$angka_col`";
                            $ph_i[]  = "?";
                            $types_i .= "d";
                            $vals_i[] = $angka_val;
                        }
                        if ($grade_col !== '') {
                            $kol_i[] = "`$grade_col`";
                            $ph_i[]  = "?";
                            $types_i .= "s";
                            $vals_i[] = $grade_val;
                        }

                        $stmt_i = $conn->prepare("INSERT INTO nilai (" . implode(", ", $kol_i) . ") VALUES (" . implode(", ", $ph_i) . ")");
                        if ($stmt_i) {
                            $stmt_i->bind_param($types_i, ...$vals_i);
                            if ($stmt_i->execute()) {
                                $pesan = "Nilai berhasil disimpan (" . number_format($angka_val, 2) . " / $grade_val).";
                            } else {
                                $error = "Gagal menyimpan nilai baru.";
                            }
                            $stmt_i->close();
                        } else {
                            $error = "Gagal menyiapkan query insert nilai.";
                        }
                    }
                }
            }
        }
    }
}

$filter_mhs = isset($_GET['filter_mhs']) ? (int) $_GET['filter_mhs'] : 0;
$filter_mk  = isset($_GET['filter_mk']) ? (int) $_GET['filter_mk'] : 0;

$riwayat_nilai = [];
if ($has_nilai_tb && !empty($n_cols)) {
    $mhs_col = in_array('mahasiswa_id', $n_cols, true) ? 'mahasiswa_id' : (in_array('user_id', $n_cols, true) ? 'user_id' : '');
    $mk_col  = in_array('matakuliah_id', $n_cols, true) ? 'matakuliah_id' : (in_array('mk_id', $n_cols, true) ? 'mk_id' : '');

    $select_p = ["n.*"];
    $join_p   = [];

    if ($has_users_tb && $mhs_col !== '' && in_array('id', $u_cols, true)) {
        $select_p[] = "u.nama_lengkap AS nama_mhs, u.username AS nim_user";
        $join_p[]   = " LEFT JOIN users u ON n.`$mhs_col` = u.id";
    }

    if ($has_mk_tb && $mk_col !== '' && in_array('id', $mk_cols, true)) {
        $select_p[] = "m.kode_mk, m.nama_mk, m.sks";
        $join_p[]   = " LEFT JOIN matakuliah m ON n.`$mk_col` = m.id";
    }

    $where_list = [];
    if (!$boleh_kelola) {
        $conds = [];
        if ($mhs_col !== '') $conds[] = "n.`$mhs_col` = $uid";
        if (in_array('nim', $n_cols, true) && $id_num !== '') {
            $conds[] = "n.`nim` = '" . $conn->real_escape_string($id_num) . "'";
        }
        if (!empty($conds)) {
            $where_list[] = "(" . implode(" OR ", $conds) . ")";
        }
    } else {
        if ($filter_mhs > 0 && $mhs_col !== '') {
            $where_list[] = "n.`$mhs_col` = $filter_mhs";
        }
        if ($filter_mk > 0 && $mk_col !== '') {
            $where_list[] = "n.`$mk_col` = $filter_mk";
        }
    }

    $where_sql = !empty($where_list) ? " WHERE " . implode(" AND ", $where_list) : "";
    $order_sql = in_array('id', $n_cols, true) ? " ORDER BY n.id DESC" : "";

    $res_rn = $conn->query("SELECT " . implode(", ", $select_p) . " FROM nilai n" . implode("", $join_p) . $where_sql . $order_sql);
    if ($res_rn) {
        while ($rr = $res_rn->fetch_assoc()) {
            $na_raw = (isset($rr['nilai_angka']) && is_numeric($rr['nilai_angka'])) ? number_format((float) $rr['nilai_angka'], 2) : '-';
            $gr_raw = strtoupper(trim((string) ($rr['grade'] ?? ($rr['nilai_huruf'] ?? ($rr['huruf'] ?? '-')))));
            $rr['_id']     = (int) ($rr['id'] ?? 0);
            $rr['_nim']    = (string) ($rr['nim'] ?? ($rr['nim_user'] ?? '-'));
            $rr['_mhs']    = strtoupper((string) ($rr['nama_mhs'] ?? ($rr['mahasiswa_id'] ?? '-')));
            $rr['_mk']     = (string) (($rr['kode_mk'] ?? '') !== '' ? ($rr['kode_mk'] . ' - ' . ($rr['nama_mk'] ?? '')) : ($rr['nama_mk'] ?? ($rr['matakuliah_id'] ?? 'Mata Kuliah')));
            $rr['_sks']    = (string) ($rr['sks'] ?? '-');
            $rr['_angka']  = $na_raw;
            $rr['_grade']  = $gr_raw !== '' ? $gr_raw : '-';
            $riwayat_nilai[] = $rr;
        }
    }
}

$mhs_col_form = in_array('mahasiswa_id', $n_cols, true) ? 'mahasiswa_id' : (in_array('user_id', $n_cols, true) ? 'user_id' : 'mahasiswa_id');
$mk_col_form  = in_array('matakuliah_id', $n_cols, true) ? 'matakuliah_id' : (in_array('mk_id', $n_cols, true) ? 'mk_id' : 'matakuliah_id');
$grade_val_form = strtoupper(trim((string) ($edit_data['grade'] ?? ($edit_data['nilai_huruf'] ?? ($edit_data['huruf'] ?? '')))));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD Input Nilai — SIAKAD STMIK PESAT NABIRE</title>
    <link rel="stylesheet" href="../../assets/style.css?v=5">
</head>
<body>

<div class="topbar">
    <a href="../../dashboard.php">&larr; Kembali ke Dashboard</a>
    <span>Input &amp; Kelola Nilai — <?= htmlspecialchars($nama) ?> (<?= htmlspecialchars(strtoupper($role)) ?>)</span>
</div>

<div class="bungkus">
    <div class="kotak">
        <div class="baris-judul">
            <h1><?= $edit_data ? 'Edit Nilai Mahasiswa' : 'Input &amp; Kelola Nilai Mahasiswa' ?></h1>
            <span class="label-status">Ganjil 2026/2027</span>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="notif-ok"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="notif-err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($boleh_kelola): ?>
            <form method="POST">
                <input type="hidden" name="aksi" value="simpan_nilai">
                <input type="hidden" name="nilai_id" value="<?= (int) ($edit_data['id'] ?? 0) ?>">

                <div class="form-row">
                    <label for="mahasiswa_id">Mahasiswa</label>
                    <select id="mahasiswa_id" name="mahasiswa_id" required>
                        <option value="">-- Pilih Mahasiswa --</option>
                        <?php $sel_mhs = (int) ($edit_data[$mhs_col_form] ?? 0); ?>
                        <?php foreach ($daftar_mhs as $mhs): ?>
                            <?php $mid_opt = (int) ($mhs['id'] ?? 0); ?>
                            <option value="<?= $mid_opt ?>" <?= $sel_mhs === $mid_opt ? 'selected' : '' ?>>
                                <?= htmlspecialchars(($mhs['username'] ?? '') . ' - ' . strtoupper((string) ($mhs['nama_lengkap'] ?? 'Mahasiswa'))) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <label for="matakuliah_id">Mata Kuliah</label>
                    <select id="matakuliah_id" name="matakuliah_id" required>
                        <option value="">-- Pilih Mata Kuliah --</option>
                        <?php $sel_mk = (int) ($edit_data[$mk_col_form] ?? 0); ?>
                        <?php foreach ($daftar_mk as $mk): ?>
                            <?php
                            $mid = (int) ($mk['id'] ?? 0);
                            $kd  = (string) ($mk['kode_mk'] ?? '');
                            $nm  = (string) ($mk['nama_mk'] ?? ($mk['nama_matakuliah'] ?? 'Mata Kuliah'));
                            ?>
                            <option value="<?= $mid ?>" <?= $sel_mk === $mid ? 'selected' : '' ?>>
                                <?= htmlspecialchars(($kd !== '' ? $kd . ' - ' : '') . $nm) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <label for="nilai_angka">Nilai Angka (0 - 100)</label>
                    <input type="number" step="0.01" min="0" max="100" id="nilai_angka" name="nilai_angka" value="<?= htmlspecialchars((string) ($edit_data['nilai_angka'] ?? '')) ?>" placeholder="Contoh: 85.00" required>
                </div>

                <div class="form-row">
                    <label for="grade">Nilai Huruf / Grade (Opsional, otomatis jika dikosongkan)</label>
                    <select id="grade" name="grade">
                        <option value="">-- Otomatis dari Nilai Angka --</option>
                        <?php foreach (['A', 'B+', 'B', 'C+', 'C', 'D', 'E'] as $g_opt): ?>
                            <option value="<?= $g_opt ?>" <?= $grade_val_form === $g_opt ? 'selected' : '' ?>><?= $g_opt ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="bar-tombol" style="margin-top:0; margin-bottom:14px;">
                    <button type="submit"><?= $edit_data ? 'Update Nilai' : 'Simpan Nilai' ?></button>
                    <?php if ($edit_data): ?>
                        <a href="input_nilai.php" class="tombol-kuning">Batal Edit</a>
                    <?php endif; ?>
                </div>
            </form>

            <form method="GET" style="margin-top:14px;">
                <div class="form-row">
                    <label for="filter_mhs">Filter Mahasiswa</label>
                    <select id="filter_mhs" name="filter_mhs" onchange="this.form.submit()">
                        <option value="0">-- Semua Mahasiswa --</option>
                        <?php foreach ($daftar_mhs as $mhs): ?>
                            <?php $mid_f = (int) ($mhs['id'] ?? 0); ?>
                            <option value="<?= $mid_f ?>" <?= $filter_mhs === $mid_f ? 'selected' : '' ?>>
                                <?= htmlspecialchars(($mhs['username'] ?? '') . ' - ' . strtoupper((string) ($mhs['nama_lengkap'] ?? 'Mahasiswa'))) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <label for="filter_mk">Filter Mata Kuliah</label>
                    <select id="filter_mk" name="filter_mk" onchange="this.form.submit()">
                        <option value="0">-- Semua Mata Kuliah --</option>
                        <?php foreach ($daftar_mk as $mk): ?>
                            <?php
                            $mid_k = (int) ($mk['id'] ?? 0);
                            $kd_k  = (string) ($mk['kode_mk'] ?? '');
                            $nm_k  = (string) ($mk['nama_mk'] ?? ($mk['nama_matakuliah'] ?? 'Mata Kuliah'));
                            ?>
                            <option value="<?= $mid_k ?>" <?= $filter_mk === $mid_k ? 'selected' : '' ?>>
                                <?= htmlspecialchars(($kd_k !== '' ? $kd_k . ' - ' : '') . $nm_k) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        <?php else: ?>
            <div class="catatan-kunci">
                Penginputan, perubahan, dan penghapusan nilai dilakukan oleh <strong>Admin / Dosen / Kaprodi</strong>.
            </div>
        <?php endif; ?>

        <h2 style="margin-top:22px; color:#1e3a8a;">Daftar Nilai Tersimpan</h2>
        <?php if (!empty($riwayat_nilai)): ?>
            <table>
                <thead>
                    <tr>
                        <th>NIM</th>
                        <th>Mahasiswa</th>
                        <th>Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Nilai Angka</th>
                        <th>Huruf</th>
                        <?php if ($boleh_kelola && in_array('id', $n_cols, true)): ?>
                            <th>Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($riwayat_nilai as $rn): ?>
                        <tr>
                            <td><?= htmlspecialchars($rn['_nim']) ?></td>
                            <td><?= htmlspecialchars($rn['_mhs']) ?></td>
                            <td><?= htmlspecialchars($rn['_mk']) ?></td>
                            <td><?= htmlspecialchars($rn['_sks']) ?></td>
                            <td><?= htmlspecialchars($rn['_angka']) ?></td>
                            <td><?= htmlspecialchars($rn['_grade']) ?></td>
                            <?php if ($boleh_kelola && in_array('id', $n_cols, true)): ?>
                                <td>
                                    <div class="aksi-krs">
                                        <a href="input_nilai.php?edit_id=<?= (int) $rn['_id'] ?>" class="tombol-biru">Edit</a>
                                        <form method="POST" onsubmit="return confirm('Hapus data nilai ini?');" style="display:inline;">
                                            <input type="hidden" name="aksi" value="hapus_nilai">
                                            <input type="hidden" name="hapus_id" value="<?= (int) $rn['_id'] ?>">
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
                Belum ada data nilai yang tercatat.
            </div>
        <?php endif; ?>

        <div class="bar-tombol">
            <a href="transkrip.php" class="tombol-biru">Transkrip Nilai</a>
            <a href="nilai.php" class="tombol-biru">KHS &amp; Nilai</a>
            <a href="../../dashboard.php" class="tombol-kuning">Kembali ke Dashboard</a>
        </div>
    </div>
</div>

</body>
</html>