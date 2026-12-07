<?php
session_start();
require_once __DIR__ . "/../../config/koneksi.php";

// Memastikan hanya admin yang dapat mengakses
if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Admin") {
    header("Location: ../../auth/login.php");
    exit;
}

// Mengambil data batch obat
$query_batch = mysqli_query($conn, "
    SELECT
        b.id_batch,
        b.id_detail_pembelian,
        b.tanggal_kedatangan,
        b.tanggal_kadaluarsa,
        b.jumlah_awal,
        b.stok_tersisa,
        o.nama_obat
    FROM Batch_Obat b
    JOIN Detail_Pembelian dp
        ON b.id_detail_pembelian = dp.id_detail_pembelian
    JOIN Obat o
        ON dp.id_obat = o.id_obat
    ORDER BY b.id_batch DESC
");

if (!$query_batch) {
    die("Gagal mengambil data batch: " . mysqli_error($conn));
}

// Menentukan status kedaluwarsa
function statusKadaluarsa(string $tanggal): string {

    $hari_ini = date("Y-m-d");

    if ($tanggal < $hari_ini) {
        return "Kedaluwarsa";
    }

    $selisih = (strtotime($tanggal) - strtotime($hari_ini)) / 86400;

    if ($selisih <= 30) {
        return "Segera Kedaluwarsa";
    }

    return "Aman";
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Batch Obat | PharmaTrack</title>

    <link rel="stylesheet" href="../../assets/css/batch_obat.css">
</head>

<body>

<div class="container">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="sidebar-logo">
            <img src="../../assets/images/logo.png" alt="Logo PharmaTrack">
            <h2>PharmaTrack</h2>
        </div>

        <p class="menu-title">MENU UTAMA</p>

        <nav>

            <a href="../dashboard.php">
                <span>▦</span> Dashboard
            </a>

            <a href="../obat/data_obat.php">
                <span>💊</span> Data Obat
            </a>

            <a href="../kategori/data_kategori.php">
                <span>▤</span> Kategori Obat
            </a>

            <a href="../supplier/data_supplier.php">
                <span>♧</span> Data Supplier
            </a>

            <a href="../pembelian/data_pembelian.php">
                <span>🛒</span> Pembelian Stok Obat
            </a>

            <a href="data_batch.php" class="active">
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

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <div class="topbar">

            <div class="breadcrumb">
                <span>Dashboard</span> Batch Obat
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

        <!-- PAGE CONTENT -->
        <div class="page-content">

            <div class="page-header">

                <div>
                    <h2>Data Batch Obat</h2>
                    <p>
                        Informasi persediaan obat berdasarkan batch dan tanggal kedaluwarsa.
                    </p>
                </div>

                <a href="../dashboard.php" class="btn-kembali">
                    Kembali ke Dashboard
                </a>

            </div>

            <!-- DATA BATCH OBAT -->
            <section class="content">

                <div class="content-header">

                    <h2>Daftar Batch Obat</h2>

                </div>

                <div class="table-container">

                    <table>

                        <thead>
                            <tr>
                                <th>No</th>
                                <th>ID Batch</th>
                                <th>Nama Obat</th>
                                <th>ID Detail Pembelian</th>
                                <th>Tanggal Kedatangan</th>
                                <th>Tanggal Kedaluwarsa</th>
                                <th>Jumlah Awal</th>
                                <th>Stok Tersisa</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (mysqli_num_rows($query_batch) > 0) : ?>

                                <?php
                                $no = 1;

                                while ($batch = mysqli_fetch_assoc($query_batch)) :

                                    $status = statusKadaluarsa(
                                        $batch["tanggal_kadaluarsa"]
                                    );

                                ?>

                                    <tr>

                                        <td><?= $no++; ?></td>

                                        <td>
                                            <?= htmlspecialchars($batch["id_batch"]); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($batch["nama_obat"]); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($batch["id_detail_pembelian"]); ?>
                                        </td>

                                        <td>
                                            <?= date(
                                                "d-m-Y",
                                                strtotime($batch["tanggal_kedatangan"])
                                            ); ?>
                                        </td>

                                        <td>
                                            <?= date(
                                                "d-m-Y",
                                                strtotime($batch["tanggal_kadaluarsa"])
                                            ); ?>
                                        </td>

                                        <td>
                                            <?= number_format($batch["jumlah_awal"], 0, ',', '.'); ?>
                                        </td>

                                        <td>
                                            <?= number_format($batch["stok_tersisa"], 0, ',', '.'); ?>
                                        </td>

                                        <td>

                                            <?php if ($status == "Aman") : ?>

                                                <span class="status aman">
                                                    Aman
                                                </span>

                                            <?php elseif ($status == "Segera Kedaluwarsa") : ?>

                                                <span class="status segera">
                                                    Segera Kedaluwarsa
                                                </span>

                                            <?php else : ?>

                                                <span class="status kedaluwarsa">
                                                    Kedaluwarsa
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else : ?>

                                <tr>
                                    <td colspan="9" class="empty-data">
                                        Belum ada data batch obat.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </div>

    </main>

</div>

</body>
</html>
