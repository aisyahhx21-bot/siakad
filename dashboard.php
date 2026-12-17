<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?login=1");
    exit;
}

$uid    = (int) $_SESSION['user_id'];
$nama   = $_SESSION['nama_lengkap'] ?? 'JOFIN THEOPILUS RAKINAUNG';
$role   = strtolower(trim((string) ($_SESSION['role'] ?? 'mahasiswa')));
$id_num = $_SESSION['username'] ?? '';
$profil = $_SESSION['profil'] ?? [];

$tersedia = [];
$res_cols = $conn->query("SHOW COLUMNS FROM users");
if ($res_cols) {
    while ($c = $res_cols->fetch_assoc()) {
        $tersedia[] = $c['Field'];
    }
}

$select_cols = ['id', 'username', 'nama_lengkap', 'role'];
$opsional_cols = [
    'status_akademik', 'status_bayar', 'dosen_pendamping',
    'periode_sks', 'periode_revisi_sks', 'sks_ditempuh', 'ipk',
    'jalur_masuk', 'status_beasiswa', 'beasiswa_persen', 'potongan_spp',
    'max_sks', 'jatah_sks', 'prodi', 'tahun_masuk', 'angkatan', 'foto'
];
foreach ($opsional_cols as $col) {
    if (in_array($col, $tersedia, true)) {
        $select_cols[] = "`$col`";
    }
}

$stmt_u = $conn->prepare("SELECT " . implode(", ", $select_cols) . " FROM users WHERE id = ? LIMIT 1");
if ($stmt_u) {
    $stmt_u->bind_param("i", $uid);
    $stmt_u->execute();
    $u_db = $stmt_u->get_result()->fetch_assoc();
    $stmt_u->close();
    if ($u_db) {
        $nama   = $u_db['nama_lengkap'] ?? $nama;
        $role   = strtolower(trim((string) ($u_db['role'] ?? $role)));
        $id_num = $u_db['username'] ?? $id_num;
        $profil = array_merge($profil, $u_db);
        $_SESSION['nama_lengkap'] = $nama;
        $_SESSION['role']         = $role;
        $_SESSION['profil']       = $profil;
    }
}

$sks_ditempuh = (int) ($profil['sks_ditempuh'] ?? 0);
$ipk_val      = (float) ($profil['ipk'] ?? 0.00);

$nilai_cols = [];
$cek_nilai_tb = $conn->query("SHOW TABLES LIKE 'nilai'");
if ($cek_nilai_tb && $cek_nilai_tb->num_rows > 0) {
    $res_nilai_cols = $conn->query("SHOW COLUMNS FROM nilai");
    if ($res_nilai_cols) {
        while ($nc = $res_nilai_cols->fetch_assoc()) {
            $nilai_cols[] = $nc['Field'];
        }
    }
}

$mk_cols = [];
$cek_mk_tb = $conn->query("SHOW TABLES LIKE 'matakuliah'");
if ($cek_mk_tb && $cek_mk_tb->num_rows > 0) {
    $res_mk_cols = $conn->query("SHOW COLUMNS FROM matakuliah");
    if ($res_mk_cols) {
        while ($mc = $res_mk_cols->fetch_assoc()) {
            $mk_cols[] = $mc['Field'];
        }
    }
}

