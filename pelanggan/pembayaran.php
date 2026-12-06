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
        $pesan = "Metode pembayaran berhasil disimpan. Silakan tunggu konfirmasi admin.";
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
            $status_pembayaran = "Menunggu";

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

    <style>
        /* HALAMAN PEMBAYARAN */

        .payment-page {
            padding: 30px;
        }

        .payment-heading {
            margin-bottom: 25px;
        }

        .payment-heading h2 {
            color: #642B2B;
            font-size: 25px;
            margin-bottom: 8px;
        }

        .payment-heading p {
            color: #8A7068;
            font-size: 14px;
        }

        .payment-alert {
            padding: 14px 18px;
            border-radius: 9px;
            margin-bottom: 22px;
            font-size: 14px;
        }

        .payment-alert.success {
            background: #E7F3E8;
            color: #32643B;
            border: 1px solid #B8D9BD;
        }

        .payment-alert.error {
            background: #F9E5E2;
            color: #963E35;
            border: 1px solid #EAC1BB;
        }

        .payment-layout {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 22px;
            align-items: start;
        }

        .payment-card {
            background: #FFFFFF;
            padding: 25px;
            border-radius: 13px;
            box-shadow: 0 3px 15px rgba(70, 35, 25, 0.06);
        }

        .payment-card h3 {
            color: #642B2B;
            font-size: 18px;
            margin-bottom: 20px;
        }

        .order-info {
            background: #FAF5EE;
            padding: 15px;
            border-radius: 9px;
            margin-bottom: 20px;
        }

        .order-info p {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            color: #765D56;
            font-size: 13px;
            margin-bottom: 10px;
        }

        .order-info p:last-child {
            margin-bottom: 0;
        }

        .order-info strong {
            color: #642B2B;
            text-align: right;
        }

        .order-item {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 13px 0;
            border-bottom: 1px solid #F0E4DA;
            font-size: 13px;
            color: #624C45;
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .item-name {
            font-weight: 600;
            color: #642B2B;
        }

        .item-detail {
            color: #927A71;
            margin-top: 5px;
            font-size: 12px;
        }

        .item-price {
            text-align: right;
            white-space: nowrap;
        }

        .payment-total {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding-top: 20px;
            margin-top: 10px;
            border-top: 1px solid #E8C9BA;
            color: #642B2B;
            font-size: 14px;
            font-weight: 600;
        }

        .payment-total strong {
            color: #873535;
            font-size: 19px;
        }

        .method-option {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            padding: 15px;
            border: 1px solid #E8DCD2;
            border-radius: 10px;
            margin-bottom: 13px;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .method-option:hover {
            border-color: #A95050;
            background: #FAF5EE;
        }

        .method-option input {
            margin-top: 4px;
            accent-color: #873535;
        }

        .method-option strong {
            display: block;
            color: #642B2B;
            font-size: 14px;
            margin-bottom: 5px;
        }

        .method-option small {
            color: #927A71;
            font-size: 12px;
            line-height: 1.5;
        }

        .btn-payment {
            width: 100%;
            padding: 13px;
            background: #873535;
            color: #FFFFFF;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 10px;
            transition: 0.2s ease;
        }

        .btn-payment:hover {
            background: #642B2B;
        }

        .payment-status {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            background: #FFF1D9;
            color: #98651F;
            font-size: 12px;
            font-weight: 600;
        }

        .payment-status.success {
            background: #E7F3E8;
            color: #32643B;
        }

        .payment-status.rejected {
            background: #F9E5E2;
            color: #963E35;
        }

        .payment-note {
            background: #FAF5EE;
            padding: 14px;
            border-radius: 9px;
            color: #765D56;
            font-size: 12px;
            line-height: 1.7;
            margin-top: 17px;
        }

        .empty-payment {
            text-align: center;
            padding: 35px 15px;
            color: #927A71;
        }

        .empty-payment span {
            display: block;
            font-size: 35px;
            margin-bottom: 12px;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #873535;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        @media (max-width: 900px) {
            .payment-layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .payment-page {
                padding: 18px;
            }

            .payment-card {
                padding: 18px;
            }

            .order-info p {
                flex-direction: column;
                gap: 4px;
            }

            .order-info strong {
                text-align: left;
            }
        }
    </style>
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

            <a href="pemesanan.php" class="menu-item active">
                <span class="menu-icon">📋</span>
                <span>Pesanan Saya</span>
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

        <div class="payment-page">

            <div class="payment-heading">
                <h2>Pembayaran</h2>
                <p>Periksa kembali rincian pesanan sebelum melakukan pembayaran.</p>
            </div>

            <?php if ($pesan !== "") : ?>

                <div class="payment-alert <?= htmlspecialchars($jenis_pesan); ?>">
                    <?= htmlspecialchars($pesan); ?>
                </div>

            <?php endif; ?>

            <?php if ($data_pemesanan) : ?>

                <div class="payment-layout">

                    <!-- RINCIAN PESANAN -->
                    <section class="payment-card">

                        <h3>🧾 Rincian Pesanan</h3>

                        <div class="order-info">

                            <p>
                                ID Pemesanan
                                <strong>
                                    <?= htmlspecialchars($data_pemesanan["id_pemesanan"]); ?>
                                </strong>
                            </p>

                            <p>
                                Tanggal Pemesanan
                                <strong>
                                    <?= date(
                                        "d-m-Y",
                                        strtotime($data_pemesanan["tanggal_pemesanan"])
                                    ); ?>
                                </strong>
                            </p>

                        </div>

                        <h3>💊 Obat yang Dipesan</h3>

                        <?php if (count($detail_pemesanan) > 0) : ?>

                            <?php foreach ($detail_pemesanan as $detail) : ?>

                                <div class="order-item">

                                    <div>
                                        <div class="item-name">
                                            <?= htmlspecialchars($detail["nama_obat"]); ?>
                                        </div>

                                        <div class="item-detail">
                                            <?= number_format($detail["jumlah_pesan"]); ?>
                                            x Rp<?= number_format(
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

                        <?php else : ?>

                            <p>Detail obat tidak ditemukan.</p>

                        <?php endif; ?>

                        <div class="payment-total">

                            <span>Total Pembayaran</span>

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

                    <!-- METODE PEMBAYARAN -->
                    <section class="payment-card">

                        <h3>💳 Metode Pembayaran</h3>

                        <?php if ($data_pembayaran) : ?>

                            <div class="order-info">

                                <p>
                                    Metode Pembayaran
                                    <strong>
                                        <?= htmlspecialchars($data_pembayaran["metode_pembayaran"]); ?>
                                    </strong>
                                </p>

                                <p>
                                    Tanggal Pembayaran
                                    <strong>
                                        <?= date(
                                            "d-m-Y",
                                            strtotime($data_pembayaran["tanggal_pembayaran"])
                                        ); ?>
                                    </strong>
                                </p>

                                <p>
                                    Jumlah Pembayaran
                                    <strong>
                                        Rp<?= number_format(
                                            $data_pembayaran["jumlah_pembayaran"],
                                            0,
                                            ",",
                                            "."
                                        ); ?>
                                    </strong>
                                </p>

                                <p>
                                    Status Pembayaran
                                    <strong>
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

                                        <span class="<?= $class_bayar; ?>">
                                            <?= htmlspecialchars($data_pembayaran["status_pembayaran"]); ?>
                                        </span>
                                    </strong>
                                </p>

                            </div>

                            <div class="payment-note">
                                Pembayaranmu sudah tercatat. Silakan tunggu proses pemeriksaan dan konfirmasi dari admin PharmaTrack.
                            </div>

                        <?php else : ?>

                            <form method="POST" action="pembayaran.php">

                                <input
                                    type="hidden"
                                    name="id_pemesanan"
                                    value="<?= htmlspecialchars($id_pemesanan); ?>"
                                >

                                <label class="method-option">

                                    <input
                                        type="radio"
                                        name="metode_pembayaran"
                                        value="Transfer Bank"
                                        required
                                    >

                                    <span>
                                        <strong>🏦 Transfer Bank</strong>
                                        <small>
                                            Pembayaran melalui transfer rekening bank.
                                        </small>
                                    </span>

                                </label>

                                <label class="method-option">

                                    <input
                                        type="radio"
                                        name="metode_pembayaran"
                                        value="E-Wallet"
                                    >

                                    <span>
                                        <strong>📱 E-Wallet</strong>
                                        <small>
                                            Pembayaran menggunakan dompet digital.
                                        </small>
                                    </span>

                                </label>

                                <label class="method-option">

                                    <input
                                        type="radio"
                                        name="metode_pembayaran"
                                        value="COD"
                                    >

                                    <span>
                                        <strong>🚚 Cash on Delivery (COD)</strong>
                                        <small>
                                            Pembayaran dilakukan ketika pesanan diterima.
                                        </small>
                                    </span>

                                </label>

                                <button type="submit" class="btn-payment">
                                    Konfirmasi Pembayaran
                                </button>

                            </form>

                            <div class="payment-note">
                                Setelah memilih metode pembayaran, data pembayaran akan disimpan dan menunggu konfirmasi admin.
                            </div>

                        <?php endif; ?>

                    </section>

                </div>

            <?php endif; ?>

            <a href="pemesanan.php" class="back-link">
                ← Kembali ke Pesanan Saya
            </a>

        </div>

    </main>

</div>

<script src="../assets/js/dashboard.js"></script>

</body>
</html>
