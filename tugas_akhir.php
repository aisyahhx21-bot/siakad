<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.php?login=1");
    exit;
}

$uid  = (int) $_SESSION['user_id'];
$nim  = $_SESSION['username'] ?? '';
$nama = $_SESSION['nama_lengkap'] ?? 'Mahasiswa';
$pesan = '';

$conn->query("CREATE TABLE IF NOT EXISTS tugas_akhir (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    nim VARCHAR(20) NOT NULL,
    nama_lengkap VARCHAR(150) NOT NULL,
    judul_ta VARCHAR(255) NOT NULL,
    bidang_kajian VARCHAR(100) NOT NULL,
    calon_pembimbing VARCHAR(150) NOT NULL,
    ringkasan TEXT,
    status_ta VARCHAR(30) DEFAULT 'Menunggu Verifikasi',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul      = trim($_POST['judul_ta'] ?? '');
    $bidang     = trim($_POST['bidang_kajian'] ?? '');
    $pembimbing = trim($_POST['calon_pembimbing'] ?? '');
    $ringkasan  = trim($_POST['ringkasan'] ?? '');
    if ($judul !== '' && $bidang !== '' && $pembimbing !== '') {
        $stmt = $conn->prepare("INSERT INTO tugas_akhir (user_id, nim, nama_lengkap, judul_ta, bidang_kajian, calon_pembimbing, ringkasan) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("issssss", $uid, $nim, $nama, $judul, $bidang, $pembimbing, $ringkasan);
            if ($stmt->execute()) {
                $pesan = "Pendaftaran Tugas Akhir berhasil disimpan.";
            }
            $stmt->close();
        }
    }
}

$riwayat = [];
$q = $conn->query("SELECT * FROM tugas_akhir WHERE user_id = $uid ORDER BY id DESC");
if ($q) {
    while ($r = $q->fetch_assoc()) $riwayat[] = $r;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Tugas Akhir — SIAKAD STMIK PESAT NABIRE</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #eef2f7; color: #111; }
        .topbar { background: #1f2937; color: #fff; padding: 12px 24px; display: flex; justify-content: space-between; border-bottom: 3px solid #1d4ed8; }
        .topbar a { color: #e2e8f0; text-decoration: none; font-size: 13px; font-weight: bold; }
        .bungkus { max-width: 1000px; margin: 22px auto; padding: 0 16px; }
        .kotak { background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 20px; margin-bottom: 18px; }
        h1 { margin: 0 0 12px; font-size: 20px; color: #1e3a8a; }
        .form-row { margin-bottom: 12px; }
        label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 4px; }
        input, textarea { width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 13px; box-sizing: border-box; }
        button { background: #1d4ed8; color: #fff; border: none; padding: 9px 15px; border-radius: 5px; font-weight: bold; cursor: pointer; }
        .notif { background: #eff6ff; color: #1e3a8a; border: 1px solid #93c5fd; padding: 10px; border-radius: 4px; margin-bottom: 12px; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        th { background: #eff6ff; color: #1e3a8a; }
    </style>
</head>
<body>
<div class="topbar">
    <a href="../../dashboard.php">&larr; Dashboard</a>
    <span>Tugas Akhir / Skripsi</span>
</div>
<div class="bungkus">
    <div class="kotak">
        <h1>Pendaftaran Tugas Akhir</h1>
        <?php if ($pesan !== ''): ?><div class="notif"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>
        <form method="POST">
            <div class="form-row">
                <label for="judul_ta">Usulan Judul Tugas Akhir</label>
                <input type="text" id="judul_ta" name="judul_ta" required>
            </div>
            <div class="form-row">
                <label for="bidang_kajian">Bidang Kajian / Konsentrasi</label>
                <input type="text" id="bidang_kajian" name="bidang_kajian" placeholder="Contoh: Sistem Informasi / Jaringan / Rekayasa Perangkat Lunak" required>
            </div>
            <div class="form-row">
                <label for="calon_pembimbing">Usulan Dosen Pembimbing</label>
                <input type="text" id="calon_pembimbing" name="calon_pembimbing" required>
            </div>
            <div class="form-row">
                <label for="ringkasan">Ringkasan Rencana Penelitian</label>
                <textarea id="ringkasan" name="ringkasan" rows="3"></textarea>
            </div>
            <button type="submit">Daftar Tugas Akhir</button>
        </form>
    </div>

    <div class="kotak">
        <h2 style="margin:0 0 12px; font-size:16px;">Status Pengajuan Tugas Akhir</h2>
        <table>
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Bidang</th>
                    <th>Pembimbing</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riwayat)): ?>
                    <tr><td colspan="4">Belum ada pendaftaran tugas akhir.</td></tr>
                <?php else: ?>
                    <?php foreach ($riwayat as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['judul_ta']) ?></td>
                            <td><?= htmlspecialchars($r['bidang_kajian']) ?></td>
                            <td><?= htmlspecialchars($r['calon_pembimbing']) ?></td>
                            <td><strong><?= htmlspecialchars($r['status_ta']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>