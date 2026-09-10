<?php
declare(strict_types=1);


function adjust_stock(PDO $db, array $user, array $data): void {
    require_role($user, ['Store Manager','Stock Associate']);
    $id = input_int($data['id'] ?? '', 1);
    $delta = input_int($data['quantity'] ?? '', -1000000);
    $reason = input_text($data, 'reason');
    if (!$delta) throw new ValidationError('Quantity must not be zero.');
    transaction($db, function () use ($db,$id,$delta,$reason) {
        $q = $db->prepare('UPDATE products SET stock=stock+? WHERE id=? AND stock+? BETWEEN 0 AND 1000000');
        $q->execute([$delta,$id,$delta]);
        if (!$q->rowCount()) throw new ValidationError('Stock must stay between 0 and 1,000,000, and the product must exist.');
        $db->prepare('INSERT INTO movements(product_id,quantity,reason,created_at) VALUES(?,?,?,?)')->execute([$id,$delta,$reason,date('c')]);
    });
}
