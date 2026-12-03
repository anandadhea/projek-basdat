-- membuat database PharmaTrack
CREATE DATABASE IF NOT EXISTS PharmaTrack;

-- menggunakan database PharmaTrack
USE PharmaTrack;

--membuat tabel user
CREATE TABLE Users (
    id_user VARCHAR(10) PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('Admin', 'Pelanggan') NOT NULL
)ENGINE=InnoDB;

-- membuat tabel admin
CREATE TABLE Admin (
    id_admin VARCHAR(10) PRIMARY KEY,
    id_user VARCHAR(10) NOT NULL UNIQUE,
    tanggal_lahir DATE,
    jenis_kelamin ENUM('Laki-laki', 'Perempuan'),
    --alamat
    provinsi VARCHAR(100),
    kabupaten VARCHAR(100),
    kecamatan VARCHAR(100),
    desa VARCHAR(100),
    nama_jalan VARCHAR(150),

    FOREIGN KEY (id_user) REFERENCES Users (id_user)
)ENGINE=InnoDB;

-- membuat tabel pelanggan
CREATE TABLE Pelanggan (
    id_pelanggan VARCHAR(10) PRIMARY KEY NOT NULL,
    id_user VARCHAR(10) NOT NULL UNIQUE,
    tanggal_lahir DATE,
    jenis_kelamin ENUM('Laki-laki', 'Perempuan'),
    -- alamat
    provinsi VARCHAR(100),
    kabupaten VARCHAR(100),
    kecamatan VARCHAR(100),
    desa VARCHAR(100),
    nama_jalan VARCHAR(150),

    FOREIGN KEY (id_user) REFERENCES Users (id_user)
)ENGINE=InnoDB;

-- membuat tabel kategori obat
CREATE TABLE Kategori_Obat(
    id_kategori VARCHAR(10) PRIMARY KEY NOT NULL,
    kategori VARCHAR(50) NOT NULL,
    deskripsi VARCHAR(255)
)ENGINE=InnoDB;

-- membuat tabel supplier
CREATE TABLE Supplier (
    id_supplier VARCHAR(10) PRIMARY KEY NOT NULL,
    nama_supplier VARCHAR(100) NOT NULL,
    nama_perusahaan VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    no_telepon VARCHAR(15) NOT NULL,
    alamat VARCHAR(255) NOT NULL
)ENGINE=InnoDB;

-- membuat tabel obat 
CREATE TABLE Obat (
    id_obat VARCHAR(10) PRIMARY KEY NOT NULL,
    id_kategori VARCHAR(10) NOT NULL,
    nama_obat VARCHAR(100) NOT NULL,
    merek_obat VARCHAR(100) NOT NULL,
    jenis_obat VARCHAR(50) NOT NULL,
    fungsi_obat VARCHAR(255) NOT NULL,
    harga_jual DECIMAL(12,2) NOT NULL,
    deskripsi_obat TEXT NOT NULL,
    aturan_penggunaan TEXT NOT NULL,
    peringatan TEXT NOT NULL,
    stok_minimum INT NOT NULL,

    FOREIGN KEY (id_kategori) REFERENCES Kategori_Obat(id_kategori)
) ENGINE=InnoDB;

-- membuat tabel pembelian obat
CREATE TABLE PembelianStok_Obat (
    id_pembelian VARCHAR(10) PRIMARY KEY NOT NULL,
    id_supplier VARCHAR(10) NOT NULL,
    id_admin VARCHAR(10) NOT NULL,
    tanggal_pembelian DATE NOT NULL,
    status_pembelian VARCHAR(30) NOT NULL,

    FOREIGN KEY (id_supplier) REFERENCES Supplier(id_supplier),
    FOREIGN KEY (id_admin) REFERENCES Admin(id_admin)
) ENGINE=InnoDB;

