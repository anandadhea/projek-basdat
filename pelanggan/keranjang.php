<?php
session_start();

// PROSES AKSI KERANJANG
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id_obat = $_POST["id_obat"] ?? "";
    $aksi = $_POST["aksi"] ?? "";

    if (isset($_SESSION["keranjang"][$id_obat])) {

        if ($aksi == "tambah") {

            require_once __DIR__ . "/../config/koneksi.php";

            $stmt = mysqli_prepare($conn, "
                SELECT COALESCE(SUM(b.stok_tersisa), 0) AS stok
                FROM Detail_Pembelian dp
                JOIN Batch_Obat b
                    ON dp.id_detail_pembelian = b.id_detail_pembelian
                WHERE dp.id_obat = ?
            ");

            mysqli_stmt_bind_param($stmt, "s", $id_obat);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $data_stok = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            $stok = (int) $data_stok["stok"];

            if ($_SESSION["keranjang"][$id_obat]["jumlah"] < $stok) {
                $_SESSION["keranjang"][$id_obat]["jumlah"]++;
            }
        }

        elseif ($aksi == "kurang") {

            $_SESSION["keranjang"][$id_obat]["jumlah"]--;

            if ($_SESSION["keranjang"][$id_obat]["jumlah"] <= 0) {
                unset($_SESSION["keranjang"][$id_obat]);
            }
        }

        elseif ($aksi == "hapus") {
            unset($_SESSION["keranjang"][$id_obat]);
        }
    }

    header("Location: keranjang.php");
    exit;
}

require_once "../config/koneksi.php";

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Pelanggan") {
    header("Location: ../auth/login.php");
    exit;
}

// Inisialisasi keranjang
if (!isset($_SESSION["keranjang"])) {
    $_SESSION["keranjang"] = [];
}

$keranjang = $_SESSION["keranjang"];

$total_keranjang = 0;

foreach ($keranjang as $item) {
    $total_keranjang += $item["harga_jual"] * $item["jumlah"];
}

// Pesan error checkout
$error_checkout = $_SESSION["error_checkout"] ?? "";
unset($_SESSION["error_checkout"]);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang | PharmaTrack</title>
    <link rel="stylesheet" href="../assets/css/keranjang.css">
</head>
<body>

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

            <a href="katalog_obat.php" class="menu-item">
                <span class="menu-icon">💊</span>
                <span>Katalog Obat</span>
            </a>

            <a href="keranjang.php" class="menu-item active">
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
            <p>© 2026 PharmaTrack</p>
            <span>Sistem Informasi Apotek</span>
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="topbar">
            <h1>Keranjang</h1>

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
        </header>

        <section class="cart-container">

            <div class="cart-heading">
                <div>
                    <h2>Keranjang Belanja</h2>
                    <p>Periksa kembali obat yang ingin kamu pesan.</p>
                </div>
            </div>

            <!-- PESAN ERROR -->
            <?php if (!empty($error_checkout)) : ?>
                <div class="alert-error">
                    <?= htmlspecialchars($error_checkout) ?>
                </div>
            <?php endif; ?>

            <?php if (empty($keranjang)) : ?>

                <div class="empty-cart">
                    <div class="empty-cart-icon">🛒</div>
                    <h3>Keranjang Masih Kosong</h3>
                    <p>Yuk, cari obat yang kamu butuhkan di katalog obat.</p>

                    <a href="katalog_obat.php" class="btn-catalog">
                        Lihat Katalog Obat
                    </a>
                </div>

            <?php else : ?>

                <div class="cart-content">

                    <div class="cart-table-wrapper">
                        <table class="cart-table">
                            <thead>
                                <tr>
                                    <th>Obat</th>
                                    <th>Harga</th>
                                    <th>Jumlah</th>
                                    <th>Subtotal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($keranjang as $id_obat => $item) : ?>

                                    <tr>
                                        <td>
                                            <?= htmlspecialchars($item["nama_obat"]) ?>
                                        </td>

                                        <td>
                                            Rp<?= number_format(
                                                $item["harga_jual"],
                                                0,
                                                ",",
                                                "."
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= (int) $item["jumlah"] ?>
                                        </td>

                                        <td>
                                            Rp<?= number_format(
                                                $item["harga_jual"] * $item["jumlah"],
                                                0,
                                                ",",
                                                "."
                                            ) ?>
                                        </td>

                                        <td>
                                         <div class="cart-actions">

                                            <form method="POST" action="keranjang.php">
                                                <input type="hidden" name="id_obat" value="<?= htmlspecialchars($id_obat); ?>">
                                                <input type="hidden" name="aksi" value="kurang">
                                                     <button type="submit" class="btn-quantity">−</button>
                                            </form>

                                            <form method="POST" action="keranjang.php">
                                                <input type="hidden" name="id_obat" value="<?= htmlspecialchars($id_obat); ?>">
                                                <input type="hidden" name="aksi" value="tambah">
                                                    <button type="submit" class="btn-quantity">+</button>
                                            </form>

                                            <form method="POST" action="keranjang.php">
                                                <input type="hidden" name="id_obat" value="<?= htmlspecialchars($id_obat); ?>">
                                                <input type="hidden" name="aksi" value="hapus">
                                                    <button type="submit" class="btn-delete">Hapus</button>
                                            </form>

                                        </div>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- RINGKASAN KERANJANG -->
                    <div class="cart-summary">

                        <div class="summary-info">
                            <span>Total Belanja</span>

                            <h2>
                                Rp<?= number_format(
                                    $total_keranjang,
                                    0,
                                    ",",
                                    "."
                                ) ?>
                            </h2>
                        </div>

                        <form action="proses_checkout.php" method="POST">
                            <button type="submit" class="btn-checkout">
                                Checkout Sekarang →
                            </button>
                        </form>

                    </div>

                </div>

            <?php endif; ?>

        </section>

    </main>

</div>

</body>
</html>

