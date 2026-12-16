
<?php
require dirname(__DIR__) . '/config.php';
need('pengguna');

$err = '';
$kategoriOptions = kategori_barang_options();

$f = [
    'jenis' => 'hilang',
    'nama_barang' => '',
    'kategori' => '',
    'deskripsi' => '',
    'lokasi' => '',
    'tanggal_kejadian' => date('Y-m-d')
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    foreach ($f as $key => $value) {
        $f[$key] = input_text($_POST, $key, $value);
    }

    if (!in_array($f['jenis'], ['hilang', 'temuan'], true)) {
        $err = 'Jenis laporan tidak valid.';
    } elseif (
        !$f['nama_barang'] ||
        !$f['kategori'] ||
        !$f['deskripsi'] ||
        !$f['lokasi'] ||
        !$f['tanggal_kejadian']
    ) {
        $err = 'Lengkapi semua kolom wajib.';
    } elseif (!array_key_exists($f['kategori'], $kategoriOptions)) {
        $err = 'Pilih kategori barang dari daftar.';
    } elseif (
        text_length($f['nama_barang']) > 120 ||
        text_length($f['kategori']) > 80 ||
        text_length($f['deskripsi']) > 2000 ||
        text_length($f['lokasi']) > 180
    ) {
        $err = 'Panjang data melebihi batas yang diizinkan.';
    } else {
        $tanggal = DateTime::createFromFormat(
            '!Y-m-d',
            $f['tanggal_kejadian']
        );

        if (!$tanggal || $tanggal->format('Y-m-d') !== $f['tanggal_kejadian']) {
            $err = 'Tanggal kejadian tidak valid.';
        } elseif ($f['tanggal_kejadian'] > date('Y-m-d')) {
            $err = 'Tanggal kejadian tidak boleh di masa depan.';
        }
    }

    $foto = null;

    if (!$err) {
        $foto = simpan_foto('foto', $err, true);
    }

    if (!$err) {
        try {
            $pdo->beginTransaction();

            $s = $pdo->prepare(
                'INSERT INTO laporan_barang
                (user_id,jenis,nama_barang,kategori,deskripsi,lokasi,tanggal_kejadian,foto)
                VALUES (?,?,?,?,?,?,?,?)'
            );

            $s->execute([
                user()['id'],
                $f['jenis'],
                $f['nama_barang'],
                $kategoriOptions[$f['kategori']],
                $f['deskripsi'],
                $f['lokasi'],
                $f['tanggal_kejadian'],
                $foto
            ]);

            notify_admins(
                'Laporan barang baru',
                $f['nama_barang'] . ' menunggu verifikasi.',
                '/admin/verifikasi.php'
            );

            $pdo->commit();

            go('/pengguna/index.php?pesan=tersimpan');

        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($foto && is_file(__DIR__ . '/../' . $foto)) {
                unlink(__DIR__ . '/../' . $foto);
            }

            $err = 'Laporan gagal disimpan. Periksa data dan coba lagi.';
        }
    }
}

require dirname(__DIR__) . '/views/user/report.php';
