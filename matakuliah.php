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

$has_dosen_tb = false;
$dosen_cols = [];
$cek_dosen = $conn->query("SHOW TABLES LIKE 'dosen'");
if ($cek_dosen && $cek_dosen->num_rows > 0) {
    $has_dosen_tb = true;
    $res_dc = $conn->query("SHOW COLUMNS FROM dosen");
    if ($res_dc) {
        while ($dc = $res_dc->fetch_assoc()) {
            $dosen_cols[] = $dc['Field'];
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
        $res_od2 = $conn->query("SELECT DISTINCT `$d_nama_col` AS nd FROM dosen WHERE `$d_nama_col` IS NOT NULL AND `$d_nama_col` <> '' ORDER BY `$d_nama_col` ASC");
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

$kode_col  = in_array('kode_mk', $mk_cols, true) ? 'kode_mk' : (in_array('kode', $mk_cols, true) ? 'kode' : '');
$nama_col  = in_array('nama_mk', $mk_cols, true) ? 'nama_mk' : (in_array('nama_matakuliah', $mk_cols, true) ? 'nama_matakuliah' : (in_array('nama', $mk_cols, true) ? 'nama' : ''));
$dosen_col = in_array('dosen', $mk_cols, true) ? 'dosen' : (in_array('nama_dosen', $mk_cols, true) ? 'nama_dosen' : '');

$edit_mk = null;
if ($boleh_crud && $has_mk_tb && in_array('id', $mk_cols, true) && isset($_GET['edit_id']) && (int) $_GET['edit_id'] > 0) {
    $eid = (int) $_GET['edit_id'];
    $stmt_e = $conn->prepare("SELECT * FROM matakuliah WHERE id = ? LIMIT 1");
    if ($stmt_e) {
        $stmt_e->bind_param("i", $eid);
        $stmt_e->execute();
        $edit_mk = $stmt_e->get_result()->fetch_assoc() ?: null;
        $stmt_e->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $boleh_crud && $has_mk_tb && !empty($mk_cols)) {
    $aksi = trim((string) ($_POST['aksi'] ?? 'simpan_mk'));

    if ($aksi === 'hapus_mk' && in_array('id', $mk_cols, true)) {
        $hapus_id = (int) ($_POST['hapus_id'] ?? 0);
        if ($hapus_id <= 0) {
            $error = "ID mata kuliah tidak valid.";
        } else {
            $stmt_d = $conn->prepare("DELETE FROM matakuliah WHERE id = ? LIMIT 1");
            if ($stmt_d) {
                $stmt_d->bind_param("i", $hapus_id);
                if ($stmt_d->execute() && $stmt_d->affected_rows > 0) {
                    $pesan = "Mata kuliah ID #$hapus_id berhasil dihapus.";
                    if ($edit_mk && (int) ($edit_mk['id'] ?? 0) === $hapus_id) {
                        $edit_mk = null;
                    }
                } else {
                    $error = "Gagal menghapus mata kuliah (mungkin masih dipakai di KRS/Jadwal/Nilai).";
                }
                $stmt_d->close();
            } else {
                $error = "Gagal menyiapkan query hapus mata kuliah.";
            }
        }
    } elseif ($aksi === 'simpan_mk') {
        $mk_id_in      = (int) ($_POST['mk_id'] ?? 0);
        $kode_mk_in    = strtoupper(trim((string) ($_POST['kode_mk'] ?? '')));
        $nama_mk_in    = trim((string) ($_POST['nama_mk'] ?? ''));
        $sks_in        = (int) ($_POST['sks'] ?? 2);
        $semester_in   = (int) ($_POST['semester'] ?? 1);
        $hari_in       = trim((string) ($_POST['hari'] ?? ''));
        $jam_in        = trim((string) ($_POST['jam'] ?? ''));
        $ruang_in      = trim((string) ($_POST['ruang'] ?? ''));
        $dosen_pilih   = trim((string) ($_POST['dosen_pilih'] ?? ''));
        $dosen_manual  = trim((string) ($_POST['dosen_manual'] ?? ''));
        $dosen_in      = strtoupper($dosen_manual !== '' ? $dosen_manual : $dosen_pilih);

        if ($kode_col === '' || $nama_col === '') {
            $error = "Struktur kolom kode/nama pada tabel 'matakuliah' belum sesuai.";
        } elseif ($kode_mk_in === '' || $nama_mk_in === '') {
            $error = "Kode MK dan Nama Mata Kuliah wajib diisi.";
        } elseif ($sks_in < 1 || $sks_in > 12) {
            $error = "Jumlah SKS harus antara 1 sampai 12.";
        } elseif ($semester_in < 1 || $semester_in > 14) {
            $error = "Semester harus antara 1 sampai 14.";
        } else {
            if ($mk_id_in > 0 && in_array('id', $mk_cols, true)) {
                $sets = ["`$kode_col` = ?", "`$nama_col` = ?"];
                $types_u = "ss";
                $params_u = [$kode_mk_in, $nama_mk_in];

                if (in_array('sks', $mk_cols, true)) {
                    $sets[] = "`sks` = ?";
                    $types_u .= "i";
                    $params_u[] = $sks_in;
                }
                if (in_array('semester', $mk_cols, true)) {
                    $sets[] = "`semester` = ?";
                    $types_u .= "i";
                    $params_u[] = $semester_in;
                }
                if (in_array('hari', $mk_cols, true)) {
                    $sets[] = "`hari` = ?";
                    $types_u .= "s";
                    $params_u[] = $hari_in;
                }
                if (in_array('jam', $mk_cols, true)) {
                    $sets[] = "`jam` = ?";
                    $types_u .= "s";
                    $params_u[] = $jam_in;
                }
                if (in_array('ruang', $mk_cols, true)) {
                    $sets[] = "`ruang` = ?";
                    $types_u .= "s";
                    $params_u[] = $ruang_in;
                }
                if ($dosen_col !== '') {
                    $sets[] = "`$dosen_col` = ?";
                    $types_u .= "s";
                    $params_u[] = $dosen_in;
                }

                $types_u .= "i";
                $params_u[] = $mk_id_in;

                $stmt_u = $conn->prepare("UPDATE matakuliah SET " . implode(", ", $sets) . " WHERE id = ? LIMIT 1");
                if ($stmt_u) {
                    $stmt_u->bind_param($types_u, ...$params_u);
                    if ($stmt_u->execute()) {
                        $pesan = "Mata kuliah $kode_mk_in - $nama_mk_in berhasil diperbarui.";
                        $edit_mk = null;
                    } else {
                        $error = "Gagal memperbarui mata kuliah.";
                    }
                    $stmt_u->close();
                } else {
                    $error = "Gagal menyiapkan query update mata kuliah.";
                }
            } else {
                $duplikat = false;
                if (in_array('id', $mk_cols, true)) {
                    $cek_dup = $conn->prepare("SELECT id FROM matakuliah WHERE `$kode_col` = ? LIMIT 1");
                    if ($cek_dup) {
                        $cek_dup->bind_param("s", $kode_mk_in);
                        $cek_dup->execute();
                        $cek_dup->store_result();
                        if ($cek_dup->num_rows > 0) {
                            $duplikat = true;
                        }
                        $cek_dup->close();
                    }
                }

                if ($duplikat) {
                    $error = "Kode MK " . htmlspecialchars($kode_mk_in) . " sudah terdaftar.";
                } else {
                    $kol_i = ["`$kode_col`", "`$nama_col`"];
                    $ph_i  = ["?", "?"];
                    $types_i = "ss";
                    $vals_i  = [$kode_mk_in, $nama_mk_in];

                    if (in_array('sks', $mk_cols, true)) {
                        $kol_i[] = "`sks`";
                        $ph_i[]  = "?";
                        $types_i .= "i";
                        $vals_i[] = $sks_in;
                    }
                    if (in_array('semester', $mk_cols, true)) {
                        $kol_i[] = "`semester`";
                        $ph_i[]  = "?";
                        $types_i .= "i";
                        $vals_i[] = $semester_in;
                    }
                    if (in_array('hari', $mk_cols, true) && $hari_in !== '') {
                        $kol_i[] = "`hari`";
                        $ph_i[]  = "?";
                        $types_i .= "s";
                        $vals_i[] = $hari_in;
                    }
                    if (in_array('jam', $mk_cols, true) && $jam_in !== '') {
                        $kol_i[] = "`jam`";
                        $ph_i[]  = "?";
                        $types_i .= "s";
                        $vals_i[] = $jam_in;
                    }
                    if (in_array('ruang', $mk_cols, true) && $ruang_in !== '') {
                        $kol_i[] = "`ruang`";
                        $ph_i[]  = "?";
                        $types_i .= "s";
                        $vals_i[] = $ruang_in;
                    }
                    if ($dosen_col !== '' && $dosen_in !== '') {
                        $kol_i[] = "`$dosen_col`";
                        $ph_i[]  = "?";
                        $types_i .= "s";
                        $vals_i[] = $dosen_in;
                    }

                    $stmt_i = $conn->prepare("INSERT INTO matakuliah (" . implode(", ", $kol_i) . ") VALUES (" . implode(", ", $ph_i) . ")");
                    if ($stmt_i) {
                        $stmt_i->bind_param($types_i, ...$vals_i);
                        if ($stmt_i->execute()) {
                            $pesan = "Mata kuliah $kode_mk_in - $nama_mk_in berhasil ditambahkan.";
                        } else {
                            $error = "Gagal menyimpan mata kuliah baru.";
                        }
                        $stmt_i->close();
                    } else {
                        $error = "Gagal menyiapkan query insert mata kuliah.";
                    }
                }
            }
        }
    }
}

$daftar_mk = [];
if ($has_mk_tb && !empty($mk_cols)) {
    $order_mk = in_array('kode_mk', $mk_cols, true) ? " ORDER BY kode_mk ASC" : (in_array('id', $mk_cols, true) ? " ORDER BY id ASC" : "");
    $res_mk = $conn->query("SELECT * FROM matakuliah" . $order_mk);
    if ($res_mk) {
        while ($m = $res_mk->fetch_assoc()) {
            $daftar_mk[] = $m;
        }
    }
}

$v_id       = (int) ($edit_mk['id'] ?? 0);
$v_kode     = (string) ($edit_mk[$kode_col] ?? ($edit_mk['kode_mk'] ?? ($edit_mk['kode'] ?? '')));
$v_nama     = (string) ($edit_mk[$nama_col] ?? ($edit_mk['nama_mk'] ?? ($edit_mk['nama_matakuliah'] ?? ($edit_mk['nama'] ?? ''))));
$v_sks      = (int) ($edit_mk['sks'] ?? 2);
$v_semester = (int) ($edit_mk['semester'] ?? 1);
$v_hari     = (string) ($edit_mk['hari'] ?? '');
$v_jam      = (string) ($edit_mk['jam'] ?? '');
$v_ruang    = (string) ($edit_mk['ruang'] ?? '');
$v_dosen    = strtoupper((string) ($edit_mk[$dosen_col] ?? ($edit_mk['dosen'] ?? ($edit_mk['nama_dosen'] ?? ''))));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Mata Kuliah — SIAKAD STMIK PESAT NABIRE</title>
    <link rel="stylesheet" href="../../assets/style.css?v=5">
</head>
<body>

<div class="topbar">
    <a href="../../dashboard.php">&larr; Kembali ke Dashboard</a>
    <span>Mata Kuliah — <?= htmlspecialchars($nama) ?> (<?= htmlspecialchars(strtoupper($role)) ?>)</span>
</div>

<div class="bungkus">
    <div class="kotak">
        <div class="baris-judul">
            <h1><?= $edit_mk ? 'Edit Mata Kuliah' : 'Data &amp; Kelola Mata Kuliah' ?></h1>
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
                <input type="hidden" name="aksi" value="simpan_mk">
                <input type="hidden" name="mk_id" value="<?= $v_id ?>">

                <div class="form-row">
                    <label for="kode_mk">Kode Mata Kuliah</label>
                    <input type="text" id="kode_mk" name="kode_mk" value="<?= htmlspecialchars($v_kode) ?>" placeholder="Contoh: IF301" required>
                </div>

                <div class="form-row">
                    <label for="nama_mk">Nama Mata Kuliah</label>
                    <input type="text" id="nama_mk" name="nama_mk" value="<?= htmlspecialchars($v_nama) ?>" placeholder="Contoh: Pemrograman Web Lanjut" required>
                </div>

                <div class="form-row">
                    <label for="sks">Jumlah SKS</label>
                    <input type="number" id="sks" name="sks" min="1" max="12" value="<?= $v_sks ?>" required>
                </div>

                <div class="form-row">
                    <label for="semester">Semester</label>
                    <input type="number" id="semester" name="semester" min="1" max="14" value="<?= $v_semester ?>" required>
                </div>

                <div class="form-row">
                    <label for="hari">Hari (Opsional)</label>
                    <input type="text" id="hari" name="hari" value="<?= htmlspecialchars($v_hari) ?>" placeholder="Contoh: Senin">
                </div>

                <div class="form-row">
                    <label for="jam">Jam Kuliah (Opsional)</label>
                    <input type="text" id="jam" name="jam" value="<?= htmlspecialchars($v_jam) ?>" placeholder="Contoh: 08:00 - 10:30">
                </div>

                <div class="form-row">
                    <label for="ruang">Ruang (Opsional)</label>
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

                <div class="bar-tombol" style="margin-top:0;">
                    <button type="submit"><?= $edit_mk ? 'Update Mata Kuliah' : 'Simpan Mata Kuliah' ?></button>
                    <?php if ($edit_mk): ?>
                        <a href="matakuliah.php" class="tombol-kuning">Batal Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        <?php endif; ?>

        <h2 style="margin-top:22px; color:#1e3a8a;">Daftar Mata Kuliah Tersedia</h2>
        <?php if (!empty($daftar_mk)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Kode MK</th>
                        <th>Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Semester</th>
                        <th>Dosen</th>
                        <?php if ($boleh_crud && in_array('id', $mk_cols, true)): ?>
                            <th>Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_mk as $mk): ?>
                        <?php $mid_row = (int) ($mk['id'] ?? 0); ?>
                        <tr>
                            <td><?= htmlspecialchars((string) ($mk['kode_mk'] ?? ($mk['kode'] ?? '-'))) ?></td>
                            <td><?= htmlspecialchars((string) ($mk['nama_mk'] ?? ($mk['nama_matakuliah'] ?? ($mk['nama'] ?? 'Mata Kuliah')))) ?></td>
                            <td><?= (int) ($mk['sks'] ?? 0) ?></td>
                            <td><?= htmlspecialchars((string) ($mk['semester'] ?? '-')) ?></td>
                            <td><?= htmlspecialchars((string) ($mk['dosen'] ?? ($mk['nama_dosen'] ?? '-'))) ?></td>
                            <?php if ($boleh_crud && in_array('id', $mk_cols, true)): ?>
                                <td>
                                    <div class="aksi-krs">
                                        <a href="matakuliah.php?edit_id=<?= $mid_row ?>" class="tombol-biru">Edit</a>
                                        <form method="POST" onsubmit="return confirm('Hapus mata kuliah ini?');" style="display:inline;">
                                            <input type="hidden" name="aksi" value="hapus_mk">
                                            <input type="hidden" name="hapus_id" value="<?= $mid_row ?>">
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
                Belum ada mata kuliah pada tabel <code>matakuliah</code>.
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