<?php
// admin/tambah_mobil.php - Menambahkan Data Mobil
require_once '../config/db.php';
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Tambah Mobil';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama']);
    $tahun = (int)$_POST['tahun'];
    $harga = (float)$_POST['harga'];
    $deskripsi = trim($_POST['deskripsi']);
    $gambarNama = null;

    if ($nama === '' || $tahun <= 0 || $harga <= 0) {
        $error = 'Lengkapi semua field dengan benar.';
    } else {
        // Upload gambar jika ada
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === 0) {
            $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array($ext, $allowed)) {
                $gambarNama = 'mobil_' . time() . '_' . rand(100,999) . '.' . $ext;
                move_uploaded_file($_FILES['gambar']['tmp_name'], '../uploads/' . $gambarNama);
            }
        }

        $stmt = mysqli_prepare($koneksi, "INSERT INTO mobil (nama, tahun, harga, gambar, deskripsi) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'sidss', $nama, $tahun, $harga, $gambarNama, $deskripsi);
        if (mysqli_stmt_execute($stmt)) {
            header('Location: kelola_mobil.php?msg=' . urlencode('Data mobil berhasil ditambahkan.'));
            exit;
        } else {
            $error = 'Gagal menyimpan data mobil.';
        }
    }
}

require_once 'includes/admin_header.php';
?>

<div class="topbar"><h1>Tambah Data Mobil</h1></div>

<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="form-card" style="margin:0;">
    <form method="POST" action="tambah_mobil.php" enctype="multipart/form-data">
        <div class="form-group">
            <label for="nama">Nama Mobil</label>
            <input type="text" id="nama" name="nama" required value="<?php echo isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : ''; ?>">
        </div>
        <div class="form-group">
            <label for="tahun">Tahun</label>
            <input type="number" id="tahun" name="tahun" required min="1990" max="2030" value="<?php echo isset($_POST['tahun']) ? htmlspecialchars($_POST['tahun']) : ''; ?>">
        </div>
        <div class="form-group">
            <label for="harga">Harga Sewa per Hari (Rp)</label>
            <input type="number" id="harga" name="harga" required min="0" value="<?php echo isset($_POST['harga']) ? htmlspecialchars($_POST['harga']) : ''; ?>">
        </div>
        <div class="form-group">
            <label for="deskripsi">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi"><?php echo isset($_POST['deskripsi']) ? htmlspecialchars($_POST['deskripsi']) : ''; ?></textarea>
        </div>
        <div class="form-group">
            <label for="gambar">Foto Mobil</label>
            <input type="file" id="gambar" name="gambar" accept="image/*">
        </div>
        <button type="submit" class="btn btn-primary">Simpan Data Mobil</button>
        <a href="kelola_mobil.php" class="btn btn-outline" style="margin-top:8px;display:block;text-align:center;">Batal</a>
    </form>
</div>

<?php require_once 'includes/admin_footer.php'; ?>
