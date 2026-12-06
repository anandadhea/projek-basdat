
<?php
session_start();

// Simpan role sebelum session dihapus
$role = $_SESSION['role'] ?? null;

// Proses logout jika sudah dikonfirmasi
if (isset($_POST['konfirmasi_logout'])) {

    $_SESSION = [];

    session_destroy();

    if ($role === 'Admin') {
        header("Location: ../admin/login.php");
    } else {
        header("Location: login.php");
    }

    exit;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Logout | PharmaTrack</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background-color: #FAF5EE;
        }

        .logout-container {
            width: 90%;
            max-width: 420px;
            padding: 35px 30px;
            background-color: #FFFFFF;
            border: 1px solid #F0E4DA;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(68, 45, 45, 0.10);
        }

        .logout-icon {
            width: 75px;
            height: 75px;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #F9EDE5;
            border-radius: 50%;
            font-size: 35px;
        }

        .logout-container h2 {
            color: #642B2B;
            font-size: 22px;
            margin-bottom: 12px;
        }

        .logout-container p {
            color: #806565;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 25px;
        }

        .logout-buttons {
            display: flex;
            gap: 12px;
        }

        .logout-buttons button,
        .logout-buttons a {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .btn-batal {
            background-color: #F0E4DA;
            color: #642B2B;
        }

        .btn-batal:hover {
            background-color: #E8C9BA;
        }

        .btn-logout {
            background-color: #873535;
            color: #FFFFFF;
        }

        .btn-logout:hover {
            background-color: #A95050;
        }
    </style>
</head>

<body>

    <div class="logout-container">

        <div class="logout-icon">👋</div>

        <h2>Konfirmasi Logout</h2>

        <p>
            Apakah Anda yakin ingin keluar dari akun PharmaTrack?
        </p>

        <div class="logout-buttons">

            <a
                href="javascript:history.back()"
                class="btn-batal"
            >
                Batal
            </a>

            <form method="POST" style="flex: 1;">
                <button
                    type="submit"
                    name="konfirmasi_logout"
                    value="1"
                    class="btn-logout"
                    style="width: 100%;"
                >
                    Ya, Logout
                </button>
            </form>

        </div>

    </div>

</body>
</html>
