<?php
require __DIR__ . '/../config.php';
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
head('Verifikasi Pengguna'); ?>
<h1>Verifikasi Pengguna Baru</h1><p class="sub">Tinjau dan setujui akun sebelum pengguna mengirim laporan atau klaim.</p>
<?php if (isset($_GET['pesan'])): ?><div class="ok">Status pengguna berhasil diperbarui.</div><?php endif; ?>
<div class="stats">
<div class="stat"><div><i>☺</i><?= (int)$counts['total'] ?></div><span>Total pengguna</span></div>
<div class="stat"><div><i>…</i><?= (int)$counts['menunggu'] ?></div><span>Menunggu</span></div>
<div class="stat"><div><i>✓</i><?= (int)$counts['disetujui'] ?></div><span>Disetujui</span></div>
<div class="stat"><div><i>!</i><?= (int)$counts['ditolak'] ?></div><span>Ditolak</span></div></div>
<form class="nbar" method="get"><input name="q" value="<?= e($q) ?>" placeholder="Cari nama, email, atau nomor induk">
<select name="status"><?php foreach (['menunggu'=>'Menunggu','disetujui'=>'Disetujui','ditolak'=>'Ditolak','semua'=>'Semua status'] as $value=>$label) echo '<option value="' . e($value) . '"' . ($status===$value?' selected':'') . '>' . e($label) . '</option>'; ?></select><button type="submit">Cari</button></form>
<div class="split"><div class="wrap"><table><thead><tr><th>Nama</th><th>NPM / NIP / NIDN</th><th>Tanggal daftar</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr class="<?= $selectedId===(int)$r['id']?'sel':'' ?>">
<td><a href="?<?= http_build_query(['q'=>$q,'status'=>$status,'id'=>$r['id']]) ?>"><?= e($r['nama']) ?></a><small style="display:block;color:#556"><?= e($r['email']) ?></small></td>
<td><?= e($r['nomor_induk'] ?? '-') ?></td><td><?= e(tgl($r['dibuat_pada'])) ?></td><td><?= tag($r['status_pengguna']) ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="4">Tidak ada pengguna yang cocok.</td></tr><?php endif; ?>
</tbody></table></div>
<aside class="detail-panel"><?php if ($selected): ?>
<div class="dtop"><span class="av2"><?= e(inisial($selected['nama'])) ?></span><b><?= e($selected['nama']) ?></b><?= tag($selected['status_pengguna']) ?></div>
<div class="dbody"><div class="dl"><span>Email</span><b><?= e($selected['email']) ?></b><span>Nomor induk</span><b><?= e($selected['nomor_induk'] ?? '-') ?></b><span>Status</span><b><?= e(ucfirst($selected['jenis'] ?? '-')) ?></b><span>Fakultas</span><b><?= e($selected['fakultas_unit'] ?? '-') ?></b><span>Daftar</span><b><?= e(tgl($selected['dibuat_pada'])) ?></b></div>
<?php if ($card): ?><h5>KARTU TANDA PENGENAL</h5><p><?= e($card['jenis_kartu']) ?> · <?= e($card['nomor_kartu']) ?> · Verifikasi <?= tag($card['verifikasi']) ?></p><p>Tanggal terbit: <?= e(tgl($card['tanggal_terbit'])) ?><?php if ($card['berlaku_sampai']): ?> · Berlaku sampai: <?= e(tgl($card['berlaku_sampai'])) ?><?php endif; ?></p>
<?php if ($card['file_scan']): ?><a href="<?= BASE ?>/admin/lihat_kartu.php?id=<?= (int)$card['id'] ?>" target="_blank" rel="noopener"><img class="detail-image" src="<?= BASE ?>/admin/lihat_kartu.php?id=<?= (int)$card['id'] ?>" alt="Foto kartu identitas <?= e($selected['nama']) ?>"></a><?php else: ?><p>Foto kartu belum tersedia.</p><?php endif; ?>
<?php else: ?><h5>KARTU TANDA PENGENAL</h5><p>Foto kartu belum tersedia untuk akun ini.</p><?php endif; ?></div>
<?php if ($selected['status_pengguna']!=='disetujui'): ?><div class="detail-actions">
<?php if ($selected['status_pengguna']==='menunggu'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="status" value="ditolak"><button class="gray" type="submit">Tolak</button></form><?php endif; ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="status" value="disetujui"><button class="sky" type="submit">Terima</button></form>
</div><?php endif; ?>
<?php else: ?><div class="panel"><p>Pilih pengguna untuk melihat detail verifikasi.</p></div><?php endif; ?></aside></div>
<?php foot();
