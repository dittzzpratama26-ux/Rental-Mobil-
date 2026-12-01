<?php
// profil.php - Data diri + Hubungkan Telegram (untuk pelanggan & admin)
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/notifikasi.php';
require_once 'includes/booking_service.php';
require_once 'includes/akun_telegram.php';
requireLogin();

$base = '';
$pageTitle = 'Profil';
$userId = (int)$_SESSION['user_id'];
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['simpan_profil'])) {
        $nama = trim($_POST['nama_lengkap'] ?? '');
        $hp   = normalisasiNoHp($_POST['no_hp'] ?? '');
        if ($hp !== '' && !noHpValid($hp)) {
            $err = 'Nomor HP tidak valid. Contoh: 081234567890';
        } else {
            $st = mysqli_prepare($koneksi, "UPDATE users SET nama_lengkap = ?, no_hp = ? WHERE id = ?");
            mysqli_stmt_bind_param($st, 'ssi', $nama, $hp, $userId);
            mysqli_stmt_execute($st);
            $msg = 'Profil disimpan.';
        }
    } elseif (isset($_POST['buat_kode'])) {
        buatKodeTautan($userId);
        $msg = 'Kode tautan dibuat. Berlaku 15 menit.';
    } elseif (isset($_POST['putuskan'])) {
        putuskanTelegram($userId);
        $msg = 'Tautan Telegram diputus.';
    } elseif (isset($_POST['tes_telegram'])) {
        $u = getUserById($userId);
        if ($u && $u['telegram_chat_id']) {
            $ok = tg_send((int)$u['telegram_chat_id'], "✅ Tes notifikasi dari " . h(NAMA_USAHA) . ". Telegram Anda sudah terhubung dengan baik.");
            if ($ok) $msg = 'Pesan tes terkirim ke Telegram Anda.'; else $err = 'Gagal mengirim pesan tes. Pastikan bot sedang aktif.';
        }
    }
}

$u = getUserById($userId);
$kodeAktif = ($u['telegram_link_code'] && $u['telegram_link_expired'] && strtotime($u['telegram_link_expired']) > time()) ? $u['telegram_link_code'] : null;
$botUser = (TELEGRAM_BOT_USERNAME !== 'ISI_USERNAME_BOT') ? TELEGRAM_BOT_USERNAME : null;

require_once 'includes/header.php';
?>

<div class="container section">
    <h2 class="section-title">Profil Saya</h2>

    <?php if ($msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

    <div class="profil-grid">
        <div class="form-card" style="max-width:none;margin:0;">
            <h2 style="font-size:18px;">Data Diri</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" value="<?php echo htmlspecialchars($u['username']); ?>" disabled>
                </div>
                <div class="form-group">
                    <label for="nama_lengkap">Nama Lengkap</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" maxlength="100" value="<?php echo htmlspecialchars($u['nama_lengkap'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="no_hp">Nomor HP</label>
                    <input type="text" id="no_hp" name="no_hp" placeholder="08xxxxxxxxxx" value="<?php echo htmlspecialchars($u['no_hp'] ?? ''); ?>">
                </div>
                <button type="submit" name="simpan_profil" class="btn btn-primary">Simpan</button>
            </form>
        </div>

        <div class="form-card" style="max-width:none;margin:0;">
            <h2 style="font-size:18px;">🤖 Hubungkan Telegram</h2>
            <?php if ($u['telegram_chat_id']): ?>
                <div class="alert alert-success persist">
                    Telegram <strong>tertaut</strong><?php echo $u['telegram_username'] ? ' (@' . htmlspecialchars($u['telegram_username']) . ')' : ''; ?>.
                    <?php echo $u['role'] === 'admin' ? 'Anda akan menerima notifikasi pesanan masuk & dapat mengonfirmasi lewat tombol di bot.' : 'Anda akan menerima notifikasi status pesanan di Telegram.'; ?>
                </div>
                <form method="POST" style="display:flex;gap:8px;">
                    <button name="tes_telegram" value="1" class="btn btn-outline">Kirim pesan tes</button>
                    <button name="putuskan" value="1" class="btn btn-danger" onclick="return confirm('Putuskan tautan Telegram?');">Putuskan</button>
                </form>
            <?php else: ?>
                <p class="section-subtitle" style="margin-bottom:12px;">Terima notifikasi otomatis &amp; pesan mobil langsung lewat chat Telegram.</p>
                <?php if ($kodeAktif): ?>
                    <div class="alert alert-info persist">
                        Kode tautan Anda: <strong style="font-size:20px;letter-spacing:2px;"><?php echo htmlspecialchars($kodeAktif); ?></strong><br>
                        <small>Berlaku sampai <?php echo date('H:i', strtotime($u['telegram_link_expired'])); ?>. Kirim ke bot: <code>/hubungkan <?php echo htmlspecialchars($kodeAktif); ?></code></small>
                    </div>
                    <?php if ($botUser): ?>
                        <a class="btn btn-primary" style="display:block;text-align:center;" target="_blank" rel="noopener"
                           href="<?php echo htmlspecialchars(linkBotTelegram('link_' . $kodeAktif)); ?>">Buka Telegram &amp; tautkan otomatis</a>
                    <?php else: ?>
                        <div class="alert alert-error persist">Username bot belum diatur di config/telegram.php.</div>
                    <?php endif; ?>
                    <form method="POST" style="margin-top:10px;"><button name="buat_kode" value="1" class="btn btn-outline">Buat kode baru</button></form>
                <?php else: ?>
                    <a class="btn btn-primary" style="display:block;text-align:center;margin-bottom:10px;" href="tautkan.php" target="_blank" rel="noopener">Tautkan Telegram (1 klik)</a>
                    <form method="POST"><button name="buat_kode" value="1" class="btn btn-outline">Atau buat kode manual</button></form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
