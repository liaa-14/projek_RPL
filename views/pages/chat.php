<?php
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
