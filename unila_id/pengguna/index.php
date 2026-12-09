<?php
require __DIR__ . '/../config.php';
$u = need('pengguna');
$q = input_text($_GET,'q');
$kategoriOptions = kategori_barang_options();
$kategori = input_text($_GET,'kategori','semua');
if ($kategori !== 'semua' && !array_key_exists($kategori, $kategoriOptions)) $kategori = 'semua';
$jenis = $_GET['jenis'] ?? 'semua';
$validJenis = ['semua','hilang','temuan'];
if (!in_array($jenis, $validJenis, true)) $jenis = 'semua';
$where = ['r.status="diterima"', 'NOT EXISTS (SELECT 1 FROM arsip_laporan a WHERE a.laporan_id=r.id)'];
$params = [];
if ($jenis !== 'semua') {
    $where[] = 'r.jenis=?';
    $params[] = $jenis;
}
if ($kategori !== 'semua') {
    $where[] = 'r.kategori=?';
    $params[] = $kategoriOptions[$kategori];
}
if ($q !== '') {
    $where[] = '(r.nama_barang LIKE ? OR r.kategori LIKE ? OR r.deskripsi LIKE ? OR r.lokasi LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
}
$s = $pdo->prepare('SELECT r.*,u.nama AS pelapor FROM laporan_barang r JOIN users u ON u.id=r.user_id WHERE '
    . implode(' AND ', $where) . ' ORDER BY r.dibuat_pada DESC LIMIT 100');
$s->execute($params);
$laporan = $s->fetchAll();
$counts = $pdo->prepare('SELECT
    (SELECT COUNT(*) FROM laporan_barang WHERE user_id=?) AS laporan,
    (SELECT COUNT(*) FROM klaim WHERE user_id=? AND status="menunggu") AS klaim_menunggu,
    (SELECT COUNT(*) FROM klaim WHERE user_id=? AND status="diterima") AS klaim_diterima');
$counts->execute([$u['id'],$u['id'],$u['id']]);
$count = $counts->fetch();
head('Beranda', 'float'); ?>
<?php if (isset($_GET['pesan'])): ?><div class="ok">Laporan berhasil disimpan dan menunggu verifikasi admin.</div><?php endif; ?>
<section class="hero" style="padding-bottom:30px"><h1>Temukan Barang di FindCampus</h1>
<p class="lead">Cari barang hilang atau temuan yang sudah diverifikasi oleh admin.</p>
<form class="searchrow" method="get"><input type="hidden" name="jenis" value="<?= e($jenis) ?>"><input type="hidden" name="kategori" value="<?= e($kategori) ?>"><input name="q" value="<?= e($q) ?>" placeholder="Cari nama barang, kategori, atau lokasi">
<button type="submit">Cari</button></form></section>
<section class="sec"><h2>Ringkasan Aktivitas</h2>
<div class="dcards">
<div class="dcard"><h4>Laporan Saya</h4><span class="n"><?= (int)$count['laporan'] ?></span><p>Total laporan yang Anda buat.</p></div>
<div class="dcard"><h4>Klaim Menunggu</h4><span class="n"><?= (int)$count['klaim_menunggu'] ?></span><p>Klaim yang sedang diperiksa admin.</p></div>
<div class="dcard"><h4>Klaim Diterima</h4><span class="n"><?= (int)$count['klaim_diterima'] ?></span><p>Klaim yang sudah disetujui.</p></div>
</div>
<p style="margin-top:30px"><a class="btn" href="form.php">+ Laporkan barang</a> <a class="btn out" href="riwayat.php">Lihat riwayat</a></p></section>
<section class="sec"><div class="chead"><h2>Laporan Barang</h2>
<form method="get" class="filter-inline"><input type="hidden" name="q" value="<?= e($q) ?>">
<select name="jenis" onchange="this.form.submit()"><?php foreach (['semua'=>'Semua jenis','hilang'=>'Hilang','temuan'=>'Temuan'] as $value=>$label) echo '<option value="' . e($value) . '"' . ($jenis===$value?' selected':'') . '>' . e($label) . '</option>'; ?></select>
<select name="kategori" onchange="this.form.submit()"><?php echo '<option value="semua"' . ($kategori==='semua'?' selected':'') . '>Semua kategori</option>'; foreach ($kategoriOptions as $value=>$label) echo '<option value="' . e($value) . '"' . ($kategori===$value?' selected':'') . '>' . e($label) . '</option>'; ?></select></form></div>
<?php if ($laporan): ?><div class="item-grid">
<?php foreach ($laporan as $r): ?><article class="item-card">
<?php if ($r['foto']): ?><img src="<?= BASE . '/' . e($r['foto']) ?>" alt="Foto <?= e($r['nama_barang']) ?>"><?php endif; ?>
<div class="item-body"><span class="chip"><?= e(ucfirst($r['jenis'])) ?> · <?= e($r['kategori']) ?></span>
<h3><?= e($r['nama_barang']) ?></h3><p><?= e($r['lokasi']) ?> · <?= e(tgl($r['tanggal_kejadian'])) ?></p>
<p><?= e(short_text($r['deskripsi'],115)) ?></p>
<small>Dilaporkan oleh <?= e($r['pelapor']) ?></small>
<?php if ($r['user_id'] != $u['id'] && $r['status'] === 'diterima'): ?><p><a class="btn sm" href="klaim.php?id=<?= (int)$r['id'] ?>">Ajukan klaim</a> <a class="btn sm out" href="<?= BASE ?>/chat.php?laporan_id=<?= (int)$r['id'] ?>">Chat pelapor</a></p><?php endif; ?>
</div></article><?php endforeach; ?>
</div><?php else: ?><p class="lead">Belum ada laporan yang cocok.</p><?php endif; ?></section>
<?php foot();
