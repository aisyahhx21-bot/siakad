<?php
require '../../config/koneksi.php';
require '../../config/auth_check.php';
cek_akses(['admin', 'kaprodi', 'administrasi', 'bendahara', 'dosen', 'mahasiswa']);

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'];
$pesan   = "";
$sukses  = false;

// Proses Update Nama & Password
if (isset($_POST['simpan_profil'])) {
    $nama      = mysqli_real_escape_string($conn, trim($_POST['nama_lengkap']));
    $pass_lama = $_POST['password_lama'];
    $pass_baru = $_POST['password_baru'];
    $konfirm   = $_POST['konfirmasi_password'];

    $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$user_id"));

    if (!empty($pass_baru)) {
        if (!password_verify($pass_lama, $user['password'])) {
            $pesan = "Password lama tidak sesuai!";
        } elseif ($pass_baru !== $konfirm) {
            $pesan = "Konfirmasi password baru tidak cocok!";
        } else {
            $hash = password_hash($pass_baru, PASSWORD_DEFAULT);
            mysqli_query($conn, "UPDATE users SET nama_lengkap='$nama', password='$hash' WHERE id=$user_id");
            $_SESSION['nama'] = $nama;
            $sukses = true;
            $pesan  = "Profil dan password berhasil diperbarui!";
        }
    } else {
        mysqli_query($conn, "UPDATE users SET nama_lengkap='$nama' WHERE id=$user_id");
        $_SESSION['nama'] = $nama;
        $sukses = true;
        $pesan  = "Nama profil berhasil diperbarui!";
    }
}

$data_user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT username, nama_lengkap, role, status_akademik FROM users WHERE id=$user_id"));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Profil & Keamanan Akun - SIAKAD</title>
    <link rel="stylesheet" href="../../assets/style.css">
</head>
<body>
    <div class="navbar">
        <div class="brand">SIAKAD KAMPUS <span class="role-tag"><?= strtoupper($role) ?></span></div>
        <div><a href="../../dashboard.php" class="btn btn-primary btn-sm">&larr; Dashboard</a></div>
    </div>

    <div class="container" style="max-width: 600px;">
        <h3 class="section-title">Profil Pengguna & Ganti Password</h3>

        <?php if ($pesan != ""): ?>
            <div class="alert <?= $sukses ? 'alert-success' : 'alert-danger' ?>"><?= $pesan ?></div>
        <?php endif; ?>

        <div class="form-card">
            <form method="POST">
                <div class="form-group">
                    <label>Username / NIM / NIDN (Tidak dapat diubah)</label>
                    <input type="text" value="<?= htmlspecialchars($data_user['username']) ?>" disabled style="background:#f1f5f9; color:#64748b;">
                </div>
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" value="<?= htmlspecialchars($data_user['nama_lengkap']) ?>" required>
                </div>

                <hr style="border:0; border-top:1px solid #e2e8f0; margin:18px 0;">
                <p style="font-size:13px; color:#64748b; margin-bottom:12px;"><i>Kosongkan bagian password di bawah ini jika tidak ingin mengganti password.</i></p>

                <div class="form-group">
                    <label>Password Lama</label>
                    <input type="password" name="password_lama" placeholder="Masukkan password saat ini">
                </div>
                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" name="password_baru" placeholder="Masukkan password baru">
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password Baru</label>
                    <input type="password" name="konfirmasi_password" placeholder="Ulangi password baru">
                </div>

                <button type="submit" name="simpan_profil" class="btn btn-success btn-block">Simpan Perubahan</button>
            </form>
        </div>
    </div>
</body>
</html>