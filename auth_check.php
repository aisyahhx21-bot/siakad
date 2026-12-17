<?php
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}

function cek_akses(array $allowed_roles) {
    if (!in_array($_SESSION['role'], $allowed_roles)) {
        echo "<h3>403 - Akses Ditolak</h3>
              <p>Role Anda (<b>" . strtoupper($_SESSION['role']) . "</b>) tidak diizinkan mengakses halaman atau tindakan ini.</p>
              <a href='../dashboard.php'>Kembali ke Dashboard</a>";
        exit;
    }
}
?>