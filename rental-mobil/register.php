<?php
// register.php - Daftar Akun Baru
require_once 'config/db.php';
require_once 'includes/auth.php';

$base = '';
$pageTitle = 'Daftar Akun';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        // Cek username sudah dipakai
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $error = 'Username sudah digunakan, silakan pilih username lain.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'user';
            $insert = mysqli_prepare($koneksi, "INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($insert, 'sss', $username, $hash, $role);

            if (mysqli_stmt_execute($insert)) {
                $success = 'Akun berhasil dibuat! Silakan login, lalu tautkan akun ke Telegram (1 klik) agar notifikasi pesanan masuk ke Telegram Anda.';
            } else {
                $error = 'Terjadi kesalahan saat mendaftar. Coba lagi.';
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="container">
    <div class="form-card">
        <h2>Daftar Akun Baru</h2>

        <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <form method="POST" action="register.php">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required minlength="6">
            </div>
            <div class="form-group">
                <label for="confirm_password">Konfirmasi Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
            </div>
            <button type="submit" class="btn btn-primary">Daftar</button>
        </form>

        <p class="form-footnote">Sudah punya akun? <a href="login.php" style="color:var(--primary);font-weight:600;">Login di sini</a></p>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
