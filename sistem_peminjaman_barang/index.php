<?php
session_start();

// Arahkan langsung ke halaman utama jika sudah login, atau ke halaman login jika belum
if (isset($_SESSION['user_id'])) {
    header('Location: peminjaman.php');
    exit();
}

header('Location: login.php');
exit();
