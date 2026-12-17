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

$boleh_kelola = in_array($role, ['admin', 'administrasi', 'baak', 'staf', 'kaprodi'], true);
$pesan = '';
$error = '';

$u_cols = [];
$res_uc = $conn->query("SHOW COLUMNS FROM users");
if ($res_uc) {
    while ($uc = $res_uc->fetch_assoc()) {
        $u_cols[] = $uc['Field'];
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

$nama_dsn_in = '';
$nidn_in     = '';
$role_dsn_in = 'dosen';
$prodi_in    = 'Informatika';
$status_in   = 'Aktif';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $boleh_kelola) {
    $nama_dsn_in = strtoupper(trim((string) ($_POST['nama_lengkap'] ?? '')));
    $nidn_in     = trim((string) ($_POST['nidn'] ?? ''));
    $role_dsn_in = strtolower(trim((string) ($_POST['role_dosen'] ?? 'dosen')));
    $prodi_in    = trim((string) ($_POST['prodi'] ?? 'Informatika'));
    $status_in   = trim((string) ($_POST['status_akademik'] ?? 'Aktif'));
    $pass_in     = (string) ($_POST['password'] ?? '');

    if (!in_array($role_dsn_in, ['dosen', 'kaprodi'], true)) {
        $role_dsn_in = 'dosen';
    }

    if ($nama_dsn_in === '' || $nidn_in === '') {
        $error = "Nama lengkap dosen dan NIDN / username wajib diisi.";
    } else {
        if ($pass_in === '') {
            $pass_in = $nidn_in;
        }

        $duplikat = false;
        $cek_dup = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        if ($cek_dup) {
            $cek_dup->bind_param("s", $nidn_in);
            $cek_dup->execute();
            $cek_dup->store_result();
            if ($cek_dup->num_rows > 0) {
                $duplikat = true;
            }
            $cek_dup->close();
        }

        if ($duplikat) {
            $error = "NIDN / Username " . htmlspecialchars($nidn_in) . " sudah terdaftar di sistem.";
        } else {
            $hash_pass = password_hash($pass_in, PASSWORD_DEFAULT);

            $conn->begin_transaction();
            try {
                $kol_u = ["`username`", "`password`", "`nama_lengkap`", "`role`"];
                $ph_u  = ["?", "?", "?", "?"];
                $tp_u  = "ssss";
                $vl_u  = [$nidn_in, $hash_pass, $nama_dsn_in, $role_dsn_in];

                if (in_array('prodi', $u_cols, true)) {
                    $kol_u[] = "`prodi`";
                    $ph_u[]  = "?";
                    $tp_u   .= "s";
                    $vl_u[]  = $prodi_in;
                }
                if (in_array('status_akademik', $u_cols, true)) {
                    $kol_u[] = "`status_akademik`";
                    $ph_u[]  = "?";
                    $tp_u   .= "s";
                    $vl_u[]  = $status_in;
                }

                $stmt_ins_u = $conn->prepare("INSERT INTO users (" . implode(", ", $kol_u) . ") VALUES (" . implode(", ", $ph_u) . ")");
                if (!$stmt_ins_u) {
                    throw new Exception("Gagal menyiapkan query insert users.");
                }
                $stmt_ins_u->bind_param($tp_u, ...$vl_u);
                if (!$stmt_ins_u->execute()) {
                    throw new Exception("Gagal menyimpan data akun dosen.");
                }
                $new_user_id = (int) $stmt_ins_u->insert_id;
                $stmt_ins_u->close();

                if ($has_dosen_tb && !empty($dosen_cols)) {
                    $kol_d = [];
                    $ph_d  = [];
                    $tp_d  = "";
                    $vl_d  = [];

                    if (in_array('user_id', $dosen_cols, true)) {
                        $kol_d[] = "`user_id`";
                        $ph_d[]  = "?";
                        $tp_d   .= "i";
                        $vl_d[]  = $new_user_id;
                    }
                    if (in_array('nidn', $dosen_cols, true)) {
                        $kol_d[] = "`nidn`";
                        $ph_d[]  = "?";
                        $tp_d   .= "s";
                        $vl_d[]  = $nidn_in;
                    }
                    if (in_array('nama_lengkap', $dosen_cols, true)) {
                        $kol_d[] = "`nama_lengkap`";
                        $ph_d[]  = "?";
                        $tp_d   .= "s";
                        $vl_d[]  = $nama_dsn_in;
                    } elseif (in_array('nama_dosen', $dosen_cols, true)) {
                        $kol_d[] = "`nama_dosen`";
                        $ph_d[]  = "?";
                        $tp_d   .= "s";
                        $vl_d[]  = $nama_dsn_in;
                    }
                    if (in_array('prodi', $dosen_cols, true)) {
                        $kol_d[] = "`prodi`";
                        $ph_d[]  = "?";
                        $tp_d   .= "s";
                        $vl_d[]  = $prodi_in;
                    }

                    if (!empty($kol_d)) {
                        $stmt_ins_d = $conn->prepare("INSERT INTO dosen (" . implode(", ", $kol_d) . ") VALUES (" . implode(", ", $ph_d) . ")");
                        if ($stmt_ins_d) {
                            $stmt_ins_d->bind_param($tp_d, ...$vl_d);
                            $stmt_ins_d->execute();
                            $stmt_ins_d->close();
                        }
                    }
                }

                $conn->commit();
                $pesan = "Dosen baru berhasil ditambahkan! NIDN/Username: $nidn_in | Nama: $nama_dsn_in | Password awal: $pass_in";
                $nama_dsn_in = '';
                $nidn_in = '';
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Terjadi kesalahan saat menyimpan data dosen baru.";
            }
        }
    }
}

$daftar_dosen = [];
if (in_array('id', $u_cols, true) && in_array('role', $u_cols, true)) {
    $res_dd = $conn->query("SELECT * FROM users WHERE role IN ('dosen', 'kaprodi') ORDER BY id DESC");
    if ($res_dd) {
        while ($rd = $res_dd->fetch_assoc()) {
            $daftar_dosen[] = $rd;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Dosen Baru — SIAKAD STMIK PESAT NABIRE</title>
    <link rel="stylesheet" href="../../assets/style.css?v=5">
</head>
<body>

<div class="topbar">
    <a href="../../dashboard.php">&larr; Kembali ke Dashboard</a>
    <span>Input Dosen Baru — <?= htmlspecialchars($nama) ?> (<?= htmlspecialchars(strtoupper($role)) ?>)</span>
</div>

<div class="bungkus">
    <div class="kotak">
        <div class="baris-judul">
            <h1>Input Data Dosen Baru</h1>
            <span class="label-status">Registrasi Dosen</span>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="notif-ok"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="notif-err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($boleh_kelola): ?>
            <form method="POST" autocomplete="off">
                <div class="form-row">
                    <label for="nama_lengkap">Nama Lengkap Dosen (beserta gelar)</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?= htmlspecialchars($nama_dsn_in) ?>" placeholder="Contoh: GUNAWAN PRAYITNO, M.KOM" required>
                </div>

                <div class="form-row">
                    <label for="nidn">NIDN / Username Login</label>
                    <input type="text" id="nidn" name="nidn" maxlength="30" value="<?= htmlspecialchars($nidn_in) ?>" placeholder="Contoh: 1401019001" required>
                </div>

                <div class="form-row">
                    <label for="role_dosen">Jabatan / Peran</label>
                    <select id="role_dosen" name="role_dosen">
                        <option value="dosen" <?= $role_dsn_in === 'dosen' ? 'selected' : '' ?>>Dosen</option>
                        <option value="kaprodi" <?= $role_dsn_in === 'kaprodi' ? 'selected' : '' ?>>Kaprodi</option>
                    </select>
                </div>

                <div class="form-row">
                    <label for="prodi">Program Studi</label>
                    <select id="prodi" name="prodi">
                        <option value="Informatika" <?= $prodi_in === 'Informatika' ? 'selected' : '' ?>>Informatika</option>
                        <option value="Sistem Informasi" <?= $prodi_in === 'Sistem Informasi' ? 'selected' : '' ?>>Sistem Informasi</option>
                    </select>
                </div>

                <div class="form-row">
                    <label for="status_akademik">Status Keaktifan</label>
                    <select id="status_akademik" name="status_akademik">
                        <option value="Aktif" <?= $status_in === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="Cuti" <?= $status_in === 'Cuti' ? 'selected' : '' ?>>Cuti</option>
                        <option value="Nonaktif" <?= $status_in === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>

                <div class="form-row">
                    <label for="password">Password Awal (Kosongkan agar sama dengan NIDN)</label>
                    <input type="text" id="password" name="password" placeholder="Default sama dengan NIDN">
                </div>

                <button type="submit">Simpan Dosen Baru</button>
            </form>
        <?php else: ?>
            <div class="catatan-kunci">
                Penginputan dosen baru hanya dapat diakses oleh <strong>Admin / Kaprodi / Staf / BAAK</strong>.
            </div>
        <?php endif; ?>

        <h2 style="margin-top:22px; color:#1e3a8a;">Daftar Dosen &amp; Kaprodi Terdaftar</h2>
        <?php if (!empty($daftar_dosen)): ?>
            <table>
                <thead>
                    <tr>
                        <th>NIDN / Username</th>
                        <th>Nama Lengkap</th>
                        <th>Role</th>
                        <th>Prodi</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_dosen as $d): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) ($d['username'] ?? '-')) ?></td>
                            <td><?= htmlspecialchars(strtoupper((string) ($d['nama_lengkap'] ?? '-'))) ?></td>
                            <td><?= htmlspecialchars((string) ($d['role'] ?? 'dosen')) ?></td>
                            <td><?= htmlspecialchars((string) ($d['prodi'] ?? 'Informatika')) ?></td>
                            <td><?= htmlspecialchars((string) ($d['status_akademik'] ?? 'Aktif')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="kartu-item">
                Belum ada data dosen atau kaprodi terdaftar.
            </div>
        <?php endif; ?>

        <div class="bar-tombol">
            <a href="tambah_mahasiswa.php" class="tombol-biru">Input Mahasiswa Baru</a>
            <a href="users.php" class="tombol-biru">Manajemen Akun &amp; Beasiswa</a>
            <a href="../../dashboard.php" class="tombol-kuning">Kembali ke Dashboard</a>
        </div>
    </div>
</div>

</body>
</html>