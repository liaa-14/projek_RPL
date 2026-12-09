<?php
require __DIR__ . '/../config.php';
$u = need('pengguna');
$s = $pdo->prepare('(SELECT r.id,"Laporan" AS tipe,r.nama_barang,r.jenis,r.status,r.dibuat_pada,
                           EXISTS(SELECT 1 FROM arsip_laporan a WHERE a.laporan_id=r.id) AS archived
                    FROM laporan_barang r WHERE r.user_id=?)
                    UNION ALL
                    (SELECT c.id,"Klaim" AS tipe,r.nama_barang,r.jenis,c.status,c.dibuat_pada,0 AS archived
                     FROM klaim c JOIN laporan_barang r ON r.id=c.laporan_id WHERE c.user_id=?)
                    ORDER BY dibuat_pada DESC');
$s->execute([$u['id'],$u['id']]);
$rows = $s->fetchAll();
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
