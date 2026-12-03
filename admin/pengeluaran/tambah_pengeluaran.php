
<?php
session_start();
require_once __DIR__ . "/../../config/koneksi.php";

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] != "Admin") {
    header("Location: ../../auth/login.php");
    exit;
}

$error = "";

$tanggal_pengeluaran = date("Y-m-d");
$jenis_pengeluaran = "";
$alasan = "";

$id_batch_post = $_POST["id_batch"] ?? [""];
$jumlah_keluar_post = $_POST["jumlah_keluar"] ?? [""];

$jenis_list = [
    "Kedaluwarsa",
    "Rusak",
    "Hilang",
    "Penarikan Obat",
    "Lainnya"
];

// Mengambil daftar batch yang masih memiliki stok
$query_batch = mysqli_query($conn, "
    SELECT
        b.id_batch,
        b.tanggal_kadaluarsa,
        b.stok_tersisa,
        o.nama_obat
    FROM Batch_Obat b
    JOIN Detail_Pembelian dp
        ON b.id_detail_pembelian = dp.id_detail_pembelian
    JOIN Obat o
        ON dp.id_obat = o.id_obat
    WHERE b.stok_tersisa > 0
    ORDER BY o.nama_obat ASC, b.tanggal_kadaluarsa ASC
");

if (!$query_batch) {
    die("Gagal mengambil data batch: " . mysqli_error($conn));
}

$daftar_batch = [];

while ($batch = mysqli_fetch_assoc($query_batch)) {
    $daftar_batch[] = $batch;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $tanggal_pengeluaran = trim($_POST["tanggal_pengeluaran"] ?? "");
    $jenis_pengeluaran = trim($_POST["jenis_pengeluaran"] ?? "");
    $alasan = trim($_POST["alasan"] ?? "");

    $id_batch_post = $_POST["id_batch"] ?? [];
    $jumlah_keluar_post = $_POST["jumlah_keluar"] ?? [];

    if (
        $tanggal_pengeluaran == "" ||
        $jenis_pengeluaran == "" ||
        $alasan == "" ||
        empty($id_batch_post)
    ) {
        $error = "Lengkapi seluruh informasi pengeluaran terlebih dahulu.";
    } elseif (
        !in_array($jenis_pengeluaran, $jenis_list, true)
    ) {
        $error = "Jenis pengeluaran tidak valid.";
    } elseif (
        count($id_batch_post) != count($jumlah_keluar_post)
    ) {
        $error = "Rincian pengeluaran tidak lengkap.";
    } else {

        $valid = true;
        $rincian = [];
        $batch_terpilih = [];

        foreach ($id_batch_post as $i => $id_batch) {

            $id_batch = trim($id_batch);
            $jumlah = filter_var(
                $jumlah_keluar_post[$i] ?? null,
                FILTER_VALIDATE_INT
            );

            if (
                $id_batch == "" ||
                $jumlah === false ||
                $jumlah <= 0 ||
                in_array($id_batch, $batch_terpilih, true)
            ) {
                $valid = false;
                break;
            }

            $batch_terpilih[] = $id_batch;

            $rincian[] = [
                "id_batch" => $id_batch,
                "jumlah_keluar" => $jumlah
            ];
        }

        if (!$valid) {
            $error = "Periksa kembali batch dan jumlah pengeluaran. Setiap batch hanya boleh dipilih satu kali.";
        } else {

            try {

                mysqli_begin_transaction($conn);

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
                    throw new Exception("Data admin tidak ditemukan atau belum disetujui.");
                }

                $id_admin = $data_admin["id_admin"];

                // Membuat ID pengeluaran otomatis
                $query_id = mysqli_query($conn, "
                    SELECT id_pengeluaran
                    FROM Pengeluaran_Stok
                    WHERE id_pengeluaran REGEXP '^PG[0-9]+$'
                    ORDER BY CAST(SUBSTRING(id_pengeluaran, 3) AS UNSIGNED) DESC
                    LIMIT 1
                ");

                $data_id = mysqli_fetch_assoc($query_id);

                $nomor = $data_id
                    ? (int) substr($data_id["id_pengeluaran"], 2) + 1
                    : 1;

                $id_pengeluaran = "PG" . str_pad($nomor, 3, "0", STR_PAD_LEFT);

                // Menyimpan transaksi pengeluaran
                $query_simpan = mysqli_prepare($conn, "
                    INSERT INTO Pengeluaran_Stok
                    (
                        id_pengeluaran,
                        id_admin,
                        tanggal_pengeluaran,
                        alasan,
                        jenis_pengeluaran
                    )
                    VALUES (?, ?, ?, ?, ?)
                ");

                mysqli_stmt_bind_param(
                    $query_simpan,
                    "sssss",
                    $id_pengeluaran,
                    $id_admin,
                    $tanggal_pengeluaran,
                    $alasan,
                    $jenis_pengeluaran
                );

                mysqli_stmt_execute($query_simpan);
                mysqli_stmt_close($query_simpan);

                // Membuat ID detail pengeluaran otomatis
                $query_detail_id = mysqli_query($conn, "
                    SELECT id_detail_pengeluaran
                    FROM Detail_Pengeluaran
                    WHERE id_detail_pengeluaran REGEXP '^DGP[0-9]+$'
                    ORDER BY CAST(SUBSTRING(id_detail_pengeluaran, 4) AS UNSIGNED) DESC
                    LIMIT 1
                ");

                $data_detail_id = mysqli_fetch_assoc($query_detail_id);

                $nomor_detail = $data_detail_id
                    ? (int) substr($data_detail_id["id_detail_pengeluaran"], 3) + 1
                    : 1;

                // Menyiapkan query detail
                $query_detail = mysqli_prepare($conn, "
                    INSERT INTO Detail_Pengeluaran
                    (
                        id_detail_pengeluaran,
                        id_pengeluaran,
                        id_batch,
                        jumlah_keluar
                    )
                    VALUES (?, ?, ?, ?)
                ");

                // Memeriksa stok dan menyimpan detail
                foreach ($rincian as $detail) {

                    $id_batch = $detail["id_batch"];
                    $jumlah = $detail["jumlah_keluar"];

                    $query_cek = mysqli_prepare($conn, "
                        SELECT stok_tersisa
                        FROM Batch_Obat
                        WHERE id_batch = ?
                        FOR UPDATE
                    ");

                    mysqli_stmt_bind_param(
                        $query_cek,
                        "s",
                        $id_batch
                    );

                    mysqli_stmt_execute($query_cek);

                    $hasil_batch = mysqli_stmt_get_result($query_cek);
                    $data_batch = mysqli_fetch_assoc($hasil_batch);

                    mysqli_stmt_close($query_cek);

                    if (!$data_batch) {
                        throw new Exception("Batch obat tidak ditemukan.");
                    }

                    if ($jumlah > (int) $data_batch["stok_tersisa"]) {
                        throw new Exception(
                            "Jumlah pengeluaran melebihi stok batch " .
                            $id_batch . ". Stok tersedia: " .
                            $data_batch["stok_tersisa"] . "."
                        );
                    }
                    //kurangi stok
                    $query_stok = mysqli_prepare($conn, "
                        UPDATE Batch_Obat
                        SET stok_tersisa = stok_tersisa - ?
                        WHERE id_batch = ?
                        AND stok_tersisa >= ?
                    ");

                    mysqli_stmt_bind_param(
                        $query_stok,
                        "isi",
                        $jumlah,
                        $id_batch,
                        $jumlah
                    );

                    mysqli_stmt_execute($query_stok);

                    if (mysqli_stmt_affected_rows($query_stok) == 0) {
                        mysqli_stmt_close($query_stok);
                        throw new Exception("Stok batch gagal diperbarui.");
                    }

                    mysqli_stmt_close($query_stok);

                    // Menyimpan detail pengeluaran
                    $id_detail_pengeluaran = "DGP" . str_pad(
                        $nomor_detail,
                        5,
                        "0",
                        STR_PAD_LEFT
                    );

                    mysqli_stmt_bind_param(
                        $query_detail,
                        "sssi",
                        $id_detail_pengeluaran,
                        $id_pengeluaran,
                        $id_batch,
                        $jumlah
                    );

                    mysqli_stmt_execute($query_detail);

                    $nomor_detail++;
                }

                mysqli_stmt_close($query_detail);

                mysqli_commit($conn);

                $_SESSION["success_pengeluaran"] =
                    "Transaksi pengeluaran berhasil ditambahkan.";

                header("Location: data_pengeluaran.php");
                exit;

            } catch (Throwable $e) {

                mysqli_rollback($conn);

                $error = "Pengeluaran gagal disimpan: " . $e->getMessage();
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
    <title>Tambah Pengeluaran Stok</title>
    <link rel="stylesheet" href="../../assets/css/form_pengeluaran.css">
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

            <a href="../obat/data_obat.php">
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

            <a href="data_pengeluaran.php" class="active">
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
                <span>Dashboard</span>  Tambah Pengeluaran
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
                    <h2>Tambah Pengeluaran Stok</h2>
                    <p>Catat obat yang dikeluarkan dari persediaan apotek.</p>
                </div>

                <a href="data_pengeluaran.php" class="btn-kembali">
                    Kembali ke Data Pengeluaran
                </a>
            </div>

            <?php if ($error != "") : ?>
                <div class="alert-error">
                    <?= htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="form-container">

                <form method="POST" action="">

                    <div class="form-section">
                        <h3>Informasi Pengeluaran</h3>

                        <div class="form-grid">

                            <div class="form-group">
                                <label>ID Pengeluaran</label>
                                <input type="text" value="Otomatis saat disimpan" readonly>
                            </div>

                            <div class="form-group">
                                <label for="tanggal_pengeluaran">Tanggal Pengeluaran</label>
                                <input
                                    type="date"
                                    name="tanggal_pengeluaran"
                                    id="tanggal_pengeluaran"
                                    value="<?= htmlspecialchars($tanggal_pengeluaran); ?>"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="jenis_pengeluaran">Jenis Pengeluaran</label>
                                <select
                                    name="jenis_pengeluaran"
                                    id="jenis_pengeluaran"
                                    required
                                >
                                    <option value="">Pilih Jenis Pengeluaran</option>

                                    <?php foreach ($jenis_list as $jenis) : ?>
                                        <option
                                            value="<?= htmlspecialchars($jenis); ?>"
                                            <?= $jenis_pengeluaran == $jenis ? "selected" : ""; ?>
                                        >
                                            <?= htmlspecialchars($jenis); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group full-width">
                                <label for="alasan">Alasan Pengeluaran</label>
                                <textarea
                                    name="alasan"
                                    id="alasan"
                                    rows="3"
                                    maxlength="255"
                                    placeholder="Tuliskan alasan pengeluaran obat..."
                                    required
                                ><?= htmlspecialchars($alasan); ?></textarea>
                            </div>

                        </div>
                    </div>

                    <div class="form-section">
                        <div class="section-heading">
                            <div>
                                <h3>Rincian Obat yang Dikeluarkan</h3>
                                <p>Pilih batch obat dan masukkan jumlah yang akan dikeluarkan.</p>
                            </div>

                            <button type="button" class="btn-tambah-baris" onclick="tambahBaris()">
                                + Tambah Obat
                            </button>
                        </div>

                        <div id="daftarRincian">

                            <?php foreach ($id_batch_post as $i => $batch_post) : ?>
                                <div class="rincian-row">

                                    <div class="form-group">
                                        <label>Batch Obat</label>

                                        <select name="id_batch[]" required>
                                            <option value="">Pilih Batch Obat</option>

                                            <?php foreach ($daftar_batch as $batch) : ?>
                                                <option
                                                    value="<?= htmlspecialchars($batch["id_batch"]); ?>"
                                                    <?= $batch_post == $batch["id_batch"] ? "selected" : ""; ?>
                                                >
                                                    <?= htmlspecialchars($batch["id_batch"]); ?>
                                                    - <?= htmlspecialchars($batch["nama_obat"]); ?>
                                                    (Stok: <?= $batch["stok_tersisa"]; ?>)
                                                    - Kedaluwarsa:
                                                    <?= date("d-m-Y", strtotime($batch["tanggal_kadaluarsa"])); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label>Jumlah Keluar</label>

                                        <input
                                            type="number"
                                            name="jumlah_keluar[]"
                                            min="1"
                                            value="<?= htmlspecialchars($jumlah_keluar_post[$i] ?? ""); ?>"
                                            placeholder="Masukkan jumlah"
                                            required
                                        >
                                    </div>

                                    <button
                                        type="button"
                                        class="btn-hapus-baris"
                                        onclick="hapusBaris(this)"
                                    >
                                        Hapus
                                    </button>

                                </div>
                            <?php endforeach; ?>

                        </div>

                        <?php if (count($daftar_batch) == 0) : ?>
                            <p class="info-stok-kosong">
                                Belum ada batch obat yang memiliki stok tersisa.
                            </p>
                        <?php endif; ?>

                    </div>

                    <div class="form-actions">
                        <a href="data_pengeluaran.php" class="btn-batal">
                            Batal
                        </a>

                        <button
                            type="submit"
                            class="btn-simpan"
                            <?= count($daftar_batch) == 0 ? "disabled" : ""; ?>
                        >
                            Simpan Pengeluaran
                        </button>
                    </div>

                </form>

            </div>

        </div>

    </main>

</div>

<script>
const daftarBatch = <?= json_encode($daftar_batch, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

function tambahBaris() {
    const container = document.getElementById("daftarRincian");

    const baris = document.createElement("div");
    baris.className = "rincian-row";

    let pilihan = '<option value="">Pilih Batch Obat</option>';

    daftarBatch.forEach(function(batch) {
        const tanggal = batch.tanggal_kadaluarsa.split("-").reverse().join("-");

        pilihan += `
            <option value="${escapeHTML(batch.id_batch)}">
                ${escapeHTML(batch.id_batch)} - ${escapeHTML(batch.nama_obat)}
                (Stok: ${Number(batch.stok_tersisa)})
                - Kedaluwarsa: ${tanggal}
            </option>
        `;
    });

    baris.innerHTML = `
        <div class="form-group">
            <label>Batch Obat</label>
            <select name="id_batch[]" required>
                ${pilihan}
            </select>
        </div>

        <div class="form-group">
            <label>Jumlah Keluar</label>
            <input
                type="number"
                name="jumlah_keluar[]"
                min="1"
                placeholder="Masukkan jumlah"
                required
            >
        </div>

        <button
            type="button"
            class="btn-hapus-baris"
            onclick="hapusBaris(this)">
            Hapus
        </button>
    `;

    container.appendChild(baris);
}

function hapusBaris(button) {
    const container = document.getElementById("daftarRincian");

    if (container.children.length > 1) {
        button.closest(".rincian-row").remove();
    } else {
        alert("Minimal harus ada satu rincian obat.");
    }
}

function escapeHTML(value) {
    return String(value).replace(/[&<>"']/g, function(char) {
        return {
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#039;"
        }[char];
    });
}
</script>

</body>
</html>
