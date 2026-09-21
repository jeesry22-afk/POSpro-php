<?php
declare(strict_types=1);

$routes = require $config['root'] . '/config/routes.php';
$titles = array_column($routes, 'title');
$titles = array_combine(array_keys($routes), $titles);
$titles['not-found'] = 'Page Not Found';
$titles['forbidden'] = 'Access Restricted';
$page = query_text('page', $user ? role_home($user['role']) : 'login');
$needsSetup = !(int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($needsSetup && $page !== 'setup') redirect_to(url('setup'));
if (!$needsSetup && $page === 'setup' && $_SERVER['REQUEST_METHOD'] !== 'POST') redirect_to(url($user ? role_home($user['role']) : 'login'));

if (!isset($routes[$page])) {
    http_response_code(404);
    $page = 'not-found';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        handle_post($db, $user, $settings);
    } catch (Throwable $error) {
        if ($error instanceof ValidationError) {
            $message = $error->getMessage();
        } elseif ($error instanceof PDOException && str_contains($error->getMessage(), 'UNIQUE constraint')) {
            $message = 'That product code or email is already in use.';
        } else {
            $message = 'The request could not be saved. Please try again.';
        }
        if (!($error instanceof ValidationError)) error_log((string)$error);
        flash($message, 'error');
        $_SESSION['_old'] = array_diff_key($_POST, array_flip(['csrf', 'password', 'password_confirmation', 'token']));
        $params = array_intersect_key($_GET, array_flip(['edit', 'adjust', 'id', 'refund', 'q', 'category', 'status', 'sort', 'period', 'date']));
        redirect_to(url($page, $params));
    }
}

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    http_response_code(405);
    exit('Method not allowed.');
}
if (!$user && !in_array($page, ['login', 'forgot', 'setup'], true)) redirect_to(url('login'));
if ($user && in_array($page, ['login', 'forgot', 'setup'], true)) redirect_to(url(role_home($user['role'])));
if ($user && isset($routes[$page]) && !can_access_page($user,$page)) {
    http_response_code(403);
    $page = 'forbidden';
}
if ($page === 'payment' && empty($_SESSION['cart'])) redirect_to(url('pos'));

$old = $_SESSION['_old'] ?? [];
unset($_SESSION['_old']);
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$snapshot = $user ? store_snapshot($db, $user) : [];
$period = (int)query_text('period', '7');
if (!in_array($period, [0, 1, 7, 30, 365], true)) $period = 7;
if ($page !== 'export' && !in_array($period, [7, 30, 365], true)) $period = 7;
$q = query_text('q');
$category = query_text('category');
$status = query_text('status');
$sort = query_text('sort', 'Catalog Order');

if ($page === 'export') {
    require __DIR__ . '/export.php';
    exit;
}
if ($page === 'receipt') {
    $receipt = load_receipt($db, $user, $settings);
    if (!$receipt) {
        http_response_code(404);
        $page = 'not-found';
    } elseif (query_text('print') === '1') {
        require $config['views'] . '/orders/print.php';
        exit;
    }
}
$paymentSuccess = $page === 'receipt'
    && !empty($receipt)
    && query_text('completed') === '1'
    && empty($receipt['preview'])
    && empty($receipt['test'])
    && ($receipt['status'] ?? '') === 'Completed';
$autoPrintReceipt = $paymentSuccess && (int)($_SESSION['auto_print_order'] ?? 0) === (int)$receipt['id'];
if($autoPrintReceipt) unset($_SESSION['auto_print_order']);

require $config['views'] . '/layouts/document.php';