if ($role === 'mahasiswa' && !empty($nilai_cols) && in_array('sks', $mk_cols, true)) {
    $join_col = in_array('matakuliah_id', $nilai_cols, true)
        ? 'n.matakuliah_id = m.id'
        : (in_array('mk_id', $nilai_cols, true)
            ? 'n.mk_id = m.id'
            : ((in_array('kode_mk', $nilai_cols, true) && in_array('kode_mk', $mk_cols, true)) ? 'n.kode_mk = m.kode_mk' : ''));

    $mhs_conds = [];
    if (in_array('mahasiswa_id', $nilai_cols, true)) $mhs_conds[] = "n.mahasiswa_id = $uid";
    if (in_array('user_id', $nilai_cols, true))      $mhs_conds[] = "n.user_id = $uid";
    if (in_array('nim', $nilai_cols, true) && $id_num !== '') {
        $mhs_conds[] = "n.nim = '" . $conn->real_escape_string((string) $id_num) . "'";
    }

    if ($join_col !== '' && !empty($mhs_conds)) {
        $sql_ipk = "SELECT n.*, m.sks FROM nilai n LEFT JOIN matakuliah m ON $join_col WHERE (" . implode(" OR ", $mhs_conds) . ")";
        $res_ipk = $conn->query($sql_ipk);
        if ($res_ipk && $res_ipk->num_rows > 0) {
            $tot_sks = 0;
            $tot_bobot = 0.0;
            $bobot_map = ['A' => 4.0, 'B+' => 3.5, 'B' => 3.0, 'C+' => 2.5, 'C' => 2.0, 'D' => 1.0, 'E' => 0.0];
            while ($r = $res_ipk->fetch_assoc()) {
                $s = (int) ($r['sks'] ?? 0);
                $g = strtoupper(trim((string) ($r['grade'] ?? ($r['nilai_huruf'] ?? ($r['huruf'] ?? '')))));
                if ($g === '' && isset($r['nilai_angka']) && is_numeric($r['nilai_angka'])) {
                    $na = (float) $r['nilai_angka'];
                    if ($na >= 85) $g = 'A';
                    elseif ($na >= 80) $g = 'B+';
                    elseif ($na >= 75) $g = 'B';
                    elseif ($na >= 70) $g = 'C+';
                    elseif ($na >= 65) $g = 'C';
                    elseif ($na >= 55) $g = 'D';
                    else $g = 'E';
                }
                if ($s > 0 && isset($bobot_map[$g])) {
                    $tot_sks += $s;
                    $tot_bobot += ($s * $bobot_map[$g]);
                }
            }
            if ($tot_sks > 0) {
                $sks_ditempuh = $tot_sks;
                $ipk_val = round($tot_bobot / $tot_sks, 2);
            }
        }
    }
}

$status_akademik = trim((string) ($profil['status_akademik'] ?? '')) ?: 'Aktif';
$status_bayar    = trim((string) ($profil['status_bayar'] ?? ''));

$tabel_bayar_kandidat = ['pembayaran', 'pembayaran_spp', 'spp', 'tagihan', 'keuangan'];
foreach ($tabel_bayar_kandidat as $tb) {
    $cek_tb = $conn->query("SHOW TABLES LIKE '" . $conn->real_escape_string($tb) . "'");
    if ($cek_tb && $cek_tb->num_rows > 0) {
        $cols_b = [];
        $res_cb = $conn->query("SHOW COLUMNS FROM `" . $conn->real_escape_string($tb) . "`");
        if ($res_cb) {
            while ($cb = $res_cb->fetch_assoc()) {
                $cols_b[] = $cb['Field'];
            }
        }

        $mhs_where = [];
        if (in_array('user_id', $cols_b, true))      $mhs_where[] = "user_id = $uid";
        if (in_array('mahasiswa_id', $cols_b, true)) $mhs_where[] = "mahasiswa_id = $uid";
        if (in_array('nim', $cols_b, true) && $id_num !== '') {
            $mhs_where[] = "nim = '" . $conn->real_escape_string((string) $id_num) . "'";
        }
        if (in_array('username', $cols_b, true) && $id_num !== '') {
            $mhs_where[] = "username = '" . $conn->real_escape_string((string) $id_num) . "'";
        }

        $status_col = in_array('status_bayar', $cols_b, true)
            ? 'status_bayar'
            : (in_array('status_pembayaran', $cols_b, true)
                ? 'status_pembayaran'
                : (in_array('status', $cols_b, true) ? 'status' : ''));

        if (!empty($mhs_where) && $status_col !== '') {
            $order_sql = in_array('id', $cols_b, true) ? " ORDER BY id DESC" : "";
            $sql_b = "SELECT `$status_col` AS st FROM `" . $conn->real_escape_string($tb) . "` WHERE (" . implode(" OR ", $mhs_where) . ")" . $order_sql;
            $res_b = $conn->query($sql_b);
            if ($res_b && $res_b->num_rows > 0) {
                while ($rb = $res_b->fetch_assoc()) {
                    $st_val = trim((string) ($rb['st'] ?? ''));
                    if (stripos($st_val, 'lunas') !== false || strtolower($st_val) === 'paid') {
                        $status_bayar = 'Lunas';
                        break 2;
                    } elseif ($status_bayar === '' && $st_val !== '') {
                        $status_bayar = $st_val;
                    }
                }
            }
        }
    }
}

