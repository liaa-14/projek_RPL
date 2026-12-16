<?php head('Detail Barang', 'float'); ?>

<section class="sec page-section item-detail-page">
    <div class="item-detail-layout">
        <div class="item-detail-gallery">
            <?php if ($laporan['foto']): ?>
                <div class="item-detail-photo">
                    <img src="<?= BASE . '/' . e($laporan['foto']) ?>" alt="Foto <?= e($laporan['nama_barang']) ?>">
                </div>
                <div class="item-detail-thumbnails">
                    <img src="<?= BASE . '/' . e($laporan['foto']) ?>" alt="Pratinjau foto <?= e($laporan['nama_barang']) ?>">
                </div>
            <?php else: ?>
                <div class="item-detail-photo item-detail-photo-empty">Foto barang tidak tersedia</div>
            <?php endif; ?>
        </div>

        <div class="item-detail-content">
            <div class="item-detail-heading">
                <div class="item-detail-badges">
                    <span><small>Jenis Laporan</small>Barang <?= e(ucfirst($laporan['jenis'])) ?></span>
                    <span><small>Status Laporan</small><?= e(ucfirst($laporan['status'])) ?></span>
                </div>
                <time datetime="<?= e($laporan['tanggal_kejadian']) ?>"><?= e(tgl($laporan['tanggal_kejadian'])) ?></time>
            </div>

            <h1><?= e($laporan['nama_barang']) ?></h1>

            <dl class="item-detail-facts">
                <dt>Kategori</dt><dd><?= e($laporan['kategori']) ?></dd>
                <dt>Lokasi</dt><dd><?= e($laporan['lokasi']) ?></dd>
                <dt>Waktu</dt><dd><?= e(tgl($laporan['tanggal_kejadian'])) ?></dd>
                <dt>Deskripsi</dt><dd><?= nl2br(e($laporan['deskripsi'])) ?></dd>
            </dl>

            <?php if ($canContact || $canClaim): ?>
                <div class="item-detail-actions">
                    <?php if ($canContact): ?>
                        <a class="item-detail-button" href="<?= BASE ?>/chat.php?laporan_id=<?= (int)$laporan['id'] ?>">Tanya Via Chat</a>
                    <?php endif; ?>
                    <?php if ($canClaim): ?>
                        <a class="item-detail-button item-detail-button-light" href="<?= BASE ?>/pengguna/detail.php?id=<?= (int)$laporan['id'] ?>&amp;from=<?= e($fromPage) ?>&amp;klaim=1">Ajukan Klaim Kepemilikan</a>
                    <?php endif; ?>
                </div>
            <?php elseif ((int)$laporan['klaim_aktif']): ?>
                <p class="item-detail-claim-note">Anda sudah memiliki klaim aktif untuk laporan ini.</p>
            <?php endif; ?>
        </div>
    </div>

    <a class="item-detail-back" href="<?= BASE . $backUrl ?>">Kembali</a>
</section>

<?php if ($modalOpen): ?>
    <div class="claim-modal" role="presentation">
        <a class="claim-modal-backdrop" href="<?= BASE ?>/pengguna/detail.php?id=<?= (int)$laporan['id'] ?>&amp;from=<?= e($fromPage) ?>" aria-label="Tutup pengajuan klaim"></a>
        <section class="claim-modal-card" role="dialog" aria-modal="true" aria-labelledby="claim-modal-title">
            <div class="claim-modal-heading">
                <div>
                    <h2 id="claim-modal-title">Ajukan Klaim Kepemilikan</h2>
                    <p>Lampirkan bukti pendukung agar admin fakultas dapat memverifikasi klaim Anda dengan tepat.</p>
                </div>
                <a href="<?= BASE ?>/pengguna/detail.php?id=<?= (int)$laporan['id'] ?>&amp;from=<?= e($fromPage) ?>" aria-label="Tutup">×</a>
            </div>

            <?php if ($claimError): ?>
                <div class="claim-modal-error"><?= e($claimError) ?></div>
            <?php endif; ?>

            <div class="claim-item-summary">
                <h3><?= e($laporan['nama_barang']) ?></h3>
                <dl>
                    <dt>Kategori</dt><dd><?= e($laporan['kategori']) ?></dd>
                    <dt>Lokasi</dt><dd><?= e($laporan['lokasi']) ?></dd>
                    <dt>Waktu</dt><dd><?= e(tgl($laporan['tanggal_kejadian'])) ?></dd>
                    <dt>Deskripsi</dt><dd><?= e($laporan['deskripsi']) ?></dd>
                </dl>
            </div>

            <form class="claim-modal-form" method="post" enctype="multipart/form-data" action="<?= BASE ?>/pengguna/klaim.php?id=<?= (int)$laporan['id'] ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$laporan['id'] ?>">
                <input type="hidden" name="from" value="detail">
                <input type="hidden" name="return" value="<?= e($fromPage) ?>">

                <label for="claim-reason">Deskripsi Kepemilikan Barang</label>
                <textarea id="claim-reason" name="alasan" rows="4" maxlength="2000" placeholder="Jelaskan ciri khusus barang yang dapat diverifikasi." required><?= e($alasan) ?></textarea>

                <label class="claim-modal-consent">
                    <input type="checkbox" name="persetujuan" value="1" required <?= $agreementAccepted ? 'checked' : '' ?>>
                    <span>Saya menyatakan barang ini benar milik saya dan bukti yang dilampirkan adalah asli.</span>
                </label>

                <label for="claim-proof">Unggah Bukti Kepemilikan Barang</label>
                <input id="claim-proof" type="file" name="bukti" accept=".jpg,.jpeg,.png">
                <small class="claim-modal-hint">Bukti tambahan opsional. Format JPG/PNG, maksimal 5 MB.</small>

                <div class="claim-modal-actions">
                    <a href="<?= BASE ?>/pengguna/detail.php?id=<?= (int)$laporan['id'] ?>&amp;from=<?= e($fromPage) ?>">Batal</a>
                    <button type="submit">Kirim Pengajuan Klaim</button>
                </div>
            </form>
        </section>
    </div>
<?php endif; ?>

<?php foot(); ?>
