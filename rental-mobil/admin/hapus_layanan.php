<?php
// admin/hapus_layanan.php - Membatalkan Data Layanan (hapus)
require_once '../config/db.php';
require_once '../includes/auth.php';
requireAdmin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    $stmt = mysqli_prepare($koneksi, "DELETE FROM layanan_mobil WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
}

header('Location: kelola_layanan.php?msg=' . urlencode('Layanan berhasil dihapus.'));
exit;
