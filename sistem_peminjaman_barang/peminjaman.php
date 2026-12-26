<?php
session_start();
include 'koneksi.php';

// Proteksi halaman: hanya dapat diakses oleh pengguna yang sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?status=unauthorized');
    exit();
}

$userId   = (int)$_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'Pengguna';

// Token CSRF sederhana untuk melindungi form POST
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

/**
 * Helper flash message agar pesan tampil rapi setelah redirect (pola PRG).
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

// =========================================================================
// PENANGANAN AKSI CRUD (CREATE, UPDATE PERPANJANG/KEMBALIKAN, DELETE)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($csrfToken, $submittedToken)) {
        setFlash('danger', 'Permintaan tidak valid (token keamanan tidak cocok). Silakan coba lagi.');
        header('Location: peminjaman.php');
        exit();
    }

    $action = $_POST['action'] ?? '';

    // 1. CREATE: Tambah Peminjaman Baru
    if ($action === 'tambah') {
        $namaBarang    = trim($_POST['nama_barang'] ?? '');
        $quantityRaw   = $_POST['quantity'] ?? '';
        $tanggalPinjam = trim($_POST['tanggal_pinjam'] ?? '');

        $tglObj    = DateTime::createFromFormat('Y-m-d', $tanggalPinjam);
        $validDate = $tglObj && $tglObj->format('Y-m-d') === $tanggalPinjam;
        $quantity  = filter_var($quantityRaw, FILTER_VALIDATE_INT);

        if ($namaBarang === '' || mb_strlen($namaBarang) > 100) {
            setFlash('danger', 'Nama barang wajib diisi (maksimal 100 karakter).');
        } elseif ($quantity === false || $quantity < 1) {
            setFlash('danger', 'Quantity harus berupa bilangan bulat minimal 1.');
        } elseif (!$validDate) {
            setFlash('danger', 'Format tanggal peminjaman tidak valid.');
        } else {
            // Hitung otomatis Batas Pengembalian = Tanggal Peminjaman + 5 hari
            $batasObj = clone $tglObj;
            $batasObj->modify('+5 days');
            $tanggalBatas = $batasObj->format('Y-m-d');
            $statusAwal   = 'Dipinjam';

            $stmt = $koneksi->prepare(
                'INSERT INTO peminjaman (user_id, nama_barang, quantity, tanggal_pinjam, tanggal_batas, sudah_diperpanjang, status)
                 VALUES (?, ?, ?, ?, ?, 0, ?)'
            );
            $stmt->bind_param('isisss', $userId, $namaBarang, $quantity, $tanggalPinjam, $tanggalBatas, $statusAwal);
            $stmt->execute();
            $stmt->close();

            setFlash('success', 'Data peminjaman "' . $namaBarang . '" berhasil ditambahkan. Batas pengembalian otomatis diset 5 hari.');
        }

        header('Location: peminjaman.php');
        exit();
    }

    // 2. UPDATE: Perpanjang Peminjaman (+2 hari, maksimal 1 kali)
    if ($action === 'perpanjang') {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

        if ($id === false || $id < 1) {
            setFlash('danger', 'ID peminjaman tidak valid.');
        } else {
            $stmt = $koneksi->prepare(
                "UPDATE peminjaman
                 SET tanggal_batas = DATE_ADD(tanggal_batas, INTERVAL 2 DAY),
                     sudah_diperpanjang = 1
                 WHERE id = ? AND user_id = ? AND status = 'Dipinjam' AND sudah_diperpanjang = 0"
            );
            $stmt->bind_param('ii', $id, $userId);
            $stmt->execute();

            if ($stmt->affected_rows === 1) {
                setFlash('success', 'Masa peminjaman berhasil diperpanjang +2 hari dari batas tanggal sebelumnya.');
            } else {
                setFlash('warning', 'Peminjaman tidak dapat diperpanjang karena sudah pernah diperpanjang 1 kali atau sudah dikembalikan.');
            }
            $stmt->close();
        }

        header('Location: peminjaman.php');
        exit();
    }

    // 3. UPDATE: Kembalikan Barang (status -> 'Dikembalikan')
    if ($action === 'kembalikan') {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

        if ($id === false || $id < 1) {
            setFlash('danger', 'ID peminjaman tidak valid.');
        } else {
            $stmt = $koneksi->prepare(
                "UPDATE peminjaman
                 SET status = 'Dikembalikan'
                 WHERE id = ? AND user_id = ? AND status = 'Dipinjam'"
            );
            $stmt->bind_param('ii', $id, $userId);
            $stmt->execute();

            if ($stmt->affected_rows === 1) {
                setFlash('success', 'Status barang berhasil diperbarui menjadi Dikembalikan.');
            } else {
                setFlash('warning', 'Data tidak ditemukan atau barang sudah dikembalikan sebelumnya.');
            }
            $stmt->close();
        }

        header('Location: peminjaman.php');
        exit();
    }

    // 4. DELETE: Hapus Riwayat (hanya boleh jika status = 'Dikembalikan')
    if ($action === 'hapus') {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

        if ($id === false || $id < 1) {
            setFlash('danger', 'ID peminjaman tidak valid.');
        } else {
            $stmt = $koneksi->prepare(
                "DELETE FROM peminjaman
                 WHERE id = ? AND user_id = ? AND status = 'Dikembalikan'"
            );
            $stmt->bind_param('ii', $id, $userId);
            $stmt->execute();

            if ($stmt->affected_rows === 1) {
                setFlash('success', 'Riwayat peminjaman berhasil dihapus.');
            } else {
                setFlash('warning', 'Data tidak dapat dihapus selama status masih Dipinjam.');
            }
            $stmt->close();
        }

        header('Location: peminjaman.php');
        exit();
    }
}

// Ambil pesan flash (jika ada) lalu hapus dari sesi
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// =========================================================================
// READ: Ambil daftar peminjaman milik pengguna yang sedang login
// =========================================================================
$stmtList = $koneksi->prepare(
    'SELECT id, nama_barang, quantity, tanggal_pinjam, tanggal_batas, sudah_diperpanjang, status
     FROM peminjaman
     WHERE user_id = ?
     ORDER BY id DESC'
);
$stmtList->bind_param('i', $userId);
$stmtList->execute();
$resultList = $stmtList->get_result();
$dataPeminjaman = $resultList->fetch_all(MYSQLI_ASSOC);
$stmtList->close();

// Hitung ringkasan statistik untuk kartu informasi
$totalTransaksi    = count($dataPeminjaman);
$jumlahDipinjam    = 0;
$jumlahDikembalikan = 0;
$totalUnitDipinjam = 0;

foreach ($dataPeminjaman as $item) {
    if ($item['status'] === 'Dipinjam') {
        $jumlahDipinjam++;
        $totalUnitDipinjam += (int)$item['quantity'];
    } else {
        $jumlahDikembalikan++;
    }
}

$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Peminjaman — Sistem Peminjaman Barang</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="<?= htmlspecialchars(getThemeClass()) ?>">
    <header class="navbar">
        <div class="container navbar-inner">
            <div class="navbar-brand">
                <span class="navbar-logo" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
                        <line x1="12" y1="22.08" x2="12" y2="12"/>
                    </svg>
                </span>
                <span>Sistem Peminjaman Barang</span>
            </div>

            <div class="navbar-user">
                <span class="user-greeting">Halo, <strong><?= htmlspecialchars($username) ?></strong></span>
                <a href="logout.php" class="btn btn-outline-nav">Logout</a>
            </div>
        </div>
    </header>

    <main class="container page-content">
        <?php if ($flash): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>" role="status">
                <?= htmlspecialchars($flash['message']) ?>
            </div>
        <?php endif; ?>

        <!-- Ringkasan Statistik -->
        <section class="stats-grid" aria-label="Ringkasan Peminjaman">
            <div class="stat-card">
                <span class="stat-label">Total Transaksi</span>
                <strong class="stat-value"><?= $totalTransaksi ?></strong>
            </div>
            <div class="stat-card">
                <span class="stat-label">Sedang Dipinjam</span>
                <strong class="stat-value"><?= $jumlahDipinjam ?></strong>
            </div>
            <div class="stat-card">
                <span class="stat-label">Sudah Dikembalikan</span>
                <strong class="stat-value"><?= $jumlahDikembalikan ?></strong>
            </div>
            <div class="stat-card">
                <span class="stat-label">Total Unit Aktif</span>
                <strong class="stat-value"><?= $totalUnitDipinjam ?></strong>
            </div>
        </section>

        <!-- Form Tambah Peminjaman (CREATE) -->
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Tambah Peminjaman Barang</h2>
                    <p class="card-subtitle">Batas pengembalian otomatis dihitung <strong>+5 hari</strong> dari tanggal peminjaman dengan status awal <strong>Dipinjam</strong>.</p>
                </div>
            </div>

            <form method="POST" action="peminjaman.php" class="loan-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="action" value="tambah">

                <div class="form-group">
                    <label for="nama_barang">Nama Barang</label>
                    <input
                        type="text"
                        id="nama_barang"
                        name="nama_barang"
                        placeholder="Contoh: Proyektor Epson"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="quantity">Quantity</label>
                    <input
                        type="number"
                        id="quantity"
                        name="quantity"
                        min="1"
                        value="1"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="tanggal_pinjam">Tanggal Peminjaman</label>
                    <input
                        type="date"
                        id="tanggal_pinjam"
                        name="tanggal_pinjam"
                        value="<?= htmlspecialchars($today) ?>"
                        required
                    >
                </div>

                <div class="form-group form-submit">
                    <button type="submit" class="btn btn-primary btn-block">+ Tambah Peminjaman</button>
                </div>
            </form>
        </section>

        <!-- Tabel Daftar Peminjaman (READ, UPDATE, DELETE) -->
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Daftar Peminjaman</h2>
                    <p class="card-subtitle">Perpanjangan (+2 hari) hanya berlaku 1 kali saat status masih <strong>Dipinjam</strong>. Riwayat hanya dapat dihapus setelah barang <strong>Dikembalikan</strong>.</p>
                </div>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Barang</th>
                            <th>Quantity</th>
                            <th>Tanggal Peminjaman</th>
                            <th>Batas Pengembalian</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($dataPeminjaman)): ?>
                            <tr>
                                <td colspan="7" class="empty-state">
                                    Belum ada data peminjaman. Silakan tambahkan peminjaman baru melalui form di atas.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($dataPeminjaman as $row): ?>
                                <?php
                                    $isDipinjam   = ($row['status'] === 'Dipinjam');
                                    $isExtended   = ((int)$row['sudah_diperpanjang'] === 1);
                                    $isTerlambat  = ($isDipinjam && $row['tanggal_batas'] < $today);
                                ?>
                                <tr>
                                    <td class="text-center"><?= $no++ ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($row['nama_barang']) ?></td>
                                    <td class="text-center"><?= (int)$row['quantity'] ?></td>
                                    <td><?= formatTanggalIndo($row['tanggal_pinjam']) ?></td>
                                    <td>
                                        <span class="<?= $isTerlambat ? 'date-overdue' : '' ?>">
                                            <?= formatTanggalIndo($row['tanggal_batas']) ?>
                                        </span>
                                        <?php if ($isExtended): ?>
                                            <span class="mini-note">Diperpanjang +2 hari</span>
                                        <?php endif; ?>
                                        <?php if ($isTerlambat): ?>
                                            <span class="mini-note mini-note-danger">Melewati batas</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($isDipinjam): ?>
                                            <span class="badge badge-dipinjam">Dipinjam</span>
                                        <?php else: ?>
                                            <span class="badge badge-dikembalikan">Dikembalikan</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-group">
                                            <?php if ($isDipinjam): ?>
                                                <!-- Saat status Dipinjam: hanya tampilkan Perpanjang & Kembalikan (tanpa tombol Hapus) -->
                                                <?php if (!$isExtended): ?>
                                                    <form method="POST" action="peminjaman.php" class="inline-form">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                                        <input type="hidden" name="action" value="perpanjang">
                                                        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-extend" title="Perpanjang batas pengembalian +2 hari">
                                                            Perpanjang
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <button type="button" class="btn btn-sm btn-disabled" disabled title="Perpanjangan hanya berlaku 1 kali dalam sekali peminjaman">
                                                        Sudah Diperpanjang
                                                    </button>
                                                <?php endif; ?>

                                                <form method="POST" action="peminjaman.php" class="inline-form" onsubmit="return confirm('Tandai barang ini sebagai Dikembalikan?');">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                                    <input type="hidden" name="action" value="kembalikan">
                                                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-return">
                                                        Kembalikan
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <!-- Saat status Dikembalikan: Perpanjang & Kembalikan hilang, hanya tampil tombol Hapus -->
                                                <form method="POST" action="peminjaman.php" class="inline-form" onsubmit="return confirm('Yakin ingin menghapus riwayat peminjaman ini?');">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                                    <input type="hidden" name="action" value="hapus">
                                                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-delete">
                                                        Hapus
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container">
            &copy; <?= date('Y') ?> Sistem Peminjaman Barang &mdash; Praktikum Pemrograman Web (PHP MySQLi)
        </div>
    </footer>
</body>
</html>
