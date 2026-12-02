<?php
session_start();
require_once __DIR__ . "/../../config/koneksi.php";

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Admin") {
    header("Location: ../login.php");
    exit;
}

$error_hapus = $_SESSION["error_hapus"] ?? "";
$success_hapus = $_SESSION["success_hapus"] ?? "";

unset($_SESSION["error_hapus"]);
unset($_SESSION["success_hapus"]);

// Mengambil seluruh data obat
$query = "SELECT * FROM Obat ORDER BY nama_obat ASC";
$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data obat: " . mysqli_error($conn));
}

// Menghitung total jenis obat
$query_total = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM Obat
");

$total_obat = mysqli_fetch_assoc($query_total)["total"];

// Menghitung total stok dari seluruh batch
$query_stok = mysqli_query($conn, "
    SELECT COALESCE(SUM(stok_tersisa), 0) AS total_stok
    FROM Batch_Obat
");

$total_stok = mysqli_fetch_assoc($query_stok)["total_stok"];

// Menghitung jumlah jenis obat yang stoknya menipis
$query_menipis = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM Obat o
    LEFT JOIN (SELECT dp.id_obat, SUM(b.stok_tersisa) AS stok FROM Batch_Obat b
        JOIN Detail_Pembelian dp ON b.id_detail_pembelian = dp.id_detail_pembelian
        GROUP BY dp.id_obat) 
        b ON o.id_obat = b.id_obat WHERE COALESCE(b.stok, 0) <= o.stok_minimum
");

$total_menipis = mysqli_fetch_assoc($query_menipis)["total"];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Obat - PharmaTrack</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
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
            <a href="../dashboard.php"><span>▦</span> Dashboard</a>
            <a href="data_obat.php" class="active"><span>💊</span> Data Obat</a>
            <a href="../kategori/data_kategori.php"><span>▤</span> Kategori Obat</a>
            <a href="../supplier/data_supplier.php"><span>♧</span> Data Supplier</a>
            <a href="../pembelian/data_pembelian.php"><span>🛒</span> Pembelian Stok Obat</a>
            <a href="../batch/data_batch.php"><span>▣</span> Batch Obat</a>
            <a href="../pemesanan/data_pemesanan.php"><span>▤</span> Data Pemesanan</a>
            <a href="../pengeluaran/data_pengeluaran.php"><span>↗</span> Pengeluaran Stok</a>
            <a href="../../pelanggan/data_pelanggan.php"><span>♙</span> Data Pelanggan</a>
            <a href="../kelola_admin.php"><span>♙</span> Kelola Admin</a>
        </nav>

        <div class="sidebar-bottom">
            <a href="../../auth/logout.php">
                <span>↪</span> Logout
            </a>
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <div class="topbar">
            <div class="breadcrumb">
                <span>Halaman</span> / Data Obat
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

        <header class="dashboard-header">
            <div>
                <h1>Data Obat</h1>
                <p>Kelola informasi dan data obat apotek.</p>
            </div>
        </header>

        <section class="dashboard-cards obat-summary">

            <div class="card">
                <div class="card-icon icon-obat">💊</div>
                <div class="card-info">
                    <h3>Total Jenis Obat</h3>
                    <p><?= $total_obat; ?></p>
                </div>
            </div>

            <div class="card">
                <div class="card-icon icon-pesanan">📦</div>
                <div class="card-info">
                    <h3>Total Stok Obat</h3>
                    <p><?= $total_stok; ?></p>
                </div>
            </div>

            <div class="card">
                <div class="card-icon icon-expired">⚠️</div>
                <div class="card-info">
                    <h3>Stok Menipis</h3>
                    <p><?= $total_menipis; ?></p>
                </div>
            </div>

        </section>

        <!-- DATA TABLE -->
        <section class="table-container">

            <div class="table-heading">
                <div>
                    <h2>Daftar Obat</h2>
                    <p>Informasi obat yang tersedia di apotek.</p>
                </div>

                <a href="tambah_obat.php" class="btn-add">
                    + Tambah Obat
                </a>
            </div>

            <div class="table-tools">
                <input
                    type="text"
                    placeholder="Cari nama obat..."
                    class="search-input"
                >

                <select class="filter-select">
                    <option value="">Semua Jenis Obat</option>
                    <option>Tablet</option>
                    <option>Kapsul</option>
                    <option>Cair</option>
                </select>
            </div>

            <div class="table-responsive">

                <table class="data-table">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Foto Obat</th>
                            <th>Nama Obat</th>
                            <th>Golongan Obat</th>
                            <th>Jenis</th>
                            <th>Harga Jual</th>
                            <th>Stok Minimum</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (mysqli_num_rows($result) > 0) : ?>

                        <?php $no = 1; ?>

                        <?php while ($obat = mysqli_fetch_assoc($result)) : ?>

                            <tr>
                                <td><?= $no++; ?></td>

                                <td>
                                    <?php if (!empty($obat["foto_obat"])) : ?>

                                        <img
                                            src="../../assets/uploads/obat/<?= htmlspecialchars($obat["foto_obat"]); ?>"
                                            alt="Foto obat"
                                            width="55"
                                            height="55"
                                            style="object-fit: cover; border-radius: 8px;"
                                        >

                                    <?php else : ?>
                                        -
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($obat["nama_obat"]); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($obat["golongan_obat"]); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($obat["jenis_obat"]); ?>
                                </td>

                                <td>
                                    Rp<?= number_format($obat["harga_jual"], 0, ",", "."); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($obat["stok_minimum"]); ?>
                                </td>

                                <td>
                                    <a
                                        href="edit_obat.php?id=<?= urlencode($obat["id_obat"]); ?>"
                                        class="btn-edit"
                                    >
                                        Edit
                                    </a>

                                    <button type="button" class="btn-delete" onclick="bukaPopupHapus('<?= htmlspecialchars($obat["id_obat"], ENT_QUOTES); ?>')">
                                        Hapus
                                    </button>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else : ?>

                        <tr>
                            <td colspan="8" style="text-align: center;">
                                Belum ada data obat.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

<div class="popup-overlay" id="konfirmasiHapus" style="display: none;">
    <div class="popup-box">
        <div class="popup-check">!</div>

        <h2>Hapus Data Obat?</h2>

        <p>Apakah kamu yakin ingin menghapus data obat ini? Data yang sudah dihapus tidak dapat dikembalikan.</p>

        <div class="popup-actions">
            <button type="button" class="btn-batal" onclick="tutupPopupHapus()">
                Batal
            </button>

            <a href="#" class="btn-hapus-konfirmasi" id="btnKonfirmasiHapus">
                Ya, Hapus
            </a>
        </div>
    </div>
</div>

<script src="../../assets/js/obat.js"></script>

</body>
</html>
