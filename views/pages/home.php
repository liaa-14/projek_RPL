<?php
head('Beranda', 'float', 'landing'); ?>
<div class="landing-page">
    <section class="landing-hero" aria-labelledby="landing-title">
        <div class="landing-hero-copy">
            <h1 id="landing-title">Nggak Perlu Panik Saat Barang Tertinggal Di Kampus</h1>
            <p>Cek daftar barang temuan, buat laporan kehilangan, dan hubungi penemu barang langsung lewat satu sistem terpadu.</p>
        </div>
    </section>

    <section class="landing-about" id="tentang" aria-labelledby="about-title">
        <div class="landing-about-copy">
            <h2 id="about-title">Mengapa FindCampus Hadir?</h2>
            <p>Informasi barang hilang di lingkungan fakultas sering kali tersebar di berbagai grup pesan dan sulit dilacak. FindCampus hadir sebagai satu pintu resmi untuk mencatat setiap laporan kehilangan maupun temuan secara terstruktur. Dengan sistem verifikasi bukti oleh admin dan fitur chat internal, pemilik dan penemu barang dapat terhubung dengan aman dan tepercaya.</p>
        </div>
    </section>

    <section class="landing-benefits" aria-labelledby="benefits-title">
        <h2 id="benefits-title">Keunggulan<br>FindCampus</h2>
        <div class="benefit-grid">
            <article class="benefit-card benefit-reveal-trigger">
                <span class="benefit-icon" aria-hidden="true">⌕</span>
                <h3>Lapor &amp; Cari Cepat</h3>
                <p>Lapor kehilangan dan cari temuan dengan mudah.</p>
            </article>
            <article class="benefit-card" id="benefit-admin">
                <span class="benefit-icon" aria-hidden="true">✓</span>
                <h3>Admin Terverifikasi</h3>
                <p>Laporan dan klaim diperiksa admin.</p>
            </article>
            <article class="benefit-card" id="benefit-chat">
                <span class="benefit-icon" aria-hidden="true">✉</span>
                <h3>Chat Aman Tanpa Kontak Pribadi</h3>
                <p>Koordinasi tanpa membagikan nomor pribadi.</p>
            </article>
            <article class="benefit-card" id="benefit-notifications">
                <span class="benefit-icon" aria-hidden="true">◷</span>
                <h3>Notifikasi &amp; Riwayat Real-Time</h3>
                <p>Pantau status, klaim, dan pesan.</p>
            </article>
        </div>
    </section>

    <section class="landing-steps" id="cara" aria-labelledby="steps-title">
        <div class="landing-steps-intro">
            <h2 id="steps-title">Bagaimana Cara<br>Memulai?</h2>
            <p>Login menggunakan akun kampus Anda untuk melaporkan barang, mengajukan klaim, dan memantau riwayat secara terpusat.</p>
        </div>
        <div class="step-grid">
            <article class="step-card">
                <span class="step-number">1</span>
                <div>
                    <h3>Masuk ke Akun</h3>
                    <p>Login atau daftar dengan identitas kampus.</p>
                </div>
            </article>
            <article class="step-card">
                <span class="step-number">2</span>
                <div>
                    <h3>Lapor atau Cari Barang</h3>
                    <p>Lapor kehilangan atau cari barang temuan.</p>
                </div>
            </article>
            <article class="step-card">
                <span class="step-number">3</span>
                <div>
                    <h3>Verifikasi &amp; Koordinasi</h3>
                    <p>Verifikasi laporan dan koordinasi lewat chat.</p>
                </div>
            </article>
        </div>
    </section>
</div>
<script src="<?= BASE ?>/assets/landing.js?v=<?= filemtime(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'landing.js') ?>"></script>
<?php foot();
