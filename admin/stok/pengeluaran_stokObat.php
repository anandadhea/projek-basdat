
<?php
session_start();

$tampil_form = isset($_GET['tambah']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pengeluaran Stok | PharmaTrack</title>

    <link rel="stylesheet" href="../../css/pengeluaran_stokObat.css">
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
            <a href="../batch/index.php">Batch Obat</a>
            <a href="../pemesanan/data_pemesanan.php">Data Pemesanan</a>
            <a href="pengeluaran_stok.php" class="active">Pengeluaran Stok</a>
            <a href="../pelanggan/index.php">Data Pelanggan</a>
        </nav>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="header">
            <h1>Pengeluaran Stok</h1>
            <p>Kelola dan catat pengeluaran stok obat.</p>
        </header>

        <?php if (!$tampil_form) { ?>

        <!-- HALAMAN DATA PENGELUARAN -->

        <section class="content">

            <div class="content-header">

                <h2>Data Pengeluaran</h2>

                <a href="?tambah=1" class="btn-tambah">
                    + Tambah Pengeluaran
                </a>

            </div>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>ID Pengeluaran</th>
                            <th>ID Admin</th>
                            <th>Jenis Pengeluaran</th>
                            <th>Alasan</th>
                            <th>Tanggal Pengeluaran</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr>
                            <td colspan="7" class="empty-data">
                                Belum ada data pengeluaran.
                            </td>
                        </tr>
                    </tbody>

                </table>

            </div>

        </section>

        <?php } else { ?>

        <!-- FORM TAMBAH PENGELUARAN -->

        <section class="form-container">

            <h2>Tambah Pengeluaran</h2>

            <p class="form-description">
                Masukkan informasi pengeluaran stok obat.
            </p>

            <form method="POST" action="">

                <div class="form-grid">

                    <div class="form-group">
                        <label>ID Pengeluaran</label>

                        <input type="text"
                               name="id_pengeluaran"
                               placeholder="Contoh: PK001"
                               required>
                    </div>

                    <div class="form-group">
                        <label>ID Admin</label>

                        <input type="text"
                               name="id_admin"
                               placeholder="Masukkan ID Admin"
                               required>
                    </div>

                    <div class="form-group">
                        <label>Jenis Pengeluaran</label>

                        <select name="jenis_pengeluaran" required>
                            <option value="">Pilih Jenis Pengeluaran</option>
                            <option value="Obat Rusak">Obat Rusak</option>
                            <option value="Obat Kedaluwarsa">Obat Kedaluwarsa</option>
                            <option value="Retur">Retur</option>
                            <option value="Pemakaian">Pemakaian</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Tanggal Pengeluaran</label>

                        <input type="date"
                               name="tanggal_pengeluaran"
                               required>
                    </div>

                </div>

                <div class="form-group alasan-group">
                    <label>Alasan Pengeluaran</label>

                    <textarea name="alasan"
                              rows="4"
                              placeholder="Masukkan alasan pengeluaran stok..."
                              required></textarea>
                </div>

                <div class="form-button">

                    <a href="pengeluaran_stok.php" class="btn-kembali">
                        Kembali
                    </a>

                    <button type="submit" name="simpan">
                        Simpan Pengeluaran
                    </button>

                </div>

            </form>

        </section>

        <?php } ?>

    </main>

</div>

</body>
</html>