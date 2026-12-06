<?php
session_start();
require_once __DIR__ . "/../../config/koneksi.php";

// MENGECEK LOGIN ADMIN
if (
    !isset($_SESSION["id_user"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "Admin"
) {
    header("Location: ../login.php");
    exit;
}

// TOKEN KEAMANAN FORM
if (empty($_SESSION["csrf_pemesanan"])) {
    $_SESSION["csrf_pemesanan"] = bin2hex(random_bytes(32));
}

$pesan = "";


// PROSES KONFIRMASI PESANAN
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["konfirmasi"])) {

    $id_pemesanan = trim($_POST["id_pemesanan"] ?? "");
    $token = $_POST["csrf_token"] ?? "";

    // CEK DATA FORM
    if ($id_pemesanan === "") {
        header("Location: data_pemesanan.php?pesan=id_kosong");
        exit;
    }

    // CEK TOKEN KEAMANAN
    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_pemesanan"], $token)
    ) {
        header("Location: data_pemesanan.php?pesan=gagal");
        exit;
    }

    // MENGAMBIL ID ADMIN YANG SEDANG LOGIN
    $stmt_admin = $conn->prepare("
        SELECT id_admin
        FROM Admin
        WHERE id_user = ?
    ");

    if (!$stmt_admin) {
        die("Gagal menyiapkan query admin: " . $conn->error);
    }

    $stmt_admin->bind_param("s", $_SESSION["id_user"]);
    $stmt_admin->execute();

    $result_admin = $stmt_admin->get_result();
    $data_admin = $result_admin->fetch_assoc();

    $stmt_admin->close();

    if (!$data_admin) {
        header("Location: data_pemesanan.php?pesan=admin_tidak_ditemukan");
        exit;
    }

    $id_admin = $data_admin["id_admin"];

    // UPDATE STATUS PEMESANAN
    $stmt_konfirmasi = $conn->prepare("
        UPDATE Pemesanan
        SET
            id_admin = ?,
            status_pemesanan = 'Diproses'
        WHERE id_pemesanan = ?
        AND LOWER(TRIM(status_pemesanan)) = 'menunggu'
    ");

    if (!$stmt_konfirmasi) {
        die("Gagal menyiapkan query konfirmasi: " . $conn->error);
    }

    $stmt_konfirmasi->bind_param(
        "ss",
        $id_admin,
        $id_pemesanan
    );

    if (!$stmt_konfirmasi->execute()) {
        die("Gagal memperbarui pesanan: " . $stmt_konfirmasi->error);
    }

    $jumlah_diubah = $stmt_konfirmasi->affected_rows;

    $stmt_konfirmasi->close();

    if ($jumlah_diubah > 0) {
        header("Location: data_pemesanan.php?pesan=berhasil");
        exit;
    }

    header("Location: data_pemesanan.php?pesan=sudah_diproses");
    exit;
}


// NOTIFIKASI
if (isset($_GET["pesan"])) {

    if ($_GET["pesan"] === "berhasil") {
        $pesan = "Pesanan berhasil dikonfirmasi dan sekarang sedang diproses.";
    } elseif ($_GET["pesan"] === "sudah_diproses") {
        $pesan = "Pesanan sudah diproses atau tidak ditemukan.";
    } elseif ($_GET["pesan"] === "admin_tidak_ditemukan") {
        $pesan = "Data admin yang sedang login tidak ditemukan.";
    } elseif ($_GET["pesan"] === "id_kosong") {
        $pesan = "ID pemesanan tidak terkirim. Silakan coba kembali.";
    } elseif ($_GET["pesan"] === "gagal") {
        $pesan = "Permintaan konfirmasi tidak valid. Silakan coba kembali.";
    }
}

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

    <title>Data Pemesanan - PharmaTrack</title>

    <link rel="stylesheet" href="../../assets/css/pemesanan.css">
</head>

<body>

<div class="dashboard-container">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="sidebar-logo">
            <img src="../../assets/images/logo.png" alt="Logo PharmaTrack">
            <span>PharmaTrack</span>
        </div>

        <p class="menu-title">MENU UTAMA</p>

        <nav>
            <a href="../dashboard.php"><span>▦</span> Dashboard</a>
            <a href="../obat/data_obat.php"><span>💊</span> Data Obat</a>
            <a href="../kategori/data_kategori.php"><span>▤</span> Kategori Obat</a>
            <a href="../supplier/data_supplier.php"><span>♧</span> Data Supplier</a>
            <a href="../pembelian/data_pembelian.php"><span>🛒</span> Pembelian Stok Obat</a>
            <a href="../batch/data_batch.php"><span>▣</span> Batch Obat</a>
            <a href="data_pemesanan.php" class="active"><span>▤</span> Data Pemesanan</a>
            <a href="../pengeluaran/data_pengeluaran.php"><span>↗</span> Pengeluaran Stok</a>
            <a href="../../pelanggan/data_pelanggan.php"><span>♙</span> Data Pelanggan</a>
            <a href="../kelola_admin.php"><span>♙</span> Kelola Admin</a>
        </nav>

    </aside>

    <main class="main-content">

        <div class="pemesanan-container">

            <div class="page-header">

                <div>
                    <p class="breadcrumb">Dashboard / Pemesanan</p>

                    <h1>Data Pemesanan</h1>

                    <p class="subtitle">
                        Kelola dan pantau seluruh pemesanan pelanggan PharmaTrack.
                    </p>
                </div>

                <div class="header-label">
                    Manajemen Pemesanan
                </div>

            </div>

            <div class="pemesanan-content">

                <div class="content-header">

                    <div>
                        <h2>Daftar Pemesanan</h2>

                        <p>
                            Berikut merupakan daftar pemesanan pelanggan PharmaTrack.
                        </p>
                    </div>

                </div>

                <?php if ($pesan !== "") : ?>

                    <div class="alert-pemesanan">
                        <?= htmlspecialchars($pesan); ?>
                    </div>

                <?php endif; ?>

                <div class="table-container">

                    <table>

                        <thead>
                            <tr>
                                <th>No</th>
                                <th>ID Pemesanan</th>
                                <th>Nama Pelanggan</th>
                                <th>Admin</th>
                                <th>Tanggal Pemesanan</th>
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

                                    $status_class = "status-lain";

                                    if ($status == "menunggu") {
                                        $status_class = "status-menunggu";
                                    } elseif ($status == "diproses") {
                                        $status_class = "status-diproses";
                                    } elseif ($status == "selesai") {
                                        $status_class = "status-selesai";
                                    } elseif ($status == "dibatalkan") {
                                        $status_class = "status-dibatalkan";
                                    }
                                    ?>

                                    <tr>

                                        <td><?= $no++; ?></td>

                                        <td>
                                            <?= htmlspecialchars($data["id_pemesanan"]); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($data["nama_pelanggan"] ?? "-"); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($data["nama_admin"] ?? "-"); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($data["tanggal_pemesanan"]); ?>
                                        </td>

                                        <td>
                                            Rp <?= number_format(
                                                $data["total_pemesanan"],
                                                0,
                                                ',',
                                                '.'
                                            ); ?>
                                        </td>

                                        <td>
                                            <span class="status <?= $status_class; ?>">
                                                <?= htmlspecialchars($data["status_pemesanan"]); ?>
                                            </span>
                                        </td>

                                        <td>

                                            <?php if ($status == "menunggu") : ?>

                                                <form
                                                    method="POST"
                                                    action="data_pemesanan.php"
                                                    class="form-konfirmasi"
                                                    onsubmit="return false;"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="konfirmasi"
                                                    value="selesai">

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

                                            <?php else : ?>

                                                <span class="aksi-selesai">-</span>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else : ?>

                                <tr>
                                    <td colspan="8" class="empty-data">
                                        Belum ada data pemesanan.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </main>

</div>

<div class="popup-overlay" id="popupKonfirmasi">

    <div class="popup-konfirmasi">

        <div class="popup-icon">
            📦
        </div>

        <h2>Konfirmasi Pesanan?</h2>

        <p>
            Apakah kamu yakin ingin mengonfirmasi pesanan ini?
            Status pesanan akan berubah menjadi
            <strong>Diproses</strong>.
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

<script>

let formKonfirmasiAktif = null;

function bukaPopupKonfirmasi(button) {

    formKonfirmasiAktif = button.closest("form");

    document
        .getElementById("popupKonfirmasi")
        .classList.add("show");

    document.body.style.overflow = "hidden";
}

function tutupPopupKonfirmasi() {

    document
        .getElementById("popupKonfirmasi")
        .classList.remove("show");

    document.body.style.overflow = "";

    formKonfirmasiAktif = null;
}

function kirimKonfirmasi() {

    if (formKonfirmasiAktif) {
        formKonfirmasiAktif.onsubmit = null;
        formKonfirmasiAktif.submit();
    }
}

document.getElementById("popupKonfirmasi").addEventListener("click", function(event) {

    if (event.target === this) {
        tutupPopupKonfirmasi();
    }

});

document.addEventListener("keydown", function(event) {

    if (event.key === "Escape") {
        tutupPopupKonfirmasi();
    }

});

</script>

</body>
</html>

