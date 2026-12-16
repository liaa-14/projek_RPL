<?php
head('Dashboard Statistik'); ?>
<h1>Dashboard Statistik</h1><p class="sub">Ringkasan laporan barang dan klaim yang masuk ke FindCampus.</p>
<div class="stats admin-stat-stats">
<div class="stat"><strong><?= (int)$counts['total_laporan'] ?></strong><span>Total Laporan</span></div>
<div class="stat"><strong><?= (int)$counts['laporan_menunggu'] ?></strong><span>Menunggu</span></div>
<div class="stat"><strong><?= (int)$counts['temuan'] ?></strong><span>Barang Temuan</span></div>
<div class="stat"><strong><?= (int)$counts['pengguna_aktif'] ?></strong><span>Pengguna aktif</span></div>
</div>
<div class="two stat-layout">
<div class="card pad"><div class="chead"><h3>Laporan Per Bulan</h3><form class="chart-period-filter" method="get"><select name="periode" aria-label="Periode laporan" onchange="this.form.submit()"><option value="6_bulan"<?= $periode === '6_bulan' ? ' selected' : '' ?>>6 bulan terakhir</option><option value="7_hari"<?= $periode === '7_hari' ? ' selected' : '' ?>>7 hari terakhir</option></select></form></div>
<?php if ($bulanan): ?><div class="chart"><?php foreach ($bulanan as $b): ?><div><i style="height:<?= (int)round($b['hilang']/$max*100) ?>%"></i><i class="b" style="height:<?= (int)round($b['temuan']/$max*100) ?>%"></i></div><?php endforeach; ?></div>
<div class="xl"><?php foreach ($bulanan as $b): ?><span><?= e($b['label'] ?? ($namaBulan[(int)$b['bulan']] . ' ' . substr($b['tahun'], -2))) ?></span><?php endforeach; ?></div>
<div class="leg"><span><b></b>Barang hilang</span><span><b class="b"></b>Barang temuan</span></div>
<?php else: ?><div class="chart chart-empty"><div><i>▤</i><b>Belum ada laporan</b><span>Grafik akan tampil setelah laporan masuk.</span></div></div><?php endif; ?></div>
<div class="card pad stat-side">
<h4 class="side-heading">Kategori terbanyak</h4>
<div class="category-list">
<?php $kategoriMax = max(array_merge([1], array_map(fn($r) => (int)$r['jumlah'], $kategori))); ?>
<?php foreach ($kategori as $r): ?><div class="category-item"><div><span><?= e($r['kategori']) ?></span><strong><?= (int)$r['jumlah'] ?></strong></div><b><i style="width:<?= (int)round($r['jumlah']/$kategoriMax*100) ?>%"></i></b></div><?php endforeach; ?>
<?php if (!$kategori): ?><p class="sub">Belum ada kategori.</p><?php endif; ?>
</div></div></div>
<?php foot();
