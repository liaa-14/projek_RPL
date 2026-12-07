<?php
require __DIR__ . '/../config.php';
$u = need('pengguna');
$s = $pdo->prepare('SELECT * FROM civitas WHERE id=?'); $s->execute([$u['civitas_id']]); $c = $s->fetch();
$s = $pdo->prepare('SELECT verifikasi FROM kartu_identitas WHERE civitas_id=?'); $s->execute([$u['civitas_id']]); $v = array_column($s->fetchAll(), 'verifikasi');
$n = fn($x) => count(array_filter($v, fn($y) => $y === $x));
head('Beranda', 'float'); ?>
<?php if (isset($_GET['pesan'])) echo '<div class="ok" style="margin-top:20px">Kartu tersimpan dan menunggu verifikasi admin.</div>'; ?>
<section class="hero" style="padding-bottom:30px"><h1>Selamat Datang Di FindCampus!</h1>
<p class="lead"><?= e($c['nama']) ?> · <?= e(ucfirst($c['jenis'])) ?> · <?= e($c['nomor_induk']) ?><br>Pantau status kartu identitas Anda hari ini.</p>
<p class="sh">Cari Kartu</p>
<form class="searchrow" action="riwayat.php"><input name="q" placeholder="Masukkan nomor atau jenis kartu"><button>Cari</button></form></section>
<section class="sec"><h2>Ringkasan Aktivitas</h2><p class="lead">Pantau perkembangan pengajuan dan riwayat kartu Anda secara cepat.</p>
<div class="dcards" style="margin-top:50px">
<div class="dcard"><h4>Kartu Saya</h4><span class="n"><?= count($v) ?></span> Kartu<p>Seluruh kartu yang pernah Anda ajukan.</p></div>
<div class="dcard"><h4>Status Pengajuan</h4><span class="n"><?= $n('menunggu') ?></span> Pengajuan<p>Menunggu verifikasi admin.</p></div>
<div class="dcard"><h4>Kartu Diterima</h4><span class="n"><?= $n('disetujui') ?></span> Diterima<p>Kartu yang sudah disetujui admin.</p></div></div>
<p style="margin-top:34px"><a class="btn" href="form.php">+ Ajukan kartu</a> <a class="btn out" href="riwayat.php">Lihat riwayat</a></p></section>
<?php foot();
