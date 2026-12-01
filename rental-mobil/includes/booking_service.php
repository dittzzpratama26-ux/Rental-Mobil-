<?php
/**
 * includes/booking_service.php
 * Logika booking yang DIPAKAI BERSAMA oleh website dan Telegram Bot,
 * sehingga aturan ketersediaan, harga, dan status selalu konsisten.
 */

require_once __DIR__ . '/notifikasi.php';

const BOOKING_MAKS_HARI = 30;

/** Transisi status yang diizinkan */
function transisiStatus() {
    return [
        'pending'      => ['dikonfirmasi', 'dibatalkan'],
        'dikonfirmasi' => ['berlangsung', 'dibatalkan'],
        'berlangsung'  => ['selesai'],
        'selesai'      => [],
        'dibatalkan'   => [],
    ];
}

function tglIndo($ymd) {
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($ymd);
    if (!$t) return $ymd;
    return date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}

/** Terima dd-mm-yyyy, dd/mm/yyyy, yyyy-mm-dd -> 'Y-m-d' atau null */
function parseTanggal($str) {
    $str = trim((string)$str);
    if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/', $str, $m)) {
        $d = (int)$m[1]; $mo = (int)$m[2]; $y = (int)$m[3];
    } elseif (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $str, $m)) {
        $y = (int)$m[1]; $mo = (int)$m[2]; $d = (int)$m[3];
    } else {
        return null;
    }
    if (!checkdate($mo, $d, $y)) return null;
    return sprintf('%04d-%02d-%02d', $y, $mo, $d);
}

function normalisasiNoHp($hp) {
    return preg_replace('/[^0-9+]/', '', trim((string)$hp));
}

function noHpValid($hp) {
    return (bool)preg_match('/^(\+62|62|0)8[0-9]{7,12}$/', $hp);
}

function generateKodeBooking() {
    global $koneksi;
    $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    for ($i = 0; $i < 10; $i++) {
        $acak = '';
        for ($j = 0; $j < 4; $j++) $acak .= $huruf[random_int(0, strlen($huruf) - 1)];
        $kode = 'RK' . date('ymd') . '-' . $acak;
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM booking WHERE kode_booking = ?");
        mysqli_stmt_bind_param($stmt, 's', $kode);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) === 0) return $kode;
    }
    return 'RK' . date('ymdHis');
}

/** Daftar tanggal Y-m-d dari mulai sepanjang $lama hari */
function daftarTanggalSewa($tglMulai, $lama) {
    $out = [];
    $d = new DateTime($tglMulai);
    for ($i = 0; $i < $lama; $i++) {
        $out[] = $d->format('Y-m-d');
        $d->modify('+1 day');
    }
    return $out;
}

/** Tanggal terakhir sewa (Y-m-d) */
function tanggalAkhirSewa($tglMulai, $lama) {
    $d = new DateTime($tglMulai);
    $d->modify('+' . max(0, (int)$lama - 1) . ' day');
    return $d->format('Y-m-d');
}

