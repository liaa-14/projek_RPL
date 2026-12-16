<?php
head('Notifikasi', 'float', $isAdmin ? 'admin-notifications' : '');
$isAdmin = $isAdmin ?? false;
if ($isAdmin): ?>
<section class="admin-notification-page">
    <div class="admin-notification-heading">
        <div>
            <h1>Notifikasi Admin</h1>
            <p class="sub">Pembaruan pendaftaran pengguna, laporan barang, dan klaim yang perlu ditinjau.</p>
        </div>
        <?php if ($unread): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="read_all"><button class="admin-notification-read-all" type="submit">Tandai semua dibaca</button></form>
        <?php endif; ?>
    </div>

    <?php if ($rows): ?>
        <div class="admin-notification-list">
            <?php foreach ($rows as $row): ?>
                <form method="post" class="admin-notification-card <?= $row['dibaca_pada'] ? '' : 'is-unread' ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="read">
                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                    <button type="submit">
                        <span class="admin-notification-meta"><?= date('d M Y · H.i', strtotime($row['dibuat_pada'])) ?><?= $row['dibaca_pada'] ? '' : ' · Baru' ?></span>
                        <strong><?= e($row['judul']) ?></strong>
                        <span class="admin-notification-message"><?= nl2br(e($row['pesan'])) ?></span>
                        <span class="admin-notification-open">Buka pemberitahuan →</span>
                    </button>
                </form>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="admin-notification-empty-state">
            <h2>Belum Ada Notifikasi</h2>
            <p>Pembaruan pendaftaran pengguna, laporan, dan klaim akan muncul di sini.</p>
        </div>
    <?php endif; ?>
</section>
<?php else:
$filterTab = input_text($_GET, 'tab', 'klaim');
$filterStatus = input_text($_GET, 'status', 'semua');
?>

<section class="sec page-section" style="padding-top:20px">
    <div class="page-heading" style="margin-bottom:30px">
        <h1 style="font-size:38px;color:#10192d;font-weight:600;margin-bottom:12px;letter-spacing:1px">Notifikasi</h1>
        <p class="lead" style="color:#1e3a8a;font-size:17px;font-weight:700;line-height:1.5;letter-spacing:1px;max-width:680px">
            Pantau Pembaruan Status Laporan, Verifikasi Klaim, Dan Pesan Terbaru Anda.
        </p>
    </div>

    <!-- Top Navigation Filter Card -->
    <div style="background:#0f1b3d;border-radius:16px;padding:24px 32px;margin-bottom:35px;box-shadow:0 6px 20px #0f1b3d33;display:flex;flex-direction:column;gap:20px">
        <!-- Category Tabs -->
        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
            <?php 
            $tabs = ['klaim' => 'Pengajuan Klaim', 'laporan' => 'Pelaporan Barang', 'chat' => 'Pesan Chat'];
            foreach ($tabs as $key => $lbl):
                $active = ($filterTab === $key);
            ?>
                <a href="?tab=<?= $key ?>&status=<?= e($filterStatus) ?>" style="background:<?= $active ? '#fff' : 'transparent' ?>;color:<?= $active ? '#0f1b3d' : '#fff' ?>;border:<?= $active ? '0' : '1px solid rgba(255,255,255,0.2)' ?>;border-radius:12px;padding:12px 28px;font-weight:700;font-size:15px;text-decoration:none;transition:all .2s;box-shadow:<?= $active ? '0 3px 10px #0003' : 'none' ?>"><?= $lbl ?></a>
            <?php endforeach; ?>
        </div>

        <!-- Sub Status Tabs -->
        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;border-top:1px solid rgba(255,255,255,0.1);padding-top:20px">
            <?php 
            $statuses = ['semua' => 'Semua', 'dikirim' => 'Dikirim', 'diterima' => 'Diterima'];
            foreach ($statuses as $stKey => $stLbl):
                $stActive = ($filterStatus === $stKey);
            ?>
                <a href="?tab=<?= e($filterTab) ?>&status=<?= $stKey ?>" style="background:<?= $stActive ? 'rgba(255,255,255,0.15)' : 'transparent' ?>;color:#fff;border:1px solid rgba(255,255,255,0.15);border-radius:10px;padding:8px 20px;font-weight:600;font-size:13px;text-decoration:none"><?= $stLbl ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($rows): ?>
        <div style="display:flex;flex-direction:column;gap:24px">
            <?php foreach ($rows as $row): ?>
                <div style="background:#0f1b3d;color:#fff;border-radius:16px;padding:24px 28px;box-shadow:0 6px 20px #0f1b3d33">
                    <div style="font-size:12px;color:#94a3b8;margin-bottom:6px;font-weight:500"><?= date('H.i', strtotime($row['dibuat_pada'])) ?></div>
                    <h3 style="margin:0 0 16px 0;font-size:20px;font-weight:700;letter-spacing:.5px;color:#fff"><?= e($row['judul']) ?></h3>
                    
                    <div style="background:#17223b;border:1px solid #2a3754;border-radius:12px;padding:18px 20px;color:#e2e8f0;font-size:14px;line-height:1.6">
                        <div style="font-size:11px;color:#94a3b8;text-transform:uppercase;margin-bottom:6px;letter-spacing:.5px">Deskripsi</div>
                        <?= nl2br(e($row['pesan'])) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="panel empty-state" style="margin-top:28px">
            <h3>Belum Ada Notifikasi</h3>
            <p>Notifikasi aktivitas akun Anda akan ditampilkan di sini.</p>
        </div>
    <?php endif; ?>
</section>

<?php endif; ?>
<?php foot(); ?>
