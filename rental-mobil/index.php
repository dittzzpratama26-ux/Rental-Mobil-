<?php
// index.php - Lihat Katalog Mobil + Searching Mobil (fitur unik: cari nama & tahun)
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'config/telegram.php';

$base = '';
$pageTitle = 'Katalog Mobil';

// ===== FITUR UNIK: Search mobil berdasarkan nama & tahun =====
$keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
$tahun   = isset($_GET['tahun']) ? trim($_GET['tahun']) : '';

$sql = "SELECT * FROM mobil WHERE 1=1";
$params = [];
$types  = '';

if ($keyword !== '') {
    $sql .= " AND nama LIKE ?";
    $params[] = '%' . $keyword . '%';
    $types .= 's';
}

if ($tahun !== '') {
    $sql .= " AND tahun = ?";
    $params[] = (int)$tahun;
    $types .= 'i';
}

$sql .= " ORDER BY tahun DESC, nama ASC";

$stmt = mysqli_prepare($koneksi, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Ambil daftar tahun unik untuk dropdown filter
$tahunListRes = mysqli_query($koneksi, "SELECT DISTINCT tahun FROM mobil ORDER BY tahun DESC");

require_once 'includes/header.php';
?>

<section class="hero">
    <div class="container">
        <h1>Sewa Mobil Mudah, Cepat, dan Terpercaya</h1>
        <p>Temukan mobil impian Anda untuk perjalanan bisnis, keluarga, atau liburan.</p>
        <p><a class="btn btn-outline" style="background:#fff;" href="<?php echo htmlspecialchars(linkBotTelegram()); ?>" target="_blank" rel="noopener">🤖 Pesan lewat Telegram: @<?php echo htmlspecialchars(TELEGRAM_BOT_USERNAME); ?></a></p>

        <form method="GET" action="index.php" class="search-box">
            <div class="field">
                <label for="keyword">Cari Nama Mobil</label>
                <input type="text" id="keyword" name="keyword" placeholder="contoh: Avanza, Innova..."
                       value="<?php echo htmlspecialchars($keyword); ?>">
            </div>
            <div class="field">
                <label for="tahun">Tahun</label>
                <select id="tahun" name="tahun">
                    <option value="">Semua Tahun</option>
                    <?php while ($t = mysqli_fetch_assoc($tahunListRes)): ?>
                        <option value="<?php echo $t['tahun']; ?>" <?php echo ($tahun == $t['tahun']) ? 'selected' : ''; ?>>
                            <?php echo $t['tahun']; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">🔍 Cari Mobil</button>
        </form>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2 class="section-title">
            <?php echo ($keyword || $tahun) ? 'Hasil Pencarian' : 'Semua Mobil Tersedia'; ?>
        </h2>
        <p class="section-subtitle">
            <?php echo mysqli_num_rows($result); ?> mobil ditemukan
            <?php if ($keyword): ?> untuk "<strong><?php echo htmlspecialchars($keyword); ?></strong>"<?php endif; ?>
            <?php if ($tahun): ?> tahun <strong><?php echo htmlspecialchars($tahun); ?></strong><?php endif; ?>
        </p>

        <?php if (mysqli_num_rows($result) === 0): ?>
            <div class="empty-state">
                <p>Tidak ada mobil yang cocok dengan pencarian Anda. Coba kata kunci atau tahun lain.</p>
            </div>
        <?php else: ?>
            <div class="car-grid">
                <?php while ($mobil = mysqli_fetch_assoc($result)): ?>
                    <div class="car-card">
                        <div class="car-img">
                            <?php if (!empty($mobil['gambar']) && file_exists('uploads/' . $mobil['gambar'])): ?>
                                <img src="uploads/<?php echo htmlspecialchars($mobil['gambar']); ?>" alt="<?php echo htmlspecialchars($mobil['nama']); ?>">
                            <?php else: ?>
                                <img src="https://placehold.co/400x240?text=<?php echo urlencode($mobil['nama']); ?>" alt="<?php echo htmlspecialchars($mobil['nama']); ?>">
                            <?php endif; ?>
                        </div>
                        <div class="car-body">
                            <span class="car-tahun">Tahun <?php echo htmlspecialchars($mobil['tahun']); ?></span>
                            <h3><?php echo htmlspecialchars($mobil['nama']); ?></h3>
                            <p class="car-desc"><?php echo htmlspecialchars($mobil['deskripsi']); ?></p>
                            <div class="car-price"><?php echo rupiah($mobil['harga']); ?> <span>/ hari</span></div>
                            <?php if (isLoggedIn() && !isAdmin()): ?>
                                <a href="booking.php?mobil_id=<?php echo $mobil['id']; ?>" class="btn btn-primary btn-sm" style="width:100%;text-align:center;">Booking Sekarang</a>
                            <?php elseif (!isLoggedIn()): ?>
                                <a href="login.php" class="btn btn-outline btn-sm" style="width:100%;text-align:center;">Login untuk Booking</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
