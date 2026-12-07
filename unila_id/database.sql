-- Import file ini di phpMyAdmin (tab Import) atau: mysql -u root < database.sql
CREATE DATABASE IF NOT EXISTS unila_id CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE unila_id;

CREATE TABLE IF NOT EXISTS civitas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  jenis ENUM('mahasiswa','dosen','karyawan') NOT NULL,
  nomor_induk VARCHAR(30) NOT NULL UNIQUE,      -- NPM / NIP / NIDN
  nama VARCHAR(120) NOT NULL,
  fakultas_unit VARCHAR(120) NOT NULL,
  jabatan VARCHAR(100) NULL,
  email VARCHAR(120) NULL,
  no_hp VARCHAR(20) NULL,
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (jenis), INDEX (nama)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(120) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','pengguna') NOT NULL DEFAULT 'pengguna',
  civitas_id INT UNSIGNED NULL,
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_user_civitas FOREIGN KEY (civitas_id) REFERENCES civitas(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS kartu_identitas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  civitas_id INT UNSIGNED NOT NULL,
  jenis_kartu ENUM('KTM','Tanda Pengenal Dosen','Tanda Pengenal Karyawan') NOT NULL,
  nomor_kartu VARCHAR(40) NOT NULL UNIQUE,
  tanggal_terbit DATE NOT NULL,
  berlaku_sampai DATE NULL,
  file_scan VARCHAR(255) NULL,
  keterangan VARCHAR(255) NULL,
  status_kartu ENUM('aktif','hilang','kedaluwarsa','dicabut') NOT NULL DEFAULT 'aktif',
  verifikasi ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_kartu_civitas FOREIGN KEY (civitas_id) REFERENCES civitas(id) ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX (jenis_kartu), INDEX (verifikasi)
) ENGINE=InnoDB;

-- Akun admin dibuat lewat install.php (email: admin@unila.ac.id, password: admin123)

-- Query berguna:
-- SELECT c.nama,c.jenis,c.nomor_induk,k.jenis_kartu,k.nomor_kartu,k.verifikasi FROM kartu_identitas k JOIN civitas c ON c.id=k.civitas_id;
-- SELECT * FROM kartu_identitas WHERE berlaku_sampai BETWEEN CURDATE() AND CURDATE()+INTERVAL 90 DAY;
-- UPDATE kartu_identitas SET status_kartu='kedaluwarsa' WHERE berlaku_sampai<CURDATE() AND status_kartu='aktif';
