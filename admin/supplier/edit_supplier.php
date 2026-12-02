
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

$error = "";

if (!isset($_GET["id"]) || trim($_GET["id"]) == "") {
    header("Location: data_supplier.php");
    exit;
}

$id_supplier = trim($_GET["id"]);

$query_supplier = mysqli_prepare($conn, "
    SELECT *
    FROM Supplier
    WHERE id_supplier = ?
");

mysqli_stmt_bind_param($query_supplier, "s", $id_supplier);
mysqli_stmt_execute($query_supplier);

$result_supplier = mysqli_stmt_get_result($query_supplier);
$supplier = mysqli_fetch_assoc($result_supplier);

mysqli_stmt_close($query_supplier);

if (!$supplier) {
    header("Location: data_supplier.php");
    exit;
}

$nama_supplier = $supplier["nama_supplier"];
$nama_perusahaan = $supplier["nama_perusahaan"];
$email = $supplier["email"];
$no_telepon = $supplier["no_telepon"];
$alamat = $supplier["alamat"];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nama_supplier = trim($_POST["nama_supplier"] ?? "");
    $nama_perusahaan = trim($_POST["nama_perusahaan"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $no_telepon = trim($_POST["no_telepon"] ?? "");
    $alamat = trim($_POST["alamat"] ?? "");

    if (
        $nama_supplier == "" ||
        $nama_perusahaan == "" ||
        $email == "" ||
        $no_telepon == "" ||
        $alamat == ""
    ) {
        $error = "Semua data wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } elseif (strlen($no_telepon) > 15) {
        $error = "Nomor telepon maksimal 15 karakter.";
    } else {

        $query_update = mysqli_prepare($conn, "
            UPDATE Supplier
            SET nama_supplier = ?,
                nama_perusahaan = ?,
                email = ?,
                no_telepon = ?,
                alamat = ?
            WHERE id_supplier = ?
        ");

        mysqli_stmt_bind_param(
            $query_update,
            "ssssss",
            $nama_supplier,
            $nama_perusahaan,
            $email,
            $no_telepon,
            $alamat,
            $id_supplier
        );

        try {

            if (mysqli_stmt_execute($query_update)) {
                $_SESSION["success_supplier"] = "Data Supplier Berhasil Diperbarui!";
                header("Location: data_supplier.php");
                exit;
            }

        } catch (mysqli_sql_exception $e) {

            if ($e->getCode() == 1062) {
                $error = "Email supplier sudah digunakan.";
            } else {
                $error = "Data supplier gagal diperbarui.";
            }
        }

        mysqli_stmt_close($query_update);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Supplier</title>
    <link rel="stylesheet" href="../../assets/css/form_supplier.css">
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
                <a href="../dashboard.php">
                    <span>▦</span> Dashboard
                </a>

                <a href="../obat/data_obat.php">
                    <span>💊</span> Data Obat
                </a>

                <a href="../kategori/data_kategori.php">
                    <span>▤</span> Kategori Obat
                </a>

                <a href="data_supplier.php" class="active">
                    <span>♧</span> Data Supplier
                </a>

                <a href="../pembelian/data_pembelian.php">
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
                    <span>Dashboard</span> Edit Supplier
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
                        <h2>Edit Data Supplier</h2>
                        <p>Perbarui informasi supplier yang ingin diubah</p>
                    </div>

                    <a href="data_supplier.php" class="btn-kembali">
                        Kembali ke Data Supplier
                    </a>
                </div>

                <?php if ($error != ""): ?>
                    <div class="alert-error">
                        <?= htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <div class="form-container">
                    <form action="" method="POST">
                        <div class="form-group">
                            <label>ID Supplier</label>
                            <input type="text" value="<?= htmlspecialchars($id_supplier); ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label>Nama Supplier</label>
                            <input type="text" name="nama_supplier" placeholder="Masukkan nama supplier" value="<?= htmlspecialchars($nama_supplier); ?>" maxlength="100" required>
                        </div>

                        <div class="form-group">
                            <label>Nama Perusahaan</label>
                            <input type="text" name="nama_perusahaan" placeholder="Masukkan nama perusahaan" value="<?= htmlspecialchars($nama_perusahaan); ?>" maxlength="100" required>
                        </div>

                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" placeholder="Masukkan email supplier" value="<?= htmlspecialchars($email); ?>" maxlength="100" required>
                        </div>

                        <div class="form-group">
                            <label>Nomor Telepon</label>
                            <input type="tel" name="no_telepon" placeholder="Masukkan nomor telepon" value="<?= htmlspecialchars($no_telepon); ?>" maxlength="15" required>
                        </div>

                        <div class="form-group">
                            <label>Alamat</label>
                            <textarea name="alamat" placeholder="Masukkan alamat lengkap supplier" rows="4" maxlength="255" required><?= htmlspecialchars($alamat); ?></textarea>
                        </div>

                        <div class="form-actions">
                            <a href="data_supplier.php" class="btn-batal">Batal</a>
                            <button type="submit" class="btn-simpan">Simpan Perubahan</button>
                        </div>

                    </form>
                </div>

            </div>
        </main>
    </div>

</body>
</html>
