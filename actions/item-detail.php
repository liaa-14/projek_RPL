<?php
require dirname(__DIR__) . '/config.php';
$u = need('pengguna');
$id = (int)($_GET['id'] ?? 0);

if ($id < 1) {
    http_response_code(404);
    die('Laporan tidak ditemukan.');
}

$statement = $pdo->prepare(
    'SELECT r.*, u.nama AS pelapor,
            EXISTS(
                SELECT 1 FROM arsip_laporan a
                WHERE a.laporan_id=r.id
            ) AS archived,
            EXISTS(
                SELECT 1 FROM klaim k
                WHERE k.laporan_id=r.id AND k.user_id=?
                  AND k.status IN ("menunggu","diterima")
            ) AS klaim_aktif
     FROM laporan_barang r
     JOIN users u ON u.id=r.user_id
     WHERE r.id=?
       AND (
            r.user_id=?
            OR EXISTS(
                SELECT 1 FROM klaim k
                WHERE k.laporan_id=r.id AND k.user_id=?
            )
            OR (
                r.status="diterima"
                AND NOT EXISTS(
                    SELECT 1 FROM arsip_laporan a
                    WHERE a.laporan_id=r.id
                )
            )
       )'
);
$statement->execute([$u['id'], $id, $u['id'], $u['id']]);
$laporan = $statement->fetch();

if (!$laporan) {
    http_response_code(404);
    die('Laporan tidak ditemukan atau tidak tersedia.');
}

$isOwner = (int)$laporan['user_id'] === (int)$u['id'];
$canClaim = !$isOwner
    && $laporan['status'] === 'diterima'
    && !(int)$laporan['archived']
    && !(int)$laporan['klaim_aktif'];
$canContact = !$isOwner
    && $laporan['status'] === 'diterima'
    && !(int)$laporan['archived'];
$fromPage = input_text($_GET, 'from') === 'riwayat' ? 'riwayat' : 'cari';
$backUrl = input_text($_GET, 'from') === 'riwayat'
    ? '/pengguna/riwayat.php'
    : '/pengguna/cari.php';
$backLabel = $backUrl === '/pengguna/riwayat.php'
    ? 'Kembali ke Riwayat'
    : 'Kembali ke Cari Barang';
$modalOpen = $canClaim && input_text($_GET, 'klaim') === '1';
$claimError = '';
$alasan = '';
$agreementAccepted = false;

require dirname(__DIR__) . '/views/user/item-detail.php';