-- membuat tabel detail pembelian
CREATE TABLE Detail_Pembelian (
    id_detail_pembelian VARCHAR(10) PRIMARY KEY NOT NULL,
    id_pembelian VARCHAR(10) NOT NULL,
    id_obat VARCHAR(10) NOT NULL,
    jumlah_beli INT NOT NULL,
    harga_beli DECIMAL(12,2) NOT NULL,

    FOREIGN KEY (id_pembelian) REFERENCES PembelianStok_Obat(id_pembelian),
    FOREIGN KEY (id_obat) REFERENCES Obat(id_obat)
) ENGINE=InnoDB;

-- membuat tabel batch obat
CREATE TABLE Batch_Obat (
    id_batch VARCHAR(10) PRIMARY KEY  NOT NULL,
    id_detail_pembelian VARCHAR(10) NOT NULL,
    tanggal_kedatangan DATE NOT NULL,
    tanggal_kadaluarsa DATE NOT NULL,
    jumlah_awal INT NOT NULL,
    stok_tersisa INT NOT NULL,

    FOREIGN KEY (id_detail_pembelian) REFERENCES Detail_Pembelian(id_detail_pembelian)
) ENGINE=InnoDB;

-- membuat tabel pengeluaran stok
CREATE TABLE Pengeluaran_Stok (
    id_pengeluaran VARCHAR(10) PRIMARY KEY NOT NULL,
    id_admin VARCHAR(10) NOT NULL,
    tanggal_pengeluaran DATE NOT NULL,
    alasan VARCHAR(255) NOT NULL,
    jenis_pengeluaran VARCHAR(100) NOT NULL,

    FOREIGN KEY (id_admin) REFERENCES Admin(id_admin)
)ENGINE=InnoDB;

-- membuat tabel detail pengeluaran
CREATE TABLE Detail_Pengeluaran (
    id_detail_pengeluaran VARCHAR(10) PRIMARY KEY NOT NULL,
    id_pengeluaran VARCHAR(10) NOT NULL,
    id_batch VARCHAR(10) NOT NULL,
    jumlah_keluar INT NOT NULL,

    FOREIGN KEY (id_pengeluaran) REFERENCES Pengeluaran_Stok(id_pengeluaran),
    FOREIGN KEY (id_batch) REFERENCES Batch_Obat(id_batch)
) ENGINE=InnoDB;

-- membuat tabel pesanan
CREATE TABLE Pemesanan (
    id_pemesanan VARCHAR(10) PRIMARY KEY NOT NULL,
    id_pelanggan VARCHAR(10) NOT NULL,
    id_admin VARCHAR(10) NOT NULL,
    tanggal_pemesanan DATE NOT NULL,
    total_pemesanan DECIMAL(12,2) NOT NULL,
    status_pemesanan VARCHAR(30) NOT NULL,

    FOREIGN KEY (id_pelanggan) REFERENCES Pelanggan(id_pelanggan),
    FOREIGN KEY (id_admin) REFERENCES Admin (id_admin)
) ENGINE=InnoDB;

-- membuat tabel detail pesanan
CREATE TABLE Detail_Pemesanan (
    id_detail_pemesanan VARCHAR(10) PRIMARY KEY NOT NULL,
    id_pemesanan VARCHAR(10) NOT NULL,
    id_obat VARCHAR(10) NOT NULL,
    harga_pesan DECIMAL(12,2) NOT NULL,
    jumlah_pesan INT NOT NULL,

    FOREIGN KEY (id_pemesanan) REFERENCES Pemesanan(id_pemesanan),
    FOREIGN KEY (id_obat) REFERENCES Obat(id_obat)
) ENGINE=InnoDB;

-- membuat tabel pembayaran
CREATE TABLE Pembayaran (
    id_pembayaran VARCHAR(10) PRIMARY KEY NOT NULL,
    id_pemesanan VARCHAR(10) NOT NULL UNIQUE,
    tanggal_pembayaran DATE NOT NULL,
    metode_pembayaran VARCHAR(50) NOT NULL,
    jumlah_pembayaran DECIMAL(12,2) NOT NULL,
    status_pembayaran VARCHAR(30) NOT NULL,

    FOREIGN KEY (id_pemesanan) REFERENCES Pemesanan(id_pemesanan)
) ENGINE=InnoDB;

