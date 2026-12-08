<?php
require __DIR__ . '/../config.php';
need('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $tipe = $_POST['tipe'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if ($id < 1 || !in_array($status, ['diterima','ditolak'], true) || !in_array($tipe, ['laporan','klaim'], true)) {
        http_response_code(400);
        die('Permintaan verifikasi tidak valid.');
    }
    try {
        $pdo->beginTransaction();
        if ($tipe === 'laporan') {
            $s = $pdo->prepare('UPDATE laporan_barang SET status=? WHERE id=? AND status="menunggu"');
            $s->execute([$status,$id]);
            if ($s->rowCount() !== 1) throw new RuntimeException('Laporan sudah diproses atau tidak ditemukan.');
        } else {
            $s = $pdo->prepare('SELECT laporan_id FROM klaim WHERE id=? AND status="menunggu" FOR UPDATE');
            $s->execute([$id]);
            $laporanId = $s->fetchColumn();
            if (!$laporanId) throw new RuntimeException('Klaim sudah diproses atau tidak ditemukan.');
            $s = $pdo->prepare('UPDATE klaim SET status=? WHERE id=? AND status="menunggu"');
            $s->execute([$status,$id]);
            if ($status === 'diterima') {
                $s = $pdo->prepare('UPDATE laporan_barang SET status="selesai" WHERE id=? AND status="diterima"');
                $s->execute([$laporanId]);
                if ($s->rowCount() !== 1) throw new RuntimeException('Laporan barang sudah ditutup.');
                $pdo->prepare('UPDATE klaim SET status="ditolak" WHERE laporan_id=? AND id<>? AND status="menunggu"')
                    ->execute([$laporanId,$id]);
            }
        }
        $pdo->commit();
        go('/admin/verifikasi.php?pesan=tersimpan');
    } catch (RuntimeException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $err = $ex->getMessage();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $err = 'Status gagal diperbarui. Coba lagi.';
    }
}

$status = $_GET['status'] ?? 'menunggu';
$validStatus = ['semua','menunggu','diterima','ditolak'];
if (!in_array($status,$validStatus,true)) $status='menunggu';
$q = input_text($_GET,'q');
$where = [];
$params = [];
if ($status !== 'semua') {
    $where[] = 'x.status=?';
    $params[] = $status;
}
if ($q !== '') {
    $where[] = '(x.nama_barang LIKE ? OR x.pengaju LIKE ? OR x.email LIKE ?)';
    array_push($params,"%$q%","%$q%","%$q%");
}
$union = '(SELECT "laporan" AS tipe,r.id,r.nama_barang,
        IF(r.jenis="hilang","Laporan hilang","Laporan temuan") AS jenis,
        r.status,r.dibuat_pada,u.nama AS pengaju,u.email,r.foto,NULL AS bukti,r.deskripsi AS keterangan
        FROM laporan_barang r JOIN users u ON u.id=r.user_id
        UNION ALL
        SELECT "klaim" AS tipe,c.id,r.nama_barang,"Klaim" AS jenis,
        c.status,c.dibuat_pada,u.nama AS pengaju,u.email,r.foto,c.bukti,c.alasan AS keterangan
        FROM klaim c JOIN laporan_barang r ON r.id=c.laporan_id JOIN users u ON u.id=c.user_id)';
$sql = 'SELECT * FROM ' . $union . ' x' . ($where ? ' WHERE '.implode(' AND ',$where) : '')
    . ' ORDER BY (x.status="menunggu") DESC,x.dibuat_pada DESC LIMIT 100';
$s = $pdo->prepare($sql);
$s->execute($params);
$rows = $s->fetchAll();

