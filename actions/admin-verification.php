<?php
require dirname(__DIR__) . '/config.php';
need('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $tipe = $_POST['tipe'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if ($id < 1 || !in_array($status, ['diterima','ditolak'], true) || !in_array($tipe, ['laporan','klaim'], true)) {
        http_response_code(400);
        die('Permintaan verifikasi tidak valid.');
    }
    try {
        $pdo->beginTransaction();
        if ($tipe === 'laporan') {
            $s = $pdo->prepare('SELECT user_id,nama_barang,status FROM laporan_barang WHERE id=? FOR UPDATE');
            $s->execute([$id]);
            $report = $s->fetch();
            if (!$report || $report['status'] !== 'menunggu') throw new RuntimeException('Laporan sudah diproses atau tidak ditemukan.');
            $s = $pdo->prepare('SELECT 1 FROM arsip_laporan WHERE laporan_id=?');
            $s->execute([$id]);
            if ($s->fetchColumn()) throw new RuntimeException('Laporan ini sudah diarsipkan.');
            $pdo->prepare('UPDATE laporan_barang SET status=? WHERE id=? AND status="menunggu"')->execute([$status,$id]);
            notify((int)$report['user_id'], 'Status laporan diperbarui', 'Laporan "' . $report['nama_barang'] . '" ' . ($status === 'diterima' ? 'disetujui.' : 'ditolak.'), '/pengguna/riwayat.php');
        } else {
            $s = $pdo->prepare('SELECT laporan_id FROM klaim WHERE id=?');
            $s->execute([$id]);
            $laporanId = $s->fetchColumn();
            if (!$laporanId) throw new RuntimeException('Klaim sudah diproses atau tidak ditemukan.');
            $s = $pdo->prepare('SELECT user_id,nama_barang,status FROM laporan_barang WHERE id=? FOR UPDATE');
            $s->execute([$laporanId]);
            $report = $s->fetch();
            $s = $pdo->prepare('SELECT user_id,status FROM klaim WHERE id=? AND laporan_id=? FOR UPDATE');
            $s->execute([$id,$laporanId]);
            $claim = $s->fetch();
            if (!$report || !$claim || $claim['status'] !== 'menunggu' || $report['status'] !== 'diterima') {
                throw new RuntimeException('Klaim sudah diproses atau laporan tidak lagi aktif.');
            }
            $s = $pdo->prepare('SELECT 1 FROM arsip_laporan WHERE laporan_id=?');
            $s->execute([$laporanId]);
            if ($s->fetchColumn()) throw new RuntimeException('Laporan ini sudah diarsipkan.');
            $pdo->prepare('UPDATE klaim SET status=? WHERE id=? AND status="menunggu"')->execute([$status,$id]);
            notify((int)$claim['user_id'], 'Status klaim diperbarui', 'Klaim Anda untuk "' . $report['nama_barang'] . '" ' . ($status === 'diterima' ? 'disetujui.' : 'ditolak.'), '/pengguna/riwayat.php');
            if ($status === 'diterima') {
                $s = $pdo->prepare('UPDATE laporan_barang SET status="selesai" WHERE id=? AND status="diterima"');
                $s->execute([$laporanId]);
                if ($s->rowCount() !== 1) throw new RuntimeException('Laporan barang sudah ditutup.');
                $s = $pdo->prepare('SELECT user_id FROM klaim WHERE laporan_id=? AND id<>? AND status="menunggu" FOR UPDATE');
                $s->execute([$laporanId,$id]);
                $otherClaimants = $s->fetchAll(PDO::FETCH_COLUMN);
                $pdo->prepare('UPDATE klaim SET status="ditolak" WHERE laporan_id=? AND id<>? AND status="menunggu"')->execute([$laporanId,$id]);
                foreach ($otherClaimants as $claimantId) notify((int)$claimantId, 'Klaim ditolak', 'Barang "' . $report['nama_barang'] . '" sudah diklaim oleh pengguna lain.', '/pengguna/riwayat.php');
                notify((int)$report['user_id'], 'Barang selesai diklaim', 'Laporan "' . $report['nama_barang'] . '" ditandai selesai.', '/pengguna/riwayat.php');
            }
        }
        $pdo->commit();
        go('/admin/verifikasi.php?pesan=tersimpan');
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $err = 'Status gagal diperbarui. Coba lagi.';
    } catch (RuntimeException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $err = $ex->getMessage();
    }
}

