
<?php
session_start();
require_once __DIR__ . "/../../config/koneksi.php";

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Admin") {
    header("Location: ../../auth/login.php");
    exit;
}

$error = "";

// Proses tambah kategori
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $kategori = trim($_POST["kategori"]);
    $deskripsi = trim($_POST["deskripsi"]);

    if ($kategori == "") {
        $error = "Nama kategori wajib diisi.";
    } else {
        // Cek apakah nama kategori sudah ada
        $cek = mysqli_prepare($conn, "SELECT id_kategori FROM Kategori_Obat WHERE kategori = ?");
        mysqli_stmt_bind_param($cek, "s", $kategori);
        mysqli_stmt_execute($cek);
        $hasil_cek = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil_cek) > 0) {
            $error = "Nama kategori sudah tersedia.";
        } else {
            // Mengambil ID kategori terakhir
            $query_id = mysqli_query($conn, "
                SELECT id_kategori
                FROM Kategori_Obat
                WHERE id_kategori REGEXP '^K[0-9]+$'
                ORDER BY CAST(SUBSTRING(id_kategori, 2) AS UNSIGNED) DESC
                LIMIT 1
            ");

            $data_id = mysqli_fetch_assoc($query_id);

            if ($data_id) {
                $nomor = (int) substr($data_id["id_kategori"], 1) + 1;
            } else {
                $nomor = 1;
            }

            $id_kategori = "K" . str_pad($nomor, 3, "0", STR_PAD_LEFT);

            $query = mysqli_prepare($conn, "
                INSERT INTO Kategori_Obat (id_kategori, kategori, deskripsi)
                VALUES (?, ?, ?)
            ");

            mysqli_stmt_bind_param(
                $query,
                "sss",
                $id_kategori,
                $kategori,
                $deskripsi
            );

            if (mysqli_stmt_execute($query)) {
                header("Location: data_kategori.php");
                exit;
            } else {
                $error = "Kategori gagal ditambahkan: " . mysqli_error($conn);
            }
        }
    }
}
?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Kategori - PharmaTrack</title>
    <link rel="stylesheet" href="../../assets/css/form_kategori.css">
</head>

<body class="admin-dashboard">

    <div class="dashboard-container">

        <!-- SIDEBAR -->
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

                <a href="../supplier/data_supplier.php">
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
                <span>Dashboard</span> Tambah Kategori Obat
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
                        <h1>Tambah Kategori Obat</h1>
                        <p>Tambahkan kategori obat baru ke dalam sistem.</p>
                    </div>
                    <a href="data_kategori.php" class="btn-kembali">Kembali ke Kategori Obat</a>
                </div>

                <div class="form-container">

                    <?php if ($error != ""): ?>
                        <div class="alert-error">
                            <?= htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">

                        <div class="form-group">
                            <label for="kategori">Nama Kategori</label>

                            <input type="text" id="kategori" name="kategori" maxlength="50" placeholder="Masukkan nama kategori"
                             value="<?= htmlspecialchars($_POST["kategori"] ?? ""); ?>"required>
                        </div>

                        <div class="form-group">
                            <label for="deskripsi">Deskripsi</label>

                            <textarea id="deskripsi" name="deskripsi" maxlength="255" rows="4" placeholder="Masukkan deskripsi kategori">
                            <?= htmlspecialchars($_POST["deskripsi"] ?? ""); ?></textarea>
                        </div>

                        <div class="form-actions">
                            <a href="data_kategori.php" class="btn-batal">Batal</a>

                            <button type="submit" class="btn-simpan">
                                Simpan Kategori
                            </button>
                        </div>

                    </form>

                </div>

            </section>

        </main>

    </div>

</body>
</html>
