<?php
declare(strict_types=1);

// PHP-only HTTP integration tests. Every mutation uses a separate database.
if(PHP_SAPI!=='cli') { http_response_code(403); exit; }
if(!extension_loaded('curl') || !extension_loaded('pdo_sqlite') || !extension_loaded('dom')) exit("Tests require PHP curl, pdo_sqlite, and dom extensions.\n");
$root=dirname(__DIR__);
$storeConfig=require $root.'/config/app.php';
date_default_timezone_set($storeConfig['timezone']);
$runtime=$root.'/storage/testing/runs/php-'.date('Ymd-His').'-'.bin2hex(random_bytes(3));
mkdir($runtime,0700,true);
$base='http://127.0.0.1:8082/';
$cookie=$runtime.'/manager.cookies';
$environment=getenv(); $environment['POSPRO_STORAGE_DIR']=$runtime;
unset($environment['POSPRO_DATA_DIR']);
$before=is_file($storeConfig['database'])?hash_file('sha256',$storeConfig['database']):null;
$process=proc_open([PHP_BINARY,'-S','127.0.0.1:8082','router.php'],[0=>['pipe','r'],1=>['file',$runtime.'/server.log','a'],2=>['file',$runtime.'/server.log','a']],$pipes,$root,$environment,['bypass_shell'=>true,'create_no_window'=>true]);
if(!is_resource($process)) exit("Could not start the isolated PHP test server.\n");
fclose($pipes[0]);
$assertions=0;

function check(bool $condition,string $message): void {
    global $assertions; $assertions++;
    if(!$condition) throw new RuntimeException($message);
}
function request(string $path,array $data=null,?string $cookies=null,bool $follow=true): array {
    global $base,$cookie;
    $cookies??=$cookie; $url=str_starts_with($path,'http')?$path:$base.ltrim($path,'/');
    $ch=curl_init($url); $headers=[];
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$cookies,CURLOPT_COOKIEFILE=>$cookies,CURLOPT_TIMEOUT=>15,CURLOPT_HEADERFUNCTION=>function($ch,$line) use (&$headers) { if(str_contains($line,':')) { [$name,$value]=explode(':',$line,2); $headers[strtolower(trim($name))]=trim($value); } return strlen($line); }]);
    if($data!==null) curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($data),CURLOPT_HTTPHEADER=>['Content-Type: application/x-www-form-urlencoded']]);
    $body=curl_exec($ch); $code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); $error=curl_error($ch);
    curl_setopt($ch,CURLOPT_COOKIELIST,'FLUSH'); curl_close($ch); unset($ch);
    if($body===false) throw new RuntimeException('HTTP request failed: '.$error);
    if($follow && in_array($code,[301,302,303],true)) return request($headers['location'],null,$cookies,true);
    return ['status'=>$code,'body'=>$body,'headers'=>$headers,'url'=>$url];
}
function dom(string $html): DOMXPath {
    $document=new DOMDocument();
    libxml_use_internal_errors(true); $document->loadHTML('<?xml encoding="UTF-8">'.$html); libxml_clear_errors();
    return new DOMXPath($document);
}
function value(string $html,string $name): string {
    $nodes=dom($html)->query('//input[@name="'.$name.'"]');
    if(!$nodes->length) throw new RuntimeException('Missing form field: '.$name);
    return $nodes->item(0)->getAttribute('value');
}
function form_values(string $html,string $action): array {
    $xp=dom($html); $forms=$xp->query('//form[.//input[@name="action" and @value="'.$action.'"]]');
    if(!$forms->length) throw new RuntimeException('Missing form: '.$action);
    $result=[];
    foreach($xp->query('.//input[@name] | .//textarea[@name] | .//select[@name]',$forms->item(0)) as $node) {
        if($node->getAttribute('type')==='checkbox' && !$node->hasAttribute('checked')) continue;
        $name=$node->getAttribute('name');
        if($node->tagName==='textarea') $result[$name]=$node->textContent;
        elseif($node->tagName==='select') {
            $selected=$xp->query('.//option[@selected]',$node); if(!$selected->length) $selected=$xp->query('.//option',$node);
            $option=$selected->item(0); $result[$name]=$option->hasAttribute('value')?$option->getAttribute('value'):$option->textContent;
        } else $result[$name]=$node->getAttribute('value');
    }
    return $result;
}
function post_action(string $page,string $action,array $data=[]): array {
    global $csrf;
    return request('index.php?page='.$page,array_merge(['csrf'=>$csrf,'action'=>$action],$data));
}
function scalar(PDO $db,string $sql) { return $db->query($sql)->fetchColumn(); }

