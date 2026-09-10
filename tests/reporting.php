<?php
declare(strict_types=1);

function verify_reporting(): void {
    require_once dirname(__DIR__).'/app/Support/helpers.php';
    require_once dirname(__DIR__).'/app/Support/charts.php';
    $zone = new DateTimeZone('Asia/Manila');
    check(date_default_timezone_get()==='Asia/Manila','Application is not using Philippine time');
    check(date_time('2024-12-31T16:30:00Z')==='Jan 1, 2025  12:30 AM PHT','UTC timestamp is not displayed on the correct Philippine date');
    check(date_label('2024-12-31T16:30:00Z')==='Jan 1, 2025','Receipt date is not in Philippine time');
    check(money(123456)==='₱1,234.56' && money(0)==='₱0.00','Peso amounts or centavos are formatted incorrectly');
    $anchor = new DateTimeImmutable('2024-02-15', $zone);
    [$start, $end] = period_bounds(7, $anchor);
    check($start->format('Y-m-d')==='2024-02-12' && $end->format('Y-m-d')==='2024-02-19','Week must run Monday to Sunday');
    [$start, $end] = period_bounds(30, $anchor);
    check($start->format('Y-m-d')==='2024-02-01' && $end->format('Y-m-d')==='2024-03-01','Month boundaries incorrect');
    check(count(chart_data([],30,null,$anchor))===29,'Leap February bucket count incorrect');
    check(count(chart_data([],30,null,new DateTimeImmutable('2025-02-15',$zone)))===28,'Non-leap February bucket count incorrect');
    check(count(chart_data([],30,null,new DateTimeImmutable('2024-04-15',$zone)))===30,'April bucket count incorrect');
    check(count(chart_data([],30,null,new DateTimeImmutable('2024-01-31',$zone)))===31,'January bucket count incorrect');
    check(count(chart_data([],365,null,$anchor))===12,'Year needs twelve monthly buckets');
    check(array_sum(array_column(chart_data([],365,null,$anchor),'value'))===0,'Empty chart has artificial sales');
    $orders = [
        ['created_at'=>'2024-01-31T16:00:00Z','total'=>1001,'status'=>'Completed'],
        ['created_at'=>'2024-02-29T23:59:59+08:00','total'=>2002,'status'=>'Completed'],
        ['created_at'=>'2024-02-15T12:00:00+08:00','total'=>500,'status'=>'Refunded'],
        ['created_at'=>'2024-03-01T00:00:00+08:00','total'=>3003,'status'=>'Completed'],
        ['created_at'=>'2023-12-31T23:59:59+08:00','total'=>9000,'status'=>'Completed'],
        ['created_at'=>'2025-01-01T00:00:00+08:00','total'=>9000,'status'=>'Completed'],
    ];
    $monthly = chart_data($orders,30,null,$anchor);
    check((int)round(array_sum(array_column($monthly,'value'))*100)===3003,'Monthly aggregation includes out-of-range or refunded orders');
    check((int)round($monthly[0]['value']*100)===1001 && (int)round($monthly[28]['value']*100)===2002,'Store timezone or last day incorrect');
    $yearly = chart_data($orders,365,null,$anchor);
    check((int)round(array_sum(array_column($yearly,'value'))*100)===6006,'Year included another year or refunds');
    foreach ($orders as $order) {
        $expected = in_array($order['total'],[1001,2002,500],true);
        check(in_period($order['created_at'],30,$anchor)===$expected,'Report totals and charts use different date boundaries');
    }
    $movements = [
        ['created_at'=>'2024-02-01T00:00:00+08:00','quantity'=>12],
        ['created_at'=>'2024-02-29T23:59:59+08:00','quantity'=>-4],
        ['created_at'=>'2024-03-01T00:00:00+08:00','quantity'=>100],
    ];
    $stock = chart_data([],30,$movements,$anchor);
    check(array_sum(array_column($stock,'value'))===12 && array_sum(array_column($stock,'second'))===4,'Stock chart does not separate received and used correctly');
    $crossYear = new DateTimeImmutable('2025-01-01',$zone);
    [$start, $end] = period_bounds(7,$crossYear);
    check($start->format('Y-m-d')==='2024-12-30' && $end->format('Y-m-d')==='2025-01-06','Week crossing New Year is incorrect');
}
