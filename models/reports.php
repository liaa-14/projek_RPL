<?php
function find_latest_public_reports(PDO $database, $limit = 6) {
    $limit = max(1, min(100, (int)$limit));
    $statement = $database->query(
        'SELECT id,jenis,nama_barang,kategori,lokasi,tanggal_kejadian,foto
         FROM laporan_barang
         WHERE status="diterima"
           AND NOT EXISTS (
               SELECT 1 FROM arsip_laporan a
               WHERE a.laporan_id=laporan_barang.id
           )
         ORDER BY dibuat_pada DESC
         LIMIT ' . $limit
    );
    return $statement->fetchAll();
}
