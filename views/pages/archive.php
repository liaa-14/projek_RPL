<?php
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
