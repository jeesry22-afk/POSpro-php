<?php
$selectedOrders=completed($snapshot['orders'],$period);
page_heading('Dashboard','Welcome back, '.explode(' ',$user['name'])[0].'! Here’s how your store is doing.',date_control($page,$period));
?>
<div class="stats">
    <?php stat_card('Sales Before Tax',money(total($selectedOrders,'subtotal')),'cart','','In the selected period'); ?>
    <?php stat_card('Orders',count($selectedOrders),'file','green-card','Completed in the selected period'); ?>
    <?php stat_card('Revenue',money(total($selectedOrders,'total')),'coins','purple-card','Sales including tax'); ?>
    <?php stat_card('Low Stock',count($lowStock),'alert','red-card','Products at or below reorder level'); ?>
</div>
<section class="panel"><div class="panel-header"><?php panel_title('Sales Overview',period_label($period)); ?><span class="muted">Sales in <?= e(currency_code()) ?></span></div><?php line_chart(chart_data($snapshot['orders'],$period)); ?></section>
<section class="panel"><div class="panel-header"><?php panel_title('Recent Orders','Latest orders from your store','file'); ?><a class="button outline-blue" href="<?= e(url('orders')) ?>">View All Orders <?= icon('arrow') ?></a></div><?php order_table(array_slice($snapshot['orders'],0,4),true); ?></section>
