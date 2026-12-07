<?php
require __DIR__ . '/../config.php';
$u = need('admin');
$n = $pdo->query('SELECT (SELECT COUNT(*) FROM users WHERE role="pengguna") p, COUNT(*) k, COALESCE(SUM(verifikasi="disetujui"),0) d FROM kartu_identitas')->fetch();
$bln = array_reverse($pdo->query('SELECT DATE_FORMAT(dibuat_pada,"%m") m, SUM(verifikasi="disetujui") a, SUM(verifikasi<>"disetujui") b FROM kartu_identitas GROUP BY DATE_FORMAT(dibuat_pada,"%Y-%m"), m ORDER BY DATE_FORMAT(dibuat_pada,"%Y-%m") DESC LIMIT 6')->fetchAll());
$nm = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$baru = $pdo->query('SELECT k.*, c.nama, c.nomor_induk FROM kartu_identitas k JOIN civitas c ON c.id=k.civitas_id ORDER BY k.dibuat_pada DESC LIMIT 6')->fetchAll();
$mx = max(array_merge([1], array_column($bln, 'a'), array_column($bln, 'b')));
head('Beranda'); ?>
<h1>Selamat datang, Admin!</h1><p class="sub">Periksa dan tinjau sistem hari ini.</p>
<div class="stats"><div class="stat"><div><i>☺</i><?= (int)$n['p'] ?></div><span>Pengguna Terdaftar</span></div>
<div class="stat"><div><i>▤</i><?= (int)$n['k'] ?></div><span>Total Kartu</span></div>
<div class="stat"><div><i>✓</i><?= (int)$n['d'] ?></div><span>Kartu Diterima</span></div></div>
<div class="two"><div class="card pad"><div class="chead"><h3>Pengajuan Kartu</h3><span class="chip">6 bulan terakhir</span></div>
<div class="chart"><?php foreach ($bln as $b) echo '<div><i style="height:' . round($b['a'] / $mx * 100) . '%"></i><i class="b" style="height:' . round($b['b'] / $mx * 100) . '%"></i></div>'; ?></div>
<div class="xl"><?php foreach ($bln as $b) echo '<span>' . $nm[(int)$b['m']] . '</span>'; ?></div>
<?php if (!$bln) echo '<p class="sub">Belum ada data.</p>'; ?>
<div class="leg"><span><b></b>Diterima</span><span><b class="b"></b>Menunggu / ditolak</span></div></div>
<div class="card"><table><tr><th>Pengaju</th><th>Identitas</th><th>Status</th></tr>
<?php foreach ($baru as $r) echo '<tr><td><div class="who2"><span class="av2">' . e(inisial($r['nama'])) . '</span><div><b>' . e($r['nama']) . '</b><small>' . e($r['jenis_kartu']) . '</small></div></div></td><td>' . e($r['nomor_induk']) . '</td><td>' . tag($r['verifikasi']) . '</td></tr>'; if (!$baru) echo '<tr><td colspan="3">Belum ada pengajuan.</td></tr>'; ?></table></div></div>
<?php foot();
