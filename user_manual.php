<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?login=1");
    exit;
}

$nama = $_SESSION['nama_lengkap'] ?? 'Pengguna SIAKAD';
$role = $_SESSION['role'] ?? 'mahasiswa';
$tab  = $_GET['peran'] ?? ($role === 'mahasiswa' ? 'mahasiswa' : ($role === 'dosen' || $role === 'kaprodi' ? 'dosen' : 'admin'));
if (!in_array($tab, ['mahasiswa', 'dosen', 'admin'], true)) {
    $tab = 'mahasiswa';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Manual SIAKAD — STMIK PESAT NABIRE</title>
    <link rel="stylesheet" href="assets/style.css?v=5">
</head>
<body>

<div class="topbar-manual">
    <a href="dashboard.php">&larr; Kembali ke Dashboard</a>
    <span>User Manual — <?= htmlspecialchars($nama) ?></span>
</div>

<div class="bungkus">
    <div class="kotak">
        <h1>User Manual &amp; Tutor Penggunaan SIAKAD</h1>
        <p>Panduan langkah demi langkah menggunakan Portal, Dashboard, Modul Akademik (KRS, Kartu Ujian, KHS, Transkrip, MBKM, Bimbingan Akademik, Cuti, Tugas Akhir), dan Virtual Class STMIK PESAT NABIRE.</p>

        <div class="tab-bar">
            <a href="user_manual.php?peran=mahasiswa" class="tab-btn <?= $tab === 'mahasiswa' ? 'aktif' : '' ?>">1. Tutor Mahasiswa</a>
            <a href="user_manual.php?peran=dosen" class="tab-btn <?= $tab === 'dosen' ? 'aktif' : '' ?>">2. Tutor Dosen &amp; Kaprodi</a>
            <a href="user_manual.php?peran=admin" class="tab-btn <?= $tab === 'admin' ? 'aktif' : '' ?>">3. Tutor Admin &amp; Staf</a>
        </div>

        <?php if ($tab === 'mahasiswa'): ?>
            <div class="langkah">
                <h3>Langkah 1 — Login &amp; Cek Status di Dashboard</h3>
                <p>Buka <code>portal.php</code> atau <code>index.php?login=1</code>, masukkan NIM 7 digit dan kata sandi (kombinasi huruf dan angka). Di <code>dashboard.php</code>, periksa Status Akademik, Status Bayar, Dosen PA, Jatah SKS, Periode KRS, Total SKS Ditempuh, dan IP Komulatif.</p>
            </div>
            <div class="langkah">
                <h3>Langkah 2 — Perbarui Foto Profil</h3>
                <p>Klik ikon foto di pojok kanan atas atau menu <strong>KEMAHASISWAAN &rarr; Profil, Identitas &amp; Foto</strong> untuk mengunggah atau mengganti foto profil kamu. Data identitas utama dikunci dan dikelola oleh Kaprodi.</p>
            </div>
            <div class="langkah">
                <h3>Langkah 3 — Pengisian KRS, Bimbingan Akademik &amp; Kartu Ujian</h3>
                <p>Masuk ke <strong>ACADEMICS &rarr; Pengisian KRS</strong> untuk memilih mata kuliah sesuai jatah SKS dan periode KRS, lakukan konsultasi di <strong>Bimbingan Akademik</strong>, lalu cetak bukti ujian di <strong>Cetak Kartu Ujian</strong> sebelum jadwal ujian dimulai.</p>
            </div>
            <div class="langkah">
                <h3>Langkah 4 — KHS, Transkrip Nilai, MBKM, Cuti &amp; Tugas Akhir</h3>
                <p>Pantau nilai semester di <strong>Kartu Hasil Studi (KHS)</strong> dan rekap nilai keseluruhan di <strong>Transkrip Nilai</strong>. Gunakan menu <strong>Pendaftaran MBKM</strong> dan <strong>Pengumuman Seleksi MBKM</strong> untuk program MBKM, <strong>Pengajuan Cuti</strong> bila ingin mengambil cuti kuliah, serta <strong>Pendaftaran Tugas Akhir</strong> saat memasuki tahap penyusunan tugas akhir.</p>
            </div>
            <div class="langkah">
                <h3>Langkah 5 — Aktivitas di Virtual Class</h3>
                <p>Buka menu <strong>VIRTUAL CLASS</strong> untuk mengunduh <strong>Materi Kuliah</strong> dan <strong>File Sharing</strong>, membaca <strong>Pengumuman</strong> &amp; <strong>Agenda Kelas</strong>, mengecek <strong>Referensi</strong>, mengerjakan <strong>Tugas Kuliah</strong> &amp; <strong>Ujian Kelas</strong>, serta berpartisipasi di <strong>Diskusi Online</strong> dan <strong>Forum Diskusi</strong>.</p>
            </div>
        <?php elseif ($tab === 'dosen'): ?>
            <div class="langkah">
                <h3>Langkah 1 — Login dengan NIDN</h3>
                <p>Masuk menggunakan nomor induk 10 digit (NIDN) dan kata sandi terdaftar untuk mengakses menu khusus dosen/kaprodi.</p>
            </div>
            <div class="langkah">
                <h3>Langkah 2 — Validasi KRS, Bimbingan Akademik &amp; Input Nilai</h3>
                <p>Periksa pengajuan rencana studi mahasiswa bimbingan pada <strong>Validasi KRS</strong>, catat arahan perwalian di <strong>Bimbingan Akademik</strong>, dan masukkan nilai mahasiswa melalui <strong>Input Nilai</strong> agar otomatis memperbarui KHS, Transkrip, SKS, dan IPK.</p>
            </div>
            <div class="langkah">
                <h3>Langkah 3 — Mengelola Kelas di Virtual Class</h3>
                <p>Unggah <strong>Materi Kuliah</strong>, <strong>File Sharing</strong>, dan <strong>Referensi</strong>, pasang <strong>Pengumuman</strong> &amp; <strong>Agenda Kelas</strong>, buat <strong>Tugas Kuliah</strong> &amp; <strong>Ujian Kelas</strong>, serta pandu mahasiswa di <strong>Diskusi Online</strong> dan <strong>Forum Diskusi</strong>.</p>
            </div>
        <?php else: ?>
            <div class="langkah">
                <h3>Langkah 1 — Login dengan ID Staf (5 Digit)</h3>
                <p>Masuk menggunakan ID staf 5 digit untuk mengelola akun pengguna, peran, status pembayaran, jalur masuk/beasiswa, dan jatah SKS di <strong>Manajemen Akun &amp; Beasiswa</strong>.</p>
            </div>
            <div class="langkah">
                <h3>Langkah 2 — Sinkronisasi Akademik, MBKM, Cuti &amp; Tugas Akhir</h3>
                <p>Pastikan periode KRS/revisi KRS, status akademik (termasuk pengajuan cuti), pengumuman seleksi MBKM, pencetakan kartu ujian, transkrip nilai, dan pendaftaran tugas akhir berjalan sesuai jadwal akademik kampus.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>