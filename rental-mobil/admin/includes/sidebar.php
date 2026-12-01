<?php
// admin/includes/sidebar.php
$current = basename($_SERVER['PHP_SELF']);
?>
<div class="sidebar" id="adminSidebar">
    <div class="brand">Rental<span style="color:var(--accent);">Ku</span> Admin</div>
    <a href="dashboard.php" class="<?php echo $current === 'dashboard.php' ? 'active' : ''; ?>">📊 Lihat Dashboard</a>
    <a href="kelola_mobil.php" class="<?php echo in_array($current, ['kelola_mobil.php','tambah_mobil.php','edit_mobil.php']) ? 'active' : ''; ?>">🚗 Kelola Data Mobil</a>
    <a href="kelola_layanan.php" class="<?php echo in_array($current, ['kelola_layanan.php','tambah_layanan.php','edit_layanan.php']) ? 'active' : ''; ?>">🛎️ Kelola Data Layanan</a>
    <a href="kelola_booking.php" class="<?php echo $current === 'kelola_booking.php' ? 'active' : ''; ?>">📅 Pesanan Masuk / Booking</a>
    <a href="pendapatan.php" class="<?php echo $current === 'pendapatan.php' ? 'active' : ''; ?>">💰 Rekap Pendapatan</a>
    <a href="telegram.php" class="<?php echo $current === 'telegram.php' ? 'active' : ''; ?>">🤖 Telegram Bot</a>
    <a href="../profil.php">👤 Profil &amp; Tautan Telegram</a>
    <a href="../index.php">🌐 Lihat Situs</a>
    <a href="../logout.php">🚪 Log Out</a>
</div>
