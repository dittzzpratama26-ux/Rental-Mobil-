<?php
/**
 * config/db.php
 * Koneksi database MySQLi. Sesuaikan DB_USER / DB_PASS dengan XAMPP/phpMyAdmin Anda.
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'rental_mobil');

// Zona waktu Sulawesi Selatan (WITA)
date_default_timezone_set('Asia/Makassar');

mysqli_report(MYSQLI_REPORT_OFF);
$koneksi = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$koneksi) {
    die('Koneksi database gagal: ' . mysqli_connect_error());
}

mysqli_set_charset($koneksi, 'utf8mb4');
mysqli_query($koneksi, "SET time_zone = '+08:00'");

// Session hanya untuk akses web (bukan CLI / webhook bot)
if (!defined('SKIP_SESSION') && php_sapi_name() !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_start();
}
