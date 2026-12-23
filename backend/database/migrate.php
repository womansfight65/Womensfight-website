<?php
/**
 * Migration runner for WF-Lead CRM's own tables.
 * Usage: php database/migrate.php /path/to/config.php
 * Run core/migrate.php (vendored saas-core) against the same config first.
 */

if ($argc < 2) {
    fwrite(STDERR, "Usage: php database/migrate.php <config.php>\n");
    exit(1);
}

require __DIR__ . '/../app/vendor/saas-core/core/autoload.php';

$config = require $argv[1];
$pdo = \SaasCore\Db::connect($config);

$migrationsDir = __DIR__;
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
