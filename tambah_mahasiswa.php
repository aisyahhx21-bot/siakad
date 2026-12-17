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

$boleh_kelola = in_array($role, ['admin', 'administrasi', 'bendahara', 'baak', 'staf', 'kaprodi'], true);
$pesan = '';
$error = '';

$u_cols = [];
$res_uc = $conn->query("SHOW COLUMNS FROM users");
if ($res_uc) {
    while ($uc = $res_uc->fetch_assoc()) {
        $u_cols[] = $uc['Field'];
    }
}

$has_mhs_tb = false;
$mhs_cols = [];
$cek_mhs = $conn->query("SHOW TABLES LIKE 'mahasiswa'");
if ($cek_mhs && $cek_mhs->num_rows > 0) {
    $has_mhs_tb = true;
    $res_mc = $conn->query("SHOW COLUMNS FROM mahasiswa");
    if ($res_mc) {
        while ($mc = $res_mc->fetch_assoc()) {
            $mhs_cols[] = $mc['Field'];
        }
    }
}

$nama_mhs_in   = '';
$nim_in        = '';
$tahun_in      = (int) date('Y');
$prodi_in      = 'Informatika';
$jalur_in      = 'Reguler';
$beasiswa_in   = 0;
$jatah_sks_in  = 24;
$status_byr_in = 'Belum Lunas';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $boleh_kelola) {
    $nama_mhs_in   = strtoupper(trim((string) ($_POST['nama_lengkap'] ?? '')));
    $nim_in        = trim((string) ($_POST['nim'] ?? ''));
    $tahun_in      = (int) ($_POST['tahun_masuk'] ?? date('Y'));
    $prodi_in      = trim((string) ($_POST['prodi'] ?? 'Informatika'));
    $jalur_in      = trim((string) ($_POST['jalur_masuk'] ?? 'Reguler'));
    $beasiswa_in   = (int) ($_POST['beasiswa_persen'] ?? 0);
    $jatah_sks_in  = (int) ($_POST['jatah_sks'] ?? 24);
    $status_byr_in = trim((string) ($_POST['status_bayar'] ?? 'Belum Lunas'));
    $pass_in       = (string) ($_POST['password'] ?? '');

    if ($beasiswa_in < 0) $beasiswa_in = 0;
    if ($beasiswa_in > 100) $beasiswa_in = 100;
    if ($jatah_sks_in < 0) $jatah_sks_in = 0;
    if ($jatah_sks_in > 30) $jatah_sks_in = 30;

    if ($nama_mhs_in === '') {
        $error = "Nama lengkap mahasiswa wajib diisi.";
    } elseif ($tahun_in < 2000 || $tahun_in > 2100) {
        $error = "Tahun masuk tidak valid.";
    } else {
        $angkatan_2 = substr((string) $tahun_in, -2);
        $nomor_urut = '001';

        if ($nim_in === '') {
            $prefix = $angkatan_2 . '01';
            $like_p = $prefix . '%';
            $stmt_last = $conn->prepare("SELECT username FROM users WHERE username LIKE ? ORDER BY username DESC LIMIT 1");
            $next_num = 1;
            if ($stmt_last) {
                $stmt_last->bind_param("s", $like_p);
                $stmt_last->execute();
                $rl = $stmt_last->get_result()->fetch_assoc();
                if ($rl && strlen((string) $rl['username']) >= 7) {
                    $last_seq = (int) substr((string) $rl['username'], -3);
                    $next_num = $last_seq + 1;
                }
                $stmt_last->close();
            }
            $nomor_urut = str_pad((string) $next_num, 3, '0', STR_PAD_LEFT);
            $nim_in = $prefix . $nomor_urut;
        } else {
            if (strlen($nim_in) >= 3) {
                $nomor_urut = substr($nim_in, -3);
            }
        }

        if ($pass_in === '') {
            $pass_in = $nim_in;
        }

        $cek_dup = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        $duplikat = false;
        if ($cek_dup) {
            $cek_dup->bind_param("s", $nim_in);
            $cek_dup->execute();
            $cek_dup->store_result();
            if ($cek_dup->num_rows > 0) {
                $duplikat = true;
            }
            $cek_dup->close();
        }

        if ($duplikat) {
            $error = "NIM " . htmlspecialchars($nim_in) . " sudah terdaftar di sistem.";
        } else {
            $hash_pass = password_hash($pass_in, PASSWORD_DEFAULT);
            $st_bea    = $beasiswa_in > 0 ? 'Aktif' : 'Nonaktif';

            $conn->begin_transaction();
            try {
                $kol_u = ["`username`", "`password`", "`nama_lengkap`", "`role`"];
                $ph_u  = ["?", "?", "?", "?"];
                $tp_u  = "ssss";
                $vl_u  = [$nim_in, $hash_pass, $nama_mhs_in, 'mahasiswa'];

                if (in_array('prodi', $u_cols, true)) {
                    $kol_u[] = "`prodi`";
                    $ph_u[]  = "?";
                    $tp_u   .= "s";
                    $vl_u[]  = $prodi_in;
                }
                if (in_array('angkatan', $u_cols, true)) {
                    $kol_u[] = "`angkatan`";
                    $ph_u[]  = "?";
                    $tp_u   .= "s";
                    $vl_u[]  = $angkatan_2;
                }
                if (in_array('tahun_masuk', $u_cols, true)) {
                    $kol_u[] = "`tahun_masuk`";
                    $ph_u[]  = "?";
                    $tp_u   .= "i";
                    $vl_u[]  = $tahun_in;
                }
                if (in_array('jalur_masuk', $u_cols, true)) {
                    $kol_u[] = "`jalur_masuk`";
                    $ph_u[]  = "?";
                    $tp_u   .= "s";
                    $vl_u[]  = $jalur_in;
                }
                if (in_array('status_beasiswa', $u_cols, true)) {
                    $kol_u[] = "`status_beasiswa`";
                    $ph_u[]  = "?";
                    $tp_u   .= "s";
                    $vl_u[]  = $st_bea;
                }
                if (in_array('beasiswa_persen', $u_cols, true)) {
                    $kol_u[] = "`beasiswa_persen`";
                    $ph_u[]  = "?";
                    $tp_u   .= "i";
                    $vl_u[]  = $beasiswa_in;
                }
                if (in_array('potongan_spp', $u_cols, true)) {
                    $kol_u[] = "`potongan_spp`";
                    $ph_u[]  = "?";
                    $tp_u   .= "i";
                    $vl_u[]  = $beasiswa_in;
                }
                if (in_array('jatah_sks', $u_cols, true)) {
                    $kol_u[] = "`jatah_sks`";
                    $ph_u[]  = "?";
                    $tp_u   .= "i";
                    $vl_u[]  = $jatah_sks_in;
                }
                if (in_array('max_sks', $u_cols, true)) {
                    $kol_u[] = "`max_sks`";
                    $ph_u[]  = "?";
                    $tp_u   .= "i";
                    $vl_u[]  = $jatah_sks_in;
                }
                if (in_array('status_bayar', $u_cols, true)) {
                    $kol_u[] = "`status_bayar`";
                    $ph_u[]  = "?";
                    $tp_u   .= "s";
                    $vl_u[]  = $status_byr_in;
                }

                $stmt_ins_u = $conn->prepare("INSERT INTO users (" . implode(", ", $kol_u) . ") VALUES (" . implode(", ", $ph_u) . ")");
                if (!$stmt_ins_u) {
                    throw new Exception("Gagal menyiapkan query insert users.");
                }
                $stmt_ins_u->bind_param($tp_u, ...$vl_u);
                if (!$stmt_ins_u->execute()) {
                    throw new Exception("Gagal menyimpan data user mahasiswa.");
                }
                $new_user_id = (int) $stmt_ins_u->insert_id;
                $stmt_ins_u->close();

                if ($has_mhs_tb && in_array('user_id', $mhs_cols, true) && in_array('nim', $mhs_cols, true)) {
                    $kol_m = ["`user_id`", "`nim`", "`nama_lengkap`"];
                    $ph_m  = ["?", "?", "?"];
                    $tp_m  = "iss";
                    $vl_m  = [$new_user_id, $nim_in, $nama_mhs_in];

                    if (in_array('tahun_masuk', $mhs_cols, true)) {
                        $kol_m[] = "`tahun_masuk`";
                        $ph_m[]  = "?";
                        $tp_m   .= "i";
                        $vl_m[]  = $tahun_in;
                    }
                    if (in_array('angkatan', $mhs_cols, true)) {
                        $kol_m[] = "`angkatan`";
                        $ph_m[]  = "?";
                        $tp_m   .= "s";
                        $vl_m[]  = $angkatan_2;
                    }
                    if (in_array('nomor_urut', $mhs_cols, true)) {
                        $kol_m[] = "`nomor_urut`";
                        $ph_m[]  = "?";
                        $tp_m   .= "s";
                        $vl_m[]  = $nomor_urut;
                    }
                    if (in_array('jalur_masuk', $mhs_cols, true)) {
                        $kol_m[] = "`jalur_masuk`";
                        $ph_m[]  = "?";
                        $tp_m   .= "s";
                        $vl_m[]  = $jalur_in;
                    }
                    if (in_array('potongan_spp', $mhs_cols, true)) {
                        $kol_m[] = "`potongan_spp`";
                        $ph_m[]  = "?";
                        $tp_m   .= "i";
                        $vl_m[]  = $beasiswa_in;
                    }
                    if (in_array('status_beasiswa', $mhs_cols, true)) {
                        $kol_m[] = "`status_beasiswa`";
                        $ph_m[]  = "?";
                        $tp_m   .= "s";
                        $vl_m[]  = $st_bea;
                    }
                    if (in_array('jatah_sks', $mhs_cols, true)) {
                        $kol_m[] = "`jatah_sks`";
                        $ph_m[]  = "?";
                        $tp_m   .= "i";
                        $vl_m[]  = $jatah_sks_in;
                    }

                    $stmt_ins_m = $conn->prepare("INSERT INTO mahasiswa (" . implode(", ", $kol_m) . ") VALUES (" . implode(", ", $ph_m) . ")");
                    if ($stmt_ins_m) {
                        $stmt_ins_m->bind_param($tp_m, ...$vl_m);
                        $stmt_ins_m->execute();
                        $stmt_ins_m->close();
                    }
                }

                $conn->commit();
                $pesan = "Mahasiswa baru berhasil ditambahkan! NIM: $nim_in | Nama: $nama_mhs_in | Password awal: $pass_in";
                $nama_mhs_in = '';
                $nim_in = '';
                $beasiswa_in = 0;
                $jatah_sks_in = 24;
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Terjadi kesalahan saat menyimpan data mahasiswa baru.";
            }
        }
    }
}

