<?php
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $ex) {
    error_log('FindCampus database connection failed: ' . $ex->getMessage());
    die('Koneksi database gagal. Pastikan MySQL aktif dan database/database.sql sudah diimpor.');
}

function ensure_feature_schema(PDO $database) {
    $existingTables = $database->query(
        'SELECT table_name FROM information_schema.tables WHERE table_schema=DATABASE()'
    )->fetchAll(PDO::FETCH_COLUMN);

    foreach (['users', 'civitas', 'laporan_barang', 'klaim'] as $requiredTable) {
        if (!in_array($requiredTable, $existingTables, true)) {
            throw new RuntimeException('Skema dasar FindCampus belum lengkap. Import database/database.sql terlebih dahulu.');
        }
    }

    $featureTables = ['verifikasi_pengguna', 'kartu_identitas', 'notifikasi', 'arsip_laporan', 'percakapan', 'pesan_chat'];
    $missingFeatureTables = array_diff($featureTables, $existingTables);
    $statements = [
        <<<'SQL'
CREATE TABLE IF NOT EXISTS verifikasi_pengguna (
  user_id INT UNSIGNED PRIMARY KEY,
  status ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_verifikasi_pengguna_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB
SQL,
        <<<'SQL'
CREATE TABLE IF NOT EXISTS kartu_identitas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  civitas_id INT UNSIGNED NOT NULL,
  jenis_kartu ENUM('KTM','Tanda Pengenal Dosen','Tanda Pengenal Karyawan') NOT NULL,
  nomor_kartu VARCHAR(40) NOT NULL UNIQUE,
  tanggal_terbit DATE NULL,
  berlaku_sampai DATE NULL,
  file_scan VARCHAR(255) NULL,
  keterangan VARCHAR(255) NULL,
  status_kartu ENUM('aktif','hilang','kedaluwarsa','dicabut') NOT NULL DEFAULT 'aktif',
  verifikasi ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_kartu_civitas FOREIGN KEY (civitas_id) REFERENCES civitas(id) ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX (jenis_kartu), INDEX (verifikasi)
) ENGINE=InnoDB
SQL,
        <<<'SQL'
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
) ENGINE=InnoDB
SQL,
        <<<'SQL'
CREATE TABLE IF NOT EXISTS arsip_laporan (
  laporan_id INT UNSIGNED PRIMARY KEY,
  archived_by INT UNSIGNED NOT NULL,
  diarsipkan_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_arsip_laporan FOREIGN KEY (laporan_id) REFERENCES laporan_barang(id) ON DELETE CASCADE,
  CONSTRAINT fk_arsip_user FOREIGN KEY (archived_by) REFERENCES users(id) ON DELETE RESTRICT,
  INDEX idx_arsip_date (diarsipkan_pada)
) ENGINE=InnoDB
SQL,
        <<<'SQL'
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
) ENGINE=InnoDB
SQL,
        <<<'SQL'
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
) ENGINE=InnoDB
SQL,
    ];

    if ($missingFeatureTables) {
        foreach ($statements as $statement) {
            $database->exec($statement);
        }

        $database->exec("INSERT INTO verifikasi_pengguna (user_id,status)
            SELECT u.id,'disetujui' FROM users u WHERE u.role='pengguna'
            AND NOT EXISTS (SELECT 1 FROM verifikasi_pengguna v WHERE v.user_id=u.id)");
    }

    $issueDate = $database->prepare(
        'SELECT is_nullable FROM information_schema.columns
         WHERE table_schema=DATABASE() AND table_name=? AND column_name=?'
    );
    $issueDate->execute(['kartu_identitas', 'tanggal_terbit']);
    $dateNullability = $issueDate->fetchColumn();
    if ($dateNullability === false) {
        $database->exec('ALTER TABLE kartu_identitas ADD COLUMN tanggal_terbit DATE NULL');
    } elseif ($dateNullability !== 'YES') {
        $database->exec('ALTER TABLE kartu_identitas MODIFY COLUMN tanggal_terbit DATE NULL');
    }

    $index = $database->prepare(
        'SELECT COUNT(*) FROM information_schema.statistics
         WHERE table_schema=DATABASE() AND table_name=? AND index_name=?'
    );
    $index->execute(['klaim', 'idx_klaim_laporan_user_status']);
    if (!(int)$index->fetchColumn()) {
        $database->exec('ALTER TABLE klaim ADD INDEX idx_klaim_laporan_user_status (laporan_id,user_id,status)');
    }

    $adminCheck = $database->prepare('SELECT 1 FROM users WHERE email=?');
    $adminCheck->execute(['admin@unila.ac.id']);
    if (!$adminCheck->fetchColumn()) {
        $database->prepare('INSERT IGNORE INTO users (nama,email,password_hash,role) VALUES (?,?,?,?)')
            ->execute([
                'Administrator',
                'admin@unila.ac.id',
                '$2y$12$wnJFS9.Ihzd5UmNth96rvuwn0MfSvL3bfH4YwTxitVZQ5Hes1q5wC',
                'admin',
            ]);
    }
}

try {
    ensure_feature_schema($pdo);
} catch (PDOException $ex) {
    error_log('FindCampus schema update failed: ' . $ex->getMessage());
    http_response_code(500);
    die('Pembaruan database FindCampus gagal. Import database/migration.sql melalui phpMyAdmin atau berikan izin CREATE/ALTER kepada pengguna database.');
} catch (RuntimeException $ex) {
    http_response_code(500);
    die(e($ex->getMessage()));
}
