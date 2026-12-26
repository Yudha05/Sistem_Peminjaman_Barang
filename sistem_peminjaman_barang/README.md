# Sistem Peminjaman Barang (PHP MySQLi)

Proyek ini dibuat sesuai seluruh ketentuan **Laporan 2 – Pemrograman Web** (Single Role Authentication + CRUD Peminjaman Barang + Tema Warna NIM Ganjil/Genap).

## Struktur File
- `database.sql` — Skema database `db_peminjaman_barang` (tabel `users` dan `peminjaman`).
- `koneksi.php` — Koneksi MySQLi + pengaturan tema warna (`TEMA_NIM`) + helper tanggal Indonesia.
- `index.php` — Pengarah otomatis ke `login.php` atau `peminjaman.php`.
- `register.php` — Halaman registrasi mandiri (password di-hash menggunakan `password_hash`).
- `login.php` — Halaman login dengan Prepared Statement & `password_verify`.
- `peminjaman.php` — Halaman CRUD Peminjaman Barang (khusus pengguna yang sudah login).
- `logout.php` — Menghapus sesi pengguna dan kembali ke `login.php`.
- `style.css` — CSS responsif dengan tema **Hijau (NIM Ganjil)** dan **Kuning (NIM Genap)**.

## Cara Menjalankan di XAMPP / Laragon
1. Ekstrak folder `sistem_peminjaman_barang` ke dalam:
   - **XAMPP**: `C:\xampp\htdocs\sistem_peminjaman_barang`
   - **Laragon**: `C:\laragon\www\sistem_peminjaman_barang`
2. Jalankan **Apache** dan **MySQL/MariaDB**.
3. Buka `http://localhost/phpmyadmin`, buat/impor file `database.sql`.
4. Sesuaikan tema warna di `koneksi.php` baris ke-10:
   - **NIM Ganjil** (digit terakhir 1, 3, 5, 7, 9): `define('TEMA_NIM', 'hijau');`
   - **NIM Genap** (digit terakhir 0, 2, 4, 6, 8): `define('TEMA_NIM', 'kuning');`
5. Buka browser ke `http://localhost/sistem_peminjaman_barang/`.
6. Daftar minimal 1 akun melalui halaman **`register.php`** (jangan input manual lewat phpMyAdmin):
   - **Username**: nama depan Anda
   - **Password**: NIM Anda
