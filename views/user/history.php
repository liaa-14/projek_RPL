<?php
head('Riwayat', 'float'); ?>
<section class="sec"><h1>Riwayat Saya</h1><p class="lead">Pantau laporan dan klaim yang pernah Anda kirim.</p>
<?php if (isset($_GET['pesan'])): ?><div class="ok">Klaim berhasil dikirim dan menunggu verifikasi admin.</div><?php endif; ?>
<div class="wrap"><table><thead><tr><th>Aktivitas</th><th>Barang</th><th>Jenis barang</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['tipe']) ?></td><td><?= e($r['nama_barang']) ?></td><td><?= e(ucfirst($r['jenis'])) ?></td><td><?= e(tgl($r['dibuat_pada'])) ?></td><td><?= tag($r['status']) ?><?= $r['tipe']==='Laporan' && $r['archived'] ? ' · Diarsipkan' : '' ?></td><td>
<?php if ($r['tipe']==='Laporan' && $r['archived']): ?><form method="post" action="<?= BASE ?>/arsip.php"><?= csrf_field() ?><input type="hidden" name="action" value="restore"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="sm" type="submit">Kembalikan</button></form>
<?php elseif ($r['tipe']==='Laporan' && in_array($r['status'],['diterima','selesai','ditolak'],true)): ?><form method="post" action="<?= BASE ?>/arsip.php"><?= csrf_field() ?><input type="hidden" name="action" value="archive"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="gray sm" type="submit">Arsipkan</button></form><?php endif; ?>
</td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6">Anda belum memiliki laporan atau klaim.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php foot();
