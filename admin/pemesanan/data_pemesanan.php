
<?php
session_start();
require_once __DIR__ . "/../../config/koneksi.php";

// Mengecek login admin
if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Admin") {
    header("Location: ../login.php");
    exit;
}

// Mengambil data pemesanan
$query = "SELECT 
            p.id_pemesanan,
            p.tanggal_pemesanan,
            p.total_pemesanan,
            p.status_pemesanan,
            a.id_admin,
            ua.nama AS nama_admin,
            pl.id_pelanggan,
            up.nama AS nama_pelanggan
          FROM Pemesanan p
          LEFT JOIN Admin a ON p.id_admin = a.id_admin
          LEFT JOIN Users ua ON a.id_user = ua.id_user
          LEFT JOIN Pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
          LEFT JOIN Users up ON pl.id_user = up.id_user
          ORDER BY p.tanggal_pemesanan DESC";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Query gagal: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pemesanan - PharmaTrack</title>

    <link rel="stylesheet" href="../../assets/css/pemesanan.css">
</head>
<body>

    <div class="dashboard-container">

        <aside class="sidebar">
            <div class="sidebar-logo">
                <img src="../../assets/images/logo.png" alt="Logo PharmaTrack">
                <span>PharmaTrack</span>
            </div>

            <p class="menu-title">MENU UTAMA</p>

            <nav>
                <a href="../dashboard.php"><span>▦</span> Dashboard</a>
                <a href="../obat/data_obat.php"><span>💊</span> Data Obat</a>
                <a href="../kategori/data_kategori.php"><span>▤</span> Kategori Obat</a>
                <a href="../supplier/data_supplier.php"><span>♧</span> Data Supplier</a>
                <a href="../pembelian/data_pembelian.php"><span>🛒</span> Pembelian Stok Obat</a>
                <a href="../batch/data_batch.php"><span>▣</span> Batch Obat</a>
                <a href="data_pemesanan.php" class="active"><span>▤</span> Data Pemesanan</a>
                <a href="../pengeluaran/data_pengeluaran.php"><span>↗</span> Pengeluaran Stok</a>
                <a href="../../pelanggan/data_pelanggan.php"><span>♙</span> Data Pelanggan</a>
                <a href="../kelola_admin.php"><span>♙</span> Kelola Admin</a>
            </nav>

        </aside>

        <main class="main-content">

            <div class="pemesanan-container">

                <div class="page-header">
                    <div>
                        <p class="breadcrumb">Dashboard / Pemesanan</p>
                        <h1>Data Pemesanan</h1>
                        <p class="subtitle">Kelola dan pantau seluruh pemesanan pelanggan PharmaTrack.</p>
                    </div>

                    <div class="header-label">
                        Manajemen Pemesanan
                    </div>
                </div>

                <div class="pemesanan-content">

                    <div class="content-header">
                        <div>
                            <h2>Daftar Pemesanan</h2>
                            <p>Berikut merupakan daftar pemesanan pelanggan PharmaTrack.</p>
                        </div>
                    </div>

                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>ID Pemesanan</th>
                                    <th>Nama Pelanggan</th>
                                    <th>Admin</th>
                                    <th>Tanggal Pemesanan</th>
                                    <th>Total Pemesanan</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (mysqli_num_rows($result) > 0): ?>

                                    <?php $no = 1; ?>

                                    <?php while ($data = mysqli_fetch_assoc($result)): ?>

                                        <?php
                                        $status = strtolower($data["status_pemesanan"]);

                                        $status_class = "status-lain";

                                        if ($status == "menunggu") {
                                            $status_class = "status-menunggu";
                                        } elseif ($status == "diproses") {
                                            $status_class = "status-diproses";
                                        } elseif ($status == "selesai") {
                                            $status_class = "status-selesai";
                                        } elseif ($status == "dibatalkan") {
                                            $status_class = "status-dibatalkan";
                                        }
                                        ?>

                                        <tr>
                                            <td><?= $no++; ?></td>

                                            <td>
                                                <?= htmlspecialchars($data["id_pemesanan"]); ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($data["nama_pelanggan"] ?? "-"); ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($data["nama_admin"] ?? "-"); ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($data["tanggal_pemesanan"]); ?>
                                            </td>

                                            <td>
                                                Rp <?= number_format($data["total_pemesanan"], 0, ',', '.'); ?>
                                            </td>

                                            <td>
                                                <span class="status <?= $status_class; ?>">
                                                    <?= htmlspecialchars($data["status_pemesanan"]); ?>
                                                </span>
                                            </td>
                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="7" class="empty-data">
                                            Belum ada data pemesanan.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>
                        </table>
                    </div>

                </div>

            </div>

        </main>

    </div>

</body>
</html>

