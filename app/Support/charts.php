<?php
declare(strict_types=1);

/** Daily buckets for weeks/months, monthly buckets for years, using real records only. */
function chart_data(array $orders, int $period, ?array $movements = null, ?DateTimeImmutable $anchor = null): array {
    [$start, $end] = period_bounds($period, $anchor);
    $monthly = $period === 365;
    $format = $monthly ? 'Y-m' : 'Y-m-d';
    $buckets = [];
    for ($date = $start; $date < $end; $date = $date->modify($monthly ? '+1 month' : '+1 day')) {
        $buckets[$date->format($format)] = [
            'label' => $date->format($monthly ? 'M' : 'M j'),
            'date' => $date->format('Y-m-d'), 'value' => 0, 'second' => 0,
        ];
    }
    $zone = $start->getTimezone();
    foreach ($movements ?? $orders as $record) {
        if ($movements === null && $record['status'] !== 'Completed') continue;
        $date = (new DateTimeImmutable($record['created_at']))->setTimezone($zone);
        if ($date < $start || $date >= $end) continue;
        $key = $date->format($format);
        if ($movements !== null) {
            $quantity = (int)$record['quantity'];
            $buckets[$key][$quantity > 0 ? 'value' : 'second'] += abs($quantity);
        } else {
            $buckets[$key]['value'] += (int)$record['total'];
        }
    }
    if ($movements === null) {
        foreach ($buckets as &$bucket) $bucket['value'] /= 100;
        unset($bucket);
    }
    return array_values($buckets);
}

