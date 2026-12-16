<?php
require dirname(__DIR__) . '/config.php';
$u = need('pengguna');
$kategoriOptions = kategori_barang_options();

$q = input_text($_GET, 'q');
$kategori = input_text($_GET, 'kategori', 'semua');
if ($kategori !== 'semua' && !array_key_exists($kategori, $kategoriOptions)) {
    $kategori = 'semua';
}
$jenis = input_text($_GET, 'jenis', 'semua');
if (!in_array($jenis, ['semua', 'hilang', 'temuan'], true)) {
    $jenis = 'semua';
}

$where = [
    'r.status="diterima"',
    'NOT EXISTS (SELECT 1 FROM arsip_laporan a WHERE a.laporan_id=r.id)'
];
$params = [];

if ($jenis !== 'semua') {
    $where[] = 'r.jenis=?';
    $params[] = $jenis;
}

if ($kategori !== 'semua') {
    $where[] = 'r.kategori=?';
    $params[] = $kategoriOptions[$kategori];
}

if ($q !== '') {
    $where[] = '(r.nama_barang LIKE ? OR r.kategori LIKE ? OR r.deskripsi LIKE ? OR r.lokasi LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
}

$statement = $pdo->prepare(
    'SELECT r.*,u.nama AS pelapor
     FROM laporan_barang r
     JOIN users u ON u.id=r.user_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY r.dibuat_pada DESC
     LIMIT 100'
);
$statement->execute($params);
$laporan = $statement->fetchAll();

require dirname(__DIR__) . '/views/user/search.php';
