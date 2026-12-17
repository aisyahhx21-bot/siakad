<?php
session_start();

$sudah_login = isset($_SESSION['user_id']);
$nama_user   = $_SESSION['nama_lengkap'] ?? '';
$role_user   = $_SESSION['role'] ?? '';

$logo_utama = file_exists(__DIR__ . '/assets/logo.svg')
    ? 'assets/logo.svg'
    : (file_exists(__DIR__ . '/assets/logo.png') ? 'assets/logo.png' : '');

$icon_gerbang = 'assets/icons/gerbang-kampus.svg';
$has_icon_gerbang = file_exists(__DIR__ . '/' . $icon_gerbang);

$icon_akademik = 'assets/icons/akademik.svg';
$has_icon_akademik = file_exists(__DIR__ . '/' . $icon_akademik);

$icon_keuangan = 'assets/icons/keuangan.svg';
$has_icon_keuangan = file_exists(__DIR__ . '/' . $icon_keuangan);

$icon_registrasi = 'assets/icons/registrasi.svg';
$has_icon_registrasi = file_exists(__DIR__ . '/' . $icon_registrasi);

$icon_administrasi = 'assets/icons/administrasi.svg';
$has_icon_administrasi = file_exists(__DIR__ . '/' . $icon_administrasi);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal SIAKAD — STMIK PESAT NABIRE</title>
    <link rel="stylesheet" href="assets/style.css?v=5">
</head>
<body>

<div class="topbar-portal">
    <a href="portal.php" class="brand-portal">
        <?php if ($logo_utama !== ''): ?>
            <img src="<?= htmlspecialchars($logo_utama) ?>" alt="Logo STMIK PESAT NABIRE">
        <?php endif; ?>
        <span>SIAKAD STMIK PESAT NABIRE</span>
    </a>

    <div class="aksi-atas">
        <?php if ($sudah_login): ?>
            <span>Login: <strong><?= htmlspecialchars($nama_user) ?></strong></span>
            <a href="dashboard.php" class="btn-masuk">Buka Dashboard</a>
            <a href="logout.php" class="btn-daftar">Keluar</a>
        <?php else: ?>
            <a href="index.php?login=1" class="btn-masuk">Masuk</a>
            <a href="register.php" class="btn-daftar">Daftar Akun</a>
        <?php endif; ?>
    </div>
</div>

