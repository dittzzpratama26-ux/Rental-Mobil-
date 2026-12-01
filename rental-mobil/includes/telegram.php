<?php
/**
 * includes/telegram.php
 * Klien Telegram Bot API (cURL) + pencatatan log ke tabel telegram_log.
 * Semua fungsi aman dipanggil: kegagalan kirim TIDAK melempar error ke alur booking.
 */

require_once __DIR__ . '/../config/telegram.php';

/** Catat ke telegram_log */
function tg_log($chatId, $arah, $pesan, $status = 'ok', $ket = null) {
    global $koneksi;
    $pesan = mb_substr((string)$pesan, 0, 2000);
    $ket   = $ket !== null ? mb_substr((string)$ket, 0, 250) : null;
    $stmt = mysqli_prepare($koneksi, "INSERT INTO telegram_log (chat_id, arah, pesan, status, keterangan) VALUES (?, ?, ?, ?, ?)");
    if (!$stmt) return;
    mysqli_stmt_bind_param($stmt, 'issss', $chatId, $arah, $pesan, $status, $ket);
    mysqli_stmt_execute($stmt);
}

/** Berkas CA bundle (XAMPP/Laragon) untuk verifikasi HTTPS tanpa cURL */
function tg_cafile() {
    $kandidat = [
        ini_get('openssl.cafile'),
        ini_get('curl.cainfo'),
        dirname(PHP_BINARY) . '/extras/ssl/cacert.pem',
        'C:/xampp/php/extras/ssl/cacert.pem',
        'C:/xampp/apache/bin/curl-ca-bundle.crt',
        'C:/laragon/etc/ssl/cacert.pem',
        '/etc/ssl/certs/ca-certificates.crt',
    ];
    foreach ($kandidat as $f) if ($f && @is_file($f)) return $f;
    return null;
}

/** Panggil method Bot API. Mengembalikan array hasil decode atau ['ok'=>false,...]
 *  Memakai cURL bila tersedia; jika tidak, otomatis memakai stream PHP (tanpa perlu mengubah php.ini). */
function tg_request($method, $params = []) {
    if (!telegramAktif()) {
        return ['ok' => false, 'description' => 'Token bot belum diisi di config/telegram.php'];
    }
    $url     = TELEGRAM_API_BASE . '/bot' . TELEGRAM_BOT_TOKEN . '/' . $method;
    $body    = json_encode($params, JSON_UNESCAPED_UNICODE);
    $timeout = ($method === 'getUpdates') ? 40 : 15;

    if (function_exists('curl_init') && !getenv('TELEGRAM_NO_CURL')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => $timeout,
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($raw === false) return ['ok' => false, 'description' => 'cURL error: ' . $err];
    } else {
        // ---- Cadangan tanpa cURL: stream PHP (butuh allow_url_fopen + openssl, aktif bawaan XAMPP) ----
        if (!ini_get('allow_url_fopen')) {
            return ['ok' => false, 'description' => 'cURL dan allow_url_fopen sama-sama nonaktif. Aktifkan salah satu di php.ini (extension=curl atau allow_url_fopen=On) lalu restart Apache.'];
        }
        $ssl = ['verify_peer' => true, 'verify_peer_name' => true];
        $ca = tg_cafile();
        if ($ca) $ssl['cafile'] = $ca;
        $ctx = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => "Content-Type: application/json\r\nContent-Length: " . strlen($body) . "\r\n",
                'content'       => $body,
                'timeout'       => $timeout,
                'ignore_errors' => true,
            ],
            'ssl' => $ssl,
        ]);
        $raw = @file_get_contents($url, false, $ctx);
        if ($raw === false) {
            $e = error_get_last();
            $pesan = $e['message'] ?? 'tidak diketahui';
            if (stripos($pesan, 'certificate') !== false || stripos($pesan, 'SSL') !== false) {
                $pesan .= ' | Sertifikat HTTPS tidak terbaca. Aktifkan extension=openssl & isi openssl.cafile di php.ini (XAMPP: php/extras/ssl/cacert.pem).';
            }
            return ['ok' => false, 'description' => 'Koneksi gagal: ' . $pesan];
        }
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : ['ok' => false, 'description' => 'Respons tidak valid'];
}

