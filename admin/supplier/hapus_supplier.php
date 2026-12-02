<?php
session_start();
require_once __DIR__ . "/../../config/koneksi.php";

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Admin") {
    header("Location: ../../auth/login.php");
    exit;
}

if (!isset($_GET["id"]) || trim($_GET["id"]) == "") {
    header("Location: data_supplier.php");
    exit;
}

$id_supplier = trim($_GET["id"]);

$query = mysqli_prepare($conn, "DELETE FROM Supplier WHERE id_supplier = ?");

mysqli_stmt_bind_param($query, "s", $id_supplier);

try {
    mysqli_stmt_execute($query);

    if (mysqli_stmt_affected_rows($query) > 0) {
        $_SESSION["success_supplier"] = "Data supplier berhasil dihapus.";
    } else {
        $_SESSION["error_supplier"] = "Data supplier tidak ditemukan.";
    }

} catch (mysqli_sql_exception $e) {
    if ($e->getCode() == 1451) {
        $_SESSION["error_supplier"] = "Data supplier tidak dapat dihapus karena sudah digunakan dalam transaksi pembelian.";
    } else {
        $_SESSION["error_supplier"] = "Terjadi kesalahan saat menghapus data supplier.";
    }
}

mysqli_stmt_close($query);

header("Location: data_supplier.php");
exit;
