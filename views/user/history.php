<?php
head('Riwayat', 'float'); ?>

<section class="sec page-section" style="padding-top:20px">
    <div class="page-heading" style="margin-bottom:30px">
        <h1 style="font-size:38px;color:#10192d;font-weight:600;margin-bottom:12px;letter-spacing:1px">Riwayat Laporan</h1>
        <p class="lead" style="color:#1e3a8a;font-size:17px;font-weight:700;line-height:1.5;letter-spacing:1px;max-width:680px">
            Pantau Status Laporan Barang Dan Pengajuan Klaim Kepemilikan Yang Pernah Anda Buat.
        </p>
    </div>

    <!-- 3 Statistic Cards -->
    <div class="history-dcards">
        <div class="history-dcard">
            <h4>Laporan Saya</h4>
            <div class="dcard-value">
                <span class="n"><?= (int)($historyStats['total_laporan'] ?? 0) ?></span>
                <span class="dcard-unit">Laporan</span>
            </div>
            <p>Total laporan yang Anda buat.</p>
        </div>

        <div class="history-dcard">
            <h4>Klaim Menunggu</h4>
            <div class="dcard-value">
                <span class="n"><?= (int)($historyStats['status_klaim'] ?? 0) ?></span>
                <span class="dcard-unit">Pengajuan</span>
            </div>
            <p>Klaim yang sedang diperiksa admin.</p>
        </div>

        <div class="history-dcard">
            <h4>Klaim Diterima</h4>
            <div class="dcard-value">
                <span class="n"><?= (int)($historyStats['riwayat_selesai'] ?? 0) ?></span>
                <span class="dcard-unit">Diterima</span>
            </div>
            <p>Klaim yang sudah disetujui.</p>
        </div>
    </div>

    <!-- Filter Banner -->
    <form method="get" id="filter-form" style="background:#0f1b3d;color:#fff;border-radius:16px;padding:24px 32px;margin-bottom:35px;box-shadow:0 6px 20px #0f1b3d33">
        <!-- Tab & Kategori row -->
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:24px;margin-bottom:30px">
            <div style="display:flex;align-items:center;gap:16px">
                <div style="font-size:13px;color:#94a3b8;font-weight:500">Jenis Laporan</div>
                <div style="display:flex;gap:8px">
                    <?php foreach (['laporan' => 'Laporan Saya', 'klaim' => 'Klaim Saya'] as $val => $lbl): 
                        $isActive = ($tab === $val);
                    ?>
                        <a href="?tab=<?= $val ?>&status=<?= e($statusFilter) ?>&kategori=<?= e($kategori) ?>" style="background:<?= $isActive ? '#fff' : 'transparent' ?>;color:<?= $isActive ? '#0f1b3d' : '#fff' ?>;border:<?= $isActive ? '0' : '1px solid rgba(255,255,255,0.2)' ?>;border-radius:12px;padding:10px 22px;font-weight:700;font-size:14px;text-decoration:none;transition:all .2s;box-shadow:<?= $isActive ? '0 3px 10px #0003' : 'none' ?>"><?= $lbl ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                <div style="font-size:11px;color:#94a3b8;margin-bottom:6px;letter-spacing:.5px;text-transform:uppercase">Kategori Barang</div>
                <select name="kategori" onchange="this.form.submit()" style="background:#fff;color:#0f1b3d;border:0;border-radius:10px;padding:10px 16px;font-weight:600;font-size:13px;width:190px;cursor:pointer">
                    <option value="semua" <?= $kategori === 'semua' ? 'selected' : '' ?>>Pilih Kategori Barang</option>
                    <?php foreach ($kategoriOptions as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $kategori === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Status row -->
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:24px;border-top:1px solid rgba(255,255,255,0.1);padding-top:24px">
            <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
                <div style="font-size:13px;color:#94a3b8;font-weight:500">Status Laporan</div>
                <?php 
                $statusList = ['semua' => 'Semua', 'hilang' => 'Barang Hilang', 'temuan' => 'Barang Temuan', 'selesai' => 'Selesai'];
                foreach ($statusList as $val => $lbl):
                    $isActive = ($statusFilter === $val);
                ?>
                    <button type="submit" name="status" value="<?= $val ?>" style="background:<?= $isActive ? '#fff' : 'transparent' ?>;color:<?= $isActive ? '#0f1b3d' : '#fff' ?>;border:<?= $isActive ? '0' : '1px solid rgba(255,255,255,0.2)' ?>;border-radius:12px;padding:10px 22px;font-weight:700;font-size:14px;cursor:pointer;transition:all .2s;box-shadow:<?= $isActive ? '0 3px 10px #0003' : 'none' ?>"><?= $lbl ?></button>
                <?php endforeach; ?>
            </div>
            
            <a href="?tab=<?= e($tab) ?>" style="color:#fff;text-decoration:none;font-size:13px;font-weight:600;display:flex;align-items:center;gap:6px;padding:10px 14px;border-radius:8px;background:rgba(255,255,255,0.08);transition:background .2s">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                Atur Ulang
            </a>
        </div>
    </form>

    <?php if ($rows): ?>
        <div style="display:flex;flex-direction:column;gap:24px">
            <?php foreach ($rows as $r): ?>
                <div style="background:#0f1b3d;color:#fff;border-radius:16px;padding:24px 28px;box-shadow:0 6px 20px #0f1b3d33">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:10px">
                        <h3 style="margin:0;font-size:21px;font-weight:700;letter-spacing:.5px"><?= e($r['nama_barang']) ?></h3>
                        <span style="font-size:13px;color:#cbd5e1;font-weight:500"><?= e(tgl($r['dibuat_pada'])) ?></span>
                    </div>

                    <div style="display:grid;grid-template-columns:150px 1fr auto;gap:28px;align-items:center">
                        <div>
                            <?php if ($r['foto']): ?>
                                <img src="<?= BASE . '/' . e($r['foto']) ?>" style="width:150px;height:130px;object-fit:cover;border-radius:10px;background:#1e293b;border:1px solid #334155;display:block">
                            <?php else: ?>
                                <div style="width:150px;height:130px;border-radius:10px;background:#1e293b;border:1px solid #334155;display:grid;place-items:center;color:#94a3b8;font-size:12px">Tanpa Foto</div>
                            <?php endif; ?>
                        </div>

                        <div style="display:grid;grid-template-columns:90px 1fr;gap:8px 12px;font-size:13px;align-items:baseline">
                            <span style="color:#94a3b8">Kategori</span><span style="font-weight:500">: <?= e($r['kategori']) ?></span>
                            <span style="color:#94a3b8">Lokasi</span><span style="font-weight:500">: <?= e($r['lokasi']) ?></span>
                            <span style="color:#94a3b8">Waktu</span><span style="font-weight:500">: <?= e(tgl($r['tanggal_kejadian'])) ?></span>
                            <span style="color:#94a3b8">Deskripsi</span><span style="font-weight:500;line-height:1.5">: <?= e($r['deskripsi']) ?></span>
                        </div>

                        <div style="display:flex;gap:36px;align-self:flex-start;padding-top:4px">
                            <div style="text-align:left">
                                <div style="font-size:11px;color:#94a3b8;margin-bottom:6px;letter-spacing:.5px;text-transform:uppercase">Jenis Laporan</div>
                                <div style="font-size:13px;font-weight:600;color:#fff">Barang <?= e(ucfirst($r['jenis'])) ?></div>
                            </div>
                            <div style="text-align:left">
                                <div style="font-size:11px;color:#94a3b8;margin-bottom:6px;letter-spacing:.5px;text-transform:uppercase">Status Laporan</div>
                                <div style="font-size:13px;font-weight:600;color:#fff"><?= e(ucfirst($r['status'])) === 'Diterima' ? 'Sudah Diklaim' : e(ucfirst($r['status'])) ?></div>
                            </div>
                        </div>
                    </div>

                    <div style="display:flex;justify-content:flex-end;margin-top:16px">
                        <a href="<?= BASE ?>/pengguna/detail.php?id=<?= (int)$r['laporan_id'] ?>&amp;from=riwayat" style="background:#fff;color:#0f1b3d;font-weight:700;font-size:13px;padding:8px 22px;border-radius:8px;text-decoration:none">Lihat Detail</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="panel" style="margin-top:28px"><h3>Data Tidak Ditemukan</h3><p>Anda belum memiliki riwayat <?= $tab === 'laporan' ? 'laporan' : 'klaim' ?> dengan filter tersebut.</p></div>
    <?php endif; ?>
</section>

<?php foot(); ?>