<?php
$products=$snapshot['products'];
$categories=array_values(array_unique(array_column($products,'category')));
if(isset($_GET['edit']) && is_manager()) { require __DIR__.'/form.php'; return; }
$filtered=array_values(array_filter($products,fn($p)=>matches($p['name'].' '.$p['sku'].' '.$p['category'],$q) && (!$category||$p['category']===$category) && (!$status||product_status($p)===$status)));
if($sort==='Newest First') usort($filtered,fn($a,$b)=>(int)$b['id']<=>(int)$a['id']);
if($sort==='Name A–Z') usort($filtered,fn($a,$b)=>strcmp($a['name'],$b['name']));
if($sort==='Price: Low to High') usort($filtered,fn($a,$b)=>(int)$a['price']<=>(int)$b['price']);
[$rows,$number,$count]=paginate($filtered);
page_heading('Products','Manage your product catalog, prices, and inventory.',is_manager()?'<a class="button primary" href="'.e(url('products',['edit'=>0])).'">'.icon('plus').' Add Product</a>':'');
?>
<div class="stats">
    <?php stat_card('Total Products',count($products),'box','','Products in your catalog'); ?>
    <?php stat_card('Active Products',count(array_filter($products,fn($p)=>(int)$p['active'])),'tag','green-card','Available in your store'); ?>
    <?php stat_card('Out of Stock',count(array_filter($products,fn($p)=>(int)$p['stock']===0)),'box','purple-card','Products that need restocking'); ?>
    <?php stat_card('Inactive Products',count(array_filter($products,fn($p)=>!(int)$p['active'])),'ban','red-card','Hidden from checkout'); ?>
</div>
<form method="get" class="panel filters"><input type="hidden" name="page" value="products">
    <div class="search-wrap"><?= icon('search') ?><input name="q" value="<?= e($q) ?>" placeholder="Search products by name, product code, or category…" aria-label="Search products"></div>
    <select name="category" aria-label="Filter by category"><option value="">All Categories</option><?php select_options($categories,$category); ?></select>
    <select name="status" aria-label="Filter by status"><option value="">All Statuses</option><?php select_options(['Active','Out of Stock','Inactive'],$status); ?></select>
    <select name="sort" aria-label="Sort products"><?php select_options(['Catalog Order','Newest First','Name A–Z','Price: Low to High'],$sort); ?></select>
    <button class="button" type="submit">Apply</button>
</form>
<section class="panel">
    <form method="get" action="index.php"><input type="hidden" name="page" value="export"><input type="hidden" name="type" value="products">
    <div class="table-scroll"><table><thead><tr><th><span class="sr-only">Select</span></th><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><?php if(is_manager()): ?><th>Actions</th><?php endif ?></tr></thead><tbody>
    <?php foreach($rows as $p): ?><tr>
        <td><input type="checkbox" class="checkbox" name="ids[]" value="<?= (int)$p['id'] ?>" aria-label="Select <?= e($p['name']) ?>"></td>
        <td><div class="product-cell"><?= product_art($p['image']) ?><div><strong><?= e($p['name']) ?></strong><small>Code: <?= e($p['sku']) ?></small></div></div></td>
        <td><?= e($p['category']) ?></td><td><?= money($p['price']) ?></td><td><?= (int)$p['stock'] ?></td><td><?= badge(product_status($p)) ?></td>
        <?php if(is_manager()): ?><td><a class="icon-button" href="<?= e(url('products',['edit'=>$p['id']])) ?>" aria-label="Edit <?= e($p['name']) ?>"><?= icon('edit') ?></a></td><?php endif ?>
    </tr><?php endforeach ?>
    </tbody></table></div>
    <?php if(!$rows) empty_state($products?'No results found':'No products yet',$products?'Try a different search or filter.':'Use Add Product to create your first product with its price and opening stock.'); ?>
    <div class="export-row"><button class="button small" type="submit" name="scope" value="selected"><?= icon('download') ?> Export Selected</button><a class="button small" href="<?= e(url('export',['type'=>'products'])) ?>">Export All Products</a></div>
    </form>
    <?php pagination($number,$count,'products'); ?>
</section>
