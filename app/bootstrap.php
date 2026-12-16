<?php

require __DIR__ . '/vendor/saas-core/core/autoload.php';

spl_autoload_register(function (string $class): void {
    $prefix = 'CrmSaas\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $path = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Missing app/config.php. Copy app/config.example.php and fill in real credentials.');
}

$config = require $configFile;

$db = \SaasCore\Db::connect($config);
$auth = new \SaasCore\Auth\Auth($db);
$auth->start();
$workspaces = new \SaasCore\Workspace\WorkspaceRepository($db);
$entitlements = new \SaasCore\Entitlements\Entitlements($db);

return [
    'db' => $db,
    'auth' => $auth,
    'workspaces' => $workspaces,
    'entitlements' => $entitlements,
];
