<?php
declare(strict_types=1);


function store_snapshot(PDO $db, array $user): array {
    $orders = $user['role']==='Admin' ? fetch_all($db, 'SELECT o.*,u.name AS cashier_name FROM orders o LEFT JOIN users u ON u.id=o.cashier ORDER BY o.created_at DESC,o.id DESC') : [];
    $grouped = [];
    foreach (fetch_all($db, 'SELECT * FROM order_items ORDER BY id') as $item) $grouped[$item['order_id']][] = $item;
    foreach ($orders as &$order) $order['items'] = $grouped[$order['id']] ?? [];
    return [
        'products' => fetch_all($db, 'SELECT * FROM products ORDER BY id'),
        'orders' => $orders,
        'staff' => $user['role'] === 'Admin' ? fetch_all($db, 'SELECT id,name,email,role,active,last_login FROM users ORDER BY id') : [],
        'movements' => fetch_all($db, 'SELECT * FROM movements ORDER BY created_at'),
    ];
}
