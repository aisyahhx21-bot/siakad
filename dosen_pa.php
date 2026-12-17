<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?login=1");
    exit;
}

$uid    = (int) $_SESSION['user_id'];
$nama   = $_SESSION['nama_lengkap'] ?? 'Pengguna';
$role   = $_SESSION['role'] ?? 'mahasiswa';
$id_num = $_SESSION['username'] ?? '';

$tersedia = [];
$res_cols = $conn->query("SHOW COLUMNS FROM users");
if ($res_cols) {
    while ($c = $res_cols->fetch_assoc()) {
        $tersedia[] = $c['Field'];
    }
}

$select_cols = ['id', 'username', 'nama_lengkap', 'role'];
foreach (['dosen_pendamping', 'prodi', 'email', 'no_hp', 'foto', 'status_akademik', 'angkatan', 'tahun_masuk'] as $col) {
    if (in_array($col, $tersedia, true)) {
        $select_cols[] = "`$col`";
    }
}

$mhs = [];
$stmt_mhs = $conn->prepare("SELECT " . implode(", ", $select_cols) . " FROM users WHERE id = ? LIMIT 1");
if ($stmt_mhs) {
    $stmt_mhs->bind_param("i", $uid);
    $stmt_mhs->execute();
    $mhs = $stmt_mhs->get_result()->fetch_assoc() ?: [];
    $stmt_mhs->close();
}

$nama_dpa_target = trim((string) ($mhs['dosen_pendamping'] ?? ''));

$dosen = null;
if ($nama_dpa_target !== '') {
    $like_nama = '%' . $nama_dpa_target . '%';
    $sql_dpa = "SELECT " . implode(", ", $select_cols) . " FROM users WHERE role IN ('dosen', 'kaprodi') AND (nama_lengkap = ? OR username = ? OR nama_lengkap LIKE ?) LIMIT 1";
    $stmt_dpa = $conn->prepare($sql_dpa);
    if ($stmt_dpa) {
        $stmt_dpa->bind_param("sss", $nama_dpa_target, $nama_dpa_target, $like_nama);
        $stmt_dpa->execute();
        $dosen = $stmt_dpa->get_result()->fetch_assoc() ?: null;
        $stmt_dpa->close();
    }
}

if (!$dosen) {
    $res_first_dsn = $conn->query("SELECT " . implode(", ", $select_cols) . " FROM users WHERE role IN ('dosen', 'kaprodi') ORDER BY id ASC LIMIT 1");
    if ($res_first_dsn && $res_first_dsn->num_rows > 0) {
        $dosen = $res_first_dsn->fetch_assoc();
    }
}

$dpa_nama     = $dosen['nama_lengkap'] ?? ($nama_dpa_target !== '' ? $nama_dpa_target : 'GUNAWAN PRAYITNO, M.KOM');
$dpa_nidn     = $dosen['username'] ?? '-';
$dpa_role     = strtoupper((string) ($dosen['role'] ?? 'DOSEN PA'));
$dpa_prodi    = $dosen['prodi'] ?? ($mhs['prodi'] ?? 'Informatika');
$dpa_email    = $dosen['email'] ?? '-';
$dpa_hp       = $dosen['no_hp'] ?? '-';
$dpa_foto     = trim((string) ($dosen['foto'] ?? ''));
$dpa_foto_url = ($dpa_foto !== '' && file_exists(__DIR__ . '/uploads/foto/' . $dpa_foto))
    ? 'uploads/foto/' . rawurlencode($dpa_foto)
    : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Dosen Pendamping (PA) — SIAKAD STMIK PESAT NABIRE</title>
    <link rel="stylesheet" href="assets/style.css?v=5">
</head>
<body>

<header class="topbar">
    <a href="dashboard.php">SIAKAD STMIK PESAT NABIRE</a>
    <div class="info-kanan">
        <span><?= htmlspecialchars($nama) ?></span>
        <a href="profile.php">Profil Saya</a>
        <a href="logout.php" class="link-keluar">Keluar</a>
    </div>
</header>

<div class="bungkus">
    <div class="kotak">
        <div class="baris-judul">
            <h1>Profil Dosen Pendamping Akademik</h1>
            <a href="dashboard.php" class="tombol-kuning">&larr; Kembali ke Dashboard</a>
        </div>

        <div class="grid-profil">
            <div>
                <div class="avatar-lg">
                    <?php if ($dpa_foto_url !== ''): ?>
                        <img src="<?= htmlspecialchars($dpa_foto_url) ?>" alt="Foto Dosen PA">
                    <?php else: ?>
                        <span>&#128100;</span>
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <h2><?= htmlspecialchars(strtoupper($dpa_nama)) ?></h2>
                <p>
                    Peran: <strong><?= htmlspecialchars($dpa_role) ?></strong> &nbsp;|&nbsp;
                    Program Studi: <strong><?= htmlspecialchars($dpa_prodi) ?></strong>
                </p>

                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">NIDN / Nomor Induk</div>
                        <div class="info-val"><?= htmlspecialchars($dpa_nidn) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Program Studi</div>
                        <div class="info-val"><?= htmlspecialchars($dpa_prodi) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email</div>
                        <div class="info-val"><?= htmlspecialchars($dpa_email) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Nomor HP</div>
                        <div class="info-val"><?= htmlspecialchars($dpa_hp) ?></div>
                    </div>
                </div>

                <div class="catatan-kunci">
                    Mahasiswa bimbingan: <strong><?= htmlspecialchars($nama) ?></strong> (NIM: <strong><?= htmlspecialchars($id_num) ?></strong>).
                    Jika nama dosen PA perlu diperbarui, silakan hubungi Kaprodi atau cek menu <a href="profile.php">Profil Saya</a>.
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>