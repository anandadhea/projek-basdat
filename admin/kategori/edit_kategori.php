<?php
session_start();
require_once __DIR__ . "/../../config/koneksi.php";

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Admin") {
    header("Location: ../../auth/login.php");
    exit;
}

$error = "";

if (!isset($_GET["id"]) || $_GET["id"] == "") {
    header("Location: data_kategori.php");
    exit;
}

$id_kategori = $_GET["id"];

$query_kategori = mysqli_prepare($conn, "SELECT * FROM Kategori_Obat WHERE id_kategori = ?");

mysqli_stmt_bind_param($query_kategori, "s", $id_kategori);
mysqli_stmt_execute($query_kategori);

$hasil_kategori = mysqli_stmt_get_result($query_kategori);
$data_kategori = mysqli_fetch_assoc($hasil_kategori);

if (!$data_kategori) {
    header("Location: data_kategori.php");
    exit;
}

$kategori = $data_kategori["kategori"];
$deskripsi = $data_kategori["deskripsi"] ?? "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $kategori = trim($_POST["kategori"]);
    $deskripsi = trim($_POST["deskripsi"]);

    if ($kategori == "") {
        $error = "Nama kategori wajib diisi.";
    } else {
        $cek = mysqli_prepare($conn, " SELECT id_kategori FROM Kategori_Obat WHERE kategori = ? AND id_kategori != ?");

        mysqli_stmt_bind_param($cek, "ss", $kategori, $id_kategori);
        mysqli_stmt_execute($cek);

        $hasil_cek = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil_cek) > 0) {
            $error = "Nama kategori sudah tersedia.";
        } else {
            $query_update = mysqli_prepare($conn, "
                UPDATE Kategori_Obat SET kategori = ?, deskripsi = ? WHERE id_kategori = ?");

            mysqli_stmt_bind_param(
                $query_update,
                "sss",
                $kategori,
                $deskripsi,
                $id_kategori
            );

            if (mysqli_stmt_execute($query_update)) {
                header("Location: data_kategori.php");
                exit;
            } else {
                $error = "Kategori gagal diperbarui: " . mysqli_error($conn);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Kategori</title>
    <link rel="stylesheet" href="../../assets/css/form_kategori.css">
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

                <a href="data_kategori.php" class="active">
                    <span>▤</span> Kategori Obat
                </a>

                <a href="..//supplier/data_supplier.php">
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

            <div class="sidebar-bottom">
                <a href="../../auth/logout.php">Logout</a>
            </div>

        </aside>

        <main class="main-content">
            <div class="topbar">
            <div class="breadcrumb">
                <span>Dashboard</span> Edit Kategori Obat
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

        <section class="page-content">
            <div class="page-header">
                <div>
                    <h1>Edit Kategori Obat</h1>
                    <p>Perbarui informasi kategori obat yang sudah tersedia.</p>
                </div>
                <a href="data_kategori.php" class="btn-kembali">Kembali ke Kategori Obat</a>
            </div>

            <div class="form-container">

               <?php if ($error != ""): ?>
                    <div class="lert-error">
                        <?= htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="kategori">Nama Kategori</label>
                        <input type="text" id="kategori" name="kategori" maxlength="50" placeholder="Masukan nama kategori"
                        value="<?= htmlspecialchars($kategori); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="deskripsi">Deskripsi</label>
                        <textarea id="deskripsi" name="deskripsi" maxlength="255" rows="4" placeholder="Masukan deskripsi kategori">
                            <?= htmlspecialchars($deskripsi); ?>
                        </textarea>
                    </div>

                    <div class="form-actions">
                        <a href="data_kategori.php" class="btn-batal">Batal</a>

                        <button type="submit" class="btn-simpan">Simpan Perubahan</button>
                    </div>

                </form>
            </div>

        </section>

        </main>
        
    </div>
    
</body>
</html>