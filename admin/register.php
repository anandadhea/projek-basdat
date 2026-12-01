
<?php
session_start();
require_once __DIR__ . "/../config/koneksi.php";

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nama = trim($_POST["nama"]);
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $tanggal_lahir = $_POST["tanggal_lahir"];
    $jenis_kelamin = $_POST["jenis_kelamin"];
    $nomor_telepon = trim($_POST["nomor_telepon"]);
    $provinsi = trim($_POST["provinsi"]);
    $kabupaten = trim($_POST["kabupaten"]);
    $kecamatan = trim($_POST["kecamatan"]);
    $desa = trim($_POST["desa"]);
    $nama_jalan = trim($_POST["nama_jalan"]);

    // Cek username dan email
    $cek = mysqli_prepare($conn,
        "SELECT id_user FROM Users WHERE username = ? OR email = ?"
    );

    mysqli_stmt_bind_param($cek, "ss", $username, $email);
    mysqli_stmt_execute($cek);
    $hasil = mysqli_stmt_get_result($cek);

    if (mysqli_num_rows($hasil) > 0) {

        $pesan = "Username atau email sudah digunakan.";

    } elseif (strlen($password) < 8) {

        $pesan = "Password minimal 8 karakter.";

    } else {

        mysqli_begin_transaction($conn);

        try {

            // Membuat ID User otomatis
            $hasil_id = mysqli_query($conn,
                "SELECT MAX(CAST(SUBSTRING(id_user, 2) AS UNSIGNED)) AS nomor
                 FROM Users WHERE id_user LIKE 'U%'"
            );

            $data_id = mysqli_fetch_assoc($hasil_id);
            $nomor_user = (int) $data_id["nomor"] + 1;
            $id_user = "U" . str_pad($nomor_user, 3, "0", STR_PAD_LEFT);

            // Membuat ID Admin otomatis
            $hasil_admin = mysqli_query($conn,
                "SELECT MAX(CAST(SUBSTRING(id_admin, 2) AS UNSIGNED)) AS nomor
                 FROM Admin WHERE id_admin LIKE 'A%'"
            );

            $data_admin = mysqli_fetch_assoc($hasil_admin);
            $nomor_admin = (int) $data_admin["nomor"] + 1;
            $id_admin = "A" . str_pad($nomor_admin, 3, "0", STR_PAD_LEFT);

            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $query_user = mysqli_prepare($conn,
                "INSERT INTO Users
                (id_user, nama, username, email, password, role)
                VALUES (?, ?, ?, ?, ?, 'Admin')"
            );

            mysqli_stmt_bind_param(
                $query_user, "sssss",
                $id_user, $nama, $username, $email, $password_hash
            );

            if (!mysqli_stmt_execute($query_user)) {
                throw new Exception("Gagal menyimpan akun.");
            }

            // Simpan ke tabel Admin
            $query_admin = mysqli_prepare($conn,
                "INSERT INTO Admin
                (id_admin, id_user, tanggal_lahir, jenis_kelamin,
                 nomor_telepon, provinsi, kabupaten, kecamatan,
                 desa, nama_jalan, status_admin)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu')"
            );

            mysqli_stmt_bind_param(
                $query_admin, "ssssssssss",
                $id_admin, $id_user, $tanggal_lahir,
                $jenis_kelamin, $nomor_telepon,
                $provinsi, $kabupaten, $kecamatan,
                $desa, $nama_jalan
            );

            if (!mysqli_stmt_execute($query_admin)) {
                throw new Exception("Gagal menyimpan data admin.");
            }

            mysqli_commit($conn);

            header("Location: login.php?daftar=menunggu");
            exit;

        } catch (Exception $e) {

            mysqli_rollback($conn);
            $pesan = "Pendaftaran gagal. Silakan coba kembali.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Admin - PharmaTrack</title>
    <link rel="stylesheet" href="../assets/css/register.css">
</head>
<body>

    <div class="register-container">
        <div class="register-card">

            <img src="../assets/images/logo.png" alt="Logo PharmaTrack">

            <h2>Pendaftaran Admin</h2>

            <?php if ($pesan != ""): ?>
                <p class="pesan-error">
                    <?= htmlspecialchars($pesan); ?>
                </p>
            <?php endif; ?>

            <form action="" method="POST">

                <h3>Informasi Akun</h3>

                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama"
                           placeholder="Masukkan nama lengkap" required>
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username"
                           placeholder="Buat username" required>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email"
                           placeholder="Masukkan email" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password"
                           placeholder="Buat password minimal 8 karakter"
                           minlength="8" required>
                </div>

                <h3>Informasi Pribadi</h3>

                <div class="form-group">
                    <label for="tanggal_lahir">Tanggal Lahir</label>
                    <input type="date" id="tanggal_lahir"
                           name="tanggal_lahir" required>
                </div>

                <div class="form-group">
                    <label for="jenis_kelamin">Jenis Kelamin</label>
                    <select id="jenis_kelamin" name="jenis_kelamin" required>
                        <option value="">Pilih jenis kelamin</option>
                        <option value="Laki-laki">Laki-laki</option>
                        <option value="Perempuan">Perempuan</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="nomor_telepon">Nomor Telepon</label>
                    <input type="tel" id="nomor_telepon"
                           name="nomor_telepon"
                           placeholder="Masukkan nomor telepon" required>
                </div>

                <h3>Alamat</h3>

                <div class="form-group">
                    <label for="provinsi">Provinsi</label>
                    <input type="text" id="provinsi" name="provinsi" required>
                </div>

                <div class="form-group">
                    <label for="kabupaten">Kabupaten</label>
                    <input type="text" id="kabupaten" name="kabupaten" required>
                </div>

                <div class="form-group">
                    <label for="kecamatan">Kecamatan</label>
                    <input type="text" id="kecamatan" name="kecamatan" required>
                </div>

                <div class="form-group">
                    <label for="desa">Desa</label>
                    <input type="text" id="desa" name="desa" required>
                </div>

                <div class="form-group">
                    <label for="nama_jalan">Nama Jalan</label>
                    <textarea id="nama_jalan" name="nama_jalan"
                              placeholder="Masukkan nama jalan dan detail alamat"
                              required></textarea>
                </div>

                <button type="submit" class="btn-register">
                    Daftar sebagai Admin
                </button>

            </form>

            <a href="login.php" class="back-link">
                Kembali ke Login Admin
            </a>

        </div>
    </div>

</body>
</html>
