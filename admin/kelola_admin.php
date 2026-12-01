
<?php
session_start();
require_once __DIR__ . "/../config/koneksi.php";

// Memastikan hanya admin yang login
if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Admin") {
    header("Location: login.php");
    exit;
}

// Memastikan admin yang login sudah disetujui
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

$pesan = "";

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

        // Mencegah admin menyetujui atau menolak akunnya sendiri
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

        if (mysqli_stmt_execute($query_update) &&
            mysqli_stmt_affected_rows($query_update) > 0) {

            $pesan = "Status pendaftaran admin berhasil diperbarui.";

        } else {
            $pesan = "Pendaftaran tidak ditemukan atau sudah diproses.";
        }

    } else {
        $pesan = "Aksi tidak valid.";
    }
}

$query = "SELECT a.id_admin, u.nama, u.username, u.email, a.nomor_telepon, a.tanggal_lahir
          FROM Admin a
          JOIN Users u ON a.id_user = u.id_user
          WHERE a.status_admin = 'Menunggu'
          ORDER BY a.id_admin ASC";

$hasil = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Admin - PharmaTrack</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="admin-dashboard">

    <main class="dashboard-container">

        <h1>Kelola Pendaftaran Admin</h1>

        <p>
            Berikut daftar calon admin yang menunggu persetujuan.
        </p>

        <?php if ($pesan != ""): ?>
            <p><?= htmlspecialchars($pesan); ?></p>
        <?php endif; ?>

        <div class="table-container">

            <table>
                <thead>
                    <tr>
                        <th>ID Admin</th>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Tanggal Lahir</th>
                        <th>Nomor Telepon</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($hasil) > 0): ?>

                        <?php while ($admin = mysqli_fetch_assoc($hasil)): ?>

                            <tr>
                                <td><?= htmlspecialchars($admin["id_admin"]); ?></td>
                                <td><?= htmlspecialchars($admin["nama"]); ?></td>
                                <td><?= htmlspecialchars($admin["username"]); ?></td>
                                <td><?= htmlspecialchars($admin["email"]); ?></td>
                                <td><?= htmlspecialchars($admin["tanggal_lahir"] ?? "-"); ?></td>
                                <td><?= htmlspecialchars($admin["nomor_telepon"] ?? "-"); ?></td>

                                <td>
                                    <form method="POST" action="">
                                        <input type="hidden" name="id_admin"
                                               value="<?= htmlspecialchars($admin["id_admin"]); ?>">

                                        <button type="submit" name="aksi"
                                                value="setujui">
                                            Setujui
                                        </button>

                                        <button type="submit" name="aksi"
                                                value="tolak">
                                            Tolak
                                        </button>
                                    </form>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7">
                                Belum ada pendaftaran admin yang menunggu.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

        <a href="dashboard.php">Kembali ke Dashboard</a>

    </main>

</body>
</html>
