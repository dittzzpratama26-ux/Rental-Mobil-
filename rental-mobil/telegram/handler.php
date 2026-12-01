<?php
/**
 * telegram/handler.php
 * Otak chatbot. Dipakai oleh webhook.php (produksi/hosting HTTPS)
 * dan polling.php (pengembangan di localhost/XAMPP).
 *
 * Bot HANYA untuk notifikasi + info (mobil, harga, status). Pemesanan dilakukan di website.
 * Perintah pelanggan : /start /menu /mobil /cari /layanan /harga /web /booking(=cara booking) /status /riwayat /hubungkan /putuskan /bantuan
 * Admin: hanya MENERIMA notifikasi (tidak ada perintah/tombol aksi di Telegram).
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/telegram.php';
require_once __DIR__ . '/../includes/notifikasi.php';
require_once __DIR__ . '/../includes/booking_service.php';
require_once __DIR__ . '/../includes/akun_telegram.php';

/* =========================================================
 * ENTRY POINT
 * ========================================================= */
function handleUpdate($update) {
    if (isset($update['callback_query'])) {
        handleCallback($update['callback_query']);
    } elseif (isset($update['message'])) {
        handleMessage($update['message']);
    }
}

/* =========================================================
 * TAMPILAN BERSAMA
 * ========================================================= */
function kbMenuUtama() {
    $web = urlWebPublik();
    return [
        [['text' => '🚗 Lihat Mobil',  'callback_data' => 'menu:mobil'],
         ['text' => '💰 Harga Sewa',   'callback_data' => 'menu:harga']],
        [$web !== ''
            ? ['text' => '🌐 Booking di Website', 'url' => $web]
            : ['text' => '🌐 Booking di Website', 'callback_data' => 'menu:web']],
        [['text' => '📋 Status Pesanan', 'callback_data' => 'menu:riwayat'],
         ['text' => '❓ Bantuan',        'callback_data' => 'menu:bantuan']],
        [['text' => '👤 Akun Saya',      'callback_data' => 'menu:akun']],
    ];
}

function teksLinkWeb() {
    $u = urlWebPublik() !== '' ? urlWebPublik() : (defined('URL_WEB_LOKAL') ? URL_WEB_LOKAL : '');
    return $u !== '' ? $u : '';
}

function tampilWeb($chatId) {
    $u = teksLinkWeb();
    $pesan = "🌐 <b>Booking lewat Website " . h(NAMA_USAHA) . "</b>\n\n"
           . "Pemesanan mobil hanya dilakukan di website. Setelah itu <b>semua notifikasi pesanan</b> (diterima, dikonfirmasi, pengingat) dikirim ke Telegram ini.\n\n"
           . "💡 Agar notifikasi masuk ke sini: login di website → <b>Profil → Tautkan Telegram</b>.";
    if (urlWebPublik() !== '') {
        tg_send($chatId, $pesan . "\n\n" . h($u), [[['text' => '🌐 Buka Website', 'url' => urlWebPublik()]]]);
    } else {
        tg_send($chatId, $pesan . "\n\nAlamat website: " . h($u) . "\n<i>(Website sedang diuji di komputer pengelola.)</i>");
    }
}

function tampilHarga($chatId) {
    global $koneksi;
    $res = mysqli_query($koneksi, "SELECT nama, tahun, harga FROM mobil ORDER BY harga ASC, nama ASC LIMIT 30");
    $baris = [];
    while ($m = mysqli_fetch_assoc($res)) {
        $baris[] = "🚘 " . h($m['nama']) . " (" . (int)$m['tahun'] . ") — <b>" . h(rupiah($m['harga'])) . "</b>/hari";
    }
    $lay = mysqli_query($koneksi, "SELECT nama_layanan, harga FROM layanan_mobil ORDER BY harga ASC");
    $bl = [];
    while ($l = mysqli_fetch_assoc($lay)) $bl[] = "🛎️ " . h($l['nama_layanan']) . " +" . h(rupiah($l['harga']));
    $teks = "💰 <b>Harga sewa mobil</b>\n\n" . ($baris ? implode("\n", $baris) : "Belum ada data mobil.")
          . ($bl ? "\n\n<b>Layanan tambahan</b>\n" . implode("\n", $bl) : '');
    tg_send($chatId, $teks, [[['text' => '🌐 Cara booking', 'callback_data' => 'menu:web']],
                             [['text' => '🏠 Menu utama', 'callback_data' => 'menu:home']]]);
}

