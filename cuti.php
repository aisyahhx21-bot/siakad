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

$conn->query("CREATE TABLE IF NOT EXISTS cuti (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    nim VARCHAR(20) NOT NULL,
    nama_lengkap VARCHAR(150) NOT NULL,
    semester_cuti VARCHAR(30) NOT NULL,
    alasan_cuti TEXT NOT NULL,
    status_cuti VARCHAR(30) DEFAULT 'Menunggu Persetujuan',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $semester_cuti = trim($_POST['semester_cuti'] ?? '');
    $alasan_cuti   = trim($_POST['alasan_cuti'] ?? '');
    if ($semester_cuti !== '' && $alasan_cuti !== '') {
        $stmt = $conn->prepare("INSERT INTO cuti (user_id, nim, nama_lengkap, semester_cuti, alasan_cuti) VALUES (?, ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("issss", $uid, $nim, $nama, $semester_cuti, $alasan_cuti);
            if ($stmt->execute()) {
                $pesan = "Pengajuan cuti akademik berhasil dikirim.";
            }
            $stmt->close();
        }
    }
}

$riwayat = [];
$q = $conn->query("SELECT * FROM cuti WHERE user_id = $uid ORDER BY id DESC");
if ($q) {
    while ($r = $q->fetch_assoc()) $riwayat[] = $r;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengajuan Cuti — SIAKAD STMIK PESAT NABIRE</title>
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
    <span>Cuti Akademik Mahasiswa</span>
</div>
<div class="bungkus">
    <div class="kotak">
        <h1>Pengajuan Cuti Akademik</h1>
        <?php if ($pesan !== ''): ?><div class="notif"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>
        <form method="POST">
            <div class="form-row">
                <label for="semester_cuti">Semester Cuti</label>
                <input type="text" id="semester_cuti" name="semester_cuti" value="Ganjil 2026/2027" required>
            </div>
            <div class="form-row">
                <label for="alasan_cuti">Alasan Pengajuan Cuti</label>
                <textarea id="alasan_cuti" name="alasan_cuti" rows="3" required></textarea>
            </div>
            <button type="submit">Ajukan Cuti</button>
        </form>
    </div>

    <div class="kotak">
        <h2 style="margin:0 0 12px; font-size:16px;">Riwayat Pengajuan Cuti</h2>
        <table>
            <thead>
                <tr>
                    <th>Semester</th>
                    <th>Alasan</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riwayat)): ?>
                    <tr><td colspan="3">Belum ada pengajuan cuti.</td></tr>
                <?php else: ?>
                    <?php foreach ($riwayat as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['semester_cuti']) ?></td>
                            <td><?= htmlspecialchars($r['alasan_cuti']) ?></td>
                            <td><strong><?= htmlspecialchars($r['status_cuti']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>