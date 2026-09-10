<?php
$isPreview=!empty($receipt['preview']); $isTest=!empty($receipt['test']);
$receiptParams=$isPreview?['preview'=>1]:($isTest?['test'=>1]:['id'=>$receipt['id']]);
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
