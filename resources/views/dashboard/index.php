<?php
$selectedOrders=completed($snapshot['orders'],$period);
$firstName=explode(' ',$user['name'])[0];
$productSales=[];
foreach($selectedOrders as $order){
    foreach($order['items'] as $item){
        $key=(string)($item['product_id']??$item['name']);
        if(!isset($productSales[$key])) $productSales[$key]=['name'=>$item['name'],'quantity'=>0,'revenue'=>0,'image'=>'box'];
        $productSales[$key]['quantity']+=(int)$item['quantity'];
        $productSales[$key]['revenue']+=(int)$item['price']*(int)$item['quantity'];
    }
}
foreach($snapshot['products'] as $product){
    $key=(string)$product['id'];
    if(isset($productSales[$key])) $productSales[$key]['image']=$product['image']??'box';
}
usort($productSales,fn($a,$b)=>$b['revenue']<=>$a['revenue']);
$topProducts=array_slice($productSales,0,5);
page_heading('Good morning, '.$firstName.'!',"Here's what's happening with your store today.",date_control($page,$period));
?>
<div class="stats dashboard-stats">
    <?php stat_card('Sales Before Tax',money(total($selectedOrders,'subtotal')),'cart','','In the selected period'); ?>
    <?php stat_card('Orders',count($selectedOrders),'file','green-card','Completed in the selected period'); ?>
    <?php stat_card('Revenue',money(total($selectedOrders,'total')),'coins','purple-card','Sales including tax'); ?>
    <?php stat_card('Low Stock',count($lowStock),'alert','red-card','Products at or below reorder level'); ?>
</div>
<div class="dashboard-overview">
    <section class="panel sales-overview-panel">
        <div class="panel-header"><?php panel_title('Sales Overview',period_label($period)); ?><span class="dashboard-chart-label">Sales <span><?= icon('chevron') ?></span></span></div>
        <?php line_chart(chart_data($snapshot['orders'],$period)); ?>
    </section>
    <section class="panel top-products-panel">
        <div class="panel-header"><?php panel_title('Top Products','Best sellers this period','chart'); ?><a class="text-link" href="<?= e(url('products')) ?>">View All <?= icon('arrow') ?></a></div>
        <?php if($topProducts): ?><ol class="top-products-list">
            <?php foreach($topProducts as $index=>$product): ?><li>
                <span class="product-rank"><?= $index+1 ?></span>
                <?= product_art($product['image']) ?>
                <span class="top-product-copy"><strong><?= e($product['name']) ?></strong><small><?= number_format($product['quantity']) ?> sold</small></span>
                <strong class="top-product-total"><?= money($product['revenue']) ?></strong>
            </li><?php endforeach ?>
        </ol><?php else: ?><?php empty_state('No product sales yet','Completed sales will rank your top products here.'); ?><?php endif ?>
    </section>
</div>
<section class="panel recent-orders-panel"><div class="panel-header"><?php panel_title('Recent Orders','Latest orders from your store','file'); ?><a class="button outline-blue" href="<?= e(url('orders')) ?>">View All Orders <?= icon('arrow') ?></a></div><?php order_table(array_slice($snapshot['orders'],0,4),true); ?></section>
