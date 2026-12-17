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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $boleh_kelola && in_array('id', $u_cols, true)) {
    $target_id   = (int) ($_POST['target_id'] ?? 0);
    $role_baru   = strtolower(trim((string) ($_POST['role_baru'] ?? '')));
    $jalur_baru  = trim((string) ($_POST['jalur_masuk_baru'] ?? ''));
    $bea_persen  = (int) ($_POST['beasiswa_persen_baru'] ?? 0);
    $sks_baru    = (int) ($_POST['jatah_sks_baru'] ?? 24);
    $bayar_baru  = trim((string) ($_POST['status_bayar_baru'] ?? ''));
    $akd_baru    = trim((string) ($_POST['status_akademik_baru'] ?? ''));

    $allowed_roles = ['mahasiswa', 'dosen', 'kaprodi', 'admin', 'administrasi', 'bendahara', 'baak', 'staf'];

    if ($target_id <= 0) {
        $error = "Pilih akun pengguna yang valid.";
    } elseif ($role_baru !== '' && !in_array($role_baru, $allowed_roles, true)) {
        $error = "Peran pengguna tidak valid.";
    } else {
        if ($bea_persen < 0) $bea_persen = 0;
        if ($bea_persen > 100) $bea_persen = 100;
        if ($sks_baru < 0) $sks_baru = 0;
        if ($sks_baru > 30) $sks_baru = 30;

        $sets = [];
        $types = "";
        $params = [];

        if ($role_baru !== '' && in_array('role', $u_cols, true)) {
            $sets[] = "`role` = ?";
            $types .= "s";
            $params[] = $role_baru;
        }
        if ($jalur_baru !== '' && in_array('jalur_masuk', $u_cols, true)) {
            $sets[] = "`jalur_masuk` = ?";
            $types .= "s";
            $params[] = $jalur_baru;
        }
        if (in_array('beasiswa_persen', $u_cols, true)) {
            $sets[] = "`beasiswa_persen` = ?";
            $types .= "i";
            $params[] = $bea_persen;
        }
        if (in_array('potongan_spp', $u_cols, true)) {
            $sets[] = "`potongan_spp` = ?";
            $types .= "i";
            $params[] = $bea_persen;
        }
        if (in_array('status_beasiswa', $u_cols, true)) {
            $st_bea_val = $bea_persen > 0 ? 'Aktif' : 'Nonaktif';
            $sets[] = "`status_beasiswa` = ?";
            $types .= "s";
            $params[] = $st_bea_val;
        }
        if (in_array('jatah_sks', $u_cols, true)) {
            $sets[] = "`jatah_sks` = ?";
            $types .= "i";
            $params[] = $sks_baru;
        }
        if ($bayar_baru !== '' && in_array('status_bayar', $u_cols, true)) {
            $sets[] = "`status_bayar` = ?";
            $types .= "s";
            $params[] = $bayar_baru;
        }
        if ($akd_baru !== '' && in_array('status_akademik', $u_cols, true)) {
            $sets[] = "`status_akademik` = ?";
            $types .= "s";
            $params[] = $akd_baru;
        }

        if (empty($sets)) {
            $error = "Tidak ada kolom yang dapat diperbarui pada tabel users.";
        } else {
            $types .= "i";
            $params[] = $target_id;
            $stmt_u = $conn->prepare("UPDATE users SET " . implode(", ", $sets) . " WHERE id = ? LIMIT 1");
            if ($stmt_u) {
                $stmt_u->bind_param($types, ...$params);
                if ($stmt_u->execute()) {
                    $pesan = "Pengaturan akun ID #$target_id berhasil diperbarui.";
                } else {
                    $error = "Gagal memperbarui data akun pengguna.";
                }
                $stmt_u->close();
            } else {
                $error = "Gagal menyiapkan query pembaruan akun.";
            }
        }
    }
}

