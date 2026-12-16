<?php
require dirname(__DIR__) . '/config.php';
if (user()) go('/index.php');
$err = '';
$info = '';
if (($_GET['status'] ?? '') === 'menunggu') $info = 'Pendaftaran berhasil. Akun Anda sedang menunggu persetujuan admin.';
elseif (($_GET['status'] ?? '') === 'akses') $info = 'Akses akun belum aktif. Periksa status persetujuan Anda atau hubungi admin.';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = input_text($_POST,'email');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $r = find_user_for_authentication($pdo, $email);
    if ($r && password_verify($password, $r['password_hash'])) {
        if ($r['role'] === 'pengguna' && $r['status_pengguna'] !== 'disetujui') {
            if ($r['status_pengguna'] === 'menunggu') $err = 'Akun Anda menunggu verifikasi admin.';
            elseif ($r['status_pengguna'] === 'ditolak') $err = 'Pendaftaran akun Anda ditolak oleh admin. Hubungi admin untuk informasi lebih lanjut.';
            else $err = 'Akun Anda tidak aktif. Hubungi admin untuk informasi lebih lanjut.';
        } else {
            session_regenerate_id(true);
            $_SESSION['u'] = ['id'=>$r['id'], 'nama'=>$r['nama'], 'role'=>$r['role']];
            go('/index.php');
        }
    }
    if (!$err) $err = 'Email atau password salah.';
}

require dirname(__DIR__) . '/views/auth/login.php';
