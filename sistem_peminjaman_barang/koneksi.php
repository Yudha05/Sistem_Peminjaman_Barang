<?php
// Pengaturan zona waktu Indonesia (WIB)
date_default_timezone_set('Asia/Jakarta');

define('TEMA_NIM', 'hijau');

// Konfigurasi koneksi database MySQL / MariaDB
$host     = 'localhost';
$user     = 'root';
$pass     = '';
$database = 'db_peminjaman_barang';

// Aktifkan pelaporan error MySQLi berbasis exception (aman untuk PHP 7.4 - 8.x)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = new mysqli($host, $user, $pass, $database);
    $koneksi->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    die('Koneksi database gagal. Pastikan MySQL berjalan dan database sudah diimpor. Detail: ' . htmlspecialchars($e->getMessage()));
}

/**
 * Helper untuk mengembalikan kelas CSS tema yang valid.
 */
function getThemeClass(): string
{
    return (TEMA_NIM === 'kuning') ? 'tema-kuning' : 'tema-hijau';
}

/**
 * Helper untuk memformat tanggal Y-m-d menjadi format Indonesia (misal: 26 Des 2026).
 */
function formatTanggalIndo(string $tanggal): string
{
    $bulan = [
        1  => 'Jan', 2  => 'Feb', 3  => 'Mar', 4  => 'Apr',
        5  => 'Mei', 6  => 'Jun', 7  => 'Jul', 8  => 'Agu',
        9  => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    ];

    $dt = DateTime::createFromFormat('Y-m-d', $tanggal);
    if (!$dt) {
        return htmlspecialchars($tanggal);
    }

    $hari  = $dt->format('d');
    $bln   = $bulan[(int)$dt->format('n')];
    $tahun = $dt->format('Y');

    return "$hari $bln $tahun";
}
