
<?php
session_start();
require_once __DIR__ . "/../config/koneksi.php";

// CEK LOGIN PELANGGAN
if (
    !isset($_SESSION["id_user"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] != "Pelanggan"
) {
    header("Location: ../auth/login.php");
    exit;
}

// INISIALISASI KERANJANG
if (!isset($_SESSION["keranjang"])) {
    $_SESSION["keranjang"] = [];
}

// PROSES TAMBAH KE KERANJANG

if (isset($_POST["tambah_keranjang"])) {

    $id_obat = $_POST["id_obat"] ?? "";
    $jumlah = (int) ($_POST["jumlah"] ?? 1);

    if ($jumlah < 1) {
        $jumlah = 1;
    }

    $keyword_redirect = $_POST["keyword"] ?? "";
    $kategori_redirect = $_POST["kategori"] ?? "";

    $query_stok = mysqli_prepare($conn, "
        SELECT
            o.id_obat,
            o.nama_obat,
            o.harga_jual,
            (
                SELECT COALESCE(SUM(b.stok_tersisa), 0)
                FROM Detail_Pembelian dp
                JOIN Batch_Obat b
                    ON dp.id_detail_pembelian = b.id_detail_pembelian
                WHERE dp.id_obat = o.id_obat
            ) AS stok
        FROM Obat o
        WHERE o.id_obat = ?
    ");

    mysqli_stmt_bind_param($query_stok, "s", $id_obat);
    mysqli_stmt_execute($query_stok);

    $hasil_stok = mysqli_stmt_get_result($query_stok);
    $data_obat = mysqli_fetch_assoc($hasil_stok);

    if (!$data_obat) {

        $_SESSION["pesan_keranjang"] = "Obat tidak ditemukan.";
        $_SESSION["status_keranjang"] = "gagal";

    } elseif ($data_obat["stok"] <= 0) {

        $_SESSION["pesan_keranjang"] = "Maaf, stok obat sedang habis.";
        $_SESSION["status_keranjang"] = "gagal";

    } elseif ($jumlah > $data_obat["stok"]) {

        $_SESSION["pesan_keranjang"] = "Jumlah pembelian melebihi stok tersedia.";
        $_SESSION["status_keranjang"] = "gagal";

    } else {

        $jumlah_sekarang = $_SESSION["keranjang"][$id_obat]["jumlah"] ?? 0;
        $jumlah_baru = $jumlah_sekarang + $jumlah;

        if ($jumlah_baru > $data_obat["stok"]) {

            $_SESSION["pesan_keranjang"] =
                "Jumlah obat di keranjang melebihi stok tersedia.";

            $_SESSION["status_keranjang"] = "gagal";

        } else {

            if (isset($_SESSION["keranjang"][$id_obat])) {

                $_SESSION["keranjang"][$id_obat]["jumlah"] = $jumlah_baru;

            } else {

                $_SESSION["keranjang"][$id_obat] = [
                    "nama_obat" => $data_obat["nama_obat"],
                    "harga_jual" => $data_obat["harga_jual"],
                    "jumlah" => $jumlah
                ];
            }

            $_SESSION["pesan_keranjang"] =
                htmlspecialchars($data_obat["nama_obat"]) .
                " berhasil dimasukkan ke keranjang!";

            $_SESSION["status_keranjang"] = "berhasil";
        }
    }

    // KEMBALI KE KATALOG DENGAN FILTER YANG SAMA
    $parameter = [];

    if ($keyword_redirect !== "") {
        $parameter["keyword"] = $keyword_redirect;
    }

    if ($kategori_redirect !== "") {
        $parameter["kategori"] = $kategori_redirect;
    }

    $url = "katalog_obat.php";

    if (!empty($parameter)) {
        $url .= "?" . http_build_query($parameter);
    }

    header("Location: " . $url);
    exit;
}

// AMBIL NOTIFIKASI KERANJANG

$pesan_keranjang = $_SESSION["pesan_keranjang"] ?? "";
$status_keranjang = $_SESSION["status_keranjang"] ?? "";

unset($_SESSION["pesan_keranjang"]);
unset($_SESSION["status_keranjang"]);


// PENCARIAN DAN FILTER KATEGORI

$keyword = trim($_GET["keyword"] ?? "");
$kategori_filter = $_GET["kategori"] ?? "";

// AMBIL DATA KATEGORI
$query_kategori = mysqli_query($conn, "
    SELECT id_kategori, kategori
    FROM Kategori_Obat
    ORDER BY kategori ASC
");

// AMBIL DATA OBAT DAN STOK BATCH

$sql = "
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

    WHERE 1 = 1
";

$parameter = [];
$tipe_parameter = "";

if ($keyword !== "") {
    $sql .= " AND (
        o.nama_obat LIKE ?
        OR o.jenis_obat LIKE ?
        OR o.fungsi_obat LIKE ?
    ) ";

    $cari = "%" . $keyword . "%";

    $parameter[] = $cari;
    $parameter[] = $cari;
    $parameter[] = $cari;

    $tipe_parameter .= "sss";
}

if ($kategori_filter !== "") {
    $sql .= " AND o.id_kategori = ? ";

    $parameter[] = $kategori_filter;
    $tipe_parameter .= "s";
}

$sql .= " ORDER BY o.nama_obat ASC";

$query_obat = mysqli_prepare($conn, $sql);

if (!empty($parameter)) {
    mysqli_stmt_bind_param(
        $query_obat,
        $tipe_parameter,
        ...$parameter
    );
}

mysqli_stmt_execute($query_obat);

$hasil_obat = mysqli_stmt_get_result($query_obat);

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

    //sidebar

    <aside class="sidebar">

    <div class="sidebar-logo">
        <img src="../assets/images/logo.png" alt="Logo PharmaTrack">

        <h2>PharmaTrack</h2>
        <span>Pharmacy Store</span>
    </div>

    <div class="sidebar-divider"></div>

    <p class="sidebar-label">MENU UTAMA</p>

    <nav class="sidebar-menu">

            <a href="dashboard.php" class="menu-item">
                <span class="menu-icon">🏠</span>
                <span>Dashboard</span>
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
                <span>Pemesanan</span>
            </a>

            <a href="pembayaran.php" class="menu-item">
                <span class="menu-icon">💳</span>
                <span>Pembayaran</span>
            </a>
            
    </nav>

    <div class="sidebar-footer">
        <p>PharmaTrack</p>
        <span>Sejak 2024</span>
    </div>

</aside>


    <main class="main-content">

        <!-- TOPBAR -->

        <header class="topbar">

            <div class="topbar-title">
                <h2>Katalog Obat</h2>
                <p>Temukan obat yang kamu butuhkan</p>
            </div>

            <div class="pelanggan-dropdown">

                <div class="pelanggan-profile">

                    <div class="profile-avatar">
                        P
                    </div>

                    <div class="profile-info">
                        <strong>
                            <?= htmlspecialchars($_SESSION["nama_lengkap"] ?? "Pelanggan"); ?>
                        </strong>

                        <span>Pelanggan</span>
                    </div>

                </div>

                <div class="dropdown-menu">
                    <a href="profil.php">Profil Saya</a>
                    <a href="../auth/logout.php">Logout</a>
                </div>

            </div>

        </header>

        <section class="catalog-container">

            <!-- HERO -->

            <div class="catalog-hero">

                <div>
                    <h1>Temukan Obat yang Kamu Butuhkan</h1>

                    <p>
                        Pilih berbagai produk kesehatan yang tersedia
                        di PharmaTrack.
                    </p>
                </div>

            </div>

            <!-- JUDUL KATALOG -->

            <div class="catalog-heading">

                <div>
                    <h2>Daftar Obat</h2>
                    <p>Temukan produk sesuai kebutuhanmu</p>
                </div>

            </div>

            <!-- PENCARIAN -->

            <div class="search-section">

                <form method="GET" action="katalog_obat.php" class="search-form">

                    <input
                        type="text"
                        name="keyword"
                        placeholder="Cari nama obat..."
                        value="<?= htmlspecialchars($keyword); ?>"
                    >

                    <?php if ($kategori_filter !== "") : ?>
                        <input
                            type="hidden"
                            name="kategori"
                            value="<?= htmlspecialchars($kategori_filter); ?>"
                        >
                    <?php endif; ?>

                    <button type="submit">
                        Cari Obat
                    </button>

                </form>

            </div>

            <!-- FILTER KATEGORI -->

            <div class="category-section">

                <a
                    href="katalog_obat.php<?= $keyword !== "" ? "?keyword=" . urlencode($keyword) : ""; ?>"
                    class="category-chip <?= $kategori_filter === "" ? "active" : ""; ?>"
                >
                    Semua Obat
                </a>

                <?php while ($kategori = mysqli_fetch_assoc($query_kategori)) : ?>

                    <a
                        href="katalog_obat.php?<?= http_build_query([
                            "keyword" => $keyword,
                            "kategori" => $kategori["id_kategori"]
                        ]); ?>"
                        class="category-chip <?= $kategori_filter == $kategori["id_kategori"] ? "active" : ""; ?>"
                    >
                        <?= htmlspecialchars($kategori["kategori"]); ?>
                    </a>

                <?php endwhile; ?>

            </div>

            <!-- DAFTAR PRODUK -->

            <div class="product-section">

                <div class="product-grid">

                    <?php if (mysqli_num_rows($hasil_obat) > 0) : ?>

                        <?php while ($obat = mysqli_fetch_assoc($hasil_obat)) : ?>

                            <article class="product-card">

                                <!-- FOTO PRODUK -->

                                <a
                                    href="detail_obat.php?id=<?= urlencode($obat["id_obat"]); ?>"
                                    class="product-detail-link"
                                >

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

                                </a>

                                <!-- INFORMASI PRODUK -->

                                <div class="product-info">

                                    <h3>
                                        <a
                                            href="detail_obat.php?id=<?= urlencode($obat["id_obat"]); ?>"
                                            class="product-name-link"
                                        >
                                            <?= htmlspecialchars($obat["nama_obat"]); ?>
                                        </a>
                                    </h3>

                                    <p class="product-type">
                                        <?= htmlspecialchars($obat["jenis_obat"] ?? "-"); ?>
                                    </p>

                                    <p class="product-function">
                                        <?= htmlspecialchars($obat["fungsi_obat"] ?? "-"); ?>
                                    </p>

                                    <div class="product-bottom">

                                        <div class="product-price">
                                            Rp <?= number_format($obat["harga_jual"], 0, ",", "."); ?>
                                        </div>

                                        <div class="product-stock">
                                            Stok: <?= number_format($obat["stok"], 0, ",", "."); ?>
                                        </div>

                                    </div>

                                    <!-- TOMBOL LIHAT DETAIL -->

                                    <a
                                        href="detail_obat.php?id=<?= urlencode($obat["id_obat"]); ?>"
                                        class="btn-detail-product"
                                    >
                                        Lihat Detail Produk
                                    </a>

                                    <!-- FORM TAMBAH KERANJANG -->

                                    <form method="POST" class="add-cart-form">

                                        <input
                                            type="hidden"
                                            name="id_obat"
                                            value="<?= htmlspecialchars($obat["id_obat"]); ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="keyword"
                                            value="<?= htmlspecialchars($keyword); ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="kategori"
                                            value="<?= htmlspecialchars($kategori_filter); ?>"
                                        >

                                        <div class="quantity-control">

                                            <label>Jumlah:</label>

                                            <input
                                                type="number"
                                                name="jumlah"
                                                value="1"
                                                min="1"
                                                max="<?= (int) $obat["stok"]; ?>"
                                                <?= $obat["stok"] <= 0 ? "disabled" : ""; ?>
                                            >

                                        </div>

                                        <button
                                            type="submit"
                                            name="tambah_keranjang"
                                            class="btn-add-cart"
                                            <?= $obat["stok"] <= 0 ? "disabled" : ""; ?>
                                        >
                                            <?= $obat["stok"] <= 0 ? "Stok Habis" : "Tambah ke Keranjang"; ?>
                                        </button>

                                    </form>

                                </div>

                            </article>

                        <?php endwhile; ?>

                    <?php else : ?>

                        <div class="empty-product">
                            <h3>Obat Tidak Ditemukan</h3>

                            <p>
                                Maaf, obat yang kamu cari belum tersedia.
                                Coba gunakan kata kunci lainnya.
                            </p>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </section>


        <footer class="footer">
            <p>&copy; 2026 PharmaTrack. Semua Hak Dilindungi.</p>
        </footer>

    </main>

</div>

<?php if (!empty($pesan_keranjang)) : ?>

    <div class="cart-popup-overlay" id="cartPopup">

        <div class="cart-popup">

            <div class="cart-popup-icon <?= $status_keranjang === "berhasil" ? "success" : "failed"; ?>">

                <?= $status_keranjang === "berhasil" ? "✓" : "!"; ?>

            </div>

            <h3>
                <?= $status_keranjang === "berhasil" ? "Berhasil!" : "Perhatian!"; ?>
            </h3>

            <p>
                <?= htmlspecialchars($pesan_keranjang); ?>
            </p>

            <button type="button" onclick="tutupPopupKeranjang()">
                Oke, Mengerti
            </button>

        </div>

    </div>

<?php endif; ?>

<script>
function tutupPopupKeranjang() {

    const popup = document.getElementById("cartPopup");

    if (popup) {
        popup.remove();
    }

}
</script>

</body>
</html>

