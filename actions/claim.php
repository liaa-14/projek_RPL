<?php
require dirname(__DIR__) . '/config.php';
$u = need('pengguna');
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$fromDetail = input_text($_POST, 'from') === 'detail'
    || input_text($_GET, 'from') === 'detail';
$s = $pdo->prepare('SELECT r.*,u.nama AS pelapor FROM laporan_barang r JOIN users u ON u.id=r.user_id WHERE r.id=? AND NOT EXISTS (SELECT 1 FROM arsip_laporan a WHERE a.laporan_id=r.id)');
$s->execute([$id]);
$laporan = $s->fetch();
if (!$laporan || $laporan['status'] !== 'diterima' || (int)$laporan['user_id'] === (int)$u['id']) {
    http_response_code(404);
    die('Laporan tidak tersedia untuk diklaim.');
}
$s = $pdo->prepare('SELECT COUNT(*) FROM klaim WHERE laporan_id=? AND user_id=? AND status IN ("menunggu","diterima")');
$s->execute([$id,$u['id']]);
if ((int)$s->fetchColumn() > 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(409);
    die('Anda sudah memiliki klaim aktif untuk laporan ini.');
}
$err = '';
$alasan = '';
$agreementAccepted = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $alasan = input_text($_POST,'alasan');
    $agreementAccepted = input_text($_POST,'persetujuan') === '1';
    if (!$alasan) $err = 'Jelaskan bukti atau alasan klaim Anda.';
    elseif (text_length($alasan) > 2000) $err = 'Alasan klaim maksimal 2000 karakter.';
    elseif (!$agreementAccepted) $err = 'Setujui pernyataan kepemilikan sebelum mengirim klaim.';
    $bukti = null;
    if (!$err) $bukti = simpan_foto('bukti', $err, false);
    if (!$err) {
        try {
            $pdo->beginTransaction();
            $s = $pdo->prepare('SELECT user_id,status FROM laporan_barang WHERE id=? AND NOT EXISTS (SELECT 1 FROM arsip_laporan a WHERE a.laporan_id=laporan_barang.id) FOR UPDATE');
            $s->execute([$id]);
            $lockedReport = $s->fetch();
            if (!$lockedReport || $lockedReport['status'] !== 'diterima' || (int)$lockedReport['user_id'] === (int)$u['id']) {
                $pdo->rollBack();
                $err = 'Laporan tidak tersedia untuk diklaim.';
            } else {
                $s = $pdo->prepare('SELECT 1 FROM klaim WHERE laporan_id=? AND user_id=? AND status IN ("menunggu","diterima") LIMIT 1');
                $s->execute([$id,$u['id']]);
                if ($s->fetchColumn()) {
                    $pdo->rollBack();
                    $err = 'Anda sudah memiliki klaim aktif untuk laporan ini.';
                } else {
                    $s = $pdo->prepare('INSERT INTO klaim (laporan_id,user_id,alasan,bukti) VALUES (?,?,?,?)');
                    $s->execute([$id,$u['id'],$alasan,$bukti]);
                    notify((int)$lockedReport['user_id'], 'Pengajuan klaim baru', $u['nama'] . ' mengajukan klaim atas laporan Anda.', '/pengguna/riwayat.php');
                    notify_admins('Pengajuan klaim baru', 'Ada klaim baru untuk laporan ' . $laporan['nama_barang'] . '.', '/admin/verifikasi.php?status=menunggu');
                    $pdo->commit();
                    go('/pengguna/riwayat.php?pesan=klaim');
                }
            }
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $err = 'Klaim gagal disimpan. Coba lagi.';
        }
        if ($err && $bukti && is_file(__DIR__ . '/../' . $bukti)) unlink(__DIR__ . '/../' . $bukti);
    }
}

if ($fromDetail && $err) {
    $laporan['archived'] = 0;
    $laporan['klaim_aktif'] = 0;
    $isOwner = false;
    $canClaim = false;
    $canContact = false;
    $fromPage = input_text($_POST, 'return') === 'riwayat' ? 'riwayat' : 'cari';
    $backUrl = $fromPage === 'riwayat' ? '/pengguna/riwayat.php' : '/pengguna/cari.php';
    $backLabel = $fromPage === 'riwayat' ? 'Kembali ke Riwayat' : 'Kembali ke Cari Barang';
    $modalOpen = true;
    $claimError = $err;
    require dirname(__DIR__) . '/views/user/item-detail.php';
    exit;
}

require dirname(__DIR__) . '/views/user/claim.php';
