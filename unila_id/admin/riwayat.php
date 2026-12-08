<?php
require __DIR__ . '/../config.php';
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
head('Riwayat Pengajuan'); ?>
<h1>Riwayat Pengajuan dan Klaim</h1><p class="sub">Seluruh laporan dan klaim dari pengguna.</p>
<form class="nbar" method="get">
<input name="q" value="<?= e($q) ?>" placeholder="Cari barang atau pengguna">
<select name="jenis"><?php foreach (['semua'=>'Semua jenis','laporan'=>'Pengajuan','klaim'=>'Klaim'] as $value=>$label) echo '<option value="' . e($value) . '"' . ($tipe===$value?' selected':'') . '>' . e($label) . '</option>'; ?></select>
<select name="status"><?php foreach (['semua'=>'Semua status','menunggu'=>'Menunggu','diterima'=>'Diterima','ditolak'=>'Ditolak','selesai'=>'Selesai'] as $value=>$label) echo '<option value="' . e($value) . '"' . ($status===$value?' selected':'') . '>' . e($label) . '</option>'; ?></select>
<button type="submit">Cari</button></form>
<div class="wrap"><table><thead><tr><th>Barang</th><th>Jenis</th><th>Pengguna</th><th>Tanggal</th><th>Status</th><th>Detail</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['nama_barang']) ?></td><td><?= e($r['jenis']) ?></td><td><?= e($r['pengguna']) ?></td><td><?= e(tgl($r['dibuat_pada'])) ?></td><td><?= tag($r['status']) ?></td>
<td><a class="btn sm" href="<?= BASE ?>/admin/verifikasi.php?<?= http_build_query(['tipe'=>$r['tipe'],'id'=>$r['id'],'status'=>'semua']) ?>">Lihat</a></td></tr><?php endforeach; if (!$rows): ?><tr><td colspan="6">Belum ada riwayat yang cocok.</td></tr><?php endif; ?>
</tbody></table></div>
<?php if ($pages>1): ?><div class="pg"><?php if ($page>1): ?><a href="?<?= http_build_query(['q'=>$q,'jenis'=>$tipe,'status'=>$status,'page'=>$page-1]) ?>">‹</a><?php endif; ?><b><?= $page ?></b><?php if ($page<$pages): ?><a href="?<?= http_build_query(['q'=>$q,'jenis'=>$tipe,'status'=>$status,'page'=>$page+1]) ?>">›</a><?php endif; ?></div><?php endif; ?>
<?php foot();