if ($status_bayar === '') {
    $status_bayar = 'Belum Lunas';
}
$_SESSION['profil']['status_bayar'] = $status_bayar;

$dosen_pa       = trim((string) ($profil['dosen_pendamping'] ?? '')) ?: 'GUNAWAN PRAYITNO, M.KOM';
$jatah_sks      = (int) ($profil['jatah_sks'] ?? ($profil['max_sks'] ?? 24));
$periode_krs    = trim((string) ($profil['periode_sks'] ?? '')) ?: "03 Agustus 2026 -\n17 Agustus 2026";
$periode_revisi = trim((string) ($profil['periode_revisi_sks'] ?? '')) ?: "03 Agustus 2026 -\n17 Agustus 2026";
$jalur_masuk    = trim((string) ($profil['jalur_masuk'] ?? '')) ?: 'Reguler';
$potongan_bea   = (int) ($profil['beasiswa_persen'] ?? ($profil['potongan_spp'] ?? 0));
$status_bea     = trim((string) ($profil['status_beasiswa'] ?? '')) ?: ($potongan_bea > 0 ? 'Aktif' : 'Nonaktif');
$is_beasiswa    = ($potongan_bea > 0 || ($status_bea === 'Aktif') || (stripos($jalur_masuk, 'beasiswa') !== false));
$foto_file      = trim((string) ($profil['foto'] ?? ''));
$foto_url       = ($foto_file !== '' && file_exists(__DIR__ . '/uploads/foto/' . $foto_file))
    ? 'uploads/foto/' . rawurlencode($foto_file)
    : '';
$logo_file      = file_exists(__DIR__ . '/assets/logo.svg')
    ? 'assets/logo.svg'
    : (file_exists(__DIR__ . '/assets/logo.png') ? 'assets/logo.png' : '');

$is_admin     = ($role === 'admin');
$is_kaprodi   = ($role === 'kaprodi');
$is_dosen_kap = in_array($role, ['dosen', 'kaprodi'], true);
$is_staf_keu  = in_array($role, ['bendahara', 'administrasi', 'baak', 'staf'], true);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard SIAKAD — STMIK PESAT NABIRE</title>
    <link rel="stylesheet" href="assets/style.css?v=5">
</head>
<body>

