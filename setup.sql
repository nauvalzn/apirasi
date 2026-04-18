CREATE DATABASE IF NOT EXISTS db_aspirasi
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE db_aspirasi;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS aspirasi;
DROP TABLE IF EXISTS input_aspirasi;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS siswa;
DROP TABLE IF EXISTS admin;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE admin (
    username VARCHAR(50) PRIMARY KEY,
    password VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE siswa (
    nis INT(10) PRIMARY KEY,
    kelas VARCHAR(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kategori (
    id_kategori INT(5) AUTO_INCREMENT PRIMARY KEY,
    ket_kategori VARCHAR(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE input_aspirasi (
    id_pelaporan INT(5) AUTO_INCREMENT PRIMARY KEY,
    nis INT(10) NOT NULL,
    lokasi VARCHAR(50) NOT NULL,
    ket VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_input_siswa
        FOREIGN KEY (nis) REFERENCES siswa(nis)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE aspirasi (
    id_aspirasi INT(5) AUTO_INCREMENT PRIMARY KEY,
    id_pelaporan INT(5) NOT NULL UNIQUE,
    id_kategori INT(5) NOT NULL,
    status ENUM('Menunggu','Proses','Selesai') DEFAULT 'Menunggu',
    feedback VARCHAR(255) DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_aspirasi_input
        FOREIGN KEY (id_pelaporan) REFERENCES input_aspirasi(id_pelaporan)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_aspirasi_kategori
        FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO admin (username, password) VALUES
('admin', '0192023a7bbd73250516f069df18b500');

INSERT INTO siswa (nis, kelas) VALUES
(12345, 'XII RPL 1'),
(12346, 'XII RPL 2'),
(12347, 'XII TKJ 1');

INSERT INTO kategori (ket_kategori) VALUES
('Kerusakan Fasilitas'),
('Kebersihan'),
('Keamanan'),
('Lainnya');

INSERT INTO input_aspirasi (nis, lokasi, ket) VALUES
(12345, 'Lab Komputer 2', 'AC di lab tidak berfungsi dan ruangan menjadi panas.'),
(12346, 'Toilet Lantai 2', 'Pintu toilet rusak dan tidak bisa ditutup dengan baik.'),
(12345, 'Lapangan', 'Lampu lapangan mati pada sore hari sehingga kurang terang.');

INSERT INTO aspirasi (id_pelaporan, id_kategori, status, feedback) VALUES
(1, 1, 'Proses', 'Sedang dicek oleh teknisi sekolah.'),
(2, 2, 'Selesai', 'Sudah diperbaiki dan dibersihkan.'),
(3, 1, 'Menunggu', NULL);