/** Kirim pesan (HTML). $keyboard = array inline_keyboard (opsional). Return bool */
function tg_send($chatId, $teks, $keyboard = null) {
    if (!$chatId) return false;
    $params = [
        'chat_id'                  => $chatId,
        'text'                     => $teks,
        'parse_mode'               => 'HTML',
        'disable_web_page_preview' => true,
    ];
    if ($keyboard) {
        $params['reply_markup'] = ['inline_keyboard' => $keyboard];
    }
    $res = tg_request('sendMessage', $params);
    $ok  = !empty($res['ok']);
    tg_log($chatId, 'keluar', strip_tags($teks), $ok ? 'ok' : 'gagal', $ok ? null : ($res['description'] ?? 'gagal'));
    return $ok;
}

function tg_edit($chatId, $messageId, $teks, $keyboard = null) {
    $params = [
        'chat_id' => $chatId, 'message_id' => $messageId,
        'text' => $teks, 'parse_mode' => 'HTML', 'disable_web_page_preview' => true,
    ];
    if ($keyboard) $params['reply_markup'] = ['inline_keyboard' => $keyboard];
    return tg_request('editMessageText', $params);
}

function tg_answer_callback($callbackId, $teks = '', $alert = false) {
    return tg_request('answerCallbackQuery', [
        'callback_query_id' => $callbackId, 'text' => $teks, 'show_alert' => $alert,
    ]);
}

/** Escape teks dinamis untuk parse_mode HTML Telegram */
function h($teks) {
    return htmlspecialchars((string)$teks, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* =========================================================
 * LOGO / FOTO MENU
 * ========================================================= */

/** Lokasi gambar logo yang tampil di menu /start (banner) */
function logoBotFile()      { return __DIR__ . '/../assets/logo_banner.jpg'; }
/** Cache file_id Telegram supaya logo tidak diunggah ulang tiap kali /start */
function logoBotCacheFile() { return __DIR__ . '/../telegram/logo_file_id.txt'; }

/** Kirim request multipart (upload berkas). cURL bila ada, jika tidak memakai stream PHP. */
function tg_upload($method, $fields, $fieldBerkas, $path) {
    if (!telegramAktif()) return ['ok' => false, 'description' => 'Token bot belum diisi di config/telegram.php'];
    if (!is_file($path))  return ['ok' => false, 'description' => 'Berkas tidak ditemukan: ' . basename($path)];

    $url  = TELEGRAM_API_BASE . '/bot' . TELEGRAM_BOT_TOKEN . '/' . $method;
    $mime = preg_match('/\.png$/i', $path) ? 'image/png' : 'image/jpeg';

    if (function_exists('curl_init') && !getenv('TELEGRAM_NO_CURL')) {
        $fields[$fieldBerkas] = new CURLFile($path, $mime, basename($path));
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $fields,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 30,
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($raw === false) return ['ok' => false, 'description' => 'cURL error: ' . $err];
    } else {
        if (!ini_get('allow_url_fopen')) {
            return ['ok' => false, 'description' => 'cURL dan allow_url_fopen sama-sama nonaktif.'];
        }
        $batas = '----rk' . bin2hex(random_bytes(8));
        $body  = '';
        foreach ($fields as $k => $v) {
            $body .= "--$batas\r\nContent-Disposition: form-data; name=\"$k\"\r\n\r\n$v\r\n";
        }
        $body .= "--$batas\r\nContent-Disposition: form-data; name=\"$fieldBerkas\"; filename=\"" . basename($path) . "\"\r\n"
               . "Content-Type: $mime\r\n\r\n" . file_get_contents($path) . "\r\n--$batas--\r\n";
        $ssl = ['verify_peer' => true, 'verify_peer_name' => true];
        $ca = tg_cafile();
        if ($ca) $ssl['cafile'] = $ca;
        $ctx = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => "Content-Type: multipart/form-data; boundary=$batas\r\nContent-Length: " . strlen($body) . "\r\n",
                'content'       => $body,
                'timeout'       => 30,
                'ignore_errors' => true,
            ],
            'ssl' => $ssl,
        ]);
        $raw = @file_get_contents($url, false, $ctx);
        if ($raw === false) {
            $e = error_get_last();
            return ['ok' => false, 'description' => 'Koneksi gagal: ' . ($e['message'] ?? 'tidak diketahui')];
        }
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : ['ok' => false, 'description' => 'Respons tidak valid'];
}

/**
 * Kirim logo (banner) + keterangan + tombol menu dalam SATU pesan.
 * Return true bila berhasil; jika false, pemanggil sebaiknya mengirim pesan teks biasa.
 */
