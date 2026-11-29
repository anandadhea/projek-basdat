
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori Obat - PharmaTrack</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body class="admin-dashboard">

    <aside class="sidebar">
        <div class="sidebar-logo">
            <img src="../../assets/images/logo.png" alt="Logo PharmaTrack">
        </div>

        <p class="menu-title">Menu Utama</p>

        <nav>
            <a href="../dashboard.php">Dashboard</a>
            <a href="../obat/index.php">Data Obat</a>
            <a href="index.php" class="active">Kategori Obat</a>
            <a href="../supplier/index.php">Data Supplier</a>
            <a href="../pembelian/index.php">Pembelian Stok Obat</a>
            <a href="../batch/index.php">Batch Obat</a>
            <a href="../pemesanan/index.php">Data Pemesanan</a>
            <a href="../pengeluaran/index.php">Pengeluaran Stok</a>
            <a href="../pelanggan/index.php">Data Pelanggan</a>
        </nav>
    </aside>

    <main class="main-content">

        <div class="topbar">
            <div class="admin-dropdown">
                <button type="button" class="admin-button">
                    <span>Admin</span>
                    <span>⌄</span>
                </button>

                <div class="dropdown-menu">
                    <a href="../profil.php">Profil Admin</a>
                    <a href="../../auth/logout.php">Logout</a>
                </div>
            </div>
        </div>

        <header class="dashboard-header">
            <h1>Kategori Obat</h1>
            <p>Kelola kategori obat yang tersedia di PharmaTrack.</p>
        </header>

        <section class="dashboard-cards">
            <div class="card">
                <h3>Total Kategori</h3>
                <p>4</p>
            </div>

            <div class="card">
                <h3>Total Jenis Obat</h3>
                <p>120</p>
            </div>
        </section>

        <section class="table-container">

            <div class="table-heading">
                <div>
                    <h2>Daftar Kategori Obat</h2>
                    <p>Informasi kategori obat yang terdaftar.</p>
                </div>

                <button class="btn-add">+ Tambah Kategori</button>
            </div>

            <div class="table-tools">
                <input
                    type="text"
                    class="search-input"
                    placeholder="Cari kategori obat..."
                >
            </div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Kategori</th>
                        <th>Nama Kategori</th>
                        <th>Deskripsi</th>
                        <th>Jumlah Obat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td>1</td>
                        <td>KAT001</td>
                        <td>Vitamin & Suplemen</td>
                        <td>Obat dan suplemen untuk menjaga kesehatan.</td>
                        <td>35</td>
                        <td>
                            <button class="btn-edit">Edit</button>
                            <button class="btn-delete">Hapus</button>
                        </td>
                    </tr>

                    <tr>
                        <td>2</td>
                        <td>KAT002</td>
                        <td>Analgesik</td>
                        <td>Obat untuk meredakan nyeri.</td>
                        <td>25</td>
                        <td>
                            <button class="btn-edit">Edit</button>
                            <button class="btn-delete">Hapus</button>
                        </td>
                    </tr>

                    <tr>
                        <td>3</td>
                        <td>KAT003</td>
                        <td>Antibiotik</td>
                        <td>Obat untuk menangani infeksi bakteri.</td>
                        <td>30</td>
                        <td>
                            <button class="btn-edit">Edit</button>
                            <button class="btn-delete">Hapus</button>
                        </td>
                    </tr>

                    <tr>
                        <td>4</td>
                        <td>KAT004</td>
                        <td>Obat Pencernaan</td>
                        <td>Obat untuk membantu mengatasi gangguan pencernaan.</td>
                        <td>30</td>
                        <td>
                            <button class="btn-edit">Edit</button>
                            <button class="btn-delete">Hapus</button>
                        </td>
                    </tr>
                </tbody>
            </table>

        </section>

    </main>

</body>
</html>
