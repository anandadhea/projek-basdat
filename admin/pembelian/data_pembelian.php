<?php
session_start();

$success_batal = $_SESSION["success_batal_pembelian"] ?? "";
$error_batal = $_SESSION["error_batal_pembelian"] ?? "";

unset(
    $_SESSION["success_batal_pembelian"],
    $_SESSION["error_batal_pembelian"]
);

$success_terima = $_SESSION["success_terima_pembelian"] ?? "";

unset($_SESSION["success_terima_pembelian"]);

require_once __DIR__ . "/../../config/koneksi.php";

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Admin") {
    header("Location: ../../auth/login.php");
    exit;
}

$query_total = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM PembelianStok_Obat
");

$total_pembelian = mysqli_fetch_assoc($query_total)["total"];

$query_pembelian = mysqli_query($conn, "
    SELECT
        p.id_pembelian,
        p.tanggal_pembelian,
        p.status_pembelian,
        s.nama_supplier,
        u.nama AS nama_admin
    FROM PembelianStok_Obat p
    JOIN Supplier s
        ON p.id_supplier = s.id_supplier
    JOIN Admin a
        ON p.id_admin = a.id_admin
    JOIN Users u
        ON a.id_user = u.id_user
    ORDER BY p.tanggal_pembelian DESC
");

if (!$query_pembelian) {
    die("Gagal mengambil data pembelian: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pembelian Stok Obat - PharmaTrack</title>
    <link rel="stylesheet" href="../../assets/css/pembelian.css">
</head>

<body class="admin-dashboard">

<div class="dashboard-container">

    <aside class="sidebar">
        <div class="sidebar-logo">
            <img src="../../assets/images/logo.png" alt="Logo PharmaTrack">
            <span>PharmaTrack</span>
        </div>

        <p class="menu-title">MENU UTAMA</p>

        <nav class="sidebar-menu">
            <a href="../dashboard.php">
                    <span>▦</span> Dashboard
                </a>

                <a href="../obat/data_obat.php">
                    <span>💊</span> Data Obat
                </a>

                <a href="../kategori/data_kategori.php">
                    <span>▤</span> Kategori Obat
                </a>

                <a href="../supplier/data_supplier.php">
                    <span>♧</span> Data Supplier
                </a>

                <a href="data_pembelian.php" class="active">
                    <span>🛒</span> Pembelian Stok Obat
                </a>

                <a href="../batch/data_batch.php">
                    <span>▣</span> Batch Obat
                </a>

                <a href="../pemesanan/data_pemesanan.php">
                    <span>▤</span> Data Pemesanan
                </a>

                <a href="../pengeluaran/data_pengeluaran.php">
                    <span>↗</span> Pengeluaran Stok
                </a>

                <a href="../../pelanggan/data_pelanggan.php">
                    <span>♙</span> Data Pelanggan
                </a>

                <a href="../kelola_admin.php">
                    <span>♙</span> Kelola Admin
                </a>
        </nav>
    </aside>

    <main class="main-content">

        <div class="topbar">
            <div class="breadcrumb">
                <span>Dashboard</span> / Pembelian Stok Obat
            </div>

            <div class="admin-dropdown">
                <button type="button" class="admin-button">
                    <div class="admin-avatar">A</div>
                    <span>Admin</span>
                    <span>⌄</span>
                </button>

                <div class="dropdown-menu">
                    <a href="../profil.php">Profil Admin</a>
                    <a href="../../auth/logout.php">Logout</a>
                </div>
            </div>
        </div>

        <div class="page-content">
            <?php if ($success_batal != "") : ?>
                <div class="alert-success">
                    <?= htmlspecialchars($success_batal); ?>
                </div>
            <?php endif; ?>

            <?php if ($error_batal != "") : ?>
                <div class="alert-error">
                    <?= htmlspecialchars($error_batal); ?>
                </div>
            <?php endif; ?>

            <?php if ($success_terima != "") : ?>
                <div class="alert-success">
                    <?= htmlspecialchars($success_terima); ?>
                </div>
            <?php endif; ?>

            <div class="page-header">
                <div>
                    <h2>Pembelian Stok Obat</h2>
                    <p>Kelola dan pantau transaksi pembelian stok obat dari supplier.</p>
                </div>

                <a href="../dashboard.php" class="btn-kembali">
                    Kembali ke Dashboard
                </a>
            </div>

            <div class="dashboard-cards">
                <div class="card">
                    <div class="card-info">
                        <p>Total Pembelian</p>
                        <h3><?= $total_pembelian; ?></h3>
                        <span>Seluruh transaksi pembelian</span>
                    </div>

                    <div class="card-icon">▧</div>
                </div>
            </div>

            <section class="table-container">

                <div class="table-heading">
                    <div>
                        <h3>Daftar Pembelian Stok Obat</h3>
                        <p>Informasi transaksi pembelian stok obat dari supplier.</p>
                    </div>

                    <a href="tambah_pembelian.php" class="btn-tambah">
                        + Tambah Pembelian
                    </a>
                </div>

                <div class="table-tools">
                    <input
                        type="text"
                        id="searchPembelian"
                        class="search-input"
                        placeholder="Cari ID pembelian atau supplier..."
                    >
                </div>

                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>ID Pembelian</th>
                                <th>Nama Supplier</th>
                                <th>Admin</th>
                                <th>Tanggal Pembelian</th>
                                <th>Status Pembelian</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (mysqli_num_rows($query_pembelian) > 0) : ?>
                                <?php $no = 1; ?>

                                <?php while ($pembelian = mysqli_fetch_assoc($query_pembelian)) : ?>
                                    <tr>
                                        <td><?= $no++; ?></td>

                                        <td>
                                            <?= htmlspecialchars($pembelian["id_pembelian"]); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($pembelian["nama_supplier"]); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($pembelian["nama_admin"]); ?>
                                        </td>

                                        <td>
                                            <?= date("d-m-Y", strtotime($pembelian["tanggal_pembelian"])); ?>
                                        </td>

                                        <td>
                                            <?php
                                            $status = $pembelian["status_pembelian"];
                                            $status_class = strtolower(str_replace(" ", "-", $status));
                                            ?>

                                            <span class="status-badge status-<?= htmlspecialchars($status_class); ?>">
                                                <?= htmlspecialchars($status); ?>
                                            </span>
                                        </td>

                                        <td>
                                            <a
                                                href="detail_pembelian.php?id=<?= urlencode($pembelian["id_pembelian"]); ?>"
                                                class="btn-detail"
                                            >
                                                Detail
                                            </a>

                                            <?php if ($pembelian["status_pembelian"] == "Menunggu") : ?>
                                                <a href="terima_pembelian.php?id=<?= urlencode($pembelian["id_pembelian"]); ?>" class="btn-terima">Terima</a>
                                                <button type="button" class="btn-delete" onclick="bukaPopupBatalPembelian('<?= htmlspecialchars($pembelian["id_pembelian"], ENT_QUOTES); ?>')">Batalkan</button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>

                            <?php else : ?>
                                <tr>
                                    <td colspan="7" class="empty-data">
                                        Belum ada data pembelian stok obat.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </section>

            <div class="popup-overlay" id="popupBatalPembelian" style="display: none;">
                <div class="popup-box">
                <div class="popup-check">!</div>

                    <h2>Batalkan Pembelian?</h2>

                         <p>
                            Apakah kamu yakin ingin membatalkan transaksi pembelian ini?
                            Transaksi tetap tersimpan dengan status Dibatalkan.
                        </p>

                    <div class="popup-actions">
                        <button type="button" class="btn-batal"
                            onclick="tutupPopupBatalPembelian()">
                            Kembali
                        </button>

                    <form action="batalkan_pembelian.php" method="POST">
                        <input type="hidden" name="id_pembelian" id="idPembelianBatal">

                            <button type="submit" class="btn-hapus-konfirmasi">
                                Ya, Batalkan
                            </button>
                    </form>
                </div>
                </div>
            </div>

        </div>

    </main>

</div>

<script>
const searchPembelian = document.getElementById("searchPembelian");

searchPembelian.addEventListener("keyup", function () {
    const keyword = this.value.toLowerCase();
    const rows = document.querySelectorAll(".data-table tbody tr");

    rows.forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().includes(keyword)
            ? ""
            : "none";
    });
});
</script>

<script>
function bukaPopupBatalPembelian(id) {
    document.getElementById("idPembelianBatal").value = id;
    document.getElementById("popupBatalPembelian").style.display = "flex";
}

function tutupPopupBatalPembelian() {
    document.getElementById("popupBatalPembelian").style.display = "none";
}
</script>

</body>
</html>
