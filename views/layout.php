<?php
function head($judul, $v = 'bar', $pageClass = '') {
    $currentUser = user();
    $isAdmin = $currentUser && $currentUser['role'] === 'admin';
    $GLOBALS['layout'] = $isAdmin ? 'admin' : $v;
    $unread = $currentUser ? unread_notifications() : 0;
    $unreadChat = $currentUser && $currentUser['role'] === 'pengguna' ? unread_chat_messages() : 0;
    $currentPage = basename($_SERVER['SCRIPT_NAME']);
    $assetRoot = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets';
    $baseStylesheetVersion = filemtime($assetRoot . DIRECTORY_SEPARATOR . 'base.css');
    $stylesheetVersion = filemtime($assetRoot . DIRECTORY_SEPARATOR . 'style.css');
    ?>
<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> - FindCampus</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="<?= BASE ?>/assets/base.css?v=<?= $baseStylesheetVersion ?>">
<link rel="stylesheet" href="<?= BASE ?>/assets/style.css?v=<?= $stylesheetVersion ?>">
<?php if (in_array($pageClass, ['landing', 'login', 'register'], true) || ($currentUser && $currentUser['role'] === 'pengguna')): ?>
<style>@view-transition { navigation: auto; }</style>
<?php endif; ?>
</head>
<body class="<?= e(($isAdmin ? 'adm' : (($currentUser && $currentUser['role'] === 'pengguna') || $v === 'float' ? 'pub' : 'inner')) . ($pageClass !== '' ? ' ' . $pageClass : '')) ?>">
<?php if (in_array($pageClass, ['login', 'register'], true)): ?>
<a class="login-brand" href="<?= BASE ?>/index.php"><?= fc() ?></a>
<?php endif; ?>
<?php if ($isAdmin): ?>
<header class="atop"><a class="alogo" href="<?= BASE ?>/admin/index.php"><span class="alogo-mark" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><circle cx="13.5" cy="13.5" r="9" stroke="currentColor" stroke-width="2.2"/><path d="M20 20l7 7M8.5 16h10M10 15.5v-5l3.5-2.5 3.5 2.5v5M12 15.5v-2h3v2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>FindCampus</a><span class="ttl">Panel Admin</span>
<span class="who"><details class="admin-notification-menu"><summary aria-label="Notifikasi admin"><svg width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg><?php if ($unread): ?><span class="admin-notification-count"><?= $unread ?></span><?php endif; ?></summary>
<div class="admin-notification-popover"><?php $adminRecentNotices = recent_notifications(); ?>
<?php if ($adminRecentNotices): ?><div class="admin-notification-recent"><?php foreach ($adminRecentNotices as $notice): ?>
<form method="post" action="<?= BASE ?>/admin/notifikasi.php"><?= csrf_field() ?><input type="hidden" name="action" value="read"><input type="hidden" name="id" value="<?= (int)$notice['id'] ?>"><button type="submit" class="<?= $notice['dibaca_pada'] ? '' : 'unread' ?>"><small><?= date('d M, H.i', strtotime($notice['dibuat_pada'])) ?></small><strong><?= e($notice['judul']) ?></strong></button></form>
<?php endforeach; ?></div><?php else: ?><p class="admin-notification-empty">Belum ada notifikasi.</p><?php endif; ?>
<a class="admin-notification-all" href="<?= BASE ?>/admin/notifikasi.php">Lihat semua notifikasi</a></div></details><span>Admin</span><b class="av2"><?= e(inisial($currentUser['nama'])) ?></b></span></header>
<div class="shell"><aside>
<?php foreach ([['index.php', 'Beranda'], ['verifikasi.php', 'Verifikasi Pengajuan/Klaim'], ['pengguna.php', 'Verifikasi Pengguna'], ['statistik.php', 'Dashboard Statistik'], ['riwayat.php', 'Riwayat Pengajuan'], ['arsip.php', 'Arsip Laporan']] as $menu) {
    echo '<a class="' . ($currentPage === $menu[0] ? 'on' : '') . '" href="' . BASE . '/admin/' . $menu[0] . '">' . $menu[1] . '</a>';
} ?>
<a class="keluar" href="<?= BASE ?>/logout.php">Keluar</a></aside><main>
<?php elseif ($v === 'float' || ($currentUser && !$isAdmin)): ?>
<?php if (!in_array($pageClass, ['login', 'register'], true)): ?>
<div class="fnav"><a class="flogo" href="<?= BASE ?>/pengguna/index.php">FindCampus</a>
<nav>
<?php if ($currentUser): ?>
<a class="<?= $currentPage === 'index.php' && empty($_GET['cari']) ? 'on' : '' ?>" href="<?= BASE ?>/pengguna/index.php">Beranda</a>
<a class="<?= $currentPage === 'form.php' ? 'on' : '' ?>" href="<?= BASE ?>/pengguna/form.php">Lapor Barang</a>
<a class="<?= $currentPage === 'cari.php' ? 'on' : '' ?>" href="<?= BASE ?>/pengguna/cari.php">Cari Barang</a>
<a class="<?= $currentPage === 'riwayat.php' ? 'on' : '' ?>" href="<?= BASE ?>/pengguna/riwayat.php">Riwayat</a>
<?php else: ?><a href="<?= BASE ?>/index.php#tentang">Tentang</a><a href="<?= BASE ?>/index.php#cara">Cara Memulai</a><a href="<?= BASE ?>/index.php#kontak">Bantuan</a><?php endif; ?></nav>
<?php if ($currentUser): ?>
<div style="display:flex;align-items:center;gap:20px">
    <details class="account-menu" style="position:relative">
    <summary class="fprof" style="list-style:none;cursor:pointer;display:flex;align-items:center">
        <span style="position:relative;display:inline-flex;align-items:center;color:#fff">
            <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            <?= $unread ? '<span style="position:absolute;top:-2px;right:-2px;background:#ef4444;color:#fff;font-size:10px;font-weight:700;padding:2px 5px;border-radius:99px">' . (int)$unread . '</span>' : '' ?>
        </span>
    </summary>
    <div class="account-popover" style="width:380px;background:#0f1b3d;color:#fff;padding:22px;border-radius:16px;right:-40px">
        <?php $recentNotices = recent_notifications(); ?>
        <?php if ($recentNotices): ?>
            <div style="display:flex;flex-direction:column;gap:16px">
                <?php foreach ($recentNotices as $n): ?>
                    <a href="<?= BASE ?>/notifikasi.php" style="color:#fff;text-decoration:none;display:block;border-bottom:1px solid rgba(255,255,255,0.1);padding-bottom:12px">
                        <div style="font-size:11px;color:#94a3b8;margin-bottom:3px"><?= date('H.i', strtotime($n['dibuat_pada'])) ?></div>
                        <div style="font-size:14px;font-weight:600;line-height:1.4"><?= e($n['judul']) ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
            <div style="text-align:center;margin-top:18px">
                <a href="<?= BASE ?>/notifikasi.php" style="color:#60a5fa;font-weight:600;font-size:13px;text-decoration:none">Lihat Selengkapnya</a>
            </div>
        <?php else: ?>
            <div style="text-align:center;color:#94a3b8;padding:20px 0">Tidak ada notifikasi baru.</div>
        <?php endif; ?>
    </div>
    </details>

    <a href="<?= BASE ?>/chat.php" style="color:#fff;text-decoration:none;position:relative;display:inline-flex;align-items:center">
        <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        <?= $unreadChat ? '<span style="position:absolute;top:-2px;right:-2px;background:#ef4444;color:#fff;font-size:10px;font-weight:700;padding:2px 5px;border-radius:99px">' . (int)$unreadChat . '</span>' : '' ?>
    </a>

    <details class="account-menu" style="position:relative">
    <summary class="fprof" style="list-style:none;cursor:pointer;display:flex;align-items:center">
        <span style="display:flex;align-items:center;gap:10px;color:#fff;font-weight:600">Profile <b class="av2"><?= e(inisial($currentUser['nama'])) ?></b></span>
    </summary>
    <div style="position:absolute;right:0;top:100%;margin-top:15px;background:#0f1b3d;color:#fff;border-radius:12px;padding:16px;box-shadow:0 10px 30px #0002;min-width:240px;border:1px solid #2a3754;z-index:1000">
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px">
            <b class="av2" style="background:#fff;color:var(--navy)"><?= e(inisial($currentUser['nama'])) ?></b>
            <strong style="font-size:14px"><?= e($currentUser['nama']) ?></strong>
        </div>
        <a href="<?= BASE ?>/logout.php" style="display:block;padding:8px;background:rgba(255,255,255,0.1);color:#fff;text-align:center;border-radius:8px;text-decoration:none;font-weight:600;font-size:13px">Keluar</a>
    </div>
    </details>
</div>
<?php else: ?><a class="fbtn" href="<?= BASE ?>/login.php">Masuk</a><?php endif; ?></div>
<?php endif; ?>
<main class="web">
<?php else: ?>
<header class="btop"><a class="blogo" href="<?= BASE ?>/pengguna/index.php"><?= fc() ?></a>
<nav><a class="<?= $currentPage === 'index.php' ? 'on' : '' ?>" href="<?= BASE ?>/pengguna/index.php">Beranda</a><a class="<?= $currentPage === 'form.php' ? 'on' : '' ?>" href="<?= BASE ?>/pengguna/form.php">Laporkan Barang</a><a class="<?= $currentPage === 'riwayat.php' ? 'on' : '' ?>" href="<?= BASE ?>/pengguna/riwayat.php">Riwayat</a><a href="<?= BASE ?>/notifikasi.php">&#128276; Notifikasi (<?= $unread ?>)</a><a href="<?= BASE ?>/chat.php">Chat (<?= $unreadChat ?>)</a></nav>
<span class="who"><?= e($currentUser['nama'] ?? '') ?> <a class="pill" href="<?= BASE ?>/logout.php">Keluar</a> <b class="av2"><?= e(inisial($currentUser['nama'] ?? 'U')) ?></b></span></header>
<main class="web">
<?php endif;
}

function foot() {
    $layout = $GLOBALS['layout'] ?? '';
    if ($layout === 'admin') {
        echo '</main></div></body></html>';
    } elseif ($layout === 'float') {
        echo '</main><footer id="kontak"><h3>Bantuan &amp; Kontak</h3><p>Mengalami kendala saat masuk, melaporkan barang, atau mengajukan klaim? Hubungi pengelola sistem melalui:</p><small>Email Bantuan: &nbsp; Finditproject25@Gmail.Com</small></footer></body></html>';
    } else {
        echo '</main></body></html>';
    }
}
