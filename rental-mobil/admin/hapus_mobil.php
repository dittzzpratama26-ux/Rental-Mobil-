<?php
// admin/hapus_mobil.php - Menghapus Data Mobil
require_once '../config/db.php';
require_once '../includes/auth.php';
requireAdmin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    $stmt = mysqli_prepare($koneksi, "DELETE FROM mobil WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
}

header('Location: kelola_mobil.php?msg=' . urlencode('Data mobil berhasil dihapus.'));
exit;
