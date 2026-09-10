<?php
$range=array_values(array_filter($snapshot['orders'],fn($o)=>in_period($o['created_at'],$period)));
$done=completed($snapshot['orders'],$period);
$revenue=total($done,'total');
$filtered=array_values(array_filter($range,fn($o)=>matches('#'.$o['id'].' '.$o['customer'].' '.$o['payment'].' '.$o['reference'],$q)&&(!$status||$o['status']===$status)));
[$rows,$number,$count]=paginate($filtered);
page_heading('Orders','View and manage all orders from your store.',date_control($page,$period));
?>
<div class="stats">
    <?php stat_card('Total Orders',count($range),'file','','In the selected period'); stat_card('Total Items Sold',total($done,fn($o)=>total($o['items'],'quantity')),'cart','green-card','Excludes refunded orders'); stat_card('Total Revenue',money($revenue),'peso','purple-card','Completed orders, including tax'); stat_card('Average Order Value',money(count($done)?round($revenue/count($done)):0),'file','red-card','Per completed checkout'); ?>
</div>
<section class="panel">
    <form method="get" class="orders-filter"><input type="hidden" name="page" value="orders"><input type="hidden" name="period" value="<?= $period ?>"><?php if(query_text('date') !== ''): ?><input type="hidden" name="date" value="<?= e(report_anchor()->format('Y-m-d')) ?>"><?php endif ?>
        <div class="search-wrap"><?= icon('search') ?><input name="q" value="<?= e($q) ?>" placeholder="Search orders by number, customer, or payment method…" aria-label="Search orders"></div>
        <select name="status" aria-label="Filter order status"><option value="">All Orders</option><?php select_options(['Completed','Refunded'],$status); ?></select><button class="button" type="submit">Search</button>
    </form>
    <?php order_table($rows); pagination($number,$count,'orders'); ?>
</section>
