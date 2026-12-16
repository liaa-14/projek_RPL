<?php
head('Verifikasi Pengajuan/Klaim'); ?>
<h1>Verifikasi Pengajuan/Klaim</h1><p class="sub">Periksa detail laporan dan klaim sebelum menentukan status.</p>
<?php if (isset($err)): ?><div class="err"><?= e($err) ?></div><?php endif; ?>
<?php if (isset($_GET['pesan'])): ?><div class="ok">Status berhasil diperbarui.</div><?php endif; ?>
<div class="stats admin-verification-stats">
<div class="stat"><strong><?= (int)$counts['total'] ?></strong><span>Total Pengajuan</span></div>
<div class="stat"><strong><?= (int)$counts['menunggu'] ?></strong><span>Menunggu</span></div>
<div class="stat"><strong><?= (int)$counts['disetujui'] ?></strong><span>Disetujui</span></div>
<div class="stat"><strong><?= (int)$counts['ditolak'] ?></strong><span>Ditolak</span></div>
</div>
<div class="split admin-verification-grid">
<div class="card admin-verification-list">
<form class="admin-verification-toolbar" method="get">
<div class="admin-verification-search"><span aria-hidden="true">⌕</span><input name="q" value="<?= e($q) ?>" placeholder="Cari barang atau pengaju"></div>
<select name="status" onchange="this.form.submit()" aria-label="Status pengajuan"><?php foreach (['semua'=>'Semua status','menunggu'=>'Menunggu','diterima'=>'Diterima','ditolak'=>'Ditolak','selesai'=>'Selesai'] as $value=>$label) echo '<option value="' . e($value) . '"' . ($status==$value?' selected':'') . '>' . e($label) . '</option>'; ?></select>
</form>
<div class="wrap"><table><thead><tr><th>Pengaju</th><th>Barang / Jenis</th><th>Tanggal</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr class="<?= $selectedType===$r['tipe'] && $selectedId===(int)$r['id']?'sel':'' ?>">
<td><a class="verification-item-link" href="?<?= http_build_query(['status'=>$status,'q'=>$q,'tipe'=>$r['tipe'],'id'=>$r['id']]) ?>"><?= e($r['pengaju']) ?></a></td>
<td><?= e($r['nama_barang']) ?><small style="display:block;color:#556"><?= e($r['jenis']) ?></small></td>
<td><?= e(tgl($r['dibuat_pada'])) ?></td><td><?= tag($r['status']) ?></td>
</tr><?php endforeach; if (!$rows): ?><tr><td colspan="4">Tidak ada pengajuan atau klaim yang cocok.</td></tr><?php endif; ?>
</tbody></table></div></div>
<aside class="detail-panel admin-verification-detail">
<?php if ($selected): ?><div class="dtop"><span class="av2"><?= e(inisial($selected['pengaju'])) ?></span><b><?= e($selected['pengaju']) ?></b><?= tag($selected['status']) ?></div>
<div class="dbody"><div class="dl"><span>Barang</span><b><?= e($selected['nama_barang']) ?></b><span>Jenis</span><b><?= e(ucfirst($selected['jenis'])) ?></b><span>Kategori</span><b><?= e($selected['kategori']) ?></b><span>Email</span><b><?= e($selected['email']) ?></b><span>Lokasi</span><b><?= e($selected['lokasi']) ?></b><span>Tanggal</span><b><?= e(tgl($selected['tanggal_kejadian'])) ?></b></div>
<h5><?= $selectedType==='klaim'?'ALASAN KLAIM':'DESKRIPSI' ?></h5><p><?= nl2br(e($selected['keterangan'])) ?></p>
<?php if ($selected['foto']): ?><h5>FOTO BARANG</h5><a href="<?= BASE . '/' . e($selected['foto']) ?>" target="_blank" rel="noopener"><img class="detail-image" src="<?= BASE . '/' . e($selected['foto']) ?>" alt="Foto barang"></a><?php endif; ?>
<?php if ($selected['bukti']): ?><h5>BUKTI KLAIM</h5><a href="<?= BASE . '/' . e($selected['bukti']) ?>" target="_blank" rel="noopener"><img class="detail-image" src="<?= BASE . '/' . e($selected['bukti']) ?>" alt="Bukti klaim"></a><?php endif; ?></div>
<?php if ($selected['status']==='menunggu'): ?><div class="detail-actions">
<?php foreach (['ditolak'=>'Tolak','diterima'=>'Terima'] as $value=>$label): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="tipe" value="<?= e($selectedType) ?>"><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="status" value="<?= e($value) ?>"><button class="<?= $value==='ditolak'?'gray':'sky' ?>" type="submit"><?= e($label) ?></button></form><?php endforeach; ?>
</div><?php endif; ?>
<?php else: ?><div class="panel"><p>Pilih pengajuan untuk melihat detailnya.</p></div><?php endif; ?>
</aside></div>
<?php foot();
