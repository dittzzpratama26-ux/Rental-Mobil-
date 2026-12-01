<?php
/**
 * telegram/webhook.php
 * Endpoint yang dipanggil Telegram setiap ada pesan masuk (mode PRODUKSI).
 * Wajib HTTPS & domain publik. Daftarkan lewat: Admin -> Telegram Bot -> Pasang Webhook.
 *
 * Untuk pengembangan di localhost (XAMPP) gunakan telegram/polling.php.
 */

define('SKIP_SESSION', true);   // webhook tidak butuh session/cookie
require_once __DIR__ . '/handler.php';

// Verifikasi: hanya Telegram yang mengetahui secret token ini
$secret = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '';
if (!hash_equals(TELEGRAM_WEBHOOK_SECRET, $secret)) {
    http_response_code(403);
    exit('Forbidden');
}

$raw = file_get_contents('php://input');
$update = json_decode($raw, true);

// Balas 200 secepatnya agar Telegram tidak mengirim ulang
http_response_code(200);
header('Content-Type: application/json');
echo json_encode(['ok' => true]);
if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();

if (is_array($update)) {
    try {
        handleUpdate($update);
    } catch (Throwable $e) {
        tg_log(null, 'masuk', 'ERROR handler', 'gagal', $e->getMessage());
    }
}
