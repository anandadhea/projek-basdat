<?php
session_start();
require_once __DIR__ . "/../config/koneksi.php";

if (!isset($_SESSION["id_user"])) {
    header("Location: login.php");
}

if ($_SESSION["role"] != "Admin") {
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - PharmaTrack</title>

    <link rel="stylesheet" href="../assets/css/style.css">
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

                <a href="obat/index.php">
                    <span>💊</span> Data Obat
                </a>

                <a href="kategori/index.php">
                    <span>▤</span> Kategori Obat
                </a>

                <a href="supplier/index.php">
                    <span>♧</span> Data Supplier
                </a>

                <a href="pembelian/index.php">
                    <span>🛒</span> Pembelian Stok Obat
                </a>

                <a href="batch/index.php">
                    <span>▣</span> Batch Obat
                </a>

                <a href="pemesanan/index.php">
                    <span>▤</span> Data Pemesanan
                </a>

                <a href="pengeluaran/index.php">
                    <span>↗</span> Pengeluaran Stok
                </a>

                <a href="pelanggan/index.php">
                    <span>♙</span> Data Pelanggan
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
                        <p>-</p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-icon icon-pesanan">🛒</div>
                    <div class="card-info">
                        <h3>Pesanan Masuk</h3>
                        <p>-</p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-icon icon-expired">⚠</div>
                    <div class="card-info">
                        <h3>Obat Mendekati Kadaluwarsa</h3>
                        <p>-</p>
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

    </main>
    
</body>
</html>
