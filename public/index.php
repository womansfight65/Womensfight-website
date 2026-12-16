<?php
/**
 * Front controller for WF-Lead CRM, deployed at public_html/crm-saas/.
 * .htaccess rewrites every request under /crm-saas/ that isn't a real
 * file or /crm-saas/assets/... to this script.
 *
 * Backend code (app/, database/) is manually uploaded, outside git deploy,
 * to public_html/wf-lead-crm-backend/ — a sibling of public_html/crm-saas/,
 * protected by its own .htaccess (Require all denied).
 */

$deps = require __DIR__ . '/../wf-lead-crm-backend/app/bootstrap.php';

use CrmSaas\Http\Controllers\AuthController;
use CrmSaas\Http\Controllers\DashboardController;
use CrmSaas\Http\Controllers\LeadController;
use CrmSaas\Http\Controllers\OnboardingController;
use CrmSaas\Http\Router;
use CrmSaas\Http\WorkspaceContext;
use CrmSaas\Leads\LeadRepository;

$auth = $deps['auth'];
$workspaces = $deps['workspaces'];
$entitlements = $deps['entitlements'];
$leadRepository = new LeadRepository($deps['db']);
$workspaceContext = new WorkspaceContext($auth, $workspaces);

$authController = new AuthController($auth);
$onboardingController = new OnboardingController($auth, $workspaces, $entitlements);
$dashboardController = new DashboardController($workspaceContext, $entitlements, $leadRepository);
$leadController = new LeadController($auth, $workspaceContext, $entitlements, $leadRepository);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/crm-saas/', PHP_URL_PATH);
$path = rtrim((string) $path, '/');
$path = preg_replace('#^/crm-saas#', '', $path);
if ($path === '') {
    $path = '/';
}

$publicRoutes = ['/', '/login', '/register'];
$needsAuth = !in_array($path, $publicRoutes, true);

if ($needsAuth && !$auth->check()) {
    header('Location: /crm-saas/login');
    exit;
}

$router = new Router();

$router->get('/', function () use ($auth) {
    header('Location: ' . ($auth->check() ? '/crm-saas/dashboard' : '/crm-saas/login'));
    exit;
});

$router->get('/login', [$authController, 'showLogin']);
$router->post('/login', [$authController, 'login']);
$router->get('/register', [$authController, 'showRegister']);
$router->post('/register', [$authController, 'register']);
$router->get('/logout', [$authController, 'logout']);

$router->get('/onboarding', [$onboardingController, 'show']);
$router->post('/onboarding', [$onboardingController, 'create']);

$router->get('/dashboard', [$dashboardController, 'show']);

$router->get('/leads', [$leadController, 'index']);
$router->post('/leads/create', [$leadController, 'create']);
$router->get('/leads/show', [$leadController, 'show']);
$router->post('/leads/activity', [$leadController, 'addActivity']);

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $path);
