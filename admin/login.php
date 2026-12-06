<?php
session_start();
require_once __DIR__ . "/../config/koneksi.php";

$pesan = "";
$login_berhasil = false;
$daftar_berhasil = isset($_GET["daftar"]) && $_GET["daftar"] === "berhasil";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    // Mengambil data akun dan status admin
    $query = "SELECT u.*, a.status_admin
              FROM Users u
              LEFT JOIN Admin a ON u.id_user = a.id_user
              WHERE u.username = ? OR u.email = ?
              LIMIT 1";

    $stmt = mysqli_prepare($conn, $query);

    mysqli_stmt_bind_param($stmt, "ss", $username, $username);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($hasil);

    if ($user && password_verify($password, $user["password"])) {

        if ($user["role"] != "Admin") {

            $pesan = "Akun ini bukan akun admin!";

        } elseif ($user["status_admin"] === null) {

            $pesan = "Data profil admin tidak ditemukan.";

        } elseif ($user["status_admin"] == "Menunggu") {

            $pesan = "Pendaftaran akun admin kamu masih menunggu persetujuan.";

        } elseif ($user["status_admin"] == "Ditolak") {

            $pesan = "Maaf, pendaftaran akun admin kamu ditolak.";

        } elseif ($user["status_admin"] == "Disetujui") {

            // Membuat session setelah akun disetujui
            session_regenerate_id(true);

            $_SESSION["id_user"] = $user["id_user"];
            $_SESSION["nama"] = $user["nama"];
            $_SESSION["role"] = $user["role"];

            $login_berhasil = true;

        } else {

            $pesan = "Status akun admin tidak valid.";

        }

    } else {

        $pesan = "Username/email atau password salah!";

    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin</title>
    <link rel="stylesheet" href="../assets/css/login.css">
</head>
<body>

    <div class="login-container">

        <div class="login-card">

            <img src="../assets/images/logo.png" alt="Logo PharmaTrack">

            <h2>Login Admin</h2>

            <p class="login-description">
                Silahkan masuk menggunakan akun admin PharmaTrack
            </p>

            <?php if ($pesan != ""): ?>

                <p class="error-message">
                    <?= htmlspecialchars($pesan, ENT_QUOTES, "UTF-8"); ?>
                </p>

            <?php endif; ?>

            <form action="" method="POST">

                <div class="form-group">

                    <label for="username">
                        Username atau Email
                    </label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Masukkan username"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="password">
                        Password
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Masukkan password"
                        required
                    >

                </div>

                <button type="submit" class="btn-login">
                    Masuk
                </button>

            </form>

            <div class="register-link">

                <p>Belum punya akun admin?</p>

                <a href="register.php">
                    Daftar sebagai Admin
                </a>

            </div>

            <a href="../index.php" class="back-link">
                Kembali ke Beranda
            </a>

        </div>

    </div>

    <?php if ($daftar_berhasil && !$login_berhasil) : ?>

    <div class="register-success-overlay" id="popupDaftar">

        <div class="register-success-popup">

            <div class="register-success-icon">✓</div>

            <h3>Pendaftaran Berhasil!</h3>

            <p>
                Pendaftaran akun Admin berhasil dikirim.
                <br>
                Silakan tunggu persetujuan dari Admin.
            </p>

            <button type="button" onclick="tutupPopupDaftar()">
                Mengerti
            </button>

        </div>

    </div>

<?php endif; ?>

    <?php if ($login_berhasil) : ?>

    <div class="success-overlay">
        <div class="success-popup">

            <div class="success-icon">✓</div>

            <h3>Login Admin Berhasil!</h3>

            <p>
                Selamat datang kembali,
                <?= htmlspecialchars($_SESSION["nama"], ENT_QUOTES, 'UTF-8'); ?>!
                <br>
                Kamu akan diarahkan ke dashboard Admin.
            </p>

            <div class="success-loading"></div>

        </div>
    </div>

    <script>
        setTimeout(function () {
            window.location.href = "dashboard.php";
        }, 1300);
    </script>

    <?php endif; ?>

    <script>
    function tutupPopupDaftar() {
        const popup = document.getElementById("popupDaftar");

        if (popup) {
            popup.style.display = "none";
        }

        window.history.replaceState({}, document.title, "login.php");
    }
</script>
    
</body>
</html>