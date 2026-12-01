<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pelanggan</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">

</head>
<body class="customer-dashboard">
    
    <header class="navbar">
        <div class="navbar-logo">
            <img src="../assets/images/logo.png" alt="Logo PharmaTrack">
        </div>

        <nav>
            <a href="dashboard.php">Beranda</a>
            <a href="obat/data_obat.php">Katalog Obat</a>
            <a href="keranjang.php">Keranjang</a>
            <a href="pemesanan.php">Pesanan Saya</a>
        </nav>

        <div class="navbar-profil">
            <a href="profil.php">Profil Saya</a>
            <a href="../auth/logout.php">Logout</a>
        </div>
    </header>

    <main>
        <section class="welcome-section">
            <h1>Selamat Datang di PharmaTrack!</h1>
            <p>Temukan berbagai pilihan obat yang kamu butuhkan
                dan lakukan pemesanan dengan mudah!
            </p>

            <a href="obat/index.php">Lihat Katalog Obat</a>
        </section>

        <section class="search section">
            <h2>Cari Obat</h2>

            <form action="obat/index.php" method="POST">
                <input type="text" name="keyword" placeholder="Cari nama obat..">
                <button type="submit">Cari</button>
            </form>
        </section>

        <section class="category-obat">
            <h2>Kategori Obat</h2>

            <div class="category-list">
                <a href="obat/index.php">Semua Obat</a>
            </div>
        </section>

        <section class="product-section">
            <h2>Daftar Obat</h2>

            <div class="product-list">
                <p>Daftar obat akan ditampilkan diisni.</p>
            </div>
        </section>

    </main>

    <footer>
        <p>&copy; 2026 PharmaTrack. All Rights Reserved.</p>
    </footer>
</body>
</html>