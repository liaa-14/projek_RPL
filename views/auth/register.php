<?php
head('Daftar', 'float', 'register'); ?>
<div class="auth"><div class="l"><small>Satu Pintu Terpadu</small><h1>Temukan Dan Laporkan Barang Kampus Secara Aman Dan Terpantau</h1></div>
<div class="logincard"><h3>Buat Akun Baru</h3><p class="d">Akses Pusat Laporan Barang Hilang Dan Temuan Fakultas Dengan Aman Dan Terverifikasi.</p>
<?php if ($err) echo '<div class="err">' . e($err) . '</div>'; ?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<div class="register-fields">
<div class="register-field"><label for="register-nama">Nama Lengkap *</label><input id="register-nama" name="nama" value="<?= e($f['nama']) ?>" autocomplete="name" required></div>
<div class="register-field"><label for="register-email">Email *</label><input id="register-email" type="email" name="email" value="<?= e($f['email']) ?>" autocomplete="email" required></div>
<div class="register-field"><label for="register-no-hp">Nomor HP</label><input id="register-no-hp" type="tel" name="no_hp" value="<?= e($f['no_hp']) ?>" autocomplete="tel"></div>
<div class="register-field"><label for="register-nomor">NPM / NIP / NIDN *</label><input id="register-nomor" name="nomor_induk" value="<?= e($f['nomor_induk']) ?>" required></div>
<div class="register-field"><label for="register-jenis">Status Civitas *</label><select id="register-jenis" name="jenis" required><?php foreach (['mahasiswa'=>'Mahasiswa','dosen'=>'Dosen','karyawan'=>'Karyawan'] as $value=>$label) echo '<option value="' . e($value) . '"' . ($f['jenis']===$value?' selected':'') . '>' . e($label) . '</option>'; ?></select></div>
<div class="register-field"><label for="register-fakultas">Fakultas / Unit Kerja *</label><input id="register-fakultas" name="fakultas_unit" value="<?= e($f['fakultas_unit']) ?>" required></div>
<div class="register-field register-field--full"><label for="register-password">Kata Sandi * (min. 6 karakter)</label><input id="register-password" type="password" name="password" autocomplete="new-password" required></div>
<div class="register-field register-field--full"><label for="register-password-confirmation">Konfirmasi Kata Sandi *</label><input id="register-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" required></div>
<div class="register-field register-field--full"><label for="register-foto">Bukti Identitas (JPG/PNG, maks. 5 MB) *</label><input id="register-foto" type="file" name="foto_kartu" accept=".jpg,.jpeg,.png" required></div>
</div>
<button class="go">Registrasi Sekarang</button>
<p class="mt">Sudah Punya Akun? <a href="login.php">Masuk</a></p></form></div></div>
<?php foot();
