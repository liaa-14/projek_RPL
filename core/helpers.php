<?php
function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function input_text($source, $key, $default = '') {
    $value = $source[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function kategori_barang_options() {
    return [
        'elektronik_gadget' => 'Elektronik dan gadget',
        'dokumen_kartu' => 'Dokumen dan kartu penting',
        'dompet_uang' => 'Dompet dan uang',
        'kunci_aksesori' => 'Kunci dan aksesori',
        'pakaian_tas' => 'Pakaian dan tas',
        'lainnya' => 'Dan lainnya',
    ];
}

function csrf() {
    return $_SESSION['t'] ??= bin2hex(random_bytes(16));
}

function csrf_field() {
    return '<input type="hidden" name="_t" value="' . csrf() . '">';
}

function csrf_check() {
    $token = $_POST['_t'] ?? null;
    if (!is_string($token) || !hash_equals($_SESSION['t'] ?? 'x', $token)) {
        http_response_code(419);
        die('Sesi tidak valid. Muat ulang halaman.');
    }
}

function user() {
    return $_SESSION['u'] ?? null;
}

function go($path) {
    header('Location: ' . BASE . $path);
    exit;
}

function need($role = null) {
    $currentUser = user();
    if (!$currentUser) {
        go('/login.php');
    }
    if ($role && $currentUser['role'] !== $role) {
        http_response_code(403);
        die('Akses ditolak.');
    }
    if ($currentUser['role'] === 'pengguna') {
        $statement = $GLOBALS['pdo']->prepare(
            'SELECT COALESCE((SELECT status FROM verifikasi_pengguna WHERE user_id=?),"menunggu")'
        );
        $statement->execute([$currentUser['id']]);
        if ($statement->fetchColumn() !== 'disetujui') {
            $_SESSION = [];
            session_destroy();
            go('/login.php?status=akses');
        }
    }
    return $currentUser;
}

function notify($userId, $title, $message, $url = null) {
    $statement = $GLOBALS['pdo']->prepare(
        'INSERT INTO notifikasi (user_id,judul,pesan,url) VALUES (?,?,?,?)'
    );
    $statement->execute([(int)$userId, $title, $message, $url]);
}

function notify_admins($title, $message, $url = null) {
    $statement = $GLOBALS['pdo']->query('SELECT id FROM users WHERE role="admin"');
    foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $adminId) {
        notify($adminId, $title, $message, $url);
    }
}

function unread_notifications() {
    if (!user()) {
        return 0;
    }
    $statement = $GLOBALS['pdo']->prepare(
        'SELECT COUNT(*) FROM notifikasi WHERE user_id=? AND dibaca_pada IS NULL'
    );
    $statement->execute([user()['id']]);
    return (int)$statement->fetchColumn();
}

function recent_notifications() {
    if (!user()) {
        return [];
    }
    $statement = $GLOBALS['pdo']->prepare(
        'SELECT id,judul,pesan,url,dibuat_pada,dibaca_pada FROM notifikasi WHERE user_id=? ORDER BY dibuat_pada DESC LIMIT 5'
    );
    $statement->execute([user()['id']]);
    return $statement->fetchAll();
}

function unread_chat_messages() {
    if (!user() || user()['role'] !== 'pengguna') {
        return 0;
    }
    $statement = $GLOBALS['pdo']->prepare(
        'SELECT COUNT(*) FROM pesan_chat m JOIN percakapan c ON c.id=m.percakapan_id
         WHERE (c.user1_id=? OR c.user2_id=?) AND m.pengirim_id<>? AND m.dibaca_pada IS NULL'
    );
    $statement->execute([user()['id'], user()['id'], user()['id']]);
    return (int)$statement->fetchColumn();
}

function short_text($text, $width) {
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($text, 0, $width, '…', 'UTF-8');
    }
    $characters = preg_split('//u', (string)$text, -1, PREG_SPLIT_NO_EMPTY);
    if ($characters === false) {
        return substr((string)$text, 0, $width);
    }
    if (count($characters) <= $width) {
        return (string)$text;
    }
    return implode('', array_slice($characters, 0, max(0, $width - 1))) . '…';
}

function text_length($text) {
    if (function_exists('mb_strlen')) {
        return mb_strlen($text, 'UTF-8');
    }
    $count = preg_match_all('/./us', (string)$text);
    return $count === false ? strlen((string)$text) : $count;
}

function tag($status) {
    $labels = [
        'disetujui' => 'Diterima',
        'diterima' => 'Diterima',
        'menunggu' => 'Menunggu',
        'ditolak' => 'Ditolak',
        'selesai' => 'Selesai',
        'diarsipkan' => 'Diarsipkan',
    ];
    $label = $labels[$status] ?? ucfirst($status);
    return '<span class="tag s-' . e($status) . '">' . e($label) . '</span>';
}

function tgl($date) {
    if (!$date) {
        return '-';
    }
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $timestamp = strtotime($date);
    return date('j', $timestamp) . ' ' . $months[date('n', $timestamp) - 1] . ' ' . date('Y', $timestamp);
}

function inisial($name) {
    $parts = preg_split('/\s+/', trim($name));
    return strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : substr($parts[0], 1, 1)));
}

function fc() {
    return '<span class="fc"><b>F</b>ind<b>C</b>ampus</span>';
}
