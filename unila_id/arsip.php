
<?php
require __DIR__ . '/config.php';

$current = user();
if (!$current) go('/login.php');

$admin = $current['role'] === 'admin';
$u = need($admin ? 'admin' : 'pengguna');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $action = input_text($_POST, 'action');
    $id = (int)($_POST['id'] ?? 0);

    if ($id < 1 || !in_array($action, ['archive','restore'], true)) {
        http_response_code(400);
        die('Permintaan arsip tidak valid.');
    }

    try {
        $pdo->beginTransaction();

        $sql = '
            SELECT user_id,nama_barang,status
            FROM laporan_barang WHERE id=?
        ' . ($admin ? '' : ' AND user_id=?') . ' FOR UPDATE';

        $s = $pdo->prepare($sql);

        if ($admin) {
            $s->execute([$id]);
        } else {
            $s->execute([$id,$u['id']]);
        }

        $report = $s->fetch();

        if (!$report) {
            throw new RuntimeException(
                'Laporan tidak ditemukan atau Anda tidak memiliki akses.'
            );
        }

        $s = $pdo->prepare('
            SELECT 1 FROM arsip_laporan WHERE laporan_id=?
        ');
        $s->execute([$id]);
        $archived = (bool)$s->fetchColumn();

        if ($action === 'archive') {
            if ($archived) {
                throw new RuntimeException('Laporan sudah berada di arsip.');
            }

            if ($report['status'] === 'menunggu') {
                throw new RuntimeException(
                    'Laporan yang masih menunggu verifikasi belum dapat diarsipkan.'
                );
            }

            if ($report['status'] === 'diterima') {
                $s = $pdo->prepare('
                    SELECT user_id FROM klaim
                    WHERE laporan_id=? AND status="menunggu"
                    FOR UPDATE
                ');
                $s->execute([$id]);
                $claimants = $s->fetchAll(PDO::FETCH_COLUMN);

                $pdo->prepare('
                    UPDATE klaim SET status="ditolak"
                    WHERE laporan_id=? AND status="menunggu"
                ')->execute([$id]);

                foreach ($claimants as $claimantId) {
                    notify(
                        (int)$claimantId,
                        'Klaim ditutup',
                        'Laporan "' . $report['nama_barang'] . '" telah diarsipkan.',
                        '/pengguna/riwayat.php'
                    );
                }
            }

            $pdo->prepare('
                INSERT INTO arsip_laporan (laporan_id,archived_by)
                VALUES (?,?)
            ')->execute([$id,$u['id']]);

            if ($admin && (int)$report['user_id'] !== (int)$u['id']) {
                notify(
                    (int)$report['user_id'],
                    'Laporan dipindahkan ke arsip',
                    'Laporan "' . $report['nama_barang'] . '" telah diarsipkan oleh admin.',
                    '/arsip.php'
                );
            }

        } else {
            if (!$archived) {
                throw new RuntimeException(
                    'Laporan ini tidak berada di arsip.'
                );
            }

            $pdo->prepare('
                DELETE FROM arsip_laporan WHERE laporan_id=?
            ')->execute([$id]);
        }

        $pdo->commit();
        go($admin ? '/admin/arsip.php' : '/arsip.php');

    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(500);
        $err = 'Perubahan arsip gagal disimpan.';

    } catch (RuntimeException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $err = $ex->getMessage();
    }
}

$sql = '
    SELECT r.id,r.nama_barang,r.jenis,r.status,
        r.dibuat_pada,u.nama AS pemilik,a.diarsipkan_pada
    FROM arsip_laporan a
    JOIN laporan_barang r ON r.id=a.laporan_id
    JOIN users u ON u.id=r.user_id
';

$params = [];

if (!$admin) {
    $sql .= ' WHERE r.user_id=?';
    $params[] = $u['id'];
}

$sql .= ' ORDER BY a.diarsipkan_pada DESC LIMIT 200';

$s = $pdo->prepare($sql);
$s->execute($params);
$rows = $s->fetchAll();

$eligible = [];

if ($admin) {
    $eligible = $pdo->query('
        SELECT r.id,r.nama_barang,r.jenis,r.status,
            r.dibuat_pada,u.nama AS pemilik
        FROM laporan_barang r
        JOIN users u ON u.id=r.user_id
        WHERE r.status<>"menunggu"
        AND NOT EXISTS (
            SELECT 1 FROM arsip_laporan a
            WHERE a.laporan_id=r.id
        )
        ORDER BY r.dibuat_pada DESC
        LIMIT 200
    ')->fetchAll();
}

head('Arsip', 'float');
?>

<section class="sec page-section">

    <div class="page-heading">
        <h1>Arsip Laporan</h1>
        <p class="lead">
            <?= $admin
                ? 'Kelola laporan yang telah diarsipkan oleh pengguna.'
                : 'Lihat dan kelola laporan milik Anda yang tidak lagi aktif.'
            ?>
        </p>
    </div>

    <?php if (isset($err)): ?>
        <div class="err"><?= e($err) ?></div>
    <?php endif; ?>

    <?php if ($admin): ?>

        <div class="archive-section">
            <div class="chead">
                <h2>Laporan Aktif dan Selesai</h2>
            </div>

            <div class="wrap page-table">
                <table>
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Pemilik</th>
                            <th>Jenis</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($eligible as $row): ?>
                            <tr>
                                <td><?= e($row['nama_barang']) ?></td>
                                <td><?= e($row['pemilik']) ?></td>
                                <td><?= e(ucfirst($row['jenis'])) ?></td>
                                <td><?= tag($row['status']) ?></td>
                                <td><?= e(tgl($row['dibuat_pada'])) ?></td>
                                <td>
                                    <form method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="archive">
                                        <input type="hidden" name="id"
                                               value="<?= (int)$row['id'] ?>">
                                        <button class="gray sm" type="submit">
                                            Arsipkan
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (!$eligible): ?>
                            <tr>
                                <td colspan="6">
                                    Tidak ada laporan aktif yang dapat diarsipkan.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php endif; ?>

    <div class="archive-section">
        <div class="chead">
            <h2>Laporan Diarsipkan</h2>
        </div>

        <div class="wrap page-table">
            <table>
                <thead>
                    <tr>
                        <th>Barang</th>
                        <th>Pemilik</th>
                        <th>Jenis</th>
                        <th>Status Laporan</th>
                        <th>Diarsipkan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= e($row['nama_barang']) ?></td>
                            <td><?= e($row['pemilik']) ?></td>
                            <td><?= e(ucfirst($row['jenis'])) ?></td>
                            <td>
                                <?= tag($row['status']) ?>
                                <span class="muted-text">· Diarsipkan</span>
                            </td>
                            <td><?= e(tgl($row['diarsipkan_pada'])) ?></td>
                            <td>
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="restore">
                                    <input type="hidden" name="id"
                                           value="<?= (int)$row['id'] ?>">
                                    <button class="sm" type="submit">
                                        Kembalikan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (!$rows): ?>
                        <tr>
                            <td colspan="6">
                                Belum ada laporan yang diarsipkan.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</section>

<?php foot(); ?>
