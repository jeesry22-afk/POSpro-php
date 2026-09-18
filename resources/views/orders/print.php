<?php
$isTest = !empty($receipt['test']);
$backHref = $isTest
    ? url('settings') . '#settings-printer'
    : url('receipt', array_intersect_key($_GET, array_flip(['id', 'preview', 'test'])));
$backLabel = $isTest ? 'Back to Printer Setup' : 'Back to receipt';
?>
<!doctype html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title><?= !empty($receipt['preview'])?'Order Preview':'Receipt #'.(int)$receipt['id'] ?> · POSPro</title><link rel="icon" href="assets/images/branding/pospro-mark.png" type="image/png"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/css/base.css"><link rel="stylesheet" href="assets/css/app.css"></head>
<body class="print-page">
    <div class="print-instructions"><strong>Ready to print</strong><p>Press Ctrl+P (Cmd+P on Mac), or choose Print from your browser's menu. Select your printer and <?= e($settings['paper']) ?> paper.</p><a href="<?= e($backHref) ?>"><?= e($backLabel) ?></a></div>
    <main class="print-sheet paper-<?= e(strtolower($settings['paper'])) ?>"><?php render_receipt($receipt,$settings); ?></main>
</body></html>
