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
$error = '';

$conn->query("CREATE TABLE IF NOT EXISTS mbkm (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    nim VARCHAR(20) NOT NULL,
    nama_lengkap VARCHAR(150) NOT NULL,
    program_mbkm VARCHAR(100) NOT NULL,
    mitra_instansi VARCHAR(150) NOT NULL,
    semester VARCHAR(30) DEFAULT 'Ganjil 2026/2027',
    alasan TEXT,
    status_seleksi VARCHAR(30) DEFAULT 'Menunggu Seleksi',
    catatan_seleksi VARCHAR(255) DEFAULT 'Berkas sedang diverifikasi panitia MBKM',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $program = trim($_POST['program_mbkm'] ?? '');
    $mitra   = trim($_POST['mitra_instansi'] ?? '');
    $alasan  = trim($_POST['alasan'] ?? '');

    if ($program === '' || $mitra === '') {
        $error = "Program MBKM dan nama instansi/mitra wajib diisi.";
    } else {
        $stmt = $conn->prepare("INSERT INTO mbkm (user_id, nim, nama_lengkap, program_mbkm, mitra_instansi, alasan) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("isssss", $uid, $nim, $nama, $program, $mitra, $alasan);
            if ($stmt->execute()) {
                $pesan = "Pendaftaran MBKM berhasil dikirim.";
            } else {
                $error = "Gagal menyimpan pendaftaran MBKM.";
            }
            $stmt->close();
        }
    }
}

$riwayat = [];
$q = $conn->query("SELECT * FROM mbkm WHERE user_id = $uid ORDER BY id DESC");
if ($q) {
    while ($row = $q->fetch_assoc()) $riwayat[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran MBKM — SIAKAD STMIK PESAT NABIRE</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #eef2f7; color: #111; }
        .topbar { background: #1f2937; color: #fff; padding: 12px 24px; display: flex; justify-content: space-between; border-bottom: 3px solid #1d4ed8; }
        .topbar a { color: #e2e8f0; text-decoration: none; font-size: 13px; font-weight: bold; }
        .bungkus { max-width: 1000px; margin: 22px auto; padding: 0 16px; }
        .kotak { background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 20px; margin-bottom: 18px; }
        h1 { margin: 0 0 14px; font-size: 20px; color: #1e3a8a; }
        .form-row { margin-bottom: 12px; }
        label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 4px; }
        input, select, textarea { width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 13px; box-sizing: border-box; }
        button { background: #1d4ed8; color: #fff; border: none; padding: 9px 15px; border-radius: 5px; font-weight: bold; cursor: pointer; }
        .notif-ok { background: #eff6ff; color: #1e3a8a; border: 1px solid #93c5fd; padding: 10px; border-radius: 4px; margin-bottom: 12px; font-size: 13px; }
        .notif-err { background: #fef2f2; color: #991b1b; border: 1px solid #fca5a5; padding: 10px; border-radius: 4px; margin-bottom: 12px; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        th { background: #eff6ff; color: #1e3a8a; }
    </style>
</head>
<body>
<div class="topbar">
    <a href="../../dashboard.php">&larr; Dashboard</a>
    <a href="mbkm_seleksi.php">Pengumuman Seleksi MBKM &rarr;</a>
</div>
<div class="bungkus">
    <div class="kotak">
        <h1>Pendaftaran Program MBKM</h1>
        <?php if ($pesan !== ''): ?><div class="notif-ok"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>
        <?php if ($error !== ''): ?><div class="notif-err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="POST">
            <div class="form-row">
                <label for="program_mbkm">Jenis Program MBKM</label>
                <select id="program_mbkm" name="program_mbkm" required>
                    <option value="">-- Pilih Program --</option>
                    <option value="Magang / Praktik Kerja Industri">Magang / Praktik Kerja Industri</option>
                    <option value="Studi Independen Bersertifikat">Studi Independen Bersertifikat</option>
                    <option value="Asistensi Mengajar di Satuan Pendidikan">Asistensi Mengajar di Satuan Pendidikan</option>
                    <option value="Penelitian / Riset">Penelitian / Riset</option>
                    <option value="Proyek Kemanusiaan / Membangun Desa">Proyek Kemanusiaan / Membangun Desa</option>
                </select>
            </div>
            <div class="form-row">
                <label for="mitra_instansi">Nama Instansi / Mitra / Lokasi</label>
                <input type="text" id="mitra_instansi" name="mitra_instansi" placeholder="Contoh: Instansi / Perusahaan / Sekolah di Nabire" required>
            </div>
            <div class="form-row">
                <label for="alasan">Rencana Kegiatan / Alasan Pengajuan</label>
                <textarea id="alasan" name="alasan" rows="3" placeholder="Jelaskan rencana kegiatan MBKM kamu..."></textarea>
            </div>
            <button type="submit">Kirim Pendaftaran MBKM</button>
        </form>
    </div>

    <div class="kotak">
        <h2 style="margin:0 0 12px; font-size:16px; color:#1e293b;">Riwayat Pendaftaran MBKM Saya</h2>
        <table>
            <thead>
                <tr>
                    <th>Program</th>
                    <th>Mitra / Instansi</th>
                    <th>Semester</th>
                    <th>Status Seleksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riwayat)): ?>
                    <tr><td colspan="4">Belum ada pendaftaran MBKM.</td></tr>
                <?php else: ?>
                    <?php foreach ($riwayat as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['program_mbkm']) ?></td>
                            <td><?= htmlspecialchars($r['mitra_instansi']) ?></td>
                            <td><?= htmlspecialchars($r['semester']) ?></td>
                            <td><strong><?= htmlspecialchars($r['status_seleksi']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>