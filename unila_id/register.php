<?php
require 'config.php';
$err = ''; $f = ['nama'=>'','email'=>'','jenis'=>'dosen','nomor_induk'=>'','fakultas_unit'=>'','jabatan'=>''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $f = array_merge($f, array_map('trim', $_POST));
    if (!$f['nama'] || !$f['email'] || !$f['nomor_induk'] || !$f['fakultas_unit']) $err = 'Semua kolom bertanda * wajib diisi.';
    elseif (strlen($_POST['password'] ?? '') < 6) $err = 'Password minimal 6 karakter.';
    elseif (!in_array($f['jenis'], ['dosen','karyawan','mahasiswa'], true)) $err = 'Status tidak valid.';
    if (!$err) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO civitas (jenis,nomor_induk,nama,fakultas_unit,jabatan,email) VALUES (?,?,?,?,?,?)')
                ->execute([$f['jenis'],$f['nomor_induk'],$f['nama'],$f['fakultas_unit'],$f['jabatan'],$f['email']]);
            $cid = $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO users (nama,email,password_hash,role,civitas_id) VALUES (?,?,?,"pengguna",?)')
                ->execute([$f['nama'],$f['email'],password_hash($_POST['password'], PASSWORD_DEFAULT),$cid]);
            $pdo->commit();
            go('/login.php');
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $err = $ex->getCode() == 23000 ? 'Email atau nomor induk sudah terdaftar.' : 'Gagal mendaftar.';
        }
    }
}
head('Daftar', 'float'); ?>
<div class="auth"><div class="l"><small>Mulai Dari Sini</small><h1>Daftarkan Diri Anda Sebagai Civitas Unila</h1></div>
<div class="logincard"><h3>Buat Akun Baru</h3><p class="d">Akses pusat data kartu identitas kampus dengan aman dan terverifikasi.</p>
<?php if ($err) echo '<div class="err">' . e($err) . '</div>'; ?>
<form method="post"><?= csrf_field() ?>
<label>Nama lengkap *</label><input name="nama" value="<?= e($f['nama']) ?>" required>
<label>Email *</label><input type="email" name="email" value="<?= e($f['email']) ?>" required>
<label>Password * (min. 6)</label><input type="password" name="password" required>
<label>Status *</label><select name="jenis"><?php foreach (['dosen'=>'Dosen','karyawan'=>'Karyawan','mahasiswa'=>'Mahasiswa'] as $k=>$v) echo "<option value=\"$k\"" . ($f['jenis']===$k?' selected':'') . ">$v</option>"; ?></select>
<label>NIP / NIDN / NPM *</label><input name="nomor_induk" value="<?= e($f['nomor_induk']) ?>" required>
<label>Fakultas / unit kerja *</label><input name="fakultas_unit" value="<?= e($f['fakultas_unit']) ?>" required>
<label>Jabatan</label><input name="jabatan" value="<?= e($f['jabatan']) ?>">
<button class="go">Registrasi Sekarang</button>
<p class="mt">Sudah Punya Akun? <a href="login.php">Masuk</a></p></form></div></div>
<?php foot();
