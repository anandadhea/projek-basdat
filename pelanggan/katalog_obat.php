<?php
session_start();
require_once __DIR__ . "/../config/koneksi.php";

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Pelanggan") {
    header("Location: ../auth/login.php");
    exit;
}

// Pencarian dan filter kategori
$keyword = mysqli_real_escape_string($conn, $_GET["keyword"] ?? "");
$id_kategori = mysqli_real_escape_string($conn, $_GET["kategori"] ?? "");

// Mengambil kategori obat
$query_kategori = mysqli_query($conn, "
    SELECT id_kategori, kategori
    FROM Kategori_Obat
    ORDER BY kategori ASC
");

// Kondisi pencarian
$where = "WHERE 1=1";

if ($keyword != "") {
    $where .= " AND o.nama_obat LIKE '%$keyword%'";
}

if ($id_kategori != "") {
    $where .= " AND o.id_kategori = '$id_kategori'";
}

// Mengambil daftar obat dan total stok dari batch
$query_obat = mysqli_query($conn, "
    SELECT
        o.id_obat,
        o.id_kategori,
        o.nama_obat,
        o.golongan_obat,
        o.jenis_obat,
        o.fungsi_obat,
        o.harga_jual,
        o.foto_obat,
        k.kategori,
        (
            SELECT COALESCE(SUM(b.stok_tersisa), 0)
            FROM Detail_Pembelian dp
            JOIN Batch_Obat b
                ON dp.id_detail_pembelian = b.id_detail_pembelian
            WHERE dp.id_obat = o.id_obat
        ) AS stok
    FROM Obat o
    LEFT JOIN Kategori_Obat k
        ON o.id_kategori = k.id_kategori
    $where
    ORDER BY o.nama_obat ASC
");

if (!$query_obat) {
    die("Query obat gagal: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Obat | PharmaTrack</title>
    <link rel="stylesheet" href="../assets/css/katalog.css">
</head>

<body class="catalog-page">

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
            <a href="dashboard.php" class="menu-item">
                <span class="menu-icon">🏠</span>
                <span>Beranda</span>
            </a>

            <a href="katalog_obat.php" class="menu-item active">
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
        </nav>

        <div class="sidebar-footer">
            <p>PharmaTrack</p>
            <span>Care for Your Health</span>
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- TOPBAR -->
        <div class="topbar">
            <p>Katalog Obat</p>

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

        <div class="catalog-container">

            <!-- HERO -->
            <section class="catalog-hero">
                <div class="hero-content">
                    <span class="hero-label">PHARMATRACK PHARMACY</span>
                    <h1>Temukan Obat yang<br>Anda Butuhkan</h1>
                    <p>
                        Jelajahi berbagai pilihan obat dengan mudah.
                        Temukan kebutuhan kesehatanmu di sini!
                    </p>
                </div>

                <div class="hero-decoration">💊</div>
            </section>

            <!-- JUDUL KATALOG -->
            <section class="catalog-heading">
                <div>
                    <span class="section-label">OUR COLLECTION</span>
                    <h2>Katalog Obat</h2>
                    <p>Pilih obat sesuai kebutuhanmu.</p>
                </div>

                <span class="product-count">
                    <?= mysqli_num_rows($query_obat); ?> produk ditemukan
                </span>
            </section>

            <!-- PENCARIAN -->
            <section class="catalog-tools">

                <form action="katalog_obat.php" method="GET" class="search-form">
                    <span>🔎</span>

                    <input
                        type="text"
                        name="keyword"
                        placeholder="Cari nama obat..."
                        value="<?= htmlspecialchars($keyword); ?>"
                    >

                    <?php if ($id_kategori != "") : ?>
                        <input
                            type="hidden"
                            name="kategori"
                            value="<?= htmlspecialchars($id_kategori); ?>"
                        >
                    <?php endif; ?>

                    <button type="submit">Cari</button>
                </form>

            </section>

            <!-- KATEGORI -->
            <section class="category-section">
                <h3>Kategori Obat</h3>

                <div class="category-list">

                    <a
                        href="katalog_obat.php<?= $keyword != "" ? "?keyword=" . urlencode($keyword) : ""; ?>"
                        class="category-chip <?= $id_kategori == "" ? "selected" : ""; ?>"
                    >
                        Semua Obat
                    </a>

                    <?php while ($kategori = mysqli_fetch_assoc($query_kategori)) : ?>
                        <a
                            href="katalog_obat.php?kategori=<?= urlencode($kategori["id_kategori"]); ?><?= $keyword != "" ? "&keyword=" . urlencode($keyword) : ""; ?>"
                            class="category-chip <?= $id_kategori == $kategori["id_kategori"] ? "selected" : ""; ?>"
                        >
                            <?= htmlspecialchars($kategori["kategori"]); ?>
                        </a>
                    <?php endwhile; ?>

                </div>
            </section>

            <!-- DAFTAR OBAT -->
            <section class="product-section">

                <div class="product-grid">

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

                                    <span class="product-category">
                                        <?= htmlspecialchars($obat["kategori"] ?? "Umum"); ?>
                                    </span>

                                </div>

                                <div class="product-info">

                                    <h3>
                                        <?= htmlspecialchars($obat["nama_obat"]); ?>
                                    </h3>

                                    <p class="product-type">
                                        <?= htmlspecialchars($obat["jenis_obat"]); ?>
                                    </p>

                                    <p class="product-function">
                                        <?= htmlspecialchars($obat["fungsi_obat"]); ?>
                                    </p>

                                    <div class="product-bottom">

                                        <div>
                                            <span class="price-label">Harga</span>
                                            <p class="product-price">
                                                Rp<?= number_format($obat["harga_jual"], 0, ",", "."); ?>
                                            </p>
                                        </div>

                                        <?php if ($obat["stok"] > 0) : ?>
                                            <span class="stock available">
                                                Stok <?= number_format($obat["stok"]); ?>
                                            </span>
                                        <?php else : ?>
                                            <span class="stock empty">
                                                Habis
                                            </span>
                                        <?php endif; ?>

                                    </div>

                                </div>

                            </article>

                        <?php endwhile; ?>

                    <?php else : ?>

                        <div class="empty-product">
                            <span>🔍</span>
                            <h3>Obat tidak ditemukan</h3>
                            <p>Coba gunakan kata kunci atau kategori lainnya.</p>
                            <a href="katalog_obat.php">Lihat Semua Obat</a>
                        </div>

                    <?php endif; ?>

                </div>

            </section>

        </div>

        <footer class="footer">
            <p>&copy; 2026 PharmaTrack. All Rights Reserved.</p>
            <span>Care for Your Health 💗</span>
        </footer>

    </main>

</div>

</body>
</html>