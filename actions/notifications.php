
<?php
require dirname(__DIR__) . '/config.php';
$u = need();
$isAdmin = $u['role'] === 'admin';
$notificationPath = $isAdmin ? '/admin/notifikasi.php' : '/notifikasi.php';
$isAdminRoute = basename(dirname($_SERVER['SCRIPT_NAME'])) === 'admin';

if ($isAdmin && !$isAdminRoute) {
    go($notificationPath);
}
if ($isAdminRoute && !$isAdmin) {
    http_response_code(403);
    die('Akses ditolak.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = input_text($_POST, 'action');

    if ($action === 'read_all') {
        $s = $pdo->prepare('
            UPDATE notifikasi
            SET dibaca_pada=NOW()
            WHERE user_id=? AND dibaca_pada IS NULL
        ');
        $s->execute([$u['id']]);
        go($notificationPath);
    }

    if ($action === 'read') {
        $id = (int)($_POST['id'] ?? 0);

        $s = $pdo->prepare('
            SELECT url FROM notifikasi
            WHERE id=? AND user_id=?
        ');
        $s->execute([$id,$u['id']]);
        $notice = $s->fetch();

        if (!$notice) {
            http_response_code(404);
            die('Notifikasi tidak ditemukan.');
        }

        $pdo->prepare('
            UPDATE notifikasi
            SET dibaca_pada=COALESCE(dibaca_pada,NOW())
            WHERE id=? AND user_id=?
        ')->execute([$id,$u['id']]);

        $url = $notice['url'];

        if (
            is_string($url) &&
            preg_match('#^/(?!/)[A-Za-z0-9_./?=&%-]*$#D', $url)
        ) {
            go($url);
        }

        go($notificationPath);
    }

    http_response_code(400);
    die('Permintaan notifikasi tidak valid.');
}

$s = $pdo->prepare('
    SELECT id,judul,pesan,url,dibuat_pada,dibaca_pada
    FROM notifikasi
    WHERE user_id=?
    ORDER BY dibuat_pada DESC
    LIMIT 100
');
$s->execute([$u['id']]);
$rows = $s->fetchAll();

$unread = 0;
foreach ($rows as $row) {
    if (!$row['dibaca_pada']) {
        $unread++;
    }
}

require dirname(__DIR__) . '/views/pages/notifications.php';
