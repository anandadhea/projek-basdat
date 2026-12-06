
<?php
session_start();
require_once __DIR__ . "/../../config/koneksi.php";

// Mengambil data pelanggan dari database
$query = mysqli_query($conn, "
    SELECT
        u.id_user,
        u.nama,
        u.username,
        u.email,
        p.jenis_kelamin,
        p.provinsi,
        p.kabupaten,
        p.kecamatan,
        p.desa,
        p.nama_jalan
    FROM Users u
    LEFT JOIN Pelanggan p ON u.id_user = p.id_user
    WHERE u.role = 'Pelanggan'
    ORDER BY u.id_user DESC
");

if (!$query) {
    die("Query gagal: " . mysqli_error($conn));
}

$total_pelanggan = mysqli_num_rows($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pelanggan | PharmaTrack</title>

    <link rel="stylesheet" href="../../assets/css/data_pelanggan.css">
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
            <a href="../stok/pembelian_stokObat.php">Pembelian Stok Obat</a>
            <a href="../batch/batch_obat.php">Batch Obat</a>
            <a href="../pemesanan/index.php">Data Pemesanan</a>
            <a href="../stok/pengeluaran_stokObat.php">Pengeluaran Stok</a>
            <a href="index.php" class="active">Data Pelanggan</a>
        </nav>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="header">
            <h1>Data Pelanggan</h1>
            <p>Informasi seluruh pelanggan yang sudah terdaftar di PharmaTrack.</p>
        </header>

        <section class="content">

            <div class="content-header">
                <h2>Daftar Pelanggan</h2>

                <div class="total">
                    Total Pelanggan: <?php echo $total_pelanggan; ?>
                </div>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>ID User</th>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Jenis Kelamin</th>
                            <th>Alamat</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($total_pelanggan > 0) { ?>

                            <?php $no = 1; ?>

                            <?php while ($data = mysqli_fetch_assoc($query)) { ?>

                                <tr>
                                    <td><?php echo $no++; ?></td>

                                    <td>
                                        <?php echo htmlspecialchars($data['id_user']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($data['nama']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($data['username']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($data['email']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($data['jenis_kelamin'] ?? '-'); ?>
                                    </td>

                                    <td>
                                        <?php
                                        $alamat = array_filter([
                                            $data['nama_jalan'],
                                            $data['desa'],
                                            $data['kecamatan'],
                                            $data['kabupaten'],
                                            $data['provinsi']
                                        ]);

                                        echo htmlspecialchars(
                                            !empty($alamat) ? implode(', ', $alamat) : '-'
                                        );
                                        ?>
                                    </td>
                                </tr>

                            <?php } ?>

                        <?php } else { ?>

                            <tr>
                                <td colspan="7" class="empty-data">
                                    Belum ada pelanggan yang terdaftar.
                                </td>
                            </tr>

                        <?php } ?>

                    </tbody>
                </table>
            </div>

        </section>

    </main>

</div>

</body>
</html>
