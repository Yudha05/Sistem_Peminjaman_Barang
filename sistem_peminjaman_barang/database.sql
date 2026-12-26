-- Database untuk Aplikasi Sistem Peminjaman Barang
-- Laporan 2 - Pemrograman Web (PHP MySQLi + MySQL/MariaDB)
-- Catatan: Data akun pengguna TIDAK diinput manual di sini.
--          Silakan daftar akun melalui halaman register.php (username = nama depan, password = NIM).

CREATE DATABASE IF NOT EXISTS db_peminjaman_barang
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_peminjaman_barang;

-- Tabel users: menyimpan akun pengguna (Single Role)
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel peminjaman: menyimpan data peminjaman barang tiap pengguna
CREATE TABLE IF NOT EXISTS peminjaman (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  nama_barang VARCHAR(100) NOT NULL,
  quantity INT NOT NULL CHECK (quantity > 0),
  tanggal_pinjam DATE NOT NULL,
  tanggal_batas DATE NOT NULL,
  sudah_diperpanjang TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('Dipinjam', 'Dikembalikan') NOT NULL DEFAULT 'Dipinjam',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_peminjaman_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
