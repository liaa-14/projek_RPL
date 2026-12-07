<?php
require 'config.php';
if (user()) go('/index.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $s = $pdo->prepare('SELECT * FROM users WHERE email = ?'); $s->execute([trim($_POST['email'] ?? '')]);
    $r = $s->fetch();
    if ($r && password_verify($_POST['password'] ?? '', $r['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['u'] = ['id'=>$r['id'], 'nama'=>$r['nama'], 'role'=>$r['role'], 'civitas_id'=>$r['civitas_id']];
        go('/index.php');
    }
    $err = 'Email atau password salah.';
}
head('Masuk', 'float'); ?>
<div class="auth"><div class="l"><small>Satu Pintu Terpadu</small><h1>Simpan Dan Kelola Kartu Identitas Kampus Secara Aman Dan Terverifikasi</h1></div>
<div class="logincard"><h3>Masuk Ke Akun Anda</h3><p class="d">Ajukan kartu identitas, pantau verifikasi, dan kelola riwayat di satu tempat.</p>
<?php if ($err) echo '<div class="err">' . e($err) . '</div>'; ?>
<form method="post"><?= csrf_field() ?>
<input type="email" name="email" placeholder="Masukkan Email" required>
<label>Masukkan Kata Sandi</label><input type="password" name="password" placeholder="Masukkan Kata Sandi" required>
<button class="go">Masuk</button>
<p class="mt">Belum Punya Akun? <a href="register.php">Daftar</a></p></form></div></div>
<?php foot();
