<?php
// tautkan.php - Satu klik: buat kode tautan lalu buka bot Telegram (deep link /start link_KODE)
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/notifikasi.php';
require_once 'includes/akun_telegram.php';
requireLogin();

$userId = (int)$_SESSION['user_id'];
$u = getUserById($userId);
if ($u && !empty($u['telegram_chat_id'])) {          // sudah tertaut
    header('Location: ' . (isAdmin() ? 'admin/telegram.php' : 'profil.php'));
    exit;
}
$kode = buatKodeTautan($userId);
header('Location: ' . linkBotTelegram('link_' . $kode));
exit;
