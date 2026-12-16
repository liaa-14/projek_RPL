<?php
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
