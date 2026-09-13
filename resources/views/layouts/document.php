<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#20569a">
    <title><?= e($titles[$page]) ?> · POSPro</title>
    <link rel="icon" href="assets/images/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/css/base.css">
    <link rel="stylesheet" href="assets/css/app.css">
    <?php if(!empty($paymentSuccess)): ?><script src="assets/js/receipt-print.js" defer></script><?php endif ?>
</head>
<body>
<?php if (!$user): require $config['views'] . '/auth/login.php'; else: require __DIR__ . '/app.php'; endif ?>
</body>
</html>
