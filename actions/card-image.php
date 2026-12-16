<?php
require dirname(__DIR__) . '/config.php';
need('admin');

$id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare('SELECT file_scan FROM kartu_identitas WHERE id=?');
$s->execute([$id]);
$storedPath = $s->fetchColumn();
if (!is_string($storedPath) || !preg_match('#^private/([a-f0-9]{32}\.(?:jpg|png))$#D', $storedPath, $matches)) {
    http_response_code(404);
    die('Foto kartu tidak ditemukan.');
}

$file = private_upload_dir() . DIRECTORY_SEPARATOR . $matches[1];
if (!is_file($file)) {
    http_response_code(404);
    die('Foto kartu tidak ditemukan.');
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);
$image = @getimagesize($file);
if (!in_array($mime, ['image/jpeg','image/png'], true) || !$image || ($image['mime'] ?? '') !== $mime) {
    http_response_code(404);
    die('Foto kartu tidak valid.');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($file));
header('Content-Disposition: inline; filename="kartu-identitas.' . ($mime === 'image/png' ? 'png' : 'jpg') . '"');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
readfile($file);
