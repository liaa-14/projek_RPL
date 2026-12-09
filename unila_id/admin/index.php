<?php
require __DIR__ . '/../config.php';
need('admin');
$counts = $pdo->query('SELECT
    (SELECT COUNT(*) FROM users WHERE role="pengguna") AS pengguna,
    (SELECT COUNT(*) FROM users u JOIN verifikasi_pengguna v ON v.user_id=u.id WHERE u.role="pengguna" AND v.status="menunggu") AS pengguna_menunggu,
    (SELECT COUNT(*) FROM laporan_barang) AS total_laporan,
    (SELECT COUNT(*) FROM laporan_barang WHERE status="selesai") AS selesai,
    (SELECT COUNT(*) FROM klaim) AS total_klaim,
    (SELECT COUNT(*) FROM klaim WHERE status="diterima") AS klaim_diterima')->fetch();
$bulanan = array_reverse($pdo->query('SELECT DATE_FORMAT(dibuat_pada,"%m") AS bulan,DATE_FORMAT(dibuat_pada,"%Y") AS tahun,
    SUM(jenis="hilang") AS hilang,SUM(jenis="temuan") AS temuan
    FROM laporan_barang GROUP BY DATE_FORMAT(dibuat_pada,"%Y-%m"),bulan,tahun
    ORDER BY DATE_FORMAT(dibuat_pada,"%Y-%m") DESC LIMIT 6')->fetchAll());
$max = max(array_merge([1],array_map('intval',array_column($bulanan,'hilang')),array_map('intval',array_column($bulanan,'temuan'))));
$baru = $pdo->query('SELECT r.id,r.jenis,r.nama_barang,r.status,r.dibuat_pada,u.nama
    FROM laporan_barang r JOIN users u ON u.id=r.user_id ORDER BY r.dibuat_pada DESC LIMIT 6')->fetchAll();
$namaBulan = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
head('Beranda'); ?>
<h1>Selamat datang, Admin!</h1><p class="sub">Ringkasan laporan barang dan klaim FindCampus.</p>
<div class="stats">
<div class="stat"><div><i>☺</i><?= (int)$counts['pengguna'] ?></div><span>Pengguna Terdaftar</span></div>
<div class="stat"><div><i>…</i><?= (int)$counts['pengguna_menunggu'] ?></div><span>Pengguna Menunggu</span></div>
<div class="stat"><div><i>▤</i><?= (int)$counts['total_laporan'] ?></div><span>Total Laporan</span></div>
<div class="stat"><div><i>✓</i><?= (int)$counts['selesai'] ?></div><span>Barang Selesai</span></div>
<div class="stat"><div><i>⌕</i><?= (int)$counts['total_klaim'] ?></div><span>Total Klaim</span></div>
</div>
<div class="two">
<div class="card pad"><div class="chead"><h3>Laporan Barang</h3><span class="chip">6 bulan terakhir</span></div>
<?php if ($bulanan): ?><div class="chart"><?php foreach ($bulanan as $b): ?><div><i style="height:<?= (int)round($b['hilang']/$max*100) ?>%"></i><i class="b" style="height:<?= (int)round($b['temuan']/$max*100) ?>%"></i></div><?php endforeach; ?></div>
<div class="xl"><?php foreach ($bulanan as $b): ?><span><?= e($namaBulan[(int)$b['bulan']] . ' ' . substr($b['tahun'], -2)) ?></span><?php endforeach; ?></div>
<div class="leg"><span><b></b>Hilang</span><span><b class="b"></b>Temuan</span></div>
<?php else: ?><p class="sub">Belum ada laporan.</p><?php endif; ?></div>
<div class="card"><table><thead><tr><th>Pelapor</th><th>Barang</th><th>Status</th></tr></thead><tbody>
<?php foreach ($baru as $r): ?><tr><td><?= e($r['nama']) ?></td><td><?= e($r['nama_barang']) ?><small style="display:block;color:#556"><?= e(ucfirst($r['jenis'])) ?></small></td><td><?= tag($r['status']) ?></td></tr><?php endforeach; ?>
<?php if (!$baru): ?><tr><td colspan="3">Belum ada laporan.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php foot();
