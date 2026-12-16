
<?php
head('Beranda', 'float'); ?>

<?php if (isset($_GET['pesan'])): ?>
<div class="ok">
    Laporan berhasil disimpan dan menunggu verifikasi admin.
</div>
<?php endif; ?>

<section class="hero" style="padding-bottom:30px">
    <h1>Selamat Datang Di FindCampus!</h1>
    <p class="lead">
        Pantau informasi barang hilang dan temuan terbaru di lingkungan Kampus hari ini.
    </p>

    <div style="margin-top:35px">
        <label style="display:block;font-size:14px;font-weight:600;margin-bottom:8px;color:var(--ink)">Cari Barang</label>
        <form action="<?= BASE ?>/pengguna/cari.php" method="get" style="display:flex;align-items:center;gap:12px;max-width:520px">
            <div style="position:relative;flex:1">
                <span style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#667;display:flex;align-items:center">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                </span>
                <input type="search" name="q" placeholder="Masukkan Kata Kunci Barang" style="width:100%;padding:13px 16px 13px 44px;border-radius:10px;border:1px solid #d9e0f0;background:#fff;font-size:14px;box-shadow:0 2px 6px #0001">
            </div>
            <button type="submit" style="background:#0f1b3d;color:#fff;font-weight:700;padding:13px 32px;border-radius:10px;border:0;cursor:pointer;font-size:15px;box-shadow:0 3px 8px #0f1b3d33">Cari</button>
        </form>
    </div>
</section>

<section class="sec activity-summary">
    <h2>Ringkasan Aktivitas</h2>

    <p class="activity-description">
        Pantau Perkembangan Laporan, Pengajuan Klaim,
        Dan Riwayat Barang Anda Secara Cepat.
    </p>

    <div class="dcards">

        <div class="dcard">
            <h4>Laporan Saya</h4>
            <div class="dcard-value">
                <span class="n"><?= (int)$count['laporan'] ?></span>
                <span class="dcard-unit">Laporan</span>
            </div>
            <p>Total laporan yang Anda buat.</p>
        </div>

        <div class="dcard">
            <h4>Klaim Menunggu</h4>
            <div class="dcard-value">
                <span class="n"><?= (int)$count['klaim_menunggu'] ?></span>
                <span class="dcard-unit">Pengajuan</span>
            </div>
            <p>Klaim yang sedang diperiksa admin.</p>
        </div>

        <div class="dcard">
            <h4>Klaim Diterima</h4>
            <div class="dcard-value">
                <span class="n"><?= (int)$count['klaim_diterima'] ?></span>
                <span class="dcard-unit">Diterima</span>
            </div>
            <p>Klaim yang sudah disetujui.</p>
        </div>

    </div>


</section>

<?php foot(); ?>
