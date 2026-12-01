<?php
// admin/kelola_layanan.php - Kelola Data Layanan (melihat daftar seluruh layanan)
require_once '../config/db.php';
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Kelola Data Layanan';

$result = mysqli_query($koneksi, "SELECT * FROM layanan_mobil ORDER BY id DESC");

require_once 'includes/admin_header.php';
?>

<div class="topbar">
    <h1>Kelola Data Layanan</h1>
    <a href="tambah_layanan.php" class="btn btn-primary">+ Tambah Layanan</a>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($_GET['msg']); ?></div>
<?php endif; ?>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>ID</th><th>Nama Layanan</th><th>Deskripsi</th><th>Harga</th><th>Aksi</th></tr>
        </thead>
        <tbody>
            <?php while ($l = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td>#<?php echo $l['id']; ?></td>
                    <td><?php echo htmlspecialchars($l['nama_layanan']); ?></td>
                    <td><?php echo htmlspecialchars($l['deskripsi']); ?></td>
                    <td><?php echo rupiah($l['harga']); ?></td>
                    <td>
                        <a href="edit_layanan.php?id=<?php echo $l['id']; ?>" class="btn btn-outline btn-sm">Ubah</a>
                        <a href="hapus_layanan.php?id=<?php echo $l['id']; ?>" class="btn btn-danger btn-sm btn-confirm-delete" data-nama="<?php echo htmlspecialchars($l['nama_layanan']); ?>">Hapus</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/admin_footer.php'; ?>
