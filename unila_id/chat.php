<?php
require __DIR__ . '/config.php';
$u = need('pengguna');
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = input_text($_POST, 'action');
    try {
        $pdo->beginTransaction();
        if ($action === 'start') {
            $reportId = (int)($_POST['laporan_id'] ?? 0);
            $s = $pdo->prepare('SELECT user_id,nama_barang,status FROM laporan_barang WHERE id=? FOR UPDATE');
            $s->execute([$reportId]);
            $report = $s->fetch();
            $s = $pdo->prepare('SELECT 1 FROM arsip_laporan WHERE laporan_id=?');
            $s->execute([$reportId]);
            if (!$report || $report['status'] !== 'diterima' || $s->fetchColumn() || (int)$report['user_id'] === (int)$u['id']) {
                throw new RuntimeException('Percakapan tidak dapat dimulai untuk laporan ini.');
            }
            $first = min((int)$u['id'], (int)$report['user_id']);
            $second = max((int)$u['id'], (int)$report['user_id']);
            $s = $pdo->prepare('SELECT id FROM percakapan WHERE laporan_id=? AND user1_id=? AND user2_id=?');
            $s->execute([$reportId,$first,$second]);
            $conversationId = $s->fetchColumn();
            if (!$conversationId) {
                $s = $pdo->prepare('INSERT INTO percakapan (laporan_id,user1_id,user2_id) VALUES (?,?,?)');
                $s->execute([$reportId,$first,$second]);
                $conversationId = $pdo->lastInsertId();
            }
            $pdo->commit();
            go('/chat.php?id=' . (int)$conversationId);
        } elseif ($action === 'send') {
            $conversationId = (int)($_POST['id'] ?? 0);
            $message = input_text($_POST, 'pesan');
            if ($message === '' || text_length($message) > 2000) throw new RuntimeException('Pesan wajib diisi dan maksimal 2000 karakter.');
            $s = $pdo->prepare('SELECT user1_id,user2_id,laporan_id FROM percakapan WHERE id=? AND (user1_id=? OR user2_id=?) FOR UPDATE');
            $s->execute([$conversationId,$u['id'],$u['id']]);
            $conversation = $s->fetch();
            if (!$conversation) throw new RuntimeException('Percakapan tidak ditemukan atau Anda tidak memiliki akses.');
            $recipient = (int)$conversation['user1_id'] === (int)$u['id'] ? (int)$conversation['user2_id'] : (int)$conversation['user1_id'];
            $pdo->prepare('INSERT INTO pesan_chat (percakapan_id,pengirim_id,isi) VALUES (?,?,?)')
                ->execute([$conversationId,$u['id'],$message]);
            notify($recipient, 'Pesan chat baru', $u['nama'] . ' mengirim pesan baru.', '/chat.php?id=' . $conversationId);
            $pdo->commit();
            go('/chat.php?id=' . $conversationId);
        } else {
            throw new RuntimeException('Permintaan chat tidak valid.');
        }
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $err = 'Pesan gagal dikirim. Coba lagi.';
    } catch (RuntimeException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $err = $ex->getMessage();
    }
}

