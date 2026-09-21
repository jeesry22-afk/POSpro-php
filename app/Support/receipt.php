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
    <div class="receipt receipt-modern">
        <header class="receipt-header">
            <?php if($settings['show_logo']): ?><img class="receipt-brand-logo" src="assets/images/branding/pospro-logo.png" alt="POSPro — Sell Smarter" width="190" height="76"><?php endif ?>
            <h2><?= e($settings['store_name']) ?></h2>
            <p><?= e(date('d F Y',strtotime($order['created_at']))) ?><br><?= e(date('g:i A',strtotime($order['created_at'])).' '.timezone_label()) ?></p>
        </header>
        <?php if($settings['address'] || $settings['phone'] || $settings['email']): ?><section class="receipt-store" aria-label="Store information">
            <?php if($settings['address']): ?><p><?= nl2br(e($settings['address'])) ?></p><?php endif ?>
            <?php if($settings['phone']): ?><p>Tel. <?= e($settings['phone']) ?></p><?php endif ?>
            <?php if($settings['email']): ?><p><?= e($settings['email']) ?></p><?php endif ?>
        </section><?php endif ?>
        <section class="receipt-cashier" aria-label="Order information">
            <p>Your cashier was <?= e($order['cashier_name']?:'Staff') ?></p>
            <p><?= !empty($order['preview'])?'ORDER PREVIEW':'Order #'.(int)$order['id'] ?> · <?= e($order['customer']?:'Walk-in customer') ?></p>
        </section>
        <?php if($settings['show_items']): ?><table class="receipt-items"><thead><tr><th><span class="sr-only">Quantity and item</span></th><th class="align-right"><span class="sr-only">Amount</span></th></tr></thead><tbody>
        <?php foreach($order['items'] as $item): ?><tr><td><span class="receipt-quantity"><?= (int)$item['quantity'] ?></span> <?= e($item['name']) ?><small><?= money($item['price']) ?> each</small></td><td class="align-right"><?= money($item['price']*$item['quantity']) ?></td></tr><?php endforeach ?>
        </tbody></table><?php endif ?>
        <?php totals_table($order,(float)$settings['tax_rate']); ?>
        <?php if(empty($order['preview'])): ?>
            <section class="receipt-payment" aria-label="Payment information">
                <div class="total-row"><span>Payment method</span><strong><?= e($order['payment']) ?></strong></div>
                <?php if($order['payment']==='Cash'): ?><div class="total-row"><span>Cash received</span><strong><?= money($order['received']) ?></strong></div><div class="total-row"><span>Change</span><strong><?= money(max(0,(int)$order['received']-(int)$order['total'])) ?></strong></div>
                <?php else: ?><div class="total-row"><span>Reference #</span><strong><?= e($order['reference'])?:'—' ?></strong></div><?php endif ?>
                <div class="total-row"><span>Date/time</span><strong><?= e(date('m/d/Y g:i A',strtotime($order['created_at']))) ?></strong></div>
                <div class="total-row"><span>Status</span><strong><?= e(strtoupper($order['status'])) ?></strong></div>
            </section>
        <?php endif ?>
        <?php if($settings['print_barcode'] && empty($order['preview'])): ?><div class="receipt-barcode"><?= barcode((string)$order['id']) ?><span>#<?= (int)$order['id'] ?></span></div><?php endif ?>
        <?php if($settings['show_thanks']): ?><p class="receipt-thanks"><?= e($settings['receipt_message']) ?></p><?php endif ?>
        <?php if(!empty($order['preview'])): ?><p class="receipt-thanks receipt-preview-warning">PREVIEW · NOT A PAYMENT RECEIPT</p><?php endif ?>
    </div>
<?php }
