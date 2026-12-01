<?php
/**
 * telegram/polling.php
 * Menjalankan bot di komputer lokal TANPA domain/HTTPS (XAMPP/Laragon).
 *
 * Cara pakai (terminal / CMD / VSCode terminal), dari folder rental-mobil:
 *     php telegram/polling.php
 * Biarkan jendela terminal tetap terbuka selama bot dipakai. Tekan Ctrl+C untuk berhenti.
 *
 * Catatan: webhook dan polling tidak bisa aktif bersamaan; skrip ini otomatis
 * menghapus webhook sebelum mulai.
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Jalankan lewat terminal: php telegram/polling.php');
}

require_once __DIR__ . '/handler.php';

if (!telegramAktif()) {
    fwrite(STDERR, "Token belum diisi. Edit config/telegram.php terlebih dahulu.\n");
    exit(1);
}

$me = tg_request('getMe');
if (empty($me['ok'])) {
    fwrite(STDERR, "Gagal terhubung ke Telegram: " . ($me['description'] ?? 'tidak diketahui') . "\n");
    exit(1);
}
tg_request('deleteWebhook', ['drop_pending_updates' => false]);
botHeartbeat();
echo "Bot @" . $me['result']['username'] . " aktif (mode polling). Ctrl+C untuk berhenti.\n";

$offset = 0;
while (true) {
    botHeartbeat();
    $res = tg_request('getUpdates', ['offset' => $offset, 'timeout' => 25, 'allowed_updates' => ['message', 'callback_query']]);
    if (empty($res['ok'])) {
        echo "[" . date('H:i:s') . "] Gagal getUpdates: " . ($res['description'] ?? '?') . " - coba lagi 5 detik\n";
        sleep(5);
        continue;
    }
    foreach ($res['result'] as $update) {
        $offset = $update['update_id'] + 1;
        try {
            handleUpdate($update);
        } catch (Throwable $e) {
            echo "[" . date('H:i:s') . "] ERROR: " . $e->getMessage() . "\n";
            tg_log(null, 'masuk', 'ERROR handler', 'gagal', $e->getMessage());
        }
    }
}
