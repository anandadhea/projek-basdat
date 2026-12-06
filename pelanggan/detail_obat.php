<?php
session_start();
require_once __DIR__ . "/../config/koneksi.php";

// Cek login pelanggan
if (
    !isset($_SESSION["id_user"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] != "Pelanggan"
) {
    header("Location: ../auth/login.php");
    exit;
}

// Inisialisasi keranjang
if (!isset($_SESSION["keranjang"])) {
    $_SESSION["keranjang"] = [];
}

// Ambil ID obat dari URL
$id_obat = $_GET["id"] ?? $_POST["id_obat"] ?? "";

if ($id_obat == "") {
    header("Location: katalog_obat.php");
    exit;
}

// PROSES TAMBAH KE KERANJANG
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["tambah_keranjang"])) {

    $jumlah = (int) ($_POST["jumlah"] ?? 1);

    if ($jumlah <= 0) {
        $_SESSION["pesan_keranjang"] = [
            "jenis" => "error",
            "isi" => "Jumlah obat harus lebih dari 0."
        ];
    } else {

        $stmt = mysqli_prepare($conn, "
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

        mysqli_stmt_bind_param($stmt, "s", $id_obat);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $obat_cart = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if (!$obat_cart) {
            $_SESSION["pesan_keranjang"] = [
                "jenis" => "error",
                "isi" => "Obat tidak ditemukan."
            ];
        } else {

            $stok = (int) $obat_cart["stok"];

            $jumlah_sebelumnya = isset($_SESSION["keranjang"][$id_obat])
                ? (int) $_SESSION["keranjang"][$id_obat]["jumlah"]
                : 0;

            $jumlah_total = $jumlah_sebelumnya + $jumlah;

            if ($stok <= 0) {
                $_SESSION["pesan_keranjang"] = [
                    "jenis" => "error",
                    "isi" => "Stok obat sedang habis."
                ];
            } elseif ($jumlah_total > $stok) {
                $_SESSION["pesan_keranjang"] = [
                    "jenis" => "error",
                    "isi" => "Jumlah melebihi stok yang tersedia. Stok tersisa: " . $stok
                ];
            } else {

                $_SESSION["keranjang"][$id_obat] = [
                    "nama_obat" => $obat_cart["nama_obat"],
                    "harga_jual" => (float) $obat_cart["harga_jual"],
                    "jumlah" => $jumlah_total
                ];

                $_SESSION["pesan_keranjang"] = [
                    "jenis" => "success",
                    "isi" => $obat_cart["nama_obat"] . " berhasil ditambahkan ke keranjang."
                ];
            }
        }
    }

    header("Location: detail_obat.php?id=" . urlencode($id_obat));
    exit;
}

// AMBIL DETAIL OBAT
$stmt = mysqli_prepare($conn, "
    SELECT
        o.id_obat,
        o.nama_obat,
        o.golongan_obat,
        o.jenis_obat,
        o.fungsi_obat,
        o.harga_jual,
        o.deskripsi_obat,
        o.aturan_penggunaan,
        o.peringatan,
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
    WHERE o.id_obat = ?
");

mysqli_stmt_bind_param($stmt, "s", $id_obat);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$obat = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Jika obat tidak ditemukan
if (!$obat) {
    header("Location: katalog_obat.php");
    exit;
}

// Pesan keranjang
$pesan = $_SESSION["pesan_keranjang"] ?? null;
unset($_SESSION["pesan_keranjang"]);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Obat | PharmaTrack</title>

    <link rel="stylesheet" href="../assets/css/katalog.css">
    <link rel="stylesheet" href="../assets/css/detail.css">
</head>

<body class="catalog-page detail-page">

<div class="dashboard-layout">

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

    <main class="main-content">

        <div class="topbar">

            <p>Detail Obat</p>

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

        <div class="detail-container">

            <!-- BREADCRUMB -->
            <div class="breadcrumb">
                <a href="katalog_obat.php">Katalog Obat</a>
                <span>›</span>
                <span>Detail Obat</span>
            </div>

            <?php if ($pesan) : ?>
                <div class="cart-notification <?= $pesan["jenis"] == "success" ? "success" : "error"; ?>">
                    <?= htmlspecialchars($pesan["isi"]); ?>
                </div>
            <?php endif; ?>

            <section class="detail-product">

                <!-- FOTO OBAT -->
                <div class="detail-image">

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

                <div class="detail-information">

                    <span class="detail-category">
                        <?= htmlspecialchars($obat["kategori"] ?? "Umum"); ?>
                    </span>

                    <h1>
                        <?= htmlspecialchars($obat["nama_obat"]); ?>
                    </h1>

                    <p class="detail-type">
                        <?= htmlspecialchars($obat["jenis_obat"]); ?>
                    </p>

                    <div class="detail-price">
                        Rp<?= number_format($obat["harga_jual"], 0, ",", "."); ?>
                    </div>

                    <div class="detail-stock">
                        <?php if ($obat["stok"] > 0) : ?>
                            <span class="stock available">
                                Stok tersedia: <?= number_format($obat["stok"]); ?>
                            </span>
                        <?php else : ?>
                            <span class="stock empty">
                                Stok sedang habis
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="detail-divider"></div>

                    <?php if ($obat["stok"] > 0) : ?>

                        <form method="POST" class="detail-cart-form">

                            <input
                                type="hidden"
                                name="id_obat"
                                value="<?= htmlspecialchars($obat["id_obat"]); ?>"
                            >

                            <label for="jumlah">Jumlah pembelian</label>

                            <div class="detail-cart-action">

                                <input
                                    type="number"
                                    id="jumlah"
                                    name="jumlah"
                                    value="1"
                                    min="1"
                                    max="<?= (int) $obat["stok"]; ?>"
                                    required
                                >

                                <button
                                    type="submit"
                                    name="tambah_keranjang"
                                    class="detail-cart-button"
                                >
                                    🛒 Tambah ke Keranjang
                                </button>

                            </div>

                        </form>

                    <?php else : ?>

                        <button type="button" class="detail-cart-button disabled" disabled>
                            Stok Habis
                        </button>

                    <?php endif; ?>

                </div>

            </section>

            <section class="detail-description">

                <div class="description-heading">
                    <span class="section-label">PRODUCT INFORMATION</span>
                    <h2>Informasi Obat</h2>
                    <p>Informasi lengkap mengenai produk yang kamu pilih.</p>
                </div>

                <div class="information-table">

                    <div class="information-row">
                        <span>Nama Obat</span>
                        <p><?= htmlspecialchars($obat["nama_obat"]); ?></p>
                    </div>

                    <div class="information-row">
                        <span>Kategori</span>
                        <p><?= htmlspecialchars($obat["kategori"] ?? "-"); ?></p>
                    </div>

                    <div class="information-row">
                        <span>Golongan Obat</span>
                        <p><?= htmlspecialchars($obat["golongan_obat"] ?? "-"); ?></p>
                    </div>

                    <div class="information-row">
                        <span>Jenis Obat</span>
                        <p><?= htmlspecialchars($obat["jenis_obat"] ?? "-"); ?></p>
                    </div>

                    <div class="information-row">
                        <span>Fungsi Obat</span>
                        <p><?= htmlspecialchars($obat["fungsi_obat"] ?? "-"); ?></p>
                    </div>

                </div>

                <!-- DESKRIPSI -->
                <div class="description-block">
                    <h3>Deskripsi Obat</h3>
                    <p>
                        <?= !empty($obat["deskripsi_obat"])
                            ? nl2br(htmlspecialchars($obat["deskripsi_obat"]))
                            : "Deskripsi obat belum tersedia."; ?>
                    </p>
                </div>

                <div class="description-block">
                    <h3>Aturan Penggunaan</h3>
                    <p>
                        <?= !empty($obat["aturan_penggunaan"])
                            ? nl2br(htmlspecialchars($obat["aturan_penggunaan"]))
                            : "Informasi aturan penggunaan belum tersedia."; ?>
                    </p>
                </div>

                <div class="description-block warning-block">
                    <h3>Perhatian dan Peringatan</h3>
                    <p>
                        <?= !empty($obat["peringatan"])
                            ? nl2br(htmlspecialchars($obat["peringatan"]))
                            : "Informasi peringatan belum tersedia."; ?>
                    </p>
                </div>

            </section>

            <a href="katalog_obat.php" class="back-catalog">
                ← Kembali ke Katalog Obat
            </a>

        </div>

        <!-- FOOTER -->
        <footer class="footer">
            <p>&copy; 2026 PharmaTrack. All Rights Reserved.</p>
            <span>Care for Your Health</span>
        </footer>

    </main>

</div>

</body>
</html>