function tampilMenu($chatId, $nama = '') {
    $sapa = $nama !== '' ? ', ' . h($nama) : '';
    $teks = "👋 Halo$sapa! Selamat datang di <b>" . h(NAMA_USAHA) . "</b>.\n\n"
        . "Bot ini mengirim <b>notifikasi pesanan</b> Anda secara otomatis. Pemesanan mobil dilakukan lewat <b>website</b>.\n\n"
        . "Silakan pilih menu:";
    // Menu tampil bersama logo; bila logo gagal terkirim, kirim teks biasa agar menu tetap muncul
    if (!tg_kirim_foto_menu($chatId, $teks, kbMenuUtama())) {
        tg_send($chatId, $teks, kbMenuUtama());
    }
}

/** Info akun yang tertaut pada chat ini (tiap pengguna hanya melihat akunnya sendiri) */
function tampilAkun($chatId) {
    $u = getUserByChat($chatId);
    $kb = [[['text' => '🏠 Menu utama', 'callback_data' => 'menu:home']]];
    if (!$u) {
        tg_send($chatId,
            "👤 <b>Akun Saya</b>\n\nChat ini belum tertaut ke akun website.\n"
            . "Login di website lalu klik <b>Tautkan Telegram</b> (menu Profil), atau kirim <code>/hubungkan KODE</code>.", $kb);
        return;
    }
    $nama   = $u['nama_lengkap'] ?: $u['username'];
    $status = ((int)$u['is_guest'] === 1)
        ? "Akun tamu otomatis (belum tertaut ke akun website)"
        : "Tertaut ke akun website <b>" . h($u['username']) . "</b>";
    tg_send($chatId,
        "👤 <b>Akun Saya</b>\n\nNama: <b>" . h($nama) . "</b>\n$status\n\n"
        . "Notifikasi dan riwayat pesanan yang tampil di chat ini hanya milik akun Anda.", $kb);
}

function tampilBantuan($chatId) {
    $teks = "❓ <b>Bantuan</b>\n\n"
        . "<b>Perintah pelanggan</b>\n"
        . "/mobil - daftar mobil\n"
        . "/cari avanza 2022 - cari nama &amp; tahun\n"
        . "/layanan - layanan tambahan\n"
        . "/booking - cara memesan (lewat website)\n"
        . "/status KODE - cek status pesanan (notifikasi otomatis dikirim ke sini)\n"
        . "/riwayat - 5 pesanan terakhir\n"
        . "/harga - harga sewa\n"
        . "/web - link website\n"
        . "/akun - akun yang tertaut di chat ini\n"
        . "/hubungkan KODE - tautkan akun website\n"
        . "/putuskan - putuskan tautan akun\n"
        . "/menu - menu utama\n";
    tg_send($chatId, $teks, [[['text' => '🏠 Menu utama', 'callback_data' => 'menu:home']]]);
}

/* =========================================================
 * MESSAGE
 * ========================================================= */
function handleMessage($msg) {
    $chat = $msg['chat'] ?? [];
    if (($chat['type'] ?? '') !== 'private') return;   // bot hanya melayani chat pribadi

    $chatId  = (int)$chat['id'];
    $from    = $msg['from'] ?? [];
    $tgUser  = $from['username'] ?? null;
    $nama    = $from['first_name'] ?? '';
    $text    = trim($msg['text'] ?? '');

    if ($text === '') {
        tg_send($chatId, "Maaf, saya hanya memahami pesan teks. Ketik /menu untuk melihat pilihan.");
        return;
    }
    tg_log($chatId, 'masuk', $text);

    // ----- Perintah -----
    if ($text[0] === '/') {
        $bagian = preg_split('/\s+/', $text, 2);
        $cmd    = strtolower(preg_replace('/@.*$/', '', $bagian[0]));   // buang @NamaBot
        $arg    = trim($bagian[1] ?? '');
        handleCommand($chatId, $cmd, $arg, $tgUser, $nama);
        return;
    }

    tg_send($chatId, "Saya belum paham pesan itu 🙏\nSilakan pilih menu di bawah atau ketik /bantuan.", kbMenuUtama());
}

