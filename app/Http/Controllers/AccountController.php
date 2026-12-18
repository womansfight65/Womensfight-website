<?php

namespace CrmSaas\Http\Controllers;

use CrmSaas\Accounts\AccountRepository;
use CrmSaas\Http\WorkspaceContext;
use SaasCore\Auth\Auth;
use SaasCore\Entitlements\Entitlements;

class AccountController
{
    public function __construct(
        private Auth $auth,
        private WorkspaceContext $workspaceContext,
        private Entitlements $entitlements,
        private AccountRepository $accounts
    ) {
    }

    public function index(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $accounts = $this->accounts->forWorkspace((int) $workspace->id);
        $auth = $this->auth;
        require __DIR__ . '/../../Views/accounts/index.php';
    }

    public function create(): void
    {
        $workspace = $this->requireEntitledWorkspace();

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/accounts');
        }

        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            $this->redirect('/crm-saas/accounts');
        }

        $industry = trim($_POST['industry'] ?? '') ?: null;
        $website = trim($_POST['website'] ?? '') ?: null;
        $phone = trim($_POST['phone'] ?? '') ?: null;

        $this->accounts->create((int) $workspace->id, $this->auth->currentUserId(), $name, $industry, $website, $phone);
        $this->redirect('/crm-saas/accounts');
    }

    private function requireEntitledWorkspace(): object
    {
        $workspace = $this->workspaceContext->requireWorkspace();

        if (!$this->entitlements->canUse((int) $workspace->id, 'crm-saas')) {
            http_response_code(402);
            exit('Your WF-Lead CRM subscription is not active for this workspace.');
        }

        return $workspace;
    }

    private function redirect(string $path): void
    {
        header('Location: ' . $path);
        exit;
    }
}
