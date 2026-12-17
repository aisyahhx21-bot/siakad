<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.php?login=1");
    exit;
}

$uid  = (int) $_SESSION['user_id'];
$nama = $_SESSION['nama_lengkap'] ?? 'Mahasiswa';
$rows = [];

$cek = $conn->query("SHOW TABLES LIKE 'mbkm'");
if ($cek && $cek->num_rows > 0) {
    $res = $conn->query("SELECT * FROM mbkm WHERE user_id = $uid ORDER BY id DESC");
    if ($res) {
        while ($r = $res->fetch_assoc()) $rows[] = $r;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengumuman Seleksi MBKM — SIAKAD STMIK PESAT NABIRE</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #eef2f7; color: #111; }
        .topbar { background: #1f2937; color: #fff; padding: 12px 24px; display: flex; justify-content: space-between; border-bottom: 3px solid #1d4ed8; }
        .topbar a { color: #e2e8f0; text-decoration: none; font-size: 13px; font-weight: bold; }
        .bungkus { max-width: 1000px; margin: 22px auto; padding: 0 16px; }
        .kotak { background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 20px; }
        h1 { margin: 0 0 8px; font-size: 20px; color: #1e3a8a; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; margin-top: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        th { background: #eff6ff; color: #1e3a8a; }
    </style>
</head>
<body>
<div class="topbar">
    <a href="../../dashboard.php">&larr; Dashboard</a>
    <a href="mbkm_daftar.php">Pendaftaran MBKM &rarr;</a>
</div>
<div class="bungkus">
    <div class="kotak">
        <h1>Pengumuman Seleksi MBKM</h1>
        <p>Peserta: <strong><?= htmlspecialchars($nama) ?></strong> — Semester Aktif: Ganjil 2026/2027.</p>
        <table>
            <thead>
                <tr>
                    <th>Program MBKM</th>
                    <th>Mitra / Instansi</th>
                    <th>Status Seleksi</th>
                    <th>Catatan Panitia</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="4">Belum ada data pengajuan MBKM untuk akun ini. Silakan daftar melalui menu Pendaftaran MBKM.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['program_mbkm']) ?></td>
                            <td><?= htmlspecialchars($row['mitra_instansi']) ?></td>
                            <td><strong><?= htmlspecialchars($row['status_seleksi']) ?></strong></td>
                            <td><?= htmlspecialchars($row['catatan_seleksi'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>