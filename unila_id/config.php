<?php
// ====== KONFIGURASI DATABASE (sesuaikan bila perlu) ======
const DB_HOST = 'localhost', DB_NAME = 'unila_id', DB_USER = 'root', DB_PASS = '';

session_start();
try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $ex) {
    die('Koneksi database gagal. Pastikan MySQL aktif dan database.sql sudah diimpor.<br>' . htmlspecialchars($ex->getMessage()));
}

// Alamat dasar otomatis (jalan di XAMPP maupun `php -S`)
define('BASE', rtrim(str_replace(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])), '', str_replace('\\', '/', __DIR__)), '/'));

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function input_text($source, $key, $default = '') {
    $value = $source[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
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
    return $u;
}
function tag($s) {
    $l = ['disetujui'=>'Diterima','diterima'=>'Diterima','menunggu'=>'Menunggu','ditolak'=>'Ditolak','selesai'=>'Selesai'][$s] ?? ucfirst($s);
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
    $cur = basename($_SERVER['SCRIPT_NAME']); ?>
<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> - FindCampus</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="<?= BASE ?>/assets/style.css"></head>
<body class="<?= $adm ? 'adm' : ($v === 'float' ? 'pub' : 'inner') ?>">
<?php if ($adm): ?>
<header class="atop"><a class="alogo" href="<?= BASE ?>/admin/index.php"><i></i>FindCampus</a><span class="ttl">Panel Admin</span>
<span class="who">Admin <b class="av2"><?= e(inisial($u['nama'])) ?></b></span></header>
<div class="shell"><aside>
<?php foreach ([['index.php','Beranda'],['verifikasi.php','Verifikasi Pengajuan/Klaim'],['pengguna.php','Verifikasi Pengguna'],['statistik.php','Dashboard Statistik'],['riwayat.php','Riwayat Pengajuan']] as $m)
  echo '<a class="' . ($cur === $m[0] ? 'on' : '') . '" href="' . BASE . '/admin/' . $m[0] . '">' . $m[1] . '</a>'; ?>
<a class="keluar" href="<?= BASE ?>/logout.php">Keluar</a></aside><main>
<?php elseif ($v === 'float'): ?>
<div class="fnav"><a class="flogo" href="<?= BASE ?>/index.php"><?= fc() ?></a>
<nav>
<?php if ($u): ?><a href="<?= BASE ?>/pengguna/index.php">Beranda</a><a href="<?= BASE ?>/pengguna/form.php">Laporkan Barang</a><a href="<?= BASE ?>/pengguna/riwayat.php">Riwayat</a>
<?php else: ?><a href="<?= BASE ?>/index.php#tentang">Tentang</a><a href="<?= BASE ?>/index.php#cara">Cara Memulai</a><a href="<?= BASE ?>/index.php#kontak">Bantuan &amp; Kontak</a><?php endif; ?></nav>
<?php if ($u): ?><a class="fprof" href="<?= BASE ?>/logout.php">Keluar &nbsp;<b class="av2"><?= e(inisial($u['nama'])) ?></b></a>
<?php else: ?><a class="fbtn" href="<?= BASE ?>/login.php">Masuk</a><?php endif; ?></div>
<main class="web">
<?php else: ?>
<header class="btop"><a class="blogo" href="<?= BASE ?>/pengguna/index.php"><?= fc() ?></a>
<nav><a class="<?= $cur==='index.php'?'on':'' ?>" href="<?= BASE ?>/pengguna/index.php">Beranda</a><a class="<?= $cur==='form.php'?'on':'' ?>" href="<?= BASE ?>/pengguna/form.php">Laporkan Barang</a><a class="<?= $cur==='riwayat.php'?'on':'' ?>" href="<?= BASE ?>/pengguna/riwayat.php">Riwayat</a></nav>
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

function simpan_foto($field, &$err, $wajib = false) {
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) {
        if ($wajib) $err = 'Foto barang wajib diunggah.';
        return null;
    }
    if (empty($_FILES[$field]['name'])) {
        if ($wajib) $err = 'Foto barang wajib diunggah.';
        return null;
    }
    $file = $_FILES[$field];
    if (!isset($file['error'],$file['size'],$file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
        $err = 'Foto gagal diunggah atau ukurannya melebihi 5 MB.';
        return null;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext = ['image/jpeg'=>'jpg','image/png'=>'png'][$mime] ?? null;
    if (!$ext) {
        $err = 'Foto harus berformat JPG atau PNG.';
        return null;
    }
    $path = 'uploads/' . bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/' . $path)) {
        $err = 'Foto tidak berhasil disimpan.';
        return null;
    }
    return $path;
}
