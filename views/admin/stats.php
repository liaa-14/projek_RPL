<?php
head('Dashboard Statistik'); ?>
<h1>Dashboard Statistik</h1><p class="sub">Ringkasan laporan barang dan klaim yang masuk ke FindCampus.</p>
<div class="stats">
<div class="stat"><div><i>▤</i><?= (int)$counts['total_laporan'] ?></div><span>Total Laporan</span></div>
<div class="stat"><div><i>…</i><?= (int)$counts['laporan_menunggu'] ?></div><span>Menunggu</span></div>
<div class="stat"><div><i>⌕</i><?= (int)$counts['temuan'] ?></div><span>Barang Temuan</span></div>
<div class="stat"><div><i>✓</i><?= (int)$counts['total_klaim'] ?></div><span>Total Klaim</span></div>
</div>
<div class="two stat-layout">
<div class="card pad"><div class="chead"><h3>Laporan Per Bulan</h3><span class="chip">12 bulan terakhir</span></div>
<?php if ($bulanan): ?><div class="chart"><?php foreach ($bulanan as $b): ?><div><i style="height:<?= (int)round($b['hilang']/$max*100) ?>%"></i><i class="b" style="height:<?= (int)round($b['temuan']/$max*100) ?>%"></i></div><?php endforeach; ?></div>
<div class="xl"><?php foreach ($bulanan as $b): ?><span><?= e($namaBulan[(int)$b['bulan']] . ' ' . substr($b['tahun'], -2)) ?></span><?php endforeach; ?></div>
<div class="leg"><span><b></b>Barang hilang</span><span><b class="b"></b>Barang temuan</span></div>
<?php else: ?><div class="chart chart-empty"><div><i>▤</i><b>Belum ada laporan</b><span>Grafik akan tampil setelah laporan masuk.</span></div></div><?php endif; ?></div>
<div class="card pad stat-side">
<div class="chead"><h3>Rincian Statistik</h3><span class="chip">Ringkasan</span></div>
<div class="stat-lines">
<div><span>Barang hilang</span><b><?= (int)$counts['hilang'] ?></b></div>
<div><span>Barang temuan</span><b><?= (int)$counts['temuan'] ?></b></div>
<div><span>Barang selesai</span><b><?= (int)$counts['selesai'] ?></b></div>
<div><span>Klaim diterima</span><b><?= (int)$counts['klaim_diterima'] ?></b></div>
</div>
<h4 class="side-heading">Kategori terbanyak</h4>
<table><thead><tr><th>Kategori</th><th>Jumlah</th></tr></thead><tbody>
<?php foreach ($kategori as $r): ?><tr><td><?= e($r['kategori']) ?></td><td><?= (int)$r['jumlah'] ?></td></tr><?php endforeach; if (!$kategori): ?><tr><td colspan="2">Belum ada kategori.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php foot();
