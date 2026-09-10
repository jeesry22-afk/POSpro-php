<?php
declare(strict_types=1);


function icon(string $name): string {
    static $icons;
    $icons ??= require dirname(__DIR__, 2).'/resources/icons.php';
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">'.($icons[$name]??$icons['box']).'</svg>';
}

function product_art(string $name): string {
    $allowed=['beans','bottle','box','chocolate','coffee','milk','mug','notebook','plant','salad','sandwich','shirt','water'];
    return '<div class="product-art"><img src="assets/images/products/'.(in_array($name,$allowed,true)?$name:'box').'.svg" alt="" width="47" height="47"></div>';
}

function badge(string $label): string {
    $class=in_array($label,['Low Stock','Out of Stock','Refunded'],true)?'red-badge':($label==='Inactive'?'gray-badge':($label==='Processing'?'blue-badge':''));
    return '<span class="badge '.$class.'">'.e($label).'</span>';
}

function stat_card(string $label, $value, string $icon, string $tone, string $foot): void { ?>
    <article class="stat-card <?= e($tone) ?>">
        <div class="stat-card-body">
            <div class="stat-card-copy"><div class="stat-value"><?= e($value) ?></div><p class="stat-label"><?= e($label) ?></p></div>
            <div class="stat-icon"><?= icon($icon) ?></div>
        </div>
        <div class="stat-foot"><?= e($foot) ?></div>
    </article>
<?php }

function panel_title(string $title, string $subtitle, string $icon='chart'): void { ?>
    <div class="panel-title"><div class="stat-icon"><?= icon($icon) ?></div><div><h2><?= e($title) ?></h2><p><?= e($subtitle) ?></p></div></div>
<?php }

function page_heading(string $title, string $subtitle, string $action=''): void { ?>
    <div class="page-heading"><div><h1><?= e($title) ?></h1><p><?= e($subtitle) ?></p></div><?= $action ?></div>
<?php }

function date_control(string $page, int $period): string {
    [$start, $end] = period_bounds($period);
    $unit = $period === 365 ? 'year' : ($period === 30 ? 'month' : 'week');
    $params = ['period'=>$period];
    foreach (['q','status'] as $filter) if (query_text($filter) !== '') $params[$filter] = query_text($filter);
    $html = '<div class="period-control"><div class="period-toolbar"><form method="get" action="index.php" class="date-form"><input type="hidden" name="page" value="'.e($page).'">';
    foreach (['q','status'] as $filter) if (isset($params[$filter])) $html .= '<input type="hidden" name="'.$filter.'" value="'.e($params[$filter]).'">';
    // Keep a historical anchor when browsing history. Otherwise PHP uses today's date on every click.
    if (query_text('date') !== '') $html .= '<input type="hidden" name="date" value="'.e(report_anchor()->format('Y-m-d')).'">';
    $html .= '<div class="period-tabs" role="group" aria-label="Report period">';
    foreach ([7=>'Week', 30=>'Month', 365=>'Year'] as $n=>$label) {
        $selected = $period === $n;
        $html .= '<button type="submit" name="period" value="'.$n.'" class="period-tab'.($selected?' is-active':'').'" aria-pressed="'.($selected?'true':'false').'">'.$label.'</button>';
    }
    $html .= '</div></form><nav class="period-navigation" aria-label="Browse reporting periods">';
    $html .= '<a class="button period-arrow" href="'.e(url($page, $params + ['date'=>$start->modify('-1 '.$unit)->format('Y-m-d')])).'" aria-label="Previous '.$unit.'">'.icon('left').'</a>';
    $html .= '<a class="button period-current" href="'.e(url($page, $params)).'" aria-label="Show current '.$unit.'">This '.ucfirst($unit).'</a>';
    $html .= '<a class="button period-arrow" href="'.e(url($page, $params + ['date'=>$end->format('Y-m-d')])).'" aria-label="Next '.$unit.'">'.icon('right').'</a></nav></div>';
    return $html.'<span class="period-caption">'.e(period_label($period)).' · '.e(timezone_label()).'</span></div>';
}
function select_options(array $values, $current): void { foreach($values as $value) echo '<option value="'.e($value).'" '.((string)$value===(string)$current?'selected':'').'>'.e($value).'</option>'; }

