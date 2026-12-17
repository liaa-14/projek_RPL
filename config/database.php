<?php
$settings = [
    'host' => 'localhost',
    'name' => 'unila_id',
    'user' => 'root',
    'pass' => '',
];

$infinityFreeConfig = __DIR__ . '/database.infinityfree.php';
if (is_file($infinityFreeConfig)) {
    $settings = require $infinityFreeConfig;
    if (!is_array($settings)) {
        throw new RuntimeException('config/database.infinityfree.php harus mengembalikan array konfigurasi.');
    }
}

foreach (['host', 'name', 'user', 'pass'] as $key) {
    if (!array_key_exists($key, $settings) || !is_string($settings[$key])) {
        throw new RuntimeException('Konfigurasi database tidak lengkap: periksa config/database.infinityfree.php.');
    }
}

foreach (['host', 'name', 'user'] as $key) {
    if (trim($settings[$key]) === '') {
        throw new RuntimeException('Host, nama database, dan username harus diisi di config/database.infinityfree.php.');
    }
}

define('DB_HOST', $settings['host']);
define('DB_NAME', $settings['name']);
define('DB_USER', $settings['user']);
define('DB_PASS', $settings['pass']);