function tg_kirim_foto_menu($chatId, $caption, $keyboard = null) {
    $file = logoBotFile();
    if (!$chatId || !is_file($file)) return false;

    $dasar = ['chat_id' => $chatId, 'caption' => $caption, 'parse_mode' => 'HTML'];
    $sig   = filemtime($file) . '-' . filesize($file) . '-' . substr(md5(TELEGRAM_BOT_TOKEN), 0, 8);
    $cache = logoBotCacheFile();
    $res   = null;

    // 1) Pakai file_id yang sudah tersimpan (cepat, tanpa unggah ulang)
    if (is_file($cache)) {
        $c = json_decode((string)@file_get_contents($cache), true);
        if (is_array($c) && ($c['sig'] ?? '') === $sig && !empty($c['file_id'])) {
            $p = $dasar + ['photo' => $c['file_id']];
            if ($keyboard) $p['reply_markup'] = ['inline_keyboard' => $keyboard];
            $res = tg_request('sendPhoto', $p);
            if (empty($res['ok'])) $res = null;
        }
    }

    // 2) Unggah berkas logo (pertama kali, atau logo/token berubah)
    if ($res === null) {
        $f = $dasar;
        if ($keyboard) $f['reply_markup'] = json_encode(['inline_keyboard' => $keyboard], JSON_UNESCAPED_UNICODE);
        $res = tg_upload('sendPhoto', $f, 'photo', $file);
        if (!empty($res['ok']) && !empty($res['result']['photo'])) {
            $foto = end($res['result']['photo']);
            if (!empty($foto['file_id'])) {
                @file_put_contents($cache, json_encode(['sig' => $sig, 'file_id' => $foto['file_id']]), LOCK_EX);
            }
        }
    }

    $ok = !empty($res['ok']);
    tg_log($chatId, 'keluar', '[logo] ' . strip_tags($caption), $ok ? 'ok' : 'gagal', $ok ? null : ($res['description'] ?? 'gagal'));
    return $ok;
}

/**
 * Atur tampilan bot di Telegram: tombol Menu (di samping kolom ketik) + deskripsi bot.
 * Dipanggil dari "Daftarkan menu perintah bot" (admin) dan cek_koneksi.php.
 * Return array pesan hasil.
 */
function tg_pasang_tampilan() {
    $hasil = [];
    $web = urlWebPublik();
    if ($web !== '' && stripos($web, 'https://') === 0) {
        // Tombol Menu langsung membuka website di dalam Telegram (Telegram mewajibkan HTTPS)
        $r = tg_request('setChatMenuButton', ['menu_button' => [
            'type' => 'web_app', 'text' => '🚗 ' . NAMA_USAHA, 'web_app' => ['url' => $web],
        ]]);
        $hasil[] = !empty($r['ok']) ? 'Tombol Menu membuka website' : 'Tombol Menu gagal: ' . ($r['description'] ?? '?');
    } else {
        $r = tg_request('setChatMenuButton', ['menu_button' => ['type' => 'commands']]);
        $hasil[] = !empty($r['ok'])
            ? 'Tombol Menu menampilkan daftar perintah (isi URL_WEB https agar membuka website)'
            : 'Tombol Menu gagal: ' . ($r['description'] ?? '?');
    }
    $r = tg_request('setMyShortDescription', ['short_description' => 'Info mobil, harga sewa & notifikasi pesanan ' . NAMA_USAHA]);
    $hasil[] = !empty($r['ok']) ? 'Deskripsi singkat terpasang' : 'Deskripsi singkat gagal: ' . ($r['description'] ?? '?');
    $r = tg_request('setMyDescription', ['description' =>
        "Selamat datang di " . NAMA_USAHA . " 🚗\n\nBot ini menampilkan daftar mobil & harga sewa, serta mengirim notifikasi pesanan Anda secara otomatis.\n\nTekan START untuk membuka menu."]);
    $hasil[] = !empty($r['ok']) ? 'Deskripsi bot terpasang' : 'Deskripsi bot gagal: ' . ($r['description'] ?? '?');
    return $hasil;
}

/** Penanda bahwa proses bot (polling) sedang hidup. Dipakai panel admin untuk menampilkan status. */
function botHeartbeatFile() { return __DIR__ . '/../telegram/heartbeat.txt'; }
function botHeartbeat() { @file_put_contents(botHeartbeatFile(), (string)time(), LOCK_EX); }
/** Detik sejak bot terakhir aktif, atau null bila belum pernah / sudah lama mati */
function botUmurHeartbeat() {
    $f = botHeartbeatFile();
    if (!is_file($f)) return null;
    $t = (int)@file_get_contents($f);
    if ($t <= 0) { usleep(80000); $t = (int)@file_get_contents($f); }   // file sedang ditulis ulang
    return $t > 0 ? time() - $t : null;
}
function botSedangJalan() { $u = botUmurHeartbeat(); return $u !== null && $u < 70; }
