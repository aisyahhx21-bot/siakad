<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?login=1");
    exit;
}

$uid    = (int) $_SESSION['user_id'];
$role   = $_SESSION['role'] ?? 'mahasiswa';
$pesan  = '';
$error  = '';

$cols = [];
$res_c = $conn->query("SHOW COLUMNS FROM users");
if ($res_c) {
    while ($rc = $res_c->fetch_assoc()) {
        $cols[] = $rc['Field'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'upload_foto') {
    if (!isset($_FILES['foto_profil']) || $_FILES['foto_profil']['error'] !== UPLOAD_ERR_OK) {
        $error = "Pilih file foto terlebih dahulu sebelum mengunggah.";
    } else {
        $tmp_name = $_FILES['foto_profil']['tmp_name'];
        $ukuran   = (int) ($_FILES['foto_profil']['size'] ?? 0);
        $info_img = @getimagesize($tmp_name);
        $mime     = $info_img['mime'] ?? '';

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        if (!isset($allowed[$mime])) {
            $error = "Format foto harus JPG, PNG, atau WEBP.";
        } elseif ($ukuran > 2 * 1024 * 1024) {
            $error = "Ukuran foto maksimal 2 MB.";
        } else {
            $folder_foto = __DIR__ . '/uploads/foto';
            if (!is_dir($folder_foto)) {
                mkdir($folder_foto, 0775, true);
            }

            $ext = $allowed[$mime];
            $nama_file = 'mhs_' . $uid . '_' . time() . '.' . $ext;
            $tujuan = $folder_foto . '/' . $nama_file;

            if (move_uploaded_file($tmp_name, $tujuan)) {
                if (in_array('foto', $cols, true)) {
                    $stmt_f = $conn->prepare("UPDATE users SET foto = ? WHERE id = ? LIMIT 1");
                    if ($stmt_f) {
                        $stmt_f->bind_param("si", $nama_file, $uid);
                        $stmt_f->execute();
                        $stmt_f->close();
                    }
                }
                $_SESSION['profil']['foto'] = $nama_file;
                $pesan = "Foto profil berhasil diperbarui.";
            } else {
                $error = "Gagal menyimpan file foto ke folder uploads/foto.";
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'edit_mahasiswa_kaprodi') {
    if (!in_array($role, ['kaprodi', 'admin'], true)) {
        $error = "Akses ditolak. Perubahan data identitas mahasiswa hanya dapat dilakukan oleh Kaprodi.";
    } else {
        $target_id = (int) ($_POST['target_user_id'] ?? 0);
        $nama_baru = trim($_POST['nama_lengkap'] ?? '');
        $prodi_baru = trim($_POST['prodi'] ?? '');

        if ($target_id <= 0 || $nama_baru === '') {
            $error = "Pilih mahasiswa dan isi nama lengkap yang valid.";
        } else {
            $sets = ["nama_lengkap = ?"];
            $types = "s";
            $params = [$nama_baru];

            if ($prodi_baru !== '' && in_array('prodi', $cols, true)) {
                $sets[] = "prodi = ?";
                $types .= "s";
                $params[] = $prodi_baru;
            }

            $types .= "i";
            $params[] = $target_id;

            $sql_upd = "UPDATE users SET " . implode(", ", $sets) . " WHERE id = ? LIMIT 1";
            $stmt_u = $conn->prepare($sql_upd);
            if ($stmt_u) {
                $stmt_u->bind_param($types, ...$params);
                if ($stmt_u->execute()) {
                    if ($target_id === $uid) {
                        $_SESSION['nama_lengkap'] = $nama_baru;
                    }
                    $pesan = "Data profil mahasiswa berhasil diperbarui oleh Kaprodi.";
                } else {
                    $error = "Gagal memperbarui data mahasiswa.";
                }
                $stmt_u->close();
            }
        }
    }
}

$select_cols = ['id', 'username', 'nama_lengkap', 'role'];
foreach (['prodi', 'angkatan', 'tahun_masuk', 'status_akademik', 'dosen_pendamping', 'foto'] as $op) {
    if (in_array($op, $cols, true)) {
        $select_cols[] = "`$op`";
    }
}

$user_data = [
    'id' => $uid,
    'username' => $_SESSION['username'] ?? '',
    'nama_lengkap' => $_SESSION['nama_lengkap'] ?? '',
    'role' => $role,
    'prodi' => $_SESSION['profil']['prodi'] ?? 'Informatika',
    'foto' => $_SESSION['profil']['foto'] ?? '',
];

$stmt_cur = $conn->prepare("SELECT " . implode(", ", $select_cols) . " FROM users WHERE id = ? LIMIT 1");
if ($stmt_cur) {
    $stmt_cur->bind_param("i", $uid);
    $stmt_cur->execute();
    $res_cur = $stmt_cur->get_result()->fetch_assoc();
    $stmt_cur->close();
    if ($res_cur) {
        $user_data = array_merge($user_data, $res_cur);
    }
}

$daftar_mhs = [];
if (in_array($role, ['kaprodi', 'admin'], true)) {
    $q_mhs = $conn->query("SELECT id, username, nama_lengkap FROM users WHERE role = 'mahasiswa' ORDER BY nama_lengkap ASC");
    if ($q_mhs) {
        while ($m = $q_mhs->fetch_assoc()) {
            $daftar_mhs[] = $m;
        }
    }
}

$foto_file = trim((string) ($user_data['foto'] ?? ''));
$foto_url  = ($foto_file !== '' && file_exists(__DIR__ . '/uploads/foto/' . $foto_file))
    ? 'uploads/foto/' . rawurlencode($foto_file)
    : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil — SIAKAD STMIK PESAT NABIRE</title>
    <link rel="stylesheet" href="assets/style.css?v=5">
</head>
<body>
<div class="topbar">
    <a href="dashboard.php">&larr; Dashboard</a>
    <span>Profil Pengguna (<?= htmlspecialchars(strtoupper($role)) ?>)</span>
</div>

<div class="bungkus">
    <div class="kotak">
        <h1>Profil Akademik</h1>
        <?php if ($pesan !== ''): ?><div class="notif-ok"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>
        <?php if ($error !== ''): ?><div class="notif-err"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <div class="grid-profil">
            <div>
                <div class="kotak-foto">
                    <?php if ($foto_url !== ''): ?>
                        <img src="<?= htmlspecialchars($foto_url) ?>" alt="Foto Profil">
                    <?php else: ?>
                        <span>&#128100;</span>
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <table>
                    <tr>
                        <td><strong>Nama Lengkap</strong></td>
                        <td><strong><?= htmlspecialchars(strtoupper((string) $user_data['nama_lengkap'])) ?></strong></td>
                    </tr>
                    <tr>
                        <td><strong>NIM / Nomor Induk</strong></td>
                        <td><?= htmlspecialchars((string) $user_data['username']) ?></td>
                    </tr>
                    <tr>
                        <td><strong>Program Studi</strong></td>
                        <td><?= htmlspecialchars((string) ($user_data['prodi'] ?? 'Informatika')) ?></td>
                    </tr>
                    <tr>
                        <td><strong>Peran</strong></td>
                        <td><?= htmlspecialchars(ucfirst((string) $user_data['role'])) ?></td>
                    </tr>
                </table>

                <?php if ($role === 'mahasiswa'): ?>
                    <div class="catatan-kunci">
                        Data identitas mahasiswa dikunci untuk mencegah perubahan nama atau data akademik oleh pihak yang tidak berwenang. Perubahan data identitas dilakukan oleh <strong>Kaprodi</strong>, sedangkan mahasiswa hanya dapat memperbarui <strong>foto profil</strong>.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="kotak">
        <h2>Ubah Foto Profil</h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="aksi" value="upload_foto">
            <div class="form-row">
                <label for="foto_profil">Pilih Foto Profil (JPG / PNG / WEBP, maks. 2 MB)</label>
                <input type="file" id="foto_profil" name="foto_profil" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
            </div>
            <button type="submit">Simpan Foto Profil</button>
        </form>
    </div>

    <?php if (in_array($role, ['kaprodi', 'admin'], true)): ?>
        <div class="kotak">
            <h2>Kelola Data Identitas Mahasiswa (Khusus Kaprodi)</h2>
            <form method="POST">
                <input type="hidden" name="aksi" value="edit_mahasiswa_kaprodi">
                <div class="form-row">
                    <label for="target_user_id">Pilih Mahasiswa</label>
                    <select id="target_user_id" name="target_user_id" required>
                        <option value="">-- Pilih Mahasiswa --</option>
                        <?php foreach ($daftar_mhs as $m): ?>
                            <option value="<?= (int) $m['id'] ?>">
                                <?= htmlspecialchars($m['username'] . ' - ' . strtoupper($m['nama_lengkap'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <label for="nama_lengkap">Nama Lengkap Resmi Mahasiswa</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" required>
                </div>
                <?php if (in_array('prodi', $cols, true)): ?>
                    <div class="form-row">
                        <label for="prodi">Program Studi</label>
                        <input type="text" id="prodi" name="prodi" value="Informatika">
                    </div>
                <?php endif; ?>
                <button type="submit">Simpan Perubahan Data Mahasiswa</button>
            </form>
        </div>
    <?php endif; ?>
</div>
</body>
</html>