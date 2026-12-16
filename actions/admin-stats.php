<?php
require dirname(__DIR__) . '/config.php';
need('admin');
$counts = $pdo->query('SELECT
    (SELECT COUNT(*) FROM laporan_barang) AS total_laporan,
    (SELECT COUNT(*) FROM laporan_barang WHERE status="menunggu") AS laporan_menunggu,
    (SELECT COUNT(*) FROM laporan_barang WHERE jenis="hilang") AS hilang,
    (SELECT COUNT(*) FROM laporan_barang WHERE jenis="temuan") AS temuan,
    (SELECT COUNT(*) FROM laporan_barang WHERE status="selesai") AS selesai,
    (SELECT COUNT(*) FROM klaim) AS total_klaim,
    (SELECT COUNT(*) FROM klaim WHERE status="diterima") AS klaim_diterima')->fetch();
$kategori = $pdo->query('SELECT kategori,COUNT(*) AS jumlah FROM laporan_barang
    WHERE status<>"ditolak" GROUP BY kategori ORDER BY jumlah DESC LIMIT 6')->fetchAll();
$bulanan = $pdo->query('SELECT DATE_FORMAT(dibuat_pada,"%m") AS bulan,DATE_FORMAT(dibuat_pada,"%Y") AS tahun,
    SUM(jenis="hilang") AS hilang,SUM(jenis="temuan") AS temuan
    FROM laporan_barang WHERE dibuat_pada>=DATE_SUB(CURDATE(),INTERVAL 11 MONTH)
    GROUP BY DATE_FORMAT(dibuat_pada,"%Y-%m"),bulan,tahun ORDER BY DATE_FORMAT(dibuat_pada,"%Y-%m")')->fetchAll();
$max = max(array_merge([1],array_map('intval',array_column($bulanan,'hilang')),array_map('intval',array_column($bulanan,'temuan'))));
$namaBulan = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

require dirname(__DIR__) . '/views/admin/stats.php';