function handleCommand($chatId, $cmd, $arg, $tgUser, $nama) {
    switch ($cmd) {
        case '/start':
            // Deep link dari website: /start link_KODE
            if (strpos($arg, 'link_') === 0) {
                prosesTautan($chatId, substr($arg, 5), $tgUser);
                return;
            }
            tampilMenu($chatId, $nama);
            return;
        case '/web': case '/website':
            tampilWeb($chatId);
            return;
        case '/harga':
            tampilHarga($chatId);
            return;
        case '/akun':
            tampilAkun($chatId);
            return;
        case '/id':
            tg_send($chatId, "🆔 Chat ID Telegram Anda: <code>" . h($chatId) . "</code>");
            return;
        case '/menu':
            tampilMenu($chatId, $nama);
            return;
        case '/bantuan': case '/help':
            tampilBantuan($chatId);
            return;
        case '/mobil':
            tampilMobil($chatId, '', '');
            return;
        case '/cari':
            cariMobilPerintah($chatId, $arg);
            return;
        case '/layanan':
            tampilLayanan($chatId);
            return;
        case '/booking':
            tampilWeb($chatId);
            return;
        case '/status':
            cekStatus($chatId, $arg);
            return;
        case '/riwayat':
            tampilRiwayat($chatId);
            return;
        case '/hubungkan':
            prosesTautan($chatId, $arg, $tgUser);
            return;
        case '/putuskan':
            $u = getUserByChat($chatId);
            if (!$u) { tg_send($chatId, "Chat ini belum tertaut ke akun mana pun."); return; }
            if ((int)$u['is_guest'] === 1) {
                tg_send($chatId, "Anda memakai akun tamu otomatis. Tautkan dulu ke akun website dengan /hubungkan KODE jika ingin mengelola dari website.");
                return;
            }
            putuskanTelegram((int)$u['id']);
            tg_send($chatId, "🔌 Tautan Telegram diputus. Anda tidak akan menerima notifikasi di sini lagi.");
            return;
        default:
            tg_send($chatId, "Perintah tidak dikenal. Ketik /bantuan untuk daftar perintah.");
    }
}

/* =========================================================
 * KATALOG
 * ========================================================= */
function cariMobilPerintah($chatId, $arg) {
    $tahun = '';
    $kata  = [];
    foreach (preg_split('/\s+/', $arg, -1, PREG_SPLIT_NO_EMPTY) as $t) {
        if (preg_match('/^(19|20)\d{2}$/', $t)) $tahun = $t; else $kata[] = $t;
    }
    tampilMobil($chatId, implode(' ', $kata), $tahun);
}

function tampilMobil($chatId, $keyword, $tahun) {
    global $koneksi;
    $sql = "SELECT * FROM mobil WHERE 1=1";
    $types = ''; $params = [];
    if ($keyword !== '') { $sql .= " AND nama LIKE ?"; $types .= 's'; $params[] = '%' . $keyword . '%'; }
    if ($tahun !== '')   { $sql .= " AND tahun = ?";   $types .= 'i'; $params[] = (int)$tahun; }
    $sql .= " ORDER BY tahun DESC, nama ASC LIMIT 10";

    $stmt = mysqli_prepare($koneksi, $sql);
    if ($params) mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    $baris = []; $kb = [];
    while ($m = mysqli_fetch_assoc($res)) {
        $baris[] = "🚘 <b>" . h($m['nama']) . "</b> (" . (int)$m['tahun'] . ")\n"
                 . "    " . h(rupiah($m['harga'])) . " / hari\n"
                 . "    <i>" . h($m['deskripsi']) . "</i>";
    }

    if (!$baris) {
        tg_send($chatId, "Tidak ada mobil yang cocok. Coba kata kunci lain, mis. <code>/cari avanza 2022</code>", kbMenuUtama());
        return;
    }
    $judul = ($keyword !== '' || $tahun !== '')
        ? "🔍 <b>Hasil pencarian</b>" . ($keyword !== '' ? " \"" . h($keyword) . "\"" : '') . ($tahun !== '' ? " tahun " . h($tahun) : '')
        : "🚗 <b>Daftar mobil</b>";
    $kb[] = [['text' => '🌐 Cara booking', 'callback_data' => 'menu:web']];
    $kb[] = [['text' => '🏠 Menu utama', 'callback_data' => 'menu:home']];
    tg_send($chatId, $judul . "\n\n" . implode("\n\n", $baris) . "\n\nUntuk memesan, buka website (tombol Cara booking).", $kb);
}

function tampilLayanan($chatId) {
    global $koneksi;
    $res = mysqli_query($koneksi, "SELECT * FROM layanan_mobil ORDER BY harga ASC");
    $baris = [];
    while ($l = mysqli_fetch_assoc($res)) {
        $baris[] = "🛎️ <b>" . h($l['nama_layanan']) . "</b> (+" . h(rupiah($l['harga'])) . ")\n    <i>" . h($l['deskripsi']) . "</i>";
    }
    tg_send($chatId, "🛎️ <b>Layanan tambahan</b>\n\n" . ($baris ? implode("\n\n", $baris) : 'Belum ada layanan.'),
        [[['text' => '🌐 Cara booking', 'callback_data' => 'menu:web']]]);
}

/** Pastikan booking milik chat ini . return booking|null */
function bookingMilikChat($chatId, $kode) {
    $b = getBookingDetail(null, strtoupper(trim($kode)));
    if (!$b) return null;
    $u = getUserByChat($chatId);
    return ($u && (int)$u['id'] === (int)$b['user_id']) ? $b : null;
}

