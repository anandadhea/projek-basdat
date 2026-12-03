
<?php
session_start();
require_once __DIR__ . "/../config/koneksi.php";

// Pastikan pelanggan sudah login
if (
    !isset($_SESSION["id_user"]) ||
    $_SESSION["role"] != "Pelanggan"
) {
    header("Location: ../auth/login.php");
    exit;
}

// Pastikan keranjang tidak kosong
if (empty($_SESSION["keranjang"])) {
    header("Location: keranjang.php");
    exit;
}

$id_user = $_SESSION["id_user"];
$keranjang = $_SESSION["keranjang"];

try {

    $stmt = mysqli_prepare($conn, "SELECT id_pelanggan FROM Pelanggan WHERE id_user = ?");

    mysqli_stmt_bind_param($stmt, "s", $id_user);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $pelanggan = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$pelanggan) {
        throw new Exception("Data pelanggan tidak ditemukan.");
    }

    $id_pelanggan = $pelanggan["id_pelanggan"];

    // Ambil admin yang sudah disetujui
    $result_admin = mysqli_query($conn, "
        SELECT id_admin
        FROM Admin
        WHERE status_admin = 'Disetujui'
        ORDER BY id_admin ASC
        LIMIT 1
    ");

    $admin = mysqli_fetch_assoc($result_admin);

    if (!$admin) {
        throw new Exception(
            "Belum ada admin yang berstatus Disetujui."
        );
    }

    $id_admin = $admin["id_admin"];

    // Mulai transaksi database
    mysqli_begin_transaction($conn);

    $total_pemesanan = 0;
    $data_obat = [];

    // Periksa obat dan hitung total
    foreach ($keranjang as $id_obat => $item) {

        $jumlah = (int) $item["jumlah"];

        if ($jumlah <= 0) {
            throw new Exception("Jumlah obat tidak valid.");
        }

        $stmt = mysqli_prepare($conn, "
            SELECT
                o.nama_obat,
                o.harga_jual,
                COALESCE(SUM(b.stok_tersisa), 0) AS stok
            FROM Obat o
            LEFT JOIN Detail_Pembelian dp
                ON o.id_obat = dp.id_obat
            LEFT JOIN Batch_Obat b
                ON dp.id_detail_pembelian = b.id_detail_pembelian
            WHERE o.id_obat = ?
            GROUP BY o.id_obat, o.nama_obat, o.harga_jual
        ");

        mysqli_stmt_bind_param($stmt, "s", $id_obat);
        mysqli_stmt_execute($stmt);

        $result_obat = mysqli_stmt_get_result($stmt);
        $obat = mysqli_fetch_assoc($result_obat);

        mysqli_stmt_close($stmt);

        if (!$obat) {
            throw new Exception("Obat tidak ditemukan.");
        }

        if ($jumlah > (int) $obat["stok"]) {
            throw new Exception(
                "Stok obat " . $obat["nama_obat"] .
                " tidak mencukupi."
            );
        }

        $harga = (float) $obat["harga_jual"];
        $subtotal = $harga * $jumlah;

        $total_pemesanan += $subtotal;

        $data_obat[] = [
            "id_obat" => $id_obat,
            "harga" => $harga,
            "jumlah" => $jumlah
        ];
    }

    // Buat ID pemesanan
    $id_pemesanan = "P" . strtoupper(bin2hex(random_bytes(4)));

    // Simpan data pemesanan
    $stmt = mysqli_prepare($conn, "
        INSERT INTO Pemesanan (
            id_pemesanan,
            id_pelanggan,
            id_admin,
            tanggal_pemesanan,
            total_pemesanan,
            status_pemesanan
        )
        VALUES (?, ?, ?, CURDATE(), ?, 'Menunggu')
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "sssd",
        $id_pemesanan,
        $id_pelanggan,
        $id_admin,
        $total_pemesanan
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Simpan detail pemesanan
    foreach ($data_obat as $detail) {

        $id_detail = "D" . strtoupper(bin2hex(random_bytes(4)));

        $stmt = mysqli_prepare($conn, "
            INSERT INTO Detail_Pemesanan (
                id_detail_pemesanan,
                id_pemesanan,
                id_obat,
                harga_pesan,
                jumlah_pesan
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "sssdi",
            $id_detail,
            $id_pemesanan,
            $detail["id_obat"],
            $detail["harga"],
            $detail["jumlah"]
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    // Simpan seluruh perubahan
    mysqli_commit($conn);

    // Kosongkan keranjang
    unset($_SESSION["keranjang"]);

    // Simpan ID pemesanan terakhir
    $_SESSION["id_pemesanan_terakhir"] = $id_pemesanan;

    // Arahkan ke halaman pembayaran
    header(
        "Location: pembayaran.php?id_pemesanan=" .
        urlencode($id_pemesanan)
    );
    exit;

} catch (Throwable $e) {

    // Batalkan perubahan jika terjadi kesalahan
    if ($conn->errno === 0 || $conn->errno > 0) {
        try {
            mysqli_rollback($conn);
        } catch (Throwable $rollback_error) {
            // Tidak perlu tindakan tambahan
        }
    }

    $_SESSION["error_checkout"] = $e->getMessage();

    header("Location: keranjang.php");
    exit;
}
