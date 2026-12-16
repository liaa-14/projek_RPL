<?php
require dirname(__DIR__) . '/config.php';
need('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if ($id < 1 || !in_array($status,['disetujui','ditolak'],true)) {
        http_response_code(400);
        die('Permintaan verifikasi pengguna tidak valid.');
    }
    try {
        $pdo->beginTransaction();
        $s = $pdo->prepare('SELECT u.nama,u.civitas_id,v.status FROM users u LEFT JOIN verifikasi_pengguna v ON v.user_id=u.id WHERE u.id=? AND u.role="pengguna" FOR UPDATE');
        $s->execute([$id]);
        $target = $s->fetch();
        if (!$target) {
            $pdo->rollBack();
            http_response_code(404);
            die('Pengguna tidak ditemukan.');
        }
        $pdo->prepare('INSERT INTO verifikasi_pengguna (user_id,status) VALUES (?,?)
            ON DUPLICATE KEY UPDATE status=VALUES(status)')->execute([$id,$status]);
        if ($target['civitas_id'] !== null) {
            $pdo->prepare('UPDATE kartu_identitas SET verifikasi=? WHERE civitas_id=?')->execute([$status,$target['civitas_id']]);
        }
        if ($target['status'] !== $status) {
            $label = $status === 'disetujui' ? 'disetujui' : 'ditolak';
            notify($id, 'Status pendaftaran diperbarui', 'Pendaftaran akun Anda ' . $label . ' oleh admin.', '/login.php');
        }
        $pdo->commit();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(500);
        die('Status pengguna gagal diperbarui.');
    }
    go('/admin/pengguna.php?pesan=tersimpan');
}
$status = $_GET['status'] ?? 'menunggu';
$validStatus = ['semua','menunggu','disetujui','ditolak'];
if (!in_array($status,$validStatus,true)) $status='menunggu';
$q = input_text($_GET,'q');
$where = ['u.role="pengguna"'];
$params = [];
if ($status !== 'semua') {
    $where[] = 'COALESCE(v.status,"menunggu")=?';
    $params[] = $status;
}
if ($q !== '') {
    $where[] = '(u.nama LIKE ? OR u.email LIKE ? OR c.nomor_induk LIKE ?)';
    array_push($params,"%$q%","%$q%","%$q%");
}
$s = $pdo->prepare('SELECT u.id,u.nama,u.email,u.dibuat_pada,c.nomor_induk,c.jenis,COALESCE(v.status,"menunggu") AS status_pengguna
    FROM users u LEFT JOIN civitas c ON c.id=u.civitas_id LEFT JOIN verifikasi_pengguna v ON v.user_id=u.id WHERE '.implode(' AND ',$where)
    .' ORDER BY (COALESCE(v.status,"menunggu")="menunggu") DESC,u.dibuat_pada DESC LIMIT 100');
$s->execute($params);
$rows = $s->fetchAll();
$counts = $pdo->query('SELECT
    SUM(u.role="pengguna") AS total,
    SUM(u.role="pengguna" AND COALESCE(v.status,"menunggu")="menunggu") AS menunggu,
    SUM(u.role="pengguna" AND COALESCE(v.status,"menunggu")="disetujui") AS disetujui,
    SUM(u.role="pengguna" AND COALESCE(v.status,"menunggu")="ditolak") AS ditolak
    FROM users u LEFT JOIN verifikasi_pengguna v ON v.user_id=u.id')->fetch();
$selected = null;
$selectedId = (int)($_GET['id'] ?? 0);
if ($selectedId < 1 && $rows) {
    $selectedId = (int)$rows[0]['id'];
}
if ($selectedId > 0) {
    $s = $pdo->prepare('SELECT u.id,u.nama,u.email,u.dibuat_pada,c.id AS civitas_id,c.nomor_induk,c.jenis,c.fakultas_unit,
        COALESCE(v.status,"menunggu") AS status_pengguna
        FROM users u LEFT JOIN civitas c ON c.id=u.civitas_id
        LEFT JOIN verifikasi_pengguna v ON v.user_id=u.id
        WHERE u.id=? AND u.role="pengguna"');
    $s->execute([$selectedId]);
    $selected = $s->fetch();
}
$card = null;
if ($selected && $selected['civitas_id'] !== null) {
    $s = $pdo->prepare('SELECT id,jenis_kartu,nomor_kartu,tanggal_terbit,berlaku_sampai,file_scan,verifikasi
        FROM kartu_identitas WHERE civitas_id=? ORDER BY dibuat_pada DESC LIMIT 1');
    $s->execute([$selected['civitas_id']]);
    $card = $s->fetch();
}

require dirname(__DIR__) . '/views/admin/users.php';
