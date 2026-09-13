<?php
$isPreview=!empty($receipt['preview']); $isTest=!empty($receipt['test']);
$receiptParams=$isPreview?['preview'=>1]:($isTest?['test'=>1]:['id'=>$receipt['id']]);
if(!empty($paymentSuccess)):
    $change=$receipt['payment']==='Cash' ? max(0,(int)$receipt['received']-(int)$receipt['total']) : 0;
?>
<section class="payment-success" data-print-experience aria-labelledby="payment-success-title">
    <div class="success-catalog" aria-hidden="true">
        <?php foreach(array_slice($snapshot['products'],0,8) as $p): ?><div class="success-product"><?= product_art($p['image']) ?><span><?= e($p['name']) ?></span></div><?php endforeach ?>
    </div>
    <div class="success-workspace">
        <section class="success-summary panel">
            <div class="success-mark"><?= icon('check') ?></div>
            <p class="success-eyebrow">Order completed</p>
            <h1 id="payment-success-title">Payment Successful!</h1>
            <p class="success-invoice">Order #<?= (int)$receipt['id'] ?> · <?= date_time($receipt['created_at']) ?></p>
            <div class="success-amount"><span>Total amount paid</span><strong><?= money($receipt['total']) ?></strong></div>
            <dl class="success-details">
                <div><dt>Payment method</dt><dd><?= e($receipt['payment']) ?></dd></div>
                <?php if($receipt['payment']==='Cash'): ?><div><dt>Amount received</dt><dd><?= money($receipt['received']) ?></dd></div><div><dt>Change due</dt><dd><?= money($change) ?></dd></div><?php else: ?><div><dt>Reference</dt><dd><?= e($receipt['reference']) ?></dd></div><?php endif ?>
                <div><dt>Items sold</dt><dd><?= total($receipt['items'],'quantity') ?></dd></div>
            </dl>
            <div class="success-actions">
                <a class="button" href="<?= e(url('pos')) ?>"><?= icon('plus') ?> New Order</a>
                <a class="button success-print" data-print-receipt href="<?= e(url('receipt',['id'=>$receipt['id'],'print'=>1])) ?>"><?= icon('printer') ?> Print Receipt</a>
            </div>
            <p class="print-fallback">If automatic printing is unavailable, the print-ready receipt will open instead.</p>
        </section>
        <section class="receipt-stage" aria-label="Receipt preview">
            <div class="receipt-stage-header"><div><span>Receipt preview</span><strong><?= e($settings['paper']) ?> paper</strong></div><div class="receipt-motion-controls"><button class="button small" type="button" data-pause-receipt aria-pressed="false"><?= icon('pause') ?><span>Pause</span></button><button class="button small" type="button" data-replay-receipt><?= icon('play') ?> Replay</button></div></div>
            <div class="printer-slot" aria-hidden="true"><span></span></div>
            <div class="receipt-feed paper-<?= e(strtolower($settings['paper'])) ?>" data-receipt-paper><?php render_receipt($receipt,$settings); ?></div>
            <p class="print-status" data-print-status role="status" aria-live="polite">Receipt ready to print.</p>
        </section>
    </div>
</section>
<?php return; endif;
page_heading($isPreview?'Receipt Preview':($isTest?'Test Receipt':'Order #'.$receipt['id']),$isPreview?'Review the order before taking payment.':'View the order details and payment record.','<a class="button" href="'.e(url($isPreview?'payment':'orders')).'">'.icon('back').' '.($isPreview?'Back to Payment':'Back to Orders').'</a>');
?>
<?php if(query_text('refund')==='1' && is_manager() && !$isPreview && !$isTest && $receipt['status']==='Completed'): ?>
<section class="panel editor-panel"><h2>Record a Refund</h2><p class="payment-note">Return the money through the original payment method before recording the refund. POSPro will restore the items to inventory; it does not transfer funds.</p>
    <form method="post" action="<?= e(url('receipt',['id'=>$receipt['id'],'refund'=>1])) ?>"><?= action_field('refund') ?><input type="hidden" name="id" value="<?= (int)$receipt['id'] ?>"><label class="remember payment-confirmation"><input type="checkbox" name="confirmed" value="1" required> I have returned the money and received the items.</label><div class="form-actions"><a class="button" href="<?= e(url('receipt',['id'=>$receipt['id']])) ?>">Cancel</a><button class="button danger" type="submit">Confirm Refund</button></div></form>
</section>
<?php endif ?>
<section class="panel receipt-panel"><?php render_receipt($receipt,$settings); ?>
    <div class="form-actions receipt-actions">
        <?php if(!$isPreview && !$isTest && $receipt['status']==='Completed' && is_manager()): ?><a class="button danger" href="<?= e(url('receipt',['id'=>$receipt['id'],'refund'=>1])) ?>">Record Refund</a><?php endif ?>
        <?php if(!$isPreview): ?><a class="button" href="<?= e(url('pos')) ?>">New Sale</a><?php endif ?>
        <a class="button primary" href="<?= e(url('receipt',array_merge($receiptParams,['print'=>1]))) ?>" target="_blank" rel="noopener"><?= icon('printer') ?> <?= $isPreview?'Print Preview':'Print Receipt' ?></a>
    </div>
</section>
