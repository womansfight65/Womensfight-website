<?php

namespace CrmSaas\Http\Controllers;

use SaasCore\Auth\Auth;
use SaasCore\Entitlements\Entitlements;
use SaasCore\Workspace\WorkspaceRepository;

class OnboardingController
{
    public function __construct(
        private Auth $auth,
        private WorkspaceRepository $workspaces,
        private Entitlements $entitlements
    ) {
    }

    public function show(): void
    {
        $auth = $this->auth;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_error']);
        require __DIR__ . '/../../Views/onboarding.php';
    }

    public function create(): void
    {
        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $_SESSION['flash_error'] = 'Invalid session, please try again.';
            $this->redirect('/crm-saas/onboarding');
        }

        $name = trim($_POST['workspace_name'] ?? '');
        if ($name === '') {
            $_SESSION['flash_error'] = 'Workspace name is required.';
            $this->redirect('/crm-saas/onboarding');
        }

        $userId = $this->auth->currentUserId();
        $workspaceId = $this->workspaces->create($name, $userId);
        $this->entitlements->startTrial($workspaceId, 'crm-saas');

        setcookie('crm_saas_ws', (string) $workspaceId, time() + 60 * 60 * 24 * 365, '/crm-saas/');
        $this->redirect('/crm-saas/dashboard');
    }

    private function redirect(string $path): void
    {
        header('Location: ' . $path);
        exit;
    }
}
