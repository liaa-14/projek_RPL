<?php
require 'config.php';
$err = ''; $f = ['nama'=>'','email'=>'','jenis'=>'mahasiswa','nomor_induk'=>'','fakultas_unit'=>''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($f as $key=>$value) $f[$key] = input_text($_POST,$key,$value);
    if (!$f['nama'] || !$f['email'] || !$f['nomor_induk'] || !$f['fakultas_unit']) $err = 'Lengkapi semua kolom wajib.';
    elseif (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $err = 'Format email tidak valid.';
    elseif (!is_string($_POST['password'] ?? null) || strlen($_POST['password']) < 6) $err = 'Password minimal 6 karakter.';
    elseif (!in_array($f['jenis'], ['dosen','karyawan','mahasiswa'], true)) $err = 'Status civitas tidak valid.';
    if (!$err) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO civitas (jenis,nomor_induk,nama,fakultas_unit,email) VALUES (?,?,?,?,?)')
                ->execute([$f['jenis'],$f['nomor_induk'],$f['nama'],$f['fakultas_unit'],$f['email']]);
            $civitasId = $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO users (nama,email,password_hash,role,civitas_id) VALUES (?,?,?,"pengguna",?)')
                ->execute([$f['nama'],$f['email'],password_hash($_POST['password'], PASSWORD_DEFAULT),$civitasId]);
            $pdo->prepare('INSERT INTO verifikasi_pengguna (user_id,status) VALUES (?,"menunggu")')
                ->execute([$pdo->lastInsertId()]);
            $pdo->commit();
            go('/login.php');
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $err = $ex->getCode() == 23000 ? 'Email atau nomor induk sudah terdaftar.' : 'Gagal mendaftar.';
        }
    }
}
head('Daftar', 'float'); ?>
<div class="auth"><div class="l"><small>Mulai Dari Sini</small><h1>Bantu Temukan Barang Hilang di Lingkungan Kampus</h1></div>
<div class="logincard"><h3>Buat Akun Baru</h3><p class="d">Daftar untuk melaporkan barang hilang atau temuan dan mengajukan klaim.</p>
<?php if ($err) echo '<div class="err">' . e($err) . '</div>'; ?>
<form method="post"><?= csrf_field() ?>
<label>Nama lengkap *</label><input name="nama" value="<?= e($f['nama']) ?>" required>
<label>Email *</label><input type="email" name="email" value="<?= e($f['email']) ?>" required>
<label>Password * (min. 6)</label><input type="password" name="password" required>
<label>Status civitas *</label><select name="jenis"><?php foreach (['mahasiswa'=>'Mahasiswa','dosen'=>'Dosen','karyawan'=>'Karyawan'] as $value=>$label) echo '<option value="' . e($value) . '"' . ($f['jenis']===$value?' selected':'') . '>' . e($label) . '</option>'; ?></select>
<label>NPM / NIP / NIDN *</label><input name="nomor_induk" value="<?= e($f['nomor_induk']) ?>" required>
<label>Fakultas / unit kerja *</label><input name="fakultas_unit" value="<?= e($f['fakultas_unit']) ?>" required>
<button class="go">Registrasi Sekarang</button>
<p class="mt">Sudah Punya Akun? <a href="login.php">Masuk</a></p></form></div></div>
<?php foot();
