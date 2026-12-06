<?php
session_start();
require_once __DIR__ . "/../../config/koneksi.php";

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Admin") {
    header("Location: ../../auth/login.php");
    exit;
}

$error = "";

$daftar_foto = [
    "coldmix.jpg",
    "flutamol.png",
    "hifagrip_kuning.jpg",
    "hufagripp_biru.jpg",
    "hufagripp_hijau.jpg",
    "hufagripp_merah.jpg",
    "lacoldin tablet.webp",
    "lacoldin_cair.webp",
    "novacolin.jpg",
    "obh_combi_anak.png",
    "obh_combi.jpg",
    "osteokom.jpg",
    "siladex-batukberdahak.jpg",
    "siladex-dmp.avif",
    "sumagesik.webp",
    "tempra.jpg",
    "vitacimin.png"
];

$id_obat = $_GET["id"] ?? "";

if ($id_obat == "") {
    header("Location: data_obat.php");
    exit;
}

$query_obat = mysqli_prepare($conn, "SELECT * FROM Obat WHERE id_obat = ?");

mysqli_stmt_bind_param($query_obat, "s", $id_obat);
mysqli_stmt_execute($query_obat);
$hasil_obat = mysqli_stmt_get_result($query_obat);

if (mysqli_num_rows($hasil_obat) == 0) {
    header("Location: data_obat.php");
    exit;
}

$obat = mysqli_fetch_assoc($hasil_obat);

// Mengambil data kategori
$query_kategori = mysqli_query($conn, "SELECT id_kategori, kategori FROM Kategori_Obat ORDER BY kategori ASC");

