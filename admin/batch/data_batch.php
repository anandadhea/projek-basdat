
<?php
session_start();

$tampil_form = isset($_GET['tambah']);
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

        <div class="logo">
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

       <div class="page-content">
            <div class="page-header">
                <div>
                <h2>Data Batch Obat</h2>
                <p>informasi data batch obat PharmaTrack</p>
                </div>

                <a href="../dashboard.php" class="btn-kembali">Kembali ke Dashboard</a>
            </div>

        <?php if (!$tampil_form) { ?>

        <!-- DATA BATCH OBAT -->

        <section class="content">

            <div class="content-header">

                <h2>Data Batch Obat</h2>

                <a href="?tambah=1" class="btn-tambah">
                    + Tambah Batch
                </a>

            </div>

            <div class="table-container">

                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>ID Batch</th>
                            <th>ID Detail Pembelian</th>
                            <th>Tanggal Kedaluwarsa</th>
                            <th>Jumlah Awal</th>
                            <th>Stok Tersisa</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr>
                            <td colspan="7" class="empty-data">
                                Belum ada data batch obat.
                            </td>
                        </tr>
                    </tbody>

                </table>

            </div>

        </section>

        <?php } else { ?>

        <!-- FORM TAMBAH BATCH -->

        <section class="form-container">

            <h2>Tambah Batch Obat</h2>

            <p class="form-description">
                Masukkan informasi batch obat yang berasal dari pembelian.
            </p>

            <form method="POST" action="">

                <div class="form-grid">

                    <div class="form-group">
                        <label>ID Batch</label>

                        <input type="text"
                               name="id_batch"
                               placeholder="Contoh: B001"
                               required>
                    </div>

                    <div class="form-group">
                        <label>ID Detail Pembelian</label>

                        <select name="id_detail_pembelian" required>
                            <option value="">Pilih Detail Pembelian</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Tanggal Kedaluwarsa</label>

                        <input type="date"
                               name="tanggal_kadaluarsa"
                               required>
                    </div>

                    <div class="form-group">
                        <label>Jumlah Awal</label>

                        <input type="number"
                               name="jumlah_awal"
                               min="1"
                               placeholder="Masukkan jumlah awal"
                               required>
                    </div>

                    <div class="form-group">
                        <label>Stok Tersisa</label>

                        <input type="number"
                               name="stok_tersisa"
                               min="0"
                               placeholder="Masukkan stok tersisa"
                               required>
                    </div>

                </div>

                <div class="form-button">

                    <a href="batch_obat.php" class="btn-kembali">
                        Kembali
                    </a>

                    <button type="submit" name="simpan">
                        Simpan Batch
                    </button>

                </div>

            </form>

        </section>

        <?php } ?>

    </main>

</div>

</body>
</html>