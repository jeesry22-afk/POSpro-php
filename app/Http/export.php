<?php
declare(strict_types=1);
$type=query_text('type'); $rows=[];
if($type==='sales' && ($user['role']??'')!=='Admin') { http_response_code(403); exit('Export access restricted.'); }
if(in_array($type,['products','inventory'],true) && !in_array($user['role']??'',['Admin','Stock Associate'],true)) { http_response_code(403); exit('Export access restricted.'); }
if($type==='products') {
    $products=$snapshot['products'];
    if(query_text('scope')==='selected') {
        $ids=is_array($_GET['ids']??null)?array_filter($_GET['ids'],fn($id)=>is_scalar($id)&&ctype_digit((string)$id)):[];
        if(!$ids) { flash('Select at least one product to export.','error'); redirect_to(url('products')); }
        $products=array_filter($products,fn($p)=>in_array((string)$p['id'],$ids,true));
    }
    $rows[]=['SKU','Product','Category','Price ('.currency_code().')','Stock','Status'];
    foreach($products as $p) $rows[]=[$p['sku'],$p['name'],$p['category'],number_format($p['price']/100,2,'.',''),$p['stock'],product_status($p)];
} elseif($type==='inventory') {
    $rows[]=['SKU','Product','Stock','Reorder Level','Supplier','Status'];
    foreach($snapshot['products'] as $p) $rows[]=[$p['sku'],$p['name'],$p['stock'],$p['reorder_level'],$p['supplier'],stock_status($p)];
} elseif($type==='sales') {
    $rows[]=['Order','Date ('.timezone_label().')','Customer','Payment','Subtotal ('.currency_code().')','Tax ('.currency_code().')','Total ('.currency_code().')'];
    foreach(completed($snapshot['orders'],$period) as $o) $rows[]=[$o['id'],date('c',strtotime($o['created_at'])),$o['customer'],$o['payment'],number_format($o['subtotal']/100,2,'.',''),number_format($o['tax']/100,2,'.',''),number_format($o['total']/100,2,'.','')];
} else { http_response_code(404); exit('Export not found.'); }
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="pospro-'.$type.'.csv"');
$stream=fopen('php://output','wb'); fwrite($stream,"\xEF\xBB\xBF");
foreach($rows as $row) {
    $row=array_map(function($value) { $value=(string)$value; return preg_match('/^[=+@\-\t\r]/',$value)?"'".$value:$value; },$row);
    fputcsv($stream,$row,',','"','');
}
fclose($stream);
