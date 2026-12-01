<?php
// admin/tambah_layanan.php - Menambahkan Data Layanan
require_once '../config/db.php';
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Tambah Layanan';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_layanan = trim($_POST['nama_layanan']);
    $deskripsi = trim($_POST['deskripsi']);
    $harga = (float)$_POST['harga'];

    if ($nama_layanan === '' || $harga < 0) {
        $error = 'Lengkapi semua field dengan benar.';
    } else {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO layanan_mobil (nama_layanan, deskripsi, harga) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'ssd', $nama_layanan, $deskripsi, $harga);
        if (mysqli_stmt_execute($stmt)) {
            header('Location: kelola_layanan.php?msg=' . urlencode('Layanan berhasil ditambahkan.'));
            exit;
        } else {
            $error = 'Gagal menyimpan layanan.';
        }
    }
}

require_once 'includes/admin_header.php';
?>

<div class="topbar"><h1>Tambah Data Layanan</h1></div>

<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="form-card" style="margin:0;">
    <form method="POST" action="tambah_layanan.php">
        <div class="form-group">
            <label for="nama_layanan">Nama Layanan</label>
            <input type="text" id="nama_layanan" name="nama_layanan" required value="<?php echo isset($_POST['nama_layanan']) ? htmlspecialchars($_POST['nama_layanan']) : ''; ?>">
        </div>
        <div class="form-group">
            <label for="deskripsi">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi"><?php echo isset($_POST['deskripsi']) ? htmlspecialchars($_POST['deskripsi']) : ''; ?></textarea>
        </div>
        <div class="form-group">
            <label for="harga">Harga (Rp)</label>
            <input type="number" id="harga" name="harga" required min="0" value="<?php echo isset($_POST['harga']) ? htmlspecialchars($_POST['harga']) : ''; ?>">
        </div>
        <button type="submit" class="btn btn-primary">Simpan Layanan</button>
        <a href="kelola_layanan.php" class="btn btn-outline" style="margin-top:8px;display:block;text-align:center;">Batal</a>
    </form>
</div>

<?php require_once 'includes/admin_footer.php'; ?>
