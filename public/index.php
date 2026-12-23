<?php
/**
 * Front controller for WF-Lead CRM, deployed at public_html/crm-saas/.
 * .htaccess rewrites every request under /crm-saas/ that isn't a real
 * file or /crm-saas/assets/... to this script.
 *
 * Backend code (backend/app/, backend/database/ in this repo) deploys via a
 * second Hostinger "Deploy from GitHub" connection (source: backend/) to
 * public_html/wf-lead-crm-backend/ — a sibling of public_html/crm-saas/,
 * protected by its own .htaccess (Require all denied).
 */

$deps = require __DIR__ . '/../wf-lead-crm-backend/app/bootstrap.php';

use CrmSaas\Accounts\AccountRepository;
use CrmSaas\Http\Controllers\AccountController;
use CrmSaas\Http\Controllers\AuthController;
use CrmSaas\Http\Controllers\JobController;
use CrmSaas\Http\Controllers\LeadController;
use CrmSaas\Http\Controllers\OnboardingController;
use CrmSaas\Http\Controllers\OverviewController;
use CrmSaas\Http\Controllers\ReportController;
use CrmSaas\Http\Controllers\SettingsController;
use CrmSaas\Http\Controllers\TaskController;
use CrmSaas\Http\Controllers\TeamController;
use CrmSaas\Http\Router;
use CrmSaas\Http\WorkspaceContext;
use CrmSaas\Jobs\JobRepository;
use CrmSaas\Leads\LeadRepository;
use CrmSaas\Tasks\TaskRepository;

$auth = $deps['auth'];
$workspaces = $deps['workspaces'];
$entitlements = $deps['entitlements'];
$leadRepository = new LeadRepository($deps['db']);
$accountRepository = new AccountRepository($deps['db']);
$jobRepository = new JobRepository($deps['db']);
$taskRepository = new TaskRepository($deps['db']);
$workspaceContext = new WorkspaceContext($auth, $workspaces);

$authController = new AuthController($auth);
$onboardingController = new OnboardingController($auth, $workspaces, $entitlements);
$overviewController = new OverviewController($workspaceContext, $entitlements, $leadRepository, $accountRepository, $jobRepository);
$leadController = new LeadController($auth, $workspaceContext, $entitlements, $leadRepository, $accountRepository);
$accountController = new AccountController($auth, $workspaceContext, $entitlements, $accountRepository, $leadRepository, $jobRepository);
$reportController = new ReportController($workspaceContext, $entitlements, $leadRepository);
$jobController = new JobController($auth, $workspaceContext, $entitlements, $jobRepository, $leadRepository, $accountRepository);
$taskController = new TaskController($auth, $workspaceContext, $entitlements, $taskRepository, $leadRepository);
$teamController = new TeamController($auth, $workspaceContext, $entitlements, $workspaces);
$settingsController = new SettingsController($auth, $workspaceContext, $entitlements, $workspaces);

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
    header('Location: ' . ($auth->check() ? '/crm-saas/overview' : '/crm-saas/login'));
    exit;
});

$router->get('/login', [$authController, 'showLogin']);
$router->post('/login', [$authController, 'login']);
$router->get('/register', [$authController, 'showRegister']);
$router->post('/register', [$authController, 'register']);
$router->get('/logout', [$authController, 'logout']);

$router->get('/onboarding', [$onboardingController, 'show']);
$router->post('/onboarding', [$onboardingController, 'create']);

$router->get('/overview', [$overviewController, 'show']);
$router->get('/dashboard', function () {
    header('Location: /crm-saas/overview');
    exit;
});

$router->get('/leads', [$leadController, 'index']);
$router->post('/leads/create', [$leadController, 'create']);
$router->get('/leads/show', [$leadController, 'show']);
$router->post('/leads/activity', [$leadController, 'addActivity']);
$router->get('/leads/edit', [$leadController, 'edit']);
$router->post('/leads/update', [$leadController, 'update']);
$router->post('/leads/convert', [$leadController, 'convertToCustomer']);
$router->post('/leads/delete', [$leadController, 'delete']);

$router->get('/accounts', [$accountController, 'index']);
$router->post('/accounts/create', [$accountController, 'create']);
$router->get('/accounts/show', [$accountController, 'show']);
$router->get('/accounts/edit', [$accountController, 'edit']);
$router->post('/accounts/update', [$accountController, 'update']);
$router->post('/accounts/delete', [$accountController, 'delete']);

$router->get('/reports', [$reportController, 'show']);

$router->get('/jobs', [$jobController, 'index']);
$router->post('/jobs/create', [$jobController, 'create']);
$router->get('/jobs/edit', [$jobController, 'edit']);
$router->post('/jobs/update', [$jobController, 'update']);
$router->post('/jobs/delete', [$jobController, 'delete']);

$router->get('/tasks', [$taskController, 'index']);
$router->post('/tasks/create', [$taskController, 'create']);
$router->post('/tasks/update', [$taskController, 'update']);
$router->post('/tasks/move', [$taskController, 'move']);
$router->post('/tasks/delete', [$taskController, 'delete']);

$router->get('/team', [$teamController, 'index']);
$router->post('/team/add', [$teamController, 'add']);
$router->post('/team/role', [$teamController, 'updateRole']);
$router->post('/team/remove', [$teamController, 'remove']);

$router->get('/settings', [$settingsController, 'index']);
$router->post('/settings/profile', [$settingsController, 'updateProfile']);
$router->post('/settings/modules', [$settingsController, 'updateModules']);

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $path);
