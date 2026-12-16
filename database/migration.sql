-- Jalankan satu kali pada database FindCampus yang sudah ada.
-- Migration ini hanya menambahkan index/tabel dan akun admin jika email belum dipakai.
USE unila_id;

CREATE TABLE IF NOT EXISTS verifikasi_pengguna (
  user_id INT UNSIGNED PRIMARY KEY,
  status ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_verifikasi_pengguna_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

SET @fc_file_identitas_exists = (
  SELECT COUNT(*)
  FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'verifikasi_pengguna'
    AND column_name = 'file_identitas'
);

SET @fc_file_identitas_sql = IF(
  @fc_file_identitas_exists = 0,
  'ALTER TABLE verifikasi_pengguna ADD COLUMN file_identitas VARCHAR(255) NULL AFTER status',
  'SELECT 1'
);

PREPARE fc_file_identitas_stmt FROM @fc_file_identitas_sql;
EXECUTE fc_file_identitas_stmt;
DEALLOCATE PREPARE fc_file_identitas_stmt;
-- Akun lama yang belum memiliki catatan status dipertahankan sebagai akun aktif.
INSERT INTO verifikasi_pengguna (user_id,status)
SELECT u.id,'disetujui' FROM users u
WHERE u.role='pengguna'
  AND NOT EXISTS (SELECT 1 FROM verifikasi_pengguna v WHERE v.user_id=u.id);

SET @fc_claim_index_exists = (
  SELECT COUNT(*) FROM information_schema.statistics
  WHERE table_schema = DATABASE()
    AND table_name = 'klaim'
    AND index_name = 'idx_klaim_laporan_user_status'
);
SET @fc_claim_index_sql = IF(
  @fc_claim_index_exists = 0,
  'ALTER TABLE klaim ADD INDEX idx_klaim_laporan_user_status (laporan_id,user_id,status)',
  'SELECT 1'
);
PREPARE fc_claim_index_stmt FROM @fc_claim_index_sql;
EXECUTE fc_claim_index_stmt;
DEALLOCATE PREPARE fc_claim_index_stmt;

CREATE TABLE IF NOT EXISTS notifikasi (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  judul VARCHAR(160) NOT NULL,
  pesan VARCHAR(500) NOT NULL,
  url VARCHAR(255) NULL,
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  dibaca_pada DATETIME NULL,
  CONSTRAINT fk_notifikasi_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notifikasi_user_unread (user_id,dibaca_pada,dibuat_pada)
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

ALTER TABLE kartu_identitas MODIFY COLUMN tanggal_terbit DATE NULL;

INSERT IGNORE INTO users (nama,email,password_hash,role)
VALUES ('Administrator','admin@unila.ac.id','$2y$12$wnJFS9.Ihzd5UmNth96rvuwn0MfSvL3bfH4YwTxitVZQ5Hes1q5wC','admin');

-- Contoh laporan tersedia untuk dua akun demo yang sudah ada.
INSERT INTO laporan_barang
  (user_id,jenis,nama_barang,kategori,deskripsi,lokasi,tanggal_kejadian,status)
SELECT u.id,'temuan','Tumbler Stainless Biru','Elektronik dan gadget',
  'Tumbler stainless warna biru navy dengan tutup hitam dan stiker gunung kecil di bagian bawah. Barang ditemukan dalam keadaan baik.',
  'Gedung Kuliah 2, lantai 1, area tempat duduk', '2026-12-15','diterima'
FROM users u
WHERE u.email='penemu@gmail.com' AND u.role='pengguna'
  AND NOT EXISTS (
    SELECT 1 FROM laporan_barang r
    WHERE r.user_id=u.id AND r.nama_barang='Tumbler Stainless Biru'
  );

INSERT INTO laporan_barang
  (user_id,jenis,nama_barang,kategori,deskripsi,lokasi,tanggal_kejadian,status)
SELECT u.id,'temuan','Dompet Cokelat','Dompet dan uang',
  'Dompet lipat berbahan kulit sintetis warna cokelat. Isi dan ciri khusus tidak dicantumkan agar dapat dipakai untuk verifikasi klaim.',
  'Perpustakaan pusat, lantai 2, meja baca dekat jendela', '2026-12-14','diterima'
FROM users u
WHERE u.email='pencari@gmail.com' AND u.role='pengguna'
  AND NOT EXISTS (
    SELECT 1 FROM laporan_barang r
    WHERE r.user_id=u.id AND r.nama_barang='Dompet Cokelat'
  );

INSERT INTO laporan_barang
  (user_id,jenis,nama_barang,kategori,deskripsi,lokasi,tanggal_kejadian,status)
SELECT u.id,'temuan','Earbuds Putih','Elektronik dan gadget',
  'Sepasang earbuds putih dalam wadah pengisi daya putih dengan satu goresan tipis pada sisi kanan wadah.',
  'Gedung GIK, lantai 2, dekat ruang diskusi', '2026-12-13','diterima'
FROM users u
WHERE u.email='penemu@gmail.com' AND u.role='pengguna'
  AND NOT EXISTS (
    SELECT 1 FROM laporan_barang r
    WHERE r.user_id=u.id AND r.nama_barang='Earbuds Putih'
  );

INSERT INTO percakapan (laporan_id,user1_id,user2_id)
SELECT r.id,LEAST(r.user_id,u.id),GREATEST(r.user_id,u.id)
FROM laporan_barang r
JOIN users owner ON owner.id=r.user_id
  AND owner.email='penemu@gmail.com' AND owner.role='pengguna'
JOIN users u ON u.email='pencari@gmail.com' AND u.role='pengguna'
WHERE r.nama_barang='Tumbler Stainless Biru'
  AND r.user_id<>u.id
  AND NOT EXISTS (
    SELECT 1 FROM percakapan c
    WHERE c.laporan_id=r.id
      AND c.user1_id=LEAST(r.user_id,u.id)
      AND c.user2_id=GREATEST(r.user_id,u.id)
  );

INSERT INTO pesan_chat (percakapan_id,pengirim_id,isi)
SELECT c.id,u.id,'Halo, saya ingin memastikan apakah tumbler yang ditemukan memiliki ciri yang cocok dengan barang saya.'
FROM percakapan c
JOIN laporan_barang r ON r.id=c.laporan_id
JOIN users owner ON owner.id=r.user_id
  AND owner.email='penemu@gmail.com' AND owner.role='pengguna'
JOIN users u ON u.email='pencari@gmail.com' AND u.role='pengguna'
WHERE r.nama_barang='Tumbler Stainless Biru'
  AND NOT EXISTS (
    SELECT 1 FROM pesan_chat m
    WHERE m.percakapan_id=c.id AND m.isi='Halo, saya ingin memastikan apakah tumbler yang ditemukan memiliki ciri yang cocok dengan barang saya.'
  );

INSERT INTO pesan_chat (percakapan_id,pengirim_id,isi)
SELECT c.id,u.id,'Boleh jelaskan satu ciri khusus yang tidak tertulis di deskripsi? Saya akan cocokkan sebelum proses klaim.'
FROM percakapan c
JOIN laporan_barang r ON r.id=c.laporan_id
JOIN users owner ON owner.id=r.user_id
  AND owner.email='penemu@gmail.com' AND owner.role='pengguna'
JOIN users u ON u.email='penemu@gmail.com' AND u.role='pengguna'
WHERE r.nama_barang='Tumbler Stainless Biru'
  AND NOT EXISTS (
    SELECT 1 FROM pesan_chat m
    WHERE m.percakapan_id=c.id AND m.isi='Boleh jelaskan satu ciri khusus yang tidak tertulis di deskripsi? Saya akan cocokkan sebelum proses klaim.'
  );
