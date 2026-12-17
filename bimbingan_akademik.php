<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.php?login=1");
    exit;
}

$uid      = (int) $_SESSION['user_id'];
$nim      = $_SESSION['username'] ?? '';
$nama     = $_SESSION['nama_lengkap'] ?? 'Mahasiswa';
$dosen_pa = $_SESSION['profil']['dosen_pendamping'] ?? 'GUNAWAN PRAYITNO, M.KOM';
$pesan    = '';

$conn->query("CREATE TABLE IF NOT EXISTS bimbingan_akademik (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    nim VARCHAR(20) NOT NULL,
    nama_lengkap VARCHAR(150) NOT NULL,
    dosen_pa VARCHAR(150) DEFAULT 'GUNAWAN PRAYITNO, M.KOM',
    topik VARCHAR(150) NOT NULL,
    catatan_mahasiswa TEXT NOT NULL,
    tanggapan_dosen TEXT,
    status_bimbingan VARCHAR(30) DEFAULT 'Diajukan',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $topik   = trim($_POST['topik'] ?? '');
    $catatan = trim($_POST['catatan_mahasiswa'] ?? '');
    if ($topik !== '' && $catatan !== '') {
        $stmt = $conn->prepare("INSERT INTO bimbingan_akademik (user_id, nim, nama_lengkap, dosen_pa, topik, catatan_mahasiswa) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("isssss", $uid, $nim, $nama, $dosen_pa, $topik, $catatan);
            if ($stmt->execute()) {
                $pesan = "Catatan bimbingan akademik berhasil dikirim ke Dosen PA.";
            }
            $stmt->close();
        }
    }
}

$riwayat = [];
$q = $conn->query("SELECT * FROM bimbingan_akademik WHERE user_id = $uid ORDER BY id DESC");
if ($q) {
    while ($r = $q->fetch_assoc()) $riwayat[] = $r;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bimbingan Akademik — SIAKAD STMIK PESAT NABIRE</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #eef2f7; color: #111; }
        .topbar { background: #1f2937; color: #fff; padding: 12px 24px; display: flex; justify-content: space-between; border-bottom: 3px solid #1d4ed8; }
        .topbar a { color: #e2e8f0; text-decoration: none; font-size: 13px; font-weight: bold; }
        .bungkus { max-width: 1000px; margin: 22px auto; padding: 0 16px; }
        .kotak { background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 20px; margin-bottom: 18px; }
        h1 { margin: 0 0 8px; font-size: 20px; color: #1e3a8a; }
        .form-row { margin-bottom: 12px; }
        label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 4px; }
        input, textarea { width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 13px; box-sizing: border-box; }
        button { background: #1d4ed8; color: #fff; border: none; padding: 9px 15px; border-radius: 5px; font-weight: bold; cursor: pointer; }
        .notif { background: #eff6ff; color: #1e3a8a; border: 1px solid #93c5fd; padding: 10px; border-radius: 4px; margin-bottom: 12px; font-size: 13px; }
        .item-b { border: 1px solid #e2e8f0; border-radius: 5px; padding: 12px; margin-bottom: 10px; background: #f8fafc; font-size: 13px; }
    </style>
</head>
<body>
<div class="topbar">
    <a href="../../dashboard.php">&larr; Dashboard</a>
    <span>Dosen PA: <?= htmlspecialchars($dosen_pa) ?></span>
</div>
<div class="bungkus">
    <div class="kotak">
        <h1>Bimbingan Akademik</h1>
        <p style="margin:0 0 14px; font-size:13.5px;">Dosen Pembimbing Akademik: <strong><?= htmlspecialchars($dosen_pa) ?></strong></p>
        <?php if ($pesan !== ''): ?><div class="notif"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>
        <form method="POST">
            <div class="form-row">
                <label for="topik">Topik Bimbingan</label>
                <input type="text" id="topik" name="topik" placeholder="Contoh: Konsultasi KRS Ganjil 2026/2027" required>
            </div>
            <div class="form-row">
                <label for="catatan_mahasiswa">Catatan / Pertanyaan Bimbingan</label>
                <textarea id="catatan_mahasiswa" name="catatan_mahasiswa" rows="3" required></textarea>
            </div>
            <button type="submit">Kirim Bimbingan</button>
        </form>
    </div>

    <div class="kotak">
        <h2 style="margin:0 0 12px; font-size:16px;">Riwayat Bimbingan Akademik</h2>
        <?php if (empty($riwayat)): ?>
            <p style="font-size:13px;">Belum ada catatan bimbingan akademik.</p>
        <?php else: ?>
            <?php foreach ($riwayat as $r): ?>
                <div class="item-b">
                    <strong><?= htmlspecialchars($r['topik']) ?></strong> — <em><?= htmlspecialchars($r['status_bimbingan']) ?></em>
                    <p style="margin:6px 0;"><?= nl2br(htmlspecialchars($r['catatan_mahasiswa'])) ?></p>
                    <small style="color:#475569;">Tanggapan Dosen PA: <?= htmlspecialchars($r['tanggapan_dosen'] ?: 'Menunggu tanggapan') ?></small>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>