<?php
// admin/dashboard.php - Lihat Dashboard
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/notifikasi.php';
requireAdmin();

$pageTitle = 'Dashboard';

$totalMobil = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM mobil"))['jml'];
$totalUser = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM users WHERE role='user'"))['jml'];
$totalBookingPending = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM booking WHERE status='pending'"))['jml'];
$totalPendapatan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COALESCE(SUM(total_harga),0) AS total FROM booking WHERE status != 'dibatalkan'"))['total'];

$totalViaTelegram = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM booking WHERE sumber='telegram'"))['jml'];

$bookingTerbaru = mysqli_query($koneksi, "
    SELECT b.id, b.kode_booking, b.sumber, b.nama, b.tgl_rental, b.total_harga, b.status, m.nama AS nama_mobil
    FROM booking b JOIN mobil m ON m.id = b.mobil_id
    ORDER BY b.created_at DESC LIMIT 8
");

require_once 'includes/admin_header.php';
?>

<div class="topbar">
    <h1>Dashboard Admin</h1>
</div>

<div class="dash-grid">
    <div class="dash-card">
        <div class="label">Total Mobil</div>
        <div class="value"><?php echo $totalMobil; ?></div>
    </div>
    <div class="dash-card">
        <div class="label">Total Pengguna</div>
        <div class="value"><?php echo $totalUser; ?></div>
    </div>
    <div class="dash-card">
        <div class="label">Pesanan Pending</div>
        <div class="value"><?php echo $totalBookingPending; ?></div>
    </div>
    <div class="dash-card">
        <div class="label">Total Pendapatan</div>
        <div class="value"><?php echo rupiah($totalPendapatan); ?></div>
    </div>
    <div class="dash-card">
        <div class="label">Booking via Telegram</div>
        <div class="value"><?php echo $totalViaTelegram; ?></div>
    </div>
</div>

<h2 class="section-title" style="font-size:18px;">Pesanan Masuk Terbaru</h2>
<div class="table-wrap">
    <table>
        <thead>
            <tr><th>Kode</th><th>Pemesan</th><th>Mobil</th><th>Tgl Rental</th><th>Total</th><th>Via</th><th>Status</th></tr>
        </thead>
        <tbody>
            <?php while ($row = mysqli_fetch_assoc($bookingTerbaru)): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['kode_booking']); ?></td>
                    <td><?php echo htmlspecialchars($row['nama']); ?></td>
                    <td><?php echo htmlspecialchars($row['nama_mobil']); ?></td>
                    <td><?php echo date('d M Y', strtotime($row['tgl_rental'])); ?></td>
                    <td><?php echo rupiah($row['total_harga']); ?></td>
                    <td><?php echo $row['sumber'] === 'telegram' ? '🤖' : '🌐'; ?></td>
                    <td><span class="badge badge-<?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/admin_footer.php'; ?>
