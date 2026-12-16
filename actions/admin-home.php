<?php
require dirname(__DIR__) . '/config.php';
need('admin');
$counts = $pdo->query('SELECT
    (SELECT COUNT(*) FROM users WHERE role="pengguna") AS pengguna,
    (SELECT COUNT(*) FROM users u JOIN verifikasi_pengguna v ON v.user_id=u.id WHERE u.role="pengguna" AND v.status="menunggu") AS pengguna_menunggu,
    (SELECT COUNT(*) FROM laporan_barang) AS total_laporan,
    (SELECT COUNT(*) FROM laporan_barang WHERE status="selesai") AS selesai,
    (SELECT COUNT(*) FROM klaim) AS total_klaim,
    (SELECT COUNT(*) FROM klaim WHERE status="diterima") AS klaim_diterima')->fetch();
$periode = $_GET['periode'] ?? '6_bulan';
$periode = in_array($periode, ['6_bulan', '7_hari'], true) ? $periode : '6_bulan';

if ($periode === '7_hari') {
    $laporanHarian = $pdo->query('SELECT DATE(dibuat_pada) AS tanggal,
        SUM(jenis="hilang") AS hilang,SUM(jenis="temuan") AS temuan
        FROM laporan_barang
        WHERE dibuat_pada >= CURDATE() - INTERVAL 6 DAY
        GROUP BY DATE(dibuat_pada)
        ORDER BY tanggal ASC')->fetchAll();
    $dataHarian = [];
    foreach ($laporanHarian as $row) {
        $dataHarian[$row['tanggal']] = $row;
    }

    $namaHari = ['Sun' => 'Min', 'Mon' => 'Sen', 'Tue' => 'Sel', 'Wed' => 'Rab', 'Thu' => 'Kam', 'Fri' => 'Jum', 'Sat' => 'Sab'];
    $bulanan = [];
    for ($i = 6; $i >= 0; $i--) {
        $tanggal = date('Y-m-d', strtotime("-{$i} days"));
        $row = $dataHarian[$tanggal] ?? null;
        $bulanan[] = [
            'label' => $namaHari[date('D', strtotime($tanggal))] . ' ' . date('d', strtotime($tanggal)),
            'hilang' => (int)($row['hilang'] ?? 0),
            'temuan' => (int)($row['temuan'] ?? 0),
        ];
    }
} else {
    $bulanan = array_reverse($pdo->query('SELECT DATE_FORMAT(dibuat_pada,"%m") AS bulan,DATE_FORMAT(dibuat_pada,"%Y") AS tahun,
        SUM(jenis="hilang") AS hilang,SUM(jenis="temuan") AS temuan
        FROM laporan_barang GROUP BY DATE_FORMAT(dibuat_pada,"%Y-%m"),bulan,tahun
        ORDER BY DATE_FORMAT(dibuat_pada,"%Y-%m") DESC LIMIT 6')->fetchAll());
}
$max = max(array_merge([1],array_map('intval',array_column($bulanan,'hilang')),array_map('intval',array_column($bulanan,'temuan'))));
$baru = $pdo->query('SELECT r.id,r.jenis,r.nama_barang,r.status,r.dibuat_pada,u.nama,c.nomor_induk
    FROM laporan_barang r
    JOIN users u ON u.id=r.user_id
    LEFT JOIN civitas c ON c.id=u.civitas_id
    ORDER BY r.dibuat_pada DESC LIMIT 6')->fetchAll();
$namaBulan = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

require dirname(__DIR__) . '/views/admin/home.php';
