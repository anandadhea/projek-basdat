
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Supplier - PharmaTrack</title>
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
            <a href="../kategori/index.php">Kategori Obat</a>
            <a href="index.php" class="active">Data Supplier</a>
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
            <h1>Data Supplier</h1>
            <p>Kelola informasi pemasok obat PharmaTrack.</p>
        </header>

        <section class="dashboard-cards">

            <div class="card">
                <h3>Total Supplier</h3>
                <p>12</p>
            </div>

            <div class="card">
                <h3>Supplier Aktif</h3>
                <p>10</p>
            </div>

            <div class="card">
                <h3>Total Pembelian</h3>
                <p>35</p>
            </div>

        </section>

        <section class="table-container">

            <div class="table-heading">
                <div>
                    <h2>Daftar Supplier</h2>
                    <p>Informasi supplier yang bekerja sama dengan apotek.</p>
                </div>

                <button class="btn-add">+ Tambah Supplier</button>
            </div>

            <div class="table-tools">
                <input
                    type="text"
                    class="search-input"
                    placeholder="Cari nama supplier..."
                >
            </div>

            <table class="data-table">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Supplier</th>
                        <th>Nama Supplier</th>
                        <th>Nomor Telepon</th>
                        <th>Email</th>
                        <th>Alamat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <tr>
                        <td>1</td>
                        <td>SUP001</td>
                        <td>PT Sehat Farma</td>
                        <td>081234567890</td>
                        <td>sehatfarma@email.com</td>
                        <td>Bandung</td>
                        <td>
                            <button class="btn-edit">Edit</button>
                            <button class="btn-delete">Hapus</button>
                        </td>
                    </tr>

                    <tr>
                        <td>2</td>
                        <td>SUP002</td>
                        <td>CV Medika Jaya</td>
                        <td>082345678901</td>
                        <td>medikajaya@email.com</td>
                        <td>Jakarta</td>
                        <td>
                            <button class="btn-edit">Edit</button>
                            <button class="btn-delete">Hapus</button>
                        </td>
                    </tr>

                    <tr>
                        <td>3</td>
                        <td>SUP003</td>
                        <td>PT Farma Utama</td>
                        <td>083456789012</td>
                        <td>farmautama@email.com</td>
                        <td>Bekasi</td>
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
