
<?php
session_start();
require_once __DIR__ . "/../../config/koneksi.php";

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Admin") {
    header("Location: ../../auth/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] != "POST" || !isset($_POST["id_pembelian"])) {
    header("Location: data_pembelian.php");
    exit;
}

$id_pembelian = trim($_POST["id_pembelian"]);

if ($id_pembelian == "") {
    $_SESSION["error_batal_pembelian"] = "ID pembelian tidak valid.";
    header("Location: data_pembelian.php");
    exit;
}

mysqli_begin_transaction($conn);

try {
    // Memeriksa status pembelian
    $query_cek = mysqli_prepare($conn, "
        SELECT status_pembelian
        FROM PembelianStok_Obat
        WHERE id_pembelian = ?
        FOR UPDATE
    ");

    mysqli_stmt_bind_param($query_cek, "s", $id_pembelian);
    mysqli_stmt_execute($query_cek);

    $hasil = mysqli_stmt_get_result($query_cek);
    $pembelian = mysqli_fetch_assoc($hasil);

    mysqli_stmt_close($query_cek);

    if (!$pembelian) {
        throw new Exception("Data pembelian tidak ditemukan.");
    }

    if ($pembelian["status_pembelian"] != "Menunggu") {
        throw new Exception("Hanya pembelian dengan status Menunggu yang dapat dibatalkan.");
    }

    // Mengubah status pembelian
    $query_batal = mysqli_prepare($conn, "
        UPDATE PembelianStok_Obat
        SET status_pembelian = 'Dibatalkan'
        WHERE id_pembelian = ?
        AND status_pembelian = 'Menunggu'
    ");

    mysqli_stmt_bind_param($query_batal, "s", $id_pembelian);
    mysqli_stmt_execute($query_batal);

    if (mysqli_stmt_affected_rows($query_batal) == 0) {
        throw new Exception("Pembelian gagal dibatalkan. Silakan periksa kembali statusnya.");
    }

    mysqli_stmt_close($query_batal);

    mysqli_commit($conn);

    $_SESSION["success_batal_pembelian"] = "Pembelian berhasil dibatalkan.";

} catch (Throwable $e) {
    mysqli_rollback($conn);

    $_SESSION["error_batal_pembelian"] = $e->getMessage();
}

header("Location: data_pembelian.php");
exit;