$exitCode=0;
try {
    for($attempt=0;$attempt<30;$attempt++) {
        try { $login=request('index.php?page=login'); break; } catch(RuntimeException $e) { usleep(100000); }
    }
    if(!isset($login)) throw new RuntimeException('The PHP test server did not start.');
    check($login['status']===200 && str_contains($login['body'],'Set up your store'),'Fresh installation did not show owner setup');
    $csrf=value($login['body'],'csrf');
    $db=new PDO('sqlite:'.$runtime.'/database/pospro.sqlite');
    $db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    foreach(['products','orders','order_items','movements','users'] as $table) check((int)scalar($db,'SELECT COUNT(*) FROM '.$table)===0,'Fresh database seeded '.$table);
    $setup=['name'=>'Alex Carter','store_name'=>'PHP Test Store','email'=>'alex@pospro.com','password'=>'PosPro2026!','password_confirmation'=>'different'];
    $mismatch=post_action('setup','setup',$setup);
    check(str_contains($mismatch['body'],'passwords do not match'),'Setup accepted mismatched passwords');
    check((int)scalar($db,'SELECT COUNT(*) FROM users')===0,'Invalid setup created an account');
    check(!str_contains($mismatch['body'],'value="PosPro2026!"'),'Setup reflected a password');
    $setup['password_confirmation']=$setup['password'];
    $dashboard=post_action('setup','setup',$setup);
    check(str_contains($dashboard['body'],'<h1>Good morning, Alex!</h1>'),'Owner setup failed');
    check(str_contains($dashboard['body'],'₱0.00') && str_contains($dashboard['body'],'PHT'),'Dashboard does not show pesos and Philippine time');
    check((int)scalar($db,'SELECT COUNT(*) FROM users')===1,'Setup created sample staff');
    post_action('setup','setup',array_merge($setup,['email'=>'intruder@example.com']));
    check((int)scalar($db,'SELECT COUNT(*) FROM users')===1,'Completed setup allowed another owner');
    $logout=post_action('dashboard','logout');
    $csrf=value($logout['body'],'csrf');
    $invalid=post_action('login','login',['email'=>'alex@pospro.com','password'=>'wrong']);
    check(str_contains($invalid['body'],'email or password is incorrect'),'Invalid login was not rejected');
    $dashboard=post_action('login','login',['email'=>'alex@pospro.com','password'=>'PosPro2026!','remember'=>1]);
    check(str_contains($dashboard['body'],'<h1>Good morning, Alex!</h1>'),'Sign-in failed');
    $csrf=value($dashboard['body'],'csrf');
    $initialOrders=(int)scalar($db,'SELECT COUNT(*) FROM orders');
    echo "PASS: PHP sign-in, validation and sessions\n";

    foreach(['dashboard','pos','products','orders','inventory','reports','staff','settings'] as $page) {
        $response=request('index.php?page='.$page);
        check($response['status']===200,$page.' returned an error');
        check(dom($response['body'])->query('//main[@id="content"]//h1')->length===1,$page.' was not server-rendered');
        check(str_contains($response['body'],'assets/css/readability.css'),$page.' is missing the established visual stylesheet');
        check(!str_contains($response['body'],'receipt-success.css'),$page.' loads payment-success styles outside the completed-payment screen');
        $scripts=dom($response['body'])->query('//script');
        check($scripts->length===($page==='pos'?1:0),$page.' has unexpected scripts');
        if($page==='pos') {
            check($scripts->item(0)->getAttribute('src')==='assets/js/checkout-scanner.js' && $scripts->item(0)->hasAttribute('defer'),'Checkout does not load the scanner listener');
            $nonce=$scripts->item(0)->getAttribute('nonce');
            check($nonce!=='' && str_contains($response['headers']['content-security-policy']??'',"script-src 'nonce-".$nonce."'"),'Browser policy blocks the scanner listener');
        } else check(str_contains($response['headers']['content-security-policy']??'',"script-src 'none'"),$page.' unexpectedly allows scripts');
        check(!preg_match('/\bon(?:click|change|submit)\s*=/i',$response['body']),$page.' contains inline event handlers');
    }
    echo "PASS: All screens render as HTML; scanner enhancement is checkout-only\n";
    foreach(['dashboard','inventory','reports'] as $page) {
        foreach([7=>7,30=>(int)date('t'),365=>12] as $range=>$buckets) {
            $response=request('index.php?page='.$page.'&period='.$range);
            $xp=dom($response['body']);
            check($xp->query('//form[@method="get"]//button[@name="period" and @type="submit"]')->length===3,'Missing single-click week/month/year controls');
            check($xp->query('//button[@name="period" and @value="'.$range.'" and @aria-pressed="true"]')->length===1,'Selected period is not indicated');
            check($xp->query('//form[@class="date-form"]//input[@name="date"]')->length===0,'Current view froze the date instead of using the current Philippine calendar period');
            check($xp->query('//details[@class="chart-data"]//tbody/tr')->length===$buckets,$page.' has wrong calendar buckets');
            check(str_contains($response['body'],$page==='inventory'?'No stock movements in this period':'No sales in this period'),'Empty chart invented activity');
        }
    }
    check((int)scalar($db,'SELECT COUNT(*) FROM products')===0 && (int)scalar($db,'SELECT COUNT(*) FROM orders')===0,'Reload seeded sample data');
    $historic=request('index.php?page=reports&period=30&date=2024-02-15');
    check(str_contains($historic['body'],'February 2024'),'Historical period caption incorrect');
    check(dom($historic['body'])->query('//details[@class="chart-data"]//tbody/tr')->length===29,'Leap month did not render 29 days');
    check(str_contains($historic['body'],'type=sales&amp;period=30&amp;date=2024-02-15'),'Export lost reporting date');
    $year=request('index.php?page=reports&period=365&date=2024-02-15');
    check(str_contains($year['body'],'date=2023-01-01') && str_contains($year['body'],'date=2025-01-01'),'Year navigation is incorrect');
    $rangeForm=dom($historic['body'])->query('//form[@class="date-form"]')->item(0);
    $monthToYear=[];
    foreach(dom($historic['body'])->query('//form[@class="date-form"]//input[@type="hidden"]') as $hidden) $monthToYear[$hidden->getAttribute('name')]=$hidden->getAttribute('value');
    $monthToYear['period']='365';
    $clicked=request($rangeForm->getAttribute('action').'?'.http_build_query($monthToYear));
    check(dom($clicked['body'])->query('//details[@class="chart-data"]//tbody/tr')->length===12,'Single-click Year did not update the chart');
    check(str_contains($clicked['body'],'date=2023-01-01'),'Switching periods lost the historical anchor');
    check(!str_contains($rangeForm->textContent,'Apply'),'Period controls still need an Apply step');
    $currentLink=dom($clicked['body'])->query('//a[contains(@class,"period-current")]')->item(0);
    check(!str_contains($currentLink->getAttribute('href'),'date='),'Current period link contains a frozen date');
    $current=request($currentLink->getAttribute('href'));
    check(str_contains($current['body'],date('Y').' · PHT'),'Current year did not reset to the Philippine calendar year');
    $filteredRange=request('index.php?page=orders&q=test&status=Completed&period=30&date=2024-02-15');
    $filteredXPath=dom($filteredRange['body']);
    check($filteredXPath->query('//form[@class="date-form"]//input[@name="q" and @value="test"]')->length===1,'Period changes lost the order search');
    check($filteredXPath->query('//form[@class="date-form"]//input[@name="status" and @value="Completed"]')->length===1,'Period changes lost the status filter');
    echo "PASS: Single-click report periods, historical navigation and automatic current ranges\n";
    require $root.'/tests/reporting.php';
    verify_reporting();
    echo "PASS: Empty installation, week/month/year charts, leap years and reporting boundaries\n";
    require $root.'/tests/fixtures.php';
    load_checkout_fixtures($db);

    $noCsrf=request('index.php?page=products',['action'=>'product_save'],null,false);
    check($noCsrf['status']===403,'CSRF validation failed');
    foreach(['storage/database/pospro.sqlite','storage/sessions/','app/Services/checkout.php','config/app.php','database/schema.php','resources/views/settings/index.php','tests/run.php','scripts/empty-store.php'] as $private) check(request($private,null,null,false)['status']===403,'Private path accessible: '.$private);
    foreach(['assets/css/base.css','assets/css/app.css','assets/css/readability.css','assets/css/receipt-success.css','assets/js/receipt-print.js','assets/js/checkout-scanner.js','assets/js/product-stock-scanner.js','assets/js/payment-change.js','assets/images/favicon.svg','assets/images/pos-terminal.svg','assets/images/products/mug.svg'] as $asset) check(request($asset,null,null,false)['status']===200,'Asset not found: '.$asset);
    echo "PASS: CSRF protection and private file access\n";

    $scannerPage=request('index.php?page=pos');
    $scannerXPath=dom($scannerPage['body']);
    check($scannerXPath->query('//form[@id="scan-code"]//input[@name="product_code" and @autofocus]')->length===1,'Scanner input is not ready for scans');
    post_action('pos','cart_scan',['product_code'=>'cof-001']);
    $scanned=post_action('pos','cart_scan',['product_code'=>'COF-001']);
    check(dom($scanned['body'])->query('//input[@name="quantities[6]" and @value="2"]')->length===1,'Repeated scans did not increase the order quantity');
    check(str_contains($scanned['body'],'Code: COF-001'),'Current order does not show the product code');
    $unknown=post_action('pos','cart_scan',['product_code'=>'NOT-A-REAL-CODE']);
    check(str_contains($unknown['body'],'No product matches code'),'Unknown scan did not show a useful error');
    check(dom($unknown['body'])->query('//input[@name="quantities[6]" and @value="2"]')->length===1,'Unknown scan changed the current order');
    $outOfStockScan=post_action('pos','cart_scan',['product_code'=>'CHO-001']);
    check(str_contains($outOfStockScan['body'],'no more stock available'),'Out-of-stock scan was accepted');
    post_action('pos','cart_clear');
    echo "PASS: Scanner and manual product-code entry update the current order safely\n";

    foreach([6,6,7,8,9] as $id) post_action('pos','cart_add',['id'=>$id]);
    $pos=request('index.php?page=pos');
    check(str_contains($pos['body'],'₱28.62'),'Cart total is wrong');
    $payment=post_action('pos','prepare_payment',['customer'=>'PHP Test Customer']);
    check(str_contains($payment['body'],'<h1>Payment</h1>'),'Payment page failed');
    check(str_contains($payment['body'],'<span>₱</span>'),'Cash input still uses a dollar symbol');
    $paymentXPath=dom($payment['body']);
    check($paymentXPath->query('//script[@src="assets/js/payment-change.js" and @data-total]')->length===1,'Live change calculator was not loaded');
    check($paymentXPath->query('//button[@id="use-exact-amount"]')->length===1,'Exact-amount control is missing');
    check($paymentXPath->query('//*[@name="action" and @value="calculate_payment"] | //a[contains(.,"Preview Receipt")]')->length===0,'Removed payment controls are still visible');
    $token=value($payment['body'],'token'); $quote=value($payment['body'],'quote');
    $calculated=post_action('payment','calculate_payment',['payment'=>'Cash','received'=>'30.00']);
    check(str_contains($calculated['body'],'id="change-value" class="green">₱1.38'),'PHP change calculation is wrong');
    $payload=['payment'=>'Cash','received'=>'1.00','token'=>$token,'quote'=>$quote];
    $underpaid=post_action('payment','complete_payment',$payload);
    check(str_contains($underpaid['body'],'amount received is less'),'Underpayment was not rejected');
    check((int)scalar($db,'SELECT COUNT(*) FROM orders')===$initialOrders,'Invalid payment created an order');
    $payload['received']='30.00';
    $receipt=post_action('payment','complete_payment',$payload);
    $orderId=(int)scalar($db,"SELECT id FROM orders WHERE customer='PHP Test Customer'");
    check($orderId>0,'Checkout did not save an order');
    check((int)scalar($db,'SELECT total FROM orders WHERE id='.$orderId)===2862,'Saved total is wrong');
    check(str_ends_with(scalar($db,'SELECT created_at FROM orders WHERE id='.$orderId),'+08:00'),'Checkout saved a timestamp outside Philippine time');
    check((int)scalar($db,'SELECT stock FROM products WHERE id=6')===62,'Stock was not reduced');
    $successXPath=dom($receipt['body']);
    check($successXPath->query('//section[@data-print-experience and @aria-labelledby="payment-success-title"]')->length===1,'Completed checkout did not render the payment-success experience');
    check($successXPath->query('//section[@data-print-experience and @data-auto-print="1"]')->length===1,'Completed checkout did not request automatic receipt printing');
    check($successXPath->query('//a[@data-print-receipt and contains(@href,"print=1")]')->length===1,'Payment-success screen has no print-ready fallback');
    check($successXPath->query('//*[@data-pause-receipt or @data-replay-receipt]')->length===0,'Receipt animation still exposes automatic replay controls');
    check($successXPath->query('//link[starts-with(@href,"assets/css/receipt-success.css?v=")]')->length===1,'Payment-success styles were not isolated to their own stylesheet');
    check($successXPath->query('//script[starts-with(@src,"assets/js/receipt-print.js?v=") and @defer]')->length===1,'Receipt print enhancement was not loaded after payment');
    $receiptScript=$successXPath->query('//script[starts-with(@src,"assets/js/receipt-print.js?v=")]')->item(0);
    $receiptNonce=$receiptScript->getAttribute('nonce');
    check($receiptNonce!=='' && str_contains($receipt['headers']['content-security-policy']??'',$receiptNonce),'Browser policy blocks the receipt animation');
    check(str_contains(file_get_contents($root.'/assets/css/receipt-success.css'),'.flash, .site-footer'),'Printed payment receipt still includes application chrome');
    check(is_file($root.'/scripts/start-pos-kiosk.bat'),'Dedicated kiosk-printing launcher is missing');
    $savedReceipt=request('index.php?page=receipt&id='.$orderId);
    check(!str_contains($savedReceipt['body'],'data-print-experience') && !str_contains($savedReceipt['body'],'receipt-print.js') && !str_contains($savedReceipt['body'],'receipt-success.css'),'Order history receipt incorrectly replayed the payment-success experience');
    $refreshedSuccess=request('index.php?page=receipt&id='.$orderId.'&completed=1');
    check(dom($refreshedSuccess['body'])->query('//section[@data-print-experience and @data-auto-print="0"]')->length===1,'Refreshing a completed order would print another receipt');
    check(str_contains($receipt['body'],'₱1.38'),'Receipt does not show correct change');
    post_action('payment','complete_payment',$payload);
    check((int)scalar($db,'SELECT COUNT(*) FROM orders')===$initialOrders+1,'Repeated payment created a duplicate order');
    check(str_contains(request('index.php?page=orders&q='.$orderId)['body'],'#'.$orderId),'Order not visible after page reload');
    echo "PASS: Session cart, ₱28.62 checkout, ₱1.38 change, stock update, persistence and duplicate protection\n";

    $product=post_action('products&edit=0','product_save',['id'=>0,'name'=>'PHP Canvas Tote','sku'=>'PHP-TOTE-001','category'=>'Apparel','price'=>'15.50','stock'=>10,'active'=>1]);
    $productId=(int)scalar($db,"SELECT id FROM products WHERE sku='PHP-TOTE-001'");
    check($productId>0,'Product creation failed');
    post_action('products&edit=0','product_save',['id'=>0,'name'=>'Generated Code Product','sku'=>'','category'=>'Apparel','price'=>'10.00','stock'=>5,'active'=>1]);
    $generatedCode=(string)scalar($db,"SELECT sku FROM products WHERE name='Generated Code Product'");
    check((bool)preg_match('/^POS-\d{6}(?:-\d+)?$/D',$generatedCode),'Blank product code was not generated safely');
    $duplicate=post_action('products&edit=0','product_save',['id'=>0,'name'=>'Duplicate Code Product','sku'=>strtolower($generatedCode),'category'=>'Apparel','price'=>'10.00','stock'=>5,'active'=>1]);
    check(str_contains($duplicate['body'],'product code is already in use'),'Product codes are not unique regardless of letter case');
    $productForm=request('index.php?page=products&edit='.$productId);
    check(str_contains($productForm['body'],'Price (₱)'),'Product price field does not label pesos');
    $productXPath=dom($productForm['body']);
    check($productXPath->query('//input[@name="sku" and @aria-describedby="barcode-help barcode-status"]')->length===1,'Product barcode field is not scan-ready');
    check($productXPath->query('//button[@id="toggle-stock-scan" and @aria-pressed="false"]')->length===1,'Product form has no optional stock scan counter');
    check($productXPath->query('//input[@name="supplier"] | //input[@name="reorder_level"]')->length===0,'Removed product fields are still rendered');
    check($productXPath->query('//script[@src="assets/js/product-stock-scanner.js" and @defer]')->length===1,'Product stock scanner was not loaded');
    $productValues=form_values($productForm['body'],'product_save');
    $productValues['price']='18.50';
    request('index.php?page=products&edit='.$productId,$productValues);
    check((int)scalar($db,'SELECT price FROM products WHERE id='.$productId)===1850,'Product editing failed');
    $search=request('index.php?page=products&q=PHP-TOTE&category=Apparel&status=Active');
    check(dom($search['body'])->query('//tbody/tr')->length===1,'Product filtering failed');
    post_action('inventory&adjust='.$productId,'stock_adjust',['id'=>$productId,'quantity'=>20,'reason'=>'PHP test delivery']);
    check((int)scalar($db,'SELECT stock FROM products WHERE id='.$productId)===30,'Stock adjustment failed');
    $stale=request('index.php?page=products&edit='.$productId,$productValues);
    check(str_contains($stale['body'],'Stock changed while you were editing'),'Stale catalog edit overwrote stock');
    $negative=post_action('inventory&adjust='.$productId,'stock_adjust',['id'=>$productId,'quantity'=>-1000,'reason'=>'Invalid removal']);
    check((int)scalar($db,'SELECT stock FROM products WHERE id='.$productId)===30,'Negative stock was permitted');
    echo "PASS: Product forms, filtering, stock movements, stale-edit and negative-stock protection\n";

    $settingsPage=request('index.php?page=settings'); $settingsValues=form_values($settingsPage['body'],'settings_save');
    $settingsValues['store_name']='PHP Test Store'; $settingsValues['tax_rate']='10'; $settingsValues['paper']='58mm'; $settingsValues['print_barcode']='1';
    request('index.php?page=settings',$settingsValues);
    $saved=json_decode(scalar($db,'SELECT value FROM settings WHERE id=1'),true);
    check($saved['store_name']==='PHP Test Store' && $saved['tax_rate']===10,'Settings were not saved');
    $print=request('index.php?page=receipt&id='.$orderId.'&print=1');
    check(str_contains($print['body'],'paper-58mm'),'Print layout not applied');
    check(str_contains($print['body'],'₱28.62') && str_contains($print['body'],'PHT'),'Printed receipt does not use pesos and Philippine time');
    $printXPath=dom($print['body']);
    check($printXPath->query('//div[contains(@class,"receipt-modern")]')->length===1,'Modern thermal receipt layout was not rendered');
    check($printXPath->query('//section[@aria-label="Order information"]')->length===1,'Receipt is missing cashier and order information');
    check($printXPath->query('//section[@aria-label="Payment information"]')->length===1,'Receipt is missing payment information');
    check(str_contains($print['body'],'Tax (10%)'),'Receipt does not show the configured tax rate');
    check(str_contains($print['body'],'Order barcode '.$orderId),'Server barcode missing');
    check(!str_contains($print['body'],'<script'),'Printing requires JavaScript');
    foreach(['Card','GCash'] as $method) {
        post_action('pos','cart_add',['id'=>6]);
        $pay=post_action('pos','prepare_payment');
        $external=['payment'=>$method,'token'=>value($pay['body'],'token'),'quote'=>value($pay['body'],'quote'),'reference'=>'','confirmed'=>1];
        $rejected=post_action('payment','complete_payment',$external);
        check(str_contains($rejected['body'],'Confirm the external payment'),'External payment without reference was accepted');
        $external['reference']='PHP-REF-'.$method;
        post_action('payment','complete_payment',$external);
        $externalTotal=(int)scalar($db,"SELECT total FROM orders WHERE reference='PHP-REF-".$method."'");
        check($externalTotal===495,'External payment or configured tax failed');
    }
    echo "PASS: Settings, configured tax, receipt layout/barcode, Card and GCash payment recording\n";

    $stockBefore=(int)scalar($db,'SELECT stock FROM products WHERE id=7');
    $unconfirmed=post_action('receipt&id='.$orderId.'&refund=1','refund',['id'=>$orderId]);
    check(str_contains($unconfirmed['body'],'Confirm that you returned'),'Unconfirmed refund accepted');
    post_action('receipt&id='.$orderId.'&refund=1','refund',['id'=>$orderId,'confirmed'=>1]);
    check(scalar($db,'SELECT status FROM orders WHERE id='.$orderId)==='Refunded','Refund not recorded');
    check((int)scalar($db,'SELECT stock FROM products WHERE id=7')===$stockBefore+1,'Refund did not restore stock');
    post_action('receipt&id='.$orderId.'&refund=1','refund',['id'=>$orderId,'confirmed'=>1]);
    check((int)scalar($db,'SELECT stock FROM products WHERE id=7')===$stockBefore+1,'Duplicate refund restored stock again');
    echo "PASS: Confirmed refunds restore stock exactly once\n";

    post_action('staff&edit=0','staff_save',['id'=>0,'name'=>'PHP Cashier','email'=>'phpcashier@example.com','role'=>'Cashier','active'=>1,'password'=>'PHPTestPassword123!']);
    post_action('staff&edit=0','staff_save',['id'=>0,'name'=>'PHP Stock','email'=>'phpstock@example.com','role'=>'Stock Associate','active'=>1,'password'=>'PHPTestPassword123!']);
    $cashierId=(int)scalar($db,"SELECT id FROM users WHERE email='phpcashier@example.com'");
    check($cashierId>0,'Staff creation failed');
    $cashierCookies=$runtime.'/cashier.cookies'; $cashierLogin=request('index.php?page=login',null,$cashierCookies);
    $cashierCsrf=value($cashierLogin['body'],'csrf');
    $cashierDashboard=request('index.php?page=login',['csrf'=>$cashierCsrf,'action'=>'login','email'=>'phpcashier@example.com','password'=>'PHPTestPassword123!'],$cashierCookies);
    check(str_contains($cashierDashboard['body'],'<h1>POS / Checkout</h1>'),'Cashier did not land on checkout');
    foreach(['dashboard','products','orders','inventory','reports','staff','settings'] as $restrictedPage) check(request('index.php?page='.$restrictedPage,null,$cashierCookies)['status']===403,'Cashier can access '.$restrictedPage);
    check(request('index.php?page=staff',null,$cashierCookies)['status']===403,'Cashier can access staff screen');
    $stock=(int)scalar($db,'SELECT stock FROM products WHERE id=1');
    request('index.php?page=inventory',['csrf'=>$cashierCsrf,'action'=>'stock_adjust','id'=>1,'quantity'=>20,'reason'=>'Unauthorized'],$cashierCookies);
    check((int)scalar($db,'SELECT stock FROM products WHERE id=1')===$stock,'Cashier changed inventory');
    post_action('staff&edit=1','staff_save',['id'=>1,'name'=>'Alex Carter','email'=>'alex@pospro.com','role'=>'Cashier','active'=>0]);
    check(scalar($db,'SELECT role FROM users WHERE id=1')==='Admin','Admin removed own access');
    $stockCookies=$runtime.'/stock.cookies'; $stockLogin=request('index.php?page=login',null,$stockCookies);
    $stockCsrf=value($stockLogin['body'],'csrf');
    $stockHome=request('index.php?page=login',['csrf'=>$stockCsrf,'action'=>'login','email'=>'phpstock@example.com','password'=>'PHPTestPassword123!'],$stockCookies);
    check(str_contains($stockHome['body'],'<h1>Products</h1>'),'Stock associate did not land on products');
    foreach(['dashboard','pos','orders','reports','staff','settings'] as $restrictedPage) check(request('index.php?page='.$restrictedPage,null,$stockCookies)['status']===403,'Stock associate can access '.$restrictedPage);
    check(request('index.php?page=products',null,$stockCookies)['status']===200 && request('index.php?page=inventory',null,$stockCookies)['status']===200,'Stock associate cannot access stock screens');
    echo "PASS: Staff sign-in and server-side permissions\n";

    // Existing UTC timestamps must export in local time without changing the instant.
    $utcOrder=$db->query("SELECT id,created_at FROM orders WHERE status='Completed' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $utcDate=(new DateTimeImmutable($utcOrder['created_at']))->setTimezone(new DateTimeZone('UTC'))->format('c');
    $db->prepare('UPDATE orders SET created_at=? WHERE id=?')->execute([$utcDate,$utcOrder['id']]);
    $export=request('index.php?page=export&type=sales&period=0');
    check(str_contains($export['headers']['content-type']??'','text/csv'),'Sales export did not return CSV');
    check(str_contains($export['body'],'Total (PHP)') && str_contains($export['body'],'Date (PHT)'),'Sales export does not identify currency and time zone');
    check(str_contains($export['body'],date('c',strtotime($utcDate))) && !str_contains($export['body'],$utcDate),'Export did not convert an existing UTC timestamp to Philippine time');
    check(str_contains($export['body'],'PHP-REF')===false,'Unexpected payment reference in sales export');
    $selected=request('index.php?page=export&type=products&scope=selected&ids%5B%5D='.$productId);
    check(str_contains($selected['body'],'Price (PHP)'),'Product export does not identify pesos');
    check(str_contains($selected['body'],'PHP Canvas Tote')&&!str_contains($selected['body'],'Ceramic Coffee Mug'),'Selected export is incorrect');
    post_action('pos','cart_add',['id'=>1]);
    $cartPage=request('index.php?page=pos');
    check(str_contains($cartPage['body'],'name="quantities[1]"'),'Session cart did not survive navigation');
    $updated=post_action('pos','prepare_payment',['quantities'=>[1=>2],'customer'=>'Edited cart']);
    check(str_contains($updated['body'],'₱26.40'),'Checkout ignored submitted quantity edits');
    post_action('pos','cart_clear');
    $outOfStock=post_action('pos','cart_add',['id'=>10]);
    check(str_contains($outOfStock['body'],'no more stock available'),'Out-of-stock product could be added');
    post_action('pos','cart_add',['id'=>1]);
    $oldPayment=post_action('pos','prepare_payment');
    $oldPayload=['payment'=>'Cash','received'=>'20.00','token'=>value($oldPayment['body'],'token'),'quote'=>value($oldPayment['body'],'quote')];
    request('index.php?page=pos',['csrf'=>$cashierCsrf,'action'=>'cart_add','id'=>6],$cashierCookies);
    $managerHash=scalar($db,'SELECT password FROM users WHERE id=1');
    $beforeResetOrders=(int)scalar($db,'SELECT COUNT(*) FROM orders');
    $insertSample=$db->prepare('INSERT INTO users(name,email,password,role,active) VALUES(?,?,?,?,1)');
    foreach([['Jamie Smith','jamie@pospro.com','Cashier'],['Morgan Reed','morgan@pospro.com','Stock Associate'],['Taylor Park','taylor@pospro.com','Cashier']] as $sample) {
        $insertSample->execute([$sample[0],$sample[1],password_hash('TestOnlyPassword!',PASSWORD_DEFAULT),$sample[2]]);
    }
    $reset=proc_open([PHP_BINARY,'scripts/empty-store.php','--confirm-empty-store'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$resetPipes,$root,$environment,['bypass_shell'=>true,'create_no_window'=>true]);
    if(!is_resource($reset)) throw new RuntimeException('Could not test the reset command');
    fclose($resetPipes[0]);
    $resetOutput=stream_get_contents($resetPipes[1]); fclose($resetPipes[1]);
    $resetErrors=stream_get_contents($resetPipes[2]); fclose($resetPipes[2]);
    check(proc_close($reset)===0,'Reset failed: '.$resetErrors);
    $resetResult=json_decode($resetOutput,true,512,JSON_THROW_ON_ERROR);
    check(is_file($resetResult['backup']),'Reset did not create a backup');
    $backupDb=new PDO('sqlite:'.$resetResult['backup']);
    check((int)scalar($backupDb,'SELECT COUNT(*) FROM orders')===$beforeResetOrders,'Backup lost order records');
    check((int)scalar($backupDb,'SELECT COUNT(*) FROM products')===14,'Backup lost product records');
    check(scalar($backupDb,'PRAGMA integrity_check')==='ok','Backup is not a valid database');
    foreach(['products','orders','order_items','movements'] as $table) check((int)scalar($db,'SELECT COUNT(*) FROM '.$table)===0,'Reset left '.$table.' records');
    check((int)scalar($db,'SELECT COUNT(*) FROM users')===3,'Reset removed real accounts or kept sample staff');
    check(scalar($db,'SELECT password FROM users WHERE id=1')===$managerHash,'Reset changed the owner password');
    $resetPos=request('index.php?page=pos');
    check(str_contains($resetPos['body'],'Your order is empty') && !str_contains($resetPos['body'],'name="quantities['),'Reset left a saved owner cart');
    check(str_contains(request('index.php?page=pos',null,$cashierCookies)['body'],'Your order is empty'),'Reset left another staff member’s saved cart');
    post_action('payment','complete_payment',$oldPayload);
    check((int)scalar($db,'SELECT COUNT(*) FROM orders')===0,'A stale payment created an order after reset');
    request('index.php?page=dashboard');
    check((int)scalar($db,'SELECT COUNT(*) FROM products')===0,'Reset records came back after a reload');
    echo "PASS: Store reset, consistent backup, preserved accounts and invalidated saved carts\n";
    $logout=post_action('dashboard','logout');
    check(str_contains($logout['body'],'id="login-form"'),'Sign-out failed');
    check(str_contains(request('index.php?page=orders')['body'],'id="login-form"'),'Anonymous access to orders');
    echo "PASS: PHP CSV exports, quantity updates, stock checks and sign-out\n";

    check($before===(is_file($storeConfig['database'])?hash_file('sha256',$storeConfig['database']):null),'Tests changed the store database');
    $log=file_get_contents($runtime.'/server.log');
    if(is_file($runtime.'/logs/application.log')) $log.=file_get_contents($runtime.'/logs/application.log');
    check(!preg_match('/PHP (?:Warning|Fatal error|Parse error|Notice)/',$log),'PHP runtime error: '.$log);
    echo "PASS: Existing store data unchanged; no PHP runtime errors\n";
    echo "\nAll $assertions assertions passed.\n";
} catch(Throwable $error) {
    $exitCode=1; fwrite(STDERR,"FAIL: ".$error->getMessage()."\n".$error->getTraceAsString()."\nLogs: $runtime/server.log\n");
} finally {
    proc_terminate($process); proc_close($process);
}
exit($exitCode);
