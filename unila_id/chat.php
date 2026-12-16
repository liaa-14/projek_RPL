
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

            $s = $pdo->prepare('
                SELECT user_id,nama_barang,status
                FROM laporan_barang WHERE id=? FOR UPDATE
            ');
            $s->execute([$reportId]);
            $report = $s->fetch();

            $s = $pdo->prepare('
                SELECT 1 FROM arsip_laporan WHERE laporan_id=?
            ');
            $s->execute([$reportId]);

            if (
                !$report ||
                $report['status'] !== 'diterima' ||
                $s->fetchColumn() ||
                (int)$report['user_id'] === (int)$u['id']
            ) {
                throw new RuntimeException(
                    'Percakapan tidak dapat dimulai untuk laporan ini.'
                );
            }

            $first = min((int)$u['id'], (int)$report['user_id']);
            $second = max((int)$u['id'], (int)$report['user_id']);

            $s = $pdo->prepare('
                SELECT id FROM percakapan
                WHERE laporan_id=? AND user1_id=? AND user2_id=?
            ');
            $s->execute([$reportId,$first,$second]);
            $conversationId = $s->fetchColumn();

            if (!$conversationId) {
                $s = $pdo->prepare('
                    INSERT INTO percakapan
                    (laporan_id,user1_id,user2_id)
                    VALUES (?,?,?)
                ');
                $s->execute([$reportId,$first,$second]);
                $conversationId = $pdo->lastInsertId();
            }

            $pdo->commit();
            go('/chat.php?id=' . (int)$conversationId);

        } elseif ($action === 'send') {
            $conversationId = (int)($_POST['id'] ?? 0);
            $message = input_text($_POST, 'pesan');

            if ($message === '' || text_length($message) > 2000) {
                throw new RuntimeException(
                    'Pesan wajib diisi dan maksimal 2000 karakter.'
                );
            }

            $s = $pdo->prepare('
                SELECT user1_id,user2_id,laporan_id
                FROM percakapan
                WHERE id=? AND (user1_id=? OR user2_id=?)
                FOR UPDATE
            ');
            $s->execute([$conversationId,$u['id'],$u['id']]);
            $conversation = $s->fetch();

            if (!$conversation) {
                throw new RuntimeException(
                    'Percakapan tidak ditemukan atau Anda tidak memiliki akses.'
                );
            }

            $recipient = (int)$conversation['user1_id'] === (int)$u['id']
                ? (int)$conversation['user2_id']
                : (int)$conversation['user1_id'];

            $pdo->prepare('
                INSERT INTO pesan_chat (percakapan_id,pengirim_id,isi)
                VALUES (?,?,?)
            ')->execute([$conversationId,$u['id'],$message]);

            notify(
                $recipient,
                'Pesan chat baru',
                $u['nama'] . ' mengirim pesan baru.',
                '/chat.php?id=' . $conversationId
            );

            $pdo->commit();
            go('/chat.php?id=' . $conversationId);

        } else {
            throw new RuntimeException('Permintaan chat tidak valid.');
        }

    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $err = 'Pesan gagal dikirim. Coba lagi.';

    } catch (RuntimeException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $err = $ex->getMessage();
    }
}

$reportContext = null;
$reportId = (int)($_GET['laporan_id'] ?? 0);

if ($reportId > 0) {
    $s = $pdo->prepare('
        SELECT r.id,r.user_id,r.nama_barang,u.nama AS pelapor,r.status
        FROM laporan_barang r
        JOIN users u ON u.id=r.user_id
        WHERE r.id=?
    ');
    $s->execute([$reportId]);
    $reportContext = $s->fetch();

    if (
        !$reportContext ||
        $reportContext['status'] !== 'diterima' ||
        (int)$reportContext['user_id'] === (int)$u['id']
    ) {
        http_response_code(404);
        die('Laporan tidak tersedia untuk percakapan.');
    }

    $s = $pdo->prepare('
        SELECT 1 FROM arsip_laporan WHERE laporan_id=?
    ');
    $s->execute([$reportId]);

    if ($s->fetchColumn()) {
        http_response_code(404);
        die('Laporan tidak tersedia untuk percakapan.');
    }

    $first = min((int)$u['id'], (int)$reportContext['user_id']);
    $second = max((int)$u['id'], (int)$reportContext['user_id']);

    $s = $pdo->prepare('
        SELECT id FROM percakapan
        WHERE laporan_id=? AND user1_id=? AND user2_id=?
    ');
    $s->execute([$reportId,$first,$second]);
    $existingId = $s->fetchColumn();

    if ($existingId) {
        go('/chat.php?id=' . (int)$existingId);
    }
}

$s = $pdo->prepare('
    SELECT c.id,c.dibuat_pada,r.nama_barang,
        other.nama AS nama_lawan,
        (SELECT m.isi FROM pesan_chat m
         WHERE m.percakapan_id=c.id
         ORDER BY m.id DESC LIMIT 1) AS pesan_terakhir,
        (SELECT COUNT(*) FROM pesan_chat m
         WHERE m.percakapan_id=c.id
         AND m.pengirim_id<>?
         AND m.dibaca_pada IS NULL) AS belum_dibaca,
        COALESCE(
            (SELECT MAX(m.dibuat_pada)
             FROM pesan_chat m
             WHERE m.percakapan_id=c.id),
            c.dibuat_pada
        ) AS aktivitas
    FROM percakapan c
    JOIN laporan_barang r ON r.id=c.laporan_id
    JOIN users other
        ON other.id=IF(c.user1_id=?,c.user2_id,c.user1_id)
    WHERE c.user1_id=? OR c.user2_id=?
    ORDER BY aktivitas DESC
    LIMIT 100
');

$s->execute([$u['id'],$u['id'],$u['id'],$u['id']]);
$conversations = $s->fetchAll();

$conversation = null;
$messages = [];
$selectedId = (int)($_GET['id'] ?? 0);

if ($selectedId > 0) {
    $s = $pdo->prepare('
        SELECT c.id,c.laporan_id,c.user1_id,c.user2_id,
            r.nama_barang,
            IF(c.user1_id=?,u2.nama,u1.nama) AS nama_lawan
        FROM percakapan c
        JOIN laporan_barang r ON r.id=c.laporan_id
        JOIN users u1 ON u1.id=c.user1_id
        JOIN users u2 ON u2.id=c.user2_id
        WHERE c.id=? AND (c.user1_id=? OR c.user2_id=?)
    ');

    $s->execute([$u['id'],$selectedId,$u['id'],$u['id']]);
    $conversation = $s->fetch();

    if (!$conversation) {
        http_response_code(404);
        die('Percakapan tidak ditemukan atau Anda tidak memiliki akses.');
    }

    $pdo->prepare('
        UPDATE pesan_chat
        SET dibaca_pada=NOW()
        WHERE percakapan_id=?
        AND pengirim_id<>?
        AND dibaca_pada IS NULL
    ')->execute([$selectedId,$u['id']]);

    $s = $pdo->prepare('
        SELECT m.id,m.pengirim_id,m.isi,m.dibuat_pada,
            u.nama AS pengirim
        FROM pesan_chat m
        JOIN users u ON u.id=m.pengirim_id
        WHERE m.percakapan_id=?
        ORDER BY m.id DESC
        LIMIT 200
    ');

    $s->execute([$selectedId]);
    $messages = array_reverse($s->fetchAll());
}

head('Chat', 'float');
?>

<section class="sec page-section">
    <div class="page-heading">
        <h1>Chat</h1>
        <p class="lead">
            Komunikasikan informasi terkait laporan barang
            dengan pengguna lain melalui FindCampus.
        </p>
    </div>

    <?php if ($err): ?>
        <div class="err"><?= e($err) ?></div>
    <?php endif; ?>

    <?php if ($reportContext): ?>
        <div class="panel chat-context">
            <div>
                <span class="context-label">Mulai Percakapan</span>
                <h3><?= e($reportContext['nama_barang']) ?></h3>
                <p>
                    Hubungi pelapor:
                    <strong><?= e($reportContext['pelapor']) ?></strong>
                </p>
            </div>

            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="start">
                <input type="hidden" name="laporan_id"
                       value="<?= (int)$reportContext['id'] ?>">
                <button type="submit">Mulai Percakapan</button>
            </form>
        </div>
    <?php endif; ?>

    <div class="chat-layout">

        <div class="panel conversation-panel">
            <div class="panel-heading">
                <h2>Daftar Percakapan</h2>
                <p>Pilih percakapan untuk melihat pesan.</p>
            </div>

            <div class="conversation-list">
                <?php foreach ($conversations as $row): ?>
                    <a class="conversation-item <?= $selectedId === (int)$row['id'] ? 'active' : '' ?>"
                       href="<?= BASE ?>/chat.php?id=<?= (int)$row['id'] ?>">

                        <div class="conversation-avatar">
                            <?= e(inisial($row['nama_lawan'])) ?>
                        </div>

                        <div class="conversation-info">
                            <strong><?= e($row['nama_lawan']) ?></strong>
                            <span><?= e($row['nama_barang']) ?></span>
                            <small>
                                <?= e(short_text(
                                    (string)($row['pesan_terakhir'] ?? 'Belum ada pesan'),
                                    65
                                )) ?>
                            </small>
                        </div>

                        <?php if ((int)$row['belum_dibaca'] > 0): ?>
                            <span class="chat-badge">
                                <?= (int)$row['belum_dibaca'] ?>
                            </span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>

                <?php if (!$conversations): ?>
                    <div class="chat-empty">
                        <p>Belum ada percakapan.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel message-panel">
            <?php if ($conversation): ?>

                <div class="message-heading">
                    <div class="conversation-avatar">
                        <?= e(inisial($conversation['nama_lawan'])) ?>
                    </div>
                    <div>
                        <h2><?= e($conversation['nama_lawan']) ?></h2>
                        <p><?= e($conversation['nama_barang']) ?></p>
                    </div>
                </div>

                <div class="message-list">
                    <?php foreach ($messages as $message): ?>
                        <div class="message-row <?= (int)$message['pengirim_id'] === (int)$u['id'] ? 'mine' : 'theirs' ?>">
                            <div class="message-bubble">
                                <strong><?= e($message['pengirim']) ?></strong>
                                <p><?= nl2br(e($message['isi'])) ?></p>
                                <small>
                                    <?= e(date(
                                        'd/m/Y H:i',
                                        strtotime($message['dibuat_pada'])
                                    )) ?>
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <?php if (!$messages): ?>
                        <div class="chat-empty">
                            Belum ada pesan. Mulai percakapan dengan mengirim pesan.
                        </div>
                    <?php endif; ?>
                </div>

                <form method="post" class="message-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="send">
                    <input type="hidden" name="id"
                           value="<?= (int)$conversation['id'] ?>">

                    <label>Pesan (maksimal 2000 karakter)</label>
                    <textarea
                        name="pesan"
                        maxlength="2000"
                        rows="3"
                        placeholder="Tulis pesan Anda..."
                        required
                    ></textarea>

                    <button type="submit">Kirim Pesan</button>
                </form>

            <?php else: ?>

                <div class="chat-placeholder">
                    <div class="empty-icon">✉</div>
                    <h3>Pilih Percakapan</h3>
                    <p>
                        Pilih salah satu percakapan di sebelah kiri
                        untuk mulai melihat dan mengirim pesan.
                    </p>
                </div>

            <?php endif; ?>
        </div>

    </div>
</section>

<?php foot(); ?>
