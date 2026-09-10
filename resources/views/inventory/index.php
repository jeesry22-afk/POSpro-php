<?php
$products=$snapshot['products'];
if(isset($_GET['adjust']) && can_stock()):
    $p=fetch_one($db,'SELECT * FROM products WHERE id=?',[(int)query_text('adjust')]);
    if(!$p) { empty_state('Product not found'); return; }
    page_heading('Adjust Stock',$p['name'].' · Current stock: '.$p['stock'].' units','<a class="button" href="'.e(url('inventory')).'">'.icon('back').' Back to Inventory</a>'); ?>
    <section class="panel editor-panel"><form method="post" action="<?= e(url('inventory',['adjust'=>$p['id']])) ?>">
        <?= action_field('stock_adjust') ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
        <div class="form-grid"><?php field('Quantity Change','quantity','','number','required min="-1000000" max="1000000" step="1" placeholder="e.g. 20 or -5"'); field('Reason','reason','','text','required maxlength="200" placeholder="e.g. Supplier delivery"'); ?></div>
        <p class="payment-note">Use a positive number to receive stock or a negative number to remove it.</p>
        <div class="form-actions"><a class="button" href="<?= e(url('inventory')) ?>">Cancel</a><button class="button primary" type="submit">Update Stock</button></div>
    </form></section>
<?php return; endif;
$filtered=array_values(array_filter($products,fn($p)=>matches($p['name'].' '.$p['sku'].' '.$p['supplier'],$q)&&(!$status||stock_status($p)===$status)));
[$rows,$number,$count]=paginate($filtered);
page_heading('Inventory','Keep track of your stock levels and stay ready for your customers.',date_control($page,$period)); ?>
<div class="stats">
    <?php stat_card('Total Items',total($products,'stock'),'box','','Units across all products'); stat_card('In Stock',count(array_filter($products,fn($p)=>stock_status($p)==='In Stock')),'warehouse','green-card','Products above reorder level'); stat_card('Low Stock',count(array_filter($products,fn($p)=>stock_status($p)==='Low Stock')),'alert','red-card','Products ready to reorder'); stat_card('Out of Stock',count(array_filter($products,fn($p)=>stock_status($p)==='Out of Stock')),'truck','purple-card','Products with no stock'); ?>
</div>
<section class="panel"><div class="panel-header"><?php panel_title('Stock Movement','Total items received vs. items used'); ?></div><div class="chart-legend"><span><i class="dot"></i>Items Received</span><span><i class="dot green-dot"></i>Items Used</span></div><?php line_chart(chart_data($snapshot['orders'],$period,$snapshot['movements']),true); ?></section>
<section class="panel"><div class="panel-header"><?php panel_title('Inventory Items','Current stock levels and reorder information','file'); ?><a class="button outline-blue" href="<?= e(url('export',['type'=>'inventory'])) ?>"><?= icon('download') ?> Export</a></div>
    <form method="get" class="orders-filter"><input type="hidden" name="page" value="inventory"><input type="hidden" name="period" value="<?= $period ?>"><?php if(query_text('date') !== ''): ?><input type="hidden" name="date" value="<?= e(report_anchor()->format('Y-m-d')) ?>"><?php endif ?><div class="search-wrap"><?= icon('search') ?><input name="q" value="<?= e($q) ?>" placeholder="Search inventory…" aria-label="Search inventory"></div><select name="status" aria-label="Filter inventory"><option value="">All Statuses</option><?php select_options(['In Stock','Low Stock','Out of Stock'],$status); ?></select><button class="button" type="submit">Search</button></form>
    <div class="table-scroll"><table><thead><tr><th>Item</th><th>Current Stock</th><th>Reorder Level</th><th>Supplier</th><th>Status</th><?php if(can_stock()): ?><th></th><?php endif ?></tr></thead><tbody>
    <?php foreach($rows as $p): ?><tr><td><div class="product-cell"><?= product_art($p['image']) ?><strong><?= e($p['name']) ?></strong></div></td><td><strong><?= (int)$p['stock'] ?></strong></td><td><?= (int)$p['reorder_level'] ?></td><td><?= e($p['supplier']) ?></td><td><?= badge(stock_status($p)) ?></td><?php if(can_stock()): ?><td><a class="icon-button" href="<?= e(url('inventory',['adjust'=>$p['id']])) ?>" aria-label="Adjust stock for <?= e($p['name']) ?>"><?= icon('plus') ?></a></td><?php endif ?></tr><?php endforeach ?>
    </tbody></table></div><?php if(!$rows) empty_state($products?'No results found':'No inventory yet',$products?'Try a different search or filter.':'Add your products and opening stock in Products to get started.'); pagination($number,$count,'items'); ?>
</section>
