<?php
// includes/header.php
require_once __DIR__ . '/../config/telegram.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo isset($pageTitle) ? $pageTitle . ' - RentalKu' : 'RentalKu'; ?></title>
<link rel="stylesheet" href="<?php echo isset($base) ? $base : ''; ?>css/style.css">
</head>
<body>

<nav class="navbar">
    <a href="<?php echo isset($base) ? $base : ''; ?>index.php" class="logo">Rental<span>Ku</span></a>
    <ul>
        <li><a href="<?php echo isset($base) ? $base : ''; ?>index.php">Katalog Mobil</a></li>
        <?php if (isLoggedIn() && !isAdmin()): ?>
            <li><a href="<?php echo isset($base) ? $base : ''; ?>riwayat.php">Riwayat Saya</a></li>
            <li><a href="<?php echo isset($base) ? $base : ''; ?>booking.php">Booking</a></li>
        <?php endif; ?>
        <?php if (isLoggedIn() && !isAdmin()): ?>
            <li><a href="<?php echo isset($base) ? $base : ''; ?>profil.php">Profil</a></li>
        <?php endif; ?>
        <?php if (!isAdmin()): ?>
            <li><a href="<?php echo htmlspecialchars(linkBotTelegram()); ?>" target="_blank" rel="noopener">🤖 Chat Bot Telegram</a></li>
        <?php endif; ?>
        <?php if (isAdmin()): ?>
            <li><a href="<?php echo isset($base) ? $base : ''; ?>admin/dashboard.php">Dashboard Admin</a></li>
        <?php endif; ?>
        <?php if (isLoggedIn()): ?>
            <li>Halo, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></li>
            <li><a href="<?php echo isset($base) ? $base : ''; ?>logout.php" class="btn btn-outline btn-sm">Logout</a></li>
        <?php else: ?>
            <li><a href="<?php echo isset($base) ? $base : ''; ?>login.php" class="btn btn-outline btn-sm">Login</a></li>
            <li><a href="<?php echo isset($base) ? $base : ''; ?>register.php" class="btn btn-primary btn-sm">Daftar Akun Baru</a></li>
        <?php endif; ?>
    </ul>
</nav>
<?php require_once __DIR__ . '/banner_telegram.php'; ?>
