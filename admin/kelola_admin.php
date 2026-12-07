
<?php
session_start();
require_once __DIR__ . "/../config/koneksi.php";

// Memastikan hanya admin yang login
if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Admin") {
    header("Location: login.php");
    exit;
}

// Memastikan admin sudah disetujui
$cek_admin = mysqli_prepare($conn,
    "SELECT status_admin FROM Admin WHERE id_user = ?"
);

mysqli_stmt_bind_param($cek_admin, "s", $_SESSION["id_user"]);
mysqli_stmt_execute($cek_admin);

$hasil_cek = mysqli_stmt_get_result($cek_admin);
$data_admin = mysqli_fetch_assoc($hasil_cek);

if (!$data_admin || $data_admin["status_admin"] != "Disetujui") {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Proses persetujuan dan penolakan
$pesan = "";
$jenis_pesan = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id_admin = $_POST["id_admin"] ?? "";
    $aksi = $_POST["aksi"] ?? "";

    if ($aksi == "setujui") {
        $status_baru = "Disetujui";
    } elseif ($aksi == "tolak") {
        $status_baru = "Ditolak";
    } else {
        $status_baru = "";
    }

    if ($status_baru != "") {

        $query_update = mysqli_prepare($conn,
            "UPDATE Admin
             SET status_admin = ?
             WHERE id_admin = ?
             AND status_admin = 'Menunggu'
             AND id_user != ?"
        );

        mysqli_stmt_bind_param(
            $query_update,
            "sss",
            $status_baru,
            $id_admin,
            $_SESSION["id_user"]
        );

        if (
            mysqli_stmt_execute($query_update) &&
            mysqli_stmt_affected_rows($query_update) > 0
        ) {
            $pesan = "Pendaftaran admin berhasil diperbarui.";
            $jenis_pesan = "success";
        } else {
            $pesan = "Pendaftaran tidak ditemukan atau sudah diproses.";
            $jenis_pesan = "error";
        }

    } else {
        $pesan = "Aksi tidak valid.";
        $jenis_pesan = "error";
    }
}

// Mengambil data admin yang menunggu persetujuan
$query = "SELECT
            a.id_admin,
            u.nama,
            u.username,
            u.email,
            a.nomor_telepon,
            a.tanggal_lahir
          FROM Admin a
          JOIN Users u ON a.id_user = u.id_user
          WHERE a.status_admin = 'Menunggu'
          ORDER BY a.id_admin ASC";

$hasil = mysqli_query($conn, $query);
$total_menunggu = mysqli_num_rows($hasil);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kelola Admin - PharmaTrack</title>

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/kelola_admin.css">
</head>

<body class="admin-dashboard">