function field(string $label, string $name, $value='', string $type='text', string $attributes=''): void { ?>
    <div class="field"><label for="field-<?= e($name) ?>"><?= e($label) ?></label><input id="field-<?= e($name) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>" value="<?= e(old($name,$value)) ?>" <?= $attributes ?>></div>
<?php }

function toggle(string $label, string $description, string $name, bool $checked): void { ?>
    <div class="switch-row"><div><strong><?= e($label) ?></strong><p><?= e($description) ?></p></div><label class="switch"><input type="checkbox" name="<?= e($name) ?>" value="1" <?= $checked?'checked':'' ?> aria-label="<?= e($label) ?>"><span></span></label></div>
<?php }

function empty_state(string $title='No results found', string $detail='Try a different search or filter.'): void { ?>
    <div class="empty"><?= icon('search') ?><h3><?= e($title) ?></h3><p><?= e($detail) ?></p></div>
<?php }

function paginate(array $items): array {
    $count=count($items); $number=max(1,min((int)query_text('p','1'),max(1,(int)ceil($count/5))));
    return [array_slice($items,($number-1)*5,5),$number,$count];
}

function pagination(int $number, int $count, string $label): void {
    global $page;
    $params=array_intersect_key($_GET,array_flip(['q','category','status','sort','period','date'])); ?>
    <div class="table-footer"><span>Showing <?= $count?($number-1)*5+1:0 ?> to <?= min($number*5,$count) ?> of <?= $count ?> <?= e($label) ?></span><nav class="pagination" aria-label="Pagination">
    <?php if($number>1): ?><a class="button" href="<?= e(url($page,array_merge($params,['p'=>$number-1]))) ?>" aria-label="Previous page"><?= icon('left') ?></a><?php else: ?><span class="button disabled" aria-hidden="true"><?= icon('left') ?></span><?php endif ?>
    <span class="button current" aria-current="page"><?= $number ?></span>
    <?php if($number*5<$count): ?><a class="button" href="<?= e(url($page,array_merge($params,['p'=>$number+1]))) ?>" aria-label="Next page"><?= icon('right') ?></a><?php else: ?><span class="button disabled" aria-hidden="true"><?= icon('right') ?></span><?php endif ?>
    </nav></div>
<?php }

function order_table(array $orders, bool $compact=false): void { ?>
    <div class="table-scroll"><table><thead><tr><th>#</th><th>Date &amp; Time</th><th>Items</th><?php if(!$compact): ?><th>Payment</th><?php endif ?><th>Total</th><th>Status</th></tr></thead><tbody>
    <?php foreach($orders as $order): ?><tr><td><a class="order-link" href="<?= e(url('receipt',['id'=>$order['id']])) ?>">#<?= (int)$order['id'] ?></a></td><td><?= date_time($order['created_at']) ?></td><td><?= total($order['items'],'quantity') ?> items</td><?php if(!$compact): ?><td><?= e($order['payment']) ?></td><?php endif ?><td><strong><?= money($order['total']) ?></strong></td><td><?= badge($order['status']) ?></td></tr><?php endforeach ?>
    </tbody></table></div><?php if(!$orders) empty_state('No orders yet','Completed checkouts will appear here.'); ?>
<?php }

function totals_table(array $details, ?float $taxRate=null): void { ?>
    <div class="totals"><div class="total-row"><span>Subtotal</span><strong><?= money($details['subtotal']) ?></strong></div><div class="total-row"><span>Tax<?= $taxRate!==null?' ('.e($taxRate).'%)':'' ?></span><strong><?= money($details['tax']) ?></strong></div><div class="total-row grand-total"><span>Total</span><strong><?= money($details['total']) ?></strong></div></div>
<?php }
