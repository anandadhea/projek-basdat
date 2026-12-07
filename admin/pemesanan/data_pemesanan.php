<?php
session_start();
require_once __DIR__ . "/../../config/koneksi.php";

// CEK LOGIN ADMIN
if (
    !isset($_SESSION["id_user"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "Admin"
) {
    header("Location: ../login.php");
    exit;
}

// TOKEN CSRF
if (empty($_SESSION["csrf_pemesanan"])) {
    $_SESSION["csrf_pemesanan"] = bin2hex(random_bytes(32));
}

// PROSES KONFIRMASI PESANAN
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["konfirmasi"])) {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_pemesanan"], $_POST["csrf_token"])
    ) {
        header("Location: data_pemesanan.php?pesan=gagal");
        exit;
    }

    $id_pemesanan = trim($_POST["id_pemesanan"] ?? "");

    if ($id_pemesanan === "") {
        header("Location: data_pemesanan.php?pesan=id_kosong");
        exit;
    }

    // MENGAMBIL ID ADMIN
    $id_user = $_SESSION["id_user"];

    $stmtAdmin = mysqli_prepare(
        $conn,
        "SELECT id_admin FROM Admin WHERE id_user = ?"
    );

    mysqli_stmt_bind_param($stmtAdmin, "s", $id_user);
    mysqli_stmt_execute($stmtAdmin);

    $resultAdmin = mysqli_stmt_get_result($stmtAdmin);
    $admin = mysqli_fetch_assoc($resultAdmin);
    mysqli_stmt_close($stmtAdmin);

    if (!$admin) {
        header("Location: data_pemesanan.php?pesan=admin_tidak_ditemukan");
        exit;
    }

    $id_admin = $admin["id_admin"];

    // UBAH STATUS MENJADI DIPROSES
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE Pemesanan
         SET id_admin = ?, status_pemesanan = 'Diproses'
         WHERE id_pemesanan = ?
         AND LOWER(TRIM(status_pemesanan)) = 'menunggu'"
    );

    mysqli_stmt_bind_param($stmt, "ss", $id_admin, $id_pemesanan);
    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) > 0) {
        mysqli_stmt_close($stmt);
        header("Location: data_pemesanan.php?pesan=berhasil");
        exit;
    }

    mysqli_stmt_close($stmt);

    header("Location: data_pemesanan.php?pesan=sudah_diproses");
    exit;
}


// PROSES SELESAIKAN PESANAN
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["selesaikan"])) {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_pemesanan"], $_POST["csrf_token"])
    ) {
        header("Location: data_pemesanan.php?pesan=gagal");
        exit;
    }

    $id_pemesanan = trim($_POST["id_pemesanan"] ?? "");

    if ($id_pemesanan === "") {
        header("Location: data_pemesanan.php?pesan=id_kosong");
        exit;
    }

    // UBAH STATUS MENJADI SELESAI
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE Pemesanan
         SET status_pemesanan = 'Selesai'
         WHERE id_pemesanan = ?
         AND LOWER(TRIM(status_pemesanan)) = 'diproses'"
    );

    mysqli_stmt_bind_param($stmt, "s", $id_pemesanan);
    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) > 0) {
        mysqli_stmt_close($stmt);
        header("Location: data_pemesanan.php?pesan=selesai");
        exit;
    }

    mysqli_stmt_close($stmt);

    header("Location: data_pemesanan.php?pesan=sudah_diproses");
    exit;
}


// NOTIFIKASI
$pesan = $_GET["pesan"] ?? "";


// MENGAMBIL DATA PEMESANAN
$query = "
    SELECT
        p.id_pemesanan,
        p.tanggal_pemesanan,
        p.total_pemesanan,
        p.status_pemesanan,
        a.id_admin,
        ua.nama AS nama_admin,
        pl.id_pelanggan,
        up.nama AS nama_pelanggan

    FROM Pemesanan p

    LEFT JOIN Admin a
        ON p.id_admin = a.id_admin

    LEFT JOIN Users ua
        ON a.id_user = ua.id_user

    LEFT JOIN Pelanggan pl
        ON p.id_pelanggan = pl.id_pelanggan

    LEFT JOIN Users up
        ON pl.id_user = up.id_user

    ORDER BY p.tanggal_pemesanan DESC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Query gagal: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Pemesanan | PharmaTrack</title>

    <link rel="stylesheet" href="../../assets/css/pemesanan.css">
