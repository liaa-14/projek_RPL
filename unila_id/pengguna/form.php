<?php
require __DIR__ . '/../config.php';
need('pengguna');
$err = '';
$kategoriOptions = kategori_barang_options();
$f = ['jenis'=>'hilang','nama_barang'=>'','kategori'=>'','deskripsi'=>'','lokasi'=>'','tanggal_kejadian'=>date('Y-m-d')];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($f as $key=>$value) $f[$key] = input_text($_POST,$key,$value);
    if (!in_array($f['jenis'], ['hilang','temuan'], true)) $err = 'Jenis laporan tidak valid.';
    elseif (!$f['nama_barang'] || !$f['kategori'] || !$f['deskripsi'] || !$f['lokasi'] || !$f['tanggal_kejadian']) $err = 'Lengkapi semua kolom wajib.';
    elseif (!array_key_exists($f['kategori'], $kategoriOptions)) $err = 'Pilih kategori barang dari daftar.';
    elseif (text_length($f['nama_barang']) > 120 || text_length($f['kategori']) > 80 || text_length($f['deskripsi']) > 2000 || text_length($f['lokasi']) > 180) $err = 'Panjang data melebihi batas yang diizinkan.';
    else {
        $tanggal = DateTime::createFromFormat('!Y-m-d', $f['tanggal_kejadian']);
        if (!$tanggal || $tanggal->format('Y-m-d') !== $f['tanggal_kejadian']) $err = 'Tanggal kejadian tidak valid.';
        elseif ($f['tanggal_kejadian'] > date('Y-m-d')) $err = 'Tanggal kejadian tidak boleh di masa depan.';
    }
    $foto = null;
    if (!$err) $foto = simpan_foto('foto', $err, true);
    if (!$err) {
        try {
            $pdo->beginTransaction();
            $s = $pdo->prepare('INSERT INTO laporan_barang
                (user_id,jenis,nama_barang,kategori,deskripsi,lokasi,tanggal_kejadian,foto)
                VALUES (?,?,?,?,?,?,?,?)');
            $s->execute([user()['id'],$f['jenis'],$f['nama_barang'],$kategoriOptions[$f['kategori']],$f['deskripsi'],$f['lokasi'],$f['tanggal_kejadian'],$foto]);
            notify_admins('Laporan barang baru', $f['nama_barang'] . ' menunggu verifikasi.', '/admin/verifikasi.php');
            $pdo->commit();
            go('/pengguna/index.php?pesan=tersimpan');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($foto && is_file(__DIR__ . '/../' . $foto)) unlink(__DIR__ . '/../' . $foto);
            $err = 'Laporan gagal disimpan. Periksa data dan coba lagi.';
        }
    }
}
head('Laporkan Barang'); ?>
<h1>Laporkan Barang</h1><p class="sub">Laporan baru akan diperiksa admin sebelum ditampilkan.</p>
<div class="panel">
<?php if ($err): ?><div class="err"><?= e($err) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<div class="grid">
<div><label>Jenis laporan *</label><select name="jenis"><?php foreach (['hilang'=>'Barang hilang','temuan'=>'Barang temuan'] as $value=>$label) echo '<option value="' . e($value) . '"' . ($f['jenis']===$value?' selected':'') . '>' . e($label) . '</option>'; ?></select></div>
<div><label>Nama barang *</label><input name="nama_barang" value="<?= e($f['nama_barang']) ?>" maxlength="120" required></div>
<div><label>Kategori *</label><select name="kategori" required><option value="">Pilih kategori</option><?php foreach ($kategoriOptions as $value=>$label) echo '<option value="' . e($value) . '"' . ($f['kategori']===$value?' selected':'') . '>' . e($label) . '</option>'; ?></select></div>
<div><label>Lokasi kejadian *</label><input name="lokasi" value="<?= e($f['lokasi']) ?>" maxlength="180" required></div>
<div><label>Tanggal kejadian *</label><input type="date" name="tanggal_kejadian" value="<?= e($f['tanggal_kejadian']) ?>" required></div>
<div><label>Foto barang (JPG/PNG, maks 5 MB) *</label><input type="file" name="foto" accept=".jpg,.jpeg,.png" required></div>
</div>
<label>Deskripsi dan ciri-ciri barang *</label><textarea name="deskripsi" rows="4" required><?= e($f['deskripsi']) ?></textarea>
<br><button class="sky" type="submit">Kirim laporan</button>
<a class="btn gray" href="<?= BASE ?>/pengguna/index.php">Batal</a>
</form></div>
<?php foot();
