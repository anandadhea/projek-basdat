<?php
session_start();
require_once __DIR__ . "/../../config/koneksi.php";

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Admin") {
    header("Location: ../login.php");
    exit;
}

$query_total = mysqli_query($conn, "SELECT COUNT(*) AS total FROM Supplier");
$total_supplier = mysqli_fetch_assoc($query_total)["total"];

$query_supplier = mysqli_query($conn, "SELECT * FROM Supplier ORDER BY nama_supplier ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Supplier</title>
    <link rel="stylesheet" href="../../assets/css/supplier.css">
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

                <a href="data_supplier.php" class="active">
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
                 <span>Dashboard</span> Tambah Supplier
            </div>

            <div class="admin-dropdown">
                <button type="button" class="admin-button">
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
                <h2>Data Supplier</h2>
                <p>informasi supplier yang bekerja sama dengan PharmaTrack</p>
                </div>

                <a href="../dashboard.php" class="btn-kembali">Kembali ke Dashboard</a>
            </div>

        <section class="dashboard-cards">

            <div class="card">
                <h3>Total Supplier</h3>
                <p><?= $total_supplier; ?></p>
            </div>

        </section>

        <section class="table-container">

            <div class="table-heading">
                <div>
                    <h2>Daftar Supplier</h2>
                    <p>Informasi supplier yang bekerja sama dengan PharmaTrack.</p>
                </div>

                <a href="tambah_supplier.php" class="btn-add">+ Tambah Supplier</a>
            </div>

            <div class="table-tools">
                <input type="text" id="searchSupplier" class="search-input" placeholder="Cari nama supplier...">
            </div>

            <table class="data-table">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Supplier</th>
                        <th>Nama Supplier</th>
                        <th>Nama Perusahaan</th>
                        <th>Nomor Telepon</th>
                        <th>Email</th>
                        <th>Alamat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($query_supplier) > 0) : ?>
                        <?php $no = 1; ?>
                        <?php while ($supplier = mysqli_fetch_assoc($query_supplier)) : ?>

                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= htmlspecialchars($supplier["id_supplier"]); ?></td>
                                <td><?= htmlspecialchars($supplier["nama_supplier"]); ?></td>
                                <td><?= htmlspecialchars($supplier["nama_perusahaan"]); ?></td>
                                <td><?= htmlspecialchars($supplier["no_telepon"]); ?></td>
                                <td><?= htmlspecialchars($supplier["email"]); ?></td>
                                <td><?= htmlspecialchars($supplier["alamat"]); ?></td>
                                <td>
                                    <a href="edit_supplier.php?id=<?= urlencode($supplier["id_supplier"]); ?>" class="btn-edit"> Edit </a>
                                    <button type="button" class="btn-delete" onclick="bukaPopupHapusSupplier('<?= htmlspecialchars($supplier["id_supplier"], ENT_QUOTES); ?>')">
                                        Hapus
                                    </button>
                                    
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else : ?>

                        <tr>
                            <td colspan="8" style="text-align: center;">Belum ada data supplier.</td>
                        </tr>

                    <?php endif; ?>  

                </tbody>

            </table>

        </section>

    <div class="popup-overlay" id="konfirmasiHapusSupplier" style="display: none;">
    <div class="popup-box">
        <div class="popup-check">!</div>
        <h2>Hapus Data Supplier?</h2>
        <p>Apakah kamu yakin ingin menghapus data supplier ini? Data yang sudah dihapus tidak dapat dikembalikan.</p>

        <div class="popup-actions">
            <button type="button" class="btn-batal" onclick="tutupPopupHapusSupplier()">
                Batal
            </button>

            <a href="#" class="btn-hapus-konfirmasi" id="btnKonfirmasiHapusSupplier">
                Ya, Hapus
            </a>
        </div>
    </div>
</div>

    </main>
    </div>

    <script>
        const searchSupplier = document.getElementById("searchSupplier");

        searchSupplier.addEventListener("keyup", function () {
            const keyword = this.value.toLowerCase();
            const rows = document.querySelectorAll(".data-table tbody tr");

            rows.forEach(function (row) {
                row.style.display = row.textContent.toLowerCase().includes(keyword) ? "" : "none";

                });
            });

    </script>
    <script src="../../assets/js/supplier.js"></script>

</body>
</html>
