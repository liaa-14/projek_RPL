<?php
require dirname(__DIR__) . '/config.php';
$u = need('pengguna');
$kategoriOptions = kategori_barang_options();

// Statistics counts for the user
$statsStmt = $pdo->prepare('SELECT
    (SELECT COUNT(*) FROM laporan_barang WHERE user_id=?) AS total_laporan,
    (SELECT COUNT(*) FROM klaim WHERE user_id=? AND status="menunggu") AS status_klaim,
    (SELECT (SELECT COUNT(*) FROM laporan_barang WHERE user_id=? AND status IN ("diterima","selesai")) + (SELECT COUNT(*) FROM klaim WHERE user_id=? AND status IN ("diterima","selesai","disetujui"))) AS riwayat_selesai');
$statsStmt->execute([$u['id'], $u['id'], $u['id'], $u['id']]);
$historyStats = $statsStmt->fetch();

$tab = input_text($_GET, 'tab', 'laporan'); // laporan or klaim
if (!in_array($tab, ['laporan', 'klaim'], true)) {
    $tab = 'laporan';
}

$statusFilter = input_text($_GET, 'status', 'semua');
if (!in_array($statusFilter, ['semua', 'hilang', 'temuan', 'selesai'], true)) {
    $statusFilter = 'semua';
}

$kategori = input_text($_GET, 'kategori', 'semua');
if ($kategori !== 'semua' && !array_key_exists($kategori, $kategoriOptions)) {
    $kategori = 'semua';
}

$kategoriValue = $kategori !== 'semua' ? $kategoriOptions[$kategori] : null;

if ($tab === 'laporan') {
    $where = ['r.user_id = ?'];
    $params = [$u['id']];

    if ($statusFilter === 'hilang') {
        $where[] = 'r.jenis = "hilang"';
    } elseif ($statusFilter === 'temuan') {
        $where[] = 'r.jenis = "temuan"';
    } elseif ($statusFilter === 'selesai') {
        $where[] = 'r.status IN ("diterima", "selesai")';
    }

    if ($kategoriValue) {
        $where[] = 'r.kategori = ?';
        $params[] = $kategoriValue;
    }

    $stmt = $pdo->prepare(
        'SELECT r.id, r.id AS laporan_id, "Laporan" AS tipe, r.nama_barang, r.jenis, r.status, r.dibuat_pada,
                r.foto, r.kategori, r.lokasi, r.deskripsi, r.tanggal_kejadian,
                EXISTS(SELECT 1 FROM arsip_laporan a WHERE a.laporan_id=r.id) AS archived
         FROM laporan_barang r
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY r.dibuat_pada DESC'
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
} else {
    $where = ['c.user_id = ?'];
    $params = [$u['id']];

    if ($statusFilter === 'hilang') {
        $where[] = 'r.jenis = "hilang"';
    } elseif ($statusFilter === 'temuan') {
        $where[] = 'r.jenis = "temuan"';
    } elseif ($statusFilter === 'selesai') {
        $where[] = 'c.status IN ("diterima", "selesai", "disetujui")';
    }

    if ($kategoriValue) {
        $where[] = 'r.kategori = ?';
        $params[] = $kategoriValue;
    }

    $stmt = $pdo->prepare(
        'SELECT c.id, r.id AS laporan_id, "Klaim" AS tipe, r.nama_barang, r.jenis, c.status, c.dibuat_pada,
                r.foto, r.kategori, r.lokasi, r.deskripsi, r.tanggal_kejadian, 0 AS archived
         FROM klaim c
         JOIN laporan_barang r ON r.id = c.laporan_id
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY c.dibuat_pada DESC'
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
}

require dirname(__DIR__) . '/views/user/history.php';
