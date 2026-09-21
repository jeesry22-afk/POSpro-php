<?php
$s=$settings;
if($old) foreach(['show_logo','show_items','show_thanks','print_barcode','cash','card','gcash'] as $key) $s[$key]=!empty($old[$key]);
page_heading('Settings','Manage your store settings and preferences.');
?>
<nav class="tabs" aria-label="Settings sections"><a class="tab" href="#settings-store"><?= icon('store') ?>Store Information</a><a class="tab" href="#settings-receipt"><?= icon('file') ?>Receipt Settings</a><a class="tab" href="#settings-payments"><?= icon('card') ?>Payment Methods</a><a class="tab" href="#settings-printer"><?= icon('printer') ?>Printer Setup</a></nav>
<form method="post" action="<?= e(url('settings')) ?>">
    <?= action_field('settings_save') ?>
    <section class="panel settings-panel" id="settings-store"><div class="panel-header"><?php panel_title('Store Information','Update your store details and branding information.','store'); ?></div><div class="form-grid">
        <?php field('Store Name','store_name',$s['store_name'],'text','required maxlength="200"'); ?>
        <div class="field"><label for="field-address">Store Address</label><textarea name="address" id="field-address"><?= e(old('address',$s['address'])) ?></textarea></div>
        <?php field('Email Address','email',$s['email'],'email'); field('Phone Number','phone',$s['phone'],'tel'); field('Sales Tax (%)','tax_rate',$s['tax_rate'],'number','required min="0" max="100" step="0.01"'); ?>
    </div></section>
    <section class="panel settings-panel" id="settings-receipt"><div class="panel-header"><?php panel_title('Receipt Settings','Customize what shows on your receipts.','file'); ?></div><div class="form-grid">
        <?php toggle('Show store logo on receipt','Display POSPro branding at the top of receipts.','show_logo',(bool)$s['show_logo']); toggle('Show item details','Display item names, quantities, and prices.','show_items',(bool)$s['show_items']); toggle('Show thank you message','Add your message at the bottom of receipts.','show_thanks',(bool)$s['show_thanks']); toggle('Print barcode','Include the order number as a barcode.','print_barcode',(bool)$s['print_barcode']); field('Thank You Message','receipt_message',$s['receipt_message'],'text','required maxlength="500"'); ?>
    </div></section>
    <section class="panel settings-panel" id="settings-payments"><div class="panel-header"><?php panel_title('Payment Methods','Enable and manage accepted payment methods.','card'); ?></div><div class="form-grid">
        <?php toggle('Cash Payments','Accept cash payments at checkout.','cash',(bool)$s['cash']); toggle('GCash Payments','Record transfers confirmed in your GCash account.','gcash',(bool)$s['gcash']); toggle('Card Payments','Record payments approved on your card terminal.','card',(bool)$s['card']); ?>
        <p class="payment-note">Card and GCash payments require an external payment reference. POSPro does not process these payments.</p>
    </div></section>
    <section class="panel settings-panel" id="settings-printer"><div class="panel-header"><?php panel_title('Printer Setup','Configure your receipt print layout.','printer'); ?></div><div class="printer-grid">
        <div class="field"><label for="field-printer">Printer</label><select name="printer" id="field-printer"><option>Browser / System Printer</option></select></div>
        <div class="field"><label for="field-paper">Paper Size</label><select name="paper" id="field-paper"><?php select_options(['80mm','58mm','A4'],old('paper',$s['paper'])); ?></select></div>
        <a class="button outline-blue" href="<?= e(url('receipt',['test'=>1,'print'=>1])) ?>" target="_blank" rel="noopener"><?= icon('printer') ?> Test Print</a>
    </div><p class="payment-note">For automatic printing, set the 80 mm thermal printer as the Windows default and open POSPro with the kiosk-printing launcher. Save changes before testing the layout.</p></section>
    <div class="form-actions"><button class="button primary" type="submit">Save Changes</button></div>
</form>
