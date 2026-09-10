<?php
$cart=cart_details($db,$_SESSION['cart']??[],$settings);
$_SESSION['cart_token']??=bin2hex(random_bytes(24));
$paymentData=array_merge($_SESSION['payment']??[],array_intersect_key($old,array_flip(['payment','received','reference','confirmed'])));
$default='Cash'; foreach(['Cash'=>'cash','GCash'=>'gcash','Card'=>'card'] as $label=>$key) if(!empty($settings[$key])) { $default=$label; break; }
$method=query_text('method',(string)($paymentData['payment']??$default));
if(!in_array($method,['Cash','GCash','Card'],true)) $method=$default;
$received=(string)($paymentData['received']??'');
if(query_text('exact')==='1') $received=number_format($cart['total']/100,2,'.','');
$change=max(0,(int)round((float)$received*100)-$cart['total']);
?>
<div class="breadcrumb"><a href="<?= e(url('pos')) ?>">POS / Checkout</a><?= icon('right') ?><span>Payment</span></div>
<?php page_heading('Payment','Review the order details and complete the payment.','<a href="'.e(url('pos')).'" class="button outline-blue">'.icon('back').' Back to POS</a>'); ?>
<div class="payment-grid">
    <section class="panel"><div class="panel-header"><?php panel_title('Order Summary',total($cart['items'],'quantity').' items','cart'); ?></div>
        <div class="table-scroll"><table><thead><tr><th>Item</th><th class="align-center">Qty</th><th class="align-right">Unit Price</th><th class="align-right">Total</th></tr></thead><tbody>
        <?php foreach($cart['items'] as $p): ?><tr><td><strong><?= e($p['name']) ?></strong></td><td class="align-center"><?= $p['quantity'] ?></td><td class="align-right"><?= money($p['price']) ?></td><td class="align-right"><?= money($p['price']*$p['quantity']) ?></td></tr><?php endforeach ?>
        </tbody></table></div><?php totals_table($cart,(float)$settings['tax_rate']); ?><p class="payment-note">Customer: <?= e($_SESSION['customer']??'')?:'Walk-in customer' ?></p>
    </section>
    <section class="panel"><div class="panel-header"><?php panel_title('Payment Method','Select a payment method','card'); ?></div>
        <nav class="payment-methods" aria-label="Payment methods"><?php foreach(['Cash'=>'cash','GCash'=>'gcash','Card'=>'card'] as $label=>$key): ?>
            <?php if(!empty($settings[$key])): ?><a href="<?= e(url('payment',['method'=>$label])) ?>" class="payment-method <?= $method===$label?'selected':'' ?>" data-method="<?= $label ?>" <?= $method===$label?'aria-current="true"':'' ?>><span class="stat-icon"><?= icon($key) ?></span><?= $label ?><span class="radio-circle"></span></a>
            <?php else: ?><span class="payment-method disabled"><span class="stat-icon"><?= icon($key) ?></span><?= $label ?><small>Disabled</small></span><?php endif ?>
        <?php endforeach ?></nav>
        <form method="post" action="<?= e(url('payment')) ?>" id="payment-form">
            <?= csrf_field() ?><input type="hidden" name="payment" value="<?= e($method) ?>"><input type="hidden" name="token" value="<?= e($_SESSION['cart_token']) ?>"><input type="hidden" name="quote" value="<?= e($cart['quote']) ?>">
            <?php if($method==='Cash'): ?>
                <label for="amount-received" class="payment-label">Amount Received</label><div class="money-input"><span><?= e(currency_symbol()) ?></span><input id="amount-received" name="received" type="number" min="0" max="1000000" step="0.01" value="<?= e($received) ?>" placeholder="0.00" required></div>
                <div class="payment-tools"><button class="button small" type="submit" name="action" value="calculate_payment">Calculate Change</button><a class="button small" href="<?= e(url('payment',['method'=>'Cash','exact'=>1])) ?>">Use Exact Amount</a></div>
            <?php else: ?>
                <div class="notice">Complete the <?= $method==='Card'?'payment on your card terminal':'transfer in GCash' ?>, then enter the confirmation reference below.</div>
                <?php field('Payment Reference','reference',$paymentData['reference']??'','text','required maxlength="200"'); ?>
                <label class="remember payment-confirmation"><input type="checkbox" name="confirmed" value="1" required <?= !empty($paymentData['confirmed'])?'checked':'' ?>> I have verified the payment was received.</label>
            <?php endif ?>
            <div class="payment-values"><div class="payment-value"><p>Total Amount</p><strong><?= money($cart['total']) ?></strong></div><div class="payment-value"><p><?= $method==='Cash'?'Change':'Payment' ?></p><strong id="change-value" class="green"><?= $method==='Cash'?money($change):e($method) ?></strong></div></div>
            <?php if($method==='Cash'): ?><p class="payment-note">Use Calculate Change after changing the amount received. Complete Payment verifies the entered amount again.</p><?php endif ?>
            <button class="button primary wide payment-complete" type="submit" name="action" value="complete_payment"><?= icon('checkCircle') ?> Complete Payment</button>
            <a class="button outline-blue wide receipt-preview-link" href="<?= e(url('receipt',['preview'=>1])) ?>"><?= icon('printer') ?> Preview Receipt</a>
        </form>
    </section>
</div>
