<?php
$orders=completed($snapshot['orders'],$period); $revenue=total($orders,'total');
$customers=array_unique(array_map(fn($o)=>mb_strtolower($o['customer']),array_filter($orders,fn($o)=>$o['customer']!=='Walk-in customer')));
$shares=[]; $gradient=[]; $start=0;
foreach(['Card'=>'#155bd7','Cash'=>'#08783e','GCash'=>'#6237b7'] as $name=>$color) {
    $value=total(array_filter($orders,fn($o)=>$o['payment']===$name),'total');
    $percent=$revenue?$value/$revenue*100:0;
    $shares[]=['name'=>$name,'color'=>$color,'percent'=>$percent];
    $gradient[]=$color.' '.$start.'% '.($start+$percent).'%'; $start+=$percent;
}
$top=[];
foreach($orders as $order) foreach($order['items'] as $item) {
    $id=$item['product_id']; $top[$id]??=['name'=>$item['name'],'quantity'=>0,'revenue'=>0];
    $top[$id]['quantity']+=(int)$item['quantity']; $top[$id]['revenue']+=(int)$item['quantity']*(int)$item['price'];
}
usort($top,fn($a,$b)=>$b['quantity']<=>$a['quantity']);
page_heading('Reports','Get insights into your store’s performance.',date_control($page,$period));
?>
<div class="stats">
    <?php stat_card('Total Sales',money($revenue),'chart','','Completed sales, including tax'); stat_card('Total Orders',count($orders),'file','green-card','In the selected period'); stat_card('Named Customers',count($customers),'users','purple-card','Excludes walk-in customers'); stat_card('Items Sold',total($orders,fn($o)=>total($o['items'],'quantity')),'box','red-card','Excludes refunded orders'); ?>
</div>
<div class="reports-grid">
    <section class="panel"><div class="panel-header"><?php panel_title('Sales Trend',period_label($period)); ?></div><?php line_chart(chart_data($snapshot['orders'],$period)); ?></section>
    <section class="panel"><div class="panel-header"><?php panel_title('Sales by Payment Method','Share of total sales value.','pie'); ?></div><div class="donut-layout">
        <div class="donut" style="background:<?= $revenue?'conic-gradient('.implode(',',$gradient).')':'#e8eef7' ?>" role="img" aria-label="Sales by payment method"><div class="donut-center"><strong><?= money($revenue) ?></strong><small>Total Sales</small></div></div>
        <div class="donut-legend"><?php foreach($shares as $share): ?><div class="legend-row"><span><i class="dot" style="background:<?= $share['color'] ?>"></i><?= e($share['name']) ?></span><strong><?= round($share['percent']) ?>%</strong></div><?php endforeach ?></div>
    </div></section>
</div>
<section class="panel"><div class="panel-header"><?php panel_title('Top Selling Products','Products with the highest quantity sold.','box'); ?><a class="button outline-blue" href="<?= e(url('export',['type'=>'sales','period'=>$period,'date'=>report_anchor()->format('Y-m-d')])) ?>"><?= icon('download') ?> Export Sales</a></div>
    <div class="table-scroll"><table><thead><tr><th>#</th><th>Product</th><th>Items Sold</th><th>Revenue before tax</th></tr></thead><tbody>
    <?php foreach(array_slice($top,0,5) as $i=>$p): ?><tr><td><?= $i+1 ?></td><td><?= e($p['name']) ?></td><td><?= $p['quantity'] ?></td><td><?= money($p['revenue']) ?></td></tr><?php endforeach ?>
    </tbody></table></div><?php if(!$top) empty_state('No sales in this period','Choose another date range to see your report.'); ?>
</section>
