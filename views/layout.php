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
<header class="atop"><a class="alogo" href="<?= BASE ?>/admin/index.php"><i></i>FindCampus</a><span class="ttl">Panel Admin</span>
<span class="who"><a href="<?= BASE ?>/notifikasi.php">&#128276; Notifikasi (<?= $unread ?>)</a> Admin <b class="av2"><?= e(inisial($currentUser['nama'])) ?></b></span></header>
<div class="shell"><aside>
<?php foreach ([['index.php', 'Beranda'], ['verifikasi.php', 'Verifikasi Pengajuan/Klaim'], ['pengguna.php', 'Verifikasi Pengguna'], ['statistik.php', 'Dashboard Statistik'], ['riwayat.php', 'Riwayat Pengajuan'], ['arsip.php', 'Arsip Laporan']] as $menu) {
    echo '<a class="' . ($currentPage === $menu[0] ? 'on' : '') . '" href="' . BASE . '/admin/' . $menu[0] . '">' . $menu[1] . '</a>';
} ?>
<a class="keluar" href="<?= BASE ?>/logout.php">Keluar</a></aside><main>
<?php elseif ($v === 'float' || ($currentUser && !$isAdmin)): ?>
<?php if (!in_array($pageClass, ['login', 'register'], true)): ?>
<div class="fnav"><a class="flogo" href="<?= BASE ?>/index.php"><?= fc() ?></a>
<nav>
<?php if ($currentUser): ?>
<a class="<?= $currentPage === 'index.php' && empty($_GET['cari']) ? 'on' : '' ?>" href="<?= BASE ?>/pengguna/index.php">Beranda</a>
<a class="<?= $currentPage === 'form.php' && empty($_GET['cari']) ? 'on' : '' ?>" href="<?= BASE ?>/pengguna/form.php">Lapor Barang</a>
<a class="<?= $currentPage === 'cari.php' ? 'on' : '' ?>" href="<?= BASE ?>/pengguna/cari.php">Cari Barang</a>
<a class="<?= $currentPage === 'riwayat.php' ? 'on' : '' ?>" href="<?= BASE ?>/pengguna/riwayat.php">Riwayat</a>
<a class="<?= $currentPage === 'notifikasi.php' ? 'on' : '' ?>" href="<?= BASE ?>/notifikasi.php">&#128276; Notifikasi<?= $unread ? ' (' . (int)$unread . ')' : '' ?></a>
<a class="<?= $currentPage === 'chat.php' ? 'on' : '' ?>" href="<?= BASE ?>/chat.php">Chat (<?= (int)$unreadChat ?>)</a>
<?php else: ?><a href="<?= BASE ?>/index.php#tentang">Tentang</a><a href="<?= BASE ?>/index.php#cara">Cara Memulai</a><a href="<?= BASE ?>/index.php#kontak">Bantuan &amp; Kontak</a><?php endif; ?></nav>
<?php if ($currentUser): ?>
<details class="account-menu">
<summary class="fprof"><span>Profil Pengguna</span><b class="av2"><?= e(inisial($currentUser['nama'])) ?></b></summary>
<div class="account-popover">
<span class="account-label">Keterangan Akun</span>
<strong><?= e($currentUser['nama']) ?></strong>
<span><?= e($currentUser['email'] ?? '') ?></span>
<span class="account-role">Pengguna FindCampus</span>
<a href="<?= BASE ?>/logout.php">Keluar</a>
</div>
</details>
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
