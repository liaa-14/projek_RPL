<?php
head('Verifikasi Pengguna'); ?>
<h1>Verifikasi Pengguna Baru</h1><p class="sub">Tinjau dan setujui akun sebelum pengguna mengirim laporan atau klaim.</p>
<?php if (isset($_GET['pesan'])): ?><div class="ok">Status pengguna berhasil diperbarui.</div><?php endif; ?>
<div class="stats admin-user-stats">
<div class="stat"><strong><?= (int)$counts['total'] ?></strong><span>Total pendaftar</span></div>
<div class="stat"><strong><?= (int)$counts['menunggu'] ?></strong><span>Menunggu</span></div>
<div class="stat"><strong><?= (int)$counts['disetujui'] ?></strong><span>Disetujui</span></div>
<div class="stat"><strong><?= (int)$counts['ditolak'] ?></strong><span>Ditolak</span></div></div>
<div class="split admin-user-grid"><div class="card admin-user-list"><div class="admin-user-toolbar"><h2>Daftar Pendaftar</h2><form method="get" class="admin-user-filter"><input type="hidden" name="q" value="<?= e($q) ?>"><select name="status" aria-label="Status pengguna" onchange="this.form.submit()"><?php foreach (['semua'=>'Semua status','menunggu'=>'Menunggu','disetujui'=>'Disetujui','ditolak'=>'Ditolak'] as $value=>$label) echo '<option value="' . e($value) . '"' . ($status===$value?' selected':'') . '>' . e($label) . '</option>'; ?></select></form></div><form class="admin-user-search" method="get"><input type="hidden" name="status" value="<?= e($status) ?>"><input name="q" value="<?= e($q) ?>" placeholder="Cari nama, email, atau nomor induk"><button type="submit">Cari</button></form><div class="wrap"><table><thead><tr><th>Nama</th><th>NPM / NIP / NIDN</th><th>Tanggal daftar</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr class="<?= $selectedId===(int)$r['id']?'sel':'' ?>">
<td><a href="?<?= http_build_query(['q'=>$q,'status'=>$status,'id'=>$r['id']]) ?>"><?= e($r['nama']) ?></a><small style="display:block;color:#556"><?= e($r['email']) ?></small></td>
<td><?= e($r['nomor_induk'] ?? '-') ?></td><td><?= e(tgl($r['dibuat_pada'])) ?></td><td><?= tag($r['status_pengguna']) ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="4">Tidak ada pengguna yang cocok.</td></tr><?php endif; ?>
</tbody></table></div></div>
<aside class="detail-panel"><?php if ($selected): ?>
<div class="dtop"><span class="av2"><?= e(inisial($selected['nama'])) ?></span><b><?= e($selected['nama']) ?></b><?= tag($selected['status_pengguna']) ?></div>
<div class="dbody"><div class="dl"><span>Email</span><b><?= e($selected['email']) ?></b><span>Nomor induk</span><b><?= e($selected['nomor_induk'] ?? '-') ?></b><span>Status</span><b><?= e(ucfirst($selected['jenis'] ?? '-')) ?></b><span>Fakultas</span><b><?= e($selected['fakultas_unit'] ?? '-') ?></b><span>Daftar</span><b><?= e(tgl($selected['dibuat_pada'])) ?></b></div>
<?php if ($card): ?><h5>KARTU TANDA PENGENAL</h5><p><?= e($card['jenis_kartu']) ?> · <?= e($card['nomor_kartu']) ?> · Verifikasi <?= tag($card['verifikasi']) ?></p>
<?php if ($card['file_scan']): ?><a href="<?= BASE ?>/admin/lihat_kartu.php?id=<?= (int)$card['id'] ?>" target="_blank" rel="noopener"><img class="detail-image" src="<?= BASE ?>/admin/lihat_kartu.php?id=<?= (int)$card['id'] ?>" alt="Foto kartu identitas <?= e($selected['nama']) ?>"></a><?php else: ?><p>Foto kartu belum tersedia.</p><?php endif; ?>
<?php else: ?><h5>KARTU TANDA PENGENAL</h5><p>Foto kartu belum tersedia untuk akun ini.</p><?php endif; ?></div>
<?php if ($selected['status_pengguna']!=='disetujui'): ?><div class="detail-actions">
<?php if ($selected['status_pengguna']==='menunggu'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="status" value="ditolak"><button class="gray" type="submit">Tolak</button></form><?php endif; ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="status" value="disetujui"><button class="sky" type="submit">Terima</button></form>
</div><?php endif; ?>
<?php else: ?><div class="panel"><p>Pilih pengguna untuk melihat detail verifikasi.</p></div><?php endif; ?></aside></div>
<?php foot();
