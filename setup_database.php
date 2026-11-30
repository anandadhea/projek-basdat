
<?php
$host = "localhost";
$user = "root";
$password = "";

// Lokasi file SQL
$sqlFile = __DIR__ . "/database/pharmatrack.sql";

$conn = mysqli_connect($host, $user, $password);

if (!$conn) {
    die("Koneksi MySQL gagal: " . mysqli_connect_error());
}

// Memeriksa file SQL
if (!file_exists($sqlFile)) {
    die("File pharmatrack.sql tidak ditemukan!");
}

// Membaca isi file SQL
$sql = file_get_contents($sqlFile);

if ($sql === false || trim($sql) === "") {
    die("File SQL kosong atau tidak dapat dibaca!");
}

// Menjalankan seluruh perintah SQL
if (mysqli_multi_query($conn, $sql)) {
    do {
        if ($result = mysqli_store_result($conn)) {
            mysqli_free_result($result);
        }
    } while (mysqli_next_result($conn));

    if (mysqli_errno($conn)) {
        die("Setup database gagal: " . mysqli_error($conn));
    }

    echo "Database PharmaTrack berhasil disiapkan!";
} else {
    die("Setup database gagal: " . mysqli_error($conn));
}

mysqli_close($conn);
?>
