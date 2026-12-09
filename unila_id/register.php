<?php
require 'config.php';
$err = ''; $fotoKartu = null;
$f = ['nama'=>'','email'=>'','jenis'=>'mahasiswa','nomor_induk'=>'','fakultas_unit'=>'','tanggal_terbit'=>'','berlaku_sampai'=>''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($f as $key=>$value) $f[$key] = input_text($_POST,$key,$value);
    $f['email'] = strtolower($f['email']);
    if (!$f['nama'] || !$f['email'] || !$f['nomor_induk'] || !$f['fakultas_unit'] || !$f['tanggal_terbit']) $err = 'Lengkapi semua kolom wajib.';
    elseif (text_length($f['nama']) > 120 || text_length($f['email']) > 120 || text_length($f['nomor_induk']) > 30 || text_length($f['fakultas_unit']) > 120) $err = 'Panjang data melebihi batas yang diizinkan.';
    elseif (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $err = 'Format email tidak valid.';
    elseif (!is_string($_POST['password'] ?? null) || strlen($_POST['password']) < 6) $err = 'Password minimal 6 karakter.';
    elseif (strlen($_POST['password']) > 72) $err = 'Password tidak boleh lebih dari 72 karakter.';
    elseif (!in_array($f['jenis'], ['dosen','karyawan','mahasiswa'], true)) $err = 'Status civitas tidak valid.';
    if (!$err) {
        $tanggalTerbit = DateTime::createFromFormat('!Y-m-d', $f['tanggal_terbit']);
        $tanggalBerlaku = $f['berlaku_sampai'] === '' ? null : DateTime::createFromFormat('!Y-m-d', $f['berlaku_sampai']);
        if (!$tanggalTerbit || $tanggalTerbit->format('Y-m-d') !== $f['tanggal_terbit'] || $f['tanggal_terbit'] > date('Y-m-d')) {
            $err = 'Tanggal terbit kartu tidak valid.';
        } elseif ($f['berlaku_sampai'] !== '' && (!$tanggalBerlaku || $tanggalBerlaku->format('Y-m-d') !== $f['berlaku_sampai'] || $f['berlaku_sampai'] < $f['tanggal_terbit'])) {
            $err = 'Tanggal berlaku kartu tidak valid.';
        }
    }
    if (!$err) $fotoKartu = simpan_foto('foto_kartu', $err, true, true, 'Foto kartu identitas');
    if (!$err) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO civitas (jenis,nomor_induk,nama,fakultas_unit,email) VALUES (?,?,?,?,?)')
                ->execute([$f['jenis'],$f['nomor_induk'],$f['nama'],$f['fakultas_unit'],$f['email']]);
            $civitasId = $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO users (nama,email,password_hash,role,civitas_id) VALUES (?,?,?,"pengguna",?)')
                ->execute([$f['nama'],$f['email'],password_hash($_POST['password'], PASSWORD_DEFAULT),$civitasId]);
            $userId = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO verifikasi_pengguna (user_id,status) VALUES (?,"menunggu")')->execute([$userId]);
            $jenisKartu = ['mahasiswa'=>'KTM','dosen'=>'Tanda Pengenal Dosen','karyawan'=>'Tanda Pengenal Karyawan'][$f['jenis']];
            $pdo->prepare('INSERT INTO kartu_identitas
                (civitas_id,jenis_kartu,nomor_kartu,tanggal_terbit,berlaku_sampai,file_scan,verifikasi)
                VALUES (?,?,?,?,?,?,"menunggu")')
                ->execute([$civitasId,$jenisKartu,$f['nomor_induk'],$f['tanggal_terbit'],$f['berlaku_sampai'] ?: null,$fotoKartu]);
            notify_admins('Pendaftaran pengguna baru', $f['nama'] . ' menunggu persetujuan akun dan verifikasi kartu identitas.', '/admin/pengguna.php');
            $pdo->commit();
            go('/login.php?status=menunggu');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($fotoKartu) hapus_foto_private($fotoKartu);
            $err = $ex->getCode() == 23000 ? 'Email atau nomor induk sudah terdaftar.' : 'Gagal mendaftar.';
        }
    } elseif ($fotoKartu) {
        hapus_foto_private($fotoKartu);
    }
}
head('Daftar', 'float'); ?>
<div class="auth"><div class="l"><small>Mulai Dari Sini</small><h1>Bantu Temukan Barang Hilang di Lingkungan Kampus</h1></div>
<div class="logincard"><h3>Buat Akun Baru</h3><p class="d">Daftar untuk melaporkan barang hilang atau temuan dan mengajukan klaim.</p>
<?php if ($err) echo '<div class="err">' . e($err) . '</div>'; ?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<label>Nama lengkap *</label><input name="nama" value="<?= e($f['nama']) ?>" required>
<label>Email *</label><input type="email" name="email" value="<?= e($f['email']) ?>" required>
<label>Password * (min. 6)</label><input type="password" name="password" required>
<label>Status civitas *</label><select name="jenis"><?php foreach (['mahasiswa'=>'Mahasiswa','dosen'=>'Dosen','karyawan'=>'Karyawan'] as $value=>$label) echo '<option value="' . e($value) . '"' . ($f['jenis']===$value?' selected':'') . '>' . e($label) . '</option>'; ?></select>
<label>NPM / NIP / NIDN *</label><input name="nomor_induk" value="<?= e($f['nomor_induk']) ?>" required>
<label>Fakultas / unit kerja *</label><input name="fakultas_unit" value="<?= e($f['fakultas_unit']) ?>" required>
<label>Tanggal terbit kartu *</label><input type="date" name="tanggal_terbit" value="<?= e($f['tanggal_terbit']) ?>" required>
<label>Berlaku sampai (opsional)</label><input type="date" name="berlaku_sampai" value="<?= e($f['berlaku_sampai']) ?>">
<label>Foto kartu tanda pengenal (JPG/PNG, maks 5 MB) *</label><input type="file" name="foto_kartu" accept=".jpg,.jpeg,.png" required>
<button class="go">Registrasi Sekarang</button>
<p class="mt">Sudah Punya Akun? <a href="login.php">Masuk</a></p></form></div></div>
<?php foot();