$reportContext = null;
$reportId = (int)($_GET['laporan_id'] ?? 0);
if ($reportId > 0) {
    $s = $pdo->prepare('SELECT r.id,r.user_id,r.nama_barang,u.nama AS pelapor,r.status
        FROM laporan_barang r JOIN users u ON u.id=r.user_id WHERE r.id=?');
    $s->execute([$reportId]);
    $reportContext = $s->fetch();
    if (!$reportContext || $reportContext['status'] !== 'diterima' || (int)$reportContext['user_id'] === (int)$u['id']) {
        http_response_code(404);
        die('Laporan tidak tersedia untuk percakapan.');
    }
    $s = $pdo->prepare('SELECT 1 FROM arsip_laporan WHERE laporan_id=?');
    $s->execute([$reportId]);
    if ($s->fetchColumn()) {
        http_response_code(404);
        die('Laporan tidak tersedia untuk percakapan.');
    }
    $first = min((int)$u['id'], (int)$reportContext['user_id']);
    $second = max((int)$u['id'], (int)$reportContext['user_id']);
    $s = $pdo->prepare('SELECT id FROM percakapan WHERE laporan_id=? AND user1_id=? AND user2_id=?');
    $s->execute([$reportId,$first,$second]);
    $existingId = $s->fetchColumn();
    if ($existingId) go('/chat.php?id=' . (int)$existingId);
}

$s = $pdo->prepare('SELECT c.id,c.dibuat_pada,r.nama_barang,
        other.nama AS nama_lawan,
        (SELECT m.isi FROM pesan_chat m WHERE m.percakapan_id=c.id ORDER BY m.id DESC LIMIT 1) AS pesan_terakhir,
        (SELECT COUNT(*) FROM pesan_chat m WHERE m.percakapan_id=c.id AND m.pengirim_id<>? AND m.dibaca_pada IS NULL) AS belum_dibaca,
        COALESCE((SELECT MAX(m.dibuat_pada) FROM pesan_chat m WHERE m.percakapan_id=c.id),c.dibuat_pada) AS aktivitas
    FROM percakapan c JOIN laporan_barang r ON r.id=c.laporan_id
    JOIN users other ON other.id=IF(c.user1_id=?,c.user2_id,c.user1_id)
    WHERE c.user1_id=? OR c.user2_id=? ORDER BY aktivitas DESC LIMIT 100');
$s->execute([$u['id'],$u['id'],$u['id'],$u['id']]);
$conversations = $s->fetchAll();

$conversation = null;
$messages = [];
$selectedId = (int)($_GET['id'] ?? 0);
if ($selectedId > 0) {
    $s = $pdo->prepare('SELECT c.id,c.laporan_id,c.user1_id,c.user2_id,r.nama_barang,
        IF(c.user1_id=?,u2.nama,u1.nama) AS nama_lawan
        FROM percakapan c JOIN laporan_barang r ON r.id=c.laporan_id
        JOIN users u1 ON u1.id=c.user1_id JOIN users u2 ON u2.id=c.user2_id
        WHERE c.id=? AND (c.user1_id=? OR c.user2_id=?)');
    $s->execute([$u['id'],$selectedId,$u['id'],$u['id']]);
    $conversation = $s->fetch();
    if (!$conversation) {
        http_response_code(404);
        die('Percakapan tidak ditemukan atau Anda tidak memiliki akses.');
    }
    $pdo->prepare('UPDATE pesan_chat SET dibaca_pada=NOW() WHERE percakapan_id=? AND pengirim_id<>? AND dibaca_pada IS NULL')
        ->execute([$selectedId,$u['id']]);
    $s = $pdo->prepare('SELECT m.id,m.pengirim_id,m.isi,m.dibuat_pada,u.nama AS pengirim
        FROM pesan_chat m JOIN users u ON u.id=m.pengirim_id
        WHERE m.percakapan_id=? ORDER BY m.id DESC LIMIT 200');
    $s->execute([$selectedId]);
    $messages = array_reverse($s->fetchAll());
}

head('Chat'); ?>
<h1>Chat</h1><p class="sub">Percakapan mengenai laporan barang FindCampus.</p>
<?php if ($err): ?><div class="err"><?= e($err) ?></div><?php endif; ?>
<?php if ($reportContext): ?><div class="panel" style="margin-bottom:20px"><p>Hubungi pelapor <b><?= e($reportContext['pelapor']) ?></b> tentang <b><?= e($reportContext['nama_barang']) ?></b>.</p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="start"><input type="hidden" name="laporan_id" value="<?= (int)$reportContext['id'] ?>"><button type="submit">Mulai percakapan</button></form></div><?php endif; ?>
<div class="split">
<div class="wrap"><table><thead><tr><th>Percakapan</th><th>Laporan</th><th>Aktivitas</th></tr></thead><tbody>
<?php foreach ($conversations as $row): ?><tr><td><a href="<?= BASE ?>/chat.php?id=<?= (int)$row['id'] ?>"><?= e($row['nama_lawan']) ?></a><?php if ((int)$row['belum_dibaca']): ?> <b>(<?= (int)$row['belum_dibaca'] ?> baru)</b><?php endif; ?><small style="display:block;color:#556"><?= e(short_text((string)$row['pesan_terakhir'],70)) ?></small></td><td><?= e($row['nama_barang']) ?></td><td><?= e(date('d/m/Y H:i', strtotime($row['aktivitas']))) ?></td></tr><?php endforeach; if (!$conversations): ?><tr><td colspan="3">Belum ada percakapan.</td></tr><?php endif; ?>
</tbody></table></div>
<section class="panel"><?php if ($conversation): ?><h2><?= e($conversation['nama_lawan']) ?> · <?= e($conversation['nama_barang']) ?></h2>
<div class="wrap" style="margin:14px 0"><table><tbody>
<?php foreach ($messages as $message): ?><tr><td><b><?= e($message['pengirim']) ?></b><small style="display:block;color:#556"><?= e(date('d/m/Y H:i', strtotime($message['dibuat_pada']))) ?></small><p><?= nl2br(e($message['isi'])) ?></p></td></tr><?php endforeach; if (!$messages): ?><tr><td>Belum ada pesan. Mulai percakapan dengan mengirim pesan.</td></tr><?php endif; ?>
</tbody></table></div>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="send"><input type="hidden" name="id" value="<?= (int)$conversation['id'] ?>"><label>Pesan (maksimal 2000 karakter)</label><textarea name="pesan" maxlength="2000" rows="3" required></textarea><br><button type="submit">Kirim pesan</button></form>
<?php else: ?><p>Pilih percakapan untuk melihat dan mengirim pesan.</p><?php endif; ?></section>
</div>
<?php foot();
