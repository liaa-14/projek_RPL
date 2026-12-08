<?php
require 'config.php';
if (user()) go('/index.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = input_text($_POST,'email');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $s = $pdo->prepare('SELECT u.*, COALESCE(v.status,"disetujui") AS status_pengguna
                        FROM users u LEFT JOIN verifikasi_pengguna v ON v.user_id=u.id
                        WHERE u.email = ?'); $s->execute([$email]);
    $r = $s->fetch();
    if ($r && password_verify($password, $r['password_hash'])) {
        if ($r['role'] === 'pengguna' && $r['status_pengguna'] !== 'disetujui') {
            $err = $r['status_pengguna'] === 'menunggu'
                ? 'Akun Anda menunggu verifikasi admin.'
                : 'Akun Anda belum disetujui. Hubungi admin untuk informasi lebih lanjut.';
        } else {
            session_regenerate_id(true);
            $_SESSION['u'] = ['id'=>$r['id'], 'nama'=>$r['nama'], 'role'=>$r['role']];
            go('/index.php');
        }
    }
    if (!$err) $err = 'Email atau password salah.';
}
head('Masuk', 'float'); ?>
<div class="auth"><div class="l"><small>Satu Pintu Terpadu</small><h1>Laporkan dan Temukan Barang Kampus dengan Mudah</h1></div>
<div class="logincard"><h3>Masuk Ke Akun Anda</h3><p class="d">Laporkan barang hilang atau temuan, ajukan klaim, dan pantau statusnya.</p>
<?php if ($err) echo '<div class="err">' . e($err) . '</div>'; ?>
<form method="post"><?= csrf_field() ?>
<input type="email" name="email" placeholder="Masukkan Email" required>
<label>Masukkan Kata Sandi</label><input type="password" name="password" placeholder="Masukkan Kata Sandi" required>
<button class="go">Masuk</button>
<p class="mt">Belum Punya Akun? <a href="register.php">Daftar</a></p></form></div></div>
<?php foot();
