<?php
$id=(int)query_text('edit','0');
$product=$id?fetch_one($db,'SELECT * FROM products WHERE id=?',[$id]):['name'=>'','sku'=>'','category'=>'Drinkware','price'=>0,'stock'=>0,'active'=>1];
if(!$product) { empty_state('Product not found'); return; }
page_heading($id?'Edit Product':'Add Product','Keep your catalog accurate and ready for checkout.','<a class="button" href="'.e(url('products')).'">'.icon('back').' Back to Products</a>');
?>
<section class="panel editor-panel"><form method="post" action="<?= e(url('products',['edit'=>$id])) ?>" id="product-form">
    <?= action_field('product_save') ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="original_stock" value="<?= e(old('original_stock',$product['stock'])) ?>">
    <div class="form-grid">
        <?php field('Product Name','name',$product['name'],'text','required maxlength="200"'); ?>
        <div class="field barcode-field"><label for="field-sku">Product Code / Barcode</label><input id="field-sku" name="sku" type="text" value="<?= e(old('sku',$product['sku'])) ?>" maxlength="50" autocomplete="off" spellcheck="false" aria-describedby="barcode-help barcode-status"><small id="barcode-help">Scan once to assign the product barcode, or type it manually. Leave blank to generate an in-store code.</small><span id="barcode-status" class="scan-status" role="status" aria-live="polite"></span></div>
        <div class="field"><label for="field-category">Category</label><input id="field-category" name="category" list="categories" value="<?= e(old('category',$product['category'])) ?>" required maxlength="80"><datalist id="categories"><?php select_options($categories,$product['category']); ?></datalist></div>
        <?php field('Price ('.currency_symbol().')','price',number_format($product['price']/100,2,'.',''),'number','required min="0" max="1000000" step="0.01"'); ?>
        <div class="field stock-count-field"><label for="field-stock">Stock Quantity</label><input id="field-stock" name="stock" type="number" value="<?= e(old('stock',$product['stock'])) ?>" required min="0" max="1000000"><button class="button" type="button" id="toggle-stock-scan" aria-pressed="false">Count stock by scanning</button><small>Enter the total directly, or start scan counting and scan each identical item.</small></div>
        <div class="field"><label for="field-active">Status</label><select id="field-active" name="active"><option value="1" <?= old('active',$product['active'])?'selected':'' ?>>Active</option><option value="0" <?= !old('active',$product['active'])?'selected':'' ?>>Inactive</option></select></div>
    </div>
    <div class="form-actions"><a class="button" href="<?= e(url('products')) ?>">Cancel</a><button class="button primary" type="submit"><?= $id?'Save Changes':'Add Product' ?></button></div>
</form></section>
<script src="assets/js/product-stock-scanner.js" nonce="<?= e($pageScriptNonce) ?>" defer></script>
