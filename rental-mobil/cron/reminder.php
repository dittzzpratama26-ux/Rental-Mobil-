<?php
/**
 * cron/reminder.php
 * Pengingat otomatis H-1: kirim notifikasi via Telegram ke pelanggan
 * yang booking-nya berstatus 'dikonfirmasi' dan mulai BESOK.
 *
 * Jadwalkan 1x sehari (mis. jam 08:00):
 *   Linux cron   : 0 8 * * * php /path/rental-mobil/cron/reminder.php
 *   Windows      : Task Scheduler -> php.exe C:\xampp\htdocs\rental-mobil\cron\reminder.php
 * Bisa juga dijalankan manual untuk uji coba.
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Hanya dapat dijalankan lewat CLI.');
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifikasi.php';
require_once __DIR__ . '/../includes/booking_service.php';

$besok = date('Y-m-d', strtotime('+1 day'));
$stmt = mysqli_prepare($koneksi, "SELECT id FROM booking WHERE status = 'dikonfirmasi' AND reminder_sent = 0 AND tgl_rental = ?");
mysqli_stmt_bind_param($stmt, 's', $besok);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$n = 0;
while ($row = mysqli_fetch_assoc($res)) {
    $b = getBookingDetail((int)$row['id']);
    if (!$b) continue;
    kirimPengingat($b);
    $up = mysqli_prepare($koneksi, "UPDATE booking SET reminder_sent = 1 WHERE id = ?");
    mysqli_stmt_bind_param($up, 'i', $b['id']);
    mysqli_stmt_execute($up);
    $n++;
}
echo "[" . date('Y-m-d H:i:s') . "] Pengingat terkirim: $n\n";
