<?php
require dirname(__DIR__) . '/config.php';
$err = ''; $fotoKartu = null;
$f = ['nama'=>'','email'=>'','no_hp'=>'','jenis'=>'mahasiswa','nomor_induk'=>'','fakultas_unit'=>''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($f as $key=>$value) $f[$key] = input_text($_POST,$key,$value);
    $f['email'] = strtolower($f['email']);
    if (!$f['nama'] || !$f['email'] || !$f['nomor_induk'] || !$f['fakultas_unit']) $err = 'Lengkapi semua kolom wajib.';
    elseif (text_length($f['nama']) > 120 || text_length($f['email']) > 120 || text_length($f['no_hp']) > 20 || text_length($f['nomor_induk']) > 30 || text_length($f['fakultas_unit']) > 120) $err = 'Panjang data melebihi batas yang diizinkan.';
    elseif (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $err = 'Format email tidak valid.';
    elseif (!is_string($_POST['password'] ?? null) || strlen($_POST['password']) < 6) $err = 'Password minimal 6 karakter.';
    elseif (strlen($_POST['password']) > 72) $err = 'Password tidak boleh lebih dari 72 karakter.';
    elseif (!is_string($_POST['password_confirmation'] ?? null) || $_POST['password_confirmation'] !== $_POST['password']) $err = 'Konfirmasi password tidak cocok.';
    elseif (!in_array($f['jenis'], ['dosen','karyawan','mahasiswa'], true)) $err = 'Status civitas tidak valid.';
    if (!$err) $fotoKartu = simpan_foto('foto_kartu', $err, true, true, 'Foto kartu identitas');
    if (!$err) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO civitas (jenis,nomor_induk,nama,fakultas_unit,email,no_hp) VALUES (?,?,?,?,?,?)')
                ->execute([$f['jenis'],$f['nomor_induk'],$f['nama'],$f['fakultas_unit'],$f['email'],$f['no_hp'] === '' ? null : $f['no_hp']]);
            $civitasId = $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO users (nama,email,password_hash,role,civitas_id) VALUES (?,?,?,"pengguna",?)')
                ->execute([$f['nama'],$f['email'],password_hash($_POST['password'], PASSWORD_DEFAULT),$civitasId]);
            $userId = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO verifikasi_pengguna (user_id,status) VALUES (?,"menunggu")')->execute([$userId]);
            $jenisKartu = ['mahasiswa'=>'KTM','dosen'=>'Tanda Pengenal Dosen','karyawan'=>'Tanda Pengenal Karyawan'][$f['jenis']];
            $pdo->prepare('INSERT INTO kartu_identitas
                (civitas_id,jenis_kartu,nomor_kartu,file_scan,verifikasi)
                VALUES (?,?,?,?,"menunggu")')
                ->execute([$civitasId,$jenisKartu,$f['nomor_induk'],$fotoKartu]);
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

require dirname(__DIR__) . '/views/auth/register.php';
