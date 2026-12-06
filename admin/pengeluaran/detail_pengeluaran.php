<?php
session_start();

require_once __DIR__ . "/../../config/koneksi.php";

// CEK LOGIN ADMIN
if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Admin") {
    header("Location: ../../auth/login.php");
    exit;
}

// MENGAMBIL ID PENGELUARAN DARI URL
$id_pengeluaran = $_GET["id"] ?? "";

if ($id_pengeluaran == "") {
    header("Location: data_pengeluaran.php");
    exit;
}

// MENGAMBIL INFORMASI PENGELUARAN
$query_pengeluaran = mysqli_prepare($conn, "
    SELECT
        p.id_pengeluaran,
        p.tanggal_pengeluaran,
        p.jenis_pengeluaran,
        p.alasan,
        u.nama AS nama_admin
    FROM Pengeluaran_Stok p
    JOIN Admin a
        ON p.id_admin = a.id_admin
    JOIN Users u
        ON a.id_user = u.id_user
    WHERE p.id_pengeluaran = ?
");

mysqli_stmt_bind_param(
    $query_pengeluaran,
    "s",
    $id_pengeluaran
);

mysqli_stmt_execute($query_pengeluaran);

$hasil_pengeluaran = mysqli_stmt_get_result($query_pengeluaran);
$pengeluaran = mysqli_fetch_assoc($hasil_pengeluaran);

mysqli_stmt_close($query_pengeluaran);

// CEK DATA PENGELUARAN
if (!$pengeluaran) {
    die("Data pengeluaran tidak ditemukan.");
}

// MENGAMBIL DETAIL PENGELUARAN
$query_detail = mysqli_prepare($conn, "
    SELECT
        dp.id_detail_pengeluaran,
        dp.id_batch,
        dp.jumlah_keluar,
        o.nama_obat,
        b.tanggal_kadaluarsa
    FROM Detail_Pengeluaran dp
    JOIN Batch_Obat b
        ON dp.id_batch = b.id_batch
    JOIN Detail_Pembelian db
        ON b.id_detail_pembelian = db.id_detail_pembelian
    JOIN Obat o
        ON db.id_obat = o.id_obat
    WHERE dp.id_pengeluaran = ?
    ORDER BY dp.id_detail_pengeluaran ASC
");

mysqli_stmt_bind_param(
    $query_detail,
    "s",
    $id_pengeluaran
);

mysqli_stmt_execute($query_detail);

$hasil_detail = mysqli_stmt_get_result($query_detail);

if (!$hasil_detail) {
    die("Gagal mengambil data detail pengeluaran.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Pengeluaran | PharmaTrack</title>

    <link rel="stylesheet" href="../../assets/css/detail_pengeluaran.css">
</head>

<body class="admin-dashboard">

<div class="dashboard-container">

    <!-- SIDEBAR -->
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

            <a href="../kategori/data_kategori.php">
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

            <a href="data_pengeluaran.php" class="active">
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

        <!-- TOPBAR -->
        <div class="topbar">

            <div class="breadcrumb">
                <span>Dashboard</span> Detail Pengeluaran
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
                    <h2>Detail Pengeluaran Stok</h2>
                    <p>Informasi lengkap obat yang dikeluarkan dari persediaan.</p>
                </div>

                <a href="data_pengeluaran.php" class="btn-kembali">
                    Kembali ke Data Pengeluaran
                </a>

            </div>

            <!-- INFORMASI PENGELUARAN -->
            <div class="form-container">

                <div class="form-section">

                    <h3>Informasi Pengeluaran</h3>

                    <div class="form-grid">

                        <div class="form-group">
                            <label>ID Pengeluaran</label>

                            <input
                                type="text"
                                value="<?= htmlspecialchars($pengeluaran["id_pengeluaran"]); ?>"
                                readonly
                            >
                        </div>

                        <div class="form-group">
                            <label>Admin</label>

                            <input
                                type="text"
                                value="<?= htmlspecialchars($pengeluaran["nama_admin"]); ?>"
                                readonly
                            >
                        </div>

                        <div class="form-group">
                            <label>Tanggal Pengeluaran</label>

                            <input
                                type="text"
                                value="<?= date("d-m-Y", strtotime($pengeluaran["tanggal_pengeluaran"])); ?>"
                                readonly
                            >
                        </div>

                        <div class="form-group">
                            <label>Jenis Pengeluaran</label>

                            <input
                                type="text"
                                value="<?= htmlspecialchars($pengeluaran["jenis_pengeluaran"]); ?>"
                                readonly
                            >
                        </div>

                        <div class="form-group full-width">
                            <label>Alasan Pengeluaran</label>

                            <textarea rows="3" readonly><?= htmlspecialchars($pengeluaran["alasan"]); ?></textarea>
                        </div>

                    </div>

                </div>

                <!-- RINCIAN OBAT -->
                <div class="form-section">

                    <h3>Rincian Obat yang Dikeluarkan</h3>

                    <div class="table-responsive">

                        <table class="data-table">

                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>ID Detail</th>
                                    <th>Nama Obat</th>
                                    <th>ID Batch</th>
                                    <th>Tanggal Kedaluwarsa</th>
                                    <th>Jumlah Keluar</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (mysqli_num_rows($hasil_detail) > 0) : ?>

                                    <?php $no = 1; ?>

                                    <?php while ($detail = mysqli_fetch_assoc($hasil_detail)) : ?>

                                        <tr>

                                            <td><?= $no++; ?></td>

                                            <td>
                                                <?= htmlspecialchars($detail["id_detail_pengeluaran"]); ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($detail["nama_obat"]); ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($detail["id_batch"]); ?>
                                            </td>

                                            <td>
                                                <?= date("d-m-Y", strtotime($detail["tanggal_kadaluarsa"])); ?>
                                            </td>

                                            <td>
                                                <?= number_format($detail["jumlah_keluar"], 0, ",", "."); ?>
                                            </td>

                                        </tr>

                                    <?php endwhile; ?>

                                <?php else : ?>

                                    <tr>
                                        <td colspan="6" class="empty-data">
                                            Belum ada rincian pengeluaran.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

    </main>

</div>

<?php
mysqli_stmt_close($query_detail);
?>

</body>
</html>
