
<?php
session_start();
require_once __DIR__ . "/../config/koneksi.php";

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] !== "Pelanggan") {
    header("Location: ../auth/login.php");
    exit;
}

$query = "SELECT
            u.nama,
            u.username,
            p.id_pelanggan,
            p.tanggal_lahir,
            p.jenis_kelamin,
            p.no_telepon,
            p.provinsi,
            p.kabupaten,
            p.kecamatan,
            p.desa,
            p.nama_jalan
          FROM Users u
          JOIN Pelanggan p ON u.id_user = p.id_user
          WHERE u.id_user = ?
          LIMIT 1";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "s", $_SESSION["id_user"]);
mysqli_stmt_execute($stmt);

$hasil = mysqli_stmt_get_result($stmt);
$pelanggan = mysqli_fetch_assoc($hasil);

function tampil(?string $data): string {
    if ($data === null || $data === "") {
        return "-";
    }

    return htmlspecialchars($data);
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Profil Pelanggan - PharmaTrack</title>

    <link rel="stylesheet" href="../assets/css/profil_pelanggan.css">
</head>

<body class="pelanggan-profile">

    <header class="navbar">

        <div class="navbar logo">
            <img src="../assets/images/logo.png" alt="Logo PharmaTrack">
        </div>

        <nav class="navbar-menu">
            <a href="dashboard.php">Beranda</a>
            <a href="katalog_obat.php">Katalog Obat</a>
            <a href="keranjang.php">Keranjang</a>
            <a href="pemesanan.php">Pesanan Saya</a>
        </nav>

        <div class="navbar-profil">
            <a href="profil.php">Profil Saya</a>
            <a href="../auth/logout.php">Logout</a>
        </div>

    </header>

    <main>

        <?php if ($pelanggan): ?>

            <!-- HEADER PROFIL -->
            <div class="profil-header">
                <h1>Profil Saya</h1>
                <p>Informasi akun dan data pribadi Anda</p>
            </div>

            <div class="profil-identitas">

                <div class="foto-profil">
                    <i>👤</i>
                </div>

                <h2><?= tampil($pelanggan["nama"]); ?></h2>

                <p>@<?= tampil($pelanggan["username"]); ?></p>

            </div>

            <section class="profil-section">

                <h2>Informasi Akun</h2>

                <div class="profil-item">
                    <strong>ID Pelanggan</strong>
                    <p><?= tampil($pelanggan["id_pelanggan"]); ?></p>
                </div>

                <div class="profil-item">
                    <strong>Nama Lengkap</strong>
                    <p><?= tampil($pelanggan["nama"]); ?></p>
                </div>

                <div class="profil-item">
                    <strong>Username</strong>
                    <p><?= tampil($pelanggan["username"]); ?></p>
                </div>

            </section>

            <!-- INFORMASI PRIBADI -->
            <section class="profil-section">

                <h2>Informasi Pribadi</h2>

                <div class="profil-item">
                    <strong>Tanggal Lahir</strong>
                    <p><?= tampil($pelanggan["tanggal_lahir"]); ?></p>
                </div>

                <div class="profil-item">
                    <strong>Jenis Kelamin</strong>
                    <p><?= tampil($pelanggan["jenis_kelamin"]); ?></p>
                </div>

                <div class="profil-item">
                    <strong>Nomor Telepon</strong>
                    <p><?= tampil($pelanggan["no_telepon"]); ?></p>
                </div>

            </section>

            <!-- ALAMAT -->
            <section class="profil-section">

                <h2>Alamat</h2>

                <div class="profil-item">
                    <strong>Provinsi</strong>
                    <p><?= tampil($pelanggan["provinsi"]); ?></p>
                </div>

                <div class="profil-item">
                    <strong>Kabupaten</strong>
                    <p><?= tampil($pelanggan["kabupaten"]); ?></p>
                </div>

                <div class="profil-item">
                    <strong>Kecamatan</strong>
                    <p><?= tampil($pelanggan["kecamatan"]); ?></p>
                </div>

                <div class="profil-item">
                    <strong>Desa</strong>
                    <p><?= tampil($pelanggan["desa"]); ?></p>
                </div>

                <div class="profil-item">
                    <strong>Nama Jalan</strong>
                    <p><?= tampil($pelanggan["nama_jalan"]); ?></p>
                </div>

            </section>

        <?php else: ?>

            <p>Data profil pelanggan tidak ditemukan.</p>

        <?php endif; ?>

        <a href="dashboard.php">Kembali ke Beranda</a>

    </main>

    <footer>
        <p>&copy; 2026 PharmaTrack. All Rights Reserved.</p>
    </footer>

</body>
</html>