function cekStatus($chatId, $kode) {
    if ($kode === '') {
        tg_send($chatId, "Format: <code>/status KODE</code>\nContoh: <code>/status RK261115-A7K2</code>\nAtau lihat /riwayat.");
        return;
    }
    $b = bookingMilikChat($chatId, $kode);
    if (!$b) { tg_send($chatId, "Booking dengan kode tersebut tidak ditemukan pada akun Anda."); return; }

    $kb = [];
    tg_send($chatId, "📄 <b>Detail pesanan</b>\n\n" . h(ringkasanBookingPlain($b)) . "\n\nStatus: <b>" . h(labelStatus($b['status'])) . "</b>", $kb ?: null);
}

function tampilRiwayat($chatId) {
    global $koneksi;
    $u = getUserByChat($chatId);
    if (!$u) {
        tg_send($chatId, "Belum ada pesanan pada akun yang tertaut. Pesan lewat website (ketik /booking) dan pastikan akun web Anda sudah ditautkan ke Telegram ini.", kbMenuUtama());
        return;
    }
    $stmt = mysqli_prepare($koneksi,
        "SELECT b.id, b.kode_booking, b.tgl_rental, b.lama_sewa, b.total_harga, b.status, m.nama AS nama_mobil, m.tahun
         FROM booking b JOIN mobil m ON m.id = b.mobil_id
         WHERE b.user_id = ? ORDER BY b.created_at DESC LIMIT 5");
    $uid = (int)$u['id'];
    mysqli_stmt_bind_param($stmt, 'i', $uid);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    $baris = []; $kb = [];
    while ($b = mysqli_fetch_assoc($res)) {
        $baris[] = "<code>" . h($b['kode_booking']) . "</code>\n"
                 . h($b['nama_mobil']) . " (" . (int)$b['tahun'] . ") - " . h(tglIndo($b['tgl_rental'])) . ", " . (int)$b['lama_sewa'] . " hari\n"
                 . h(rupiah($b['total_harga'])) . " - " . h(labelStatus($b['status']));
    }
    if (!$baris) {
        tg_send($chatId, "Belum ada pesanan pada akun yang tertaut. Pesan lewat website (ketik /booking) dan pastikan akun web Anda sudah ditautkan ke Telegram ini.", kbMenuUtama());
        return;
    }
    $kb[] = [['text' => '🏠 Menu utama', 'callback_data' => 'menu:home']];
    tg_send($chatId, "📋 <b>5 pesanan terakhir</b>\n\n" . implode("\n\n", $baris), $kb);
}

function prosesTautan($chatId, $kode, $tgUser) {
    if ($kode === '') {
        tg_send($chatId, "Format: <code>/hubungkan KODE</code>\nCara termudah: login di website lalu klik <b>Tautkan Telegram</b> (menu Profil atau banner di atas halaman).");
        return;
    }
    $r = tautkanTelegram($kode, $chatId, $tgUser);
    if (!$r['ok']) { tg_send($chatId, "⚠️ " . h($r['error'])); return; }
    $peran = $r['user']['role'] === 'admin' ? ' (akun <b>admin</b>: Anda kini menerima notifikasi pesanan masuk)' : '';
    tg_send($chatId,
        "✅ Berhasil! Telegram ini tertaut ke akun <b>" . h($r['user']['username']) . "</b>$peran.\n"
        . "Notifikasi pesanan akan dikirim ke sini.", kbMenuUtama());
}

/* =========================================================
 * CALLBACK (tombol inline)
 * ========================================================= */
function handleCallback($cb) {
    $cbId   = $cb['id'];
    $data   = $cb['data'] ?? '';
    $msg    = $cb['message'] ?? [];
    $chatId = (int)($msg['chat']['id'] ?? ($cb['from']['id'] ?? 0));
    $msgId  = $msg['message_id'] ?? null;
    $from   = $cb['from'] ?? [];
    $tgUser = $from['username'] ?? null;
    $nama   = $from['first_name'] ?? '';

    if (!$chatId) { tg_answer_callback($cbId); return; }
    tg_log($chatId, 'masuk', '[tombol] ' . $data);

    $p = explode(':', $data);

    tg_answer_callback($cbId);

    switch ($p[0]) {
        case 'menu':
            $m = $p[1] ?? '';
            if ($m === 'mobil')   tampilMobil($chatId, '', '');
            elseif ($m === 'booking') tampilWeb($chatId);
            elseif ($m === 'riwayat') tampilRiwayat($chatId);
            elseif ($m === 'layanan') tampilLayanan($chatId);
            elseif ($m === 'harga')   tampilHarga($chatId);
            elseif ($m === 'web')     tampilWeb($chatId);
            elseif ($m === 'bantuan') tampilBantuan($chatId);
            elseif ($m === 'akun')    tampilAkun($chatId);
            else tampilMenu($chatId, $nama);
            return;

    }
}
