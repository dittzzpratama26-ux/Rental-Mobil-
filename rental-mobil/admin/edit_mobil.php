<?php
// admin/edit_mobil.php - Ubah Data Mobil
require_once '../config/db.php';
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Ubah Mobil';
$error = '';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = mysqli_prepare($koneksi, "SELECT * FROM mobil WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$mobil = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$mobil) {
    header('Location: kelola_mobil.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama']);
    $tahun = (int)$_POST['tahun'];
    $harga = (float)$_POST['harga'];
    $deskripsi = trim($_POST['deskripsi']);
    $gambarNama = $mobil['gambar'];

    if ($nama === '' || $tahun <= 0 || $harga <= 0) {
        $error = 'Lengkapi semua field dengan benar.';
    } else {
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === 0) {
            $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array($ext, $allowed)) {
                $gambarNama = 'mobil_' . time() . '_' . rand(100,999) . '.' . $ext;
                move_uploaded_file($_FILES['gambar']['tmp_name'], '../uploads/' . $gambarNama);
            }
        }

        $update = mysqli_prepare($koneksi, "UPDATE mobil SET nama=?, tahun=?, harga=?, gambar=?, deskripsi=? WHERE id=?");
        mysqli_stmt_bind_param($update, 'sidssi', $nama, $tahun, $harga, $gambarNama, $deskripsi, $id);
        if (mysqli_stmt_execute($update)) {
            header('Location: kelola_mobil.php?msg=' . urlencode('Data mobil berhasil diperbarui.'));
            exit;
        } else {
            $error = 'Gagal memperbarui data mobil.';
        }
    }
}

require_once 'includes/admin_header.php';
?>

<div class="topbar"><h1>Ubah Data Mobil</h1></div>

<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="form-card" style="margin:0;">
    <form method="POST" action="edit_mobil.php?id=<?php echo $id; ?>" enctype="multipart/form-data">
        <div class="form-group">
            <label for="nama">Nama Mobil</label>
            <input type="text" id="nama" name="nama" required value="<?php echo htmlspecialchars($mobil['nama']); ?>">
        </div>
        <div class="form-group">
            <label for="tahun">Tahun</label>
            <input type="number" id="tahun" name="tahun" required min="1990" max="2030" value="<?php echo htmlspecialchars($mobil['tahun']); ?>">
        </div>
        <div class="form-group">
            <label for="harga">Harga Sewa per Hari (Rp)</label>
            <input type="number" id="harga" name="harga" required min="0" value="<?php echo htmlspecialchars($mobil['harga']); ?>">
        </div>
        <div class="form-group">
            <label for="deskripsi">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi"><?php echo htmlspecialchars($mobil['deskripsi']); ?></textarea>
        </div>
        <div class="form-group">
            <label for="gambar">Ganti Foto Mobil (opsional)</label>
            <input type="file" id="gambar" name="gambar" accept="image/*">
            <?php if (!empty($mobil['gambar']) && file_exists('../uploads/' . $mobil['gambar'])): ?>
                <img src="../uploads/<?php echo htmlspecialchars($mobil['gambar']); ?>" style="width:100px;margin-top:8px;border-radius:6px;">
            <?php endif; ?>
        </div>
        <button type="submit" class="btn btn-primary">Update Data Mobil</button>
        <a href="kelola_mobil.php" class="btn btn-outline" style="margin-top:8px;display:block;text-align:center;">Batal</a>
    </form>
</div>

<?php require_once 'includes/admin_footer.php'; ?>
