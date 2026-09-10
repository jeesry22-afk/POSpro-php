<?php
declare(strict_types=1);

// Run explicitly from the command line; never called during page loads.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$config = require dirname(__DIR__).'/config/app.php';
date_default_timezone_set($config['timezone']);
if (!is_file($config['database'])) exit("No store database exists. New stores already start empty.\n");
$db = new PDO('sqlite:'.$config['database'], null, null, [
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
]);
$db->exec('PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000;');
$counts = function() use ($db): array {
    $counts = [];
    foreach (['products','orders','order_items','movements','users'] as $table) {
        $counts[$table] = (int)$db->query('SELECT COUNT(*) FROM '.$table)->fetchColumn();
    }
    return $counts;
};
if (($argv[1] ?? '') !== '--confirm-empty-store') {
    echo json_encode(['database'=>$config['database'], 'counts'=>$counts()], JSON_PRETTY_PRINT)."\n";
    echo "To back up and clear store records: php scripts/empty-store.php --confirm-empty-store\n";
    exit;
}
$backupDirectory = $config['storage'].'/backups';
if (!is_dir($backupDirectory)) mkdir($backupDirectory, 0700, true);
$backup = $backupDirectory.'/before-empty-store-'.date('Ymd-His').'-'.bin2hex(random_bytes(3)).'.sqlite';
$before = $counts();
$db->exec('VACUUM INTO '.$db->quote($backup));
require_once $config['root'].'/database/schema.php';
initialize_database($db);
$db->exec('BEGIN IMMEDIATE');
try {
    foreach (['order_items','movements','orders','products'] as $table) $db->exec('DELETE FROM '.$table);
    // Only remove the original sample employees. Preserve the owner and other accounts.
    $remove = $db->prepare('DELETE FROM users WHERE name=? AND email=? AND role=?');
    foreach ([
        ['Jamie Smith','jamie@pospro.com','Cashier'],
        ['Morgan Reed','morgan@pospro.com','Stock Associate'],
        ['Taylor Park','taylor@pospro.com','Cashier'],
    ] as $sample) $remove->execute($sample);
    $settings = json_decode($db->query('SELECT value FROM settings WHERE id=1')->fetchColumn(), true, 512, JSON_THROW_ON_ERROR);
    foreach ([
        'store_name'=>["Alex’s General Store", "Alex's General Store"],
        'email'=>['alex@pospro.com'],
        'address'=>["123 Main Street\nSpringfield, CA 90210"],
        'phone'=>['(555) 123-4567'],
    ] as $key=>$samples) {
        if (in_array($settings[$key] ?? '', $samples, true)) $settings[$key] = '';
    }
    $db->prepare('UPDATE settings SET value=? WHERE id=1')->execute([json_encode($settings, JSON_THROW_ON_ERROR)]);
    $db->prepare('UPDATE app_meta SET value=? WHERE key=?')->execute([bin2hex(random_bytes(16)), 'data_revision']);
    $db->exec('COMMIT');
} catch (Throwable $error) {
    $db->exec('ROLLBACK');
    fwrite(STDERR, "Nothing was cleared: ".$error->getMessage()."\nBackup: ".$backup."\n");
    exit(1);
}
echo json_encode(['backup'=>$backup, 'before'=>$before, 'after'=>$counts(), 'accounts'=>'Owner and other non-sample accounts preserved.'], JSON_PRETTY_PRINT)."\n";
