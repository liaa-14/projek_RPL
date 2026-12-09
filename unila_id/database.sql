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

CREATE TABLE IF NOT EXISTS verifikasi_pengguna (
  user_id INT UNSIGNED PRIMARY KEY,
  status ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_verifikasi_pengguna_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS laporan_barang (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  jenis ENUM('hilang','temuan') NOT NULL,
  nama_barang VARCHAR(120) NOT NULL,
  kategori VARCHAR(80) NOT NULL,
  deskripsi TEXT NOT NULL,
  lokasi VARCHAR(180) NOT NULL,
  tanggal_kejadian DATE NOT NULL,
  foto VARCHAR(255) NULL,
  status ENUM('menunggu','diterima','ditolak','selesai') NOT NULL DEFAULT 'menunggu',
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_laporan_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX (jenis), INDEX (kategori), INDEX (status), INDEX (dibuat_pada)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS klaim (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  laporan_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  alasan TEXT NOT NULL,
  bukti VARCHAR(255) NULL,
  status ENUM('menunggu','diterima','ditolak') NOT NULL DEFAULT 'menunggu',
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_klaim_laporan FOREIGN KEY (laporan_id) REFERENCES laporan_barang(id) ON DELETE CASCADE,
  CONSTRAINT fk_klaim_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX (status), INDEX (dibuat_pada),
  INDEX idx_klaim_laporan_user_status (laporan_id,user_id,status)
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

CREATE TABLE IF NOT EXISTS notifikasi (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  judul VARCHAR(160) NOT NULL,
  pesan VARCHAR(500) NOT NULL,
  url VARCHAR(255) NULL,
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  dibaca_pada DATETIME NULL,
  CONSTRAINT fk_notifikasi_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notifikasi_user_unread (user_id,dibaca_pada, dibuat_pada)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS arsip_laporan (
  laporan_id INT UNSIGNED PRIMARY KEY,
  archived_by INT UNSIGNED NOT NULL,
  diarsipkan_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_arsip_laporan FOREIGN KEY (laporan_id) REFERENCES laporan_barang(id) ON DELETE CASCADE,
  CONSTRAINT fk_arsip_user FOREIGN KEY (archived_by) REFERENCES users(id) ON DELETE RESTRICT,
  INDEX idx_arsip_date (diarsipkan_pada)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS percakapan (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  laporan_id INT UNSIGNED NOT NULL,
  user1_id INT UNSIGNED NOT NULL,
  user2_id INT UNSIGNED NOT NULL,
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_percakapan_laporan FOREIGN KEY (laporan_id) REFERENCES laporan_barang(id) ON DELETE CASCADE,
  CONSTRAINT fk_percakapan_user1 FOREIGN KEY (user1_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_percakapan_user2 FOREIGN KEY (user2_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY uq_percakapan_laporan_peserta (laporan_id,user1_id,user2_id),
  INDEX idx_percakapan_peserta (user1_id,user2_id,dibuat_pada)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pesan_chat (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  percakapan_id BIGINT UNSIGNED NOT NULL,
  pengirim_id INT UNSIGNED NOT NULL,
  isi VARCHAR(2000) NOT NULL,
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  dibaca_pada DATETIME NULL,
  CONSTRAINT fk_pesan_percakapan FOREIGN KEY (percakapan_id) REFERENCES percakapan(id) ON DELETE CASCADE,
  CONSTRAINT fk_pesan_pengirim FOREIGN KEY (pengirim_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_pesan_percakapan_waktu (percakapan_id,dibuat_pada),
  INDEX idx_pesan_pengirim (pengirim_id)
) ENGINE=InnoDB;

-- Hash password bawaan admin123; INSERT tidak mengubah akun admin yang sudah ada.
INSERT IGNORE INTO users (nama,email,password_hash,role)
VALUES ('Administrator','admin@unila.ac.id','$2y$12$wnJFS9.Ihzd5UmNth96rvuwn0MfSvL3bfH4YwTxitVZQ5Hes1q5wC','admin');

-- Untuk database lama, jalankan migration.sql satu kali setelah backup.

-- Query berguna:
-- SELECT r.nama_barang,r.jenis,r.kategori,r.status,u.nama FROM laporan_barang r JOIN users u ON u.id=r.user_id;
-- SELECT c.*,r.nama_barang,u.nama FROM klaim c JOIN laporan_barang r ON r.id=c.laporan_id JOIN users u ON u.id=c.user_id;
-- Tabel civitas dipakai untuk profil pengguna; kartu_identitas tetap dipertahankan untuk kompatibilitas data lama.
