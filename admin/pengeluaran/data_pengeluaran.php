
<?php
session_start();

require_once __DIR__ . "/../../config/koneksi.php";

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Admin") {
    header("Location: ../../auth/login.php");
    exit;
}

$query_total = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM Pengeluaran_Stok
");

$total_pengeluaran = mysqli_fetch_assoc($query_total)["total"];

$query_pengeluaran = mysqli_query($conn, "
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
    ORDER BY p.tanggal_pengeluaran DESC
");

if (!$query_pengeluaran) {
    die("Gagal mengambil data pengeluaran: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pengeluaran Stok - PharmaTrack</title>
    <link rel="stylesheet" href="../../assets/css/pengeluaran.css">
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

    <main class="main-content">

        <div class="topbar">
            <div class="breadcrumb">
                <span>Dashboard</span> Pengeluaran Stok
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
                    <h2>Pengeluaran Stok</h2>
                    <p>Kelola dan pantau transaksi pengeluaran stok obat.</p>
                </div>

                <a href="../dashboard.php" class="btn-kembali">
                    Kembali ke Dashboard
                </a>
            </div>

            <div class="dashboard-cards">
                <div class="card">
                    <div class="card-info">
                        <p>Total Pengeluaran</p>
                        <h3><?= $total_pengeluaran; ?></h3>
                        <span>Seluruh transaksi pengeluaran stok</span>
                    </div>

                    <div class="card-icon">↗</div>
                </div>
            </div>

            <section class="table-container">

                <div class="table-heading">
                    <div>
                        <h3>Daftar Pengeluaran Stok</h3>
                        <p>Informasi transaksi pengeluaran stok obat.</p>
                    </div>

                    <a href="tambah_pengeluaran.php" class="btn-tambah">
                        + Tambah Pengeluaran
                    </a>
                </div>

                <div class="table-tools">
                    <input
                        type="text"
                        id="searchPengeluaran"
                        class="search-input"
                        placeholder="Cari ID pengeluaran atau jenis pengeluaran..."
                    >
                </div>

                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>ID Pengeluaran</th>
                                <th>Admin</th>
                                <th>Tanggal Pengeluaran</th>
                                <th>Jenis Pengeluaran</th>
                                <th>Alasan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (mysqli_num_rows($query_pengeluaran) > 0) : ?>
                                <?php $no = 1; ?>

                                <?php while ($pengeluaran = mysqli_fetch_assoc($query_pengeluaran)) : ?>
                                    <tr>
                                        <td><?= $no++; ?></td>

                                        <td>
                                            <?= htmlspecialchars($pengeluaran["id_pengeluaran"]); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($pengeluaran["nama_admin"]); ?>
                                        </td>

                                        <td>
                                            <?= date("d-m-Y", strtotime($pengeluaran["tanggal_pengeluaran"])); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($pengeluaran["jenis_pengeluaran"]); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($pengeluaran["alasan"]); ?>
                                        </td>

                                        <td>
                                            <a
                                                href="detail_pengeluaran.php?id=<?= urlencode($pengeluaran["id_pengeluaran"]); ?>"
                                                class="btn-detail">
                                                Detail
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>

                            <?php else : ?>
                                <tr>
                                    <td colspan="7" class="empty-data">
                                        Belum ada data pengeluaran stok.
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

<script>
const searchPengeluaran = document.getElementById("searchPengeluaran");

searchPengeluaran.addEventListener("keyup", function () {
    const keyword = this.value.toLowerCase();
    const rows = document.querySelectorAll(".data-table tbody tr");

    rows.forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().includes(keyword)
            ? ""
            : "none";
    });
});
</script>

</body>
</html>
