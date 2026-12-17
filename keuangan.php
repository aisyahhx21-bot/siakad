<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.php?login=1");
    exit;
}

$uid    = (int) $_SESSION['user_id'];
$nama   = $_SESSION['nama_lengkap'] ?? 'Pengguna SIAKAD';
$role   = strtolower(trim((string) ($_SESSION['role'] ?? 'mahasiswa')));
$id_num = (string) ($_SESSION['username'] ?? '');
$is_keu = in_array($role, ['admin', 'bendahara', 'administrasi', 'baak', 'staf'], true);

$pesan = '';
$error = '';

$rek_file = dirname(__DIR__, 2) . '/config/rekening_bendahara.json';
$has_rek_tb = false;
$rek_cols = [];
$cek_rek = $conn->query("SHOW TABLES LIKE 'rekening_bank'");
if ($cek_rek && $cek_rek->num_rows > 0) {
    $has_rek_tb = true;
    $res_rc = $conn->query("SHOW COLUMNS FROM rekening_bank");
    if ($res_rc) {
        while ($rc = $res_rc->fetch_assoc()) {
            $rek_cols[] = $rc['Field'];
        }
    }
}

$daftar_rekening = [];
if ($has_rek_tb && !empty($rek_cols)) {
    $order_r = in_array('id', $rek_cols, true) ? " ORDER BY id ASC" : "";
    $res_r = $conn->query("SELECT * FROM rekening_bank" . $order_r);
    if ($res_r) {
        while ($rr = $res_r->fetch_assoc()) {
            $daftar_rekening[] = [
                'nama_bank' => (string) ($rr['nama_bank'] ?? ($rr['bank'] ?? '')),
                'no_rek'    => (string) ($rr['no_rek'] ?? ($rr['nomor_rekening'] ?? ($rr['rekening'] ?? ''))),
                'atas_nama' => (string) ($rr['atas_nama'] ?? ($rr['pemilik'] ?? '')),
            ];
        }
    }
} elseif (file_exists($rek_file)) {
    $decoded = json_decode((string) file_get_contents($rek_file), true);
    if (is_array($decoded)) {
        foreach ($decoded as $item) {
            if (!empty($item['nama_bank']) || !empty($item['no_rek'])) {
                $daftar_rekening[] = [
                    'nama_bank' => (string) ($item['nama_bank'] ?? ''),
                    'no_rek'    => (string) ($item['no_rek'] ?? ''),
                    'atas_nama' => (string) ($item['atas_nama'] ?? ''),
                ];
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_keu && ($_POST['aksi'] ?? '') === 'simpan_rekening') {
    $bank_baru = strtoupper(trim((string) ($_POST['nama_bank'] ?? '')));
    $rek_baru  = trim((string) ($_POST['no_rek'] ?? ''));
    $an_baru   = strtoupper(trim((string) ($_POST['atas_nama'] ?? 'STMIK PESAT NABIRE')));

    if ($bank_baru === '' || $rek_baru === '') {
        $error = "Nama bank dan nomor rekening wajib diisi.";
    } else {
        $saved = false;
        if ($has_rek_tb && !empty($rek_cols)) {
            $b_col  = in_array('nama_bank', $rek_cols, true) ? 'nama_bank' : (in_array('bank', $rek_cols, true) ? 'bank' : '');
            $nr_col = in_array('no_rek', $rek_cols, true) ? 'no_rek' : (in_array('nomor_rekening', $rek_cols, true) ? 'nomor_rekening' : (in_array('rekening', $rek_cols, true) ? 'rekening' : ''));
            $an_col = in_array('atas_nama', $rek_cols, true) ? 'atas_nama' : (in_array('pemilik', $rek_cols, true) ? 'pemilik' : '');

            if ($b_col !== '' && $nr_col !== '') {
                $kol_r = ["`$b_col`", "`$nr_col`"];
                $ph_r  = ["?", "?"];
                $tp_r  = "ss";
                $vl_r  = [$bank_baru, $rek_baru];

                if ($an_col !== '') {
                    $kol_r[] = "`$an_col`";
                    $ph_r[]  = "?";
                    $tp_r   .= "s";
                    $vl_r[]  = $an_baru;
                }

                $stmt_r = $conn->prepare("INSERT INTO rekening_bank (" . implode(", ", $kol_r) . ") VALUES (" . implode(", ", $ph_r) . ")");
                if ($stmt_r) {
                    $stmt_r->bind_param($tp_r, ...$vl_r);
                    $saved = $stmt_r->execute();
                    $stmt_r->close();
                }
            }
        }

        if (!$saved) {
            if (!is_dir(dirname($rek_file))) {
                @mkdir(dirname($rek_file), 0777, true);
            }
            $daftar_rekening[] = [
                'nama_bank' => $bank_baru,
                'no_rek'    => $rek_baru,
                'atas_nama' => $an_baru,
            ];
            $saved = (file_put_contents($rek_file, json_encode($daftar_rekening, JSON_PRETTY_PRINT)) !== false);
        }

        if ($saved) {
            $pesan = "Rekening pembayaran $bank_baru - $rek_baru berhasil ditambahkan.";
            if ($has_rek_tb && !empty($rek_cols)) {
                $daftar_rekening = [];
                $order_r = in_array('id', $rek_cols, true) ? " ORDER BY id ASC" : "";
                $res_r = $conn->query("SELECT * FROM rekening_bank" . $order_r);
                if ($res_r) {
                    while ($rr = $res_r->fetch_assoc()) {
                        $daftar_rekening[] = [
                            'nama_bank' => (string) ($rr['nama_bank'] ?? ($rr['bank'] ?? '')),
                            'no_rek'    => (string) ($rr['no_rek'] ?? ($rr['nomor_rekening'] ?? ($rr['rekening'] ?? ''))),
                            'atas_nama' => (string) ($rr['atas_nama'] ?? ($rr['pemilik'] ?? '')),
                        ];
                    }
                }
            }
        } else {
            $error = "Gagal menyimpan rekening pembayaran.";
        }
    }
}

$u_cols = [];
$res_uc = $conn->query("SHOW COLUMNS FROM users");
if ($res_uc) {
    while ($uc = $res_uc->fetch_assoc()) {
        $u_cols[] = $uc['Field'];
    }
}

$daftar_mhs = [];
if ($is_keu && in_array('id', $u_cols, true)) {
    $res_mhs = $conn->query("SELECT * FROM users WHERE role = 'mahasiswa' ORDER BY nama_lengkap ASC");
    if ($res_mhs) {
        while ($rm = $res_mhs->fetch_assoc()) {
            $daftar_mhs[] = $rm;
        }
    }
}

$tabel_bayar = '';
$b_cols = [];
foreach (['pembayaran', 'pembayaran_spp', 'spp', 'tagihan', 'keuangan'] as $tb_k) {
    $cek_tb = $conn->query("SHOW TABLES LIKE '" . $conn->real_escape_string($tb_k) . "'");
    if ($cek_tb && $cek_tb->num_rows > 0) {
        $tabel_bayar = $tb_k;
        $res_bc = $conn->query("SHOW COLUMNS FROM `" . $conn->real_escape_string($tb_k) . "`");
        if ($res_bc) {
            while ($bc = $res_bc->fetch_assoc()) {
                $b_cols[] = $bc['Field'];
            }
        }
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'simpan_pembayaran') {
    $mhs_target = ($is_keu && !empty($_POST['mahasiswa_id'])) ? (int) $_POST['mahasiswa_id'] : $uid;
    $nominal    = (float) ($_POST['nominal'] ?? 0);
    $rek_idx    = (int) ($_POST['rekening_idx'] ?? 0);
    $rek_dipilih = $daftar_rekening[$rek_idx] ?? null;
    $info_rek   = $rek_dipilih
        ? ($rek_dipilih['nama_bank'] . ' - ' . $rek_dipilih['no_rek'] . ($rek_dipilih['atas_nama'] !== '' ? ' a.n. ' . $rek_dipilih['atas_nama'] : ''))
        : '';
    $ket_dasar  = trim((string) ($_POST['keterangan'] ?? 'Pembayaran SPP Semester Ganjil 2026/2027'));
    $keterangan = ($info_rek !== '' && stripos($ket_dasar, $rek_dipilih['no_rek']) === false)
        ? ($ket_dasar . ' [' . $info_rek . ']')
        : $ket_dasar;
    $status_byr = $is_keu ? trim((string) ($_POST['status_bayar'] ?? 'Lunas')) : 'Menunggu Verifikasi';
    $bea_persen = $is_keu ? (int) ($_POST['beasiswa_persen'] ?? 0) : 0;

    if ($bea_persen < 0) $bea_persen = 0;
    if ($bea_persen > 100) $bea_persen = 100;

    if ($nominal < 0) {
        $error = "Nominal pembayaran tidak boleh negatif.";
    } else {
        $nim_target = $id_num;
        $stmt_nt = $conn->prepare("SELECT username FROM users WHERE id = ? LIMIT 1");
        if ($stmt_nt) {
            $stmt_nt->bind_param("i", $mhs_target);
            $stmt_nt->execute();
            $rnt = $stmt_nt->get_result()->fetch_assoc();
            if ($rnt && !empty($rnt['username'])) {
                $nim_target = (string) $rnt['username'];
            }
            $stmt_nt->close();
        }

        if ($tabel_bayar !== '' && !empty($b_cols)) {
            $mhs_col = in_array('mahasiswa_id', $b_cols, true) ? 'mahasiswa_id' : (in_array('user_id', $b_cols, true) ? 'user_id' : '');
            $st_col  = in_array('status_bayar', $b_cols, true) ? 'status_bayar' : (in_array('status_pembayaran', $b_cols, true) ? 'status_pembayaran' : (in_array('status', $b_cols, true) ? 'status' : ''));
            $nom_col = in_array('nominal', $b_cols, true) ? 'nominal' : (in_array('jumlah', $b_cols, true) ? 'jumlah' : (in_array('total_bayar', $b_cols, true) ? 'total_bayar' : ''));

            $kol_b = [];
            $ph_b  = [];
            $tp_b  = "";
            $vl_b  = [];

            if ($mhs_col !== '') {
                $kol_b[] = "`$mhs_col`";
                $ph_b[]  = "?";
                $tp_b   .= "i";
                $vl_b[]  = $mhs_target;
            }
            if (in_array('nim', $b_cols, true) && $nim_target !== '') {
                $kol_b[] = "`nim`";
                $ph_b[]  = "?";
                $tp_b   .= "s";
                $vl_b[]  = $nim_target;
            }
            if ($nom_col !== '') {
                $kol_b[] = "`$nom_col`";
                $ph_b[]  = "?";
                $tp_b   .= "d";
                $vl_b[]  = $nominal;
            }
            if ($st_col !== '') {
                $kol_b[] = "`$st_col`";
                $ph_b[]  = "?";
                $tp_b   .= "s";
                $vl_b[]  = $status_byr;
            }
            if (in_array('keterangan', $b_cols, true)) {
                $kol_b[] = "`keterangan`";
                $ph_b[]  = "?";
                $tp_b   .= "s";
                $vl_b[]  = $keterangan;
            }
            if (in_array('tanggal', $b_cols, true)) {
                $kol_b[] = "`tanggal`";
                $ph_b[]  = "?";
                $tp_b   .= "s";
                $vl_b[]  = date('Y-m-d');
            }

            if (!empty($kol_b)) {
                $stmt_b = $conn->prepare("INSERT INTO `" . $tabel_bayar . "` (" . implode(", ", $kol_b) . ") VALUES (" . implode(", ", $ph_b) . ")");
                if ($stmt_b) {
                    $stmt_b->bind_param($tp_b, ...$vl_b);
                    $stmt_b->execute();
                    $stmt_b->close();
                }
            }
        }

        if ($is_keu && in_array('id', $u_cols, true)) {
            $sets_u = [];
            $tp_u   = "";
            $vl_u   = [];

            if (in_array('status_bayar', $u_cols, true)) {
                $sets_u[] = "`status_bayar` = ?";
                $tp_u    .= "s";
                $vl_u[]   = $status_byr;
            }
            if (in_array('beasiswa_persen', $u_cols, true)) {
                $sets_u[] = "`beasiswa_persen` = ?";
                $tp_u    .= "i";
                $vl_u[]   = $bea_persen;
            }
            if (in_array('potongan_spp', $u_cols, true)) {
                $sets_u[] = "`potongan_spp` = ?";
                $tp_u    .= "i";
                $vl_u[]   = $bea_persen;
            }
            if (in_array('status_beasiswa', $u_cols, true)) {
                $st_b_val = $bea_persen > 0 ? 'Aktif' : 'Nonaktif';
                $sets_u[] = "`status_beasiswa` = ?";
                $tp_u    .= "s";
                $vl_u[]   = $st_b_val;
            }

            if (!empty($sets_u)) {
                $tp_u  .= "i";
                $vl_u[] = $mhs_target;
                $stmt_u = $conn->prepare("UPDATE users SET " . implode(", ", $sets_u) . " WHERE id = ? LIMIT 1");
                if ($stmt_u) {
                    $stmt_u->bind_param($tp_u, ...$vl_u);
                    $stmt_u->execute();
                    $stmt_u->close();
                }
            }
        }

        $pesan = "Data pembayaran & status beasiswa berhasil disimpan.";
    }
}

$profil_user = [];
$stmt_pu = $conn->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
if ($stmt_pu) {
    $stmt_pu->bind_param("i", $uid);
    $stmt_pu->execute();
    $profil_user = $stmt_pu->get_result()->fetch_assoc() ?: [];
    $stmt_pu->close();
}

$jalur_msk   = (string) ($profil_user['jalur_masuk'] ?? 'Reguler');
$potongan    = (int) ($profil_user['beasiswa_persen'] ?? ($profil_user['potongan_spp'] ?? 0));
$st_bayar_u  = (string) ($profil_user['status_bayar'] ?? 'Belum Lunas');

$riwayat_bayar = [];
if ($tabel_bayar !== '' && !empty($b_cols)) {
    $mhs_col = in_array('mahasiswa_id', $b_cols, true) ? 'mahasiswa_id' : (in_array('user_id', $b_cols, true) ? 'user_id' : '');
    $where_b = [];
    if (!$is_keu) {
        $conds = [];
        if ($mhs_col !== '') $conds[] = "`$mhs_col` = $uid";
        if (in_array('nim', $b_cols, true) && $id_num !== '') {
            $conds[] = "`nim` = '" . $conn->real_escape_string($id_num) . "'";
        }
        if (!empty($conds)) {
            $where_b[] = "(" . implode(" OR ", $conds) . ")";
        }
    }
    $where_sql = !empty($where_b) ? " WHERE " . implode(" AND ", $where_b) : "";
    $order_sql = in_array('id', $b_cols, true) ? " ORDER BY id DESC" : "";
    $res_rb = $conn->query("SELECT * FROM `" . $tabel_bayar . "`" . $where_sql . $order_sql);
    if ($res_rb) {
        while ($rrb = $res_rb->fetch_assoc()) {
            $riwayat_bayar[] = $rrb;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran &amp; Beasiswa — SIAKAD STMIK PESAT NABIRE</title>
    <link rel="stylesheet" href="../../assets/style.css?v=5">
</head>
<body>

<div class="topbar">
    <a href="../../dashboard.php">&larr; Kembali ke Dashboard</a>
    <span>Pembayaran &amp; Beasiswa — <?= htmlspecialchars($nama) ?> (<?= htmlspecialchars(strtoupper($role)) ?>)</span>
</div>

<div class="bungkus">
    <div class="kotak">
        <div class="baris-judul">
            <h1>Pembayaran SPP &amp; Beasiswa</h1>
            <span class="label-status">Ganjil 2026/2027</span>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="notif-ok"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="notif-err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="info-grid" style="margin-bottom:18px;">
            <div class="info-item">
                <div class="info-label">Jalur Masuk</div>
                <div class="info-val"><?= htmlspecialchars($jalur_msk) ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Potongan Beasiswa</div>
                <div class="info-val"><?= $potongan ?>%</div>
            </div>
            <div class="info-item">
                <div class="info-label">Status Pembayaran</div>
                <div class="info-val"><?= htmlspecialchars($st_bayar_u) ?></div>
            </div>
        </div>

        <h2 style="margin-top:8px; color:#1e3a8a;">Rekening Tujuan Pembayaran</h2>
        <?php if (!empty($daftar_rekening)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Bank</th>
                        <th>Nomor Rekening</th>
                        <th>Atas Nama</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_rekening as $rek): ?>
                        <tr>
                            <td><?= htmlspecialchars($rek['nama_bank'] !== '' ? $rek['nama_bank'] : '-') ?></td>
                            <td><?= htmlspecialchars($rek['no_rek'] !== '' ? $rek['no_rek'] : '-') ?></td>
                            <td><?= htmlspecialchars($rek['atas_nama'] !== '' ? $rek['atas_nama'] : '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="kartu-item">
                Belum ada nomor rekening dan bank yang dicantumkan oleh bendahara.
            </div>
        <?php endif; ?>

        <?php if ($is_keu): ?>
            <h2 style="margin-top:20px; color:#1e3a8a;">Cantumkan Rekening &amp; Bank (Bendahara)</h2>
            <form method="POST" autocomplete="off" style="margin-bottom:20px;">
                <input type="hidden" name="aksi" value="simpan_rekening">

                <div class="form-row">
                    <label for="nama_bank">Nama Bank</label>
                    <input type="text" id="nama_bank" name="nama_bank" placeholder="Contoh: BRI / BANK PAPUA / BNI / MANDIRI" required>
                </div>

                <div class="form-row">
                    <label for="no_rek">Nomor Rekening</label>
                    <input type="text" id="no_rek" name="no_rek" placeholder="Contoh: 0123-01-000456-50-1" required>
                </div>

                <div class="form-row">
                    <label for="atas_nama">Atas Nama Rekening</label>
                    <input type="text" id="atas_nama" name="atas_nama" value="STMIK PESAT NABIRE" required>
                </div>

                <button type="submit">Simpan Rekening Bank</button>
            </form>
        <?php endif; ?>

        <h2 style="margin-top:16px; color:#1e3a8a;">Catat / Konfirmasi Pembayaran</h2>
        <form method="POST">
            <input type="hidden" name="aksi" value="simpan_pembayaran">

            <?php if (!empty($daftar_rekening)): ?>
                <div class="form-row">
                    <label for="rekening_idx">Pilih Bank &amp; Nomor Rekening</label>
                    <select id="rekening_idx" name="rekening_idx">
                        <?php foreach ($daftar_rekening as $idx => $rk): ?>
                            <option value="<?= $idx ?>">
                                <?= htmlspecialchars($rk['nama_bank'] . ' - ' . $rk['no_rek'] . ($rk['atas_nama'] !== '' ? ' (' . $rk['atas_nama'] . ')' : '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <?php if ($is_keu && !empty($daftar_mhs)): ?>
                <div class="form-row">
                    <label for="mahasiswa_id">Mahasiswa</label>
                    <select id="mahasiswa_id" name="mahasiswa_id" required>
                        <?php foreach ($daftar_mhs as $dm): ?>
                            <option value="<?= (int) ($dm['id'] ?? 0) ?>">
                                <?= htmlspecialchars(($dm['username'] ?? '') . ' - ' . strtoupper((string) ($dm['nama_lengkap'] ?? 'Mahasiswa')) . ' [' . ($dm['status_bayar'] ?? 'Belum Lunas') . ']') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <label for="beasiswa_persen">Potongan Beasiswa / SPP (%)</label>
                    <input type="number" id="beasiswa_persen" name="beasiswa_persen" min="0" max="100" value="<?= $potongan ?>">
                </div>

                <div class="form-row">
                    <label for="status_bayar">Status Pembayaran</label>
                    <select id="status_bayar" name="status_bayar">
                        <option value="Lunas">Lunas</option>
                        <option value="Belum Lunas">Belum Lunas</option>
                    </select>
                </div>
            <?php endif; ?>

            <div class="form-row">
                <label for="nominal">Nominal Pembayaran (Rp)</label>
                <input type="number" step="100" min="0" id="nominal" name="nominal" value="0" required>
            </div>

            <div class="form-row">
                <label for="keterangan">Keterangan / Jenis Pembayaran</label>
                <input type="text" id="keterangan" name="keterangan" value="Pembayaran SPP Semester Ganjil 2026/2027" required>
            </div>

            <button type="submit">Simpan Data Keuangan</button>
        </form>

        <h2 style="margin-top:22px; color:#1e3a8a;">Riwayat Pembayaran</h2>
        <?php if (!empty($riwayat_bayar)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>NIM</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($riwayat_bayar as $rb): ?>
                        <?php
                        $tgl_b = (string) ($rb['tanggal'] ?? ($rb['created_at'] ?? '-'));
                        $nim_b = (string) ($rb['nim'] ?? ($id_num !== '' ? $id_num : '-'));
                        $nom_b = $rb['nominal'] ?? ($rb['jumlah'] ?? ($rb['total_bayar'] ?? 0));
                        $st_b  = (string) ($rb['status_bayar'] ?? ($rb['status_pembayaran'] ?? ($rb['status'] ?? '-')));
                        $ket_b = (string) ($rb['keterangan'] ?? '-');
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($tgl_b) ?></td>
                            <td><?= htmlspecialchars($nim_b) ?></td>
                            <td>Rp <?= number_format((float) $nom_b, 0, ',', '.') ?></td>
                            <td><?= htmlspecialchars($st_b) ?></td>
                            <td><?= htmlspecialchars($ket_b) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="kartu-item">
                Belum ada riwayat pembayaran tercatat.
            </div>
        <?php endif; ?>

        <div class="bar-tombol">
            <a href="../registrasi/users.php" class="tombol-biru">Manajemen Akun &amp; Beasiswa</a>
            <a href="../../dashboard.php" class="tombol-kuning">Kembali ke Dashboard</a>
        </div>
    </div>
</div>

</body>
</html>