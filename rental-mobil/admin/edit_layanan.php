<?php
// admin/edit_layanan.php - Ubah Layanan
require_once '../config/db.php';
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Ubah Layanan';
$error = '';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = mysqli_prepare($koneksi, "SELECT * FROM layanan_mobil WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$layanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$layanan) {
    header('Location: kelola_layanan.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_layanan = trim($_POST['nama_layanan']);
    $deskripsi = trim($_POST['deskripsi']);
    $harga = (float)$_POST['harga'];

    if ($nama_layanan === '' || $harga < 0) {
        $error = 'Lengkapi semua field dengan benar.';
    } else {
        $update = mysqli_prepare($koneksi, "UPDATE layanan_mobil SET nama_layanan=?, deskripsi=?, harga=? WHERE id=?");
        mysqli_stmt_bind_param($update, 'ssdi', $nama_layanan, $deskripsi, $harga, $id);
        if (mysqli_stmt_execute($update)) {
            header('Location: kelola_layanan.php?msg=' . urlencode('Layanan berhasil diperbarui.'));
            exit;
        } else {
            $error = 'Gagal memperbarui layanan.';
        }
    }
}

require_once 'includes/admin_header.php';
?>

<div class="topbar"><h1>Ubah Data Layanan</h1></div>

<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="form-card" style="margin:0;">
    <form method="POST" action="edit_layanan.php?id=<?php echo $id; ?>">
        <div class="form-group">
            <label for="nama_layanan">Nama Layanan</label>
            <input type="text" id="nama_layanan" name="nama_layanan" required value="<?php echo htmlspecialchars($layanan['nama_layanan']); ?>">
        </div>
        <div class="form-group">
            <label for="deskripsi">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi"><?php echo htmlspecialchars($layanan['deskripsi']); ?></textarea>
        </div>
        <div class="form-group">
            <label for="harga">Harga (Rp)</label>
            <input type="number" id="harga" name="harga" required min="0" value="<?php echo htmlspecialchars($layanan['harga']); ?>">
        </div>
        <button type="submit" class="btn btn-primary">Update Layanan</button>
        <a href="kelola_layanan.php" class="btn btn-outline" style="margin-top:8px;display:block;text-align:center;">Batal</a>
    </form>
</div>

<?php require_once 'includes/admin_footer.php'; ?>
