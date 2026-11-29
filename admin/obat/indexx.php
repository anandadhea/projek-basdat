
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Obat - PharmaTrack</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body class="admin-dashboard">

    <div class="dashboard-container">

        <!-- SIDEBAR -->
        <aside class="sidebar">

            <div class="sidebar-logo">
                <img src="../../assets/images/logo.png" alt="Logo PharmaTrack">
                <span>PharmaTrack</span>
            </div>

            <p class="menu-title">MENU UTAMA</p>

            <nav class="sidebar-menu">
                <a href="../dashboard.php"><span>▦</span> Dashboard</a>
                <a href="index.php" class="active"><span>💊</span> Data Obat</a>
                <a href="../kategori/index.php"><span>▤</span> Kategori Obat</a>
                <a href="../supplier/index.php"><span>♧</span> Data Supplier</a>
                <a href="../pembelian/index.php"><span>🛒</span> Pembelian Stok Obat</a>
                <a href="../batch/index.php"><span>▣</span> Batch Obat</a>
                <a href="../pemesanan/index.php"><span>▤</span> Data Pemesanan</a>
                <a href="../pengeluaran/index.php"><span>↗</span> Pengeluaran Stok</a>
                <a href="../pelanggan/index.php"><span>♙</span> Data Pelanggan</a>
            </nav>

            <div class="sidebar-bottom">
                <a href="../../auth/logout.php">
                    <span>↪</span> Logout
                </a>
            </div>

        </aside>


        <!-- MAIN CONTENT -->
        <main class="main-content">

            <div class="topbar">
                <div class="breadcrumb">
                    <span>Halaman</span> / Data Obat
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


            <!-- PAGE HEADER -->
            <header class="dashboard-header">
                <div>
                    <h1>Data Obat</h1>
                    <p>Kelola informasi dan data obat apotek.</p>
                </div>
            </header>


            <!-- SUMMARY -->
            <section class="dashboard-cards obat-summary">

                <div class="card">
                    <div class="card-icon icon-obat">💊</div>
                    <div class="card-info">
                        <h3>Total Jenis Obat</h3>
                        <p>-</p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-icon icon-pesanan">📦</div>
                    <div class="card-info">
                        <h3>Total Stok Obat</h3>
                        <p>-</p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-icon icon-expired">⚠️</div>
                    <div class="card-info">
                        <h3>Stok Menipis</h3>
                        <p>-</p>
                    </div>
                </div>

            </section>


            <!-- DATA TABLE -->
            <section class="table-container">

                <div class="table-heading">
                    <div>
                        <h2>Daftar Obat</h2>
                        <p>Informasi obat yang tersedia di apotek.</p>
                    </div>

                    <button class="btn-add" type="button">
                        + Tambah Obat
                    </button>
                </div>

                <div class="table-tools">
                    <input
                        type="text"
                        placeholder="Cari nama obat..."
                        class="search-input"
                    >

                    <select class="filter-select">
                        <option value="">Semua Jenis Obat</option>
                        <option>Tablet</option>
                        <option>Kapsul</option>
                        <option>Cair</option>
                    </select>
                </div>

                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama Obat</th>
                                <th>Merek</th>
                                <th>Jenis</th>
                                <th>Harga Jual</th>
                                <th>Stok Minimum</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr>
                                <td>1</td>
                                <td>Paracetamol</td>
                                <td>Kimia Farma</td>
                                <td>Tablet</td>
                                <td>Rp5.000</td>
                                <td>10</td>
                                <td>
                                    <button class="btn-edit" type="button">Edit</button>
                                    <button class="btn-delete" type="button">Hapus</button>
                                </td>
                            </tr>

                            <tr>
                                <td>2</td>
                                <td>Amoxicillin</td>
                                <td>Novapharin</td>
                                <td>Kapsul</td>
                                <td>Rp12.000</td>
                                <td>15</td>
                                <td>
                                    <button class="btn-edit" type="button">Edit</button>
                                    <button class="btn-delete" type="button">Hapus</button>
                                </td>
                            </tr>

                            <tr>
                                <td>3</td>
                                <td>Vitamin C</td>
                                <td>IPI</td>
                                <td>Tablet</td>
                                <td>Rp8.000</td>
                                <td>20</td>
                                <td>
                                    <button class="btn-edit" type="button">Edit</button>
                                    <button class="btn-delete" type="button">Hapus</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

            </section>

        </main>
    </div>

</body>
</html>
