<?php
session_start();
require_once __DIR__ . "/../config/koneksi.php";

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] !="Admin") {
    header("Location: login.php");
    exit;
}

//mengambil data users dan admin
$query = "SELECT u.nama, u.username, u.email, a.id_admin, a.tanggal_lahir, a.jenis_kelamin, a.nomor_telepon, a.provinsi, a.kabupaten, a.kecamatan, a.desa, a.nama_jalan
FROM Users u
JOIN Admin a ON u.id_user = a.id_user
WHERE u.id_user = ?
LIMIT 1";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "s", $_SESSION["id_user"]);
mysqli_stmt_execute($stmt);

$hasil = mysqli_stmt_get_result($stmt);
$admin = mysqli_fetch_assoc($hasil);

function tampil(?string $data): string {
    if ($data === null || $data === "") {
        return "-";
    }

    return htmlspecialchars($data);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Admin</title>
    <link rel="stylesheet" href="../assets/css/profil_admin.css">
</head>
<body class="admin-profil">

    <main>

        <?php if ($admin): ?>

        <div class="profil-identitas">

        <div class="foto-profil">
            <i class="fa-regular fa-user"></i>
        </div>

        <h2><?= tampil($admin["nama"]); ?></h2>
        <p>Administrator PharmaTrack</p>

    </div>

        <section class="profil-section">
            <h2>Informasi Akun</h2>

            <div class="profil-item">
                <strong>ID Admin</strong>
                <p><?= tampil($admin["id_admin"]); ?></p>
            </div>

            <div class="profil-item">
                <strong>Nama Lengkap</strong>
                <p><?= tampil($admin["nama"]); ?></p>
            </div>

            <div class="profil-item">
                <strong>Username</strong>
                <p><?= tampil($admin["username"]); ?></p>
            </div>

            <div class="profil-item">
                <strong>Email</strong>
                <p><?= tampil($admin["email"]); ?></p>
            </div>
        </section>

        <section class="profil-section">
            <h2>Informasi Pribadi</h2>

            <div class="profil-item">
                <strong>Tanggal Lahir</strong>
                <p><?= tampil($admin["tanggal_lahir"]); ?></p>
            </div>

            <div class="profil-item">
                <strong>Jenis Kelamin</strong>
                <p><?= tampil($admin["jenis_kelamin"]); ?></p>
            </div>

            <div class="profil-item">
                <strong>Nomor Telepon</strong>
                <p><?= tampil($admin["nomor_telepon"]); ?></p>
            </div>
        </section>

        <section class="profil-section">
            <h2>Alamat</h2>

            <div class="profil-item">
                <strong>Provinsi</strong>
                <p><?= tampil($admin["provinsi"]); ?></p>
            </div>

            <div class="profil-item">
                <strong>Kabupaten</strong>
                <p><?= tampil($admin["kabupaten"]); ?></p>
            </div>

            <div class="profil-item">
                <strong>Kecamatan</strong>
                <p><?= tampil($admin["kecamatan"]); ?></p>
            </div>

            <div class="profil-item">
                <strong>Desa</strong>
                <p><?= tampil($admin["desa"]); ?></p>
            </div>

            <div class="profil-item">
                <strong>Nama Jalan</strong>
                <p><?= tampil($admin["nama_jalan"]); ?></p>
            </div>
        </section>

        <?php else: ?>

            <p>Data Profil Admin Tidak ditemukan!</p>

        <?php endif; ?>

        <a href="dashboard.php">Kembali ke Dashboard</a>
    </main>
    
</body>
</html>


