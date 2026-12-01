<?php
session_start();
require_once __DIR__ . "/../config/koneksi.php";

if(!isset($_SESSION["id_user"])) {
    header("Location: ../auth/login.php");
    exit;
}

if($_SESSION["role"] != "Admin") {
    header("Location: ../auth/login/php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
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
            <p>Silahkan masuk menggunakan akun admin PharmaTrack</p>

            <form action="" method="POST">
                <div class="form-group">
                    <label for="username">Username atau Email</label>
                    <input type="text" id="username" name="username" placeholder="Masukan username" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Masukan password" required>
                </div>

                <button type="submit">Masuk</button>

            </form>

            <a href="../index.php" class="back-link">Kembali ke Beranda</a>

        </div>

    </div>
    
</body>
</html>