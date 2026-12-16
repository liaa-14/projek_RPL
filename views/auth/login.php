<?php
head('Masuk', 'float', 'login'); ?>
<div class="auth"><div class="l"><small>Satu Pintu Terpadu</small><h1>Temukan Dan Laporkan Barang Kampus Secara Aman Dan Terpantau</h1></div>
<div class="logincard"><h3>Masuk Ke Akun Anda</h3><p class="d">Laporkan Barang Hilang, Ajukan Klaim Kepemilikan, Dan Pantau Perkembangan Laporan Di Satu Tempat.</p>
<?php if ($info) echo '<div class="ok">' . e($info) . '</div>'; ?>
<?php if ($err) echo '<div class="err">' . e($err) . '</div>'; ?>
<form method="post"><?= csrf_field() ?>
<label for="login-email">Masukkan Email</label><input id="login-email" type="email" name="email" placeholder="Masukkan Email" required>
<label for="login-password">Masukkan Kata Sandi</label><input id="login-password" type="password" name="password" placeholder="Masukkan Kata Sandi" required>
<button class="go">Masuk</button>
<p class="mt">Belum Punya Akun? <a href="register.php">Daftar</a></p></form></div></div>
<?php foot();
