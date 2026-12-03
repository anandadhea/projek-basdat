
<?php
session_start();
require_once __DIR__ . "/../../config/koneksi.php";

if (!isset($_SESSION["id_user"])) {
    header("Location: ../../auth/login.php");
    exit;
}

if ($_SESSION["role"] != "Admin") {
    header("Location: ../../auth/login.php");
    exit;
}

//menghitung total kategori
$query_total_kategori = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM Kategori_Obat
");
$total_kategori = mysqli_fetch_assoc($query_total_kategori)["total"];

//menghitung total obat
$query_total_obat = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM Obat
");
$total_obat = mysqli_fetch_assoc($query_total_obat)["total"];

$query_kategori = mysqli_query($conn, "
    SELECT k.id_kategori, k.kategori, k.deskripsi,
    COUNT(o.id_obat) AS jumlah_obat
    FROM Kategori_Obat k
    LEFT JOIN Obat o ON k.id_kategori = o.id_kategori
    GROUP BY k.id_kategori, k.kategori, k.deskripsi
    ORDER BY k.id_kategori ASC
");

if (!$query_kategori) {
    die("Gagal mengambil data kategori: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori Obat</title>
    <link rel="stylesheet" href="../../assets/css/kategori.css">
    <script src="../../assets/js/kategori.js"></script>
</head>

<body class="admin-dashboard">

    <div class="dashboard-container">

        <aside class="sidebar">
            <div class="sidebar-logo">
                <img src="../../assets/images/logo.png" alt="Logo PharmaTrack">
                <span>PharmaTrack</span>
            </div>

            <p class="menu-title">MENU UTAMA</p>

            <nav class="sidebar-menu">
                <a href="../dashboard.php">
                    <span>▦</span> Dashboard
                </a>

                <a href="../obat/data_obat.php">
                    <span>💊</span> Data Obat
                </a>

                <a href="data_kategori.php" class="active">
                    <span>▤</span> Kategori Obat
                </a>

                <a href="../supplier/data_supplier.php">
                    <span>♧</span> Data Supplier
                </a>

                <a href="../pembelian/data_pembelian.php">
                    <span>🛒</span> Pembelian Stok Obat
                </a>

                <a href="../batch/data_batch.php">
                    <span>▣</span> Batch Obat
                </a>

                <a href="../pemesanan/data_pemesanan.php">
                    <span>▤</span> Data Pemesanan
                </a>

                <a href="../pengeluaran/data_pengeluaran.php">
                    <span>↗</span> Pengeluaran Stok
                </a>

                <a href="../../pelanggan/data_pelanggan.php">
                    <span>♙</span> Data Pelanggan
                </a>

                <a href="../kelola_admin.php">
                    <span>♙</span> Kelola Admin
                </a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="topbar">
            <div class="breadcrumb">
                <span>Dashboard</span> Kategori Obat
            </div>

            <div class="admin-dropdown">
                <button type="button" class="admin-button">
                    <div class="admin-avatar">A</div>
                    <span>Admin</span>
                    <span>⌄</span>
                </button>

                <div class="dropdown-menu">
                    <a href="../profil.php">Profil Admin</a>
                    <a href="../../auth/logout.php">Logout</a>
                </div>
            </div>
        </div>

        
        <div class="page-content">
            <div class="page-header">
                <div>
                <h2>Kategori Obat</h2>
                <p>Kelola kategori obat yang tersedia di PharmaTrack</p>
                </div>

                <a href="../dashboard.php" class="btn-kembali">Kembali ke Dashboard</a>
            </div>

            <section class="dashboard-cards">

                <div class="card">
                    <h3>Total Kategori</h3>
                    <p><?= $total_kategori; ?></p>
                </div>

                <div class="card">
                    <h3>Total Obat Tersedia</h3>
                    <p><?= $total_obat; ?></p>
                </div>

            </section>

            <section class="table-container">

                <div class="table-heading">
                    <div>
                        <h2>Daftar Kategori Obat</h2>
                        <p>Informasi kategori obat yang terdaftar</p>
                    </div>

                    <a href="tambah_kategori.php" class="btn-add">
                        + Tambah Kategori
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>ID Kategori</th>
                                <th>Nama Kategori</th>
                                <th>Deskripsi</th>
                                <th>Jumlah Obat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (mysqli_num_rows($query_kategori) > 0): ?>

                                <?php $no = 1; ?>

                                <?php while ($data = mysqli_fetch_assoc($query_kategori)): ?>
                                    <tr>
                                        <td><?= $no++; ?></td>

                                        <td>
                                            <?= htmlspecialchars($data["id_kategori"]); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($data["kategori"]); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($data["deskripsi"] ?? "-"); ?>
                                        </td>

                                        <td>
                                            <?= $data["jumlah_obat"]; ?>
                                        </td>

                                        <td>
                                            <a href="edit_kategori.php?id=<?= urlencode($data["id_kategori"]); ?>" class="btn-edit">
                                                Edit
                                            </a>

                                            <form action="hapus_kategori.php" method="POST" class="form-hapus">
                                                <input type="hidden" name="id_kategori" value="<?= htmlspecialchars($data["id_kategori"]); ?>">

                                                <button type="button" class="btn-delete"
                                                    onclick="tampilkanKonfirmasi(this)">
                                                    Hapus
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="6" style="text-align: center;">
                                        Belum ada kategori obat yang ditambahkan.
                                    </td>
                                </tr>

                            <?php endif; ?>
                        </tbody>
                    </table>
                </section>

        </main>

    </div>

    <div class="modal-overlay" id="modalHapus">
        <div class="modal-box">
            <div class="modal-icon">!</div>

            <h3>Hapus Kategori?</h3>

            <p>Apakah Anda yakin ingin menghapus kategori ini?</p>

            <p class="modal-warning">
                Data kategori yang dihapus tidak dapat dikembalikan.
            </p>

            <div class="modal-actions">
                <button type="button" class="btn-batal"
                    onclick="tutupKonfirmasi()">
                    Batal
                </button>

                <button type="button" class="btn-konfirmasi"
                    onclick="konfirmasiHapus()">
                    Ya, Hapus
                </button>
            </div>
        </div>
    </div>

    <script src="../../assets/js/kategori.js"></script>

</body>
</html>