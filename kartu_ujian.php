<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.php?login=1");
    exit;
}

$nama = $_SESSION['nama_lengkap'] ?? 'Mahasiswa';
$nim  = $_SESSION['username'] ?? '';
$profil = $_SESSION['profil'] ?? [];
$prodi = $profil['prodi'] ?? 'Informatika';
$status_bayar = $profil['status_bayar'] ?? 'Belum Lunas';

$mk_list = [];
$cek_mk = $conn->query("SHOW TABLES LIKE 'matakuliah'");
if ($cek_mk && $cek_mk->num_rows > 0) {
    $res_mk = $conn->query("SELECT * FROM matakuliah LIMIT 15");
    if ($res_mk) {
        while ($m = $res_mk->fetch_assoc()) $mk_list[] = $m;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Kartu Ujian — SIAKAD STMIK PESAT NABIRE</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #eef2f7; color: #111; }
        .topbar { background: #1f2937; color: #fff; padding: 12px 24px; display: flex; justify-content: space-between; border-bottom: 3px solid #1d4ed8; }
        .topbar a { color: #e2e8f0; text-decoration: none; font-size: 13px; font-weight: bold; }
        .bungkus { max-width: 1000px; margin: 22px auto; padding: 0 16px; }
        .kotak { background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 22px; }
        h1 { margin: 0 0 6px; font-size: 20px; color: #1e3a8a; }
        .meta { font-size: 13.5px; margin-bottom: 14px; line-height: 1.6; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        th { background: #eff6ff; color: #1e3a8a; }
        .btn-cetak { margin-top: 14px; background: #1d4ed8; color: #fff; border: none; padding: 9px 16px; border-radius: 5px; font-weight: bold; cursor: pointer; }
        @media print { .topbar, .btn-cetak { display: none; } body { background: #fff; } .kotak { border: none; } }
    </style>
</head>
<body>
<div class="topbar">
    <a href="../../dashboard.php">&larr; Dashboard</a>
    <span>Kartu Ujian — Ganjil 2026/2027</span>
</div>
<div class="bungkus">
    <div class="kotak">
        <h1>KARTU UJIAN — STMIK PESAT NABIRE</h1>
        <div class="meta">
            <strong>Nama:</strong> <?= htmlspecialchars($nama) ?><br>
            <strong>NIM / ID:</strong> <?= htmlspecialchars($nim) ?> | <strong>Prodi:</strong> <?= htmlspecialchars($prodi) ?><br>
            <strong>Semester:</strong> Ganjil 2026/2027 | <strong>Status Bayar:</strong> <?= htmlspecialchars($status_bayar) ?>
        </div>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Mata Kuliah</th>
                    <th>SKS</th>
                    <th>Paraf Pengawas</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($mk_list)): ?>
                    <tr><td colspan="4">Daftar mata kuliah ujian akan tampil sesuai KRS aktif pada semester berjalan.</td></tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($mk_list as $mk): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($mk['nama_mk'] ?? ($mk['matakuliah'] ?? ($mk['kode_mk'] ?? 'Mata Kuliah'))) ?></td>
                            <td><?= htmlspecialchars((string) ($mk['sks'] ?? '-')) ?></td>
                            <td></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <button type="button" class="btn-cetak" onclick="window.print()">Cetak Kartu Ujian</button>
    </div>
</div>
</body>
</html>