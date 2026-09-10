<?php
declare(strict_types=1);


function cart_details(PDO $db, array $cart, array $settings, bool $validate = false): array {
    $items = []; $subtotal = 0;
    foreach ($cart as $id => $quantity) {
        $quantity = input_int($quantity, 1, 10000);
        $p = fetch_one($db, 'SELECT * FROM products WHERE id=?', [(int)$id]);
        if (!$p) throw new ValidationError('An item in the order no longer exists. Clear the order and try again.');
        if ($validate && (!(int)$p['active'] || (int)$p['stock'] < $quantity)) throw new ValidationError($p['name'] . ' is unavailable or has insufficient stock.');
        $p['quantity'] = $quantity;
        $items[] = $p;
        $subtotal += (int)$p['price'] * $quantity;
    }
    $tax = (int)round($subtotal * (float)$settings['tax_rate'] / 100);
    $result = ['items'=>$items, 'subtotal'=>$subtotal, 'tax'=>$tax, 'total'=>$subtotal+$tax];
    $result['quote'] = hash('sha256', json_encode([$cart,array_map(fn($p)=>[(int)$p['id'],(int)$p['price']],$items),$tax]));
    return $result;
}

function complete_sale(PDO $db, array $user, array $cart, array $data): int {
    require_role($user, ['Store Manager','Cashier']);
    $token = input_text($data, 'token', 100);
    return transaction($db, function () use ($db,$user,$cart,$data,$token) {
        $existing = fetch_one($db, 'SELECT id,cashier FROM orders WHERE token=?', [$token]);
        if ($existing) {
            if ((int)$existing['cashier'] !== (int)$user['id']) throw new ValidationError('This payment reference belongs to another checkout.');
            return (int)$existing['id'];
        }
        if (!$cart) throw new ValidationError('Add products to your order first.');
        $settings = json_decode($db->query('SELECT value FROM settings WHERE id=1')->fetchColumn(), true);
        $details = cart_details($db, $cart, $settings, true);
        if (!hash_equals($details['quote'], input_text($data, 'quote', 100))) throw new ValidationError('Prices or tax changed. Review the updated total before completing payment.');
        $payment = input_text($data, 'payment');
        $key = ['Cash'=>'cash','Card'=>'card','GCash'=>'gcash'][$payment] ?? '';
        if (!$key || empty($settings[$key])) throw new ValidationError('That payment method is not enabled.');
        $reference = input_text($data, 'reference', 200, false);
        if ($payment !== 'Cash' && ($reference === '' || empty($data['confirmed']))) throw new ValidationError('Confirm the external payment and enter its reference.');
        $received = $payment === 'Cash' ? input_money($data['received'] ?? '') : $details['total'];
        if ($received < $details['total']) throw new ValidationError('The amount received is less than the order total.');
        $customer = input_text($data, 'customer', 200, false) ?: 'Walk-in customer';
        $db->prepare('INSERT INTO orders(created_at,customer,payment,reference,subtotal,tax,total,received,cashier,token) VALUES(?,?,?,?,?,?,?,?,?,?)')->execute([date('c'),$customer,$payment,$reference,$details['subtotal'],$details['tax'],$details['total'],$received,$user['id'],$token]);
        $id = (int)$db->lastInsertId();
        foreach ($details['items'] as $p) {
            $db->prepare('INSERT INTO order_items(order_id,product_id,name,quantity,price) VALUES(?,?,?,?,?)')->execute([$id,$p['id'],$p['name'],$p['quantity'],$p['price']]);
            $db->prepare('UPDATE products SET stock=stock-? WHERE id=?')->execute([$p['quantity'],$p['id']]);
            $db->prepare('INSERT INTO movements(product_id,quantity,reason,created_at) VALUES(?,?,?,?)')->execute([$p['id'],-$p['quantity'],'Sale #'.$id,date('c')]);
        }
        return $id;
    });
}

function refund_order(PDO $db, array $user, array $data): void {
    require_role($user, ['Store Manager']);
    $id = input_int($data['id'] ?? '', 1);
    if (empty($data['confirmed'])) throw new ValidationError('Confirm that you returned the money and received the items.');
    transaction($db, function () use ($db,$id) {
        $q = $db->prepare('UPDATE orders SET status="Refunded" WHERE id=? AND status="Completed"');
        $q->execute([$id]);
        if (!$q->rowCount()) throw new ValidationError('This order cannot be refunded again.');
        foreach (fetch_all($db, 'SELECT * FROM order_items WHERE order_id=?', [$id]) as $item) {
            $db->prepare('UPDATE products SET stock=stock+? WHERE id=?')->execute([$item['quantity'],$item['product_id']]);
            $db->prepare('INSERT INTO movements(product_id,quantity,reason,created_at) VALUES(?,?,?,?)')->execute([$item['product_id'],$item['quantity'],'Refund #'.$id,date('c')]);
        }
    });
}
