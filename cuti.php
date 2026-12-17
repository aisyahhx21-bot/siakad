<?php
require '../../config/koneksi.php';
require '../../config/auth_check.php';
cek_akses(['admin', 'kaprodi', 'administrasi', 'mahasiswa']);

$role    = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// CREATE: Mahasiswa mengajukan cuti
if (isset($_POST['ajukan_cuti']) && $role == 'mahasiswa') {
    $semester = mysqli_real_escape_string($conn, $_POST['semester']);
    $alasan   = mysqli_real_escape_string($conn, $_POST['alasan']);

    mysqli_query($conn, "INSERT INTO pengajuan_cuti (mahasiswa_id, semester, alasan) VALUES ($user_id, '$semester', '$alasan')");
    header("Location: cuti.php");
    exit;
}

// UPDATE: Persetujuan cuti & sinkronisasi status_akademik mahasiswa
if (isset($_GET['aksi']) && in_array($role, ['admin', 'kaprodi', 'administrasi'])) {
    $id     = (int)$_GET['id'];
    $status = ($_GET['aksi'] == 'setujui') ? 'Disetujui' : 'Ditolak';
    mysqli_query($conn, "UPDATE pengajuan_cuti SET status='$status' WHERE id=$id");

    // Sinkronkan status akademik di tabel users
    $q_mhs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT mahasiswa_id FROM pengajuan_cuti WHERE id=$id"));
    if ($q_mhs) {
        $mhs_id    = (int)$q_mhs['mahasiswa_id'];
        $stat_akad = ($status == 'Disetujui') ? 'Cuti' : 'Aktif';
        mysqli_query($conn, "UPDATE users SET status_akademik='$stat_akad' WHERE id=$mhs_id");
    }

    header("Location: cuti.php");
    exit;
}

// DELETE: Hanya Admin
if (isset($_GET['hapus']) && $role == 'admin') {
    $id = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM pengajuan_cuti WHERE id=$id");
    header("Location: cuti.php");
    exit;
}

$where = ($role == 'mahasiswa') ? "WHERE c.mahasiswa_id = $user_id" : "";
$cuti_list = mysqli_query($conn, "SELECT c.*, u.nama_lengkap AS mhs, u.username AS nim 
                                  FROM pengajuan_cuti c 
                                  JOIN users u ON c.mahasiswa_id = u.id 
                                  $where ORDER BY c.id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pengajuan Cuti Akademik - SIAKAD</title>
    <link rel="stylesheet" href="../../assets/style.css">
</head>
<body>
    <div class="navbar">
        <div class="brand">SIAKAD KAMPUS <span class="role-tag"><?= strtoupper($role) ?></span></div>
        <div><a href="../../dashboard.php" class="btn btn-primary btn-sm">&larr; Dashboard</a></div>
    </div>

    <div class="container">
        <h3 class="section-title">Pengajuan Cuti Akademik</h3>

        <?php if ($role == 'mahasiswa'): ?>
        <div class="form-card">
            <h4 style="margin-bottom:10px;">Formulir Permohonan Cuti Kuliah</h4>
            <form method="POST">
                <div class="form-group">
                    <label>Semester Cuti</label>
                    <input type="text" name="semester" placeholder="Contoh: Genap 2026/2027" required>
                </div>
                <div class="form-group">
                    <label>Alasan Pengajuan Cuti</label>
                    <textarea name="alasan" rows="3" placeholder="Tuliskan alasan pengajuan cuti akademik..." required></textarea>
                </div>
                <button type="submit" name="ajukan_cuti" class="btn btn-primary">Kirim Pengajuan Cuti</button>
            </form>
        </div>
        <?php endif; ?>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal Ajuan</th>
                        <th>Mahasiswa</th>
                        <th>Semester</th>
                        <th>Alasan Cuti</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($c = mysqli_fetch_assoc($cuti_list)): ?>
                    <tr>
                        <td><?= date('d-m-Y', strtotime($c['tanggal_pengajuan'])) ?></td>
                        <td><b><?= htmlspecialchars($c['mhs']) ?></b><br><small><?= $c['nim'] ?></small></td>
                        <td><?= htmlspecialchars($c['semester']) ?></td>
                        <td><?= nl2br(htmlspecialchars($c['alasan'])) ?></td>
                        <td>
                            <span class="badge <?= $c['status']=='Disetujui'?'badge-success':($c['status']=='Ditolak'?'badge-danger':'badge-warning') ?>">
                                <?= $c['status'] ?>
                            </span>
                        </td>
                        <td>
                            <?php if (in_array($role, ['admin', 'kaprodi', 'administrasi'])): ?>
                                <a href="?aksi=setujui&id=<?= $c['id'] ?>" class="btn btn-success btn-sm">Setujui</a>
                                <a href="?aksi=tolak&id=<?= $c['id'] ?>" class="btn btn-warning btn-sm">Tolak</a>
                                <?php if ($role == 'admin'): ?>
                                    <a href="?hapus=<?= $c['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus riwayat cuti ini?')">Hapus</a>
                                <?php endif; ?>
                            <?php else: ?>
                                <i style="color:#64748b; font-size:13px;"><?= $c['status'] == 'Pending' ? 'Menunggu Persetujuan' : 'Selesai' ?></i>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>