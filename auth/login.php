

<?php
session_start();
require_once __DIR__ . "/../config/koneksi.php";

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    $query = "SELECT * FROM Users 
              WHERE username = ? OR email = ?";

    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ss", $username, $username);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($hasil);

    if ($user && password_verify($password, $user["password"])) {

        $_SESSION["id_user"] = $user["id_user"];
        $_SESSION["nama"] = $user["nama"];
        $_SESSION["role"] = $user["role"];

        if ($user["role"] == "Admin") {
            header("Location: ../admin/dashboard.php");
            exit;
        } elseif ($user["role"] == "Pelanggan") {
            header("Location: ../pelanggan/dashboard.php");
            exit;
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
    <title>Login Pelanggan - PharmaTrack</title>
    <link rel="stylesheet" href="../assets/css/login.css">
</head>
<body>

    <div class="login-container">

        <div class="login-card">

            <img src="../assets/images/logo.png" alt="Logo PharmaTrack">

            <h2>Selamat Datang di PharmaTrack!</h2>

            <p class="login-description">
                Silakan masuk ke akun PharmaTrack kamu!
            </p>

            <?php if ($pesan != "") : ?>
                <p class="error-message">
                    <?= htmlspecialchars($pesan); ?>
                </p>
            <?php endif; ?>

            <form action="" method="POST">

                <div class="form-group">
                    <label for="username">Username atau Email</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Masukkan username atau email"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Masukkan password"
                        required
                    >
                </div>

                <button type="submit" class="btn-login">
                    Login
                </button>

            </form>

            <p class="register-link">
                Belum punya akun?
                <a href="register.php">Daftar Sekarang</a>
            </p>

            <a href="../index.php" class="back-link">
                Kembali ke Beranda
            </a>

        </div>

    </div>

</body>
</html>
