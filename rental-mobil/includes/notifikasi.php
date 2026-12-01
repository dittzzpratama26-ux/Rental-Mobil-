<?php
/**
 * includes/notifikasi.php
 * Notifikasi otomatis HANYA lewat Telegram Bot (tidak disimpan/ditampilkan di website).
 * Riwayat pengiriman tercatat di tabel telegram_log.
 */

require_once __DIR__ . '/telegram.php';
require_once __DIR__ . '/auth.php';   // rupiah()

function labelStatus($s) {
    $m = [
        'pending'      => '⏳ Menunggu konfirmasi',
        'dikonfirmasi' => '✅ Dikonfirmasi',
        'berlangsung'  => '🚗 Sedang berlangsung',
        'selesai'      => '🏁 Selesai',
        'dibatalkan'   => '❌ Dibatalkan',
    ];
    return $m[$s] ?? $s;
}

/** Semua chat ID admin (akun admin yang tertaut + daftar di config) */
function chatIdAdmin() {
    global $koneksi;
    $ids = [];
    $res = mysqli_query($koneksi, "SELECT telegram_chat_id FROM users WHERE role='admin' AND telegram_chat_id IS NOT NULL");
    while ($r = mysqli_fetch_assoc($res)) $ids[] = (int)$r['telegram_chat_id'];
    foreach (TELEGRAM_ADMIN_CHAT_IDS as $id) $ids[] = (int)$id;
    return array_values(array_unique($ids));
}

function adalahAdminChat($chatId) {
    return in_array((int)$chatId, chatIdAdmin(), true);
}

function chatIdUser($userId) {
    global $koneksi;
    $stmt = mysqli_prepare($koneksi, "SELECT telegram_chat_id FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $r = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return $r && $r['telegram_chat_id'] ? (int)$r['telegram_chat_id'] : null;
}

/** Ringkasan booking (teks polos, 1 baris per field) */
function ringkasanBookingPlain($b) {
    $baris = [];
    $baris[] = 'Kode: ' . $b['kode_booking'];
    $baris[] = 'Pemesan: ' . $b['nama'] . ' (' . $b['no_hp'] . ')';
    $baris[] = 'Mobil: ' . $b['nama_mobil'] . ' (' . $b['tahun'] . ')';
    $baris[] = 'Tanggal: ' . tglIndo($b['tgl_rental']) . ' s/d ' . tglIndo($b['tgl_selesai']) . ' (' . $b['lama_sewa'] . ' hari)';
    $baris[] = 'Layanan: ' . (!empty($b['nama_layanan']) ? $b['nama_layanan'] : '-');
    $baris[] = 'Total: ' . rupiah($b['total_harga']);
    $baris[] = 'Sumber: ' . ($b['sumber'] === 'telegram' ? 'Telegram Bot' : 'Website');
    return implode("\n", $baris);
}

/** Booking baru -> notif Telegram ke admin (dengan tombol) dan ke pelanggan */
function notifBookingBaru($bookingId) {
    $b = getBookingDetail((int)$bookingId);
    if (!$b) return;

    $ringkas = ringkasanBookingPlain($b);

    // ---- Admin ----
    $judulAdmin = 'Pesanan baru ' . $b['kode_booking'];
    foreach (chatIdAdmin() as $cid) {
        tg_send($cid, "🔔 <b>" . h($judulAdmin) . "</b>\n\n" . h($ringkas) . "\n\nStatus: " . h(labelStatus($b['status'])));
    }

    // ---- Pelanggan ----
    if (!empty($b['telegram_chat_id'])) {
        $teks = "📝 <b>Booking diterima</b>\n\n" . h($ringkas) . "\n\nStatus: " . h(labelStatus($b['status']))
              . "\nKami akan mengabari Anda setelah admin memproses pesanan.\nCek kapan saja: /status " . h($b['kode_booking']);
        tg_send((int)$b['telegram_chat_id'], $teks);
    }
}

/** Status berubah -> notif pelanggan; admin diberi tahu bila dikonfirmasi/dibatalkan */
function notifStatusBerubah($bookingId, $statusLama, $statusBaru, $oleh) {
    $b = getBookingDetail((int)$bookingId);
    if (!$b) return;

    $ringkas = ringkasanBookingPlain($b);
    if (!empty($b['telegram_chat_id'])) {
        $teks = "📣 <b>Update pesanan</b>\n\nStatus pesanan Anda kini: <b>" . h(labelStatus($statusBaru)) . "</b>\n\n" . h($ringkas);
        if ($statusBaru === 'dikonfirmasi') $teks .= "\n\n" . h(INFO_PEMBAYARAN);
        tg_send((int)$b['telegram_chat_id'], $teks);
    }

    // Admin menerima notifikasi saat pesanan dikonfirmasi atau dibatalkan (siapa pun yang mengubahnya)
    if (in_array($statusBaru, ['dikonfirmasi', 'dibatalkan'], true)) {
        $olehPelanggan = in_array($oleh, ['web_user', 'telegram_user'], true);
        if ($statusBaru === 'dibatalkan') {
            $judulA = $olehPelanggan ? 'Pembatalan oleh pelanggan ' . $b['kode_booking'] : 'Pesanan dibatalkan ' . $b['kode_booking'];
            $ikon = '🚫';
        } else {
            $judulA = 'Pesanan dikonfirmasi ' . $b['kode_booking'];
            $ikon = '✅';
        }
        foreach (chatIdAdmin() as $cid) {
            tg_send($cid, $ikon . " <b>" . h($judulA) . "</b>\n\n" . h($ringkas));
        }
    }
}

/** Pengingat H-1 (dipanggil cron/reminder.php) */
function kirimPengingat($b) {
    $ringkas = ringkasanBookingPlain($b);
    $judul = 'Pengingat: rental besok';
    $isi   = "Besok adalah jadwal rental Anda. Mohon bersiap.\n\n" . $ringkas;
    if (!empty($b['telegram_chat_id'])) {
        tg_send((int)$b['telegram_chat_id'], "⏰ <b>" . h($judul) . "</b>\n\n" . h($isi));
    }
}

// Fungsi getBookingDetail() & tglIndo() ada di booking_service.php
require_once __DIR__ . '/booking_service.php';
