<?php
// Jalankan sekali: membuat akun admin awal. HAPUS file ini setelah dipakai.
require 'config.php';
$s = $pdo->query('SELECT id FROM users WHERE role="admin" LIMIT 1');
if ($s->fetchColumn()) {
    $pesan = 'Admin sudah ada. Password tidak diubah. Hapus install.php.';
} else {
    $s = $pdo->prepare('SELECT role FROM users WHERE email=?');
    $s->execute(['admin@unila.ac.id']);
    if ($s->fetchColumn()) {
        $pesan = 'Email admin sudah digunakan akun lain. Periksa data users secara manual sebelum instalasi.';
    } else {
        try {
            $pdo->prepare('INSERT INTO users (nama,email,password_hash,role) VALUES (?,?,?,"admin")')
                ->execute(['Administrator', 'admin@unila.ac.id', password_hash('admin123', PASSWORD_DEFAULT)]);
            $pesan = 'Admin dibuat. Email: admin@unila.ac.id, password: admin123. Segera ganti dan hapus install.php.';
        } catch (PDOException $ex) {
            $pesan = 'Admin tidak berhasil dibuat. Periksa koneksi dan data pengguna, lalu coba kembali.';
        }
    }
}
head('Install'); echo '<div class="panel"><p>' . e($pesan) . '</p><a class="btn" href="login.php">Ke halaman login</a></div>'; foot();
