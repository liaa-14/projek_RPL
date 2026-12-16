<?php
require dirname(__DIR__) . '/config.php';
$u = need('pengguna');
$s = $pdo->prepare('(SELECT r.id,"Laporan" AS tipe,r.nama_barang,r.jenis,r.status,r.dibuat_pada,
                           EXISTS(SELECT 1 FROM arsip_laporan a WHERE a.laporan_id=r.id) AS archived
                    FROM laporan_barang r WHERE r.user_id=?)
                    UNION ALL
                    (SELECT c.id,"Klaim" AS tipe,r.nama_barang,r.jenis,c.status,c.dibuat_pada,0 AS archived
                     FROM klaim c JOIN laporan_barang r ON r.id=c.laporan_id WHERE c.user_id=?)
                    ORDER BY dibuat_pada DESC');
$s->execute([$u['id'],$u['id']]);
$rows = $s->fetchAll();

require dirname(__DIR__) . '/views/user/history.php';