/** true jika mobil KOSONG di seluruh rentang tanggal */
function cekKetersediaan($mobilId, $tglMulai, $lama) {
    global $koneksi;
    $tglAkhir = tanggalAkhirSewa($tglMulai, $lama);
    $stmt = mysqli_prepare($koneksi,
        "SELECT COUNT(*) AS c FROM ketersediaan_mobil
         WHERE mobil_id = ? AND status = 'dipesan' AND tanggal BETWEEN ? AND ?");
    mysqli_stmt_bind_param($stmt, 'iss', $mobilId, $tglMulai, $tglAkhir);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return ((int)$row['c']) === 0;
}

function getMobil($id) {
    global $koneksi;
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM mobil WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
}

function getLayanan($id) {
    global $koneksi;
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM layanan_mobil WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
}

/** Detail booking lengkap (mobil, pemilik akun, layanan) atau null */
function getBookingDetail($id = null, $kode = null) {
    global $koneksi;
    $sql = "SELECT b.*, m.nama AS nama_mobil, m.tahun, u.username, u.telegram_chat_id,
                   (SELECT GROUP_CONCAT(l.nama_layanan SEPARATOR ', ')
                      FROM booking_layanan bl JOIN layanan_mobil l ON l.id = bl.layanan_id
                     WHERE bl.booking_id = b.id) AS nama_layanan
            FROM booking b
            JOIN mobil m ON m.id = b.mobil_id
            JOIN users u ON u.id = b.user_id ";
    if ($id !== null) {
        $stmt = mysqli_prepare($koneksi, $sql . "WHERE b.id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
    } else {
        $stmt = mysqli_prepare($koneksi, $sql . "WHERE b.kode_booking = ?");
        mysqli_stmt_bind_param($stmt, 's', $kode);
    }
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
}

function catatRiwayatStatus($bookingId, $lama, $baru, $oleh, $userId = null) {
    global $koneksi;
    $stmt = mysqli_prepare($koneksi,
        "INSERT INTO riwayat_status_booking (booking_id, status_lama, status_baru, diubah_oleh, user_id) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'isssi', $bookingId, $lama, $baru, $oleh, $userId);
    mysqli_stmt_execute($stmt);
}

/**
 * Buat booking baru.
 * $in: user_id, mobil_id, nama, no_hp, tgl_rental (Y-m-d), lama_sewa, layanan_id (opsional), sumber (web|telegram)
 * return ['ok'=>bool, 'error'=>string, 'booking_id'=>int, 'kode'=>string]
 */
function buatBooking($in) {
    global $koneksi;

    $userId  = (int)$in['user_id'];
    $mobilId = (int)$in['mobil_id'];
    $nama    = trim($in['nama']);
    $noHp    = normalisasiNoHp($in['no_hp']);
    $tgl     = $in['tgl_rental'];
    $lama    = (int)$in['lama_sewa'];
    $layananId = !empty($in['layanan_id']) ? (int)$in['layanan_id'] : null;
    $sumber  = ($in['sumber'] ?? 'web') === 'telegram' ? 'telegram' : 'web';

    if ($nama === '' || mb_strlen($nama) > 100) return ['ok' => false, 'error' => 'Nama wajib diisi (maksimal 100 karakter).'];
    if (!noHpValid($noHp))                       return ['ok' => false, 'error' => 'Nomor HP tidak valid. Contoh: 081234567890'];
    if (!$tgl || $tgl < date('Y-m-d'))           return ['ok' => false, 'error' => 'Tanggal rental tidak boleh sebelum hari ini.'];
    if ($lama < 1 || $lama > BOOKING_MAKS_HARI)  return ['ok' => false, 'error' => 'Lama sewa harus 1 sampai ' . BOOKING_MAKS_HARI . ' hari.'];

    $mobil = getMobil($mobilId);
    if (!$mobil) return ['ok' => false, 'error' => 'Mobil tidak ditemukan.'];

    $layanan = null;
    if ($layananId) {
        $layanan = getLayanan($layananId);
        if (!$layanan) return ['ok' => false, 'error' => 'Layanan tidak ditemukan.'];
    }

    $hargaMobilTotal = (float)$mobil['harga'] * $lama;
    $hargaLayanan    = $layanan ? (float)$layanan['harga'] : 0;
    $total           = $hargaMobilTotal + $hargaLayanan;
    $tglSelesai      = tanggalAkhirSewa($tgl, $lama);
    $kode            = generateKodeBooking();

    mysqli_begin_transaction($koneksi);
    try {
        // Kunci baris mobil agar dua pemesanan bersamaan tidak bentrok
        $lock = mysqli_prepare($koneksi, "SELECT id FROM mobil WHERE id = ? FOR UPDATE");
        mysqli_stmt_bind_param($lock, 'i', $mobilId);
        mysqli_stmt_execute($lock);
        mysqli_stmt_get_result($lock);

        if (!cekKetersediaan($mobilId, $tgl, $lama)) {
            mysqli_rollback($koneksi);
            return ['ok' => false, 'error' => 'Maaf, mobil ini sudah dipesan pada sebagian/seluruh tanggal tersebut. Silakan pilih tanggal lain.'];
        }

        $ins = mysqli_prepare($koneksi,
            "INSERT INTO booking (kode_booking, user_id, mobil_id, nama, no_hp, tgl_rental, lama_sewa, tgl_selesai,
                                  harga_mobil, harga_layanan, total_harga, status, sumber)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)");
        mysqli_stmt_bind_param($ins, 'siisssisddds',
            $kode, $userId, $mobilId, $nama, $noHp, $tgl, $lama, $tglSelesai,
            $hargaMobilTotal, $hargaLayanan, $total, $sumber);
        if (!mysqli_stmt_execute($ins)) throw new Exception('insert booking');
        $bookingId = mysqli_insert_id($koneksi);

        if ($layanan) {
            $bl = mysqli_prepare($koneksi, "INSERT INTO booking_layanan (booking_id, layanan_id, hrg_saat_pesan) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($bl, 'iid', $bookingId, $layananId, $hargaLayanan);
            if (!mysqli_stmt_execute($bl)) throw new Exception('insert layanan');
        }

        $kt = mysqli_prepare($koneksi, "INSERT INTO ketersediaan_mobil (mobil_id, tanggal, status, booking_id) VALUES (?, ?, 'dipesan', ?)");
        foreach (daftarTanggalSewa($tgl, $lama) as $hari) {
            mysqli_stmt_bind_param($kt, 'isi', $mobilId, $hari, $bookingId);
            if (!mysqli_stmt_execute($kt)) throw new Exception('insert ketersediaan');
        }

        catatRiwayatStatus($bookingId, null, 'pending', $sumber === 'telegram' ? 'telegram_user' : 'web_user', $userId);

        mysqli_commit($koneksi);
    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        return ['ok' => false, 'error' => 'Gagal menyimpan booking. Silakan coba lagi.'];
    }

    // Notifikasi (web + Telegram) - kegagalan kirim tidak membatalkan booking
    notifBookingBaru($bookingId);

    return ['ok' => true, 'booking_id' => $bookingId, 'kode' => $kode];
}

/**
 * Ubah status booking dengan validasi transisi + notifikasi.
 * $oleh: web_user | web_admin | telegram_user | telegram_admin | sistem
 * return ['ok'=>bool, 'error'=>string, 'booking'=>array]
 */
function ubahStatusBooking($bookingId, $statusBaru, $oleh, $userIdPelaku = null) {
    global $koneksi;
    $map = transisiStatus();

    $b = getBookingDetail((int)$bookingId);
    if (!$b) return ['ok' => false, 'error' => 'Booking tidak ditemukan.'];

    $lama = $b['status'];
    if (!isset($map[$statusBaru])) return ['ok' => false, 'error' => 'Status tidak valid.'];
    if (!in_array($statusBaru, $map[$lama], true)) {
        return ['ok' => false, 'error' => "Status tidak dapat diubah dari '$lama' ke '$statusBaru'.", 'booking' => $b];
    }
    // Pelanggan hanya boleh membatalkan booking yang masih pending
    if (in_array($oleh, ['web_user', 'telegram_user'], true)) {
        if (!($lama === 'pending' && $statusBaru === 'dibatalkan')) {
            return ['ok' => false, 'error' => 'Anda hanya dapat membatalkan booking berstatus pending. Hubungi admin untuk perubahan lain.', 'booking' => $b];
        }
    }

    mysqli_begin_transaction($koneksi);
    try {
        $up = mysqli_prepare($koneksi, "UPDATE booking SET status = ? WHERE id = ? AND status = ?");
        mysqli_stmt_bind_param($up, 'sis', $statusBaru, $b['id'], $lama);
        if (!mysqli_stmt_execute($up) || mysqli_stmt_affected_rows($up) !== 1) throw new Exception('update');

        // Dibatalkan -> bebaskan jadwal mobil
        if ($statusBaru === 'dibatalkan') {
            $del = mysqli_prepare($koneksi, "DELETE FROM ketersediaan_mobil WHERE booking_id = ?");
            mysqli_stmt_bind_param($del, 'i', $b['id']);
            mysqli_stmt_execute($del);
        }
        catatRiwayatStatus($b['id'], $lama, $statusBaru, $oleh, $userIdPelaku);
        mysqli_commit($koneksi);
    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        return ['ok' => false, 'error' => 'Gagal memperbarui status. Mungkin sudah diubah pihak lain, muat ulang halaman.', 'booking' => $b];
    }

    $b['status'] = $statusBaru;
    notifStatusBerubah($b['id'], $lama, $statusBaru, $oleh);
    return ['ok' => true, 'booking' => $b];
}
