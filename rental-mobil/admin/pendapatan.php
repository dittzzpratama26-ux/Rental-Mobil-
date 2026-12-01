<?php
// admin/pendapatan.php - Kelola Pendapatan / Lihat Pendapatan / Rekap Pendapatan
require_once '../config/db.php';
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Rekap Pendapatan';

$totalPendapatan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COALESCE(SUM(total_harga),0) AS total FROM booking WHERE status != 'dibatalkan'"))['total'];
$totalSelesai = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COALESCE(SUM(total_harga),0) AS total FROM booking WHERE status = 'selesai'"))['total'];
$totalBerjalan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COALESCE(SUM(total_harga),0) AS total FROM booking WHERE status IN ('pending','dikonfirmasi','berlangsung')"))['total'];

$rekapBulanan = mysqli_query($koneksi, "
    SELECT DATE_FORMAT(tgl_rental, '%Y-%m') AS bulan, SUM(total_harga) AS total, COUNT(*) AS jumlah
    FROM booking
    WHERE status != 'dibatalkan'
    GROUP BY bulan
    ORDER BY bulan DESC
");

require_once 'includes/admin_header.php';
?>

<div class="topbar"><h1>Rekap Pendapatan</h1></div>

<div class="dash-grid">
    <div class="dash-card">
        <div class="label">Total Pendapatan</div>
        <div class="value"><?php echo rupiah($totalPendapatan); ?></div>
    </div>
    <div class="dash-card">
        <div class="label">Pendapatan Selesai</div>
        <div class="value"><?php echo rupiah($totalSelesai); ?></div>
    </div>
    <div class="dash-card">
        <div class="label">Pendapatan Berjalan</div>
        <div class="value"><?php echo rupiah($totalBerjalan); ?></div>
    </div>
</div>

<h2 class="section-title" style="font-size:18px;">Pendapatan per Bulan</h2>
<div class="table-wrap">
    <table>
        <thead><tr><th>Bulan</th><th>Jumlah Booking</th><th>Total Pendapatan</th></tr></thead>
        <tbody>
            <?php while ($r = mysqli_fetch_assoc($rekapBulanan)): ?>
                <tr>
                    <td><?php echo date('F Y', strtotime($r['bulan'] . '-01')); ?></td>
                    <td><?php echo $r['jumlah']; ?></td>
                    <td><?php echo rupiah($r['total']); ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/admin_footer.php'; ?>
