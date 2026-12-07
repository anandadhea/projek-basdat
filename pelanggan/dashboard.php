<?php
session_start();
require_once __DIR__ . "/../config/koneksi.php";

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Pelanggan") {
    header("Location: ../auth/login.php");
    exit;
}

// Mengambil kategori obat
$query_kategori = mysqli_query($conn, "
    SELECT id_kategori, kategori
    FROM Kategori_Obat
    ORDER BY kategori ASC
");

// Mengambil daftar obat beserta stok
$query_obat = mysqli_query($conn, "
    SELECT
        o.id_obat,
        o.nama_obat,
        o.harga_jual,
        o.foto_obat,
        COALESCE(SUM(b.stok_tersisa), 0) AS stok
    FROM Obat o
    LEFT JOIN Detail_Pembelian dp
        ON o.id_obat = dp.id_obat
    LEFT JOIN Batch_Obat b
        ON dp.id_detail_pembelian = b.id_detail_pembelian
    GROUP BY
        o.id_obat,
        o.nama_obat,
        o.harga_jual,
        o.foto_obat
    ORDER BY o.nama_obat ASC
    LIMIT 8
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pelanggan | PharmaTrack</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>

<body class="customer-dashboard">

    <div class="dashboard-layout">

        <!-- SIDEBAR -->
        <aside class="sidebar">

            <div class="sidebar-brand">
                <img src="../assets/images/logo.png" alt="Logo PharmaTrack">
                <div>
                    <h2>PharmaTrack</h2>
                    <span>Pharmacy Store</span>
                </div>
            </div>

            <div class="sidebar-divider"></div>

            <p class="sidebar-label">MENU UTAMA</p>

            <nav class="sidebar-menu">

                <a href="dashboard.php" class="menu-item active">
                    <span class="menu-icon">🏠</span>
                    <span>Dashboard</span>
                </a>

                <a href="katalog_obat.php" class="menu-item">
                    <span class="menu-icon">💊</span>
                    <span>Katalog Obat</span>
                </a>

                <a href="keranjang.php" class="menu-item">
                    <span class="menu-icon">🛒</span>
                    <span>Keranjang</span>
                </a>

                <a href="pemesanan.php" class="menu-item">
                    <span class="menu-icon">📋</span>
                    <span>Pesanan Saya</span>
                </a>

                <a href="pembayaran.php" class="menu-item">
                    <span class="menu-icon">💳</span>
                    <span>Pembayaran</span>
                </a>

            </nav>

            <div class="sidebar-footer">
                <p>© 2026 PharmaTrack</p>
                <span>Care for Your Health ♡</span>
            </div>

        </aside>

        <!-- KONTEN UTAMA -->
        <main class="main-content">
            <div class="topbar">

                <h1>Dashboard PharmaTrack</h1>

                <div class="pelanggan-dropdown">
                    <button type="button" class="pelanggan-button">
                         <div class="pelanggan-avatar">P</div>
                            <span>Pelanggan</span>
                            <span>⌄</span>
                    </button>

                    <div class="dropdown-menu">
                        <a href="profil.php">Profil</a>
                        <a href="../auth/logout.php">Logout</a>
                    </div>
                </div>

            </div>

            <header class="welcome-greeting">
                <div>
                    <p class="topbar-label">HALO, SELAMAT DATANG DI PHARMATRACK!</p>

                </div>

            </header>

            <!-- WELCOME -->
            <section class="welcome-section">

                <div class="welcome-content">
                    <span class="welcome-label">SELAMAT DATANG DI PHARMATRACK</span>

                    <h2>Jaga Kesehatanmu,<br>
                        Mulai dari Sini!</h2>

                    <p>
                        Temukan berbagai pilihan obat yang kamu butuhkan
                        dan lakukan pemesanan dengan mudah.
                    </p>

                    <a href="katalog_obat.php" class="welcome-button">
                        Jelajahi Katalog Obat →
                    </a>
                </div>

                <div class="welcome-decoration">💊</div>

            </section>

            <!-- PENCARIAN -->
            <section class="search-section">

                <div class="section-heading">
                    <div>
                        <span class="section-subtitle">TEMUKAN KEBUTUHANMU</span>
                        <h2>Cari Obat</h2>
                    </div>
                </div>

                <form action="katalog_obat.php" method="GET" class="search-form">
                    <span>🔎</span>

                    <input
                        type="text"
                        name="keyword"
                        placeholder="Cari nama obat yang kamu butuhkan..."
                    >

                    <button type="submit">Cari Obat</button>
                </form>

            </section>

            <!-- KATEGORI -->
            <section class="category-section">

                <div class="section-heading">
                    <div>
                        <span class="section-subtitle">PILIH SESUAI KEBUTUHAN</span>
                        <h2>Kategori Obat</h2>
                    </div>

                    <a href="katalog_obat.php" class="see-all">
                        Lihat Semua →
                    </a>
                </div>

                <div class="category-list">

                    <a href="katalog_obat.php" class="category-card">
                        <span class="category-icon">💊</span>
                        <span>Semua Obat</span>
                    </a>

                    <?php while ($kategori = mysqli_fetch_assoc($query_kategori)) : ?>

                        <a
                            href="katalog_obat.php?kategori=<?= urlencode($kategori["id_kategori"]); ?>"
                            class="category-card"
                        >
                            <span class="category-icon">🩺</span>
                            <span><?= htmlspecialchars($kategori["kategori"]); ?></span>
                        </a>

                    <?php endwhile; ?>

                </div>

            </section>

            <!-- DAFTAR OBAT -->
            <section class="product-section">

                <div class="section-heading">
                    <div>
                        <span class="section-subtitle">PILIHAN UNTUKMU</span>
                        <h2>Daftar Obat</h2>
                    </div>

                    <a href="katalog_obat.php" class="see-all">
                        Lihat Semua →
                    </a>
                </div>

                <div class="product-list">

                    <?php if (mysqli_num_rows($query_obat) > 0) : ?>

                        <?php while ($obat = mysqli_fetch_assoc($query_obat)) : ?>

                            <article class="product-card">

                                <div class="product-image">

                                    <?php if (!empty($obat["foto_obat"])) : ?>

                                        <img
                                            src="../assets/images/obat/<?= htmlspecialchars($obat["foto_obat"]); ?>"
                                            alt="<?= htmlspecialchars($obat["nama_obat"]); ?>"
                                        >

                                    <?php else : ?>

                                        <img
                                            src="../assets/images/logo.png"
                                            alt="Foto obat tidak tersedia"
                                        >

                                    <?php endif; ?>

                                </div>

                                <div class="product-info">

                                    <h3>
                                        <?= htmlspecialchars($obat["nama_obat"]); ?>
                                    </h3>

                                    <p class="product-price">
                                        Rp<?= number_format($obat["harga_jual"], 0, ",", "."); ?>
                                    </p>

                                    <p class="product-stock">
                                        Stok: <?= number_format($obat["stok"]); ?>
                                    </p>

                                </div>

                            </article>

                        <?php endwhile; ?>

                    <?php else : ?>

                        <div class="empty-product">
                            <span>💊</span>
                            <p>Belum ada obat yang tersedia.</p>
                        </div>

                    <?php endif; ?>

                </div>

            </section>

            <footer class="main-footer">
                <p>&copy; 2026 PharmaTrack. All Rights Reserved.</p>
            </footer>

        </main>

    </div>
    <script src="../assets/js/dashboard.js"></script>

</body>
</html>

