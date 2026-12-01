<?php
// admin/telegram.php - Panel kontrol Telegram Bot: status, webhook, menu perintah, tes kirim, log
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/notifikasi.php';
requireAdmin();

$pageTitle = 'Telegram Bot';
$msg = ''; $err = '';

// URL webhook yang disarankan (otomatis dari alamat situs saat ini)
$skema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$dirSitus = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
$urlSaran = $skema . '://' . $_SERVER['HTTP_HOST'] . $dirSitus . '/telegram/webhook.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!telegramAktif()) {
        $err = 'Token bot belum diisi di config/telegram.php.';
    } elseif (isset($_POST['set_webhook'])) {
        $url = trim($_POST['webhook_url'] ?? '');
        if (strpos($url, 'https://') !== 0) {
            $err = 'Webhook wajib memakai HTTPS (http://localhost tidak bisa). Untuk localhost gunakan mode polling.';
        } else {
            $r = tg_request('setWebhook', [
                'url' => $url,
                'secret_token' => TELEGRAM_WEBHOOK_SECRET,
                'allowed_updates' => ['message', 'callback_query'],
            ]);
            if (!empty($r['ok'])) $msg = 'Webhook terpasang: ' . $url; else $err = 'Gagal: ' . ($r['description'] ?? 'tidak diketahui');
        }
    } elseif (isset($_POST['hapus_webhook'])) {
        $r = tg_request('deleteWebhook');
        if (!empty($r['ok'])) $msg = 'Webhook dihapus. Anda bisa memakai mode polling.'; else $err = 'Gagal: ' . ($r['description'] ?? '');
    } elseif (isset($_POST['set_commands'])) {
        $r = tg_request('setMyCommands', ['commands' => [
            ['command' => 'start',     'description' => 'Mulai / menu utama'],
            ['command' => 'mobil',     'description' => 'Lihat daftar mobil'],
            ['command' => 'cari',      'description' => 'Cari mobil: /cari avanza 2022'],
            ['command' => 'booking',   'description' => 'Pesan mobil'],
            ['command' => 'status',    'description' => 'Cek status: /status KODE'],
            ['command' => 'riwayat',   'description' => 'Riwayat pesanan saya'],
            ['command' => 'batal',     'description' => 'Batalkan pesanan: /batal KODE'],
            ['command' => 'harga',     'description' => 'Harga sewa mobil'],
    ['command' => 'web',       'description' => 'Link website'],
    ['command' => 'layanan',   'description' => 'Layanan tambahan'],
            ['command' => 'hubungkan', 'description' => 'Tautkan akun website'],
            ['command' => 'bantuan',   'description' => 'Bantuan'],
        ]]);
        if (!empty($r['ok'])) {
            $tampil = tg_pasang_tampilan();   // tombol Menu + deskripsi bot
            $msg = 'Menu perintah bot berhasil didaftarkan. ' . implode('; ', $tampil) . '.';
        } else {
            $err = 'Gagal: ' . ($r['description'] ?? '');
        }
    } elseif (isset($_POST['kirim_link_web'])) {
        $web = urlWebPublik();
        if ($web === '') {
            $err = 'Isi URL_WEB di config/telegram.php dengan alamat website publik (bukan localhost) terlebih dahulu.';
        } else {
            $q = mysqli_query($koneksi, "SELECT telegram_chat_id FROM users WHERE role='user' AND is_guest=0 AND telegram_chat_id IS NOT NULL");
            $total = 0; $ok = 0;
            while ($r = mysqli_fetch_assoc($q)) {
                $total++;
                if (tg_send((int)$r['telegram_chat_id'], "🌐 <b>" . h(NAMA_USAHA) . "</b>\n\nPesan mobil juga bisa lewat website kami:\n" . h($web), [[['text' => '🌐 Buka Website', 'url' => $web]]])) $ok++;
            }
            $msg = "Link website terkirim ke $ok dari $total pelanggan yang tertaut Telegram.";
        }
    } elseif (isset($_POST['tes_kirim'])) {
        $ids = chatIdAdmin();
        if (!$ids) {
            $err = 'Belum ada admin yang menautkan Telegram. Buka Profil → Hubungkan Telegram.';
        } else {
            $ok = 0;
            foreach ($ids as $cid) if (tg_send($cid, "✅ Tes dari panel admin " . h(NAMA_USAHA) . ". Notifikasi pesanan akan dikirim ke chat ini.")) $ok++;
            $msg = "Pesan tes terkirim ke $ok dari " . count($ids) . " chat admin.";
            if ($ok < count($ids)) $err = 'Sebagian gagal; lihat log di bawah. (Admin harus menekan Start pada bot lebih dulu.)';
        }
    }
}

// Status bot
$me = telegramAktif() ? tg_request('getMe') : null;
$wh = telegramAktif() ? tg_request('getWebhookInfo') : null;

