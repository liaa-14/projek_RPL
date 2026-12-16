<?php
head('Riwayat', 'float'); ?>
<section class="sec"><h1>Riwayat Saya</h1><p class="lead">Pantau laporan dan klaim yang pernah Anda kirim.</p>
<?php if (isset($_GET['pesan'])): ?><div class="ok">Klaim berhasil dikirim dan menunggu verifikasi admin.</div><?php endif; ?>
<div class="wrap"><table><thead><tr><th>Aktivitas</th><th>Barang</th><th>Jenis barang</th><th>Tanggal</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['tipe']) ?></td><td><?= e($r['nama_barang']) ?></td><td><?= e(ucfirst($r['jenis'])) ?></td><td><?= e(tgl($r['dibuat_pada'])) ?></td><td><?= tag($r['status']) ?><?= $r['tipe']==='Laporan' && $r['archived'] ? ' · Diarsipkan' : '' ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5">Anda belum memiliki laporan atau klaim.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php foot();
