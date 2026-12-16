<?php
head('Beranda'); ?>
<h1>Selamat datang, Admin!</h1><p class="sub">Ringkasan laporan barang dan klaim FindCampus.</p>
<div class="stats admin-home-stats">
<div class="stat"><i aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="7" r="3"/><path d="M5.5 20c.5-4 3-6.5 6.5-6.5s6 2.5 6.5 6.5"/></svg></i><div><strong><?= (int)$counts['pengguna'] ?></strong><span>Pengguna Terdaftar</span></div></div>
<div class="stat"><i aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 3h10v18H7z"/><path d="M10 7h4M10 11h4M10 15h4"/></svg></i><div><strong><?= (int)$counts['total_laporan'] ?></strong><span>Total Laporan</span></div></div>
<div class="stat"><i aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M7.5 12.5l3 3 6-7"/></svg></i><div><strong><?= (int)$counts['klaim_diterima'] ?></strong><span>Klaim Disetujui</span></div></div>
</div>
<div class="two admin-home-grid">
<div class="card pad"><div class="chead"><h3>Laporan Barang</h3><form class="chart-period-filter" method="get"><select name="periode" aria-label="Periode laporan" onchange="this.form.submit()"><option value="6_bulan"<?= $periode === '6_bulan' ? ' selected' : '' ?>>6 Bulan Terakhir</option><option value="7_hari"<?= $periode === '7_hari' ? ' selected' : '' ?>>7 Hari Terakhir</option></select></form></div>
<?php if ($bulanan): ?><div class="chart"><?php foreach ($bulanan as $b): ?><div><i style="height:<?= (int)round($b['hilang']/$max*100) ?>%"></i><i class="b" style="height:<?= (int)round($b['temuan']/$max*100) ?>%"></i></div><?php endforeach; ?></div>
<div class="xl"><?php foreach ($bulanan as $b): ?><span><?= e($b['label'] ?? ($namaBulan[(int)$b['bulan']] . ' ' . substr($b['tahun'], -2))) ?></span><?php endforeach; ?></div>
<div class="leg"><span><b></b>Hilang</span><span><b class="b"></b>Temuan</span></div>
<?php else: ?><p class="sub">Belum ada laporan.</p><?php endif; ?></div>
<div class="card"><table><thead><tr><th>Pengaju</th><th>Identitas</th><th>Status</th></tr></thead><tbody>
<?php foreach ($baru as $r): ?><tr><td><div class="who2"><b class="av2"><?= e(inisial($r['nama'])) ?></b><div><strong><?= e($r['nama']) ?></strong><small><?= e($r['nama_barang']) ?></small></div></div></td><td><?= e($r['nomor_induk'] ?: '-') ?><small style="display:block;color:#556"><?= e(ucfirst($r['jenis'])) ?></small></td><td><?= tag($r['status']) ?></td></tr><?php endforeach; ?>
<?php if (!$baru): ?><tr><td colspan="3">Belum ada laporan.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php foot();