</head>

<body>

<div class="dashboard-container">

    <aside class="sidebar">

        <div class="sidebar-logo">
            <img src="../../assets/images/logo.png" alt="Logo PharmaTrack">
            <span>PharmaTrack</span>
        </div>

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

            <a href="../pembelian/data_pembelian.php">
                <span>🛒</span> Pembelian Stok Obat
            </a>

            <a href="../batch/data_batch.php">
                <span>▣</span> Batch Obat
            </a>

            <a href="data_pemesanan.php" class="active">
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
                <span>Dashboard</span>  Data Pemesanan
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

        <div class="page-header">

            <h1>Data Pemesanan</h1>

            <p>
                Kelola dan pantau pesanan pelanggan PharmaTrack.
            </p>

        </div>


        <!-- NOTIFIKASI -->
        <?php if ($pesan === "berhasil") : ?>

            <div class="alert-pemesanan success">
                Pesanan berhasil dikonfirmasi dan sedang diproses.
            </div>

        <?php elseif ($pesan === "selesai") : ?>

            <div class="alert-pemesanan success">
                Pesanan berhasil diselesaikan.
            </div>

        <?php elseif ($pesan === "sudah_diproses") : ?>

            <div class="alert-pemesanan warning">
                Status pesanan sudah berubah atau tidak dapat diperbarui.
            </div>

        <?php elseif ($pesan === "admin_tidak_ditemukan") : ?>

            <div class="alert-pemesanan error">
                Data admin tidak ditemukan.
            </div>

        <?php elseif ($pesan === "id_kosong") : ?>

            <div class="alert-pemesanan error">
                ID pemesanan tidak ditemukan.
            </div>

        <?php elseif ($pesan === "gagal") : ?>

            <div class="alert-pemesanan error">
                Permintaan tidak valid. Silakan coba kembali.
            </div>

        <?php endif; ?>

        <div class="table-container">

            <table class="table-pemesanan">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Pemesanan</th>
                        <th>Tanggal Pemesanan</th>
                        <th>Nama Pelanggan</th>
                        <th>Admin</th>
                        <th>Total Pemesanan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($result) > 0) : ?>

                        <?php $no = 1; ?>

                        <?php while ($data = mysqli_fetch_assoc($result)) : ?>

                            <?php
                            $status = strtolower(trim($data["status_pemesanan"]));

                            $classStatus = "status-default";

                            if ($status === "menunggu") {
                                $classStatus = "status-menunggu";
                            } elseif ($status === "diproses") {
                                $classStatus = "status-diproses";
                            } elseif ($status === "selesai") {
                                $classStatus = "status-selesai";
                            } elseif ($status === "dibatalkan") {
                                $classStatus = "status-dibatalkan";
                            }
                            ?>

                            <tr>

                                <td><?= $no++; ?></td>

                                <td>
                                    <?= htmlspecialchars($data["id_pemesanan"]); ?>
                                </td>

                                <td>
                                    <?= date(
                                        "d-m-Y H:i",
                                        strtotime($data["tanggal_pemesanan"])
                                    ); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($data["nama_pelanggan"] ?? "-"); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($data["nama_admin"] ?? "-"); ?>
                                </td>

                                <td>
                                    Rp <?= number_format(
                                        $data["total_pemesanan"],
                                        0,
                                        ",",
                                        "."
                                    ); ?>
                                </td>

                                <td>
                                    <span class="status-badge <?= $classStatus; ?>">
                                        <?= htmlspecialchars($data["status_pemesanan"]); ?>
                                    </span>
                                </td>

                                <!-- AKSI -->
                                <td>

                                    <?php if ($status === "menunggu") : ?>

                                        <form method="POST" action="data_pemesanan.php" class="form-konfirmasi" onsubmit="return false;">

                                            <input type="hidden" name="konfirmasi" value="1">

                                            <input
                                                type="hidden"
                                                name="id_pemesanan"
                                                value="<?= htmlspecialchars($data["id_pemesanan"]); ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= htmlspecialchars($_SESSION["csrf_pemesanan"]); ?>"
                                            >

                                            <button
                                                type="button"
                                                class="btn-konfirmasi"
                                                onclick="bukaPopupKonfirmasi(this)"
                                            >
                                                Konfirmasi
                                            </button>

                                        </form>

                                    <?php elseif ($status === "diproses") : ?>

                                        <form method="POST" action="data_pemesanan.php" class="form-konfirmasi" onsubmit="return false;">

                                            <input type="hidden" name="selesaikan" value="1">

                                            <input
                                                type="hidden"
                                                name="id_pemesanan"
                                                value="<?= htmlspecialchars($data["id_pemesanan"]); ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= htmlspecialchars($_SESSION["csrf_pemesanan"]); ?>"
                                            >

                                            <button
                                                type="button"
                                                class="btn-selesai"
                                                onclick="bukaPopupSelesai(this)"
                                            >
                                                Selesaikan
                                            </button>

                                        </form>

                                    <?php else : ?>

                                        <span class="aksi-selesai">-</span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else : ?>

                        <tr>
                            <td colspan="8" class="data-kosong">
                                Belum ada data pemesanan.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </main>

