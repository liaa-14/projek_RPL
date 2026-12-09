<?php
require 'config.php';
$u = user();
if ($u) go($u['role'] === 'admin' ? '/admin/index.php' : '/pengguna/index.php');
$laporan = $pdo->query('SELECT id,jenis,nama_barang,kategori,lokasi,tanggal_kejadian,foto
                        FROM laporan_barang WHERE status="diterima"
                          AND NOT EXISTS (SELECT 1 FROM arsip_laporan a WHERE a.laporan_id=laporan_barang.id)
                        ORDER BY dibuat_pada DESC LIMIT 6')->fetchAll();
head('Beranda', 'float'); ?>
<section class="hero">
<h1>Temukan Barang Hilang, Bantu Kembali ke Pemiliknya</h1>
<p class="lead">FindCampus membantu civitas kampus melaporkan barang hilang dan temuan, lalu menghubungkan pemilik dengan penemu secara aman.</p>
<a class="fbtn" style="background:var(--ink);color:#fff" href="register.php">Mulai sekarang</a>
</section>
<section class="sec r" id="tentang"><h2>Satu Tempat untuk Barang Hilang dan Temuan</h2>
<p class="lead">Lihat laporan yang sudah diverifikasi, ajukan laporan baru, dan klaim barang yang Anda kenali.</p></section>
<section class="sec"><h2>Laporan Terbaru</h2>
<?php if ($laporan): ?><div class="item-grid">
<?php foreach ($laporan as $r): ?><article class="item-card">
<?php if ($r['foto']): ?><img src="<?= BASE . '/' . e($r['foto']) ?>" alt="Foto <?= e($r['nama_barang']) ?>"><?php endif; ?>
<div class="item-body"><span class="chip"><?= e(ucfirst($r['jenis'])) ?></span><h3><?= e($r['nama_barang']) ?></h3>
<p><?= e($r['kategori']) ?> · <?= e($r['lokasi']) ?></p><small><?= e(tgl($r['tanggal_kejadian'])) ?></small></div>
</article><?php endforeach; ?>
</div><?php else: ?><p class="lead">Belum ada laporan yang dipublikasikan.</p><?php endif; ?>
</section>
<div class="stp" id="cara"><div><i>1</i><b>Daftar akun</b><p>Buat akun dan tunggu verifikasi admin.</p></div>
<div><i>2</i><b>Laporkan atau cari</b><p>Isi detail barang atau cari laporan yang sesuai.</p></div>
<div><i>3</i><b>Ajukan klaim</b><p>Jelaskan bukti kepemilikan agar admin dapat memverifikasi.</p></div></div>
<?php foot();
