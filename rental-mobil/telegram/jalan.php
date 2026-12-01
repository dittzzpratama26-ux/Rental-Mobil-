<?php
/**
 * telegram/jalan.php
 * Menjalankan bot LANGSUNG DARI BROWSER (tanpa terminal) - cocok untuk XAMPP/Laragon.
 *
 * Buka sekali:  http://localhost/rental-mobil/telegram/jalan.php?key=<TELEGRAM_WEBHOOK_SECRET>
 * Proses tetap hidup di server walau tab ditutup (maks. 8 jam, lalu buka lagi).
 * Hentikan   :  ...jalan.php?key=<SECRET>&stop=1
 * Tombolnya tersedia di Admin -> Telegram Bot.
 */
define('SKIP_SESSION', true);
require_once __DIR__ . '/handler.php';

$key = $_GET['key'] ?? '';
if (php_sapi_name() !== 'cli' && !hash_equals(TELEGRAM_WEBHOOK_SECRET, (string)$key)) {
    http_response_code(403); exit('Forbidden');
}
header('Content-Type: text/plain; charset=utf-8');

$stopFile = __DIR__ . '/stop.flag';
if (!empty($_GET['stop'])) {
    file_put_contents($stopFile, '1');
    exit("Perintah berhenti dikirim. Bot akan berhenti dalam beberapa detik.\n");
}
if (!telegramAktif()) exit("Token belum diisi di config/telegram.php\n");

// Hanya satu proses bot pada satu waktu
$lock = fopen(__DIR__ . '/bot.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    exit("Bot sudah berjalan. Tidak perlu dibuka lagi.\n");
}
@unlink($stopFile);

ignore_user_abort(true);
set_time_limit(0);
while (ob_get_level() > 0) @ob_end_flush();

$me = tg_request('getMe');
if (empty($me['ok'])) exit("Gagal terhubung ke Telegram: " . ($me['description'] ?? '?') . "\n");
tg_request('deleteWebhook', ['drop_pending_updates' => false]);
echo "Bot @" . $me['result']['username'] . " AKTIF. Tab ini boleh ditutup.\n";
@flush();

$mulai = time();
$offset = 0;
while (time() - $mulai < 8 * 3600) {
    if (is_file($stopFile)) { @unlink($stopFile); break; }
    botHeartbeat();
    $res = tg_request('getUpdates', ['offset' => $offset, 'timeout' => 20, 'allowed_updates' => ['message', 'callback_query']]);
    if (empty($res['ok'])) { sleep(4); continue; }
    foreach ($res['result'] as $update) {
        $offset = $update['update_id'] + 1;
        try { handleUpdate($update); }
        catch (Throwable $e) { tg_log(null, 'masuk', 'ERROR handler', 'gagal', $e->getMessage()); }
    }
}
flock($lock, LOCK_UN);
