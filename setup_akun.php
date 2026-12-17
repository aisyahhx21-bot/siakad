<?php
require_once __DIR__ . '/config/koneksi.php';

$password_default = 'pesat2026';
$hash = password_hash($password_default, PASSWORD_DEFAULT);

$akun_list = [
    ['12501', 'Administrator IT', 'admin', 0],
    ['22501', 'Staf Administrasi BAAK', 'administrasi', 0],
    ['32501', 'Bendahara Kampus', 'bendahara', 0],
    ['1405038201', 'Ketua Program Studi', 'kaprodi', 0],
    ['1412088501', 'Pak Deka (Dosen Tetap)', 'dosen', 0],
    ['2501057', 'Jofin Theopilus Rakinaung', 'mahasiswa', 24],
    ['2501004', 'Jendi Payung', 'mahasiswa', 24],
    ['2507051', 'Mahasiswa Beasiswa KIP', 'mahasiswa', 24],
];

$berhasil = [];
$has_mhs_tb  = ($conn->query("SHOW TABLES LIKE 'mahasiswa'")->num_rows ?? 0) > 0;
$has_dsn_tb  = ($conn->query("SHOW TABLES LIKE 'dosen'")->num_rows ?? 0) > 0;
$has_stf_tb  = ($conn->query("SHOW TABLES LIKE 'staf'")->num_rows ?? 0) > 0;

foreach ($akun_list as [$uname, $nama, $role, $sks]) {
    $del = $conn->prepare("DELETE FROM users WHERE username = ?");
    if ($del) {
        $del->bind_param("s", $uname);
        $del->execute();
        $del->close();
    }

    $ins = $conn->prepare("INSERT INTO users (username, password, nama_lengkap, role, status_akademik, jatah_sks) VALUES (?, ?, ?, ?, 'Aktif', ?)");
    if (!$ins) {
        continue;
    }
    $ins->bind_param("ssssi", $uname, $hash, $nama, $role, $sks);
    $ins->execute();
    $uid = $conn->insert_id;
    $ins->close();

    if ($role === 'mahasiswa' && $has_mhs_tb) {
        $thn   = (int) ('20' . substr($uname, 0, 2));
        $ang   = substr($uname, 2, 2);
        $urt   = substr($uname, 4, 3);
        $jalur = ($uname === '2507051') ? 'Beasiswa KIP' : 'Reguler';
        $pot   = ($uname === '2507051') ? 100 : 0;
        $sbea  = ($pot > 0) ? 'Aktif' : 'Nonaktif';

        $del_m = $conn->prepare("DELETE FROM mahasiswa WHERE nim = ?");
        if ($del_m) {
            $del_m->bind_param("s", $uname);
            $del_m->execute();
            $del_m->close();
        }

        $m = $conn->prepare("INSERT INTO mahasiswa (user_id, nim, nama_lengkap, tahun_masuk, angkatan, nomor_urut, jalur_masuk, potongan_spp, status_beasiswa, jatah_sks, status_akademik) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Aktif')");
        if ($m) {
            $m->bind_param("ississsisi", $uid, $uname, $nama, $thn, $ang, $urt, $jalur, $pot, $sbea, $sks);
            $m->execute();
            $m->close();
        }
    } elseif (in_array($role, ['dosen', 'kaprodi'], true) && $has_dsn_tb) {
        $jab = ($role === 'kaprodi') ? 'Kaprodi' : 'Dosen Tetap';
        $del_d = $conn->prepare("DELETE FROM dosen WHERE nidn = ?");
        if ($del_d) {
            $del_d->bind_param("s", $uname);
            $del_d->execute();
            $del_d->close();
        }

        $d = $conn->prepare("INSERT INTO dosen (user_id, nidn, nama_lengkap, jabatan, prodi, status_aktif) VALUES (?, ?, ?, ?, 'Informatika', 'Aktif')");
        if ($d) {
            $d->bind_param("isss", $uid, $uname, $nama, $jab);
            $d->execute();
            $d->close();
        }
    } elseif ($has_stf_tb) {
        $unit = ($role === 'admin') ? 'Admin IT' : (($role === 'administrasi') ? 'Administrasi' : 'Keuangan');
        $del_s = $conn->prepare("DELETE FROM staf WHERE nip = ?");
        if ($del_s) {
            $del_s->bind_param("s", $uname);
            $del_s->execute();
            $del_s->close();
        }

        $s = $conn->prepare("INSERT INTO staf (user_id, nip, nama_lengkap, unit_kerja, jabatan) VALUES (?, ?, ?, ?, ?)");
        if ($s) {
            $s->bind_param("issss", $uid, $uname, $nama, $unit, $nama);
            $s->execute();
            $s->close();
        }
    }

    $berhasil[] = "[$role] " . htmlspecialchars($nama) . " — ID: <strong>" . htmlspecialchars($uname) . "</strong>";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Setup Akun SIAKAD</title>
    <link rel="stylesheet" href="assets/style.css?v=5">
</head>
<body class="auth-page">
<div class="auth-card wide">
    <div class="auth-header">
        <h2>SETUP AKUN BERHASIL</h2>
        <p>Semua akun default sudah tersimpan ke database <strong>db_siakad</strong></p>
    </div>

    <div class="alert-success">
        Kata sandi untuk semua akun di bawah ini adalah: <strong><?= htmlspecialchars($password_default) ?></strong>
    </div>

    <ul class="info-list">
        <?php foreach ($berhasil as $item): ?>
            <li><?= $item ?></li>
        <?php endforeach; ?>
    </ul>

    <a href="index.php?login=1" class="btn-primary">Lanjut ke Halaman Login &rarr;</a>
</div>
</body>
</html>