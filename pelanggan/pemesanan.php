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
$error = "";

// MENGAMBIL ID PELANGGAN
$stmt_pelanggan = $conn->prepare("
    SELECT id_pelanggan
    FROM Pelanggan
    WHERE id_user = ?
");

$stmt_pelanggan->bind_param("s", $id_user);
$stmt_pelanggan->execute();

$result_pelanggan = $stmt_pelanggan->get_result();
$data_pelanggan = $result_pelanggan->fetch_assoc();

$stmt_pelanggan->close();

if (!$data_pelanggan) {
    $error = "Data pelanggan tidak ditemukan.";
    $id_pelanggan = "";
} else {
    $id_pelanggan = $data_pelanggan["id_pelanggan"];
}

// MENGAMBIL DAFTAR PEMESANAN
$pemesanan = [];

if ($id_pelanggan !== "") {

    $stmt_pemesanan = $conn->prepare("
        SELECT
            p.id_pemesanan,
            p.tanggal_pemesanan,
            p.total_pemesanan,
            p.status_pemesanan,
            pb.tanggal_pembayaran,
            pb.metode_pembayaran,
            pb.jumlah_pembayaran,
            pb.status_pembayaran
        FROM Pemesanan p
        LEFT JOIN Pembayaran pb
            ON p.id_pemesanan = pb.id_pemesanan
        WHERE p.id_pelanggan = ?
        ORDER BY
            p.tanggal_pemesanan DESC,
            p.id_pemesanan DESC
    ");

    $stmt_pemesanan->bind_param("s", $id_pelanggan);
    $stmt_pemesanan->execute();

    $result_pemesanan = $stmt_pemesanan->get_result();

    while ($row = $result_pemesanan->fetch_assoc()) {
        $pemesanan[] = $row;
    }

    $stmt_pemesanan->close();
}

// MENGAMBIL DETAIL OBAT YANG DIPESAN
$detail_pemesanan = [];

if ($id_pelanggan !== "") {

    $stmt_detail = $conn->prepare("
        SELECT
            dp.id_pemesanan,
            o.nama_obat,
            dp.harga_pesan,
            dp.jumlah_pesan
        FROM Detail_Pemesanan dp
        JOIN Obat o
            ON dp.id_obat = o.id_obat
        JOIN Pemesanan p
            ON dp.id_pemesanan = p.id_pemesanan
        WHERE p.id_pelanggan = ?
        ORDER BY dp.id_pemesanan
    ");

    $stmt_detail->bind_param("s", $id_pelanggan);
    $stmt_detail->execute();

    $result_detail = $stmt_detail->get_result();

    while ($row = $result_detail->fetch_assoc()) {
        $detail_pemesanan[$row["id_pemesanan"]][] = $row;
    }

    $stmt_detail->close();
}

// FUNGSI FORMAT RUPIAH
function rupiah($angka = 0)
{
    return "Rp " . number_format((float) $angka, 0, ",", ".");
}

// FUNGSI MENGAMANKAN TEKS
function e($value = "")
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

// FUNGSI CLASS STATUS
function statusClass($status = "")
{
    $status = strtolower(trim((string) $status));
    $status = preg_replace('/[^a-z0-9]+/', '-', $status);

    return $status ?: "lainnya";
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pemesanan Pelanggan</title>

    <link rel="stylesheet" href="../assets/css/pemesanan_pelanggan.css">
</head>

<body class="pemesanan-page">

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

            <a href="keranjang.php" class="menu-item">
                <span class="menu-icon">🛒</span>
                <span>Keranjang</span>
            </a>

            <a href="pemesanan.php" class="menu-item active">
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

        <!-- TOPBAR -->
        <div class="topbar">

            <div class="page-heading">

                <h1>Pemesanan Saya</h1>

                <p>Pantau riwayat dan detail pemesanan obatmu.</p>
            </div>

            <div class="pelanggan-dropdown">

                <button type="button" class="pelanggan-button">
                    <div class="pelanggan-avatar">P</div>

                    <span>Pelanggan</span>
                    <span class="dropdown-arrow">⌄</span>
                </button>

                <div class="dropdown-menu">
                    <a href="profil.php">Profil</a>
                    <a href="../auth/logout.php">Logout</a>
                </div>

            </div>

        </div>

        <!-- HERO -->
        <section class="order-hero">

            <div class="order-hero-content">

                <span class="order-hero-label">
                    PHARMATRACK / RIWAYAT TRANSAKSI
                </span>

                <h2>Semua Pemesananmu</h2>

                <p>
                    Lihat informasi pesanan, obat yang dibeli,
                    serta status pembayaran dalam satu halaman.
                </p>

            </div>

            <div class="order-hero-decoration">
                📦
            </div>

        </section>

        <!-- DAFTAR PEMESANAN -->
        <section class="order-section">

            <div class="section-heading">

                <div>
                    <span class="section-label">RIWAYAT TRANSAKSI</span>
                    <h2>Daftar Pemesanan</h2>
                </div>

                <span class="order-count">
                    <?= count($pemesanan); ?> Pesanan
                </span>

            </div>

            <?php if ($error !== "") : ?>

                <div class="alert-message alert-error">
                    <?= e($error); ?>
                </div>

            <?php elseif (empty($pemesanan)) : ?>

                <!-- JIKA BELUM ADA PEMESANAN -->
                <div class="empty-order">

                    <div class="empty-order-icon">
                        📋
                    </div>

                    <h3>Belum Ada Pemesanan</h3>

                    <p>
                        Kamu belum memiliki riwayat pemesanan.
                        Yuk, cari obat yang kamu butuhkan!
                    </p>

                    <a href="katalog_obat.php" class="btn-catalog">
                        Lihat Katalog Obat
                    </a>

                </div>

            <?php else : ?>

                <!-- DAFTAR PESANAN -->
                <div class="order-list">

                    <?php foreach ($pemesanan as $pesanan) : ?>

                        <?php
                        $id_pemesanan = $pesanan["id_pemesanan"];
                        $detail = $detail_pemesanan[$id_pemesanan] ?? [];
                        ?>

                        <article class="order-card">

                            <!-- HEADER PESANAN -->
                            <div class="order-card-header">

                                <div class="order-identity">

                                    <span class="order-small-label">
                                        ID PEMESANAN
                                    </span>

                                    <h3>
                                        <?= e($id_pemesanan); ?>
                                    </h3>

                                    <span class="order-date">
                                        📅
                                        <?= date(
                                            "d M Y",
                                            strtotime($pesanan["tanggal_pemesanan"])
                                        ); ?>
                                    </span>

                                </div>

                                <div class="order-status">

                                    <span class="status-label">
                                        Status Pemesanan
                                    </span>

                                    <span class="status-badge status-<?= e(statusClass($pesanan["status_pemesanan"])); ?>">
                                        <?= e($pesanan["status_pemesanan"]); ?>
                                    </span>

                                </div>

                            </div>

                            <!-- DETAIL OBAT -->
                            <div class="order-card-body">

                                <h4 class="detail-title">
                                    Obat yang Dipesan
                                </h4>

                                <?php if (empty($detail)) : ?>

                                    <p class="no-detail">
                                        Detail obat belum tersedia.
                                    </p>

                                <?php else : ?>

                                    <div class="order-items">

                                        <?php foreach ($detail as $item) : ?>

                                            <div class="order-item">

                                                <div class="item-icon">
                                                    💊
                                                </div>

                                                <div class="item-info">

                                                    <h5>
                                                        <?= e($item["nama_obat"]); ?>
                                                    </h5>

                                                    <p>
                                                        <?= (int) $item["jumlah_pesan"]; ?>
                                                        item ×
                                                        <?= rupiah($item["harga_pesan"]); ?>
                                                    </p>

                                                </div>

                                                <strong class="item-subtotal">
                                                    <?= rupiah(
                                                        $item["harga_pesan"] * $item["jumlah_pesan"]
                                                    ); ?>
                                                </strong>

                                            </div>

                                        <?php endforeach; ?>

                                    </div>

                                <?php endif; ?>

                            </div>

                            <!-- INFORMASI PEMBAYARAN -->
                            <div class="order-payment">

                                <div class="payment-info">

                                    <span>Metode Pembayaran</span>

                                    <strong>
                                        <?= !empty($pesanan["metode_pembayaran"])
                                            ? e($pesanan["metode_pembayaran"])
                                            : "Belum tersedia"; ?>
                                    </strong>

                                </div>

                                <div class="payment-info">

                                    <span>Status Pembayaran</span>

                                    <?php if (
                                        !empty($pesanan["status_pembayaran"])
                                    ) : ?>

                                        <strong class="payment-status">
                                            <?= e($pesanan["status_pembayaran"]); ?>
                                        </strong>

                                    <?php else : ?>

                                        <strong class="payment-unavailable">
                                            Belum tersedia
                                        </strong>

                                    <?php endif; ?>

                                </div>

                                <div class="payment-info">

                                    <span>Tanggal Pembayaran</span>

                                    <strong>

                                        <?php if (!empty($pesanan["tanggal_pembayaran"])) : ?>

                                            <?= date(
                                                "d M Y",
                                                strtotime($pesanan["tanggal_pembayaran"])
                                            ); ?>

                                        <?php else : ?>

                                            -

                                        <?php endif; ?>

                                    </strong>

                                </div>

                            </div>

                            <!-- TOTAL PEMESANAN -->
                        <div class="order-card-footer">

                                <div>
                                    <span>Total Pemesanan</span>
                                        <h3>
                                            <?= rupiah($pesanan["total_pemesanan"]); ?>
                                        </h3>
                                </div>

                                <div class="order-footer-actions">

                                    <div class="order-payment-total">
                                        <span>Jumlah Pembayaran</span>

                                        <strong>
                                            <?= $pesanan["jumlah_pembayaran"] !== null
                                            ? rupiah($pesanan["jumlah_pembayaran"])
                                            : "-"; ?>
                                        </strong>
                                    </div>

                                        <button type="button" class="btn-detail-order" onclick="bukaDetail('<?= e($id_pemesanan); ?>')">Lihat Detail</button>

                                            <?php if (empty($pesanan["metode_pembayaran"])) : ?>

                                                <a href="pembayaran.php?id_pemesanan=<?= urlencode($id_pemesanan); ?>" class="btn-detail-order">💳 Pilih Pembayaran</a>

                                            <?php endif; ?>

                                    </div>

                                </div>

                        </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

        <!-- POPUP DETAIL PEMESANAN -->
<?php foreach ($pemesanan as $pesanan) : ?>

    <?php
    $id_pemesanan = $pesanan["id_pemesanan"];
    $detail = $detail_pemesanan[$id_pemesanan] ?? [];
    ?>

    <div class="detail-modal" id="detail-<?= e($id_pemesanan); ?>">

        <div class="detail-modal-content">

            <div class="detail-modal-header">

                <div>
                    <span>INFORMASI TRANSAKSI</span>
                    <h2>Detail Pemesanan</h2>
                </div>

                <button
                    type="button"
                    class="btn-close-modal"
                    onclick="tutupDetail('<?= e($id_pemesanan); ?>')"
                >
                    &times;
                </button>

            </div>

            <div class="detail-modal-body">

                <div class="detail-order-info">

                    <div>
                        <span>ID Pemesanan</span>
                        <strong><?= e($id_pemesanan); ?></strong>
                    </div>

                    <div>
                        <span>Tanggal Pemesanan</span>
                        <strong>
                            <?= date(
                                "d M Y",
                                strtotime($pesanan["tanggal_pemesanan"])
                            ); ?>
                        </strong>
                    </div>

                    <div>
                        <span>Status Pemesanan</span>
                        <strong>
                            <?= e($pesanan["status_pemesanan"]); ?>
                        </strong>
                    </div>

                </div>

                <h3 class="modal-section-title">
                    Daftar Obat
                </h3>

                <div class="detail-table-wrapper">

                    <table class="detail-table">

                        <thead>
                            <tr>
                                <th>Nama Obat</th>
                                <th>Harga</th>
                                <th>Jumlah</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($detail as $item) : ?>

                                <tr>
                                    <td><?= e($item["nama_obat"]); ?></td>

                                    <td>
                                        <?= rupiah($item["harga_pesan"]); ?>
                                    </td>

                                    <td>
                                        <?= (int) $item["jumlah_pesan"]; ?>
                                    </td>

                                    <td>
                                        <?= rupiah(
                                            $item["harga_pesan"] * $item["jumlah_pesan"]
                                        ); ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <h3 class="modal-section-title">
                    Informasi Pembayaran
                </h3>

                <div class="detail-payment-info">

                    <div>
                        <span>Metode Pembayaran</span>
                        <strong>
                            <?= !empty($pesanan["metode_pembayaran"])
                                ? e($pesanan["metode_pembayaran"])
                                : "Belum tersedia"; ?>
                        </strong>
                    </div>

                    <div>
                        <span>Tanggal Pembayaran</span>
                        <strong>
                            <?= !empty($pesanan["tanggal_pembayaran"])
                                ? date(
                                    "d M Y",
                                    strtotime($pesanan["tanggal_pembayaran"])
                                )
                                : "-"; ?>
                        </strong>
                    </div>

                    <div>
                        <span>Status Pembayaran</span>
                        <strong>
                            <?= !empty($pesanan["status_pembayaran"])
                                ? e($pesanan["status_pembayaran"])
                                : "Belum tersedia"; ?>
                        </strong>
                    </div>

                    <div>
                        <span>Jumlah Pembayaran</span>
                        <strong>
                            <?= $pesanan["jumlah_pembayaran"] !== null
                                ? rupiah($pesanan["jumlah_pembayaran"])
                                : "-"; ?>
                        </strong>
                    </div>

                </div>

                <div class="detail-grand-total">

                    <span>Total Pemesanan</span>

                    <strong>
                        <?= rupiah($pesanan["total_pemesanan"]); ?>
                    </strong>

                </div>

            </div>

            <div class="detail-modal-footer">

                <button
                    type="button"
                    onclick="tutupDetail('<?= e($id_pemesanan); ?>')"
                >
                    Tutup
                </button>

            </div>

        </div>

    </div>

<?php endforeach; ?>

        <!-- FOOTER -->
        <footer class="main-footer">
            <p>
                © 2026 PharmaTrack. Sistem Informasi Manajemen Apotek.
            </p>
        </footer>

    </main>

</div>


<script>
function bukaDetail(id) {
    const modal = document.getElementById("detail-" + id);

    if (modal) {
        modal.classList.add("show");
        document.body.style.overflow = "hidden";
    }
}

function tutupDetail(id) {
    const modal = document.getElementById("detail-" + id);

    if (modal) {
        modal.classList.remove("show");
        document.body.style.overflow = "";
    }
}

document.querySelectorAll(".detail-modal").forEach(function(modal) {
    modal.addEventListener("click", function(event) {
        if (event.target === modal) {
            modal.classList.remove("show");
            document.body.style.overflow = "";
        }
    });
});

document.addEventListener("keydown", function(event) {
    if (event.key === "Escape") {
        document.querySelectorAll(".detail-modal.show").forEach(function(modal) {
            modal.classList.remove("show");
        });

        document.body.style.overflow = "";
    }
});
</script>


</body>
</html>

