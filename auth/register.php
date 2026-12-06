<?php
session_start();
require_once __DIR__ . "/../config/koneksi.php";

// Mengaktifkan laporan error MySQL
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nama = trim($_POST["nama"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $jenis_kelamin = $_POST["jenis_kelamin"] ?? "";
    $no_telepon = trim($_POST["no_telepon"] ?? "");
    $provinsi = trim($_POST["provinsi"] ?? "");
    $kabupaten = trim($_POST["kabupaten"] ?? "");
    $kecamatan = trim($_POST["kecamatan"] ?? "");
    $desa = trim($_POST["desa"] ?? "");
    $nama_jalan = trim($_POST["nama_jalan"] ?? "");

    // CEK DATA KOSONG
    if (
        $nama == "" || $username == "" || $email == "" ||
        $password == "" || $jenis_kelamin == "" ||
        $no_telepon == "" || $provinsi == "" ||
        $kabupaten == "" || $kecamatan == "" ||
        $desa == "" || $nama_jalan == ""
    ) {
        $pesan = "Semua data wajib diisi.";

    } else {

        try {

            // CEK USERNAME DAN EMAIL
            $cek = mysqli_prepare(
                $conn,
                "SELECT id_user FROM Users
                 WHERE username = ? OR email = ?"
            );

            mysqli_stmt_bind_param($cek, "ss", $username, $email);
            mysqli_stmt_execute($cek);

            $hasil = mysqli_stmt_get_result($cek);

            if (mysqli_num_rows($hasil) > 0) {

                $pesan = "Username atau email sudah digunakan.";

            } else {

                // MEMULAI TRANSAKSI
                mysqli_begin_transaction($conn);

                try {

                    // MEMBUAT ID USER OTOMATIS
                    $hasil_id = mysqli_query(
                        $conn,
                        "SELECT MAX(CAST(SUBSTRING(id_user, 2) AS UNSIGNED)) AS nomor
                         FROM Users
                         WHERE id_user LIKE 'U%'"
                    );

                    $data_id = mysqli_fetch_assoc($hasil_id);

                    $nomor_user = (int) ($data_id["nomor"] ?? 0) + 1;

                    $id_user = "U" . str_pad(
                        $nomor_user,
                        3,
                        "0",
                        STR_PAD_LEFT
                    );

                    // MEMBUAT ID PELANGGAN OTOMATIS
                    $hasil_pelanggan = mysqli_query(
                        $conn,
                        "SELECT MAX(CAST(SUBSTRING(id_pelanggan, 2) AS UNSIGNED)) AS nomor
                         FROM Pelanggan
                         WHERE id_pelanggan LIKE 'P%'"
                    );

                    $data_pelanggan = mysqli_fetch_assoc($hasil_pelanggan);

                    $nomor_pelanggan = (int) ($data_pelanggan["nomor"] ?? 0) + 1;

                    $id_pelanggan = "P" . str_pad(
                        $nomor_pelanggan,
                        3,
                        "0",
                        STR_PAD_LEFT
                    );

                    // ENKRIPSI PASSWORD
                    $password_hash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // SIMPAN KE TABEL USERS
                    $query_user = mysqli_prepare(
                        $conn,
                        "INSERT INTO Users
                        (id_user, nama, username, email, password, role)
                        VALUES (?, ?, ?, ?, ?, 'Pelanggan')"
                    );

                    mysqli_stmt_bind_param(
                        $query_user,
                        "sssss",
                        $id_user,
                        $nama,
                        $username,
                        $email,
                        $password_hash
                    );

                    mysqli_stmt_execute($query_user);

                    // SIMPAN KE TABEL PELANGGAN
                    $query_pelanggan = mysqli_prepare(
                        $conn,
                        "INSERT INTO Pelanggan
                        (
                            id_pelanggan,
                            id_user,
                            jenis_kelamin,
                            no_telepon,
                            provinsi,
                            kabupaten,
                            kecamatan,
                            desa,
                            nama_jalan
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                    );

                    mysqli_stmt_bind_param(
                        $query_pelanggan,
                        "sssssssss",
                        $id_pelanggan,
                        $id_user,
                        $jenis_kelamin,
                        $no_telepon,
                        $provinsi,
                        $kabupaten,
                        $kecamatan,
                        $desa,
                        $nama_jalan
                    );

                    mysqli_stmt_execute($query_pelanggan);

                    // JIKA SEMUA BERHASIL
                    mysqli_commit($conn);

                    header("Location: login.php?daftar=berhasil");
                    exit;

                } catch (Throwable $e) {

                    // JIKA GAGAL, BATALKAN TRANSAKSI
                    mysqli_rollback($conn);

                    $pesan = "Pendaftaran gagal: " . $e->getMessage();
                }
            }

        } catch (Throwable $e) {

            $pesan = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pelanggan</title>
    <link rel="stylesheet" href="../assets/css/register.css">
</head>
<body>

    <div class="register-container">
        <div class="register-card">
            <img src="../assets/images/logo.png" alt="Logo PharmaTrack">

            <h2>Buat Akun Baru</h2>

            <p class="register-description">
                Yuk buat akun PharmaTrack untuk menikmati kemudahan pembelian obat
            </p>

            <?php if (!empty($pesan)) : ?>
                <div class="error-message">
                    <?= htmlspecialchars($pesan); ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST">

                <h3>Informasi Akun</h3>

                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" placeholder="Masukan nama lengkap" required>
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" placeholder="Buat username" required>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="Masukkan email" required>
                </div>

                <div class="form-group">
                    <label for="password">password</label>
                    <input type="password" id="password" name="password" placeholder="Buat password" required>
                </div>

                <h3>Informasi Pribadi</h3>

                <div class="form-group">
                    <label for="jenis_kelamin">Jenis Kelamin</label>
                    <select id="jenis_kelamin" name="jenis_kelamin" required>
                        <option value="">Pilih jenis Kelamin</option>
                        <option value="Laki-laki">Laki-laki</option>
                        <option value="Perempuan">Perempuan</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="no_telepon">Nomor Telepon</label>
                    <input type="tel" id="no_telepon" name="no_telepon" placeholder="Masukan nomor telepon" required>
                </div>

                <h3>Alamat</h3>

                <div class="form-group">
                    <label for="provinsi">Provinsi</label>
                    <input type="text" id="provinsi" name="provinsi" placeholder="Masukan provinsi" required>
                </div>

                <div class="form-group">
                    <label for="kabupaten">Kabupaten</label>
                    <input type="text" id="kabupaten" name="kabupaten" placeholder="Masukan kabupaten" required>
                </div>

                <div class="form-group">
                    <label for="kecamatan">Kecamatan</label>
                    <input type="text" id="kecamatan" name="kecamatan" placeholder="Masukan kecamatan" required>
                </div>

                <div class="form-group">
                    <label for="desa">Desa</label>
                    <input type="text" id="desa" name="desa" placeholder="Masukan desa" required>
                </div>

                <div class="form-group">
                    <label for="nama_jalan">Nama Jalan</label>
                    <textarea id="nama_jalan" name="nama_jalan" placeholder="Masukan nama jalan dan detail alamat" required></textarea>
                </div>

                <button type="submit" class="btn-register">
                    Daftar
                </button>

            </form>

            <a href="../index.php" class="back-link">Kembali ke Beranda</a>

        </div>

    </div>
    
</body>
</html>