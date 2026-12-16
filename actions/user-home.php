<?php
require dirname(__DIR__) . '/config.php';
$u = need('pengguna');
$counts = $pdo->prepare('SELECT
    (SELECT COUNT(*) FROM laporan_barang WHERE user_id=?) AS laporan,
    (SELECT COUNT(*) FROM klaim WHERE user_id=? AND status="menunggu") AS klaim_menunggu,
    (SELECT COUNT(*) FROM klaim WHERE user_id=? AND status="diterima") AS klaim_diterima');
$counts->execute([$u['id'],$u['id'],$u['id']]);
$count = $counts->fetch();

require dirname(__DIR__) . '/views/user/home.php';
