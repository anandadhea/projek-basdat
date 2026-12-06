
<?php
session_start();

$tampil_form = isset($_GET['tambah']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembelian Stok Obat | PharmaTrack</title>
    <link rel="stylesheet" href="../../assets/css/pembelian_stokObat.css">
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
            <a href="../obat/index.php">Data Obat</a>
            <a href="../kategori/index.php">Kategori Obat</a>
            <a href="../supplier/index.php">Data Supplier</a>
            <a href="pembelian_stokObat.php" class="active">Pembelian Stok Obat</a>
            <a href="../batch/batch_obat.php">Batch Obat</a>
            <a href="../pemesanan/index.php">Data Pemesanan</a>
            <a href="../pengeluaran/index.php">Pengeluaran Stok</a>
            <a href="../pelanggan/index.php">Data Pelanggan</a>
        </nav>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="header">
            <h1>Pembelian Stok Obat</h1>
            <p>Kelola dan catat pembelian stok obat dari supplier.</p>
        </header>

        <?php if (!$tampil_form) { ?>

        <section class="content">

            <div class="content-header">
                <h2>Data Pembelian</h2>

                <a href="?tambah=1" class="btn-tambah">
                    + Tambah Pembelian
                </a>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>ID Pembelian</th>
                            <th>Supplier</th>
                            <th>Tanggal Pembelian</th>
                            <th>Total Pembelian</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr>
                            <td colspan="7" class="empty-data">
                                Belum ada data pembelian.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </section>

        <?php } else { ?>

        <section class="form-container">

            <h2>Tambah Pembelian</h2>

            <p class="form-description">
                Masukkan informasi pembelian stok obat.
            </p>

            <form method="POST" action="">

                <div class="form-grid">

                    <div class="form-group">
                        <label>ID Pembelian</label>
                        <input type="text"
                               name="id_pembelian"
                               placeholder="Contoh: PB001"
                               required>
                    </div>

                    <div class="form-group">
                        <label>Supplier</label>
                        <select name="id_supplier" required>
                            <option value="">Pilih Supplier</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Tanggal Pembelian</label>
                        <input type="date"
                               name="tanggal_pembelian"
                               required>
                    </div>

                    <div class="form-group">
                        <label>Status Pembelian</label>
                        <select name="status_pembelian" required>
                            <option value="">Pilih Status</option>
                            <option value="Menunggu">Menunggu</option>
                            <option value="Diproses">Diproses</option>
                            <option value="Selesai">Selesai</option>
                            <option value="Dibatalkan">Dibatalkan</option>
                        </select>
                    </div>

                </div>

                <hr>

                <h2>Detail Obat</h2>

                <div class="detail-obat-item">

                    <div class="form-grid">

                        <div class="form-group">
                            <label>Nama Obat</label>
                            <select name="id_obat[]" required>
                                <option value="">Pilih Obat</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Jumlah Beli</label>
                            <input type="number"
                                   name="jumlah_beli[]"
                                   min="1"
                                   placeholder="Masukkan jumlah"
                                   required>
                        </div>

                        <div class="form-group">
                            <label>Harga Beli</label>
                            <input type="number"
                                   name="harga_beli[]"
                                   min="0"
                                   placeholder="Masukkan harga beli"
                                   required>
                        </div>

                    </div>

                </div>

            </form>

        </section>

        <?php } ?>

    </main>

</div>

</body>
</html>
