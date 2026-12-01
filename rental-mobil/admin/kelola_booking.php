<?php
// admin/kelola_booking.php - Pesan Masuk Booking + ubah status (otomatis mengirim notifikasi via Telegram)
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/notifikasi.php';
require_once '../includes/booking_service.php';
requireAdmin();

$pageTitle = 'Pesanan Masuk';
$semuaStatus = ['pending', 'dikonfirmasi', 'berlangsung', 'selesai', 'dibatalkan'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'], $_POST['status'])) {
    $bookingId  = (int)$_POST['booking_id'];
    $statusBaru = $_POST['status'];
    $r = ubahStatusBooking($bookingId, $statusBaru, 'web_admin', (int)$_SESSION['user_id']);
    if ($r['ok']) {
        $q = 'msg=' . urlencode('Status ' . $r['booking']['kode_booking'] . ' diperbarui menjadi ' . $statusBaru . '. Pelanggan diberi notifikasi lewat Telegram (jika sudah tertaut).');
    } else {
        $q = 'err=' . urlencode($r['error']);
    }
    $filter = isset($_GET['status']) ? '&status=' . urlencode($_GET['status']) : '';
    header('Location: kelola_booking.php?' . $q . $filter);
    exit;
}

$filterStatus = (isset($_GET['status']) && in_array($_GET['status'], $semuaStatus, true)) ? $_GET['status'] : '';

$sql = "SELECT b.*, m.nama AS nama_mobil, m.tahun, u.username, u.telegram_chat_id,
               (SELECT GROUP_CONCAT(l.nama_layanan SEPARATOR ', ')
                  FROM booking_layanan bl JOIN layanan_mobil l ON l.id = bl.layanan_id WHERE bl.booking_id = b.id) AS nama_layanan
        FROM booking b
        JOIN mobil m ON m.id = b.mobil_id
        JOIN users u ON u.id = b.user_id";
if ($filterStatus !== '') {
    $st = mysqli_prepare($koneksi, $sql . " WHERE b.status = ? ORDER BY b.created_at DESC");
    mysqli_stmt_bind_param($st, 's', $filterStatus);
    mysqli_stmt_execute($st);
    $result = mysqli_stmt_get_result($st);
} else {
    $result = mysqli_query($koneksi, $sql . " ORDER BY b.created_at DESC");
}
$map = transisiStatus();

require_once 'includes/admin_header.php';
?>

<div class="topbar"><h1>Pesanan Masuk / Booking</h1></div>

<?php if (isset($_GET['msg'])): ?><div class="alert alert-success"><?php echo htmlspecialchars($_GET['msg']); ?></div><?php endif; ?>
<?php if (isset($_GET['err'])): ?><div class="alert alert-error"><?php echo htmlspecialchars($_GET['err']); ?></div><?php endif; ?>

<div class="filter-bar">
    <a href="kelola_booking.php" class="<?php echo $filterStatus === '' ? 'active' : ''; ?>">Semua</a>
    <?php foreach ($semuaStatus as $s): ?>
        <a href="kelola_booking.php?status=<?php echo $s; ?>" class="<?php echo $filterStatus === $s ? 'active' : ''; ?>"><?php echo ucfirst($s); ?></a>
    <?php endforeach; ?>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Kode</th><th>Pemesan</th><th>Mobil</th><th>Tanggal</th><th>Layanan</th><th>Total</th><th>Via</th><th>Status</th><th>Ubah Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($result) === 0): ?>
                <tr><td colspan="9" style="text-align:center;color:var(--text-muted);">Tidak ada pesanan.</td></tr>
            <?php endif; ?>
            <?php while ($b = mysqli_fetch_assoc($result)): ?>
                <?php $next = $map[$b['status']] ?? []; ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($b['kode_booking']); ?></strong></td>
                    <td><?php echo htmlspecialchars($b['nama']); ?><br><small style="color:var(--text-muted)"><?php echo htmlspecialchars($b['no_hp']); ?> · akun: <?php echo htmlspecialchars($b['username']); ?></small></td>
                    <td><?php echo htmlspecialchars($b['nama_mobil'] . ' (' . $b['tahun'] . ')'); ?></td>
                    <td><?php echo tglIndo($b['tgl_rental']); ?> – <?php echo tglIndo($b['tgl_selesai']); ?><br><small style="color:var(--text-muted)"><?php echo (int)$b['lama_sewa']; ?> hari</small></td>
                    <td><?php echo $b['nama_layanan'] ? htmlspecialchars($b['nama_layanan']) : '-'; ?></td>
                    <td><?php echo rupiah($b['total_harga']); ?></td>
                    <td><span class="badge badge-<?php echo $b['sumber']; ?>"><?php echo $b['sumber'] === 'telegram' ? '🤖 Telegram' : '🌐 Web'; ?></span></td>
                    <td><span class="badge badge-<?php echo $b['status']; ?>"><?php echo ucfirst($b['status']); ?></span></td>
                    <td>
                        <?php if ($next): ?>
                            <form method="POST" action="kelola_booking.php<?php echo $filterStatus ? '?status=' . urlencode($filterStatus) : ''; ?>" style="display:flex;gap:6px;">
                                <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
                                <select name="status" style="padding:6px;border-radius:6px;border:1px solid var(--border);">
                                    <?php foreach ($next as $s): ?>
                                        <option value="<?php echo $s; ?>"><?php echo ucfirst($s); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                            </form>
                            <?php if (!empty($b['telegram_chat_id'])): ?><small style="color:var(--text-muted)">🔔 notifikasi ke Telegram</small><?php endif; ?>
                        <?php else: ?>
                            <small style="color:var(--text-muted)">Status final</small>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/admin_footer.php'; ?>
