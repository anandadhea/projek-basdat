<?php
session_start();
require_once __DIR__ . "/../../config/koneksi.php";

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Admin") {
    header("Location: ../../auth/login.php");
    exit;
}

$error = "";

$nama_supplier = "";
$tanggal_pembelian = date("Y-m-d");

// Membuat ID pembelian otomatis
$query_id = mysqli_query($conn, "
    SELECT id_pembelian
    FROM PembelianStok_Obat
    WHERE id_pembelian REGEXP '^PB[0-9]+$'
    ORDER BY CAST(SUBSTRING(id_pembelian, 3) AS UNSIGNED) DESC
    LIMIT 1
");

$data_id = mysqli_fetch_assoc($query_id);

if ($data_id) {
    $nomor = (int) substr($data_id["id_pembelian"], 2) + 1;
} else {
    $nomor = 1;
}

$id_pembelian = "PB" . str_pad($nomor, 3, "0", STR_PAD_LEFT);

// Mengambil data supplier
$query_supplier = mysqli_query($conn, "
    SELECT id_supplier, nama_supplier, nama_perusahaan
    FROM Supplier
    ORDER BY nama_supplier ASC
");

// Mengambil data obat
$query_obat = mysqli_query($conn, "
    SELECT id_obat, nama_obat
    FROM Obat
    ORDER BY nama_obat ASC
");

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nama_supplier = trim($_POST["id_supplier"] ?? "");
    $tanggal_pembelian = trim($_POST["tanggal_pembelian"] ?? "");

    $id_obat = $_POST["id_obat"] ?? [];
    $jumlah_beli = $_POST["jumlah_beli"] ?? [];
    $harga_beli = $_POST["harga_beli"] ?? [];

    if (
        $nama_supplier == "" ||
        $tanggal_pembelian == "" ||
        empty($id_obat)
    ) {
        $error = "Lengkapi informasi pembelian terlebih dahulu.";

    } elseif (
        !is_array($id_obat) ||
        !is_array($jumlah_beli) ||
        !is_array($harga_beli) ||
        count($id_obat) != count($jumlah_beli) ||
        count($id_obat) != count($harga_beli)
    ) {
        $error = "Rincian obat tidak lengkap.";

    } else {

        $valid = true;
        $rincian = [];

        foreach ($id_obat as $i => $obat) {

            $obat = trim($obat);
            $jumlah = filter_var(
                $jumlah_beli[$i] ?? null,
                FILTER_VALIDATE_INT
            );
            $harga = filter_var(
                $harga_beli[$i] ?? null,
                FILTER_VALIDATE_FLOAT
            );

            if (
                $obat == "" ||
                $jumlah === false || $jumlah <= 0 ||
                $harga === false || $harga < 0
            ) {
                $valid = false;
                break;
            }

            $rincian[] = [
                "id_obat" => $obat,
                "jumlah_beli" => $jumlah,
                "harga_beli" => $harga
            ];
        }

        if (!$valid) {

            $error = "Periksa kembali data setiap obat. Jumlah dan harga beli harus diisi dengan benar.";

        } else {

            mysqli_begin_transaction($conn);

            try {

                // Memastikan supplier tersedia
                $cek_supplier = mysqli_prepare($conn, "
                    SELECT id_supplier
                    FROM Supplier
                    WHERE id_supplier = ?
                ");

                mysqli_stmt_bind_param(
                    $cek_supplier,
                    "s",
                    $nama_supplier
                );

                mysqli_stmt_execute($cek_supplier);

                $hasil_supplier = mysqli_stmt_get_result($cek_supplier);

                if (mysqli_num_rows($hasil_supplier) == 0) {
                    throw new Exception("Supplier tidak ditemukan.");
                }

                mysqli_stmt_close($cek_supplier);

                // Mengambil ID admin yang sedang login
                $query_admin = mysqli_prepare($conn, "
                    SELECT id_admin
                    FROM Admin
                    WHERE id_user = ?
                    AND status_admin = 'Disetujui'
                ");

                mysqli_stmt_bind_param(
                    $query_admin,
                    "s",
                    $_SESSION["id_user"]
                );

                mysqli_stmt_execute($query_admin);

                $hasil_admin = mysqli_stmt_get_result($query_admin);
                $data_admin = mysqli_fetch_assoc($hasil_admin);

                mysqli_stmt_close($query_admin);

                if (!$data_admin) {
                    throw new Exception(
                        "Data admin tidak ditemukan atau belum disetujui."
                    );
                }

                $id_admin = $data_admin["id_admin"];

                // Menyimpan transaksi pembelian
                $query_simpan = mysqli_prepare($conn, "
                    INSERT INTO PembelianStok_Obat
                    (
                        id_pembelian,
                        id_supplier,
                        id_admin,
                        tanggal_pembelian,
                        status_pembelian
                    )
                    VALUES (?, ?, ?, ?, 'Menunggu')
                ");

                mysqli_stmt_bind_param(
                    $query_simpan,
                    "ssss",
                    $id_pembelian,
                    $nama_supplier,
                    $id_admin,
                    $tanggal_pembelian
                );

                mysqli_stmt_execute($query_simpan);
                mysqli_stmt_close($query_simpan);

                // Menyimpan rincian obat
                $query_detail = mysqli_prepare($conn, "
                    INSERT INTO Detail_Pembelian
                    (
                        id_detail_pembelian,
                        id_pembelian,
                        id_obat,
                        jumlah_beli,
                        harga_beli
                    )
                    VALUES (?, ?, ?, ?, ?)
                ");

                foreach ($rincian as $i => $detail) {

                    // Memastikan obat tersedia
                    $cek_obat = mysqli_prepare($conn, "
                        SELECT id_obat
                        FROM Obat
                        WHERE id_obat = ?
                    ");

                    mysqli_stmt_bind_param(
                        $cek_obat,
                        "s",
                        $detail["id_obat"]
                    );

                    mysqli_stmt_execute($cek_obat);

                    $hasil_obat = mysqli_stmt_get_result($cek_obat);
                    $obat_ada = mysqli_fetch_assoc($hasil_obat);

                    mysqli_stmt_close($cek_obat);

                    if (!$obat_ada) {
                        throw new Exception(
                            "Salah satu obat tidak ditemukan."
                        );
                    }

                    // Membuat ID detail otomatis
                    $id_detail_pembelian = "DP" . str_pad(
                        $nomor * 100 + $i + 1,
                        5,
                        "0",
                        STR_PAD_LEFT
                    );

                    mysqli_stmt_bind_param(
                        $query_detail,
                        "sssid",
                        $id_detail_pembelian,
                        $id_pembelian,
                        $detail["id_obat"],
                        $detail["jumlah_beli"],
                        $detail["harga_beli"]
                    );

                    mysqli_stmt_execute($query_detail);
                }

                mysqli_stmt_close($query_detail);

                mysqli_commit($conn);

                $_SESSION["success_pembelian"] =
                    "Transaksi pembelian berhasil ditambahkan dengan status Menunggu.";

                header("Location: data_pembelian.php");
                exit;

            } catch (Throwable $e) {

                mysqli_rollback($conn);

                $error = "Pembelian gagal disimpan: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Pembelian - PharmaTrack</title>

    <link rel="stylesheet" href="../../assets/css/form_pembelian.css">
</head>

<body class="admin-dashboard">

    <div class="dashboard-container">

        <aside class="sidebar">

            <div class="sidebar-logo">
                <img src="../../assets/images/logo.png" alt="Logo PharmaTrack">
                <span>PharmaTrack</span>
            </div>

            <p class="menu-title">MENU UTAMA</p>

            <nav>

                <a href="../dashboard.php">
                    <span>▦</span> Dashboard
                </a>

                <a href="../obat/data_obat.php">
                    <span>💊</span> Data Obat
                </a>

                <a href="../kategori/data_kategori.php">
                    <span>▤</span> Kategori Obat
                </a>

                <a href="../supplier/data_supplier.php">
                    <span>♧</span> Data Supplier
                </a>

                <a href="data_pembelian.php" class="active">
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

        </aside>

        <main class="main-content">

            <div class="topbar">

                <div class="breadcrumb">
                    <span>Dashboard</span> Tambah Pembelian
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
                        <h2>Tambah Pembelian Stok Obat</h2>
                        <p>
                            Masukkan informasi transaksi pembelian stok obat dari supplier.
                        </p>
                    </div>

                    <a href="data_pembelian.php" class="btn-kembali">
                        Kembali ke Data Pembelian
                    </a>

                </div>

                <?php if ($error != "") : ?>

                    <div class="alert-error">
                        <?= htmlspecialchars($error); ?>
                    </div>

                <?php endif; ?>

                <div class="form-container">

                    <form action="" method="POST">

                        <div class="detail-section">

                            <h3>Informasi Pembelian</h3>

                            <div class="form-group">

                                <label>ID Pembelian</label>

                                <input
                                    type="text"
                                    value="<?= htmlspecialchars($id_pembelian); ?>"
                                    readonly
                                >

                            </div>

                            <div class="form-group">

                                <label>Supplier</label>

                                <select name="id_supplier" required>

                                    <option value="">Pilih Supplier</option>

                                    <?php while ($supplier = mysqli_fetch_assoc($query_supplier)) : ?>

                                        <option
                                            value="<?= htmlspecialchars($supplier["id_supplier"]); ?>"
                                            <?= $nama_supplier == $supplier["id_supplier"] ? "selected" : ""; ?>
                                        >
                                            <?= htmlspecialchars($supplier["nama_supplier"]); ?>
                                            - <?= htmlspecialchars($supplier["nama_perusahaan"]); ?>
                                        </option>

                                    <?php endwhile; ?>

                                </select>

                            </div>

                            <div class="form-group">

                                <label>Tanggal Pembelian</label>

                                <input
                                    type="date"
                                    name="tanggal_pembelian"
                                    value="<?= htmlspecialchars($tanggal_pembelian); ?>"
                                    required
                                >

                            </div>

                        </div>

                        <div class="detail-section">

                            <h3>Daftar Obat yang Dibeli</h3>

                            <div id="daftarObat">

                                <div class="obat-item">

                                    <div class="form-group">

                                        <label>Nama Obat</label>

                                        <select name="id_obat[]" required>

                                            <option value="">Pilih Obat</option>

                                            <?php
                                            mysqli_data_seek($query_obat, 0);

                                            while ($obat = mysqli_fetch_assoc($query_obat)) :
                                            ?>

                                                <option value="<?= htmlspecialchars($obat["id_obat"]); ?>">
                                                    <?= htmlspecialchars($obat["nama_obat"]); ?>
                                                </option>

                                            <?php endwhile; ?>

                                        </select>

                                    </div>

                                    <div class="form-group">

                                        <label>Jumlah Beli</label>

                                        <input
                                            type="number"
                                            name="jumlah_beli[]"
                                            min="1"
                                            placeholder="Masukkan jumlah"
                                            required
                                        >

                                    </div>

                                    <div class="form-group">

                                        <label>Harga Beli</label>

                                        <input
                                            type="number"
                                            name="harga_beli[]"
                                            min="0"
                                            step="0.01"
                                            placeholder="Masukkan harga beli"
                                            required
                                        >

                                    </div>

                                    <button
                                        type="button"
                                        class="btn-hapus-obat"
                                        style="display:none;"
                                    >
                                        Hapus Obat
                                    </button>

                                </div>

                            </div>

                            <button
                                type="button"
                                id="tambahObat"
                                class="btn-tambah-obat"
                            >
                                + Tambah Obat
                            </button>

                        </div>

                        <div class="form-actions">

                            <a href="data_pembelian.php" class="btn-batal">
                                Batal
                            </a>

                            <button type="submit" class="btn-simpan">
                                Simpan Pembelian
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </main>

    </div>

    <script src="../../assets/js/pembelian.js"></script>

</body>

</html>