<header class="header-atas">
    <div class="menu-kiri">
        <?php if ($logo_file !== ''): ?>
            <a href="dashboard.php" class="logo-link">
                <img src="<?= htmlspecialchars($logo_file) ?>" alt="Logo SIAKAD">
                <span>SIAKAD</span>
            </a>
        <?php endif; ?>

        <div class="menu-grup"><a href="dashboard.php">HOME</a></div>

        <div class="menu-grup">
            <a href="profile.php">KEMAHASISWAAN</a>
            <div class="sub-menu">
                <a href="profile.php">Profil, Identitas &amp; Foto</a>
                <?php if ($role === 'mahasiswa'): ?>
                    <a href="dosen_pa.php">Dosen PA</a>
                <?php endif; ?>
                <a href="modules/pembayaran/keuangan.php">Pembayaran &amp; Beasiswa</a>
                <?php if ($is_admin || $is_staf_keu): ?>
                    <a href="modules/registrasi/tambah_mahasiswa.php">Input Mahasiswa Baru</a>
                    <?php if ($is_admin): ?>
                        <a href="modules/registrasi/tambah_dosen.php">Input Dosen Baru</a>
                    <?php endif; ?>
                    <a href="modules/registrasi/users.php">Manajemen Akun &amp; Beasiswa</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="menu-grup">
            <a href="<?= $is_dosen_kap ? 'modules/akademik/validasi_krs.php' : 'modules/akademik/krs.php' ?>">ACADEMICS</a>
            <div class="sub-menu">
                <div class="sub-judul">Perkuliahan &amp; Nilai</div>
                <a href="modules/akademik/krs.php">Pengisian KRS</a>
                <a href="modules/akademik/jadwal.php">Jadwal Kuliah</a>
                <a href="modules/akademik/presensi.php">Presensi Kuliah</a>
                <a href="modules/akademik/kartu_ujian.php">Cetak Kartu Ujian</a>
                <a href="modules/akademik/nilai.php">Kartu Hasil Studi (KHS)</a>
                <a href="modules/akademik/transkrip.php">Transkrip Nilai</a>

                <div class="sub-judul">MBKM</div>
                <a href="modules/akademik/mbkm_daftar.php">Pendaftaran MBKM</a>
                <a href="modules/akademik/mbkm_seleksi.php">Pengumuman Seleksi MBKM</a>

                <div class="sub-judul">Bimbingan, Cuti &amp; TA</div>
                <a href="modules/akademik/bimbingan_akademik.php">Bimbingan Akademik</a>
                <a href="modules/akademik/cuti.php">Pengajuan Cuti</a>
                <a href="modules/akademik/tugas_akhir.php">Pendaftaran Tugas Akhir</a>

                <?php if ($is_dosen_kap || $is_admin): ?>
                    <div class="sub-judul">Dosen &amp; Kaprodi</div>
                    <a href="modules/akademik/validasi_krs.php">Validasi KRS</a>
                    <a href="modules/akademik/input_nilai.php">Input Nilai</a>
                    <?php if ($is_kaprodi || $is_admin): ?>
                        <a href="modules/akademik/matakuliah.php">Kelola Mata Kuliah</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="menu-grup">
            <a href="modules/virtual_class/materi.php">VIRTUAL CLASS</a>
            <div class="sub-menu">
                <a href="modules/virtual_class/materi.php">Materi Kuliah</a>
                <a href="modules/virtual_class/pengumuman.php">Pengumuman</a>
                <a href="modules/virtual_class/tugas.php">Tugas Kuliah</a>
                <a href="modules/virtual_class/ujian.php">Ujian Kelas</a>
                <a href="modules/virtual_class/diskusi.php">Diskusi Online</a>
                <a href="modules/virtual_class/agenda.php">Agenda Kelas</a>
                <a href="modules/virtual_class/file_sharing.php">File Sharing</a>
                <a href="modules/virtual_class/referensi.php">Referensi</a>
                <a href="modules/virtual_class/forum.php">Forum Diskusi</a>
            </div>
        </div>

        <div class="menu-grup">
            <a href="user_manual.php">USER MANUAL</a>
        </div>
    </div>

    <div class="info-kanan">
        <span>Semester Aktif : Ganjil 2026/2027</span>
        <a href="profile.php" class="foto-bulat" title="Profil &amp; Foto Diri">
            <?php if ($foto_url !== ''): ?>
                <img src="<?= htmlspecialchars($foto_url) ?>" alt="Foto">
            <?php else: ?>
                <span>&#128100;</span>
            <?php endif; ?>
        </a>
        <a href="logout.php" class="link-keluar">Keluar</a>
    </div>
</header>

