<?php
/**
 * includes/akun_telegram.php
 * Penautan akun website <-> chat Telegram.
 *
 * Dua jalur:
 *  1. Pelanggan sudah punya akun web -> buat kode di halaman Profil -> /hubungkan KODE di bot
 *     (atau klik tombol "Buka Telegram", yang memakai deep link /start link_KODE).
 *  2. Pelanggan baru langsung memesan lewat bot -> dibuatkan "akun tamu" otomatis (is_guest=1).
 *     Jika kemudian menautkan akun web, data akun tamu digabung ke akun web tersebut.
 */

function getUserByChat($chatId) {
    global $koneksi;
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM users WHERE telegram_chat_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $chatId);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
}

function getUserById($id) {
    global $koneksi;
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
}

/** Buat kode tautan 6 karakter, berlaku 15 menit */
function buatKodeTautan($userId) {
    global $koneksi;
    $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $kode = '';
    for ($i = 0; $i < 6; $i++) $kode .= $huruf[random_int(0, strlen($huruf) - 1)];
    $stmt = mysqli_prepare($koneksi,
        "UPDATE users SET telegram_link_code = ?, telegram_link_expired = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'si', $kode, $userId);
    mysqli_stmt_execute($stmt);
    return $kode;
}

function putuskanTelegram($userId) {
    global $koneksi;
    $stmt = mysqli_prepare($koneksi,
        "UPDATE users SET telegram_chat_id = NULL, telegram_username = NULL, telegram_link_code = NULL, telegram_link_expired = NULL WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    return mysqli_stmt_execute($stmt);
}

/** Ambil akun milik chat ini; jika belum ada, buat akun tamu otomatis */
function getOrCreateUserByChat($chatId, $tgUsername = null, $namaDepan = null) {
    global $koneksi;
    $u = getUserByChat($chatId);
    if ($u) return $u;

    $username = 'tg_' . $chatId;
    $hash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    $nama = $namaDepan ? mb_substr($namaDepan, 0, 100) : null;
    $stmt = mysqli_prepare($koneksi,
        "INSERT INTO users (username, password, role, nama_lengkap, telegram_chat_id, telegram_username, is_guest)
         VALUES (?, ?, 'user', ?, ?, ?, 1)");
    mysqli_stmt_bind_param($stmt, 'sssis', $username, $hash, $nama, $chatId, $tgUsername);
    if (!mysqli_stmt_execute($stmt)) return null;
    return getUserByChat($chatId);
}

/**
 * Tautkan chat Telegram ke akun web via kode.
 * return ['ok'=>bool, 'error'=>string, 'user'=>array]
 */
function tautkanTelegram($kode, $chatId, $tgUsername = null) {
    global $koneksi;
    $kode = strtoupper(trim($kode));
    if ($kode === '') return ['ok' => false, 'error' => 'Kode tautan kosong.'];

    $stmt = mysqli_prepare($koneksi,
        "SELECT * FROM users WHERE telegram_link_code = ? AND telegram_link_expired > NOW()");
    mysqli_stmt_bind_param($stmt, 's', $kode);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$user) return ['ok' => false, 'error' => 'Kode tidak valid atau sudah kedaluwarsa. Buat kode baru di halaman Profil website.'];

    $existing = getUserByChat($chatId);

    mysqli_begin_transaction($koneksi);
    try {
        if ($existing && (int)$existing['id'] !== (int)$user['id']) {
            if ((int)$existing['is_guest'] !== 1) {
                mysqli_rollback($koneksi);
                return ['ok' => false, 'error' => 'Chat Telegram ini sudah tertaut ke akun lain.'];
            }
            // Gabungkan data akun tamu -> akun web
            $guestId = (int)$existing['id'];
            $userId  = (int)$user['id'];
            foreach (['booking', 'riwayat_status_booking'] as $tabel) {
                $q = mysqli_prepare($koneksi, "UPDATE $tabel SET user_id = ? WHERE user_id = ?");
                mysqli_stmt_bind_param($q, 'ii', $userId, $guestId);
                if (!mysqli_stmt_execute($q)) throw new Exception("merge $tabel");
            }
            $del = mysqli_prepare($koneksi, "DELETE FROM users WHERE id = ? AND is_guest = 1");
            mysqli_stmt_bind_param($del, 'i', $guestId);
            if (!mysqli_stmt_execute($del)) throw new Exception('hapus tamu');
        }

        $up = mysqli_prepare($koneksi,
            "UPDATE users SET telegram_chat_id = ?, telegram_username = ?, telegram_link_code = NULL,
                              telegram_link_expired = NULL, is_guest = 0 WHERE id = ?");
        $uid = (int)$user['id'];
        mysqli_stmt_bind_param($up, 'isi', $chatId, $tgUsername, $uid);
        if (!mysqli_stmt_execute($up)) throw new Exception('update tautan');
        mysqli_commit($koneksi);
    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        return ['ok' => false, 'error' => 'Gagal menautkan akun. Coba lagi.'];
    }
    return ['ok' => true, 'user' => getUserById((int)$user['id'])];
}

/* ---------- Sesi percakapan bot (tabel telegram_sessions) ---------- */

function sesiGet($chatId) {
    global $koneksi;
    $stmt = mysqli_prepare($koneksi, "SELECT step, data, updated_at FROM telegram_sessions WHERE chat_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $chatId);
    mysqli_stmt_execute($stmt);
    $r = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$r) return ['step' => 'idle', 'data' => []];
    // Sesi kedaluwarsa setelah 30 menit tanpa aktivitas
    if (strtotime($r['updated_at']) < time() - 1800) return ['step' => 'idle', 'data' => []];
    return ['step' => $r['step'], 'data' => json_decode($r['data'] ?: '[]', true) ?: []];
}

function sesiSet($chatId, $step, $data = []) {
    global $koneksi;
    $json = json_encode($data, JSON_UNESCAPED_UNICODE);
    $stmt = mysqli_prepare($koneksi,
        "INSERT INTO telegram_sessions (chat_id, step, data) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE step = VALUES(step), data = VALUES(data), updated_at = NOW()");
    mysqli_stmt_bind_param($stmt, 'iss', $chatId, $step, $json);
    mysqli_stmt_execute($stmt);
}

function sesiReset($chatId) {
    sesiSet($chatId, 'idle', []);
}
