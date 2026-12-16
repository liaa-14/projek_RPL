<?php
head('Beranda', 'float'); ?>
<?php if (isset($_GET['pesan'])): ?><div class="ok">Laporan berhasil disimpan dan menunggu verifikasi admin.</div><?php endif; ?>
<section class="hero" style="padding-bottom:30px"><h1>Beranda Pengguna</h1>
<p class="lead">Kelola laporan, klaim, dan aktivitas akun Anda di FindCampus.</p></section>
<section class="sec"><h2>Ringkasan Aktivitas</h2>
<div class="dcards">
<div class="dcard"><h4>Laporan Saya</h4><span class="n"><?= (int)$count['laporan'] ?></span><p>Total laporan yang Anda buat.</p></div>
<div class="dcard"><h4>Klaim Menunggu</h4><span class="n"><?= (int)$count['klaim_menunggu'] ?></span><p>Klaim yang sedang diperiksa admin.</p></div>
<div class="dcard"><h4>Klaim Diterima</h4><span class="n"><?= (int)$count['klaim_diterima'] ?></span><p>Klaim yang sudah disetujui.</p></div>
</div>
<p style="margin-top:30px"><a class="btn" href="form.php">+ Laporkan barang</a> <a class="btn out" href="riwayat.php">Lihat riwayat</a></p></section>
<?php foot();