<div class="bungkus">
    <div class="banner-kampus">
        <div>
            <h1>Portal Akademik Terpadu STMIK PESAT NABIRE</h1>
            <p>Akses layanan perkuliahan, administrasi akademik, informasi keuangan &amp; beasiswa, serta pendaftaran akun kampus.</p>
        </div>
        <div>
            <?php if ($sudah_login): ?>
                <a href="dashboard.php" class="btn-masuk">Masuk ke Dashboard</a>
            <?php else: ?>
                <a href="index.php?login=1" class="btn-masuk">Login SIAKAD</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="judul-seksi">
        <?php if ($has_icon_gerbang): ?>
            <img src="<?= htmlspecialchars($icon_gerbang) ?>" alt="Logo Gerbang Layanan Kampus" class="logo-seksi">
        <?php else: ?>
            <svg class="logo-seksi" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect width="40" height="40" rx="8" fill="#fef9c3" stroke="#facc15" stroke-width="2"/>
                <path d="M9 17L20 10L31 17" stroke="#1e3a8a" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                <rect x="11" y="17" width="4" height="13" rx="1" fill="#1d4ed8"/>
                <rect x="25" y="17" width="4" height="13" rx="1" fill="#1d4ed8"/>
                <path d="M17 30V22C17 20.3431 18.3431 19 20 19C21.6569 19 23 20.3431 23 22V30" stroke="#1e3a8a" stroke-width="2.2" stroke-linecap="round"/>
                <path d="M8 30H32" stroke="#1e3a8a" stroke-width="2.2" stroke-linecap="round"/>
            </svg>
        <?php endif; ?>
        <h2>Gerbang Layanan Kampus</h2>
    </div>

    <div class="grid-layanan">
        <div class="kartu-layanan">
            <div>
                <?php if ($has_icon_akademik): ?>
                    <img src="<?= htmlspecialchars($icon_akademik) ?>" alt="Logo Layanan Akademik" class="ikon-layanan">
                <?php else: ?>
                    <svg class="ikon-layanan" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect width="36" height="36" rx="8" fill="#eff6ff" stroke="#93c5fd" stroke-width="1.5"/>
                        <path d="M6 14.5L18 9L30 14.5L18 20L6 14.5Z" fill="#1d4ed8"/>
                        <path d="M11 17.5V23.2C11 23.2 14.2 26 18 26C21.8 26 25 23.2 25 23.2V17.5L18 20.8L11 17.5Z" fill="#facc15" stroke="#1e3a8a" stroke-width="1.2"/>
                    </svg>
                <?php endif; ?>
                <h3>Layanan Akademik (KRS &amp; KHS)</h3>
                <p>Pengisian Kartu Rencana Studi, perwalian Dosen PA, jadwal kuliah, presensi, serta kartu hasil studi dan nilai mahasiswa.</p>
            </div>
            <a href="<?= $sudah_login ? 'modules/akademik/krs.php' : 'index.php?login=1' ?>" class="tautan-kartu">Akses Akademik &rarr;</a>
        </div>

        <div class="kartu-layanan">
            <div>
                <?php if ($has_icon_keuangan): ?>
                    <img src="<?= htmlspecialchars($icon_keuangan) ?>" alt="Logo Keuangan & Beasiswa" class="ikon-layanan">
                <?php else: ?>
                    <svg class="ikon-layanan" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect width="36" height="36" rx="8" fill="#eff6ff" stroke="#93c5fd" stroke-width="1.5"/>
                        <rect x="7" y="11" width="22" height="14" rx="2.5" fill="#1d4ed8"/>
                        <rect x="21" y="15.5" width="8" height="5" rx="1.5" fill="#fef9c3" stroke="#eab308" stroke-width="1"/>
                        <circle cx="23.5" cy="18" r="1.1" fill="#1e3a8a"/>
                    </svg>
                <?php endif; ?>
                <h3>Keuangan &amp; Beasiswa</h3>
                <p>Informasi tagihan pembayaran kuliah, status beasiswa dan potongan biaya, serta riwayat transaksi akademik.</p>
            </div>
            <a href="<?= $sudah_login ? 'modules/pembayaran/keuangan.php' : 'index.php?login=1' ?>" class="tautan-kartu">Akses Keuangan &rarr;</a>
        </div>

        <div class="kartu-layanan">
            <div>
                <?php if ($has_icon_registrasi): ?>
                    <img src="<?= htmlspecialchars($icon_registrasi) ?>" alt="Logo Registrasi Mahasiswa Baru" class="ikon-layanan">
                <?php else: ?>
                    <svg class="ikon-layanan" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect width="36" height="36" rx="8" fill="#eff6ff" stroke="#93c5fd" stroke-width="1.5"/>
                        <circle cx="15.5" cy="13.5" r="4" fill="#1d4ed8"/>
                        <path d="M8.5 25C8.5 21.4 11.6 19 15.5 19C19.4 19 22.5 21.4 22.5 25" fill="#1e3a8a"/>
                        <path d="M25.5 13V19M22.5 16H28.5" stroke="#eab308" stroke-width="2.5" stroke-linecap="round"/>
                    </svg>
                <?php endif; ?>
                <h3>Registrasi Mahasiswa Baru</h3>
                <p>Pendaftaran dan aktivasi akun mahasiswa baru menggunakan nomor induk sesuai ketentuan kampus dan jalur masuk.</p>
            </div>
            <a href="register.php" class="tautan-kartu">Daftar Akun Baru &rarr;</a>
        </div>

        <div class="kartu-layanan">
            <div>
                <?php if ($has_icon_administrasi): ?>
                    <img src="<?= htmlspecialchars($icon_administrasi) ?>" alt="Logo Administrasi & Data Induk" class="ikon-layanan">
                <?php else: ?>
                    <svg class="ikon-layanan" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect width="36" height="36" rx="8" fill="#eff6ff" stroke="#93c5fd" stroke-width="1.5"/>
                        <ellipse cx="18" cy="11.5" rx="8" ry="3.2" fill="#facc15" stroke="#1e3a8a" stroke-width="1.2"/>
                        <path d="M10 11.5V17.5C10 19.3 13.6 20.7 18 20.7C22.4 20.7 26 19.3 26 17.5V11.5" fill="#2563eb"/>
                        <path d="M10 17.5V23.5C10 25.3 13.6 26.7 18 26.7C22.4 26.7 26 25.3 26 23.5V17.5" fill="#1e3a8a"/>
                    </svg>
                <?php endif; ?>
                <h3>Administrasi &amp; Data Induk</h3>
                <p>Pengelolaan akun pengguna, peran akses, jatah SKS, status beasiswa, dan data induk akademik kampus.</p>
            </div>
            <a href="<?= ($sudah_login && in_array($role_user, ['admin', 'administrasi', 'baak', 'staf', 'kaprodi'], true)) ? 'modules/registrasi/users.php' : 'index.php?login=1' ?>" class="tautan-kartu">Akses Administrasi &rarr;</a>
        </div>
    </div>
</div>

</body>
</html>