function line_chart(array $data, bool $second = false): void {
    if (!$data) return;
    static $chartNumber = 0;
    $id = 'chart-'.++$chartNumber;
    $highest = max(0, ...array_column($data, 'value'), ...array_column($data, 'second'));
    $step = max(1, pow(10, floor(log10(max(1, $highest)))) / 2);
    $maximum = max(4, ceil($highest / (4 * $step)) * 4 * $step);
    $x = fn($i) => round(10 + $i * 980 / max(1, count($data) - 1), 2);
    $y = fn($v) => round(8 + 184 * (1 - $v / $maximum), 2);
    $path = function(string $key) use ($data, $x, $y): string {
        $points = [];
        foreach ($data as $i => $point) $points[] = [$x($i), $y($point[$key])];
        if (count($points) === 1) return 'M'.$points[0][0].','.$points[0][1];
        $path = 'M'.$points[0][0].','.$points[0][1];
        $last = count($points) - 1;
        foreach ($points as $i => $point) {
            if ($i === $last) break;
            $previous = $points[max(0, $i - 1)];
            $next = $points[$i + 1];
            $after = $points[min($last, $i + 2)];
            $minimumY = min($point[1], $next[1]);
            $maximumY = max($point[1], $next[1]);
            $controlOneX = round($point[0] + ($next[0] - $previous[0]) / 6, 2);
            $controlOneY = round(max($minimumY, min($maximumY, $point[1] + ($next[1] - $previous[1]) / 6)), 2);
            $controlTwoX = round($next[0] - ($after[0] - $point[0]) / 6, 2);
            $controlTwoY = round(max($minimumY, min($maximumY, $next[1] - ($after[1] - $point[1]) / 6)), 2);
            $path .= ' C'.$controlOneX.','.$controlOneY.' '.$controlTwoX.','.$controlTwoY.' '.$next[0].','.$next[1];
        }
        return $path;
    };
    $ticks = [];
    $tickCount = count($data) <= 12 ? count($data) : 7;
    for ($i = 0; $i < $tickCount; $i++) $ticks[] = (int)round($i * (count($data) - 1) / max(1, $tickCount - 1));
    ?>
    <div class="responsive-chart" aria-label="<?= $second ? 'Stock movement chart' : 'Sales chart' ?>">
        <div class="chart-y-axis" aria-hidden="true">
            <?php for ($i = 4; $i >= 0; $i--): ?><span><?= $second ? '' : e(currency_symbol()) ?><?= number_format($maximum * $i / 4, 0) ?></span><?php endfor ?>
        </div>
        <div class="chart-plot">
            <svg viewBox="0 0 1000 200" preserveAspectRatio="none" role="img" aria-labelledby="<?= $id ?>-title <?= $id ?>-description">
                <title id="<?= $id ?>-title"><?= $second ? 'Items received and used' : 'Completed sales in '.e(currency_code()) ?></title>
                <desc id="<?= $id ?>-description"><?= $highest ? 'Exact values are available in the View chart data table below.' : ($second ? 'No stock movements in this period.' : 'No sales in this period.') ?></desc>
                <defs>
                    <linearGradient id="<?= $id ?>-primary-fill" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#1465e8" stop-opacity=".2"/>
                        <stop offset="100%" stop-color="#1465e8" stop-opacity=".025"/>
                    </linearGradient>
                    <?php if ($second): ?><linearGradient id="<?= $id ?>-secondary-fill" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#087a4b" stop-opacity=".14"/><stop offset="100%" stop-color="#087a4b" stop-opacity=".015"/></linearGradient><?php endif ?>
                </defs>
                <?php for ($i = 0; $i <= 4; $i++): ?><line x1="10" y1="<?= $y($maximum * $i / 4) ?>" x2="990" y2="<?= $y($maximum * $i / 4) ?>" class="chart-grid-line"/><?php endfor ?>
                <?php if ($highest): ?>
                    <?php foreach ($second ? ['value'=>['primary','#1465e8'], 'second'=>['secondary','#087a4b']] : ['value'=>['primary','#1465e8']] as $key=>[$tone,$color]): ?>
                        <path d="<?= $path($key) ?> L990,192 L10,192 Z" class="chart-area chart-area-<?= $tone ?>" fill="url(#<?= $id ?>-<?= $tone ?>-fill)"/>
                        <path d="<?= $path($key) ?>" class="chart-line chart-line-<?= $tone ?>" pathLength="1" fill="none" stroke="<?= $color ?>" stroke-width="3" vector-effect="non-scaling-stroke" stroke-linejoin="round" stroke-linecap="round"/>
                    <?php endforeach ?>
                <?php endif ?>
            </svg>
            <?php if ($highest): foreach ($second ? ['value'=>'primary', 'second'=>'secondary'] : ['value'=>'primary'] as $key=>$tone): ?>
                <?php foreach ($data as $i=>$point): ?><span class="chart-point chart-point-<?= $tone ?>" style="--point-index:<?= $i ?>;left:<?= $x($i) / 10 ?>%;top:<?= $y($point[$key]) / 2 ?>%" title="<?= e($point['label']) ?>: <?= $second ? number_format($point[$key]) : money(round($point[$key] * 100)) ?>" aria-hidden="true"></span><?php endforeach ?>
            <?php endforeach; endif ?>
            <?php if (!$highest): ?><p class="chart-empty"><?= $second ? 'No stock movements in this period' : 'No sales in this period' ?></p><?php endif ?>
        </div>
        <div class="chart-x-axis" aria-hidden="true">
            <?php foreach ($ticks as $i): ?><span style="left:<?= $x($i) / 10 ?>%"><?= e($data[$i]['label']) ?></span><?php endforeach ?>
        </div>
    </div>
    <details class="chart-data">
        <summary>View chart data</summary>
        <div class="table-scroll"><table>
            <caption class="sr-only"><?= $second ? 'Stock movements by date' : 'Completed sales by date' ?></caption>
            <thead><tr><th scope="col">Date</th><th scope="col"><?= $second ? 'Items received' : 'Sales ('.e(currency_code()).')' ?></th><?php if ($second): ?><th scope="col">Items used</th><?php endif ?></tr></thead>
            <tbody><?php foreach ($data as $point): ?><tr><th scope="row"><?= e($point['label']) ?></th><td><?= $second ? number_format($point['value']) : money(round($point['value'] * 100)) ?></td><?php if ($second): ?><td><?= number_format($point['second']) ?></td><?php endif ?></tr><?php endforeach ?></tbody>
        </table></div>
    </details>
<?php }
