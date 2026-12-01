<?php
// admin/kelola_mobil.php - Kelola Data Mobil (list, lebih stock mobil, hapus)
require_once '../config/db.php';
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Kelola Data Mobil';

$result = mysqli_query($koneksi, "SELECT * FROM mobil ORDER BY id DESC");

require_once 'includes/admin_header.php';
?>

<div class="topbar">
    <h1>Kelola Data Mobil</h1>
    <a href="tambah_mobil.php" class="btn btn-primary">+ Tambah Data Mobil</a>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($_GET['msg']); ?></div>
<?php endif; ?>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>ID</th><th>Gambar</th><th>Nama</th><th>Tahun</th><th>Harga/Hari</th><th>Aksi</th></tr>
        </thead>
        <tbody>
            <?php while ($m = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td>#<?php echo $m['id']; ?></td>
                    <td style="width:70px;">
                        <?php if (!empty($m['gambar']) && file_exists('../uploads/' . $m['gambar'])): ?>
                            <img src="../uploads/<?php echo htmlspecialchars($m['gambar']); ?>" style="width:60px;height:40px;object-fit:cover;border-radius:4px;">
                        <?php else: ?>
                            <img src="https://placehold.co/60x40?text=No+Img" style="border-radius:4px;">
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($m['nama']); ?></td>
                    <td><?php echo htmlspecialchars($m['tahun']); ?></td>
                    <td><?php echo rupiah($m['harga']); ?></td>
                    <td>
                        <a href="edit_mobil.php?id=<?php echo $m['id']; ?>" class="btn btn-outline btn-sm">Ubah</a>
                        <a href="hapus_mobil.php?id=<?php echo $m['id']; ?>" class="btn btn-danger btn-sm btn-confirm-delete" data-nama="<?php echo htmlspecialchars($m['nama']); ?>">Hapus</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/admin_footer.php'; ?>
