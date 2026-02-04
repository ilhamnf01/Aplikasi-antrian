-- Database Schema untuk Aplikasi Antrian
-- Created: 2024

-- Table Users
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    role ENUM('admin', 'petugas', 'pengunjung') NOT NULL,
    email VARCHAR(100),
    telepon VARCHAR(15),
    status VARCHAR(20) DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table Loket
CREATE TABLE loket (
    id_loket INT AUTO_INCREMENT PRIMARY KEY,
    kode_loket VARCHAR(10) NOT NULL UNIQUE,
    nama_loket VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    status VARCHAR(20) DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table Antrian
CREATE TABLE antrian (
    id_antrian INT AUTO_INCREMENT PRIMARY KEY,
    id_loket INT NOT NULL,
    nomor_antrian VARCHAR(50) NOT NULL,
    status ENUM('menunggu', 'dipanggil', 'selesai', 'lewati') DEFAULT 'menunggu',
    tanggal DATE NOT NULL,
    waktu_ambil TIME NOT NULL,
    waktu_panggil TIME,
    waktu_selesai TIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_loket) REFERENCES loket(id_loket),
    INDEX idx_loket_status (id_loket, status),
    INDEX idx_tanggal (tanggal),
    INDEX idx_nomor (nomor_antrian)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table Laporan Harian
CREATE TABLE laporan_harian (
    id_laporan INT AUTO_INCREMENT PRIMARY KEY,
    id_loket INT NOT NULL,
    tanggal DATE NOT NULL,
    total_antrian INT DEFAULT 0,
    total_selesai INT DEFAULT 0,
    total_lewati INT DEFAULT 0,
    rata_waktu_layanan INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_loket) REFERENCES loket(id_loket),
    UNIQUE KEY unique_loket_tanggal (id_loket, tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert Sample Data
-- Admin User
INSERT INTO users (username, password, nama_lengkap, role, email) VALUES
('admin', '$2y$10$7i5NDdVycTiotD65Pvm.eexAChZ7y.9qXYL8L3k4REHeqYZfbUTeK', 'Administrator', 'admin', 'admin@antrian.local');

-- Petugas Users
INSERT INTO users (username, password, nama_lengkap, role, email) VALUES
('petugas_a', '$2y$10$7i5NDdVycTiotD65Pvm.eexAChZ7y.9qXYL8L3k4REHeqYZfbUTeK', 'Petugas Loket A', 'petugas', 'petugas_a@antrian.local'),
('petugas_b', '$2y$10$7i5NDdVycTiotD65Pvm.eexAChZ7y.9qXYL8L3k4REHeqYZfbUTeK', 'Petugas Loket B', 'petugas', 'petugas_b@antrian.local'),
('petugas_c', '$2y$10$7i5NDdVycTiotD65Pvm.eexAChZ7y.9qXYL8L3k4REHeqYZfbUTeK', 'Petugas Loket C', 'petugas', 'petugas_c@antrian.local');

-- Sample Loket
INSERT INTO loket (kode_loket, nama_loket, deskripsi, status) VALUES
('A', 'Loket A', 'Pelayanan Umum', 'aktif'),
('B', 'Loket B', 'Pelayanan Khusus', 'aktif'),
('C', 'Loket C', 'Pendaftaran', 'aktif');