$status = $_GET['status'] ?? 'menunggu';
$validStatus = ['semua','menunggu','diterima','ditolak','selesai'];
if (!in_array($status,$validStatus,true)) $status='menunggu';
$q = input_text($_GET,'q');
$where = [];
$params = [];
if ($status !== 'semua') {
    $where[] = 'x.status=?';
    $params[] = $status;
}
if ($q !== '') {
    $where[] = '(x.nama_barang LIKE ? OR x.pengaju LIKE ? OR x.email LIKE ?)';
    array_push($params,"%$q%","%$q%","%$q%");
}
$union = '(SELECT "laporan" AS tipe,r.id,r.nama_barang,
        IF(r.jenis="hilang","Laporan hilang","Laporan temuan") AS jenis,
        r.status,r.dibuat_pada,u.nama AS pengaju,u.email,r.foto,NULL AS bukti,r.deskripsi AS keterangan
        FROM laporan_barang r JOIN users u ON u.id=r.user_id WHERE NOT EXISTS (SELECT 1 FROM arsip_laporan a WHERE a.laporan_id=r.id)
        UNION ALL
        SELECT "klaim" AS tipe,c.id,r.nama_barang,"Klaim" AS jenis,
        c.status,c.dibuat_pada,u.nama AS pengaju,u.email,r.foto,c.bukti,c.alasan AS keterangan
        FROM klaim c JOIN laporan_barang r ON r.id=c.laporan_id JOIN users u ON u.id=c.user_id WHERE NOT EXISTS (SELECT 1 FROM arsip_laporan a WHERE a.laporan_id=r.id))';
$sql = 'SELECT * FROM ' . $union . ' x' . ($where ? ' WHERE '.implode(' AND ',$where) : '')
    . ' ORDER BY (x.status="menunggu") DESC,x.dibuat_pada DESC LIMIT 100';
$s = $pdo->prepare($sql);
$s->execute($params);
$rows = $s->fetchAll();

$counts = $pdo->query('SELECT
    COUNT(*) AS total,
    SUM(x.status="menunggu") AS menunggu,
    SUM(x.status="diterima" OR x.status="selesai") AS disetujui,
    SUM(x.status="ditolak") AS ditolak
    FROM '.$union.' x')->fetch();

$selected = null;
$selectedType = $_GET['tipe'] ?? '';
$selectedId = (int)($_GET['id'] ?? 0);
if ($selectedId < 1 && $rows) {
    $selectedId = (int)$rows[0]['id'];
    $selectedType = $rows[0]['tipe'];
}
if ($selectedId > 0 && in_array($selectedType,['laporan','klaim'],true)) {
    if ($selectedType === 'laporan') {
        $s = $pdo->prepare('SELECT r.id,r.nama_barang,r.jenis,r.kategori,r.deskripsi AS keterangan,r.lokasi,r.tanggal_kejadian,r.foto,NULL AS bukti,r.status,r.dibuat_pada,u.nama AS pengaju,u.email
            FROM laporan_barang r JOIN users u ON u.id=r.user_id WHERE r.id=?');
    } else {
        $s = $pdo->prepare('SELECT c.id,r.nama_barang,r.jenis,r.kategori,c.alasan AS keterangan,r.lokasi,r.tanggal_kejadian,r.foto,c.bukti,c.status,c.dibuat_pada,u.nama AS pengaju,u.email
            FROM klaim c JOIN laporan_barang r ON r.id=c.laporan_id JOIN users u ON u.id=c.user_id WHERE c.id=?');
    }
    $s->execute([$selectedId]);
    $selected = $s->fetch();
}

require dirname(__DIR__) . '/views/admin/verification.php';
