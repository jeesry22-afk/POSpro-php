<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$legacyData = getenv('POSPRO_DATA_DIR') ?: null;
$storage = getenv('POSPRO_STORAGE_DIR') ?: ($legacyData ?: $root . '/storage');

return [
    'root' => $root,
    'timezone' => getenv('POSPRO_TIMEZONE') ?: 'Asia/Manila',
    'currency' => 'PHP',
    'currency_symbol' => '₱',
    'storage' => $storage,
    // Preserve the previous environment override for existing installations.
    'database' => $legacyData && !getenv('POSPRO_STORAGE_DIR')
        ? $legacyData . '/pospro.sqlite'
        : $storage . '/database/pospro.sqlite',
    'sessions' => $storage . '/sessions',
    'logs' => $storage . '/logs',
    'views' => $root . '/resources/views',
];
