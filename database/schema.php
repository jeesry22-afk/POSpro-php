<?php
declare(strict_types=1);
function initialize_database(PDO $db): void {
    $db->exec('CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, email TEXT UNIQUE NOT NULL, password TEXT NOT NULL, role TEXT NOT NULL, active INTEGER DEFAULT 1, last_login TEXT);
      CREATE TABLE IF NOT EXISTS products (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, sku TEXT UNIQUE NOT NULL, category TEXT NOT NULL, price INTEGER NOT NULL, stock INTEGER NOT NULL, reorder_level INTEGER DEFAULT 10, supplier TEXT DEFAULT "", active INTEGER DEFAULT 1, image TEXT DEFAULT "box");
      CREATE TABLE IF NOT EXISTS orders (id INTEGER PRIMARY KEY AUTOINCREMENT, created_at TEXT NOT NULL, customer TEXT NOT NULL, payment TEXT NOT NULL, reference TEXT DEFAULT "", subtotal INTEGER NOT NULL, tax INTEGER NOT NULL, total INTEGER NOT NULL, received INTEGER NOT NULL, status TEXT DEFAULT "Completed", cashier INTEGER, token TEXT UNIQUE);
      CREATE TABLE IF NOT EXISTS order_items (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER REFERENCES orders(id), product_id INTEGER REFERENCES products(id), name TEXT NOT NULL, quantity INTEGER NOT NULL, price INTEGER NOT NULL);
      CREATE TABLE IF NOT EXISTS movements (id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INTEGER REFERENCES products(id), quantity INTEGER NOT NULL, reason TEXT NOT NULL, created_at TEXT NOT NULL);
      CREATE TABLE IF NOT EXISTS settings (id INTEGER PRIMARY KEY CHECK(id=1), value TEXT NOT NULL);
      CREATE TABLE IF NOT EXISTS login_attempts (identity TEXT PRIMARY KEY, attempts INTEGER NOT NULL, started INTEGER NOT NULL);');
    $db->exec('CREATE TABLE IF NOT EXISTS app_meta (key TEXT PRIMARY KEY, value TEXT NOT NULL)');
    // Role migration for installations created before the Admin role was introduced.
    $db->exec("UPDATE users SET role='Admin' WHERE role='Store Manager'");
    $db->prepare('INSERT OR IGNORE INTO app_meta(key,value) VALUES(?,?)')->execute(['data_revision', '1']);
    $db->prepare('INSERT OR IGNORE INTO settings(id,value) VALUES(1,?)')->execute([
        json_encode(default_store_settings(), JSON_THROW_ON_ERROR),
    ]);
}

function default_store_settings(): array {
    return [
        'store_name'=>'', 'email'=>'', 'address'=>'', 'phone'=>'', 'tax_rate'=>0,
        'show_logo'=>true, 'show_items'=>true, 'show_thanks'=>true, 'print_barcode'=>false,
        'cash'=>true, 'card'=>true, 'gcash'=>true,
        'printer'=>'Browser / System Printer', 'paper'=>'80mm',
        'receipt_message'=>'Thank you for shopping with us!',
    ];
}
