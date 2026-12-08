<?php
require __DIR__ . '/../config.php';
$u = need('pengguna');
$s = $pdo->prepare('(SELECT r.id,"Laporan" AS tipe,r.nama_barang,r.jenis,r.status,r.dibuat_pada
                    FROM laporan_barang r WHERE r.user_id=?)
                    UNION ALL
                    (SELECT c.id,"Klaim" AS tipe,r.nama_barang,r.jenis,c.status,c.dibuat_pada
                     FROM klaim c JOIN laporan_barang r ON r.id=c.laporan_id WHERE c.user_id=?)
                    ORDER BY dibuat_pada DESC');
$s->execute([$u['id'],$u['id']]);
$rows = $s->fetchAll();
head('Riwayat', 'float'); ?>
<section class="sec"><h1>Riwayat Saya</h1><p class="lead">Pantau laporan dan klaim yang pernah Anda kirim.</p>
<?php if (isset($_GET['pesan'])): ?><div class="ok">Klaim berhasil dikirim dan menunggu verifikasi admin.</div><?php endif; ?>
<div class="wrap"><table><thead><tr><th>Aktivitas</th><th>Barang</th><th>Jenis barang</th><th>Tanggal</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['tipe']) ?></td><td><?= e($r['nama_barang']) ?></td><td><?= e(ucfirst($r['jenis'])) ?></td><td><?= e(tgl($r['dibuat_pada'])) ?></td><td><?= tag($r['status']) ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5">Anda belum memiliki laporan atau klaim.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php foot();
