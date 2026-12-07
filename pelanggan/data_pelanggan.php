<?php
session_start();
require_once __DIR__ . "/../config/koneksi.php";

// MEMASTIKAN HANYA ADMIN YANG DAPAT MENGAKSES
if (
    !isset($_SESSION["id_user"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "Admin"
) {
    header("Location: ../admin/login.php");
    exit;
}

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

    <link rel="stylesheet" href="../assets/css/data_pelanggan.css">
</head>

<body>

<div class="container">

    <aside class="sidebar">

        <div class="sidebar-logo">
            <img src="../assets/images/logo.png" alt="Logo PharmaTrack">
            <h2>PharmaTrack</h2>
        </div>

        <p class="menu-title">MENU UTAMA</p>

        <nav>

            <a href="../admin/dashboard.php">
                <span>▦</span> Dashboard
            </a>

            <a href="../admin/obat/data_obat.php">
                <span>💊</span> Data Obat
            </a>

            <a href="../admin/kategori/data_kategori.php">
                <span>▤</span> Kategori Obat
            </a>

            <a href="../admin/supplier/data_supplier.php">
                <span>♧</span> Data Supplier
            </a>

            <a href="../admin/pembelian/data_pembelian.php">
                <span>🛒</span> Pembelian Stok Obat
            </a>

            <a href="../admin/batch/data_batch.php">
                <span>▣</span> Batch Obat
            </a>

            <a href="../admin/pemesanan/data_pemesanan.php">
                <span>▤</span> Data Pemesanan
            </a>

            <a href="../admin/pengeluaran/data_pengeluaran.php">
                <span>↗</span> Pengeluaran Stok
            </a>

            <a href="data_pelanggan.php" class="active">
                <span>♙</span> Data Pelanggan
            </a>

            <a href="../admin/kelola_admin.php">
                <span>♙</span> Kelola Admin
            </a>

        </nav>

    </aside>

    <main class="main-content">

        <!-- TOPBAR -->
        <div class="topbar">

            <div class="breadcrumb">
                <span>Dashboard</span> Data Pelanggan
            </div>

            <!-- DROPDOWN ADMIN -->
            <div class="admin-dropdown">

                <button type="button" class="admin-button">
                    <div class="admin-avatar">A</div>
                    <span>Admin</span>
                    <span>⌄</span>
                </button>

                <div class="dropdown-menu">
                    <a href="../admin/profil.php">Profil Admin</a>
                    <a href="../auth/logout.php">Logout</a>
                </div>

            </div>

        </div>


        <!-- PAGE CONTENT -->
        <div class="page-content">

            <div class="page-header">

                <div>
                    <h2>Data Pelanggan</h2>
                    <p>
                        Informasi seluruh pelanggan yang sudah terdaftar di PharmaTrack.
                    </p>
                </div>

            </div>


            <!-- CONTENT -->
            <section class="content">

                <div class="content-header">

                    <h2>Daftar Pelanggan</h2>

                    <div class="total">
                        Total Pelanggan: <?= $total_pelanggan; ?>
                    </div>

                </div>


                <!-- TABLE -->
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

                            <?php if ($total_pelanggan > 0) : ?>

                                <?php $no = 1; ?>

                                <?php while ($data = mysqli_fetch_assoc($query)) : ?>

                                    <tr>

                                        <td>
                                            <?= $no++; ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($data['id_user']); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($data['nama']); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($data['username']); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($data['email']); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($data['jenis_kelamin'] ?? '-'); ?>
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
                                                !empty($alamat)
                                                    ? implode(', ', $alamat)
                                                    : '-'
                                            );
                                            ?>
                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else : ?>

                                <tr>
                                    <td colspan="7" class="empty-data">
                                        Belum ada pelanggan yang terdaftar.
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

</body>
</html>
