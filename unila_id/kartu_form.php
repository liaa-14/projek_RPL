<?php
// Form kartu dipakai bersama oleh admin/form.php dan pengguna/form.php
// Variabel dari pemanggil: $u (user login), $adm (true bila admin)
$id = (int)($_GET['id'] ?? 0);
$d = ['jenis'=>'dosen','nomor_induk'=>'','nama'=>'','fakultas_unit'=>'','jabatan'=>'','email'=>'','no_hp'=>'',
      'jenis_kartu'=>'Tanda Pengenal Dosen','nomor_kartu'=>'','tanggal_terbit'=>date('Y-m-d'),'berlaku_sampai'=>'',
      'status_kartu'=>'aktif','keterangan'=>'','file_scan'=>'','civitas_id'=>(int)$u['civitas_id'],'verifikasi'=>'disetujui'];

if ($id) {
    $s = $pdo->prepare('SELECT k.*,c.jenis,c.nomor_induk,c.nama,c.fakultas_unit,c.jabatan,c.email,c.no_hp
                        FROM kartu_identitas k JOIN civitas c ON c.id=k.civitas_id WHERE k.id=?');
    $s->execute([$id]); $row = $s->fetch();
    if (!$row) die('Data tidak ditemukan.');
    if (!$adm && ($row['civitas_id'] != $u['civitas_id'] || $row['verifikasi'] === 'disetujui')) { http_response_code(403); die('Kartu ini tidak dapat diubah.'); }
    $d = $row;
} elseif (!$adm) {
    $s = $pdo->prepare('SELECT * FROM civitas WHERE id=?'); $s->execute([$u['civitas_id']]);
    $d = array_merge($d, $s->fetch() ?: [], ['verifikasi'=>'menunggu']);
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $f = array_map('trim', $_POST);
    if (!$f['nomor_kartu'] || ($adm && (!$f['nama'] || !$f['nomor_induk'] || !$f['fakultas_unit']))) $err = 'Kolom bertanda * wajib diisi.';
    $file = simpan_scan($d['file_scan'], $err);
    if (!$err) {
        try {
            $pdo->beginTransaction();
            $kartu = [$f['jenis_kartu'],$f['nomor_kartu'],$f['tanggal_terbit'],$f['berlaku_sampai'] ?: null,$f['status_kartu'],$f['keterangan'],$file];
            if ($adm) {
                $ver = in_array($f['verifikasi'] ?? '', ['menunggu','disetujui','ditolak'], true) ? $f['verifikasi'] : 'disetujui';
                $orang = [$f['jenis'],$f['nomor_induk'],$f['nama'],$f['fakultas_unit'],$f['jabatan'],$f['email'],$f['no_hp']];
                if ($id) {
                    $pdo->prepare('UPDATE civitas SET jenis=?,nomor_induk=?,nama=?,fakultas_unit=?,jabatan=?,email=?,no_hp=? WHERE id=?')->execute([...$orang, $d['civitas_id']]);
                    $pdo->prepare('UPDATE kartu_identitas SET jenis_kartu=?,nomor_kartu=?,tanggal_terbit=?,berlaku_sampai=?,status_kartu=?,keterangan=?,file_scan=?,verifikasi=? WHERE id=?')->execute([...$kartu, $ver, $id]);
                } else {
                    $s = $pdo->prepare('SELECT id FROM civitas WHERE nomor_induk=?'); $s->execute([$f['nomor_induk']]);
                    $cid = $s->fetchColumn();
                    if (!$cid) { $pdo->prepare('INSERT INTO civitas (jenis,nomor_induk,nama,fakultas_unit,jabatan,email,no_hp) VALUES (?,?,?,?,?,?,?)')->execute($orang); $cid = $pdo->lastInsertId(); }
                    $pdo->prepare('INSERT INTO kartu_identitas (jenis_kartu,nomor_kartu,tanggal_terbit,berlaku_sampai,status_kartu,keterangan,file_scan,civitas_id,verifikasi) VALUES (?,?,?,?,?,?,?,?,?)')->execute([...$kartu, $cid, $ver]);
                }
            } elseif ($id) {
                $pdo->prepare('UPDATE kartu_identitas SET jenis_kartu=?,nomor_kartu=?,tanggal_terbit=?,berlaku_sampai=?,status_kartu=?,keterangan=?,file_scan=?,verifikasi="menunggu" WHERE id=? AND civitas_id=?')->execute([...$kartu, $id, $u['civitas_id']]);
            } else {
                $pdo->prepare('INSERT INTO kartu_identitas (jenis_kartu,nomor_kartu,tanggal_terbit,berlaku_sampai,status_kartu,keterangan,file_scan,civitas_id,verifikasi) VALUES (?,?,?,?,?,?,?,?,"menunggu")')->execute([...$kartu, $u['civitas_id']]);
            }
            $pdo->commit();
            go($adm ? '/admin/riwayat.php?pesan=ok' : '/pengguna/index.php?pesan=tersimpan');
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $err = $ex->getCode() == 23000 ? 'Nomor induk atau nomor kartu sudah terdaftar.' : 'Gagal menyimpan.';
        }
    }
    $d = array_merge($d, $f);
}

$o = fn($v, $cur, $l = null) => '<option value="' . e($v) . '"' . ($v === $cur ? ' selected' : '') . '>' . e($l ?? $v) . '</option>';
$ro = $adm ? '' : 'readonly';
head($id ? 'Ubah Kartu' : 'Tambah Kartu'); ?>
<h1 style="margin-bottom:14px">Kartu Identitas</h1><div class="panel"><h2><?= $id ? 'Ubah' : ($adm ? 'Tambah' : 'Ajukan') ?> kartu</h2>
<?php if (!$adm) echo '<p class="mut">Pengajuan akan diperiksa admin sebelum berstatus disetujui.</p>'; ?>
<?php if ($err) echo '<div class="err">' . e($err) . '</div>'; ?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<div class="grid">
<div><label>Status civitas</label><select name="jenis" <?= $adm ? '' : 'disabled' ?>><?= $o('dosen',$d['jenis'],'Dosen').$o('karyawan',$d['jenis'],'Karyawan').$o('mahasiswa',$d['jenis'],'Mahasiswa') ?></select></div>
<div><label>NIP / NIDN / NPM *</label><input name="nomor_induk" value="<?= e($d['nomor_induk']) ?>" <?= $ro ?> required></div>
<div><label>Nama lengkap *</label><input name="nama" value="<?= e($d['nama']) ?>" <?= $ro ?> required></div>
<div><label>Fakultas / unit kerja *</label><input name="fakultas_unit" value="<?= e($d['fakultas_unit']) ?>" <?= $ro ?> required></div>
<div><label>Jabatan</label><input name="jabatan" value="<?= e($d['jabatan']) ?>" <?= $ro ?>></div>
<div><label>Email</label><input type="email" name="email" value="<?= e($d['email']) ?>" <?= $ro ?>></div>
<div><label>No. HP</label><input name="no_hp" value="<?= e($d['no_hp']) ?>" <?= $ro ?>></div>
<div><label>Jenis kartu</label><select name="jenis_kartu"><?= $o('KTM',$d['jenis_kartu']).$o('Tanda Pengenal Dosen',$d['jenis_kartu']).$o('Tanda Pengenal Karyawan',$d['jenis_kartu']) ?></select></div>
<div><label>Nomor kartu *</label><input name="nomor_kartu" value="<?= e($d['nomor_kartu']) ?>" required></div>
<div><label>Status kartu</label><select name="status_kartu"><?php foreach (['aktif','hilang','kedaluwarsa','dicabut'] as $s) echo $o($s,$d['status_kartu'],ucfirst($s)); ?></select></div>
<div><label>Tanggal terbit</label><input type="date" name="tanggal_terbit" value="<?= e($d['tanggal_terbit']) ?>"></div>
<div><label>Berlaku sampai</label><input type="date" name="berlaku_sampai" value="<?= e($d['berlaku_sampai']) ?>"></div>
<?php if ($adm): ?><div><label>Verifikasi</label><select name="verifikasi"><?php foreach (['menunggu','disetujui','ditolak'] as $s) echo $o($s,$d['verifikasi'],ucfirst($s)); ?></select></div><?php endif; ?>
</div>
<label>Keterangan</label><textarea name="keterangan" rows="2"><?= e($d['keterangan']) ?></textarea>
<label>Scan kartu (JPG/PNG/PDF, maks 2 MB)</label><input type="file" name="scan" accept=".jpg,.jpeg,.png,.pdf">
<?php if ($d['file_scan']) echo '<p><a href="' . BASE . '/' . e($d['file_scan']) . '" target="_blank">Lihat scan saat ini</a></p>'; ?>
<br><button class="sky">Simpan</button> <a class="btn gray" href="<?= BASE . ($adm ? '/admin/riwayat.php' : '/pengguna/index.php') ?>">Batal</a>
</form></div>
<?php foot();
