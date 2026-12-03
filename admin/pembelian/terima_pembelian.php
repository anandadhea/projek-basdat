
<?php
session_start();
require_once __DIR__ . "/../../config/koneksi.php";

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Admin") {
    header("Location: ../../auth/login.php");
    exit;
}

$error = "";

$id_pembelian = trim($_GET["id"] ?? $_POST["id_pembelian"] ?? "");
$tanggal_kedatangan = date("Y-m-d");
$tanggal_kadaluarsa_post = $_POST["tanggal_kadaluarsa"] ?? [];

if ($id_pembelian == "") {
    die("ID pembelian tidak ditemukan.");
}

// Mengambil informasi pembelian
$query_pembelian = mysqli_prepare($conn, "
    SELECT
        p.id_pembelian,
        p.tanggal_pembelian,
        p.status_pembelian,
        s.nama_supplier
    FROM PembelianStok_Obat p
    JOIN Supplier s ON p.id_supplier = s.id_supplier
    WHERE p.id_pembelian = ?
");

mysqli_stmt_bind_param($query_pembelian, "s", $id_pembelian);
mysqli_stmt_execute($query_pembelian);

$hasil_pembelian = mysqli_stmt_get_result($query_pembelian);
$pembelian = mysqli_fetch_assoc($hasil_pembelian);

mysqli_stmt_close($query_pembelian);

if (!$pembelian) {
    die("Data pembelian tidak ditemukan.");
}

if ($pembelian["status_pembelian"] != "Menunggu") {
    die("Pembelian ini tidak dapat diterima karena statusnya bukan Menunggu.");
}

// Mengambil detail obat yang dibeli
function ambilDetailPembelian(mysqli $conn, string $id_pembelian) {
    $query = mysqli_prepare($conn, "
        SELECT
            dp.id_detail_pembelian,
            dp.id_obat,
            dp.jumlah_beli,
            dp.harga_beli,
            o.nama_obat
        FROM Detail_Pembelian dp
        JOIN Obat o ON dp.id_obat = o.id_obat
        WHERE dp.id_pembelian = ?
        ORDER BY dp.id_detail_pembelian ASC
    ");

    mysqli_stmt_bind_param($query, "s", $id_pembelian);
    mysqli_stmt_execute($query);

    $hasil = mysqli_stmt_get_result($query);
    $data = [];

    while ($row = mysqli_fetch_assoc($hasil)) {
        $data[] = $row;
    }

    mysqli_stmt_close($query);

    return $data;
}

$detail_pembelian = ambilDetailPembelian($conn, $id_pembelian);

// Memproses penerimaan pembelian
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $tanggal_kedatangan = trim($_POST["tanggal_kedatangan"] ?? "");

    $format_tanggal = DateTime::createFromFormat(
        "!Y-m-d",
        $tanggal_kedatangan
    );

    if (
        !$format_tanggal ||
        $format_tanggal->format("Y-m-d") != $tanggal_kedatangan
    ) {
        $error = "Tanggal kedatangan tidak valid.";
    } elseif (empty($detail_pembelian)) {
        $error = "Detail pembelian tidak ditemukan.";
    } else {

        mysqli_begin_transaction($conn);

        try {

            // Mengunci transaksi agar tidak diterima dua kali
            $cek_status = mysqli_prepare($conn, "
                SELECT status_pembelian
                FROM PembelianStok_Obat
                WHERE id_pembelian = ?
                FOR UPDATE
            ");

            mysqli_stmt_bind_param(
                $cek_status,
                "s",
                $id_pembelian
            );

            mysqli_stmt_execute($cek_status);

            $hasil_status = mysqli_stmt_get_result($cek_status);
            $data_status = mysqli_fetch_assoc($hasil_status);

            mysqli_stmt_close($cek_status);

            if (!$data_status || $data_status["status_pembelian"] != "Menunggu") {
                throw new Exception("Pembelian sudah diproses atau tidak ditemukan.");
            }

            // Mengambil ulang detail pembelian
            $detail_pembelian = ambilDetailPembelian(
                $conn,
                $id_pembelian
            );

            if (empty($detail_pembelian)) {
                throw new Exception("Detail pembelian tidak ditemukan.");
            }

            $tanggal_post = $_POST["tanggal_kadaluarsa"] ?? [];

            if (
                !is_array($tanggal_post) ||
                count($tanggal_post) != count($detail_pembelian)
            ) {
                throw new Exception("Tanggal kedaluwarsa setiap obat harus diisi.");
            }

            // Menyiapkan query batch
            $query_batch = mysqli_prepare($conn, "
                INSERT INTO Batch_Obat
                (
                    id_batch,
                    id_detail_pembelian,
                    tanggal_kedatangan,
                    tanggal_kadaluarsa,
                    jumlah_awal,
                    stok_tersisa
                )
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            // Mengambil nomor batch terakhir
            $query_id_batch = mysqli_query($conn, "
                SELECT id_batch
                FROM Batch_Obat
                WHERE id_batch REGEXP '^B[0-9]+$'
                ORDER BY CAST(SUBSTRING(id_batch, 2) AS UNSIGNED) DESC
                LIMIT 1
                FOR UPDATE
            ");

            if (!$query_id_batch) {
                throw new Exception(mysqli_error($conn));
            }

            $data_batch = mysqli_fetch_assoc($query_id_batch);

            $nomor_batch = $data_batch
                ? (int) substr($data_batch["id_batch"], 1) + 1
                : 1;

            // Membuat satu batch untuk setiap detail pembelian
            foreach ($detail_pembelian as $detail) {

                $id_detail = $detail["id_detail_pembelian"];

                $kadaluarsa = trim($tanggal_post[$id_detail] ?? "");

                $format_kadaluarsa = DateTime::createFromFormat(
                    "!Y-m-d",
                    $kadaluarsa
                );

                if (
                    !$format_kadaluarsa ||
                    $format_kadaluarsa->format("Y-m-d") != $kadaluarsa ||
                    $kadaluarsa <= $tanggal_kedatangan
                ) {
                    throw new Exception(
                        "Tanggal kedaluwarsa " .
                        $detail["nama_obat"] .
                        " tidak valid atau harus setelah tanggal kedatangan."
                    );
                }

                // Memastikan detail belum memiliki batch
                $cek_batch = mysqli_prepare($conn, "
                    SELECT id_batch
                    FROM Batch_Obat
                    WHERE id_detail_pembelian = ?
                ");

                mysqli_stmt_bind_param(
                    $cek_batch,
                    "s",
                    $id_detail
                );

                mysqli_stmt_execute($cek_batch);

                $hasil_batch = mysqli_stmt_get_result($cek_batch);
                $batch_ada = mysqli_fetch_assoc($hasil_batch);

                mysqli_stmt_close($cek_batch);

                if ($batch_ada) {
                    throw new Exception(
                        "Batch untuk obat " .
                        $detail["nama_obat"] .
                        " sudah pernah dibuat."
                    );
                }

                $id_batch = "B" . str_pad(
                    $nomor_batch,
                    3,
                    "0",
                    STR_PAD_LEFT
                );

                $jumlah_awal = (int) $detail["jumlah_beli"];
                $stok_tersisa = $jumlah_awal;

                mysqli_stmt_bind_param(
                    $query_batch,
                    "ssssii",
                    $id_batch,
                    $id_detail,
                    $tanggal_kedatangan,
                    $kadaluarsa,
                    $jumlah_awal,
                    $stok_tersisa
                );

                mysqli_stmt_execute($query_batch);

                $nomor_batch++;
            }

            mysqli_stmt_close($query_batch);

            // Mengubah status pembelian menjadi Selesai
            $update_status = mysqli_prepare($conn, "
                UPDATE PembelianStok_Obat
                SET status_pembelian = 'Selesai'
                WHERE id_pembelian = ?
                AND status_pembelian = 'Menunggu'
            ");

            mysqli_stmt_bind_param(
                $update_status,
                "s",
                $id_pembelian
            );

            mysqli_stmt_execute($update_status);

            if (mysqli_stmt_affected_rows($update_status) != 1) {
                throw new Exception("Status pembelian gagal diperbarui.");
            }

            mysqli_stmt_close($update_status);

            mysqli_commit($conn);

            $_SESSION["success_terima_pembelian"] =
                "Pembelian berhasil diterima dan data batch berhasil dibuat.";

            header("Location: data_pembelian.php");
            exit;

        } catch (Throwable $e) {

            mysqli_rollback($conn);

            $error = "Penerimaan pembelian gagal: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terima Pembelian - PharmaTrack</title>
    <link rel="stylesheet" href="../../assets/css/form_pembelian.css">
</head>

<body class="admin-dashboard">

<div class="dashboard-container">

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
            <a href="data_pembelian.php" class="active"><span>🛒</span> Pembelian Stok Obat</a>
            <a href="../batch/data_batch.php"><span>▣</span> Batch Obat</a>
            <a href="../pemesanan/data_pemesanan.php"><span>▤</span> Data Pemesanan</a>
            <a href="../pengeluaran/data_pengeluaran.php"><span>↗</span> Pengeluaran Stok</a>
            <a href="../../pelanggan/data_pelanggan.php"><span>♙</span> Data Pelanggan</a>
            <a href="../kelola_admin.php"><span>♙</span> Kelola Admin</a>
        </nav>
    </aside>

    <main class="main-content">

        <div class="topbar">
            <div class="breadcrumb">
                <span>Dashboard</span> / Terima Pembelian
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

            <div class="page-header">
                <div>
                    <h2>Terima Pembelian</h2>
                    <p>Catat penerimaan obat dan tanggal kedaluwarsa setiap batch.</p>
                </div>

                <a href="data_pembelian.php" class="btn-kembali">
                    Kembali
                </a>
            </div>

            <?php if ($error != "") : ?>
                <div class="alert-error">
                    <?= htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="form-container">

                <div class="detail-section">
                    <h3>Informasi Pembelian</h3>

                    <div class="form-group">
                        <label>ID Pembelian</label>
                        <input type="text"
                            value="<?= htmlspecialchars($pembelian["id_pembelian"]); ?>"
                            readonly>
                    </div>

                    <div class="form-group">
                        <label>Supplier</label>
                        <input type="text"
                            value="<?= htmlspecialchars($pembelian["nama_supplier"]); ?>"
                            readonly>
                    </div>

                    <div class="form-group">
                        <label>Tanggal Pembelian</label>
                        <input type="text"
                            value="<?= date("d-m-Y", strtotime($pembelian["tanggal_pembelian"])); ?>"
                            readonly>
                    </div>
                </div>

                <form method="POST" action="">

                    <input type="hidden" name="id_pembelian"
                        value="<?= htmlspecialchars($id_pembelian); ?>">

                    <div class="detail-section">

                        <h3>Informasi Penerimaan</h3>

                        <div class="form-group">
                            <label>Tanggal Kedatangan</label>
                            <input
                                type="date"
                                name="tanggal_kedatangan"
                                value="<?= htmlspecialchars($tanggal_kedatangan); ?>"
                                required>
                        </div>

                    </div>

                    <div class="detail-section">

                        <h3>Daftar Obat yang Diterima</h3>

                        <?php if (empty($detail_pembelian)) : ?>

                            <p>Belum ada detail obat pada pembelian ini.</p>

                        <?php else : ?>

                            <?php foreach ($detail_pembelian as $detail) : ?>

                                <div class="obat-item">

                                    <div class="form-group">
                                        <label>Nama Obat</label>
                                        <input type="text"
                                            value="<?= htmlspecialchars($detail["nama_obat"]); ?>"
                                            readonly>
                                    </div>

                                    <div class="form-group">
                                        <label>Jumlah Diterima</label>
                                        <input type="number"
                                            value="<?= (int) $detail["jumlah_beli"]; ?>"
                                            readonly>
                                    </div>

                                    <div class="form-group">
                                        <label>Tanggal Kedaluwarsa</label>
                                        <input
                                            type="date"
                                            name="tanggal_kadaluarsa[<?= htmlspecialchars($detail["id_detail_pembelian"]); ?>]"
                                            value="<?= htmlspecialchars($tanggal_kadaluarsa_post[$detail["id_detail_pembelian"]] ?? ""); ?>"
                                            required>
                                    </div>

                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>

                    <div class="form-actions">
                        <a href="data_pembelian.php" class="btn-batal">
                            Batal
                        </a>

                        <button
                            type="submit"
                            class="btn-simpan"
                            <?= empty($detail_pembelian) ? "disabled" : ""; ?>>
                            Konfirmasi Penerimaan
                        </button>
                    </div>

                </form>

            </div>

        </div>

    </main>

</div>

</body>
</html>
