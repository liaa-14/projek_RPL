
<?php
require dirname(__DIR__) . '/config.php';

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

require dirname(__DIR__) . '/views/pages/archive.php';
