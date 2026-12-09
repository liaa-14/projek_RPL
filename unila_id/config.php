<?php
// ====== KONFIGURASI DATABASE (sesuaikan bila perlu) ======
const DB_HOST = 'localhost', DB_NAME = 'unila_id', DB_USER = 'root', DB_PASS = '';

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
$cookieOptions = [
    'lifetime' => 0,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
];
session_set_cookie_params($cookieOptions);
session_start();
try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $ex) {
    error_log('FindCampus database connection failed: ' . $ex->getMessage());
    die('Koneksi database gagal. Pastikan MySQL aktif dan database.sql sudah diimpor.');
}

function ensure_feature_schema(PDO $database) {
    $existingTables = $database->query('SELECT table_name FROM information_schema.tables WHERE table_schema=DATABASE()')
        ->fetchAll(PDO::FETCH_COLUMN);
    foreach (['users','civitas','laporan_barang','klaim'] as $requiredTable) {
        if (!in_array($requiredTable, $existingTables, true)) {
            throw new RuntimeException('Skema dasar FindCampus belum lengkap. Import database.sql terlebih dahulu.');
        }
    }

    $featureTables = ['verifikasi_pengguna','kartu_identitas','notifikasi','arsip_laporan','percakapan','pesan_chat'];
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
        foreach ($statements as $statement) $database->exec($statement);
    }

    if ($missingFeatureTables) {
        $database->exec("INSERT INTO verifikasi_pengguna (user_id,status)
            SELECT u.id,'disetujui' FROM users u WHERE u.role='pengguna'
            AND NOT EXISTS (SELECT 1 FROM verifikasi_pengguna v WHERE v.user_id=u.id)");
    }

    $issueDate = $database->prepare('SELECT is_nullable FROM information_schema.columns
        WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');
    $issueDate->execute(['kartu_identitas','tanggal_terbit']);
    $dateNullability = $issueDate->fetchColumn();
    if ($dateNullability === false) {
        $database->exec('ALTER TABLE kartu_identitas ADD COLUMN tanggal_terbit DATE NULL');
    } elseif ($dateNullability !== 'YES') {
        $database->exec('ALTER TABLE kartu_identitas MODIFY COLUMN tanggal_terbit DATE NULL');
    }

    $index = $database->prepare('SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema=DATABASE() AND table_name=? AND index_name=?');
    $index->execute(['klaim','idx_klaim_laporan_user_status']);
    if (!(int)$index->fetchColumn()) {
        $database->exec('ALTER TABLE klaim ADD INDEX idx_klaim_laporan_user_status (laporan_id,user_id,status)');
    }

    $adminCheck = $database->prepare('SELECT 1 FROM users WHERE email=?');
    $adminCheck->execute(['admin@unila.ac.id']);
    if (!$adminCheck->fetchColumn()) {
        $database->prepare('INSERT IGNORE INTO users (nama,email,password_hash,role) VALUES (?,?,?,?)')
            ->execute(['Administrator','admin@unila.ac.id','$2y$12$wnJFS9.Ihzd5UmNth96rvuwn0MfSvL3bfH4YwTxitVZQ5Hes1q5wC','admin']);
    }
}

try {
    ensure_feature_schema($pdo);
} catch (PDOException $ex) {
    error_log('FindCampus schema update failed: ' . $ex->getMessage());
    http_response_code(500);
    die('Pembaruan database FindCampus gagal. Import migration.sql melalui phpMyAdmin atau berikan izin CREATE/ALTER kepada pengguna database.');
} catch (RuntimeException $ex) {
    http_response_code(500);
    die(e($ex->getMessage()));
}

// Alamat dasar otomatis (jalan di XAMPP maupun `php -S`)
define('BASE', rtrim(str_replace(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])), '', str_replace('\\', '/', __DIR__)), '/'));

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function input_text($source, $key, $default = '') {
    $value = $source[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}
function kategori_barang_options() {
    return [
        'elektronik_gadget' => 'Elektronik dan gadget',
        'dokumen_kartu' => 'Dokumen dan kartu penting',
        'dompet_uang' => 'Dompet dan uang',
        'kunci_aksesori' => 'Kunci dan aksesori',
        'pakaian_tas' => 'Pakaian dan tas',
        'lainnya' => 'Dan lainnya',
    ];
}
function csrf() { return $_SESSION['t'] ??= bin2hex(random_bytes(16)); }
function csrf_field() { return '<input type="hidden" name="_t" value="' . csrf() . '">'; }
function csrf_check() {
    $token = $_POST['_t'] ?? null;
    if (!is_string($token) || !hash_equals($_SESSION['t'] ?? 'x', $token)) { http_response_code(419); die('Sesi tidak valid. Muat ulang halaman.'); }
}
function user() { return $_SESSION['u'] ?? null; }
function go($path) { header('Location: ' . BASE . $path); exit; }
function need($role = null) {
    $u = user();
    if (!$u) go('/login.php');
    if ($role && $u['role'] !== $role) { http_response_code(403); die('Akses ditolak.'); }
    if ($u['role'] === 'pengguna') {
        $s = $GLOBALS['pdo']->prepare('SELECT COALESCE((SELECT status FROM verifikasi_pengguna WHERE user_id=?),"menunggu")');
        $s->execute([$u['id']]);
        if ($s->fetchColumn() !== 'disetujui') {
            $_SESSION = [];
            session_destroy();
            go('/login.php?status=akses');
        }
    }
    return $u;
}
function notify($userId, $title, $message, $url = null) {
    $s = $GLOBALS['pdo']->prepare('INSERT INTO notifikasi (user_id,judul,pesan,url) VALUES (?,?,?,?)');
    $s->execute([(int)$userId, $title, $message, $url]);
}
function notify_admins($title, $message, $url = null) {
    $s = $GLOBALS['pdo']->prepare('SELECT id FROM users WHERE role="admin"');
    $s->execute();
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $adminId) notify($adminId, $title, $message, $url);
}
function unread_notifications() {
    if (!user()) return 0;
    $s = $GLOBALS['pdo']->prepare('SELECT COUNT(*) FROM notifikasi WHERE user_id=? AND dibaca_pada IS NULL');
    $s->execute([user()['id']]);
    return (int)$s->fetchColumn();
}
function unread_chat_messages() {
    if (!user() || user()['role'] !== 'pengguna') return 0;
    $s = $GLOBALS['pdo']->prepare('SELECT COUNT(*) FROM pesan_chat m JOIN percakapan c ON c.id=m.percakapan_id
        WHERE (c.user1_id=? OR c.user2_id=?) AND m.pengirim_id<>? AND m.dibaca_pada IS NULL');
    $s->execute([user()['id'],user()['id'],user()['id']]);
    return (int)$s->fetchColumn();
}
function short_text($text, $width) {
    if (function_exists('mb_strimwidth')) return mb_strimwidth($text, 0, $width, '…', 'UTF-8');
    $characters = preg_split('//u', (string)$text, -1, PREG_SPLIT_NO_EMPTY);
    if ($characters === false) return substr((string)$text, 0, $width);
    if (count($characters) <= $width) return (string)$text;
    return implode('', array_slice($characters, 0, max(0, $width - 1))) . '…';
}
function text_length($text) {
    if (function_exists('mb_strlen')) return mb_strlen($text, 'UTF-8');
    $count = preg_match_all('/./us', (string)$text);
    return $count === false ? strlen((string)$text) : $count;
}
function tag($s) {
    $l = ['disetujui'=>'Diterima','diterima'=>'Diterima','menunggu'=>'Menunggu','ditolak'=>'Ditolak','selesai'=>'Selesai','diarsipkan'=>'Diarsipkan'][$s] ?? ucfirst($s);
    return '<span class="tag s-' . e($s) . '">' . e($l) . '</span>';
}
function tgl($d) {
    if (!$d) return '-';
    $b = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des']; $t = strtotime($d);
    return date('j', $t) . ' ' . $b[date('n', $t) - 1] . ' ' . date('Y', $t);
}
function inisial($n) { $p = preg_split('/\s+/', trim($n)); return strtoupper(substr($p[0], 0, 1) . (isset($p[1]) ? substr($p[1], 0, 1) : substr($p[0], 1, 1))); }
function fc() { return '<span class="fc"><b>F</b>ind<b>C</b>ampus</span>'; }

// $v: 'float' (beranda/login/landing, navbar gelap melayang) atau 'bar' (halaman dalam, bar biru)
function head($judul, $v = 'bar') {
    $u = user(); $adm = $u && $u['role'] === 'admin'; $GLOBALS['layout'] = $adm ? 'admin' : $v;
    $unread = $u ? unread_notifications() : 0;
    $unreadChat = $u && $u['role'] === 'pengguna' ? unread_chat_messages() : 0;
    $cur = basename($_SERVER['SCRIPT_NAME']); ?>
<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> - FindCampus</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="<?= BASE ?>/assets/style.css"></head>
<body class="<?= $adm ? 'adm' : ($v === 'float' ? 'pub' : 'inner') ?>">
<?php if ($adm): ?>
<header class="atop"><a class="alogo" href="<?= BASE ?>/admin/index.php"><i></i>FindCampus</a><span class="ttl">Panel Admin</span>
<span class="who"><a href="<?= BASE ?>/notifikasi.php">&#128276; Notifikasi (<?= $unread ?>)</a> Admin <b class="av2"><?= e(inisial($u['nama'])) ?></b></span></header>
<div class="shell"><aside>
<?php foreach ([['index.php','Beranda'],['verifikasi.php','Verifikasi Pengajuan/Klaim'],['pengguna.php','Verifikasi Pengguna'],['statistik.php','Dashboard Statistik'],['riwayat.php','Riwayat Pengajuan'],['arsip.php','Arsip Laporan']] as $m)
  echo '<a class="' . ($cur === $m[0] ? 'on' : '') . '" href="' . BASE . '/admin/' . $m[0] . '">' . $m[1] . '</a>'; ?>
<a class="keluar" href="<?= BASE ?>/logout.php">Keluar</a></aside><main>
<?php elseif ($v === 'float'): ?>
<div class="fnav"><a class="flogo" href="<?= BASE ?>/index.php"><?= fc() ?></a>
<nav>
<?php if ($u): ?><a href="<?= BASE ?>/pengguna/index.php">Beranda</a><a href="<?= BASE ?>/pengguna/form.php">Laporkan Barang</a><a href="<?= BASE ?>/pengguna/riwayat.php">Riwayat</a><a href="<?= BASE ?>/notifikasi.php">&#128276; Notifikasi (<?= $unread ?>)</a><a href="<?= BASE ?>/chat.php">Chat (<?= $unreadChat ?>)</a><a href="<?= BASE ?>/arsip.php">Arsip</a>
<?php else: ?><a href="<?= BASE ?>/index.php#tentang">Tentang</a><a href="<?= BASE ?>/index.php#cara">Cara Memulai</a><a href="<?= BASE ?>/index.php#kontak">Bantuan &amp; Kontak</a><?php endif; ?></nav>
<?php if ($u): ?><a class="fprof" href="<?= BASE ?>/logout.php">Keluar &nbsp;<b class="av2"><?= e(inisial($u['nama'])) ?></b></a>
<?php else: ?><a class="fbtn" href="<?= BASE ?>/login.php">Masuk</a><?php endif; ?></div>
<main class="web">
<?php else: ?>
<header class="btop"><a class="blogo" href="<?= BASE ?>/pengguna/index.php"><?= fc() ?></a>
<nav><a class="<?= $cur==='index.php'?'on':'' ?>" href="<?= BASE ?>/pengguna/index.php">Beranda</a><a class="<?= $cur==='form.php'?'on':'' ?>" href="<?= BASE ?>/pengguna/form.php">Laporkan Barang</a><a class="<?= $cur==='riwayat.php'?'on':'' ?>" href="<?= BASE ?>/pengguna/riwayat.php">Riwayat</a><a href="<?= BASE ?>/notifikasi.php">&#128276; Notifikasi (<?= $unread ?>)</a><a href="<?= BASE ?>/chat.php">Chat (<?= $unreadChat ?>)</a><a href="<?= BASE ?>/arsip.php">Arsip</a></nav>
<span class="who"><?= e($u['nama'] ?? '') ?> <a class="pill" href="<?= BASE ?>/logout.php">Keluar</a> <b class="av2"><?= e(inisial($u['nama'] ?? 'U')) ?></b></span></header>
<main class="web">
<?php endif;
}
function foot() {
    $l = $GLOBALS['layout'] ?? '';
    if ($l === 'admin') echo '</main></div></body></html>';
    elseif ($l === 'float') echo '</main><footer id="kontak"><h3>Bantuan &amp; Kontak</h3><p>Mengalami kendala saat masuk, melaporkan barang, atau mengajukan klaim? Hubungi pengelola sistem melalui:</p><small>Email Bantuan: &nbsp; admin@unila.ac.id</small></footer></body></html>';
    else echo '</main></body></html>';
}

function private_upload_dir() {
    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if ($documentRoot === false) $documentRoot = __DIR__;
    $appRoot = realpath(__DIR__) ?: __DIR__;
    $directory = dirname($documentRoot) . DIRECTORY_SEPARATOR . 'findcampus-private-' . substr(hash('sha256', $appRoot), 0, 16);
    if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Direktori penyimpanan privat tidak dapat dibuat.');
    }
    return $directory;
}
function simpan_foto($field, &$err, $wajib = false, $private = false, $label = 'Foto barang') {
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) {
        if ($wajib) $err = $label . ' wajib diunggah.';
        return null;
    }
    if (empty($_FILES[$field]['name'])) {
        if ($wajib) $err = $label . ' wajib diunggah.';
        return null;
    }
    $file = $_FILES[$field];
    if (!isset($file['error'],$file['size'],$file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
        $err = $label . ' gagal diunggah atau ukurannya melebihi 5 MB.';
        return null;
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        $err = 'File foto tidak valid.';
        return null;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $image = @getimagesize($file['tmp_name']);
    $ext = ['image/jpeg'=>'jpg','image/png'=>'png'][$mime] ?? null;
    if (!$ext || !$image || !in_array($image['mime'] ?? '', ['image/jpeg','image/png'], true) || $image['mime'] !== $mime) {
        $err = $label . ' harus berformat JPG atau PNG.';
        return null;
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    if ($private) {
        try {
            $destination = private_upload_dir() . DIRECTORY_SEPARATOR . $filename;
        } catch (RuntimeException $ex) {
            $err = 'Foto kartu tidak dapat disimpan secara privat.';
            return null;
        }
        $path = 'private/' . $filename;
    } else {
        $path = 'uploads/' . $filename;
        $destination = __DIR__ . '/' . $path;
    }
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        $err = $label . ' tidak berhasil disimpan.';
        return null;
    }
    return $path;
}
function hapus_foto_private($path) {
    if (!is_string($path) || !preg_match('#^private/([a-f0-9]{32}\.(?:jpg|png))$#D', $path, $matches)) return;
    try {
        $file = private_upload_dir() . DIRECTORY_SEPARATOR . $matches[1];
        if (is_file($file) && !@unlink($file)) error_log('FindCampus could not remove an orphaned private identity image.');
    } catch (RuntimeException $ex) {
        error_log('FindCampus could not access the private identity upload directory.');
    }
}