</div>

<div class="popup-overlay" id="popupKonfirmasi">

    <div class="popup-konfirmasi">

        <div class="popup-icon">!</div>

        <h2>Konfirmasi Pesanan?</h2>

        <p>
            Apakah kamu yakin ingin mengonfirmasi pesanan ini?
            Pesanan akan berubah menjadi <strong>Diproses</strong>.
        </p>

        <div class="popup-actions">

            <button
                type="button"
                class="btn-batal"
                onclick="tutupPopupKonfirmasi()"
            >
                Batal
            </button>

            <button
                type="button"
                class="btn-popup-konfirmasi"
                onclick="kirimKonfirmasi()"
            >
                Ya, Konfirmasi
            </button>

        </div>

    </div>

</div>


<!-- POPUP SELESAIKAN -->
<div class="popup-overlay" id="popupSelesai">

    <div class="popup-konfirmasi">

        <div class="popup-icon">✓</div>

        <h2>Selesaikan Pesanan?</h2>

        <p>
            Apakah kamu yakin ingin menyelesaikan pesanan ini?
            Status pesanan akan berubah menjadi <strong>Selesai</strong>.
        </p>

        <div class="popup-actions">

            <button
                type="button"
                class="btn-batal"
                onclick="tutupPopupSelesai()"
            >
                Batal
            </button>

            <button
                type="button"
                class="btn-popup-konfirmasi"
                onclick="kirimSelesai()"
            >
                Ya, Selesaikan
            </button>

        </div>

    </div>

</div>


<script>

let formKonfirmasiAktif = null;

function bukaPopupKonfirmasi(button) {
    formKonfirmasiAktif = button.closest("form");

    document.getElementById("popupKonfirmasi").classList.add("show");

    document.body.style.overflow = "hidden";
}

function tutupPopupKonfirmasi() {
    document.getElementById("popupKonfirmasi").classList.remove("show");

    document.body.style.overflow = "";

    formKonfirmasiAktif = null;
}

function kirimKonfirmasi() {
    if (formKonfirmasiAktif) {
        formKonfirmasiAktif.onsubmit = null;
        formKonfirmasiAktif.submit();
    }
}


// POPUP SELESAIKAN
let formSelesaiAktif = null;

function bukaPopupSelesai(button) {
    formSelesaiAktif = button.closest("form");

    document.getElementById("popupSelesai").classList.add("show");

    document.body.style.overflow = "hidden";
}

function tutupPopupSelesai() {
    document.getElementById("popupSelesai").classList.remove("show");

    document.body.style.overflow = "";

    formSelesaiAktif = null;
}

function kirimSelesai() {
    if (formSelesaiAktif) {
        formSelesaiAktif.onsubmit = null;
        formSelesaiAktif.submit();
    }
}


document.getElementById("popupKonfirmasi").addEventListener("click", function(event) {
    if (event.target === this) {
        tutupPopupKonfirmasi();
    }
});

document.getElementById("popupSelesai").addEventListener("click", function(event) {
    if (event.target === this) {
        tutupPopupSelesai();
    }
});

document.addEventListener("keydown", function(event) {
    if (event.key === "Escape") {
        tutupPopupKonfirmasi();
        tutupPopupSelesai();
    }
});

</script>

</body>
</html>