<div class="dashboard-container">

    <aside class="sidebar">

        <div class="sidebar-logo">
            <img src="../assets/images/logo.png" alt="Logo PharmaTrack">
            <span>PharmaTrack</span>
        </div>

        <p class="menu-title">MENU UTAMA</p>

        <nav class="sidebar-menu">

            <a href="dashboard.php">
                <span>▦</span> Dashboard
            </a>

            <a href="obat/data_obat.php">
                <span>💊</span> Data Obat
            </a>

            <a href="kategori/data_kategori.php">
                <span>▤</span> Kategori Obat
            </a>

            <a href="supplier/data_supplier.php">
                <span>♧</span> Data Supplier
            </a>

            <a href="pembelian/data_pembelian.php">
                <span>🛒</span> Pembelian Stok Obat
            </a>

            <a href="batch/data_batch.php">
                <span>▣</span> Batch Obat
            </a>

            <a href="pemesanan/data_pemesanan.php">
                <span>▤</span> Data Pemesanan
            </a>

            <a href="pengeluaran/data_pengeluaran.php">
                <span>↗</span> Pengeluaran Stok
            </a>

            <a href="../pelanggan/data_pelanggan.php">
                <span>♙</span> Data Pelanggan
            </a>

            <a href="kelola_admin.php" class="active">
                <span>♙</span> Kelola Admin
            </a>

        </nav>

        <div class="sidebar-bottom">
            <a href="../auth/logout.php">
                <span>↪</span> Logout
            </a>
        </div>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="topbar">

            <div class="breadcrumb">
               <span>Dashboard</span> Kelola Admin
            </div>

            <div class="topbar-profile">
                <a href="dashboard.php" class="btn-kembali">
                    <span>←</span>
                    Kembali ke Dashboard
                </a>
            </div>

        </header>

        <div class="kelola-admin-content">

            <div class="kelola-page-header">

                <div>
                    <span class="kelola-eyebrow">ADMINISTRATION</span>

                    <h1>Kelola Pendaftaran Admin</h1>

                    <p>
                        Tinjau dan kelola pendaftaran akun admin
                        sebelum memberikan akses ke sistem PharmaTrack.
                    </p>
                </div>

            </div>

            <section class="kelola-summary">

                <div class="summary-icon">♙</div>

                <div class="summary-info">
                    <span>Admin Menunggu Persetujuan</span>
                    <h2><?= $total_menunggu; ?></h2>
                    <small>Total pendaftaran yang belum diproses</small>
                </div>

                <div class="summary-badge">
                    <span></span> Menunggu
                </div>

            </section>

            <section class="kelola-card">

                <div class="kelola-card-header">

                    <div>
                        <h2>Daftar Calon Admin</h2>
                        <p>
                            Periksa informasi calon admin dan tentukan
                            persetujuan pendaftarannya.
                        </p>
                    </div>

                    <span class="total-pendaftar">
                        <?= $total_menunggu; ?> Pendaftar
                    </span>

                </div>

                <?php if ($pesan != ""): ?>

                    <div class="kelola-alert <?= $jenis_pesan; ?>">
                        <span>
                            <?= $jenis_pesan == "success" ? "✓" : "!"; ?>
                        </span>

                        <?= htmlspecialchars($pesan); ?>
                    </div>

                <?php endif; ?>

                <div class="kelola-table-wrapper">

                    <table class="kelola-table">

                        <thead>
                            <tr>
                                <th>IDENTITAS ADMIN</th>
                                <th>USERNAME</th>
                                <th>EMAIL</th>
                                <th>TANGGAL LAHIR</th>
                                <th>NO. TELEPON</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if ($total_menunggu > 0): ?>

                                <?php while ($admin = mysqli_fetch_assoc($hasil)): ?>

                                    <tr>

                                        <td>
                                            <div class="admin-identity">

                                                <div class="admin-avatar">
                                                    <?= htmlspecialchars(strtoupper(substr($admin["nama"], 0, 1))); ?>
                                                </div>

                                                <div>
                                                    <strong>
                                                        <?= htmlspecialchars($admin["nama"]); ?>
                                                    </strong>

                                                    <small>
                                                        <?= htmlspecialchars($admin["id_admin"]); ?>
                                                    </small>
                                                </div>

                                            </div>
                                        </td>

                                        <td>
                                            <span class="username-text">
                                                @<?= htmlspecialchars($admin["username"]); ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($admin["email"]); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($admin["tanggal_lahir"] ?? "-"); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($admin["nomor_telepon"] ?? "-"); ?>
                                        </td>

                                        <td>
                                            <div class="admin-action">

                                                <form method="POST" action="">

                                                    <input
                                                        type="hidden"
                                                        name="id_admin"
                                                        value="<?= htmlspecialchars($admin["id_admin"]); ?>"
                                                    >

                                                    <button
                                                        type="submit"
                                                        name="aksi"
                                                        value="setujui"
                                                        class="btn-setujui"
                                                        onclick="return confirm('Setujui pendaftaran admin ini?')"
                                                    >
                                                        ✓
                                                    </button>

                                                    <button
                                                        type="submit"
                                                        name="aksi"
                                                        value="tolak"
                                                        class="btn-tolak"
                                                        onclick="return confirm('Tolak pendaftaran admin ini?')"
                                                    >
                                                        ✕
                                                    </button>

                                                </form>

                                            </div>
                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="6">

                                        <div class="empty-state">

                                            <div class="empty-icon">♙</div>

                                            <h3>Belum Ada Pendaftaran</h3>

                                            <p>
                                                Belum ada calon admin yang
                                                menunggu persetujuan saat ini.
                                            </p>

                                        </div>

                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <div class="kelola-card-footer">
                    <span>PharmaTrack Administration</span>
                    <span>Pengelolaan akun administrator</span>
                </div>

            </section>

        </div>

    </main>

</div>

</body>
</html>


