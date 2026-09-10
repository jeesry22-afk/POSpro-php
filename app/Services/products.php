<?php
declare(strict_types=1);


function save_product(PDO $db, array $user, array $data): int {
    require_role($user, ['Store Manager']);
    $id = input_int($data['id'] ?? 0);
    $name = input_text($data, 'name');
    $sku = input_text($data, 'sku', 50);
    $category = input_text($data, 'category', 80);
    $price = input_money($data['price'] ?? '');
    $stock = input_int($data['stock'] ?? '');
    $reorder = input_int($data['reorder_level'] ?? '');
    $supplier = input_text($data, 'supplier', 200, false);
    $active = empty($data['active']) ? 0 : 1;
    return transaction($db, function () use ($db, $id, $name, $sku, $category, $price, $stock, $reorder, $supplier, $active, $data) {
        if ($id) {
            $old = fetch_one($db, 'SELECT * FROM products WHERE id=?', [$id]);
            if (!$old) throw new ValidationError('Product not found.');
            if (isset($data['original_stock']) && (int)$old['stock'] !== input_int($data['original_stock'])) throw new ValidationError('Stock changed while you were editing. Reopen the product to review its latest stock.');
            $db->prepare('UPDATE products SET name=?,sku=?,category=?,price=?,stock=?,reorder_level=?,supplier=?,active=? WHERE id=?')->execute([$name,$sku,$category,$price,$stock,$reorder,$supplier,$active,$id]);
            $delta = $stock - (int)$old['stock'];
        } else {
            $db->prepare('INSERT INTO products(name,sku,category,price,stock,reorder_level,supplier,active) VALUES(?,?,?,?,?,?,?,?)')->execute([$name,$sku,$category,$price,$stock,$reorder,$supplier,$active]);
            $id = (int)$db->lastInsertId();
            $delta = $stock;
        }
        if ($delta) $db->prepare('INSERT INTO movements(product_id,quantity,reason,created_at) VALUES(?,?,?,?)')->execute([$id,$delta,'Catalog stock adjustment',date('c')]);
        return $id;
    });
}
