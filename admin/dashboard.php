
<?php
session_start();
require_once __DIR__ . "/../config/koneksi.php";

if (
    !isset($_SESSION["id_user"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] != "Admin"
) {
    header("Location: login.php");
    exit;
}

// Memastikan admin sudah disetujui
$cek_admin = mysqli_prepare($conn, "SELECT status_admin FROM Admin WHERE id_user = ?");

mysqli_stmt_bind_param($cek_admin, "s", $_SESSION["id_user"]);
mysqli_stmt_execute($cek_admin);

$hasil_cek = mysqli_stmt_get_result($cek_admin);
$data_admin = mysqli_fetch_assoc($hasil_cek);

if (!$data_admin || $data_admin["status_admin"] != "Disetujui") {
    session_destroy();
    header("Location: login.php");
    exit;
}

$query_menunggu = mysqli_query($conn,
    "SELECT COUNT(*) AS total
     FROM Admin
     WHERE status_admin = 'Menunggu'"
);

$data_menunggu = mysqli_fetch_assoc($query_menunggu);
$total_menunggu = $data_menunggu["total"];

$query_total_obat = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM Obat
");

$total_obat = mysqli_fetch_assoc($query_total_obat)["total"];

$query_pesanan = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM Pemesanan
");

$total_pesanan = mysqli_fetch_assoc($query_pesanan)["total"];

$query_kadaluarsa = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM Batch_Obat
    WHERE tanggal_kadaluarsa BETWEEN CURDATE()
    AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    AND stok_tersisa > 0
");

$total_kadaluarsa = mysqli_fetch_assoc($query_kadaluarsa)["total"];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - PharmaTrack</title>

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/kelola_admin.css">
</head>
<body class="admin-dashboard">

    <div class="dashboard-container">

        <!-- SIDEBAR -->
        <aside class="sidebar">

            <div class="sidebar-logo">
                <img src="../assets/images/logo.png" alt="Logo PharmaTrack">
                <span>PharmaTrack</span>
            </div>

            <p class="menu-title">MENU UTAMA</p>

            <nav class="sidebar-menu">
                <a href="dashboard.php" class="active">
                    <span>▦</span> Dashboard
                </a>

                <a href="obat/data_obat.php">
                    <span>💊</span> Data Obat
                </a>

                <a href="kategori/data_kategori.php">
                    <span>▤</span> Kategori Obat
                </a>

                <a href="supplier/data_supplier.php">
                    <span>♧</span> Data Supplier
                </a>

                <a href="pembelian/data_pembelian.php">
                    <span>🛒</span> Pembelian Stok Obat
                </a>

                <a href="batch/data_batch.php">
                    <span>▣</span> Batch Obat
                </a>

                <a href="pemesanan/data_pemesanan.php">
                    <span>▤</span> Data Pemesanan
                </a>

                <a href="pengeluaran/data_pengeluaran.php">
                    <span>↗</span> Pengeluaran Stok
                </a>

                <a href="pelanggan/data_pelanggan.php">
                    <span>♙</span> Data Pelanggan
                </a>

                <a href="kelola_admin.php">
                    <span>♙</span> Kelola Admin
            </a>
            </nav>

            <div class="sidebar-bottom">
                <a href="../auth/logout.php">
                    <span>↪</span> Logout
                </a>
            </div>

        </aside>


        <!-- KONTEN UTAMA -->
        <main class="main-content">

            <!-- TOPBAR -->
            <div class="topbar">

                <div class="breadcrumb">
                    <span>Halaman</span> / Dashboard
                </div>

                <div class="admin-dropdown">

                    <button type="button" class="admin-button">
                        <div class="admin-avatar">A</div>
                        <span>Admin</span>
                        <span>⌄</span>
                    </button>

                    <div class="dropdown-menu">
                        <a href="profil.php">Profil Admin</a>
                        <a href="../auth/logout.php">Logout</a>
                    </div>

                </div>

            </div>


            <!-- HEADER DASHBOARD -->
            <header class="dashboard-header">

                <div>
                    <h1>Dashboard</h1>
                    <p>Selamat datang di halaman admin PharmaTrack!</p>
                </div>

                <div class="header-date">
                    Sistem Informasi Manajemen Apotek
                </div>

            </header>


            <!-- STATISTIK -->
            <section class="dashboard-cards">

                <div class="card">
                    <div class="card-icon icon-obat">💊</div>
                    <div class="card-info">
                        <h3>Total Obat</h3>
                        <p><?= $total_obat; ?></p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-icon icon-pesanan">🛒</div>
                    <div class="card-info">
                        <h3>Pesanan Masuk</h3>
                        <p><?= $total_pesanan; ?></p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-icon icon-expired">⚠</div>
                    <div class="card-info">
                        <h3>Obat Mendekati Kadaluwarsa</h3>
                        <p><?= $total_kadaluarsa; ?></p>
                    </div>
                </div>

            </section>

            <!-- KELOLA ADMIN -->
            <section class="recent-activity admin-management">

                <div class="section-heading">
                    <h2>Pengelolaan Admin</h2>
                    <span>Persetujuan pendaftaran admin baru</span>
                </div>

                <div class="dashboard-cards">

                    <div class="card">
                    <div class="card-icon icon-pesanan">♙</div>

                <div class="card-info">
                    <h3>Pendaftaran Admin Menunggu</h3>
                    <p><?= $total_menunggu; ?></p>

                    <a href="kelola_admin.php" class="btn-pendaftaran">
                        Lihat Pendaftaran →
                     </a>
                </div>
            </div>

            </div>

        </section>

            


            <!-- AKTIVITAS TERBARU -->
            <section class="recent-activity">

                <div class="section-heading">
                    <h2>Aktivitas Terbaru</h2>
                    <span>Riwayat aktivitas sistem</span>
                </div>

                <div class="activity-empty">
                    <div class="empty-icon">📋</div>
                    <h3>Belum Ada Aktivitas</h3>
                    <p>Belum ada aktivitas yang ditampilkan.</p>
                </div>

            </section>

        </main>

    </div>
    
</body>
</html>
