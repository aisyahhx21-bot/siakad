<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim          = trim($_POST['nim'] ?? '');
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $jalur_masuk  = $_POST['jalur_masuk'] ?? 'Reguler';
    $password     = $_POST['password'] ?? '';
    $konfirmasi   = $_POST['konfirmasi_password'] ?? '';

    $daftar_jalur = ['Reguler', 'Beasiswa KIP', 'Beasiswa Pemda', 'Beasiswa Yayasan'];

    if ($nim === '' || !ctype_digit($nim) || strlen($nim) !== 7) {
        $error = "NIM wajib terdiri dari tepat 7 digit angka (Format: TT-AA-UUU, contoh: 2507052).";
    } elseif ($nama_lengkap === '' || strlen($nama_lengkap) < 3) {
        $error = "Nama lengkap wajib diisi minimal 3 karakter.";
    } elseif (!in_array($jalur_masuk, $daftar_jalur, true)) {
        $error = "Pilihan jalur masuk tidak valid.";
    } elseif (strlen($password) < 6 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $error = "Kata sandi minimal 6 karakter dan wajib kombinasi huruf dan angka!";
    } elseif ($password !== $konfirmasi) {
        $error = "Konfirmasi kata sandi tidak cocok!";
    } else {
        $cek = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        if ($cek) {
            $cek->bind_param("s", $nim);
            $cek->execute();
            $cek->store_result();

            if ($cek->num_rows > 0) {
                $error = "NIM " . htmlspecialchars($nim) . " sudah terdaftar! Silakan langsung login.";
            } else {
                $tahun_masuk = (int) ('20' . substr($nim, 0, 2));
                $angkatan    = substr($nim, 2, 2);
                $nomor_urut  = substr($nim, 4, 3);

                $potongan_spp = 0;
                if ($jalur_masuk === 'Beasiswa KIP' || $jalur_masuk === 'Beasiswa Pemda') {
                    $potongan_spp = 100;
                } elseif ($jalur_masuk === 'Beasiswa Yayasan') {
                    $potongan_spp = 50;
                }

                $hash_password = password_hash($password, PASSWORD_DEFAULT);
                $role          = 'mahasiswa';
                $status_akd    = 'Aktif';
                $jatah_sks     = 24;
                $status_bea    = ($potongan_spp > 0) ? 'Aktif' : 'Nonaktif';

                $conn->begin_transaction();
                try {
                    $stmt_user = $conn->prepare("INSERT INTO users (username, password, nama_lengkap, role, status_akademik, jatah_sks) VALUES (?, ?, ?, ?, ?, ?)");
                    if (!$stmt_user) {
                        throw new Exception("Gagal menyiapkan query users.");
                    }
                    $stmt_user->bind_param("sssssi", $nim, $hash_password, $nama_lengkap, $role, $status_akd, $jatah_sks);
                    $stmt_user->execute();
                    $new_user_id = $conn->insert_id;
                    $stmt_user->close();

                    $cek_mhs_tb = $conn->query("SHOW TABLES LIKE 'mahasiswa'");
                    if ($cek_mhs_tb && $cek_mhs_tb->num_rows > 0) {
                        $stmt_mhs = $conn->prepare("INSERT INTO mahasiswa (user_id, nim, nama_lengkap, tahun_masuk, angkatan, nomor_urut, jalur_masuk, potongan_spp, status_beasiswa, jatah_sks, status_akademik) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        if ($stmt_mhs) {
                            $stmt_mhs->bind_param("ississsisis", $new_user_id, $nim, $nama_lengkap, $tahun_masuk, $angkatan, $nomor_urut, $jalur_masuk, $potongan_spp, $status_bea, $jatah_sks, $status_akd);
                            $stmt_mhs->execute();
                            $stmt_mhs->close();
                        }
                    }

                    $conn->commit();
                    $success = "Pendaftaran berhasil! NIM $nim (Angkatan $angkatan / Tahun $tahun_masuk) siap digunakan untuk login.";
                    $_POST = [];
                } catch (Exception $e) {
                    $conn->rollback();
                    $error = "Terjadi kesalahan saat menyimpan data pendaftaran. Silakan coba lagi.";
                }
            }
            $cek->close();
        } else {
            $error = "Gagal memeriksa data pengguna.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Mahasiswa — SIAKAD STMIK PESAT NABIRE</title>
    <link rel="stylesheet" href="assets/style.css?v=5">
</head>
<body class="auth-page">

<div class="auth-card wide">
    <div class="auth-header">
        <img src="assets/logo.svg" alt="Logo SIAKAD">
        <h2>REGISTRASI MAHASISWA</h2>
        <p>STMIK PESAT NABIRE — Pendaftaran Akun Baru</p>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert-success">
            <?= htmlspecialchars($success) ?><br><br>
            <a href="index.php?login=1">Klik di sini untuk Login &rarr;</a>
        </div>
    <?php endif; ?>

    <form method="POST" action="register.php" autocomplete="off">
        <div class="form-row">
            <div class="form-group">
                <label for="nim">NIM (7 Digit Angka)</label>
                <input
                    type="text"
                    id="nim"
                    name="nim"
                    inputmode="numeric"
                    pattern="[0-9]{7}"
                    maxlength="7"
                    placeholder="Contoh: 2507052"
                    value="<?= htmlspecialchars($_POST['nim'] ?? '') ?>"
                    oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                    required
                >
                <span class="hint-text">Format: TT-AA-UUU (7 digit).</span>
            </div>

            <div class="form-group">
                <label for="jalur_masuk">Jalur Masuk / Beasiswa</label>
                <select id="jalur_masuk" name="jalur_masuk" required>
                    <option value="Reguler" <?= (($_POST['jalur_masuk'] ?? '') === 'Reguler') ? 'selected' : '' ?>>Reguler (SPP Normal)</option>
                    <option value="Beasiswa KIP" <?= (($_POST['jalur_masuk'] ?? '') === 'Beasiswa KIP') ? 'selected' : '' ?>>Beasiswa KIP (Potongan 100%)</option>
                    <option value="Beasiswa Pemda" <?= (($_POST['jalur_masuk'] ?? '') === 'Beasiswa Pemda') ? 'selected' : '' ?>>Beasiswa Pemda (Potongan 100%)</option>
                    <option value="Beasiswa Yayasan" <?= (($_POST['jalur_masuk'] ?? '') === 'Beasiswa Yayasan') ? 'selected' : '' ?>>Beasiswa Yayasan (Potongan 50%)</option>
                </select>
                <span class="hint-text">Menentukan otomatis tagihan SPP.</span>
            </div>
        </div>

        <div class="form-group">
            <label for="nama_lengkap">Nama Lengkap Sesuai Ijazah</label>
            <input
                type="text"
                id="nama_lengkap"
                name="nama_lengkap"
                placeholder="Masukkan nama lengkap mahasiswa"
                value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? '') ?>"
                required
            >
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="password">Kata Sandi</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Kombinasi huruf &amp; angka"
                    required
                >
                <span class="hint-text">Min. 6 karakter (huruf + angka).</span>
            </div>

            <div class="form-group">
                <label for="konfirmasi_password">Ulangi Kata Sandi</label>
                <input
                    type="password"
                    id="konfirmasi_password"
                    name="konfirmasi_password"
                    placeholder="Ketik ulang kata sandi"
                    required
                >
            </div>
        </div>

        <button type="submit" class="btn-primary">Daftar Akun Mahasiswa</button>
    </form>

    <div class="auth-footer">
        Sudah memiliki akun SIAKAD? <a href="index.php?login=1">Login di sini</a><br>
        <a href="portal.php">&larr; Kembali ke Halaman Portal</a>
    </div>
</div>

</body>
</html>