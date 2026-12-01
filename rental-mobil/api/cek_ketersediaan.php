<?php
// api/cek_ketersediaan.php?mobil_id=1&tgl=2026-11-20&lama=3  -> {"tersedia":true}
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifikasi.php';

header('Content-Type: application/json');
if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error' => 'login']); exit; }

$mobilId = (int)($_GET['mobil_id'] ?? 0);
$tgl     = parseTanggal($_GET['tgl'] ?? '');
$lama    = (int)($_GET['lama'] ?? 0);

if ($mobilId < 1 || !$tgl || $lama < 1 || $lama > BOOKING_MAKS_HARI) {
    echo json_encode(['tersedia' => null, 'pesan' => 'Lengkapi mobil, tanggal, dan lama sewa.']);
    exit;
}
$ok = cekKetersediaan($mobilId, $tgl, $lama);
echo json_encode([
    'tersedia' => $ok,
    'pesan'    => $ok ? 'Mobil tersedia pada tanggal tersebut.' : 'Mobil sudah dipesan pada sebagian/seluruh tanggal tersebut.',
]);
