<?php
$products=array_values(array_filter($snapshot['products'],fn($p)=>(int)$p['active'] && matches($p['name'].' '.$p['sku'],$q) && (!$category||$p['category']===$category)));
$categories=array_unique(array_column($snapshot['products'],'category'));
$cart=cart_details($db,$_SESSION['cart']??[],$settings);
page_heading('POS / Checkout','A good day starts with a great checkout.','<span class="button">'.icon('store').' '.e($settings['store_name'] ?: 'Your Store').'</span>');
if(!can_sell()): ?><div class="notice">Your role can browse the catalog. A cashier or store manager can complete sales.</div><?php endif ?>
<div class="pos-grid">
    <section class="pos-catalog">
        <?php if(can_sell()): ?><form method="post" class="scanner-entry" action="<?= e(url('pos',['q'=>$q,'category'=>$category])) ?>" id="scan-code">
            <?= action_field('cart_scan') ?>
            <label for="product-code">Scan or enter product code</label>
            <div class="pos-search"><div class="search-wrap"><?= icon('tag') ?><input id="product-code" name="product_code" type="text" maxlength="50" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="Scan barcode or type product code" aria-describedby="scanner-help" autofocus required></div><button class="button primary" type="submit">Add to Order</button></div>
            <small id="scanner-help">Keep this field selected, scan the item, and it will be added when the scanner sends Enter.</small>
        </form><?php endif ?>
        <form method="get" class="pos-search catalog-search"><input type="hidden" name="page" value="pos"><input type="hidden" name="category" value="<?= e($category) ?>"><div class="search-wrap"><?= icon('search') ?><input name="q" value="<?= e($q) ?>" placeholder="Search catalog by name, product code, or category…" aria-label="Search checkout products"></div><button class="button" type="submit">Search</button></form>
        <nav class="category-tabs" aria-label="Product categories"><a class="category-tab <?= !$category?'active':'' ?>" href="<?= e(url('pos',['q'=>$q])) ?>">All Products</a><?php foreach($categories as $c): ?><a class="category-tab <?= $category===$c?'active':'' ?>" href="<?= e(url('pos',['q'=>$q,'category'=>$c])) ?>"><?= e($c) ?></a><?php endforeach ?></nav>
        <div class="product-grid">
        <?php foreach($products as $p): ?><form method="post" action="<?= e(url('pos',['q'=>$q,'category'=>$category])) ?>">
            <?= action_field('cart_add') ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <button class="product-tile" type="submit" <?= !(int)$p['stock']||!can_sell()?'disabled':'' ?> aria-label="Add <?= e($p['name']) ?> to order">
                <?= product_art($p['image']) ?><strong><?= e($p['name']) ?></strong><small><?= (int)$p['stock'] ?> in stock · Code: <?= e($p['sku']) ?></small><span class="tile-bottom"><span><?= money($p['price']) ?></span><?= icon('plus') ?></span>
            </button>
        </form><?php endforeach ?>
        </div><?php if(!$products) empty_state($snapshot['products']?'No matching products':'Your catalog is empty',$snapshot['products']?'Try a different search or category.':'Add products in Products before starting your first sale.'); ?>
    </section>
    <aside class="panel cart" id="current-order">
        <div class="panel-header"><h2>Current Order</h2><a class="icon-button" href="<?= e(url('pos',['clear'=>1])) ?>#current-order" aria-label="Clear order"><?= icon('trash') ?></a></div>
        <?php if(query_text('clear')==='1'): ?><form method="post" class="notice" action="<?= e(url('pos')) ?>"><?= action_field('cart_clear') ?><p>Remove all items from this order?</p><div class="form-actions"><a href="<?= e(url('pos')) ?>" class="button small">Keep Order</a><button class="button danger small" type="submit">Clear Order</button></div></form><?php endif ?>
        <form method="post" action="<?= e(url('pos',['q'=>$q,'category'=>$category])) ?>" id="cart-form">
            <?= csrf_field() ?>
            <input class="cart-customer" name="customer" value="<?= e(old('customer',$_SESSION['customer']??'')) ?>" placeholder="Walk-in customer" aria-label="Customer name" maxlength="200">
            <div class="cart-items">
            <?php foreach($cart['items'] as $p): ?><div class="cart-item"><?= product_art($p['image']) ?><div class="cart-item-content"><strong><?= e($p['name']) ?></strong><small>Code: <?= e($p['sku']) ?></small><small><?= money($p['price']*$p['quantity']) ?></small></div><input class="cart-quantity" type="number" name="quantities[<?= (int)$p['id'] ?>]" value="<?= $p['quantity'] ?>" min="0" max="<?= (int)$p['stock'] ?>" aria-label="Quantity for <?= e($p['name']) ?>"></div><?php endforeach ?>
            <?php if(!$cart['items']) empty_state('Your order is empty','Select a product to start a sale.'); ?>
            </div>
            <?php if($cart['items']): ?><button class="button small wide" type="submit" name="action" value="cart_update">Update Quantities</button><p class="payment-note">Set a quantity to 0 to remove an item.</p><?php endif ?>
            <?php totals_table($cart,(float)$settings['tax_rate']); ?>
            <button class="button primary wide" type="submit" name="action" value="prepare_payment" <?= !$cart['items']||!can_sell()?'disabled':'' ?>>Proceed to Payment <?= icon('arrow') ?></button>
            <p class="payment-note align-center"><?= total($cart['items'],'quantity') ?> items in this order</p>
        </form>
    </aside>
</div>
