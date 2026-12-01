<?php
// booking.php - Booking, Pilih Layanan, Isi Data Diri, Cek Ketersediaan
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/notifikasi.php';
require_once 'includes/booking_service.php';
requireLogin();

if (isAdmin()) {
    header('Location: admin/dashboard.php');
    exit;
}

$base = '';
$pageTitle = 'Booking Mobil';
$error = '';
$success = '';
$kodeBerhasil = '';

$userId = (int)$_SESSION['user_id'];
$userRow = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT nama_lengkap, no_hp, telegram_chat_id FROM users WHERE id = $userId"));

$mobilId = isset($_GET['mobil_id']) ? (int)$_GET['mobil_id'] : (isset($_POST['mobil_id']) ? (int)$_POST['mobil_id'] : 0);

$mobilListRes = mysqli_query($koneksi, "SELECT id, nama, tahun, harga FROM mobil ORDER BY nama, tahun DESC");
$layananRes   = mysqli_query($koneksi, "SELECT * FROM layanan_mobil ORDER BY harga ASC");

// Nilai form (dipertahankan bila ada error)
$f = [
    'nama'       => $_POST['nama']       ?? ($userRow['nama_lengkap'] ?: $_SESSION['username']),
    'no_hp'      => $_POST['no_hp']      ?? ($userRow['no_hp'] ?? ''),
    'tgl_rental' => $_POST['tgl_rental'] ?? '',
    'lama_sewa'  => $_POST['lama_sewa']  ?? 1,
    'layanan_id' => $_POST['layanan_id'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_booking'])) {
    $hasil = buatBooking([
        'user_id'    => $userId,
        'mobil_id'   => (int)$_POST['mobil_id'],
        'nama'       => $_POST['nama'] ?? '',
        'no_hp'      => $_POST['no_hp'] ?? '',
        'tgl_rental' => $_POST['tgl_rental'] ?? '',
        'lama_sewa'  => (int)($_POST['lama_sewa'] ?? 0),
        'layanan_id' => $_POST['layanan_id'] ?? null,
        'sumber'     => 'web',
    ]);

    if ($hasil['ok']) {
        $kodeBerhasil = $hasil['kode'];
        $success = 'Booking berhasil dibuat! Status: menunggu konfirmasi admin.';
        // Simpan data diri agar booking berikutnya lebih cepat
        $up = mysqli_prepare($koneksi, "UPDATE users SET nama_lengkap = COALESCE(NULLIF(nama_lengkap,''), ?), no_hp = COALESCE(NULLIF(no_hp,''), ?) WHERE id = ?");
        $n = trim($_POST['nama']); $h = normalisasiNoHp($_POST['no_hp']);
        mysqli_stmt_bind_param($up, 'ssi', $n, $h, $userId);
        mysqli_stmt_execute($up);
    } else {
        $error = $hasil['error'];
    }
}

require_once 'includes/header.php';
?>

<div class="container">
    <div class="form-card" style="max-width:560px;">
        <h2>Formulir Booking Mobil</h2>

        <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success persist">
                <?php echo htmlspecialchars($success); ?><br>
                Kode booking: <strong><?php echo htmlspecialchars($kodeBerhasil); ?></strong><br>
                <?php if (!empty($userRow['telegram_chat_id'])): ?>
                    Notifikasi juga dikirim ke Telegram Anda.
                <?php else: ?>
                    Ingin menerima notifikasi di Telegram? <a href="tautkan.php" target="_blank" rel="noopener" style="text-decoration:underline;"><strong>Tautkan Telegram sekarang</strong></a>
                    atau <a href="<?php echo htmlspecialchars(linkBotTelegram()); ?>" target="_blank" rel="noopener" style="text-decoration:underline;">buka bot</a>.
                <?php endif; ?>
                <br><a href="riwayat.php" style="text-decoration:underline;">Lihat riwayat booking</a>
            </div>
        <?php endif; ?>

        <form method="POST" action="booking.php" id="bookingForm">
            <div class="form-group">
                <label for="mobil_id">Pilih Mobil</label>
                <select id="mobil_id" name="mobil_id" required>
                    <option value="" data-harga="0">-- Pilih Mobil --</option>
                    <?php while ($m = mysqli_fetch_assoc($mobilListRes)): ?>
                        <option value="<?php echo $m['id']; ?>" data-harga="<?php echo $m['harga']; ?>" <?php echo ($mobilId == $m['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($m['nama']) . ' (' . $m['tahun'] . ') - ' . rupiah($m['harga']) . '/hari'; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="nama">Nama Lengkap</label>
                <input type="text" id="nama" name="nama" required maxlength="100" value="<?php echo htmlspecialchars($f['nama']); ?>">
            </div>

            <div class="form-group">
                <label for="no_hp">Nomor HP</label>
                <input type="text" id="no_hp" name="no_hp" required placeholder="08xxxxxxxxxx" value="<?php echo htmlspecialchars($f['no_hp']); ?>">
            </div>

            <div class="form-group">
                <label for="tgl_rental">Tanggal Rental</label>
                <input type="date" id="tgl_rental" name="tgl_rental" required min="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($f['tgl_rental']); ?>">
            </div>

            <div class="form-group">
                <label for="lama_sewa">Lama Sewa (hari)</label>
                <input type="number" id="lama_sewa" name="lama_sewa" min="1" max="<?php echo BOOKING_MAKS_HARI; ?>" value="<?php echo (int)$f['lama_sewa']; ?>" required>
            </div>

            <div id="infoKetersediaan" class="alert" style="display:none;"></div>

            <div class="form-group">
                <label for="layanan_id">Pilih Layanan (opsional)</label>
                <select id="layanan_id" name="layanan_id">
                    <option value="" data-harga="0">Tanpa layanan tambahan</option>
                    <?php while ($l = mysqli_fetch_assoc($layananRes)): ?>
                        <option value="<?php echo $l['id']; ?>" data-harga="<?php echo $l['harga']; ?>" <?php echo ((string)$f['layanan_id'] === (string)$l['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($l['nama_layanan']) . ' (+' . rupiah($l['harga']) . ')'; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="alert alert-info persist">
                Estimasi Total: <strong id="estimasiTotal">Rp 0</strong>
            </div>

            <button type="submit" name="submit_booking" class="btn btn-primary">Konfirmasi Booking</button>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
