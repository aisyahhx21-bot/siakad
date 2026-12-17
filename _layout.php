<?php
function render_virtual_class(string $judul, string $deskripsi, string $menu_aktif): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    require_once dirname(__DIR__, 2) . '/config/koneksi.php';

    if (!isset($_SESSION['user_id'])) {
        header("Location: ../../index.php?login=1");
        exit;
    }

    $nama = $_SESSION['nama_lengkap'] ?? 'Pengguna SIAKAD';
    $role = $_SESSION['role'] ?? 'mahasiswa';

    $daftar_menu = [
        'materi.php'       => 'Materi Kuliah',
        'pengumuman.php'   => 'Pengumuman',
        'tugas.php'        => 'Tugas Kuliah',
        'ujian.php'        => 'Ujian Kelas',
        'diskusi.php'      => 'Diskusi Online',
        'agenda.php'       => 'Agenda Kelas',
        'file_sharing.php' => 'File Sharing',
        'referensi.php'    => 'Referensi',
        'forum.php'        => 'Forum Diskusi',
    ];
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($judul) ?> — Virtual Class SIAKAD</title>
        <link rel="stylesheet" href="../../assets/style.css?v=1">
    </head>
    <body>
    <div class="topbar">
        <a href="../../dashboard.php">&larr; Dashboard SIAKAD</a>
        <span>Virtual Class — <?= htmlspecialchars($nama) ?> (<?= htmlspecialchars($role) ?>)</span>
    </div>
    <div class="bungkus">
        <div class="kotak">
            <div class="nav-vc">
                <?php foreach ($daftar_menu as $file => $label): ?>
                    <a href="<?= htmlspecialchars($file) ?>" class="<?= $menu_aktif === $file ? 'aktif' : '' ?>"><?= htmlspecialchars($label) ?></a>
                <?php endforeach; ?>
            </div>
            <h1><?= htmlspecialchars($judul) ?></h1>
            <p><?= htmlspecialchars($deskripsi) ?></p>
            <div class="kartu-item">
                <strong>Ruang Kelas Semester Ganjil 2026/2027</strong>
                <p>Halaman <strong><?= htmlspecialchars($judul) ?></strong> siap digunakan untuk aktivitas perkuliahan daring/kelas pada mata kuliah aktif.</p>
            </div>
        </div>
    </div>
    </body>
    </html>
    <?php
}