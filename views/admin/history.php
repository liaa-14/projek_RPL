<?php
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