<div class="bungkus">
    <div class="kotak-utama">
        <?php if ($is_admin): ?>
            <div class="baris-judul">
                <h1>Dashboard Administrator — <strong><?= htmlspecialchars(strtoupper($nama)) ?></strong></h1>
                <span class="label-status">Role: ADMIN (ID: <?= htmlspecialchars($id_num) ?>)</span>
            </div>

            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Peran Sistem</div>
                    <div class="info-val">Administrator IT</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Semester Aktif</div>
                    <div class="info-val">Ganjil 2026/2027</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Status Akun</div>
                    <div class="info-val"><?= htmlspecialchars($status_akademik) ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">ID Pengguna</div>
                    <div class="info-val"><?= htmlspecialchars($id_num) ?></div>
                </div>
            </div>

            <div class="bar-tombol">
                <a href="modules/akademik/matakuliah.php" class="tombol-biru">Mata Kuliah</a>
                <a href="modules/akademik/jadwal.php" class="tombol-biru">Jadwal Kuliah</a>
                <a href="modules/registrasi/tambah_mahasiswa.php" class="tombol-biru">Input Mahasiswa Baru</a>
                <a href="modules/registrasi/tambah_dosen.php" class="tombol-biru">Input Dosen Baru</a>
                <a href="modules/registrasi/users.php" class="tombol-biru">Manajemen Akun &amp; Beasiswa</a>
                <a href="modules/akademik/validasi_krs.php" class="tombol-biru">Validasi KRS</a>
                <a href="modules/akademik/input_nilai.php" class="tombol-biru">Input Nilai</a>
                <a href="modules/pembayaran/keuangan.php" class="tombol-biru">Pembayaran &amp; Beasiswa</a>
                <a href="user_manual.php?peran=admin" class="tombol-kuning">Panduan Admin</a>
            </div>

        <?php elseif ($is_dosen_kap): ?>
            <div class="baris-judul">
                <h1>Dashboard <?= $is_kaprodi ? 'Kaprodi' : 'Dosen' ?> — <strong><?= htmlspecialchars(strtoupper($nama)) ?></strong></h1>
                <span class="label-status">Role: <?= htmlspecialchars(strtoupper($role)) ?> (NIDN: <?= htmlspecialchars($id_num) ?>)</span>
            </div>

            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Jabatan / Peran</div>
                    <div class="info-val"><?= htmlspecialchars(strtoupper($role)) ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Semester Aktif</div>
                    <div class="info-val">Ganjil 2026/2027</div>
                </div>
                <div class="info-item">
                    <div class="info-label">NIDN</div>
                    <div class="info-val"><?= htmlspecialchars($id_num) ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Status Keaktifan</div>
                    <div class="info-val"><?= htmlspecialchars($status_akademik) ?></div>
                </div>
            </div>

            <div class="bar-tombol">
                <?php if ($is_kaprodi): ?>
                    <a href="modules/akademik/matakuliah.php" class="tombol-biru">Mata Kuliah</a>
                <?php endif; ?>
                <a href="modules/akademik/validasi_krs.php" class="tombol-biru">Validasi KRS</a>
                <a href="modules/akademik/input_nilai.php" class="tombol-biru">Input Nilai</a>
                <a href="modules/akademik/jadwal.php" class="tombol-biru">Jadwal Kuliah</a>
                <a href="modules/akademik/presensi.php" class="tombol-biru">Presensi Kuliah</a>
                <a href="modules/virtual_class/materi.php" class="tombol-kuning">Virtual Class</a>
                <a href="user_manual.php?peran=dosen" class="tombol-kuning">Panduan Dosen</a>
            </div>

        <?php elseif ($is_staf_keu): ?>
            <div class="baris-judul">
                <h1>Dashboard <?= htmlspecialchars(ucfirst($role)) ?> — <strong><?= htmlspecialchars(strtoupper($nama)) ?></strong></h1>
                <span class="label-status">Role: <?= htmlspecialchars(strtoupper($role)) ?> (ID: <?= htmlspecialchars($id_num) ?>)</span>
            </div>

            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Unit / Peran</div>
                    <div class="info-val"><?= htmlspecialchars(strtoupper($role)) ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Semester Aktif</div>
                    <div class="info-val">Ganjil 2026/2027</div>
                </div>
                <div class="info-item">
                    <div class="info-label">ID Staf</div>
                    <div class="info-val"><?= htmlspecialchars($id_num) ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Status Akun</div>
                    <div class="info-val"><?= htmlspecialchars($status_akademik) ?></div>
                </div>
            </div>

            <div class="bar-tombol">
                <a href="modules/pembayaran/keuangan.php" class="tombol-biru">Pembayaran &amp; Beasiswa</a>
                <a href="modules/registrasi/tambah_mahasiswa.php" class="tombol-biru">Input Mahasiswa Baru</a>
                <a href="modules/registrasi/users.php" class="tombol-biru">Manajemen Akun &amp; Beasiswa</a>
                <a href="user_manual.php?peran=admin" class="tombol-kuning">Panduan Staf</a>
            </div>

        <?php else: ?>
            <div class="baris-judul">
                <h1>Selamat Datang <strong><?= htmlspecialchars(strtoupper($nama)) ?></strong></h1>
                <span class="label-status">
                    <?= $is_beasiswa
                        ? 'Mahasiswa Beasiswa (' . htmlspecialchars($jalur_masuk) . ' - ' . $potongan_bea . '%)'
                        : 'Mahasiswa Non-Beasiswa (' . htmlspecialchars($jalur_masuk) . ')' ?>
                </span>
            </div>

            <div class="grid-8">
                <div class="kartu-stat">
                    <div class="ikon-kiri">&#127891;</div>
                    <div class="isi-kanan">
                        <span class="judul-kecil">STATUS AKADEMIK</span>
                        <span class="angka-besar"><?= htmlspecialchars($status_akademik) ?></span>
                    </div>
                </div>
                <div class="kartu-stat kuning">
                    <div class="ikon-kiri">&#128181;</div>
                    <div class="isi-kanan">
                        <span class="judul-kecil">STATUS BAYAR</span>
                        <span class="angka-besar"><?= htmlspecialchars($status_bayar) ?></span>
                    </div>
                </div>
                <div class="kartu-stat">
                    <div class="ikon-kiri">&#128100;</div>
                    <div class="isi-kanan">
                        <span class="judul-kecil">DOSEN PA</span>
                        <span class="teks-sedang"><?= nl2br(htmlspecialchars(strtoupper($dosen_pa))) ?></span>
                    </div>
                </div>
                <div class="kartu-stat kuning">
                    <div class="ikon-kiri">&#128203;</div>
                    <div class="isi-kanan">
                        <span class="judul-kecil">JATAH SKS</span>
                        <span class="angka-besar"><?= $jatah_sks ?></span>
                    </div>
                </div>
                <div class="kartu-stat kuning">
                    <div class="ikon-kiri">&#128197;</div>
                    <div class="isi-kanan">
                        <span class="judul-kecil">PERIODE KRS</span>
                        <span class="teks-sedang"><?= nl2br(htmlspecialchars($periode_krs)) ?></span>
                    </div>
                </div>
                <div class="kartu-stat">
                    <div class="ikon-kiri">&#128197;</div>
                    <div class="isi-kanan">
                        <span class="judul-kecil">PERIODE REVISI KRS</span>
                        <span class="teks-sedang"><?= nl2br(htmlspecialchars($periode_revisi)) ?></span>
                    </div>
                </div>
                <div class="kartu-stat kuning">
                    <div class="ikon-kiri">&#9776;</div>
                    <div class="isi-kanan">
                        <span class="judul-kecil">TOTAL SKS YANG SUDAH DITEMPUH</span>
                        <span class="angka-besar"><?= $sks_ditempuh ?></span>
                    </div>
                </div>
                <div class="kartu-stat">
                    <div class="ikon-kiri">&#9733;</div>
                    <div class="isi-kanan">
                        <span class="judul-kecil">IP KOMULATIF</span>
                        <span class="angka-besar"><?= number_format($ipk_val, 2) ?></span>
                    </div>
                </div>
            </div>

            <?php
            $map_hari = [
                '1' => 'Senin',
                '2' => 'Selasa',
                '3' => 'Rabu',
                '4' => 'Kamis',
                '5' => 'Jumat',
                '6' => 'Sabtu',
                '7' => 'Minggu',
            ];
            $hari_ini = $map_hari[date('N')] ?? 'Senin';
            $filter_hari_raw = trim((string) ($_GET['hari_jadwal'] ?? 'today'));
            if ($filter_hari_raw === '' || strtolower($filter_hari_raw) === 'today') {
                $hari_aktif = $hari_ini;
                $mode_hari  = 'today';
            } elseif (strtolower($filter_hari_raw) === 'all' || strtolower($filter_hari_raw) === 'semua') {
                $hari_aktif = 'Semua';
                $mode_hari  = 'all';
            } else {
                $hari_aktif = ucfirst(strtolower($filter_hari_raw));
                $mode_hari  = 'custom';
            }

            $semua_jadwal = [];
            $has_jd_dash = false;
            $jd_cols_dash = [];
            $cek_jd_d = $conn->query("SHOW TABLES LIKE 'jadwal'");
            if ($cek_jd_d && $cek_jd_d->num_rows > 0) {
                $has_jd_dash = true;
                $res_jcd = $conn->query("SHOW COLUMNS FROM `jadwal`");
                if ($res_jcd) {
                    while ($jcd = $res_jcd->fetch_assoc()) {
                        $jd_cols_dash[] = $jcd['Field'];
                    }
                }
            }

            if ($has_jd_dash && !empty($jd_cols_dash)) {
                $mk_col_d = in_array('matakuliah_id', $jd_cols_dash, true) ? 'matakuliah_id' : (in_array('mk_id', $jd_cols_dash, true) ? 'mk_id' : '');
                $sel_d = ["j.*"];
                $join_d = "";
                if ($mk_col_d !== '' && in_array('id', $mk_cols, true)) {
                    if (in_array('kode_mk', $mk_cols, true)) $sel_d[] = "m.kode_mk";
                    if (in_array('nama_mk', $mk_cols, true)) $sel_d[] = "m.nama_mk";
                    $join_d = " LEFT JOIN `matakuliah` m ON j.`$mk_col_d` = m.id";
                }
                $ord_d = in_array('id', $jd_cols_dash, true) ? " ORDER BY j.id ASC" : "";
                $res_jd_list = $conn->query("SELECT " . implode(", ", $sel_d) . " FROM `jadwal` j" . $join_d . $ord_d);
                if ($res_jd_list) {
                    while ($rjl = $res_jd_list->fetch_assoc()) {
                        $semua_jadwal[] = $rjl;
                    }
                }
            }

            if (empty($semua_jadwal) && !empty($mk_cols)) {
                $res_mk_d = $conn->query("SELECT * FROM `matakuliah`");
                if ($res_mk_d) {
                    while ($rmd = $res_mk_d->fetch_assoc()) {
                        $h_d = trim((string) ($rmd['hari'] ?? ''));
                        $j_d = trim((string) ($rmd['jam'] ?? ($rmd['waktu'] ?? '')));
                        $r_d = trim((string) ($rmd['ruang'] ?? ($rmd['ruangan'] ?? '')));
                        $d_d = trim((string) ($rmd['dosen'] ?? ($rmd['nama_dosen'] ?? '')));
                        if ($h_d !== '' || $j_d !== '' || $r_d !== '' || $d_d !== '') {
                            $semua_jadwal[] = $rmd;
                        }
                    }
                }
            }

            $jadwal_tampil = [];
            foreach ($semua_jadwal as $row_j) {
                $h_row = strtolower(trim((string) ($row_j['hari'] ?? '')));
                if ($mode_hari === 'all' || $h_row === strtolower($hari_aktif)) {
                    $jadwal_tampil[] = $row_j;
                }
            }
            ?>

            <h2 style="margin-top:20px; color:#1e3a8a;">
                Jadwal Kuliah — <?= htmlspecialchars($mode_hari === 'all' ? 'Semua Hari' : ($mode_hari === 'today' ? 'Hari Ini (' . $hari_ini . ')' : $hari_aktif)) ?>
            </h2>

            <form method="GET" style="margin-bottom:12px;">
                <div class="form-row">
                    <label for="hari_jadwal">Tampilkan Jadwal Hari</label>
                    <select id="hari_jadwal" name="hari_jadwal" onchange="this.form.submit()">
                        <option value="today" <?= $mode_hari === 'today' ? 'selected' : '' ?>>Hari Ini (<?= htmlspecialchars($hari_ini) ?>)</option>
                        <option value="all" <?= $mode_hari === 'all' ? 'selected' : '' ?>>Semua Hari</option>
                        <?php foreach ($map_hari as $nm_h): ?>
                            <option value="<?= htmlspecialchars($nm_h) ?>" <?= ($mode_hari === 'custom' && strcasecmp($hari_aktif, $nm_h) === 0) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($nm_h) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>

            <?php if (!empty($jadwal_tampil)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Mata Kuliah</th>
                            <th>Hari</th>
                            <th>Jam</th>
                            <th>Ruang</th>
                            <th>Dosen</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($jadwal_tampil as $jm): ?>
                            <?php
                            $mk_label    = (string) (($jm['kode_mk'] ?? '') !== '' ? ($jm['kode_mk'] . ' - ' . ($jm['nama_mk'] ?? '')) : ($jm['nama_mk'] ?? ($jm['nama_matakuliah'] ?? 'Mata Kuliah')));
                            $hari_label  = (string) ($jm['hari'] ?? '-');
                            $jam_label   = (string) ($jm['jam'] ?? ($jm['waktu'] ?? ($jm['jam_kuliah'] ?? '-')));
                            $ruang_label = (string) ($jm['ruang'] ?? ($jm['ruangan'] ?? '-'));
                            $dosen_label = (string) ($jm['dosen'] ?? ($jm['nama_dosen'] ?? '-'));
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($mk_label) ?></td>
                                <td><?= htmlspecialchars($hari_label) ?></td>
                                <td><?= htmlspecialchars($jam_label) ?></td>
                                <td><?= htmlspecialchars($ruang_label) ?></td>
                                <td><?= htmlspecialchars($dosen_label) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="kartu-item">
                    Tidak ada jadwal kuliah untuk pilihan hari <strong><?= htmlspecialchars($hari_aktif) ?></strong>. Pilih hari lain atau buka <a href="modules/akademik/jadwal.php">Jadwal Kuliah</a>.
                </div>
            <?php endif; ?>

            <div class="bar-tombol">
                <a href="modules/akademik/krs.php" class="tombol-biru">Pengisian KRS</a>
                <a href="modules/akademik/kartu_ujian.php" class="tombol-biru">Kartu Ujian</a>
                <a href="modules/akademik/nilai.php" class="tombol-biru">KHS &amp; Nilai</a>
                <a href="modules/akademik/transkrip.php" class="tombol-biru">Transkrip Nilai</a>
                <a href="modules/akademik/mbkm_daftar.php" class="tombol-biru">MBKM</a>
                <a href="modules/akademik/bimbingan_akademik.php" class="tombol-biru">Bimbingan Akademik</a>
                <a href="modules/akademik/cuti.php" class="tombol-biru">Pengajuan Cuti</a>
                <a href="modules/akademik/tugas_akhir.php" class="tombol-biru">Tugas Akhir</a>
                <a href="modules/virtual_class/materi.php" class="tombol-kuning">Virtual Class</a>
                <a href="user_manual.php" class="tombol-kuning">User Manual</a>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>