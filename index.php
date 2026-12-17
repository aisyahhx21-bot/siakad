<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

if (isset($_SESSION['user_id']) && !isset($_GET['login'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
$username_input = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_input = trim($_POST['username'] ?? '');
    $password_input = (string) ($_POST['password'] ?? '');

    if ($username_input === '' || $password_input === '') {
        $error = "Nomor induk dan kata sandi wajib diisi.";
    } elseif (!preg_match('/^\d{5}$|^\d{7}$|^\d{10}$/', $username_input)) {
        $error = "Nomor induk harus berupa angka: 7 digit (Mahasiswa), 10 digit (Dosen), atau 5 digit (Staf).";
    } elseif (!preg_match('/[A-Za-z]/', $password_input) || !preg_match('/\d/', $password_input)) {
        $error = "Kata sandi harus berupa kombinasi huruf dan angka.";
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("s", $username_input);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            $cocok = false;
            if ($user) {
                $hash_db = (string) ($user['password'] ?? '');
                if ($hash_db !== '' && password_verify($password_input, $hash_db)) {
                    $cocok = true;
                } elseif ($hash_db === $password_input) {
                    $cocok = true;
                }
            }

            if ($cocok && $user) {
                session_regenerate_id(true);
                $_SESSION['user_id']      = (int) $user['id'];
                $_SESSION['username']     = (string) $user['username'];
                $_SESSION['nama_lengkap'] = (string) ($user['nama_lengkap'] ?? 'Pengguna SIAKAD');
                $_SESSION['role']         = (string) ($user['role'] ?? 'mahasiswa');
                $_SESSION['profil']       = $user;

                header("Location: dashboard.php");
                exit;
            } else {
                $error = "Nomor induk atau kata sandi tidak sesuai.";
            }
        } else {
            $error = "Terjadi kesalahan pada query basis data.";
        }
    }
}

$logo_file = file_exists(__DIR__ . '/assets/logo.svg')
    ? 'assets/logo.svg'
    : (file_exists(__DIR__ . '/assets/logo.png') ? 'assets/logo.png' : '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login SIAKAD — STMIK PESAT NABIRE</title>
    <link rel="stylesheet" href="assets/style.css?v=5">
</head>
<body class="auth-page">

<div class="auth-card">
    <div class="auth-header">
        <?php if ($logo_file !== ''): ?>
            <img src="<?= htmlspecialchars($logo_file) ?>" alt="Logo SIAKAD STMIK PESAT NABIRE" width="52" height="52">
        <?php endif; ?>
        <h2>LOGIN SIAKAD</h2>
        <p>STMIK PESAT NABIRE — Portal Akademik Terpadu</p>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
        <div class="form-group">
            <label for="username">Nomor Induk (NIM / NIDN / ID Staf)</label>
            <input
                type="text"
                id="username"
                name="username"
                value="<?= htmlspecialchars($username_input) ?>"
                placeholder="Contoh: 2507050"
                required
            >
            <span class="hint-text">Hanya angka: 7 digit (Mahasiswa), 10 digit (Dosen), 5 digit (Staf).</span>
        </div>

        <div class="form-group">
            <label for="password">Kata Sandi</label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Kombinasi huruf dan angka"
                required
            >
            <span class="hint-text">Wajib kombinasi huruf &amp; angka (contoh: pesat2026).</span>
        </div>

        <button type="submit" class="btn-masuk">Masuk ke SIAKAD</button>
    </form>

    <div class="auth-footer">
        <p>Mahasiswa baru belum punya akun? <a href="register.php">Daftar di sini</a></p>
        <p><a href="portal.php">&larr; Kembali ke Halaman Portal</a></p>
    </div>
</div>

</body>
</html>