<?php
session_start();
include 'koneksi.php';

// Jika sudah login, langsung arahkan ke halaman peminjaman
if (isset($_SESSION['user_id'])) {
    header('Location: peminjaman.php');
    exit();
}

$error    = '';
$success  = '';
$username = '';

// Pesan notifikasi dari proses redirect sebelumnya
if (isset($_GET['status'])) {
    if ($_GET['status'] === 'registered') {
        $success = 'Registrasi berhasil! Silakan login menggunakan username dan password yang telah didaftarkan.';
    } elseif ($_GET['status'] === 'logout') {
        $success = 'Anda telah berhasil keluar dari sistem.';
    } elseif ($_GET['status'] === 'unauthorized') {
        $error = 'Silakan login terlebih dahulu untuk mengakses halaman peminjaman.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        // Ambil data pengguna berdasarkan username dengan Prepared Statement
        $stmt = $koneksi->prepare('SELECT id, username, password FROM users WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user   = $result->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            // Amankan sesi setelah login berhasil
            session_regenerate_id(true);
            $_SESSION['user_id']  = (int)$user['id'];
            $_SESSION['username'] = $user['username'];

            header('Location: peminjaman.php');
            exit();
        } else {
            $error = 'Login gagal! Username atau password yang Anda masukkan salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Sistem Peminjaman Barang</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="<?= htmlspecialchars(getThemeClass()) ?> auth-body">
    <main class="auth-wrapper">
        <section class="auth-card">
            <div class="auth-brand">
                <div class="brand-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                </div>
                <div>
                    <h1 class="auth-title">Login Pengguna</h1>
                    <p class="auth-subtitle">Sistem Peminjaman Barang</p>
                </div>
            </div>

            <?php if ($success !== ''): ?>
                <div class="alert alert-success" role="status">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger" role="alert">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="auth-form" autocomplete="off">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="<?= htmlspecialchars($username) ?>"
                        placeholder="Masukkan username Anda"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Masukkan password Anda"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-block">Masuk</button>
            </form>

            <div class="auth-footer">
                Belum memiliki akun? <a href="register.php">Buat akun baru di halaman registrasi</a>
            </div>
        </section>
    </main>
</body>
</html>
