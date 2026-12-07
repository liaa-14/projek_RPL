<?php
// Jalankan sekali: membuat akun admin awal. HAPUS file ini setelah dipakai.
require 'config.php';
$s = $pdo->prepare('SELECT COUNT(*) FROM users WHERE role="admin"'); $s->execute();
if ($s->fetchColumn() == 0) {
    $pdo->prepare('INSERT INTO users (nama,email,password_hash,role) VALUES (?,?,?,"admin")')
        ->execute(['Administrator', 'admin@unila.ac.id', password_hash('admin123', PASSWORD_DEFAULT)]);
    $pesan = 'Admin dibuat. Email: admin@unila.ac.id, password: admin123. Segera ganti dan hapus install.php.';
} else $pesan = 'Admin sudah ada. Hapus file install.php.';
head('Install'); echo '<div class="panel"><p>' . e($pesan) . '</p><a class="btn" href="login.php">Ke halaman login</a></div>'; foot();
