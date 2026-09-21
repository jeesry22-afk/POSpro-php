<?php
declare(strict_types=1);

function handle_post(PDO $db, ?array $user, array $settings): void {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        http_response_code(403);
        exit('Your session has expired. Go back, refresh the page, and try again.');
    }
    $action = input_text($_POST, 'action', 40);
    if ($action === 'setup') { set_up_store($db, $_POST); $account=sign_in($db, $_POST); redirect_to(url(role_home($account['role']))); }
    if ($action === 'login') { $account=sign_in($db, $_POST); redirect_to(url(role_home($account['role']))); }
    if (!$user) redirect_to(url('login'));
    if ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
        setcookie(session_name(), '', ['expires'=>time()-3600,'path'=>'/','httponly'=>true,'samesite'=>'Strict']);
        redirect_to(url('login'));
    }
    if ($action === 'product_save') { save_product($db,$user,$_POST); flash('Product saved.'); redirect_to(url('products')); }
    if ($action === 'stock_adjust') { adjust_stock($db,$user,$_POST); flash('Stock updated.'); redirect_to(url('inventory')); }
    if ($action === 'staff_save') { save_staff($db,$user,$_POST); flash('Staff member saved.'); redirect_to(url('staff')); }
    if ($action === 'settings_save') { save_settings($db,$user,$_POST); flash('Your changes have been saved.'); redirect_to(url('settings')); }
    if ($action === 'refund') { refund_order($db,$user,$_POST); flash('Refund recorded and stock restored.'); redirect_to(url('receipt',['id'=>input_int($_POST['id'],1)])); }
    if (in_array($action, ['cart_add','cart_scan','cart_update','cart_clear','prepare_payment','calculate_payment','complete_payment'], true)) {
        require_role($user, ['Admin','Cashier']);
        $cart = $_SESSION['cart'] ?? [];
        if ($action === 'cart_scan') {
            $code = input_text($_POST, 'product_code', 50);
            $p = fetch_one($db, 'SELECT * FROM products WHERE sku=? COLLATE NOCASE', [$code]);
            if (!$p) throw new ValidationError('No product matches code "' . $code . '". Check the code and try again.');
            $id = (int)$p['id'];
            if (!(int)$p['active']) throw new ValidationError($p['name'] . ' is inactive and cannot be sold.');
            if ((int)$p['stock'] <= ($cart[$id] ?? 0)) throw new ValidationError('There is no more stock available for ' . $p['name'] . '.');
            $cart[$id] = ($cart[$id] ?? 0) + 1;
            flash($p['name'] . ' added to the current order.');
        }
        if ($action === 'cart_add') {
            $id = input_int($_POST['id'] ?? '',1);
            $p = fetch_one($db,'SELECT * FROM products WHERE id=?',[$id]);
            if (!$p || !(int)$p['active'] || (int)$p['stock'] <= ($cart[$id] ?? 0)) throw new ValidationError('There is no more stock available for this product.');
            $cart[$id] = ($cart[$id] ?? 0) + 1;
        }
        if (in_array($action, ['cart_update','prepare_payment'], true)) {
            $quantities = $_POST['quantities'] ?? [];
            if (!is_array($quantities)) throw new ValidationError('Invalid quantities.');
            foreach ($cart as $id => &$quantity) {
                $quantity = input_int($quantities[$id] ?? $quantity, 0, 10000);
            }
            unset($quantity);
            $cart = array_filter($cart, fn($n) => $n > 0);
            cart_details($db,$cart,$settings,true);
            $_SESSION['customer'] = input_text($_POST,'customer',200,false);
        }
        if ($action === 'cart_clear') { $cart = []; $_SESSION['customer'] = ''; }
        if (in_array($action,['cart_add','cart_scan','cart_update','cart_clear'],true)) {
            $_SESSION['cart'] = $cart;
            $_SESSION['cart_token'] = bin2hex(random_bytes(24));
            unset($_SESSION['payment']);
            $anchor = $action === 'cart_scan' ? '#scan-code' : '#current-order';
            redirect_to(url('pos', ['q'=>query_text('q'),'category'=>query_text('category')]) . $anchor);
        }
        if ($action === 'prepare_payment') {
            if (!$cart) throw new ValidationError('Add products to your order first.');
            cart_details($db,$cart,$settings,true);
            if ($cart !== ($_SESSION['cart'] ?? [])) $_SESSION['cart_token'] = bin2hex(random_bytes(24));
            $_SESSION['cart'] = $cart;
            $_SESSION['customer'] = input_text($_POST,'customer',200,false);
            $_SESSION['cart_token'] ??= bin2hex(random_bytes(24));
            redirect_to(url('payment'));
        }
        if ($action === 'calculate_payment') {
            if (!$cart) throw new ValidationError('Add products to your order first.');
            $_SESSION['payment'] = [
                'payment'=>input_text($_POST,'payment'),
                'received'=>input_text($_POST,'received',20,false),
                'reference'=>input_text($_POST,'reference',200,false),
                'confirmed'=>!empty($_POST['confirmed']),
            ];
            redirect_to(url('payment'));
        }
        if ($action === 'complete_payment') {
            $token = input_text($_POST,'token',100);
            $existing = fetch_one($db,'SELECT id,cashier FROM orders WHERE token=?',[$token]);
            if ($existing && (int)$existing['cashier'] === (int)$user['id']) redirect_to(url('receipt',['id'=>$existing['id']]));
            if (!hash_equals($_SESSION['cart_token'] ?? '',$token)) throw new ValidationError('Your order changed. Review it again before payment.');
            $_SESSION['payment'] = array_intersect_key($_POST, array_flip(['payment','received','reference','confirmed']));
            $id = complete_sale($db,$user,$cart,array_merge($_POST,['customer'=>$_SESSION['customer'] ?? '']));
            $_SESSION['cart'] = [];
            unset($_SESSION['cart_token'],$_SESSION['payment'],$_SESSION['customer']);
            $_SESSION['auto_print_order'] = $id;
            flash('Payment complete. The order is saved and stock has been updated.');
            redirect_to(url('receipt',['id'=>$id,'completed'=>1]));
        }
    }
    throw new ValidationError('Unknown action.');
}