$daftar_users = [];
if (!empty($u_cols)) {
    $order_u = in_array('id', $u_cols, true) ? " ORDER BY id ASC" : "";
    $res_u = $conn->query("SELECT * FROM users" . $order_u);
    if ($res_u) {
        while ($ru = $res_u->fetch_assoc()) {
            $daftar_users[] = $ru;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Akun &amp; Beasiswa — SIAKAD STMIK PESAT NABIRE</title>
    <link rel="stylesheet" href="../../assets/style.css?v=5">
</head>
<body>

<div class="topbar">
    <a href="../../dashboard.php">&larr; Kembali ke Dashboard</a>
    <span>Manajemen Akun &amp; Beasiswa — <?= htmlspecialchars($nama) ?> (<?= htmlspecialchars(strtoupper($role)) ?>)</span>
</div>

<div class="bungkus">
    <div class="kotak">
        <div class="baris-judul">
            <h1>Manajemen Akun &amp; Beasiswa</h1>
            <span class="label-status">Admin &amp; Administrasi</span>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="notif-ok"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="notif-err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($boleh_kelola && !empty($daftar_users)): ?>
            <form method="POST">
                <div class="form-row">
                    <label for="target_id">Pilih Akun Pengguna</label>
                    <select id="target_id" name="target_id" required>
                        <option value="">-- Pilih Pengguna --</option>
                        <?php foreach ($daftar_users as $du): ?>
                            <option value="<?= (int) ($du['id'] ?? 0) ?>">
                                <?= htmlspecialchars(($du['username'] ?? '') . ' - ' . strtoupper((string) ($du['nama_lengkap'] ?? 'Pengguna')) . ' [' . ($du['role'] ?? '') . ']') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <label for="role_baru">Peran (Role)</label>
                    <select id="role_baru" name="role_baru">
                        <option value="">-- Tetap --</option>
                        <option value="mahasiswa">mahasiswa</option>
                        <option value="dosen">dosen</option>
                        <option value="kaprodi">kaprodi</option>
                        <option value="admin">admin</option>
                        <option value="administrasi">administrasi</option>
                        <option value="bendahara">bendahara</option>
                        <option value="baak">baak</option>
                        <option value="staf">staf</option>
                    </select>
                </div>

                <div class="form-row">
                    <label for="jalur_masuk_baru">Jalur Masuk</label>
                    <input type="text" id="jalur_masuk_baru" name="jalur_masuk_baru" placeholder="Contoh: Reguler / Beasiswa KIP">
                </div>

                <div class="form-row">
                    <label for="beasiswa_persen_baru">Potongan Beasiswa / SPP (%)</label>
                    <input type="number" id="beasiswa_persen_baru" name="beasiswa_persen_baru" min="0" max="100" value="0">
                </div>

                <div class="form-row">
                    <label for="jatah_sks_baru">Jatah SKS</label>
                    <input type="number" id="jatah_sks_baru" name="jatah_sks_baru" min="0" max="30" value="24">
                </div>

                <div class="form-row">
                    <label for="status_bayar_baru">Status Bayar</label>
                    <select id="status_bayar_baru" name="status_bayar_baru">
                        <option value="">-- Tetap --</option>
                        <option value="Lunas">Lunas</option>
                        <option value="Belum Lunas">Belum Lunas</option>
                    </select>
                </div>

                <div class="form-row">
                    <label for="status_akademik_baru">Status Akademik</label>
                    <select id="status_akademik_baru" name="status_akademik_baru">
                        <option value="">-- Tetap --</option>
                        <option value="Aktif">Aktif</option>
                        <option value="Cuti">Cuti</option>
                        <option value="Nonaktif">Nonaktif</option>
                    </select>
                </div>

                <button type="submit">Simpan Perubahan Akun</button>
            </form>
        <?php elseif (!$boleh_kelola): ?>
            <div class="catatan-kunci">
                Pengelolaan akun pengguna dan beasiswa hanya dapat diakses oleh <strong>Admin / Administrasi / Bendahara / Kaprodi</strong>.
            </div>
        <?php endif; ?>

        <h2 style="margin-top:22px; color:#1e3a8a;">Daftar Akun Pengguna</h2>
        <?php if (!empty($daftar_users)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Nomor Induk</th>
                        <th>Nama Lengkap</th>
                        <th>Role</th>
                        <th>Jalur Masuk</th>
                        <th>Beasiswa (%)</th>
                        <th>Jatah SKS</th>
                        <th>Status Bayar</th>
                        <th>Status Akademik</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_users as $u): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) ($u['username'] ?? '-')) ?></td>
                            <td><?= htmlspecialchars(strtoupper((string) ($u['nama_lengkap'] ?? '-'))) ?></td>
                            <td><?= htmlspecialchars((string) ($u['role'] ?? '-')) ?></td>
                            <td><?= htmlspecialchars((string) ($u['jalur_masuk'] ?? 'Reguler')) ?></td>
                            <td><?= (int) ($u['beasiswa_persen'] ?? ($u['potongan_spp'] ?? 0)) ?>%</td>
                            <td><?= (int) ($u['jatah_sks'] ?? ($u['max_sks'] ?? 24)) ?></td>
                            <td><?= htmlspecialchars((string) ($u['status_bayar'] ?? 'Belum Lunas')) ?></td>
                            <td><?= htmlspecialchars((string) ($u['status_akademik'] ?? 'Aktif')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="kartu-item">
                Belum ada data akun pada tabel <code>users</code>.
            </div>
        <?php endif; ?>

        <div class="bar-tombol">
            <a href="../pembayaran/keuangan.php" class="tombol-biru">Pembayaran &amp; Beasiswa</a>
            <a href="../../dashboard.php" class="tombol-kuning">Kembali ke Dashboard</a>
        </div>
    </div>
</div>

</body>
</html>