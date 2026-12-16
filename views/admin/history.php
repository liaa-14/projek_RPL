<?php
head('Riwayat Pengajuan'); ?>
<h1>Riwayat Pengajuan dan Klaim</h1><p class="sub">Seluruh laporan dan klaim dari pengguna.</p>
<div class="card admin-history-card">
<form class="admin-history-toolbar" method="get">
<div class="admin-history-search"><span aria-hidden="true">⌕</span><input name="q" value="<?= e($q) ?>" placeholder="Cari barang atau pengguna"></div>
<div class="admin-history-filters">
<select name="jenis" onchange="this.form.submit()" aria-label="Jenis riwayat"><?php foreach (['semua'=>'Semua Jenis','laporan'=>'Pengajuan','klaim'=>'Klaim'] as $value=>$label) echo '<option value="' . e($value) . '"' . ($tipe===$value?' selected':'') . '>' . e($label) . '</option>'; ?></select>
<select name="status" onchange="this.form.submit()" aria-label="Status riwayat"><?php foreach (['semua'=>'Semua Status','menunggu'=>'Menunggu','diterima'=>'Diterima','ditolak'=>'Ditolak','selesai'=>'Selesai'] as $value=>$label) echo '<option value="' . e($value) . '"' . ($status===$value?' selected':'') . '>' . e($label) . '</option>'; ?></select>
</div>
</form>
<div class="split admin-history-grid <?= $selected ? 'has-detail' : '' ?>"><div class="admin-history-list"><div class="wrap"><table><thead><tr><th>Barang</th><th>Jenis</th><th>Pengguna</th><th>Tanggal</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr class="<?= $selectedType===$r['tipe'] && $selectedId===(int)$r['id']?'sel':'' ?>"><td><a class="history-item-link" href="?<?= http_build_query(['q'=>$q,'jenis'=>$tipe,'status'=>$status,'page'=>$page,'tipe'=>$r['tipe'],'id'=>$r['id']]) ?>"><?= e($r['nama_barang']) ?></a></td><td><?= e($r['jenis']) ?></td><td><?= e($r['pengguna']) ?></td><td><?= e(tgl($r['dibuat_pada'])) ?></td><td><?= tag($r['status']) ?></td></tr><?php endforeach; if (!$rows): ?><tr><td colspan="5">Belum ada riwayat yang cocok.</td></tr><?php endif; ?>
</tbody></table></div></div>
<aside class="detail-panel admin-history-detail"><?php if ($selected): ?>
<div class="dtop"><span class="av2"><?= e(inisial($selected['pengguna'])) ?></span><b><?= e($selected['pengguna']) ?></b><?= tag($selected['status']) ?></div>
<div class="dbody"><div class="dl"><span>Barang</span><b><?= e($selected['nama_barang']) ?></b><span>Jenis</span><b><?= e(ucfirst($selected['jenis'])) ?></b><span>Kategori</span><b><?= e($selected['kategori']) ?></b><span>Email</span><b><?= e($selected['email']) ?></b><span>Lokasi</span><b><?= e($selected['lokasi']) ?></b><span>Tanggal</span><b><?= e(tgl($selected['tanggal_kejadian'])) ?></b></div>
<h5><?= $selectedType==='klaim'?'ALASAN KLAIM':'DESKRIPSI' ?></h5><p><?= nl2br(e($selected['keterangan'])) ?></p>
<?php if ($selected['foto']): ?><h5>FOTO BARANG</h5><a href="<?= BASE . '/' . e($selected['foto']) ?>" target="_blank" rel="noopener"><img class="detail-image" src="<?= BASE . '/' . e($selected['foto']) ?>" alt="Foto barang"></a><?php endif; ?>
<?php if ($selected['bukti']): ?><h5>BUKTI KLAIM</h5><a href="<?= BASE . '/' . e($selected['bukti']) ?>" target="_blank" rel="noopener"><img class="detail-image" src="<?= BASE . '/' . e($selected['bukti']) ?>" alt="Bukti klaim"></a><?php endif; ?></div>
<?php else: ?><div class="panel"><p>Pilih riwayat untuk melihat detail.</p></div><?php endif; ?></aside></div>
<?php if ($pages>1): ?><div class="pg admin-history-pagination"><?php if ($page>1): ?><a href="?<?= http_build_query(['q'=>$q,'jenis'=>$tipe,'status'=>$status,'page'=>$page-1]) ?>">‹</a><?php endif; ?><b><?= $page ?></b><?php if ($page<$pages): ?><a href="?<?= http_build_query(['q'=>$q,'jenis'=>$tipe,'status'=>$status,'page'=>$page+1]) ?>">›</a><?php endif; ?></div><?php endif; ?>
</div>
<?php foot();