$selected = null;
$selectedType = $_GET['tipe'] ?? '';
$selectedId = (int)($_GET['id'] ?? 0);
if ($selectedId > 0 && in_array($selectedType,['laporan','klaim'],true)) {
    if ($selectedType === 'laporan') {
        $s = $pdo->prepare('SELECT r.id,r.nama_barang,r.jenis,r.kategori,r.deskripsi AS keterangan,r.lokasi,r.tanggal_kejadian,r.foto,NULL AS bukti,r.status,r.dibuat_pada,u.nama AS pengaju,u.email
            FROM laporan_barang r JOIN users u ON u.id=r.user_id WHERE r.id=?');
    } else {
        $s = $pdo->prepare('SELECT c.id,r.nama_barang,r.jenis,r.kategori,c.alasan AS keterangan,r.lokasi,r.tanggal_kejadian,r.foto,c.bukti,c.status,c.dibuat_pada,u.nama AS pengaju,u.email
            FROM klaim c JOIN laporan_barang r ON r.id=c.laporan_id JOIN users u ON u.id=c.user_id WHERE c.id=?');
    }
    $s->execute([$selectedId]);
    $selected = $s->fetch();
}
head('Verifikasi Pengajuan/Klaim'); ?>
<h1>Verifikasi Pengajuan/Klaim</h1><p class="sub">Periksa detail laporan dan klaim sebelum menentukan status.</p>
<?php if (isset($err)): ?><div class="err"><?= e($err) ?></div><?php endif; ?>
<?php if (isset($_GET['pesan'])): ?><div class="ok">Status berhasil diperbarui.</div><?php endif; ?>
<form class="nbar" method="get">
<input name="q" value="<?= e($q) ?>" placeholder="Cari nama barang atau pengguna">
<select name="status"><?php foreach (['menunggu'=>'Menunggu','diterima'=>'Diterima','ditolak'=>'Ditolak','semua'=>'Semua status'] as $value=>$label) echo '<option value="' . e($value) . '"' . ($status===$value?' selected':'') . '>' . e($label) . '</option>'; ?></select>
<button type="submit">Cari</button></form>
<div class="split">
<div class="wrap"><table><thead><tr><th>Pengaju</th><th>Barang / jenis</th><th>Tanggal</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr class="<?= $selectedType===$r['tipe'] && $selectedId===(int)$r['id']?'sel':'' ?>">
<td><a href="?<?= http_build_query(['status'=>$status,'q'=>$q,'tipe'=>$r['tipe'],'id'=>$r['id']]) ?>"><?= e($r['pengaju']) ?></a></td>
<td><?= e($r['nama_barang']) ?><small style="display:block;color:#556"><?= e($r['jenis']) ?></small></td>
<td><?= e(tgl($r['dibuat_pada'])) ?></td><td><?= tag($r['status']) ?></td>
</tr><?php endforeach; if (!$rows): ?><tr><td colspan="4">Tidak ada pengajuan atau klaim yang cocok.</td></tr><?php endif; ?>
</tbody></table></div>
<aside class="detail-panel">
<?php if ($selected): ?><div class="dtop"><span class="av2"><?= e(inisial($selected['pengaju'])) ?></span><b><?= e($selected['pengaju']) ?></b><?= tag($selected['status']) ?></div>
<div class="dbody"><div class="dl"><span>Barang</span><b><?= e($selected['nama_barang']) ?></b><span>Jenis</span><b><?= e(ucfirst($selected['jenis'])) ?></b><span>Kategori</span><b><?= e($selected['kategori']) ?></b><span>Email</span><b><?= e($selected['email']) ?></b><span>Lokasi</span><b><?= e($selected['lokasi']) ?></b><span>Tanggal</span><b><?= e(tgl($selected['tanggal_kejadian'])) ?></b></div>
<h5><?= $selectedType==='klaim'?'ALASAN KLAIM':'DESKRIPSI' ?></h5><p><?= nl2br(e($selected['keterangan'])) ?></p>
<?php if ($selected['foto']): ?><h5>FOTO BARANG</h5><a href="<?= BASE . '/' . e($selected['foto']) ?>" target="_blank" rel="noopener"><img class="detail-image" src="<?= BASE . '/' . e($selected['foto']) ?>" alt="Foto barang"></a><?php endif; ?>
<?php if ($selected['bukti']): ?><h5>BUKTI KLAIM</h5><a href="<?= BASE . '/' . e($selected['bukti']) ?>" target="_blank" rel="noopener"><img class="detail-image" src="<?= BASE . '/' . e($selected['bukti']) ?>" alt="Bukti klaim"></a><?php endif; ?></div>
<?php if ($selected['status']==='menunggu'): ?><div class="detail-actions">
<?php foreach (['ditolak'=>'Tolak','diterima'=>'Terima'] as $value=>$label): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="tipe" value="<?= e($selectedType) ?>"><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="status" value="<?= e($value) ?>"><button class="<?= $value==='ditolak'?'gray':'sky' ?>" type="submit"><?= e($label) ?></button></form><?php endforeach; ?>
</div><?php endif; ?>
<?php else: ?><div class="panel"><p>Pilih pengajuan untuk melihat detailnya.</p></div><?php endif; ?>
</aside></div>
<?php foot();
