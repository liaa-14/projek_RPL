<?php
require dirname(__DIR__) . '/config.php';
$u = user();
if ($u) go($u['role'] === 'admin' ? '/admin/index.php' : '/pengguna/index.php');
$laporan = find_latest_public_reports($pdo);

require dirname(__DIR__) . '/views/pages/home.php';
