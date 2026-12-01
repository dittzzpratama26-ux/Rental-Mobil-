<?php
// riwayat.php - Lihat Riwayat Saya (+ batalkan booking pending)
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/notifikasi.php';
require_once 'includes/booking_service.php';
requireLogin();

if (isAdmin()) {
    header('Location: admin/dashboard.php');
    exit;
}

$base = '';
$pageTitle = 'Riwayat Booking Saya';
$userId = (int)$_SESSION['user_id'];
$msg = '';
$err = '';

// Pembatalan oleh pelanggan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['batal_id'])) {
    $bid = (int)$_POST['batal_id'];
    $b = getBookingDetail($bid);
    if (!$b || (int)$b['user_id'] !== $userId) {
        $err = 'Booking tidak ditemukan.';
    } else {
        $r = ubahStatusBooking($bid, 'dibatalkan', 'web_user', $userId);
        if ($r['ok']) $msg = 'Booking ' . $b['kode_booking'] . ' berhasil dibatalkan.';
        else $err = $r['error'];
    }
}

$stmt = mysqli_prepare($koneksi, "
    SELECT b.*, m.nama AS nama_mobil, m.tahun,
           (SELECT GROUP_CONCAT(l.nama_layanan SEPARATOR ', ')
              FROM booking_layanan bl JOIN layanan_mobil l ON l.id = bl.layanan_id WHERE bl.booking_id = b.id) AS nama_layanan
    FROM booking b
    JOIN mobil m ON m.id = b.mobil_id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
");
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

require_once 'includes/header.php';
?>

<div class="container section">
    <h2 class="section-title">Riwayat Booking Saya</h2>
    <p class="section-subtitle">Pantau status pemesanan mobil Anda di sini. Perubahan status dikirim otomatis lewat Telegram — <a href="profil.php" style="color:var(--primary);">hubungkan akun Telegram</a> Anda untuk menerimanya.</p>

    <?php if ($msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

    <?php if (mysqli_num_rows($result) === 0): ?>
        <div class="empty-state">Anda belum pernah melakukan booking. <a href="index.php" style="color:var(--primary);">Cari mobil sekarang</a>.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Mobil</th>
                        <th>Tanggal</th>
                        <th>Layanan</th>
                        <th>Total Harga</th>
                        <th>Via</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($b = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($b['kode_booking']); ?></strong></td>
                            <td><?php echo htmlspecialchars($b['nama_mobil'] . ' (' . $b['tahun'] . ')'); ?></td>
                            <td><?php echo tglIndo($b['tgl_rental']); ?> – <?php echo tglIndo($b['tgl_selesai']); ?><br><small style="color:var(--text-muted)"><?php echo (int)$b['lama_sewa']; ?> hari</small></td>
                            <td><?php echo $b['nama_layanan'] ? htmlspecialchars($b['nama_layanan']) : '-'; ?></td>
                            <td><?php echo rupiah($b['total_harga']); ?></td>
                            <td><?php echo $b['sumber'] === 'telegram' ? '🤖 Telegram' : '🌐 Web'; ?></td>
                            <td><span class="badge badge-<?php echo $b['status']; ?>"><?php echo ucfirst($b['status']); ?></span></td>
                            <td>
                                <?php if ($b['status'] === 'pending'): ?>
                                    <form method="POST" action="riwayat.php" onsubmit="return confirm('Batalkan booking <?php echo htmlspecialchars($b['kode_booking']); ?>?');">
                                        <input type="hidden" name="batal_id" value="<?php echo $b['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Batalkan</button>
                                    </form>
                                <?php else: ?>-<?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
