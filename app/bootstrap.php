<?php
declare(strict_types=1);

$config = require dirname(__DIR__) . '/config/app.php';
date_default_timezone_set($config['timezone']);
ini_set('display_errors', '0');

foreach ([$config['sessions'], $config['logs'], dirname($config['database'])] as $directory) {
    if (!is_dir($directory)) mkdir($directory, 0700, true);
}
ini_set('log_errors', '1');
ini_set('error_log', $config['logs'] . '/application.log');
session_save_path($config['sessions']);
ini_set('session.gc_maxlifetime', '604800');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Strict',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(24));

require_once $config['root'] . '/database/schema.php';
foreach ([
    'Support/database', 'Support/validation', 'Support/helpers',
    'Support/components', 'Support/charts', 'Support/receipt',
    'Services/auth', 'Services/store', 'Services/products', 'Services/inventory',
    'Services/checkout', 'Services/staff', 'Services/settings', 'Http/actions',
] as $module) {
    require_once __DIR__ . '/' . $module . '.php';
}

$db = new PDO('sqlite:' . $config['database'], null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$db->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000;');
initialize_database($db);
$revision = (string)$db->query("SELECT value FROM app_meta WHERE key='data_revision'")->fetchColumn();
if (($_SESSION['data_revision'] ?? '') !== $revision) {
    unset($_SESSION['cart'], $_SESSION['payment'], $_SESSION['cart_token'], $_SESSION['customer']);
    $_SESSION['data_revision'] = $revision;
}
$user = fetch_one($db, 'SELECT id,name,email,role,active,last_login FROM users WHERE id=? AND active=1', [$_SESSION['user_id'] ?? 0]);
$settings = json_decode((string)$db->query('SELECT value FROM settings WHERE id=1')->fetchColumn(), true, 512, JSON_THROW_ON_ERROR);

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
$scriptPage = query_text('page');
$pageScriptNonce = ($scriptPage === 'pos' && can_sell()) || ($scriptPage === 'payment' && can_sell()) || ($scriptPage === 'receipt' && query_text('completed') === '1' && can_sell()) || ($scriptPage === 'products' && isset($_GET['edit']) && is_manager()) ? base64_encode(random_bytes(24)) : '';
$checkoutScriptNonce = $pageScriptNonce;
$scriptSource = $pageScriptNonce ? "'nonce-" . $pageScriptNonce . "'" : "'none'";
header("Content-Security-Policy: default-src 'self'; script-src $scriptSource; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
