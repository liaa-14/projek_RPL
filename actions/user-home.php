<?php
require dirname(__DIR__) . '/config.php';
$u = need('pengguna');
$q = input_text($_GET,'q');
$kategoriOptions = kategori_barang_options();
$kategori = input_text($_GET,'kategori','semua');
if ($kategori !== 'semua' && !array_key_exists($kategori, $kategoriOptions)) $kategori = 'semua';
$jenis = $_GET['jenis'] ?? 'semua';
$validJenis = ['semua','hilang','temuan'];
if (!in_array($jenis, $validJenis, true)) $jenis = 'semua';
$where = ['r.status="diterima"', 'NOT EXISTS (SELECT 1 FROM arsip_laporan a WHERE a.laporan_id=r.id)'];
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
$s = $pdo->prepare('SELECT r.*,u.nama AS pelapor FROM laporan_barang r JOIN users u ON u.id=r.user_id WHERE '
    . implode(' AND ', $where) . ' ORDER BY r.dibuat_pada DESC LIMIT 100');
$s->execute($params);
$laporan = $s->fetchAll();
$counts = $pdo->prepare('SELECT
    (SELECT COUNT(*) FROM laporan_barang WHERE user_id=?) AS laporan,
    (SELECT COUNT(*) FROM klaim WHERE user_id=? AND status="menunggu") AS klaim_menunggu,
    (SELECT COUNT(*) FROM klaim WHERE user_id=? AND status="diterima") AS klaim_diterima');
$counts->execute([$u['id'],$u['id'],$u['id']]);
$count = $counts->fetch();

require dirname(__DIR__) . '/views/user/home.php';
