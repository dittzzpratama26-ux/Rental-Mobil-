<?php
/**
 * telegram/cek_koneksi.php
 * Diagnosa koneksi website <-> Telegram Bot. Jalankan dari folder rental-mobil:
 *     php telegram/cek_koneksi.php
 * Opsional, kirim pesan tes ke sebuah chat:
 *     php telegram/cek_koneksi.php 123456789
 */
if (php_sapi_name() !== 'cli') { http_response_code(403); exit('Jalankan lewat terminal.'); }

function oke($t)   { echo "  [OK]    $t\n"; }
function gagal($t) { echo "  [GAGAL] $t\n"; }

echo "== Cek koneksi RentalKu <-> Telegram ==\n";

if (function_exists('curl_init')) oke('Ekstensi cURL aktif');
else oke('cURL tidak aktif -> bot memakai cara cadangan (stream PHP), tetap bisa jalan');
if (!function_exists('curl_init') && !ini_get('allow_url_fopen')) { gagal('allow_url_fopen=Off di php.ini: aktifkan agar bisa terhubung.'); exit(1); }
if (!extension_loaded('openssl')) gagal('Ekstensi openssl belum aktif (php.ini: extension=openssl)');

require_once __DIR__ . '/../config/db.php';          // berhenti sendiri bila database gagal
oke('Database "' . DB_NAME . '" terhubung');
foreach (['users', 'booking', 'telegram_log', 'telegram_sessions', 'riwayat_status_booking'] as $t) {
    $r = mysqli_query($koneksi, "SHOW TABLES LIKE '$t'");
    ($r && mysqli_num_rows($r)) ? oke("Tabel $t ada") : gagal("Tabel $t TIDAK ada -> import database.sql / migrasi_v2.sql");
}

require_once __DIR__ . '/../includes/telegram.php';
if (!telegramAktif()) { gagal('Token belum diisi di config/telegram.php'); exit(1); }

$me = tg_request('getMe');
if (empty($me['ok'])) {
    gagal('Token ditolak / tidak ada internet: ' . ($me['description'] ?? '?'));
    echo "         -> Buat ulang token di @BotFather lalu isi ke config/telegram.php\n";
    exit(1);
}
oke('Token valid. Bot: @' . $me['result']['username'] . ' (' . $me['result']['first_name'] . ')');
if (strcasecmp($me['result']['username'], TELEGRAM_BOT_USERNAME) !== 0) {
    gagal('TELEGRAM_BOT_USERNAME di config (' . TELEGRAM_BOT_USERNAME . ') berbeda dengan bot asli (' . $me['result']['username'] . ')');
}

$wh = tg_request('getWebhookInfo');
$url = $wh['result']['url'] ?? '';
if ($url !== '') {
    echo "  [INFO]  Webhook lama aktif ($url) -> dihapus agar polling bisa jalan\n";
    tg_request('deleteWebhook', ['drop_pending_updates' => false]);
}
$tunda = (int)($wh['result']['pending_update_count'] ?? 0);
oke("Pesan menunggu dibalas: $tunda (akan dibalas saat polling dijalankan)");

$cmd = tg_request('setMyCommands', ['commands' => [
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
    ['command' => 'id',        'description' => 'Lihat Chat ID Telegram'],
    ['command' => 'bantuan',   'description' => 'Bantuan'],
]]);
!empty($cmd['ok']) ? oke('Menu perintah bot terdaftar') : gagal('Menu perintah: ' . ($cmd['description'] ?? '?'));

foreach (tg_pasang_tampilan() as $info) oke($info);
is_file(logoBotFile()) ? oke('Logo menu ditemukan (assets/logo_banner.jpg)') : gagal('assets/logo_banner.jpg tidak ada -> menu tampil tanpa logo');

if (!empty($argv[1])) {
    $ok = tg_send((int)$argv[1], '✅ Tes dari RentalKu: website sudah terhubung ke bot.');
    $ok ? oke('Pesan tes terkirim ke chat ' . $argv[1]) : gagal('Pesan tes gagal (chat belum pernah /start ke bot ini?)');
}

echo "\nLangkah berikut: jalankan  php telegram/polling.php  (biarkan terminal tetap terbuka)\n";
