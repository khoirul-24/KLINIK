CREATE DATABASE IF NOT EXISTS db_klinik;
USE db_klinik;

-- 1. Tabel Users (Untuk Login & Logout)
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    PASSWORD VARCHAR(255) NOT NULL,
    nama_petugas VARCHAR(100) NOT NULL
);

-- 2. Tabel Pasien (Master Data)
CREATE TABLE pasien (
    id_pasien INT AUTO_INCREMENT PRIMARY KEY,
    no_rm VARCHAR(20) NOT NULL UNIQUE,
    nama_pasien VARCHAR(100) NOT NULL,
    jenis_kelamin ENUM('Laki-laki', 'Perempuan') NOT NULL,
    alamat TEXT NOT NULL,
    no_hp VARCHAR(15) NOT NULL
);

ALTER TABLE pasien ADD COLUMN tgl_lahir DATE NULL AFTER jenis_kelamin;

-- 3. Tabel Dokter (Master Data)
CREATE TABLE dokter (
    id_dokter INT AUTO_INCREMENT PRIMARY KEY,
    nama_dokter VARCHAR(100) NOT NULL,
    spesialis VARCHAR(50) NOT NULL,
    jadwal_praktik VARCHAR(100) NOT NULL
);

ALTER TABLE dokter ADD COLUMN no_hp VARCHAR(20) NULL AFTER spesialis;

-- 4. Tabel Rekam Medis (Tabel Transaksi dengan Foreign Key)
CREATE TABLE rekam_medis (
    id_rm INT AUTO_INCREMENT PRIMARY KEY,
    id_pasien INT NOT NULL,
    id_dokter INT NOT NULL,
    tgl_periksa DATE NOT NULL,
    keluhan TEXT NOT NULL,
    diagnosa TEXT NOT NULL,
    tindakan_obat TEXT NOT NULL,
    FOREIGN KEY (id_pasien) REFERENCES pasien(id_pasien) ON DELETE CASCADE,
    FOREIGN KEY (id_dokter) REFERENCES dokter(id_dokter) ON DELETE CASCADE
);

-- data login sementara

INSERT INTO pasien (no_rm, nama_pasien, jenis_kelamin, alamat, no_hp) VALUES 
('RM-001', 'Budi Santoso', 'Laki-laki', 'Jl. Margonda Raya No. 12, Depok', '081234567890'),
('RM-002', 'Siti Aminah', 'Perempuan', 'Jl. Raya Sawangan No. 45, Depok', '085678901234');

INSERT INTO dokter (nama_dokter, spesialis, jadwal_praktik) VALUES 
('dr. Andi Wijaya', 'Umum', 'Senin - Jumat (08.00 - 14.00)'),
('drg. Rina Marlina', 'Gigi', 'Selasa & Kamis (13.00 - 18.00)');

INSERT INTO rekam_medis (id_pasien, id_dokter, tgl_periksa, keluhan, diagnosa, tindakan_obat) VALUES 
(1, 1, '2026-12-02', 'Demam dan pusing sejak kemarin', 'ISPA Ringan', 'Paracetamol 3x1, Vitamin C');



-- gambar

ALTER TABLE pasien ADD COLUMN foto VARCHAR(255) DEFAULT 'default.png';
ALTER TABLE dokter ADD COLUMN foto VARCHAR(255) DEFAULT 'default.png';
ALTER TABLE rekam_medis ADD COLUMN foto_rm VARCHAR(255) DEFAULT NULL;

-- katalog + pembayaran

-- 1. Membuat tabel Katalog Obat & Layanan Medis
CREATE TABLE IF NOT EXISTS katalog (
    id_katalog INT(11) NOT NULL AUTO_INCREMENT,
    kode_item VARCHAR(20) NOT NULL UNIQUE,
    nama_item VARCHAR(100) NOT NULL,
    kategori ENUM('Obat', 'Layanan') NOT NULL,
    harga INT(11) NOT NULL,
    stok INT(11) NOT NULL DEFAULT 0,
    foto VARCHAR(255) DEFAULT 'default.png',
    PRIMARY KEY (id_katalog)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

-- 2. Membuat tabel Transaksi Pembayaran (Relasi ke Rekam Medis & Katalog)
CREATE TABLE IF NOT EXISTS pembayaran (
    id_bayar INT(11) NOT NULL AUTO_INCREMENT,
    no_invoice VARCHAR(30) NOT NULL UNIQUE,
    id_rm INT(11) NOT NULL,
    id_katalog INT(11) NOT NULL,
    jumlah INT(11) NOT NULL DEFAULT 1,
    total_harga INT(11) NOT NULL,
    uang_bayar INT(11) NOT NULL DEFAULT 0,
    kembalian INT(11) NOT NULL DEFAULT 0,
    status_bayar ENUM('Lunas', 'Belum Lunas') NOT NULL DEFAULT 'Lunas',
    tgl_bayar DATE NOT NULL,
    PRIMARY KEY (id_bayar),
    CONSTRAINT fk_bayar_rm FOREIGN KEY (id_rm) REFERENCES rekam_medis(id_rm) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_bayar_katalog FOREIGN KEY (id_katalog) REFERENCES katalog(id_katalog) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

-- 3. Mengisi contoh data awal untuk Katalog Obat & Layanan Klinik
INSERT INTO katalog (kode_item, nama_item, kategori, harga, stok, foto) VALUES
('LYN-001', 'Konsultasi Dokter Umum', 'Layanan', 50000, 999, 'default.png'),
('LYN-002', 'Pemeriksaan & Pembersihan Karang Gigi', 'Layanan', 150000, 999, 'default.png'),
('OBT-001', 'Paracetamol 500mg (1 Strip)', 'Obat', 12000, 50, 'default.png'),
('OBT-002', 'Amoxicillin 500mg (1 Strip)', 'Obat', 18000, 40, 'default.png'),
('OBT-003', 'Vitamin C 500mg (1 Botol)', 'Obat', 35000, 25, 'default.png');

SELECT * FROM katalog;

-- pembayaran

DESCRIBE pembayaran;

CREATE TABLE IF NOT EXISTS pembayaran (
    id_bayar INT AUTO_INCREMENT PRIMARY KEY,
    no_invoice VARCHAR(30) NOT NULL,
    id_rm INT NOT NULL,
    id_katalog INT NOT NULL,
    jumlah INT NOT NULL DEFAULT 1,
    total_harga INT NOT NULL DEFAULT 0,
    uang_bayar INT NOT NULL DEFAULT 0,
    kembalian INT NOT NULL DEFAULT 0,
    status_bayar ENUM('Lunas', 'Belum Lunas') DEFAULT 'Belum Lunas',
    tgl_bayar DATE NOT NULL,
    FOREIGN KEY (id_rm) REFERENCES rekam_medis(id_rm) ON DELETE CASCADE,
    FOREIGN KEY (id_katalog) REFERENCES katalog(id_katalog) ON DELETE CASCADE
);

SELECT * FROM pembayaran;