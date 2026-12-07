<?php
session_start();
require_once __DIR__ . "/../config/koneksi.php";

// CEK LOGIN PELANGGAN
if (
    !isset($_SESSION["id_user"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "Pelanggan"
) {
    header("Location: ../auth/login.php");
    exit;
}

$id_user = $_SESSION["id_user"];

$id_pemesanan = trim(
    $_GET["id_pemesanan"] ?? $_POST["id_pemesanan"] ?? ""
);

$pesan = "";
$jenis_pesan = "";

// MENGAMBIL NOTIFIKASI
if (isset($_GET["pesan"])) {
    if ($_GET["pesan"] === "berhasil") {
        $pesan = "Metode pembayaran berhasil disimpan.";
        $jenis_pesan = "success";
    }
}

// MENGAMBIL DATA PEMESANAN MILIK PELANGGAN
$data_pemesanan = null;

if ($id_pemesanan !== "") {

    $stmt_order = $conn->prepare("
        SELECT
            p.id_pemesanan,
            p.tanggal_pemesanan,
            p.total_pemesanan,
            p.status_pemesanan
        FROM Pemesanan p
        INNER JOIN Pelanggan pl
            ON p.id_pelanggan = pl.id_pelanggan
        WHERE p.id_pemesanan = ?
        AND pl.id_user = ?
    ");

    $stmt_order->bind_param(
        "ss",
        $id_pemesanan,
        $id_user
    );

    $stmt_order->execute();

    $result_order = $stmt_order->get_result();
    $data_pemesanan = $result_order->fetch_assoc();

    $stmt_order->close();
}

// CEK APAKAH PEMESANAN DITEMUKAN
if (!$data_pemesanan) {
    $pesan = "Data pemesanan tidak ditemukan. Silakan periksa kembali pesananmu.";
    $jenis_pesan = "error";
}

// MENGAMBIL DETAIL OBAT
$detail_pemesanan = [];

if ($data_pemesanan) {

    $stmt_detail = $conn->prepare("
        SELECT
            o.nama_obat,
            dp.harga_pesan,
            dp.jumlah_pesan
        FROM Detail_Pemesanan dp
        INNER JOIN Obat o
            ON dp.id_obat = o.id_obat
        WHERE dp.id_pemesanan = ?
    ");

    $stmt_detail->bind_param("s", $id_pemesanan);
    $stmt_detail->execute();

    $result_detail = $stmt_detail->get_result();

    while ($row = $result_detail->fetch_assoc()) {
        $detail_pemesanan[] = $row;
    }

    $stmt_detail->close();
}

// MENGECEK PEMBAYARAN YANG SUDAH ADA
$data_pembayaran = null;

if ($data_pemesanan) {

    $stmt_bayar = $conn->prepare("
        SELECT
            id_pembayaran,
            tanggal_pembayaran,
            metode_pembayaran,
            jumlah_pembayaran,
            status_pembayaran
        FROM Pembayaran
        WHERE id_pemesanan = ?
        LIMIT 1
    ");

    $stmt_bayar->bind_param("s", $id_pemesanan);
    $stmt_bayar->execute();

    $result_bayar = $stmt_bayar->get_result();
    $data_pembayaran = $result_bayar->fetch_assoc();

    $stmt_bayar->close();
}

// PROSES PENYIMPANAN PEMBAYARAN
if ($_SERVER["REQUEST_METHOD"] === "POST" && $data_pemesanan) {

    $metode = $_POST["metode_pembayaran"] ?? "";

    $metode_valid = [
        "Transfer Bank",
        "E-Wallet",
        "COD"
    ];

    if (!in_array($metode, $metode_valid, true)) {

        $pesan = "Silakan pilih metode pembayaran terlebih dahulu.";
        $jenis_pesan = "error";

    } elseif ($data_pembayaran) {

        $pesan = "Pembayaran untuk pesanan ini sudah tercatat.";
        $jenis_pesan = "error";

    } else {

        // MEMULAI TRANSAKSI DATABASE
        $conn->begin_transaction();

        try {

            // MENGUNCI DATA PEMESANAN AGAR TIDAK TERJADI PEMBAYARAN GANDA
            $stmt_lock = $conn->prepare("
                SELECT p.id_pemesanan
                FROM Pemesanan p
                INNER JOIN Pelanggan pl
                    ON p.id_pelanggan = pl.id_pelanggan
                WHERE p.id_pemesanan = ?
                AND pl.id_user = ?
                FOR UPDATE
            ");

            $stmt_lock->bind_param(
                "ss",
                $id_pemesanan,
                $id_user
            );

            $stmt_lock->execute();

            $result_lock = $stmt_lock->get_result();
            $order_valid = $result_lock->fetch_assoc();

            $stmt_lock->close();

            if (!$order_valid) {
                throw new Exception("Pemesanan tidak ditemukan.");
            }

            // CEK ULANG PEMBAYARAN
            $stmt_cek = $conn->prepare("
                SELECT id_pembayaran
                FROM Pembayaran
                WHERE id_pemesanan = ?
                LIMIT 1
            ");

            $stmt_cek->bind_param("s", $id_pemesanan);
            $stmt_cek->execute();

            $result_cek = $stmt_cek->get_result();
            $sudah_ada = $result_cek->fetch_assoc();

            $stmt_cek->close();

            if ($sudah_ada) {
                throw new Exception("Pembayaran untuk pesanan ini sudah tercatat.");
            }

            // MEMBUAT ID PEMBAYARAN
            $id_pembayaran = "BY" . strtoupper(bin2hex(random_bytes(4)));

            $jumlah_pembayaran = $data_pemesanan["total_pemesanan"];

            // MENENTUKAN STATUS BERDASARKAN METODE PEMBAYARAN
            if ($metode === "COD") {
                $status_pembayaran = "Menunggu";
            } else {
                $status_pembayaran = "Berhasil";
            }

            // MENYIMPAN PEMBAYARAN
            $stmt_insert = $conn->prepare("
                INSERT INTO Pembayaran (
                    id_pembayaran,
                    id_pemesanan,
                    tanggal_pembayaran,
                    metode_pembayaran,
                    jumlah_pembayaran,
                    status_pembayaran
                )
                VALUES (?, ?, CURDATE(), ?, ?, ?)
            ");

            $stmt_insert->bind_param(
                "sssss",
                $id_pembayaran,
                $id_pemesanan,
                $metode,
                $jumlah_pembayaran,
                $status_pembayaran
            );

            if (!$stmt_insert->execute()) {
                throw new Exception($stmt_insert->error);
            }

            $stmt_insert->close();

            // MENYIMPAN TRANSAKSI
            $conn->commit();

            header(
                "Location: pembayaran.php?id_pemesanan=" .
                urlencode($id_pemesanan) .
                "&pesan=berhasil"
            );

            exit;

        } catch (Exception $e) {

            $conn->rollback();

            $pesan = "Pembayaran gagal disimpan: " . $e->getMessage();
            $jenis_pesan = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pembayaran | PharmaTrack</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/pembayaran.css">
</head>

<body class="customer-dashboard payment-body">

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

            <a href="pembayaran.php" class="menu-item active">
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

        <!-- TOPBAR -->
        <div class="topbar">

            <h1>Pembayaran</h1>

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


        <!-- HALAMAN PEMBAYARAN -->
        <div class="payment-page">

            <!-- JUDUL HALAMAN -->
            <div class="payment-heading">

                <span class="payment-label">TRANSAKSI PELANGGAN</span>

                <h2>Pembayaran</h2>

                <p>
                    Selesaikan pembayaran pesananmu dengan mudah dan aman
                    melalui metode pembayaran yang tersedia.
                </p>

            </div>


            <!-- NOTIFIKASI -->
            <?php if ($pesan !== "") : ?>

                <div class="payment-alert <?= htmlspecialchars($jenis_pesan); ?>">
                    <?= htmlspecialchars($pesan); ?>
                </div>

            <?php endif; ?>


            <?php if ($data_pemesanan) : ?>

                <!-- INFORMASI STATUS -->
                <div class="payment-information">

                    <div class="payment-information-icon">
                        💳
                    </div>

                    <div class="payment-information-text">

                        <strong>Informasi Pembayaran</strong>

                        <p>
                            Pastikan rincian pesanan sudah sesuai sebelum
                            memilih metode pembayaran.
                        </p>

                    </div>

                    <div class="payment-information-status">

                        <?php if ($data_pembayaran) : ?>

                            <span class="payment-status success">
                                Pembayaran Tercatat
                            </span>

                        <?php else : ?>

                            <span class="payment-status">
                                Menunggu Pembayaran
                            </span>

                        <?php endif; ?>

                    </div>

                </div>


                <!-- KONTEN PEMBAYARAN -->
                <div class="payment-layout">


                    <!-- KOLOM KIRI: RINCIAN PESANAN -->
                    <section class="payment-card order-card">

                        <div class="payment-card-heading">

                            <div class="payment-card-icon">
                                🧾
                            </div>

                            <div>
                                <h3>Rincian Pesanan</h3>
                                <p>Informasi obat yang kamu pesan</p>
                            </div>

                        </div>


                        <!-- INFORMASI PESANAN -->
                        <div class="order-info">

                            <div class="order-info-row">

                                <span>ID Pemesanan</span>

                                <strong>
                                    <?= htmlspecialchars($data_pemesanan["id_pemesanan"]); ?>
                                </strong>

                            </div>

                            <div class="order-info-row">

                                <span>Tanggal Pemesanan</span>

                                <strong>
                                    <?= date(
                                        "d-m-Y",
                                        strtotime($data_pemesanan["tanggal_pemesanan"])
                                    ); ?>
                                </strong>

                            </div>

                        </div>


                        <!-- DAFTAR OBAT -->
                        <div class="order-list-heading">

                            <h4>Obat yang Dipesan</h4>

                            <span>
                                <?= count($detail_pemesanan); ?> jenis obat
                            </span>

                        </div>


                        <?php if (count($detail_pemesanan) > 0) : ?>

                            <div class="order-list">

                                <?php foreach ($detail_pemesanan as $detail) : ?>

                                    <div class="order-item">

                                        <div class="order-item-icon">
                                            💊
                                        </div>

                                        <div class="order-item-info">

                                            <div class="item-name">
                                                <?= htmlspecialchars($detail["nama_obat"]); ?>
                                            </div>

                                            <div class="item-detail">

                                                <?= number_format($detail["jumlah_pesan"]); ?>
                                                × Rp<?= number_format(
                                                    $detail["harga_pesan"],
                                                    0,
                                                    ",",
                                                    "."
                                                ); ?>

                                            </div>

                                        </div>

                                        <div class="item-price">

                                            Rp<?= number_format(
                                                $detail["harga_pesan"] * $detail["jumlah_pesan"],
                                                0,
                                                ",",
                                                "."
                                            ); ?>

                                        </div>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        <?php else : ?>

                            <div class="empty-payment">
                                <span>💊</span>
                                <p>Detail obat tidak ditemukan.</p>
                            </div>

                        <?php endif; ?>


                        <!-- TOTAL -->
                        <div class="payment-total">

                            <div>
                                <span>Total Pembayaran</span>
                                <small>Jumlah yang harus dibayarkan</small>
                            </div>

                            <strong>
                                Rp<?= number_format(
                                    $data_pemesanan["total_pemesanan"],
                                    0,
                                    ",",
                                    "."
                                ); ?>
                            </strong>

                        </div>

                    </section>



                    <!-- KOLOM KANAN: PEMBAYARAN -->
                    <section class="payment-card method-card">

                        <div class="payment-card-heading">

                            <div class="payment-card-icon">
                                💳
                            </div>

                            <div>
                                <h3>Metode Pembayaran</h3>
                                <p>Pilih metode pembayaran yang tersedia</p>
                            </div>

                        </div>


                        <?php if ($data_pembayaran) : ?>


                            <!-- DETAIL PEMBAYARAN YANG SUDAH ADA -->
                            <div class="payment-confirmation">

                                <div class="payment-confirmation-icon">
                                    ✓
                                </div>

                                <h4>Pembayaran Tercatat</h4>

                                <p>
                                    Metode pembayaranmu sudah berhasil disimpan.
                                    Silakan tunggu konfirmasi dari admin.
                                </p>

                            </div>


                            <div class="payment-detail-list">

                                <div class="payment-detail-row">

                                    <span>ID Pembayaran</span>

                                    <strong>
                                        <?= htmlspecialchars($data_pembayaran["id_pembayaran"]); ?>
                                    </strong>

                                </div>

                                <div class="payment-detail-row">

                                    <span>Metode Pembayaran</span>

                                    <strong>
                                        <?= htmlspecialchars($data_pembayaran["metode_pembayaran"]); ?>
                                    </strong>

                                </div>

                                <div class="payment-detail-row">

                                    <span>Tanggal Pembayaran</span>

                                    <strong>
                                        <?= date(
                                            "d-m-Y",
                                            strtotime($data_pembayaran["tanggal_pembayaran"])
                                        ); ?>
                                    </strong>

                                </div>

                                <div class="payment-detail-row">

                                    <span>Jumlah Pembayaran</span>

                                    <strong>
                                        Rp<?= number_format(
                                            $data_pembayaran["jumlah_pembayaran"],
                                            0,
                                            ",",
                                            "."
                                        ); ?>
                                    </strong>

                                </div>

                                <div class="payment-detail-row">

                                    <span>Status Pembayaran</span>

                                    <?php

                                    $status_bayar = strtolower(
                                        trim($data_pembayaran["status_pembayaran"])
                                    );

                                    $class_bayar = "payment-status";

                                    if ($status_bayar === "berhasil") {
                                        $class_bayar .= " success";
                                    } elseif ($status_bayar === "ditolak") {
                                        $class_bayar .= " rejected";
                                    }

                                    ?>

                                    <strong>
                                        <span class="<?= $class_bayar; ?>">
                                            <?= htmlspecialchars($data_pembayaran["status_pembayaran"]); ?>
                                        </span>
                                    </strong>

                                </div>

                            </div>


                            <div class="payment-note">

                                <span>ℹ️</span>

                                <p>
                                    Simpan informasi pembayaranmu.
                                    Admin PharmaTrack akan melakukan pemeriksaan
                                    dan memperbarui status pembayaran.
                                </p>

                            </div>


                        <?php else : ?>


                            <!-- PILIH METODE PEMBAYARAN -->
                            <div class="method-description">

                                <p>
                                    Silakan pilih salah satu metode pembayaran
                                    berikut untuk melanjutkan pesananmu.
                                </p>

                            </div>


                            <form method="POST" action="pembayaran.php">

                                <input
                                    type="hidden"
                                    name="id_pemesanan"
                                    value="<?= htmlspecialchars($id_pemesanan); ?>"
                                >


                                <div class="method-list">


                                    <!-- TRANSFER BANK -->
                                    <label class="method-option">

                                        <input
                                            type="radio"
                                            name="metode_pembayaran"
                                            value="Transfer Bank"
                                            required
                                        >

                                        <span class="method-icon">
                                            🏦
                                        </span>

                                        <span class="method-text">

                                            <strong>Transfer Bank</strong>

                                            <small>
                                                Pembayaran melalui transfer rekening bank.
                                            </small>

                                        </span>

                                        <span class="method-check">
                                            ✓
                                        </span>

                                    </label>


                                    <!-- E-WALLET -->
                                    <label class="method-option">

                                        <input
                                            type="radio"
                                            name="metode_pembayaran"
                                            value="E-Wallet"
                                        >

                                        <span class="method-icon">
                                            📱
                                        </span>

                                        <span class="method-text">

                                            <strong>E-Wallet</strong>

                                            <small>
                                                Pembayaran menggunakan dompet digital.
                                            </small>

                                        </span>

                                        <span class="method-check">
                                            ✓
                                        </span>

                                    </label>


                                    <!-- COD -->
                                    <label class="method-option">

                                        <input
                                            type="radio"
                                            name="metode_pembayaran"
                                            value="COD"
                                        >

                                        <span class="method-icon">
                                            🚚
                                        </span>

                                        <span class="method-text">

                                            <strong>Cash on Delivery (COD)</strong>

                                            <small>
                                                Pembayaran dilakukan ketika pesanan diterima.
                                            </small>

                                        </span>

                                        <span class="method-check">
                                            ✓
                                        </span>

                                    </label>

                                </div>


                                <!-- TOTAL RINGKAS -->
                                <div class="method-total">

                                    <span>Total yang harus dibayar</span>

                                    <strong>
                                        Rp<?= number_format(
                                            $data_pemesanan["total_pemesanan"],
                                            0,
                                            ",",
                                            "."
                                        ); ?>
                                    </strong>

                                </div>


                                <button type="submit" class="btn-payment">

                                    <span>Konfirmasi Pembayaran</span>
                                    <span>→</span>

                                </button>

                            </form>


                            <div class="payment-note">

                                <span>ℹ️</span>

                                <p>
                                    Setelah memilih metode pembayaran,
                                    data akan disimpan dan menunggu konfirmasi admin.
                                </p>

                            </div>


                        <?php endif; ?>

                    </section>

                </div>

            <?php else : ?>


                <!-- JIKA DATA PESANAN TIDAK ADA -->
                <div class="payment-empty-state">

                    <div class="payment-empty-icon">
                        💳
                    </div>

                    <h3>Pesanan Belum Ditemukan</h3>

                    <p>
                        Silakan pilih pesanan terlebih dahulu melalui halaman
                        Pesanan Saya untuk melanjutkan pembayaran.
                    </p>

                    <a href="pemesanan.php" class="payment-empty-button">
                        Lihat Pesanan Saya
                    </a>

                </div>

            <?php endif; ?>

            <a href="pemesanan.php" class="back-link">
                ← Kembali ke Pesanan Saya
            </a>

        </div>

    </main>

</div>

</body>
</html>
