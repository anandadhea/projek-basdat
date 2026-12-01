
<?php
session_start();
require_once __DIR__ . "/../../config/koneksi.php";

if (!isset($_SESSION["id_user"])) {
    header("Location: ../../auth/login.php");
    exit;
}

if ($_SESSION["role"] != "Admin") {
    header("Location: ../../auth/login.php");
    exit;
}

if (!isset($_POST["id_kategori"]) || empty($_POST["id_kategori"])) {
    header("Location: data_kategori.php");
    exit;
}

$id_kategori = $_POST["id_kategori"];

// Mengambil data kategori
$query_kategori = mysqli_prepare($conn, "SELECT * FROM Kategori_Obat WHERE id_kategori = ?");

mysqli_stmt_bind_param($query_kategori, "s", $id_kategori);
mysqli_stmt_execute($query_kategori);

$result_kategori = mysqli_stmt_get_result($query_kategori);
$data_kategori = mysqli_fetch_assoc($result_kategori);

if (!$data_kategori) {
    echo "<script>
        alert('Data kategori tidak ditemukan!');
        window.location.href = 'data_kategori.php';
    </script>";
    exit;
}

// Mengecek apakah kategori masih digunakan oleh obat
$query_cek = mysqli_prepare($conn, "
    SELECT COUNT(*) AS jumlah FROM Obat WHERE id_kategori = ?");

mysqli_stmt_bind_param($query_cek, "s", $id_kategori);
mysqli_stmt_execute($query_cek);

$result_cek = mysqli_stmt_get_result($query_cek);
$data_cek = mysqli_fetch_assoc($result_cek);

if ($data_cek["jumlah"] > 0) {
    echo "<script>
        alert('Kategori tidak dapat dihapus karena masih digunakan oleh data obat!');
        window.location.href = 'data_kategori.php';
    </script>";
    exit;
}

// Menghapus kategori
$query_hapus = mysqli_prepare($conn, "DELETE FROM Kategori_Obat WHERE id_kategori = ?");

mysqli_stmt_bind_param($query_hapus, "s", $id_kategori);

if (mysqli_stmt_execute($query_hapus)) {
    echo "<script>
        alert('Kategori berhasil dihapus!');
        window.location.href = 'data_kategori.php';
    </script>";
} else {
    echo "<script>
        alert('Kategori gagal dihapus!');
        window.location.href = 'data_kategori.php';
    </script>";
}

mysqli_stmt_close($query_kategori);
mysqli_stmt_close($query_cek);
mysqli_stmt_close($query_hapus);

exit;
?>
