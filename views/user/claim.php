<?php
head('Ajukan Klaim'); ?>
<h1>Ajukan Klaim</h1><p class="sub">Berikan informasi yang membantu admin memverifikasi kepemilikan.</p>
<div class="split">
<div class="panel">
<h2><?= e($laporan['nama_barang']) ?></h2>
<p><?= e(ucfirst($laporan['jenis'])) ?> · <?= e($laporan['kategori']) ?> · <?= e($laporan['lokasi']) ?></p>
<p><?= e($laporan['deskripsi']) ?></p>
<?php if ($laporan['foto']): ?><img class="detail-image" src="<?= BASE . '/' . e($laporan['foto']) ?>" alt="Foto barang"><?php endif; ?>
</div>
<div class="panel">
<h2>Informasi klaim</h2>
<?php if ($err): ?><div class="err"><?= e($err) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
<label>Alasan dan bukti kepemilikan *</label><textarea name="alasan" rows="5" required><?= e($alasan) ?></textarea>
<label><input type="checkbox" name="persetujuan" value="1" required> Saya menyatakan barang ini benar milik saya dan bukti yang dilampirkan adalah asli.</label>
<label>Foto bukti tambahan (opsional, JPG/PNG maks 5 MB)</label><input type="file" name="bukti" accept=".jpg,.jpeg,.png">
<br><button class="sky" type="submit">Kirim klaim</button>
<a class="btn gray" href="<?= BASE ?>/pengguna/index.php">Batal</a></form></div>
</div>
<?php foot();
