<?php // includes/footer.php
require_once __DIR__ . '/../config/telegram.php'; ?>
<footer>
    &copy; <?php echo date('Y'); ?> RentalKu — Sistem Rental Mobil Online. Dibangun dengan PHP &amp; MySQLi.
    <br>Pesan &amp; terima notifikasi lewat Telegram: <a href="<?php echo htmlspecialchars(linkBotTelegram()); ?>" target="_blank" rel="noopener" style="text-decoration:underline;">@<?php echo htmlspecialchars(TELEGRAM_BOT_USERNAME); ?></a>
</footer>
<script src="<?php echo isset($base) ? $base : ''; ?>js/script.js"></script>
</body>
</html>
