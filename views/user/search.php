<?php
head('Cari Barang', 'float');
?>

<section class="sec page-section item-search-section" style="padding-top:20px">
    <div class="page-heading" style="margin-bottom:30px">
        <h1 style="font-size:38px;color:#10192d;font-weight:600;margin-bottom:12px;letter-spacing:1px">Cari Barang</h1>
        <p class="lead" style="color:#1e3a8a;font-size:17px;font-weight:700;line-height:1.5;letter-spacing:1px;max-width:680px">
            Telusuri Laporan Barang Hilang Dan Temuan Di Lingkungan Kampus Menggunakan Pencarian Dan Filter Kategori.
        </p>
    </div>

    <!-- Search Form Bar -->
    <div style="margin-bottom:35px">
        <label style="display:block;font-size:14px;font-weight:600;margin-bottom:8px;color:var(--ink)">Cari Barang</label>
        <form action="<?= BASE ?>/pengguna/cari.php" method="get" style="display:flex;align-items:center;gap:12px;max-width:520px">
            <input type="hidden" name="jenis" value="<?= e($jenis) ?>">
            <input type="hidden" name="kategori" value="<?= e($kategori) ?>">
            <div style="position:relative;flex:1">
                <span style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#667;display:flex;align-items:center">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                </span>
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Masukkan Kata Kunci Barang" style="width:100%;padding:13px 16px 13px 44px;border-radius:10px;border:1px solid #d9e0f0;background:#fff;font-size:14px;box-shadow:0 2px 6px #0001">
            </div>
            <button type="submit" style="background:#0f1b3d;color:#fff;font-weight:700;padding:13px 32px;border-radius:10px;border:0;cursor:pointer;font-size:15px;box-shadow:0 3px 8px #0f1b3d33">Cari</button>
        </form>
    </div>

    <!-- Filter Dark Banner Bar -->
    <form method="get" id="filter-form" action="<?= BASE ?>/pengguna/cari.php" style="background:#0f1b3d;color:#fff;border-radius:16px;padding:24px 32px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:24px;box-shadow:0 6px 20px #0f1b3d33;margin-bottom:35px">
        <input type="hidden" name="q" value="<?= e($q) ?>">
        <input type="hidden" name="jenis" id="jenis-input" value="<?= e($jenis) ?>">

        <!-- Left: Jenis Laporan options -->
        <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
            <div style="font-size:13px;color:#94a3b8;font-weight:500;margin-right:8px">Jenis Laporan</div>
            <?php 
            $jenisList = ['semua' => 'Semua', 'hilang' => 'Barang Hilang', 'temuan' => 'Barang Temuan'];
            foreach ($jenisList as $val => $lbl):
                $isActive = ($jenis === $val);
            ?>
                <button type="button" onclick="document.getElementById('jenis-input').value='<?= $val ?>';document.getElementById('filter-form').submit()" style="background:<?= $isActive ? '#fff' : 'transparent' ?>;color:<?= $isActive ? '#0f1b3d' : '#fff' ?>;border:<?= $isActive ? '0' : '1px solid rgba(255,255,255,0.2)' ?>;border-radius:12px;padding:10px 22px;font-weight:700;font-size:14px;cursor:pointer;transition:all .2s;box-shadow:<?= $isActive ? '0 3px 10px #0003' : 'none' ?>"><?= $lbl ?></button>
            <?php endforeach; ?>
        </div>

        <!-- Right: Kategori Barang & Atur Ulang -->
        <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap">
            <div>
                <div style="font-size:11px;color:#94a3b8;margin-bottom:6px;letter-spacing:.5px;text-transform:uppercase">Kategori Barang</div>
                <select name="kategori" onchange="this.form.submit()" style="background:#fff;color:#0f1b3d;border:0;border-radius:10px;padding:10px 16px;font-weight:600;font-size:13px;width:190px;cursor:pointer">
                    <option value="semua" <?= $kategori === 'semua' ? 'selected' : '' ?>>Pilih Kategori Barang</option>
                    <?php foreach ($kategoriOptions as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $kategori === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="padding-top:18px">
                <a href="<?= BASE ?>/pengguna/cari.php" style="color:#fff;text-decoration:none;font-size:13px;font-weight:600;display:flex;align-items:center;gap:6px;padding:10px 14px;border-radius:8px;background:rgba(255,255,255,0.08);transition:background .2s">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                    Atur Ulang
                </a>
            </div>
        </div>
    </form>

    <?php if ($laporan): ?>
        <div style="display:flex;flex-direction:column;gap:24px;margin-top:28px">
            <?php foreach ($laporan as $r): ?>
                <div style="background:#0f1b3d;color:#fff;border-radius:16px;padding:24px 28px;box-shadow:0 6px 20px #0f1b3d33;position:relative">
                    <!-- Top header inside card: Name & Date -->
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:10px">
                        <h3 style="margin:0;font-size:21px;font-weight:700;letter-spacing:.5px;color:#ffffff"><?= e($r['nama_barang']) ?></h3>
                        <span style="font-size:13px;color:#cbd5e1;font-weight:500"><?= e(tgl($r['tanggal_kejadian'])) ?></span>
                    </div>

                    <!-- Main grid: Image | Details | Meta Info -->
                    <div style="display:grid;grid-template-columns:150px 1fr auto;gap:28px;align-items:center">
                        <!-- Left: Photo -->
                        <div>
                            <?php if ($r['foto']): ?>
                                <img src="<?= BASE . '/' . e($r['foto']) ?>" alt="Foto <?= e($r['nama_barang']) ?>" style="width:150px;height:130px;object-fit:cover;border-radius:10px;background:#1e293b;border:1px solid #334155;display:block">
                            <?php else: ?>
                                <div style="width:150px;height:130px;border-radius:10px;background:#1e293b;border:1px solid #334155;display:grid;place-items:center;color:#94a3b8;font-size:12px">Tanpa Foto</div>
                            <?php endif; ?>
                        </div>

                        <!-- Center: Details list -->
                        <div style="display:grid;grid-template-columns:90px 1fr;gap:8px 12px;font-size:13px;align-items:baseline">
                            <span style="color:#94a3b8">Kategori</span>
                            <span style="font-weight:500">: <?= e($r['kategori']) ?></span>

                            <span style="color:#94a3b8">Lokasi</span>
                            <span style="font-weight:500">: <?= e($r['lokasi']) ?></span>

                            <span style="color:#94a3b8">Waktu</span>
                            <span style="font-weight:500">: <?= e(tgl($r['tanggal_kejadian'])) ?></span>

                            <span style="color:#94a3b8">Deskripsi</span>
                            <span style="font-weight:500;line-height:1.5">: <?= e($r['deskripsi']) ?></span>
                        </div>

                        <!-- Right: Jenis Laporan & Status Laporan -->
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

                    <!-- Bottom Right Action: Lihat Detail -->
                    <div style="display:flex;justify-content:flex-end;margin-top:16px">
                        <a href="<?= BASE ?>/pengguna/detail.php?id=<?= (int)$r['id'] ?>&amp;from=cari" style="background:#fff;color:#0f1b3d;font-weight:700;font-size:13px;padding:8px 22px;border-radius:8px;text-decoration:none;box-shadow:0 2px 6px #0003;transition:background .2s">Lihat Detail</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="panel empty-state" style="margin-top:28px"><h3>Belum Ada Barang Tersedia</h3><p>Belum ada laporan yang cocok dengan pencarian Anda.</p></div>
    <?php endif; ?>
</section>

<?php foot(); ?>
