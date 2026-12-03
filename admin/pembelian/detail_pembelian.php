
<?php
session_start();
require_once __DIR__ . "/../../config/koneksi.php";

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Admin") {
    header("Location: ../../auth/login.php");
    exit;
}

if (!isset($_GET["id"]) || trim($_GET["id"]) == "") {
    header("Location: data_pembelian.php");
    exit;
}

$id_pembelian = trim($_GET["id"]);

$query_pembelian = mysqli_prepare($conn, "SELECT p.id_pembelian, p.tanggal_pembelian, p.status_pembelian, s.nama_supplier, s.nama_perusahaan, u.nama 
    AS nama_admin FROM PembelianStok_Obat p
    JOIN Supplier s ON p.id_supplier = s.id_supplier
    JOIN Admin a ON p.id_admin = a.id_admin
    JOIN Users u ON a.id_user = u.id_user
    WHERE p.id_pembelian = ?
");

mysqli_stmt_bind_param($query_pembelian, "s", $id_pembelian);
mysqli_stmt_execute($query_pembelian);

$result_pembelian = mysqli_stmt_get_result($query_pembelian);
$pembelian = mysqli_fetch_assoc($result_pembelian);

mysqli_stmt_close($query_pembelian);

if (!$pembelian) {
    header("Location: data_pembelian.php");
    exit;
}

$query_detail = mysqli_prepare($conn, "
    SELECT d.id_detail_pembelian, d.id_obat, o.nama_obat, d.jumlah_beli, d.harga_beli
    FROM Detail_Pembelian d JOIN Obat o
    ON d.id_obat = o.id_obat WHERE d.id_pembelian = ?
");

mysqli_stmt_bind_param($query_detail, "s", $id_pembelian);
mysqli_stmt_execute($query_detail);

$result_detail = mysqli_stmt_get_result($query_detail);

$total_pembelian = 0;

while ($detail = mysqli_fetch_assoc($result_detail)) {
    $detail_pembelian[] = $detail;
    $total_pembelian += $detail["jumlah_beli"] * $detail["harga_beli"];
}

mysqli_stmt_close($query_detail);
$detail_pembelian = $detail_pembelian ?? [];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pembelian - PharmaTrack</title>
    <link rel="stylesheet" href="../../assets/css/form_pembelian.css">
</head>

<body class="admin-dashboard">

    <div class="dashboard-container">

        <aside class="sidebar">
            <div class="sidebar-logo">
                <img src="../../assets/images/logo.png" alt="Logo PharmaTrack">
                <span>PharmaTrack</span>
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

                <a href="data_pembelian.php" class="active">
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
                    <span>Dashboard</span> Detail Pembelian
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
                        <h2>Detail Pembelian Stok Obat</h2>
                        <p>Informasi lengkap transaksi pembelian stok obat.</p>
                    </div>

                    <a href="data_pembelian.php" class="btn-kembali">
                        Kembali ke Data Pembelian
                    </a>
                </div>

                <div class="form-container">

                    <div class="detail-section">
                        <h3>Informasi Pembelian</h3>

                        <div class="detail-grid">
                            <div class="detail-group">
                                <label>ID Pembelian</label>
                                <p><?= htmlspecialchars($pembelian["id_pembelian"]); ?></p>
                            </div>

                            <div class="detail-group">
                                <label>Tanggal Pembelian</label>
                                <p><?= date("d-m-Y", strtotime($pembelian["tanggal_pembelian"])); ?></p>
                            </div>

                            <div class="detail-group">
                                <label>Nama Supplier</label>
                                <p><?= htmlspecialchars($pembelian["nama_supplier"]); ?></p>
                            </div>

                            <div class="detail-group">
                                <label>Nama Perusahaan</label>
                                <p><?= htmlspecialchars($pembelian["nama_perusahaan"]); ?></p>
                            </div>

                            <div class="detail-group">
                                <label>Admin yang Menangani</label>
                                <p><?= htmlspecialchars($pembelian["nama_admin"]); ?></p>
                            </div>

                            <div class="detail-group">
                                <label>Status Pembelian</label>
                                <p>
                                    <span class="status-badge">
                                        <?= htmlspecialchars($pembelian["status_pembelian"]); ?>
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="detail-section">
                        <h3>Rincian Obat yang Dibeli</h3>

                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>ID Obat</th>
                                        <th>Nama Obat</th>
                                        <th>Jumlah Beli</th>
                                        <th>Harga Beli</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php if (count($detail_pembelian) > 0) : ?>

                                        <?php $no = 1; ?>

                                        <?php foreach ($detail_pembelian as $detail) : ?>
                                            <tr>
                                                <td><?= $no++; ?></td>

                                                <td>
                                                    <?= htmlspecialchars($detail["id_obat"]); ?>
                                                </td>

                                                <td>
                                                    <?= htmlspecialchars($detail["nama_obat"]); ?>
                                                </td>

                                                <td>
                                                    <?= number_format($detail["jumlah_beli"], 0, ",", "."); ?>
                                                </td>

                                                <td>
                                                    Rp<?= number_format($detail["harga_beli"], 0, ",", "."); ?>
                                                </td>

                                                <td>
                                                    Rp<?= number_format($detail["jumlah_beli"] * $detail["harga_beli"], 0, ",", "."); ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>

                                        <tr class="total-row">
                                            <td colspan="5">Total Pembelian</td>
                                            <td>
                                                Rp<?= number_format($total_pembelian, 0, ",", "."); ?>
                                            </td>
                                        </tr>

                                    <?php else : ?>
                                        <tr>
                                            <td colspan="6" class="empty-data">
                                                Belum ada rincian obat pada pembelian ini.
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

</body>
</html>
