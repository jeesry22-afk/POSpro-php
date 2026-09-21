<?php $assetVersion=max(filemtime($config['root'].'/assets/css/base.css'),filemtime($config['root'].'/assets/css/app.css'),filemtime($config['root'].'/assets/css/readability.css'),filemtime($config['root'].'/assets/css/receipt-success.css'),filemtime($config['root'].'/assets/js/receipt-print.js'),filemtime($config['root'].'/assets/js/product-stock-scanner.js'),filemtime($config['root'].'/assets/js/payment-change.js')); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#20569a">
    <title><?= e($titles[$page]) ?> · POSPro</title>
    <link rel="icon" href="assets/images/branding/pospro-mark.png" type="image/png">
    <link rel="apple-touch-icon" href="assets/images/branding/pospro-mark.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/base.css?v=<?= $assetVersion ?>">
    <link rel="stylesheet" href="assets/css/app.css?v=<?= $assetVersion ?>">
    <link rel="stylesheet" href="assets/css/readability.css?v=<?= $assetVersion ?>">
    <?php if(!empty($paymentSuccess)): ?><link rel="stylesheet" href="assets/css/receipt-success.css?v=<?= $assetVersion ?>"><?php endif ?>
    <?php if(!empty($paymentSuccess)): ?><script src="assets/js/receipt-print.js?v=<?= $assetVersion ?>" nonce="<?= e($pageScriptNonce) ?>" defer></script><?php endif ?>
</head>
<body>
<?php if (!$user): require $config['views'] . '/auth/login.php'; else: require __DIR__ . '/app.php'; endif ?>
</body>
</html>
