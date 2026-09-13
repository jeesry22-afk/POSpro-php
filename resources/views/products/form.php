<?php
$id=(int)query_text('edit','0');
$product=$id?fetch_one($db,'SELECT * FROM products WHERE id=?',[$id]):['name'=>'','sku'=>'','category'=>'Drinkware','price'=>0,'stock'=>0,'reorder_level'=>10,'supplier'=>'','active'=>1];
if(!$product) { empty_state('Product not found'); return; }
page_heading($id?'Edit Product':'Add Product','Keep your catalog accurate and ready for checkout.','<a class="button" href="'.e(url('products')).'">'.icon('back').' Back to Products</a>');
?>
<section class="panel editor-panel"><form method="post" action="<?= e(url('products',['edit'=>$id])) ?>">
    <?= action_field('product_save') ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="original_stock" value="<?= e(old('original_stock',$product['stock'])) ?>">
    <div class="form-grid">
        <?php field('Product Name','name',$product['name'],'text','required maxlength="200"'); ?>
        <div class="field"><label for="field-sku">Product Code / Barcode</label><input id="field-sku" name="sku" type="text" value="<?= e(old('sku',$product['sku'])) ?>" maxlength="50" autocomplete="off" spellcheck="false"><small>Scan the manufacturer barcode here, type an existing code, or leave blank to generate an in-store code automatically.</small></div>
        <div class="field"><label for="field-category">Category</label><input id="field-category" name="category" list="categories" value="<?= e(old('category',$product['category'])) ?>" required maxlength="80"><datalist id="categories"><?php select_options($categories,$product['category']); ?></datalist></div>
        <?php field('Price ('.currency_symbol().')','price',number_format($product['price']/100,2,'.',''),'number','required min="0" max="1000000" step="0.01"'); field('Stock Quantity','stock',$product['stock'],'number','required min="0" max="1000000"'); field('Reorder Level','reorder_level',$product['reorder_level'],'number','required min="0" max="1000000"'); field('Supplier','supplier',$product['supplier'],'text','maxlength="200"'); ?>
        <div class="field"><label for="field-active">Status</label><select id="field-active" name="active"><option value="1" <?= old('active',$product['active'])?'selected':'' ?>>Active</option><option value="0" <?= !old('active',$product['active'])?'selected':'' ?>>Inactive</option></select></div>
    </div>
    <div class="form-actions"><a class="button" href="<?= e(url('products')) ?>">Cancel</a><button class="button primary" type="submit"><?= $id?'Save Changes':'Add Product' ?></button></div>
</form></section>
