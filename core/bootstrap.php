<?php
require_once __DIR__ . '/helpers.php';
require_once dirname(__DIR__) . '/config/database.php';

$appRoot = realpath(dirname(__DIR__)) ?: dirname(__DIR__);
$documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
if ($documentRoot === false) {
    $documentRoot = $appRoot;
}
define('BASE', rtrim(
    str_replace(
        str_replace('\\', '/', $documentRoot),
        '',
        str_replace('\\', '/', $appRoot)
    ),
    '/'
));

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require_once dirname(__DIR__) . '/database/connection.php';
require_once dirname(__DIR__) . '/models/users.php';
require_once dirname(__DIR__) . '/models/reports.php';
require_once __DIR__ . '/uploads.php';
require_once dirname(__DIR__) . '/views/layout.php';
