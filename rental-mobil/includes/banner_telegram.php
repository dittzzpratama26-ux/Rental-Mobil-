<?php
// includes/banner_telegram.php - Pengingat menautkan Telegram (notifikasi hanya dikirim lewat Telegram)
// Variabel opsional: $bannerPrefix ('' untuk halaman utama, '../' untuk admin)
if (isLoggedIn() && isset($koneksi) && !in_array(basename($_SERVER['PHP_SELF']), ['profil.php', 'tautkan.php'], true)) {
    $__q = mysqli_query($koneksi, "SELECT telegram_chat_id FROM users WHERE id = " . (int)$_SESSION['user_id']);
    $__r = $__q ? mysqli_fetch_assoc($__q) : null;
    if ($__r && empty($__r['telegram_chat_id'])):
        $__p = isset($bannerPrefix) ? $bannerPrefix : '';
?>
<div class="alert alert-info persist" style="margin:12px auto;max-width:1100px;">
    🔔 <strong>Notifikasi pesanan hanya dikirim lewat Telegram.</strong>
    Akun Anda belum tertaut, jadi Anda tidak akan menerima kabar apa pun.
    <a class="btn btn-primary btn-sm" href="<?php echo $__p; ?>tautkan.php" target="_blank" rel="noopener" style="margin-left:6px;">Tautkan Telegram (1 klik)</a>
</div>
<?php endif; } ?>