// Statistik
$stat = mysqli_fetch_assoc(mysqli_query($koneksi, "
    SELECT (SELECT COUNT(*) FROM users WHERE telegram_chat_id IS NOT NULL AND role='user') AS pelanggan_tertaut,
           (SELECT COUNT(*) FROM users WHERE telegram_chat_id IS NOT NULL AND role='admin') AS admin_tertaut,
           (SELECT COUNT(*) FROM booking WHERE sumber='telegram') AS booking_telegram,
           (SELECT COUNT(*) FROM telegram_log WHERE arah='keluar' AND status='ok') AS notif_terkirim,
           (SELECT COUNT(*) FROM telegram_log WHERE status='gagal') AS log_gagal"));
$log = mysqli_query($koneksi, "SELECT * FROM telegram_log ORDER BY id DESC LIMIT 40");

require_once 'includes/admin_header.php';
?>

<div class="topbar"><h1>🤖 Telegram Bot</h1></div>

<?php if ($msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

<div class="dash-grid">
    <div class="dash-card"><div class="label">Pelanggan tertaut</div><div class="value"><?php echo (int)$stat['pelanggan_tertaut']; ?></div></div>
    <div class="dash-card"><div class="label">Admin tertaut</div><div class="value"><?php echo (int)$stat['admin_tertaut']; ?></div></div>
    <div class="dash-card"><div class="label">Booking via Telegram</div><div class="value"><?php echo (int)$stat['booking_telegram']; ?></div></div>
    <div class="dash-card"><div class="label">Notif terkirim ke Telegram</div><div class="value"><?php echo (int)$stat['notif_terkirim']; ?></div></div>
</div>

<?php
$jalan = botSedangJalan();
$urlJalan = '../telegram/jalan.php?key=' . urlencode(TELEGRAM_WEBHOOK_SECRET);
?>
<div class="alert <?php echo $jalan ? 'alert-success' : 'alert-error'; ?> persist">
    <?php if ($jalan): ?>
        ✅ <strong>Bot sedang berjalan</strong> dan akan membalas pesan di Telegram.
        <a class="btn btn-outline btn-sm" target="_blank" href="<?php echo htmlspecialchars($urlJalan); ?>&stop=1">Hentikan bot</a>
    <?php else: ?>
        ⛔ <strong>Bot BELUM berjalan</strong> — pesan /start tidak akan dibalas. Klik tombol ini sekali (tab boleh ditutup):
        <a class="btn btn-primary btn-sm" target="_blank" href="<?php echo htmlspecialchars($urlJalan); ?>">▶ Jalankan bot dari browser</a>
        <br><small>Atau jalankan <code>jalankan_bot.bat</code> / <code>php telegram/polling.php</code>. Muat ulang halaman ini setelah ±5 detik untuk melihat statusnya.</small>
    <?php endif; ?>
</div>
<?php
$webBagi = urlWebPublik();
$webDeteksi = $skema . '://' . $_SERVER['HTTP_HOST'] . $dirSitus . '/';
?>
<h2 class="section-title" style="font-size:18px;">Link Website untuk Pelanggan</h2>
<div class="alert <?php echo $webBagi ? 'alert-success' : 'alert-info'; ?> persist">
    <input type="text" readonly value="<?php echo htmlspecialchars($webBagi ?: $webDeteksi); ?>" onclick="this.select()" style="width:100%;max-width:420px;padding:6px;">
    <?php if ($webBagi): ?>
        <a class="btn btn-primary btn-sm" target="_blank" rel="noopener" href="https://wa.me/?text=<?php echo urlencode('Sewa mobil online: ' . $webBagi); ?>">Bagikan via WhatsApp</a>
    <?php else: ?>
        <br><small>Ini alamat yang sedang Anda pakai. Jika berupa <code>localhost</code>/IP lokal, pelanggan di luar komputer ini tidak bisa membukanya.
        Setelah web online (hosting, atau tunnel seperti Cloudflare Tunnel/ngrok), isi <code>URL_WEB</code> di <code>config/telegram.php</code> agar link tampil di sini dan di menu bot.</small>
    <?php endif; ?>
</div>

<h2 class="section-title" style="font-size:18px;">Status Bot</h2>
<?php if (!telegramAktif()): ?>
    <div class="alert alert-error persist">Token belum diisi. Edit <code>config/telegram.php</code> (lihat README bagian “Membuat Bot Telegram”).</div>
<?php elseif (empty($me['ok'])): ?>
    <div class="alert alert-error persist">Tidak dapat terhubung ke Telegram: <?php echo htmlspecialchars($me['description'] ?? 'periksa koneksi internet & token'); ?></div>
<?php else: ?>
    <div class="alert alert-success persist">
        Terhubung sebagai <strong>@<?php echo htmlspecialchars($me['result']['username']); ?></strong> (<?php echo htmlspecialchars($me['result']['first_name']); ?>)
        — <a style="text-decoration:underline;" target="_blank" rel="noopener" href="https://t.me/<?php echo urlencode($me['result']['username']); ?>">buka di Telegram</a>
    </div>
    <div class="alert alert-info persist">
        <strong>Link untuk dibagikan ke pelanggan</strong> (WhatsApp, Instagram, brosur):<br>
        <input type="text" readonly value="<?php echo htmlspecialchars(linkBotTelegram()); ?>" onclick="this.select()" style="width:100%;max-width:420px;padding:6px;margin-top:6px;">
        <a class="btn btn-primary btn-sm" target="_blank" rel="noopener" href="https://wa.me/?text=<?php echo urlencode('Pesan rental mobil lewat Telegram: ' . linkBotTelegram()); ?>">Bagikan via WhatsApp</a>
    </div>
    <p style="margin-bottom:10px;">
        Mode: <?php if (!empty($wh['result']['url'])): ?>
            <strong>Webhook</strong> → <code><?php echo htmlspecialchars($wh['result']['url']); ?></code>
            (antrian: <?php echo (int)($wh['result']['pending_update_count'] ?? 0); ?>)
            <?php if (!empty($wh['result']['last_error_message'])): ?>
                <br><span style="color:var(--danger);">Error terakhir: <?php echo htmlspecialchars($wh['result']['last_error_message']); ?></span>
            <?php endif; ?>
        <?php else: ?>
            <strong>Polling / belum ada webhook</strong> (jalankan <code>php telegram/polling.php</code> di localhost)
        <?php endif; ?>
    </p>
<?php endif; ?>

<div class="profil-grid" style="margin:18px 0;">
    <div class="form-card" style="max-width:none;margin:0;">
        <h2 style="font-size:17px;">Pasang Webhook (hosting HTTPS)</h2>
        <form method="POST">
            <div class="form-group">
                <label for="webhook_url">URL webhook</label>
                <input type="text" id="webhook_url" name="webhook_url" value="<?php echo htmlspecialchars($urlSaran); ?>">
            </div>
            <button name="set_webhook" value="1" class="btn btn-primary">Pasang Webhook</button>
        </form>
        <form method="POST" style="margin-top:8px;"><button name="hapus_webhook" value="1" class="btn btn-outline">Hapus Webhook</button></form>
        <p class="form-footnote" style="margin-top:10px;">Telegram hanya menerima webhook berupa HTTPS publik. Di localhost pakai mode polling.</p>
    </div>
    <div class="form-card" style="max-width:none;margin:0;">
        <h2 style="font-size:17px;">Alat Bantu</h2>
        <form method="POST" style="display:flex;flex-direction:column;gap:8px;">
            <button name="set_commands" value="1" class="btn btn-outline">Daftarkan menu perintah bot</button>
            <button name="tes_kirim" value="1" class="btn btn-outline">Kirim pesan tes ke admin</button>
            <button name="kirim_link_web" value="1" class="btn btn-primary" onclick="return confirm('Kirim link website ke semua pelanggan yang tertaut Telegram?')">Kirim link website ke pelanggan</button>
        </form>
        <p class="form-footnote" style="margin-top:10px;">Admin menerima notifikasi setelah menautkan akun di <a href="../profil.php" style="color:var(--primary);">Profil</a>.</p>
    </div>
</div>

<h2 class="section-title" style="font-size:18px;">Log Pesan Bot Terbaru <?php if ($stat['log_gagal'] > 0): ?><span class="badge badge-gagal"><?php echo (int)$stat['log_gagal']; ?> gagal</span><?php endif; ?></h2>
<div class="table-wrap">
    <table>
        <thead><tr><th>Waktu</th><th>Chat ID</th><th>Arah</th><th>Pesan</th><th>Status</th></tr></thead>
        <tbody>
            <?php if (mysqli_num_rows($log) === 0): ?>
                <tr><td colspan="5" style="text-align:center;color:var(--text-muted);">Belum ada aktivitas.</td></tr>
            <?php endif; ?>
            <?php while ($l = mysqli_fetch_assoc($log)): ?>
                <tr>
                    <td style="white-space:nowrap;"><?php echo date('d/m H:i:s', strtotime($l['created_at'])); ?></td>
                    <td><?php echo htmlspecialchars((string)$l['chat_id']); ?></td>
                    <td><?php echo $l['arah'] === 'masuk' ? '⬅️ masuk' : '➡️ keluar'; ?></td>
                    <td><?php echo htmlspecialchars(mb_substr($l['pesan'], 0, 120)); ?><?php if ($l['keterangan']): ?><br><small style="color:var(--danger)"><?php echo htmlspecialchars($l['keterangan']); ?></small><?php endif; ?></td>
                    <td><span class="badge badge-<?php echo $l['status']; ?>"><?php echo $l['status']; ?></span></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/admin_footer.php'; ?>