$nama_obat = $obat["nama_obat"];
$id_kategori = $obat["id_kategori"];
$golongan_obat = $obat["golongan_obat"];
$jenis_obat = $obat["jenis_obat"];
$fungsi_obat = $obat["fungsi_obat"];
$harga_jual = $obat["harga_jual"];
$deskripsi_obat = $obat["deskripsi_obat"];
$aturan_penggunaan = $obat["aturan_penggunaan"];
$peringatan = $obat["peringatan"] ?? "";
$stok_minimum = $obat["stok_minimum"];
$foto_lama = $obat["foto_obat"];
$foto_pilihan = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nama_obat = trim($_POST["nama_obat"]);
    $id_kategori = $_POST["id_kategori"];
    $golongan_obat = trim($_POST["golongan_obat"]);
    $jenis_obat = trim($_POST["jenis_obat"]);
    $fungsi_obat = trim($_POST["fungsi_obat"]);
    $harga_jual = $_POST["harga_jual"];
    $deskripsi_obat = trim($_POST["deskripsi_obat"]);
    $aturan_penggunaan = trim($_POST["aturan_penggunaan"]);
    $peringatan = trim($_POST["peringatan"] ?? "");
    $stok_minimum = $_POST["stok_minimum"];
    $foto_pilihan = $_POST["foto_pilihan"] ?? "";
    $foto_obat = $foto_lama;
    $foto_baru_path = null;

    if (
        $nama_obat == "" ||
        $id_kategori == "" ||
        $golongan_obat == "" ||
        $jenis_obat == "" ||
        $fungsi_obat == "" ||
        $harga_jual == "" ||
        $deskripsi_obat == "" ||
        $aturan_penggunaan == "" ||
        $peringatan == "" ||
        $stok_minimum == ""
    ) {
        $error = "Semua data wajib diisi kecuali foto obat.";
    } elseif (!is_numeric($harga_jual) || $harga_jual < 0) {
        $error = "Harga jual harus berupa angka yang valid.";
    } elseif (!ctype_digit((string)$stok_minimum)) {
        $error = "Stok minimum harus berupa bilangan bulat.";
    } elseif (!in_array($golongan_obat, ["Bebas", "Bebas Terbatas", "Keras", "Narkotika", "Psikotropika", "Suplemen_Kesehatan"], true)) {
        $error = "Golongan obat tidak valid.";
    } else {

        $cek_kategori = mysqli_prepare($conn, "SELECT id_kategori FROM Kategori_Obat WHERE id_kategori = ?");

        mysqli_stmt_bind_param($cek_kategori, "s", $id_kategori);
        mysqli_stmt_execute($cek_kategori);
        $hasil_kategori = mysqli_stmt_get_result($cek_kategori);

        if (mysqli_num_rows($hasil_kategori) == 0) {
            $error = "Kategori obat tidak ditemukan.";
        } else {

            $folder_foto = __DIR__ . "/../../assets/images/obat/";

            // Memilih foto yang sudah tersedia
            if ($foto_pilihan != "") {

                if (
                    in_array($foto_pilihan, $daftar_foto, true) &&
                    is_file($folder_foto . $foto_pilihan)
                ) {
                    $foto_obat = $foto_pilihan;
                } else {
                    $error = "Foto yang dipilih tidak tersedia.";
                }
            }

            if (
                $error == "" &&
                isset($_FILES["foto_baru"]) &&
                $_FILES["foto_baru"]["error"] != UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES["foto_baru"]["error"] != UPLOAD_ERR_OK) {
                    $error = "Terjadi kesalahan saat mengunggah foto.";
                } elseif ($_FILES["foto_baru"]["size"] > 5 * 1024 * 1024) {
                    $error = "Ukuran foto maksimal 5 MB.";
                } else {

                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime = finfo_file($finfo, $_FILES["foto_baru"]["tmp_name"]);
                    finfo_close($finfo);

                    $format_diizinkan = [
                        "image/jpeg" => "jpg",
                        "image/png" => "png",
                        "image/webp" => "webp",
                        "image/avif" => "avif"
                    ];

                    if (!isset($format_diizinkan[$mime])) {
                        $error = "Format foto harus JPG, PNG, WEBP, atau AVIF.";
                    } else {

                        $nama_file = "obat_" . bin2hex(random_bytes(8))
                            . "." . $format_diizinkan[$mime];

                        $tujuan_foto = $folder_foto . $nama_file;

                        if (move_uploaded_file(
                            $_FILES["foto_baru"]["tmp_name"],
                            $tujuan_foto
                        )) {
                            $foto_obat = $nama_file;
                            $foto_baru_path = $tujuan_foto;
                        } else {
                            $error = "Foto gagal disimpan.";
                        }
                    }
                }
            }

            if ($error == "") {

                $query_update = mysqli_prepare($conn, "UPDATE Obat SET id_kategori = ?,
                        nama_obat = ?,
                        golongan_obat = ?,
                        jenis_obat = ?,
                        fungsi_obat = ?,
                        harga_jual = ?,
                        deskripsi_obat = ?,
                        aturan_penggunaan = ?,
                        peringatan = ?,
                        stok_minimum = ?,
                        foto_obat = ?
                    WHERE id_obat = ?
                ");

                mysqli_stmt_bind_param(
                    $query_update,
                    "sssssdsssiss",
                    $id_kategori,
                    $nama_obat,
                    $golongan_obat,
                    $jenis_obat,
                    $fungsi_obat,
                    $harga_jual,
                    $deskripsi_obat,
                    $aturan_penggunaan,
                    $peringatan,
                    $stok_minimum,
                    $foto_obat,
                    $id_obat
                );

                if (mysqli_stmt_execute($query_update)) {
                    $_SESSION["success_obat"] = "Data Obat Berhasil Diperbarui!";
                    header("Location: data_obat.php");
                    exit;
                } else {

                    if ($foto_baru_path && is_file($foto_baru_path)) {
                        unlink($foto_baru_path);
                    }

                    $error = "Data obat gagal diperbarui: " .
                        mysqli_stmt_error($query_update);
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Obat</title>
    <link rel="stylesheet" href="../../assets/css/form_obat.css">
</head>

<body class="admin-dashboard">

<div class="dashboard-container">

    <aside class="sidebar">
        <div class="sidebar-logo">
            <img src="../../assets/images/logo.png" alt="Logo PharmaTrack">
            <span>PharmaTrack</span>
        </div>

        <p class="menu-title">MENU UTAMA</p>
        <nav class="sidebar-menu">
             <a href="../dashboard.php">
                    <span>▦</span> Dashboard
                </a>

                <a href="data_obat.php" class="active">
                    <span>💊</span> Data Obat
                </a>

                <a href="../kategori/data_kategori.php">
                    <span>▤</span> Kategori Obat
                </a>

                <a href="../supplier/data_supplier.php">
                    <span>♧</span> Data Supplier
                </a>

                <a href="../pembelian/data_pembelian.php">
                    <span>🛒</span> Pembelian Stok Obat
                </a>

                <a href="../batch/data_batch.php">
                    <span>▣</span> Batch Obat
                </a>

                <a href="../pemesanan/data_pemesanan.php">
                    <span>▤</span> Data Pemesanan
                </a>

                <a href="../pengeluaran/data_pengeluaran.php">
                    <span>↗</span> Pengeluaran Stok
                </a>

                <a href="../../pelanggan/data_pelanggan.php">
                    <span>♙</span> Data Pelanggan
                </a>

                <a href="../kelola_admin.php">
                    <span>♙</span> Kelola Admin
                </a>
        </nav>

        <div class="sidebar-bottom">
            <a href="../../auth/logout.php">Logout</a>
        </div>
    </aside>

    <main class="main-content">
       <div class="topbar">
    <div class="breadcrumb">
        <span>Dashboard</span> Edit Obat
    </div>

    <div class="admin-dropdown">
        <button type="button" class="admin-button">
            <div class="admin-avatar">A</div>
            <span>Admin</span>
            <span>⌄</span>
        </button>

        <div class="dropdown-menu">
            <a href="../profil.php">Profil Admin</a>
            <a href="../../auth/logout.php">Logout</a>
        </div>
    </div>
</div>

        <div class="page-content">

            <div class="page-header">
                <div>
                <h2>Edit Data Obat</h2>
                <p>Ubah informasi obat yang tersimpan.</p>
                </div>
                <a href="data_obat.php" class="btn-kembali">Kembali ke Data Obat</a>
            </div>

            <?php if ($error != ""): ?>
                <div class="alert-error">
                    <?= htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="form-container">
                <form action="" method="POST" enctype="multipart/form-data">

                    <div class="form-group">
                        <label>ID Obat</label>
                        <input type="text" value="<?= htmlspecialchars($id_obat); ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label>Nama Obat</label>
                        <input type="text" name="nama_obat" value="<?= htmlspecialchars($nama_obat); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Kategori Obat</label>
                        <select name="id_kategori" required>
                            <option value="">--Pilih Kategori --</option>

                            <?php while ($kategori = mysqli_fetch_assoc($query_kategori)): ?>
                                <option value="<?= htmlspecialchars($kategori["id_kategori"]); ?>"
                                    <?= $id_kategori == $kategori["id_kategori"] ? "selected" : ""; ?>>
                                    <?= htmlspecialchars($kategori["kategori"]); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Golongan Obat</label>
                        <select name="golongan_obat" required>
                            <option value="">-- Pilih Golongan Obat --</option>
                            <option value="Bebas" <?= $golongan_obat == "Bebas" ? "selected" : ""; ?>>Obat Bebas</option>
                            <option value="Bebas Terbatas" <?= $golongan_obat == "Bebas Terbatas" ? "selected" : ""; ?>>Obat Bebas Terbatas</option>
                            <option value="Keras" <?= $golongan_obat == "Keras" ? "selected" : ""; ?>>Obat Keras</option>
                            <option value="Narkotika" <?= $golongan_obat == "Narkotika" ? "selected" : ""; ?>>Narkotika</option>
                            <option value="Narkotika" <?= $golongan_obat == "Psikotropika" ? "selected" : ""; ?>>Psikotropika</option>
                            <option value="Narkotika" <?= $golongan_obat == "Suplemen_kesehatan" ? "selected" : ""; ?>>Suplemen Kesehatan</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Jenis Obat</label>
                        <input type="text" name="jenis_obat" value="<?= htmlspecialchars($jenis_obat); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Fungsi Obat</label>
                        <textarea name="fungsi_obat" required><?= htmlspecialchars($fungsi_obat); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Harga Jual</label>
                        <input type="number" name="harga_jual" min="0" step="0.01" value="<?= htmlspecialchars($harga_jual); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Deskripsi Obat</label>
                        <textarea name="deskripsi_obat" required><?= htmlspecialchars($deskripsi_obat); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Aturan Penggunaan</label>
                        <textarea name="aturan_penggunaan" required><?= htmlspecialchars($aturan_penggunaan); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Peringatan</label>
                        <textarea name="peringatan" required><?= htmlspecialchars($peringatan); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Stok Minimum</label>
                        <input type="number" name="stok_minimum" min="0" value="<?= htmlspecialchars($stok_minimum); ?>">
                    </div>

                    <div class="form-group">
                        <label>Foto Obat Saat Ini</label>

                        <?php if (!empty($foto_lama) && is_file(__DIR__ . "/../../assets/images/obat/" . $foto_lama)): ?>
                            <img src="../../assets/images/obat/<?= htmlspecialchars($foto_lama); ?>" alt="Foto <?= htmlspecialchars($nama_obat); ?>" width="100" tyle="object-fit: cover; border-radius: 8px;">
                        <?php else: ?>
                            <p>Belum ada foto obat.</p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label>Pilih Foto yang Sudah Tersedia</label>

                        <select name="foto_pilihan">
                            <option value="">-- Pertahankan Foto Saat Ini --</option>

                            <?php foreach ($daftar_foto as $foto): ?>
                                <?php if (is_file(__DIR__ . "/../../assets/images/obat/" . $foto)): ?>
                                    <option value="<?= htmlspecialchars($foto); ?>">
                                        <?= htmlspecialchars($foto); ?>
                                    </option>
                                <?php endif; ?>
                             <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="form-group">
                        <input type="file" name="foto_baru" accept=".jpg, .jpeg, .png, .webp, .avif">
                        <small>Format JPG, PNG, WEBP, AVIF. Maksimal 5 MB</small>
                    </div>

                    <div class="form-actions">
                        <a href="data_obat.php" class="btn-batal">Batal</a>
                        <button type="submit" class="btn-simpan">Simpan Perubahan</button>
                    </div>

                </form>
            </div>
        </div>
    </main>
</div>
    
</body>
</html>