<?php

// TOKEN BARU DARI BOTFATHER
define('TELEGRAM_BOT_TOKEN', '9238384132:AAHEBqZNKFVQ-hzxoXA0f5DF5SjRMpYY_rA');

// Username bot tanpa tanda @
define('TELEGRAM_BOT_USERNAME', 'Assistant_Sewa_Mobil_bot');

// Secret webhook, buat string acak sendiri
define('TELEGRAM_WEBHOOK_SECRET', '7bd992b6900424e8550cdd6775575393');

// Chat ID admin
define('TELEGRAM_ADMIN_CHAT_IDS', []);

// Nama usaha
define('NAMA_USAHA', 'RentalKu');

// Informasi pembayaran
define('INFO_PEMBAYARAN', 'Pembayaran dilakukan langsung ke admin.');

// Alamat API Telegram (biarkan default; hanya diubah untuk pengujian)
define('TELEGRAM_API_BASE', getenv('TELEGRAM_API_BASE') ?: 'https://api.telegram.org');

// Alamat website yang bisa dibuka pelanggan dari internet (tanpa garis miring di akhir).
// Contoh: 'https://rentalku.com' atau alamat tunnel 'https://abcd.trycloudflare.com'.
// Kosongkan jika belum online (localhost tidak bisa dibuka pelanggan).
define('URL_WEB', '');   // contoh: 'https://rentalku.com'

// Alamat web saat uji coba di komputer sendiri (hanya ditampilkan sebagai teks di bot)
define('URL_WEB_LOKAL', 'http://192.168.100.196/rental-mobil/login.php');

// URL web yang valid & publik? (Telegram menolak tombol ke localhost/IP lokal)
function urlWebPublik() {
    $u = rtrim(URL_WEB, '/');
    if ($u === '' || !preg_match('#^https?://#i', $u)) return '';
    $host = strtolower(parse_url($u, PHP_URL_HOST) ?: '');
    if ($host === '' || $host === 'localhost' || preg_match('/^(127\.|10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/', $host) || substr($host, -6) === '.local') return '';
    return $u;
}

// Link langsung ke bot (bisa dibagikan ke pelanggan). $param = parameter /start (opsional)
function linkBotTelegram($param = '') {
    $u = 'https://t.me/' . TELEGRAM_BOT_USERNAME;
    return $param !== '' ? $u . '?start=' . rawurlencode($param) : $u;
}

function telegramAktif() {
    return TELEGRAM_BOT_TOKEN !== ''
        && strpos(TELEGRAM_BOT_TOKEN, ':') !== false
        && TELEGRAM_BOT_TOKEN !== '9238384132';
}
