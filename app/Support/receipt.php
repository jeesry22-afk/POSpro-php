<?php
declare(strict_types=1);

function load_receipt(PDO $db, array $user, array $settings): ?array {
    if(query_text('test')==='1') {
        if($user['role']!=='Admin') return null;
        return ['id'=>12345,'created_at'=>date('c'),'customer'=>'Test print','cashier_name'=>$user['name'],'status'=>'TEST - NOT A SALE','payment'=>'Cash','subtotal'=>100,'tax'=>8,'total'=>108,'received'=>200,'items'=>[['name'=>'Sample Item','quantity'=>1,'price'=>100]],'test'=>true];
    }
    if(query_text('preview')==='1') {
        if(empty($_SESSION['cart'])) return null;
        return array_merge(cart_details($db,$_SESSION['cart'],$settings),['id'=>0,'created_at'=>date('c'),'customer'=>$_SESSION['customer']??'Walk-in customer','cashier_name'=>$user['name'],'status'=>'Unpaid','preview'=>true]);
    }
    $order=fetch_one($db,'SELECT o.*,u.name AS cashier_name FROM orders o LEFT JOIN users u ON u.id=o.cashier WHERE o.id=?',[(int)query_text('id')]);
    if($order && $user['role']==='Cashier' && (int)$order['cashier']!==(int)$user['id']) return null;
    if($order) $order['items']=fetch_all($db,'SELECT * FROM order_items WHERE order_id=?',[$order['id']]);
    return $order;
}
function barcode(string $value): string {
    $codes=['0'=>'nnnwwnwnn','1'=>'wnnwnnnnw','2'=>'nnwwnnnnw','3'=>'wnwwnnnnn','4'=>'nnnwwnnnw','5'=>'wnnwwnnnn','6'=>'nnwwwnnnn','7'=>'nnnwnnwnw','8'=>'wnnwnnwnn','9'=>'nnwwnnwnn','*'=>'nwnnwnwnn'];
    $x=10; $bars='';
    foreach(str_split('*'.$value.'*') as $c) {
        foreach(str_split($codes[$c]??$codes['0']) as $i=>$stripe) {
            $width=$stripe==='w'?3:1;
            if($i%2===0) $bars.='<rect x="'.$x.'" y="0" width="'.$width.'" height="35"/>';
            $x+=$width;
        }
        $x++;
    }
    return '<svg width="'.($x+10).'" height="35" viewBox="0 0 '.($x+10).' 35" aria-label="Order barcode '.e($value).'">'.$bars.'</svg>';
}
function render_receipt(array $order, array $settings): void { ?>
    <div class="receipt">
        <?php if($settings['show_logo']): ?><img class="receipt-brand-logo" src="assets/images/branding/pospro-logo.png" alt="POSPro — Sell Smarter" width="190" height="76"><?php endif ?>
        <h2><?= e($settings['store_name']) ?></h2><p class="muted"><?= e($settings['address']) ?><br><?= e($settings['phone']) ?></p>
        <div class="receipt-meta"><span><?= !empty($order['preview'])?'ORDER PREVIEW':'Order #'.(int)$order['id'] ?></span><span><?= date_label($order['created_at']) ?></span><span><?= e($order['customer']?:'Walk-in customer') ?></span><span><?= e(date('g:i A',strtotime($order['created_at'])).' '.timezone_label()) ?></span><span>Cashier: <?= e($order['cashier_name']) ?></span><span><?= e($order['status']) ?></span></div>
        <?php if($settings['show_items']): ?><table><thead><tr><th>Item</th><th class="align-center">Qty</th><th class="align-right">Total</th></tr></thead><tbody>
        <?php foreach($order['items'] as $item): ?><tr><td><?= e($item['name']) ?><br><small class="muted"><?= money($item['price']) ?> each</small></td><td class="align-center"><?= (int)$item['quantity'] ?></td><td class="align-right"><?= money($item['price']*$item['quantity']) ?></td></tr><?php endforeach ?>
        </tbody></table><?php endif ?>
        <?php totals_table($order); ?>
        <?php if(empty($order['preview'])): ?>
            <div class="total-row"><span>Payment Method</span><strong><?= e($order['payment']) ?></strong></div>
            <?php if($order['payment']==='Cash'): ?><div class="total-row"><span>Cash Received</span><strong><?= money($order['received']) ?></strong></div><div class="total-row"><span>Change</span><strong><?= money($order['received']-$order['total']) ?></strong></div>
            <?php else: ?><div class="total-row"><span>Reference</span><strong><?= e($order['reference'])?:'—' ?></strong></div><?php endif ?>
        <?php endif ?>
        <?php if($settings['show_thanks']): ?><p class="receipt-thanks"><?= e($settings['receipt_message']) ?></p><?php endif ?>
        <?php if($settings['print_barcode'] && empty($order['preview'])): ?><div class="receipt-barcode"><?= barcode((string)$order['id']) ?>#<?= (int)$order['id'] ?></div><?php endif ?>
        <?php if(!empty($order['preview'])): ?><p class="receipt-thanks">PREVIEW · NOT A PAYMENT RECEIPT</p><?php endif ?>
    </div>
<?php }
