
<?php
session_start();
require_once __DIR__ . "/../../config/koneksi.php";

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Admin") {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET["id"]) || trim($_GET["id"]) == "") {
    header("Location: data_obat.php");
    exit;
}

$id_obat = trim($_GET["id"]);

$query = mysqli_prepare($conn, "DELETE FROM Obat WHERE id_obat = ?");

mysqli_stmt_bind_param($query, "s", $id_obat);

try {
    mysqli_stmt_execute($query);

    if (mysqli_stmt_affected_rows($query) > 0) {
        $_SESSION["success_obat"] = "Data obat berhasil dihapus.";
    } else {
        $_SESSION["error_obat"] = "Data obat tidak ditemukan.";
    }

} catch (mysqli_sql_exception $e) {
    if ($e->getCode() == 1451) {
        $_SESSION["error_obat"] = "Obat tidak dapat dihapus karena sudah digunakan dalam transaksi atau memiliki data terkait.";
    } else {
        $_SESSION["error_obat"] = "Terjadi kesalahan saat menghapus data obat.";
    }
}

mysqli_stmt_close($query);

header("Location: data_obat.php");
exit;
