<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-logo">
            <img src="../assets/images/logo.png" alt="Logo PharmaTrack">
        </div>

        <p class="Menu-tittle">Menu Utama</p>

        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="obat/index.php">Data Obat</a>
            <a href="kategori/index.php">Kategori Obat</a>
            <a href="supplier/index.php">Data Supplier</a>
            <a href="pembelian/index.php">Pembelian Stok Obat</a>
            <a href="batch/index.php">Batch Obat</a>
            <a href="pemesanan/index.php">Data Pemesanan</a>
            <a href="pengeluaran/index.php">Pengeluaran Stok</a>
            <a href="pelanggan/index.php">Data Pelanggan</a>
        </nav>

        <div class="topbar">
    <div class="admin-dropdown">
        <button type="button" class="admin-button">
            <span>Admin</span>
            <span>⌄</span>
        </button>

        <div class="dropdown-menu">
            <a href="profil.php">Profil Admin</a>
            <a href="../auth/logout.php">Logout</a>
        </div>
    </div>
</div>

    </aside>

    <main class="main-content">
        <header class="dashboard-header">
            <h1>Dashboard</h1>
            <p>Selamat datang di halaman admin PharmaTrack!</p>
        </header>

        <section class="dashboard-cards">
            <div class="card">
                <h3>Total Obat</h3>
                <p>-</p>
            </div>

            <div class="card">
                <h3>Pesanan Masuk</h3>
                <p>-</p>
            </div>

            <div class="card">
                <h3>Obat Mendekati Kadaluwarsa</h3>
            </div>

        </section>

        <section class="recent-activity">
            <h2>Aktivitas Terbaru</h2>
            <p>Belum ada aktivitas yang ditampilkan.</p>
        </section>
    </main>
    
</body>
</html>