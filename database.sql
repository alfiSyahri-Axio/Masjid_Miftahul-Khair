CREATE DATABASE IF NOT EXISTS masjid_db;
USE masjid_db;

CREATE TABLE IF NOT EXISTS jamaah (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    alamat VARCHAR(255),
    no_hp VARCHAR(20),
    email VARCHAR(254) NULL,
    firebase_uid VARCHAR(128) NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS keuangan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tanggal DATE NOT NULL,
    jenis ENUM('pemasukan', 'pengeluaran') NOT NULL,
    keterangan VARCHAR(255) NOT NULL,
    jumlah DECIMAL(12, 2) NOT NULL
);

CREATE TABLE IF NOT EXISTS kegiatan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kegiatan VARCHAR(150) NOT NULL,
    tanggal DATE NOT NULL,
    tempat VARCHAR(150)
);

CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(254) NULL,
    no_hp VARCHAR(20) NULL,
    firebase_uid VARCHAR(128) NULL UNIQUE
);
