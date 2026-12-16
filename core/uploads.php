<?php
function private_upload_dir() {
    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $appRoot = realpath(dirname(__DIR__)) ?: dirname(__DIR__);
    if ($documentRoot === false) {
        $documentRoot = $appRoot;
    }
    $directory = dirname($documentRoot) . DIRECTORY_SEPARATOR . 'findcampus-private-' . substr(hash('sha256', $appRoot), 0, 16);
    if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Direktori penyimpanan privat tidak dapat dibuat.');
    }
    return $directory;
}

function simpan_foto($field, &$err, $wajib = false, $private = false, $label = 'Foto barang') {
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) {
        if ($wajib) {
            $err = $label . ' wajib diunggah.';
        }
        return null;
    }
    if (empty($_FILES[$field]['name'])) {
        if ($wajib) {
            $err = $label . ' wajib diunggah.';
        }
        return null;
    }
    $file = $_FILES[$field];
    if (!isset($file['error'], $file['size'], $file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
        $err = $label . ' gagal diunggah atau ukurannya melebihi 5 MB.';
        return null;
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        $err = 'File foto tidak valid.';
        return null;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $image = @getimagesize($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    $extension = $extensions[$mime] ?? null;
    if (!$extension || !$image || !in_array($image['mime'] ?? '', ['image/jpeg', 'image/png'], true) || $image['mime'] !== $mime) {
        $err = $label . ' harus berformat JPG atau PNG.';
        return null;
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    if ($private) {
        try {
            $destination = private_upload_dir() . DIRECTORY_SEPARATOR . $filename;
        } catch (RuntimeException $ex) {
            $err = 'Foto kartu tidak dapat disimpan secara privat.';
            return null;
        }
        $path = 'private/' . $filename;
    } else {
        $path = 'uploads/' . $filename;
        $destination = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $filename;
    }
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        $err = $label . ' tidak berhasil disimpan.';
        return null;
    }
    return $path;
}

function hapus_foto_private($path) {
    if (!is_string($path) || !preg_match('#^private/([a-f0-9]{32}\.(?:jpg|png))$#D', $path, $matches)) {
        return;
    }
    try {
        $file = private_upload_dir() . DIRECTORY_SEPARATOR . $matches[1];
        if (is_file($file) && !@unlink($file)) {
            error_log('FindCampus could not remove an orphaned private identity image.');
        }
    } catch (RuntimeException $ex) {
        error_log('FindCampus could not access the private identity upload directory.');
    }
}
