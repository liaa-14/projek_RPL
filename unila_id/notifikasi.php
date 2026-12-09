<?php
require __DIR__ . '/config.php';
$u = need();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = input_text($_POST, 'action');
    if ($action === 'read_all') {
        $s = $pdo->prepare('UPDATE notifikasi SET dibaca_pada=NOW() WHERE user_id=? AND dibaca_pada IS NULL');
        $s->execute([$u['id']]);
        go('/notifikasi.php');
    }
    if ($action === 'read') {
        $id = (int)($_POST['id'] ?? 0);
        $s = $pdo->prepare('SELECT url FROM notifikasi WHERE id=? AND user_id=?');
        $s->execute([$id,$u['id']]);
        $notice = $s->fetch();
        if (!$notice) {
            http_response_code(404);
            die('Notifikasi tidak ditemukan.');
        }
        $pdo->prepare('UPDATE notifikasi SET dibaca_pada=COALESCE(dibaca_pada,NOW()) WHERE id=? AND user_id=?')
            ->execute([$id,$u['id']]);
        $url = $notice['url'];
        if (is_string($url) && preg_match('#^/(?!/)[A-Za-z0-9_./?=&%-]*$#D', $url)) go($url);
        go('/notifikasi.php');
    }
    http_response_code(400);
    die('Permintaan notifikasi tidak valid.');
}

$s = $pdo->prepare('SELECT id,judul,pesan,url,dibuat_pada,dibaca_pada FROM notifikasi WHERE user_id=? ORDER BY dibuat_pada DESC LIMIT 100');
$s->execute([$u['id']]);
$rows = $s->fetchAll();
head('Notifikasi'); ?>
<h1>Notifikasi</h1><p class="sub">Pembaruan aktivitas akun Anda.</p>
<?php if ($rows): ?><form method="post" style="margin-bottom:16px"><?= csrf_field() ?><input type="hidden" name="action" value="read_all"><button class="gray" type="submit">Tandai semua dibaca</button></form>
<div class="wrap"><table><thead><tr><th>Aktivitas</th><th>Waktu</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr>
<td><b><?= e($row['judul']) ?></b><br><?= e($row['pesan']) ?></td>
<td><?= e(date('d/m/Y H:i', strtotime($row['dibuat_pada']))) ?></td>
<td><?= $row['dibaca_pada'] ? 'Dibaca' : 'Belum dibaca' ?></td>
<td><?php if (!$row['dibaca_pada']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="read"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="sm" type="submit">Buka</button></form><?php elseif ($row['url']): ?><a class="btn sm out" href="<?= e($row['url']) ?>">Buka</a><?php endif; ?></td>
</tr><?php endforeach; ?>
</tbody></table></div>
<?php else: ?><div class="panel"><p>Belum ada notifikasi.</p></div><?php endif; ?>
<?php foot();
