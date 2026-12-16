<?php
require dirname(__DIR__) . '/config.php';
need('admin');
$counts = $pdo->query('SELECT
    (SELECT COUNT(*) FROM users WHERE role="pengguna") AS pengguna,
    (SELECT COUNT(*) FROM users u JOIN verifikasi_pengguna v ON v.user_id=u.id WHERE u.role="pengguna" AND v.status="menunggu") AS pengguna_menunggu,
    (SELECT COUNT(*) FROM laporan_barang) AS total_laporan,
    (SELECT COUNT(*) FROM laporan_barang WHERE status="selesai") AS selesai,
    (SELECT COUNT(*) FROM klaim) AS total_klaim,
    (SELECT COUNT(*) FROM klaim WHERE status="diterima") AS klaim_diterima')->fetch();
$bulanan = array_reverse($pdo->query('SELECT DATE_FORMAT(dibuat_pada,"%m") AS bulan,DATE_FORMAT(dibuat_pada,"%Y") AS tahun,
    SUM(jenis="hilang") AS hilang,SUM(jenis="temuan") AS temuan
    FROM laporan_barang GROUP BY DATE_FORMAT(dibuat_pada,"%Y-%m"),bulan,tahun
    ORDER BY DATE_FORMAT(dibuat_pada,"%Y-%m") DESC LIMIT 6')->fetchAll());
$max = max(array_merge([1],array_map('intval',array_column($bulanan,'hilang')),array_map('intval',array_column($bulanan,'temuan'))));
$baru = $pdo->query('SELECT r.id,r.jenis,r.nama_barang,r.status,r.dibuat_pada,u.nama
    FROM laporan_barang r JOIN users u ON u.id=r.user_id ORDER BY r.dibuat_pada DESC LIMIT 6')->fetchAll();
$namaBulan = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

require dirname(__DIR__) . '/views/admin/home.php';
