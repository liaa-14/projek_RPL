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
    $s = $pdo->prepare('SELECT id FROM users WHERE id=? AND role="pengguna"');
    $s->execute([$id]);
    if (!$s->fetchColumn()) {
        http_response_code(404);
        die('Pengguna tidak ditemukan.');
    }
    $pdo->prepare('INSERT INTO verifikasi_pengguna (user_id,status) VALUES (?,?)
        ON DUPLICATE KEY UPDATE status=VALUES(status)')->execute([$id,$status]);
    go('/admin/pengguna.php?pesan=tersimpan');
}
$status = $_GET['status'] ?? 'menunggu';
$validStatus = ['semua','menunggu','disetujui','ditolak'];
if (!in_array($status,$validStatus,true)) $status='menunggu';
$q = input_text($_GET,'q');
$where = ['u.role="pengguna"'];
$params = [];
if ($status !== 'semua') {
    $where[] = 'COALESCE(v.status,"disetujui")=?';
    $params[] = $status;
}
if ($q !== '') {
    $where[] = '(u.nama LIKE ? OR u.email LIKE ? OR c.nomor_induk LIKE ?)';
    array_push($params,"%$q%","%$q%","%$q%");
}
$s = $pdo->prepare('SELECT u.id,u.nama,u.email,u.dibuat_pada,c.nomor_induk,c.jenis,COALESCE(v.status,"disetujui") AS status_pengguna
    FROM users u LEFT JOIN civitas c ON c.id=u.civitas_id LEFT JOIN verifikasi_pengguna v ON v.user_id=u.id WHERE '.implode(' AND ',$where)
    .' ORDER BY (COALESCE(v.status,"disetujui")="menunggu") DESC,u.dibuat_pada DESC LIMIT 100');
$s->execute($params);
$rows = $s->fetchAll();
$counts = $pdo->query('SELECT
    SUM(u.role="pengguna") AS total,
    SUM(u.role="pengguna" AND COALESCE(v.status,"disetujui")="menunggu") AS menunggu,
    SUM(u.role="pengguna" AND COALESCE(v.status,"disetujui")="disetujui") AS disetujui,
    SUM(u.role="pengguna" AND COALESCE(v.status,"disetujui")="ditolak") AS ditolak
    FROM users u LEFT JOIN verifikasi_pengguna v ON v.user_id=u.id')->fetch();
$selected = null;
$selectedId = (int)($_GET['id'] ?? 0);
if ($selectedId > 0) {
    $s = $pdo->prepare('SELECT u.id,u.nama,u.email,u.dibuat_pada,c.nomor_induk,c.jenis,c.fakultas_unit,
        COALESCE(v.status,"disetujui") AS status_pengguna
        FROM users u LEFT JOIN civitas c ON c.id=u.civitas_id
        LEFT JOIN verifikasi_pengguna v ON v.user_id=u.id
        WHERE u.id=? AND u.role="pengguna"');
    $s->execute([$selectedId]);
    $selected = $s->fetch();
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
<div class="dbody"><div class="dl"><span>Email</span><b><?= e($selected['email']) ?></b><span>Nomor induk</span><b><?= e($selected['nomor_induk'] ?? '-') ?></b><span>Status</span><b><?= e(ucfirst($selected['jenis'] ?? '-')) ?></b><span>Fakultas</span><b><?= e($selected['fakultas_unit'] ?? '-') ?></b><span>Daftar</span><b><?= e(tgl($selected['dibuat_pada'])) ?></b></div></div>
<?php if ($selected['status_pengguna']!=='disetujui'): ?><div class="detail-actions">
<?php if ($selected['status_pengguna']==='menunggu'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="status" value="ditolak"><button class="gray" type="submit">Tolak</button></form><?php endif; ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="status" value="disetujui"><button class="sky" type="submit">Terima</button></form>
</div><?php endif; ?>
<?php else: ?><div class="panel"><p>Pilih pengguna untuk melihat detail verifikasi.</p></div><?php endif; ?></aside></div>
<?php foot();
