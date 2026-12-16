<?php
head('Cari Barang', 'float');
?>

<section class="sec page-section item-search-section">
    <div class="page-heading">
        <h1>Cari Barang</h1>
        <p class="lead">Cari laporan barang yang sudah diverifikasi dan tersedia untuk diklaim.</p>
    </div>

    <div class="chead">
        <h2>Daftar Barang</h2>
        <form method="get" class="filter-inline" action="<?= BASE ?>/pengguna/cari.php">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama, lokasi, atau deskripsi">
            <select name="jenis" onchange="this.form.submit()">
                <?php foreach (['semua' => 'Semua jenis', 'hilang' => 'Hilang', 'temuan' => 'Temuan'] as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $jenis === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="kategori" onchange="this.form.submit()">
                <option value="semua" <?= $kategori === 'semua' ? 'selected' : '' ?>>Semua kategori</option>
                <?php foreach ($kategoriOptions as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $kategori === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Cari</button>
        </form>
    </div>

    <?php if ($laporan): ?>
        <div class="item-grid">
            <?php foreach ($laporan as $r): ?>
                <article class="item-card">
                    <?php if ($r['foto']): ?>
                        <img src="<?= BASE . '/' . e($r['foto']) ?>" alt="Foto <?= e($r['nama_barang']) ?>">
                    <?php endif; ?>
                    <div class="item-body">
                        <span class="chip"><?= e(ucfirst($r['jenis'])) ?> · <?= e($r['kategori']) ?></span>
                        <h3><?= e($r['nama_barang']) ?></h3>
                        <p><?= e($r['lokasi']) ?> · <?= e(tgl($r['tanggal_kejadian'])) ?></p>
                        <p><?= e(short_text($r['deskripsi'], 115)) ?></p>
                        <small>Dilaporkan oleh <?= e($r['pelapor']) ?></small>
                        <?php if ((int)$r['user_id'] !== (int)$u['id']): ?>
                            <p>
                                <a class="btn sm" href="<?= BASE ?>/pengguna/klaim.php?id=<?= (int)$r['id'] ?>">Ajukan klaim</a>
                                <a class="btn sm out" href="<?= BASE ?>/chat.php?laporan_id=<?= (int)$r['id'] ?>">Chat pelapor</a>
                            </p>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="panel empty-state"><h3>Belum Ada Barang Tersedia</h3><p>Belum ada laporan yang cocok dengan pencarian Anda.</p></div>
    <?php endif; ?>
</section>

<?php foot(); ?>
