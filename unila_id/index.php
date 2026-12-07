<?php
require 'config.php';
$u = user();
if ($u) go($u['role'] === 'admin' ? '/admin/index.php' : '/pengguna/index.php');
head('Beranda', 'float'); ?>
<section class="hero"><h1>Nggak Perlu Panik Saat Kartu Identitas Bermasalah</h1>
<p class="lead">Simpan dan cek data KTM serta tanda pengenal dosen, karyawan, dan mahasiswa Unila lewat satu sistem terpadu.</p>
<a class="fbtn" style="background:var(--ink);color:#fff" href="register.php">Daftar sekarang</a></section>
<section class="sec r" id="tentang"><h2>Mengapa FindCampus Hadir?</h2>
<p class="lead">Data kartu identitas sering tersebar di banyak berkas dan sulit dilacak. FindCampus hadir sebagai satu pintu resmi untuk mencatat setiap kartu secara terstruktur, dengan verifikasi oleh admin sehingga datanya aman dan tepercaya.</p></section>
<section class="sec"><h2>Keunggulan FindCampus</h2>
<div class="dcards"><div class="dcard"><h4>Simpan &amp; Cari Cepat</h4><p>Catat kartu dan cari lewat nama, NIP/NPM, atau nomor kartu dalam hitungan detik.</p></div>
<div class="dcard"><h4>Terverifikasi Admin</h4><p>Setiap pengajuan diperiksa admin sebelum berstatus diterima.</p></div>
<div class="dcard"><h4>Arsip Scan Kartu</h4><p>Unggah foto atau PDF kartu sebagai bukti dan arsip.</p></div></div></section>
<section class="sec r" id="cara"><h2>Bagaimana Cara Memulai?</h2>
<p class="lead">Daftar memakai akun kampus Anda untuk mengajukan kartu, memantau status verifikasi, dan melihat riwayat secara terpusat.</p></section>
<div class="stp"><div><i>1</i><b>Masuk ke Akun</b><p>Daftar atau login menggunakan email dan nomor induk Anda.</p></div>
<div><i>2</i><b>Ajukan Kartu</b><p>Isi data KTM atau tanda pengenal dan unggah scan.</p></div>
<div><i>3</i><b>Verifikasi</b><p>Admin memeriksa dan menyetujui pengajuan Anda.</p></div></div>
<?php foot();
