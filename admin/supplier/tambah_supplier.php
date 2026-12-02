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

$nama_supplier = "";
$nama_perusahaan = "";
$email = "";
$no_telepon = "";
$alamat = "";

// Membuat ID supplier otomatis
$query_id = mysqli_query($conn, "
    SELECT id_supplier
    FROM Supplier
    WHERE id_supplier REGEXP '^S[0-9]+$'
    ORDER BY CAST(SUBSTRING(id_supplier, 2) AS UNSIGNED) DESC
    LIMIT 1
");

$data_id = mysqli_fetch_assoc($query_id);

if ($data_id) {
    $nomor = (int) substr($data_id["id_supplier"], 1) + 1;
} else {
    $nomor = 1;
}

$id_supplier = "S" . str_pad($nomor, 3, "0", STR_PAD_LEFT);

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

        $query_simpan = mysqli_prepare($conn, "
            INSERT INTO Supplier
            (id_supplier, nama_supplier, nama_perusahaan, email, no_telepon, alamat)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $query_simpan,
            "ssssss",
            $id_supplier,
            $nama_supplier,
            $nama_perusahaan,
            $email,
            $no_telepon,
            $alamat
        );

        try {

            if (mysqli_stmt_execute($query_simpan)) {
                $_SESSION["success_supplier"] = "Data Supplier Berhasil Ditambahkan!";
                header("Location: data_supplier.php");
                exit;
            }

        } catch (mysqli_sql_exception $e) {

            if ($e->getCode() == 1062) {
                $error = "ID Supplier sudah digunakan. Silakan coba kembali.";
            } else {
                $error = "Data supplier gagal ditambahkan.";
            }
        }

        mysqli_stmt_close($query_simpan);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Supplier</title>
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
                    <span>Dashboard</span> Tambah Supplier
                </div>

                <div class="topbar-b">
                    <h3>Tambah Supplier</h3>
                    <a href="data_supplier.php">Kembali ke Data Supplier</a>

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
                <h2>Tambah Data Supplier</h2>
                <p>Masukan informasi supplier yang akan ditambahkan</p>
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
                        <input type="text" name="nama_supplier" placeholder="Masukan nama supplier" value="<?= htmlspecialchars($nama_supplier); ?>" maxlength="100" required>
                    </div>

                    <div class="form-group">
                        <label>Nama Perusahaan</label>
                        <input type="text" name="nama_perusahaan" placeholder="Masukan nama perusahaan" value="<?= htmlspecialchars($nama_perusahaan); ?>" maxlength="100" required>
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" placeholder="Masukan email supplier" value="<?= htmlspecialchars($email); ?>" maxlength="100" required>
                    </div>

                    <div class="form-group">
                        <label>Nomor Telepon</label>
                        <input type="tel" name="no_telepon" placeholder="Masukan nomor telepon" value="<?= htmlspecialchars($no_telepon); ?>" maxlength="15" required>
                    </div>

                    <div class="form-group">
                        <label>Alamat</label>
                        <textarea name="alamat" placeholder="Masukan alamat lengkap supplier" rows="4" maxlength="255" required><?= htmlspecialchars($alamat); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <a href="data_supplier.php" class="btn-batal">Batal</a>
                        <button type="submit" class="btn-simpan">Simpan Supplier</button>
                    </div>

                </form>
            </div>

        </div>
  
       </main>
    </div>
    
</body>
</html>