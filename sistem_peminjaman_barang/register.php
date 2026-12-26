<?php
session_start();
include 'koneksi.php';

// Jika pengguna sudah login, arahkan langsung ke halaman peminjaman
if (isset($_SESSION['user_id'])) {
    header('Location: peminjaman.php');
    exit();
}

$error    = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username            = trim($_POST['username'] ?? '');
    $password            = $_POST['password'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    if ($username === '' || $password === '' || $konfirmasi_password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (mb_strlen($username) > 50) {
        $error = 'Username maksimal 50 karakter.';
    } elseif ($password !== $konfirmasi_password) {
        $error = 'Konfirmasi password tidak cocok dengan password.';
    } else {
        // Cek apakah username sudah terdaftar menggunakan Prepared Statement
        $stmtCek = $koneksi->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $stmtCek->bind_param('s', $username);
        $stmtCek->execute();
        $stmtCek->store_result();

        if ($stmtCek->num_rows > 0) {
            $error = 'Username sudah digunakan. Silakan pilih username lain.';
            $stmtCek->close();
        } else {
            $stmtCek->close();

            // Hash password (NIM) dengan algoritma aman bawaan PHP
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            try {
                $stmtInsert = $koneksi->prepare('INSERT INTO users (username, password) VALUES (?, ?)');
                $stmtInsert->bind_param('ss', $username, $passwordHash);
                $stmtInsert->execute();
                $stmtInsert->close();

                // Setelah registrasi berhasil, arahkan otomatis ke login.php
                header('Location: login.php?status=registered');
                exit();
            } catch (mysqli_sql_exception $e) {
                if ((int)$e->getCode() === 1062) {
                    $error = 'Username sudah digunakan. Silakan pilih username lain.';
                } else {
                    $error = 'Terjadi kesalahan saat menyimpan akun. Silakan coba lagi.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Akun — Sistem Peminjaman Barang</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="<?= htmlspecialchars(getThemeClass()) ?> auth-body">
    <main class="auth-wrapper">
        <section class="auth-card">
            <div class="auth-brand">
                <div class="brand-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
                        <line x1="12" y1="22.08" x2="12" y2="12"/>
                    </svg>
                </div>
                <div>
                    <h1 class="auth-title">Registrasi Akun</h1>
                    <p class="auth-subtitle">Sistem Peminjaman Barang</p>
                </div>
            </div>

            <div class="info-note">
                Gunakan <strong>nama depan</strong> sebagai username dan <strong>NIM</strong> sebagai password untuk identitas praktikum.
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger" role="alert">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php" class="auth-form" autocomplete="off">
                <div class="form-group">
                    <label for="username">Username (Nama Depan)</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="<?= htmlspecialchars($username) ?>"
                        placeholder="Contoh: Budi"
                        maxlength="50"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password (NIM)</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Masukkan NIM Anda"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="konfirmasi_password">Konfirmasi Password</label>
                    <input
                        type="password"
                        id="konfirmasi_password"
                        name="konfirmasi_password"
                        placeholder="Ulangi password Anda"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-block">Daftar Akun</button>
            </form>

            <div class="auth-footer">
                Sudah memiliki akun? <a href="login.php">Silakan masuk ke halaman login</a>
            </div>
        </section>
    </main>
</body>
</html>
