<?php
require '../../config/koneksi.php';
require '../../config/auth_check.php';
cek_akses(['admin', 'administrasi']);

$role =$_SESSION['role'];

// CREATE: Tambah pengumuman baru
if (isset($_POST['posting'])) {$judul    = mysqli_real_escape_string($conn, trim($_POST['judul']));
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);$isi      = mysqli_real_escape_string($conn, trim($_POST['isi']));

    mysqli_query($conn, "INSERT INTO pengumuman (judul, kategori, isi) VALUES ('$judul', '$kategori', '$isi')");
    header("Location: pengumuman.php");
    exit;
}

// DELETE: Hapus pengumuman
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM pengumuman WHERE id=$id");
    header("Location: pengumuman.php");
    exit;
}

$list = mysqli_query($conn, "SELECT * FROM pengumuman ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Pengumuman Portal - SIAKAD</title>
    <link rel="stylesheet" href="../../assets/style.css">
</head>
<body>
    <div class="navbar">
        <div class="brand">SIAKAD KAMPUS <span class="role-tag"><?= strtoupper($role) ?></span></div>
        <div>
            <a href="../../portal.php" class="btn btn-secondary btn-sm">Lihat Portal</a>
            <a href="../../dashboard.php" class="btn btn-primary btn-sm">&larr; Dashboard</a>
        </div>
    </div>

    <div class="container">
        <h3 class="section-title">Kelola Pengumuman Portal Kampus</h3>

        <div class="form-card">
            <h4 style="margin-bottom:10px;">Buat Pengumuman Baru</h4>
            <form method="POST">
                <div class="form-group">
                    <label>Judul Pengumuman</label>
                    <input type="text" name="judul" placeholder="Contoh: Jadwal Ujian Tengah Semester (UTS)" required>
                </div>
                <div class="form-group">
                    <label>Kategori</label>
                    <select name="kategori" required>
                        <option value="Akademik">Akademik</option>
                        <option value="Kemahasiswaan">Kemahasiswaan</option>
                        <option value="Keuangan">Keuangan</option>
                        <option value="Umum">Umum</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Isi Pengumuman</label>
                    <textarea name="isi" rows="4" placeholder="Tuliskan detail informasi pengumuman..." required></textarea>
                </div>
                <button type="submit" name="posting" class="btn btn-success">Terbitkan ke Portal</button>
            </form>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Kategori</th>
                        <th>Judul & Isi Pengumuman</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($p = mysqli_fetch_assoc($list)): ?>
                    <tr>
                        <td style="white-space:nowrap;"><?= date('d M Y, H:i', strtotime($p['tanggal_posting'])) ?></td>
                        <td><span class="badge badge-neutral"><?= htmlspecialchars($p['kategori']) ?></span></td>
                        <td>
                            <b><?= htmlspecialchars($p['judul']) ?></b><br>
                            <small style="color:#475569;"><?= nl2br(htmlspecialchars($p['isi'])) ?></small>
                        </td>
                        <td>
                            <a href="?hapus=<?= $p['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus pengumuman ini?')">Hapus</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>