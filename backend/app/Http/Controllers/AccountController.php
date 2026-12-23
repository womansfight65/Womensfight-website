<?php

namespace CrmSaas\Http\Controllers;

use CrmSaas\Accounts\AccountRepository;
use CrmSaas\Http\WorkspaceContext;
use CrmSaas\Jobs\JobRepository;
use CrmSaas\Leads\LeadRepository;
use SaasCore\Auth\Auth;
use SaasCore\Entitlements\Entitlements;

class AccountController
{
    public function __construct(
        private Auth $auth,
        private WorkspaceContext $workspaceContext,
        private Entitlements $entitlements,
        private AccountRepository $accounts,
        private LeadRepository $leads,
        private JobRepository $jobs
    ) {
    }

    public function index(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $accounts = $this->accounts->forWorkspace((int) $workspace->id);
        $auth = $this->auth;
        $currentRole = $this->workspaceContext->currentRole($workspace);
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

    public function show(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $accountId = (int) ($_GET['id'] ?? 0);

        $account = $this->accounts->find((int) $workspace->id, $accountId);
        if (!$account) {
            http_response_code(404);
            echo 'Account not found.';
            return;
        }

        $leads = $this->leads->forAccount((int) $workspace->id, $accountId);
        $jobs = $this->jobs->forAccount((int) $workspace->id, $accountId);
        $auth = $this->auth;
        $currentRole = $this->workspaceContext->currentRole($workspace);
        require __DIR__ . '/../../Views/accounts/show.php';
    }

    public function edit(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $accountId = (int) ($_GET['id'] ?? 0);

        $account = $this->accounts->find((int) $workspace->id, $accountId);
        if (!$account) {
            http_response_code(404);
            echo 'Account not found.';
            return;
        }

        $auth = $this->auth;
        $currentRole = $this->workspaceContext->currentRole($workspace);
        require __DIR__ . '/../../Views/accounts/edit.php';
    }

    public function update(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $accountId = (int) ($_POST['id'] ?? 0);

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/accounts/edit?id=' . $accountId);
        }

        $account = $this->accounts->find((int) $workspace->id, $accountId);
        if (!$account) {
            http_response_code(404);
            echo 'Account not found.';
            return;
        }

        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            $this->redirect('/crm-saas/accounts/edit?id=' . $accountId);
        }

        $industry = trim($_POST['industry'] ?? '') ?: null;
        $website = trim($_POST['website'] ?? '') ?: null;
        $phone = trim($_POST['phone'] ?? '') ?: null;

        $this->accounts->update((int) $workspace->id, $accountId, $name, $industry, $website, $phone);
        $this->redirect('/crm-saas/accounts/show?id=' . $accountId);
    }

    public function delete(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $accountId = (int) ($_POST['id'] ?? 0);

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/accounts');
        }

        if (!\CrmSaas\Team\Roles::can($this->workspaceContext->currentRole($workspace), 'delete_records')) {
            http_response_code(403);
            exit('এই কাস্টমার ডিলিট করার অনুমতি আপনার নেই।');
        }

        $this->accounts->delete((int) $workspace->id, $accountId);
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
