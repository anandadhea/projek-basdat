
<?php
session_start();

$tampil_form = isset($_GET['tambah']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Pengeluaran | PharmaTrack</title>

    <link rel="stylesheet" href="../../assets/css/detail_pengeluaran.css">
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
            <a href="../dashboard/index.php">Dashboard</a>
            <a href="../obat/data_obat.php">Data Obat</a>
            <a href="../kategori/data_kategori.php">Kategori Obat</a>
            <a href="../supplier/data_supplier.php">Data Supplier</a>
            <a href="pembelian_stokObat.php">Pembelian Stok Obat</a>
            <a href="batch_obat.php">Batch Obat</a>
            <a href="detail_pengeluaran.php" class="active">Detail Pengeluaran</a>
            <a href="pengeluaran_stokObat.php">Pengeluaran Stok</a>
            <a href="../pemesanan/data_pemesanan.php">Data Pemesanan</a>
            <a href="../pelanggan/index.php">Data Pelanggan</a>
        </nav>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="header">
            <h1>Detail Pengeluaran</h1>
            <p>Kelola detail obat dan jumlah stok yang dikeluarkan.</p>
        </header>

        <?php if (!$tampil_form) { ?>

        <!-- DATA DETAIL PENGELUARAN -->

        <section class="content">

            <div class="content-header">

                <h2>Data Detail Pengeluaran</h2>

                <a href="?tambah=1" class="btn-tambah">
                    + Tambah Detail
                </a>

            </div>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>ID Detail Pengeluaran</th>
                            <th>ID Pengeluaran</th>
                            <th>ID Batch</th>
                            <th>Jumlah Keluar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr>
                            <td colspan="6" class="empty-data">
                                Belum ada data detail pengeluaran.
                            </td>
                        </tr>
                    </tbody>

                </table>

            </div>

        </section>

        <?php } else { ?>

        <!-- FORM TAMBAH DETAIL PENGELUARAN -->

        <section class="form-container">

            <h2>Tambah Detail Pengeluaran</h2>

            <p class="form-description">
                Masukkan informasi detail obat yang dikeluarkan.
            </p>

            <form method="POST" action="">

                <div class="form-grid">

                    <div class="form-group">
                        <label>ID Detail Pengeluaran</label>

                        <input type="text"
                               name="id_detail_pengeluaran"
                               placeholder="Contoh: DPK001"
                               required>
                    </div>

                    <div class="form-group">
                        <label>ID Pengeluaran</label>

                        <select name="id_pengeluaran" required>
                            <option value="">Pilih ID Pengeluaran</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>ID Batch</label>

                        <select name="id_batch" required>
                            <option value="">Pilih ID Batch</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Jumlah Keluar</label>

                        <input type="number"
                               name="jumlah_keluar"
                               min="1"
                               placeholder="Masukkan jumlah obat"
                               required>
                    </div>

                </div>

                <div class="form-button">

                    <a href="detail_pengeluaran.php" class="btn-kembali">
                        Kembali
                    </a>

                    <button type="submit" name="simpan">
                        Simpan Detail
                    </button>

                </div>

            </form>

        </section>

        <?php } ?>

    </main>

</div>

</body>
</html>