$daftar_mhs = [];
$res_dm = $conn->query("SELECT * FROM users WHERE role = 'mahasiswa' ORDER BY id DESC");
if ($res_dm) {
    while ($rm = $res_dm->fetch_assoc()) {
        $daftar_mhs[] = $rm;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Mahasiswa Baru — SIAKAD STMIK PESAT NABIRE</title>
    <link rel="stylesheet" href="../../assets/style.css?v=5">
</head>
<body>

<div class="topbar">
    <a href="../../dashboard.php">&larr; Kembali ke Dashboard</a>
    <span>Input Mahasiswa Baru — <?= htmlspecialchars($nama) ?> (<?= htmlspecialchars(strtoupper($role)) ?>)</span>
</div>

<div class="bungkus">
    <div class="kotak">
        <div class="baris-judul">
            <h1>Input Data Mahasiswa Baru</h1>
            <span class="label-status">Registrasi Mahasiswa</span>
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
                    <label for="nama_lengkap">Nama Lengkap Mahasiswa</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?= htmlspecialchars($nama_mhs_in) ?>" placeholder="Contoh: JOFIN THEOPILUS RAKINAUNG" required>
                </div>

                <div class="form-row">
                    <label for="tahun_masuk">Tahun Masuk</label>
                    <input type="number" id="tahun_masuk" name="tahun_masuk" min="2000" max="2100" value="<?= (int) $tahun_in ?>" required>
                </div>

                <div class="form-row">
                    <label for="nim">NIM (Kosongkan agar otomatis 7 digit, misal 2601001)</label>
                    <input type="text" id="nim" name="nim" maxlength="20" value="<?= htmlspecialchars($nim_in) ?>" placeholder="Otomatis jika dikosongkan">
                </div>

                <div class="form-row">
                    <label for="prodi">Program Studi</label>
                    <select id="prodi" name="prodi">
                        <option value="Informatika" <?= $prodi_in === 'Informatika' ? 'selected' : '' ?>>Informatika</option>
                        <option value="Sistem Informasi" <?= $prodi_in === 'Sistem Informasi' ? 'selected' : '' ?>>Sistem Informasi</option>
                    </select>
                </div>

                <div class="form-row">
                    <label for="jalur_masuk">Jalur Masuk</label>
                    <select id="jalur_masuk" name="jalur_masuk">
                        <option value="Reguler">Reguler</option>
                        <option value="Beasiswa KIP">Beasiswa KIP</option>
                        <option value="Beasiswa Prestasi">Beasiswa Prestasi</option>
                        <option value="Beasiswa Yayasan">Beasiswa Yayasan</option>
                    </select>
                </div>

                <div class="form-row">
                    <label for="beasiswa_persen">Potongan Beasiswa / SPP (%)</label>
                    <input type="number" id="beasiswa_persen" name="beasiswa_persen" min="0" max="100" value="<?= (int) $beasiswa_in ?>">
                </div>

                <div class="form-row">
                    <label for="jatah_sks">Jatah SKS</label>
                    <input type="number" id="jatah_sks" name="jatah_sks" min="0" max="30" value="<?= (int) $jatah_sks_in ?>">
                </div>

                <div class="form-row">
                    <label for="status_bayar">Status Pembayaran Awal</label>
                    <select id="status_bayar" name="status_bayar">
                        <option value="Belum Lunas">Belum Lunas</option>
                        <option value="Lunas">Lunas</option>
                    </select>
                </div>

                <div class="form-row">
                    <label for="password">Password Awal (Kosongkan agar sama dengan NIM)</label>
                    <input type="text" id="password" name="password" placeholder="Default sama dengan NIM">
                </div>

                <button type="submit">Simpan Mahasiswa Baru</button>
            </form>
        <?php else: ?>
            <div class="catatan-kunci">
                Penginputan mahasiswa baru hanya dapat diakses oleh <strong>Admin / Staf Administrasi / BAAK</strong>.
            </div>
        <?php endif; ?>

        <h2 style="margin-top:22px; color:#1e3a8a;">Daftar Mahasiswa Terdaftar</h2>
        <?php if (!empty($daftar_mhs)): ?>
            <table>
                <thead>
                    <tr>
                        <th>NIM</th>
                        <th>Nama Lengkap</th>
                        <th>Prodi</th>
                        <th>Jalur Masuk</th>
                        <th>Beasiswa (%)</th>
                        <th>Status Bayar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_mhs as $m): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) ($m['username'] ?? '-')) ?></td>
                            <td><?= htmlspecialchars(strtoupper((string) ($m['nama_lengkap'] ?? '-'))) ?></td>
                            <td><?= htmlspecialchars((string) ($m['prodi'] ?? 'Informatika')) ?></td>
                            <td><?= htmlspecialchars((string) ($m['jalur_masuk'] ?? 'Reguler')) ?></td>
                            <td><?= (int) ($m['beasiswa_persen'] ?? ($m['potongan_spp'] ?? 0)) ?>%</td>
                            <td><?= htmlspecialchars((string) ($m['status_bayar'] ?? 'Belum Lunas')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="kartu-item">
                Belum ada data mahasiswa terdaftar.
            </div>
        <?php endif; ?>

        <div class="bar-tombol">
            <a href="users.php" class="tombol-biru">Manajemen Akun &amp; Beasiswa</a>
            <a href="../../dashboard.php" class="tombol-kuning">Kembali ke Dashboard</a>
        </div>
    </div>
</div>

</body>
</html>