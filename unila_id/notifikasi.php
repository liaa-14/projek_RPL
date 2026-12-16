
<?php
require __DIR__ . '/config.php';
$u = need();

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
        go('/notifikasi.php');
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

        go('/notifikasi.php');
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

head('Notifikasi', 'float');
?>

<section class="sec page-section">
    <div class="page-heading">
        <h1>Notifikasi</h1>
        <p class="lead">
            Lihat informasi dan pembaruan aktivitas akun Anda di FindCampus.
        </p>
    </div>

    <div class="notification-summary">
        <div>
            <span class="notification-label">Total Notifikasi</span>
            <strong><?= count($rows) ?></strong>
        </div>
        <div>
            <span class="notification-label">Belum Dibaca</span>
            <strong><?= $unread ?></strong>
        </div>
    </div>

    <?php if ($rows): ?>

        <div class="notification-toolbar">
            <h2>Daftar Notifikasi</h2>

            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="read_all">
                <button class="gray sm" type="submit">
                    Tandai Semua Dibaca
                </button>
            </form>
        </div>

        <div class="wrap page-table">
            <table>
                <thead>
                    <tr>
                        <th>Aktivitas</th>
                        <th>Waktu</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr class="<?= !$row['dibaca_pada'] ? 'notice-unread' : '' ?>">
                            <td>
                                <div class="notice-title">
                                    <?= e($row['judul']) ?>
                                </div>
                                <div class="notice-message">
                                    <?= e($row['pesan']) ?>
                                </div>
                            </td>

                            <td>
                                <?= e(date(
                                    'd/m/Y H:i',
                                    strtotime($row['dibuat_pada'])
                                )) ?>
                            </td>

                            <td>
                                <?php if ($row['dibaca_pada']): ?>
                                    <span class="notice-status read">
                                        Dibaca
                                    </span>
                                <?php else: ?>
                                    <span class="notice-status unread">
                                        Belum dibaca
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if (!$row['dibaca_pada']): ?>
                                    <form method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="read">
                                        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                        <button class="sm" type="submit">
                                            Buka
                                        </button>
                                    </form>
                                <?php elseif ($row['url']): ?>
                                    <a class="btn sm out"
                                       href="<?= e($row['url']) ?>">
                                        Buka
                                    </a>
                                <?php else: ?>
                                    <span class="muted-text">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php else: ?>

        <div class="panel empty-state">
            <h3>Belum Ada Notifikasi</h3>
            <p>
                Notifikasi aktivitas akun Anda akan ditampilkan di sini.
            </p>
        </div>

    <?php endif; ?>
</section>

<?php foot(); ?>
