<?php
/**
 * Minimal migration runner for SaasCore.
 * Usage: php core/migrate.php /path/to/config.php
 * The config file must return an array with db_host, db_name, db_user, db_pass.
 */

if ($argc < 2) {
    fwrite(STDERR, "Usage: php core/migrate.php <config.php>\n");
    exit(1);
}

require __DIR__ . '/autoload.php';

$config = require $argv[1];
$pdo = \SaasCore\Db::connect($config);

$migrationsDir = __DIR__ . '/migrations';
$files = glob($migrationsDir . '/*.sql');
sort($files);

foreach ($files as $file) {
    echo "Applying " . basename($file) . "...\n";
    $sql = file_get_contents($file);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
        $pdo->exec($statement);
    }
}

echo "Done.\n";
