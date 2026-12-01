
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

    <div class="pemesanan-container">

        <!-- HEADER -->
        <div class="page-header">
            <div>
                <p class="breadcrumb">Halaman / Data Pemesanan</p>
                <h1>Data Pemesanan</h1>
                <p class="subtitle">
                    Kelola dan pantau seluruh data pemesanan obat.
                </p>
            </div>

            <div class="header-label">
                Sistem Informasi Manajemen Apotek
            </div>
        </div>

        <!-- CONTENT -->
        <div class="pemesanan-content">

            <div class="content-header">
                <div>
                    <h2>Daftar Pemesanan</h2>
                    <p>Berikut merupakan daftar pemesanan pelanggan PharmaTrack.</p>
                </div>
            </div>

            <!-- TABLE -->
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

</body>
</html>
