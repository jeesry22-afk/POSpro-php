<?php
declare(strict_types=1);

// Page names remain stable; template locations can change independently.
return [
    'setup' => ['title' => 'Set Up Your Store', 'view' => 'auth/login.php'],
    'login' => ['title' => 'Sign In', 'view' => 'auth/login.php'],
    'forgot' => ['title' => 'Reset Password', 'view' => 'auth/login.php'],
    'dashboard' => ['title' => 'Dashboard', 'view' => 'dashboard/index.php'],
    'pos' => ['title' => 'POS / Checkout', 'view' => 'checkout/index.php'],
    'payment' => ['title' => 'Payment', 'view' => 'checkout/payment.php'],
    'products' => ['title' => 'Products', 'view' => 'products/index.php'],
    'orders' => ['title' => 'Orders', 'view' => 'orders/index.php'],
    'inventory' => ['title' => 'Inventory', 'view' => 'inventory/index.php'],
    'reports' => ['title' => 'Reports', 'view' => 'reports/index.php'],
    'staff' => ['title' => 'Staff', 'view' => 'staff/index.php'],
    'settings' => ['title' => 'Settings', 'view' => 'settings/index.php'],
    'receipt' => ['title' => 'Receipt', 'view' => 'orders/receipt.php'],
    'export' => ['title' => 'Export', 'view' => null],
];
