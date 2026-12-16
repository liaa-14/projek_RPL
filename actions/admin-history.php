<?php
require dirname(__DIR__) . '/config.php';
need('admin');
$tipe = $_GET['jenis'] ?? 'semua';
$validTipe = ['semua','laporan','klaim'];
if (!in_array($tipe,$validTipe,true)) $tipe='semua';
$status = $_GET['status'] ?? 'semua';
$validStatus = ['semua','menunggu','diterima','ditolak','selesai'];
if (!in_array($status,$validStatus,true)) $status='semua';
$q = input_text($_GET,'q');
$page = max(1,(int)($_GET['page'] ?? 1));
$perPage = 20;
$union = '(SELECT "laporan" AS tipe,r.id,r.nama_barang,
        IF(r.jenis="hilang","Pengajuan","Temuan") AS jenis,u.nama AS pengguna,r.dibuat_pada,r.status
        FROM laporan_barang r JOIN users u ON u.id=r.user_id
        UNION ALL
        SELECT "klaim" AS tipe,c.id,r.nama_barang,"Klaim" AS jenis,u.nama AS pengguna,c.dibuat_pada,c.status
        FROM klaim c JOIN laporan_barang r ON r.id=c.laporan_id JOIN users u ON u.id=c.user_id)';
$where = [];
$params = [];
if ($tipe !== 'semua') {
    $where[] = 'x.tipe=?';
    $params[] = $tipe;
}
if ($status !== 'semua') {
    $where[] = 'x.status=?';
    $params[] = $status;
}
if ($q !== '') {
    $where[] = '(x.nama_barang LIKE ? OR x.pengguna LIKE ?)';
    array_push($params,"%$q%","%$q%");
}
$condition = $where ? ' WHERE '.implode(' AND ',$where) : '';
$count = $pdo->prepare('SELECT COUNT(*) FROM '.$union.' x'.$condition);
$count->execute($params);
$total = (int)$count->fetchColumn();
$pages = max(1,(int)ceil($total/$perPage));
if ($page > $pages) $page = $pages;
$offset = ($page-1)*$perPage;
$s = $pdo->prepare('SELECT * FROM '.$union.' x'.$condition.' ORDER BY x.dibuat_pada DESC LIMIT '.$perPage.' OFFSET '.$offset);
$s->execute($params);
$rows = $s->fetchAll();

$selected = null;
$selectedType = $_GET['tipe'] ?? '';
$selectedId = (int)($_GET['id'] ?? 0);
if ($selectedId > 0 && in_array($selectedType, ['laporan','klaim'], true)) {
    if ($selectedType === 'laporan') {
        $detail = $pdo->prepare('SELECT r.id,r.nama_barang,r.jenis,r.kategori,r.deskripsi AS keterangan,r.lokasi,r.tanggal_kejadian,r.foto,NULL AS bukti,r.status,r.dibuat_pada,u.nama AS pengguna,u.email
            FROM laporan_barang r JOIN users u ON u.id=r.user_id WHERE r.id=?');
    } else {
        $detail = $pdo->prepare('SELECT c.id,r.nama_barang,r.jenis,r.kategori,c.alasan AS keterangan,r.lokasi,r.tanggal_kejadian,r.foto,c.bukti,c.status,c.dibuat_pada,u.nama AS pengguna,u.email
            FROM klaim c JOIN laporan_barang r ON r.id=c.laporan_id JOIN users u ON u.id=c.user_id WHERE c.id=?');
    }
    $detail->execute([$selectedId]);
    $selected = $detail->fetch();
}

require dirname(__DIR__) . '/views/admin/history.php';
