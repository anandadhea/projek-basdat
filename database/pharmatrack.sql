-- membuat database PharmaTrack
CREATE DATABASE PharmaTrack;

-- menggunakan database PharmaTrack
USE PharmaTrack;

--membuat tabel user
CREATE TABLE Users (
    id_user VARCHAR(10) AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(25) NOT NULL,
    role ENUM('Admin', 'Pelanggan') NOT NULL
)ENGINE=InnoDB;

-- membuat tabel admin
CREATE TABLE Admin (
    id_admin VARCHAR(10) PRIMARY KEY,
    id_user VARCHAR(10),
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
    id_pelanggan VARCHAR(10) PRIMARY KEY,
    id_user VARCHAR(10),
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