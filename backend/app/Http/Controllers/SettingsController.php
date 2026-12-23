<?php

namespace CrmSaas\Http\Controllers;

use CrmSaas\Http\WorkspaceContext;
use CrmSaas\Team\Roles;
use CrmSaas\Workspaces\Modules;
use SaasCore\Auth\Auth;
use SaasCore\Entitlements\Entitlements;
use SaasCore\Workspace\WorkspaceRepository;

/** Settings → Business Profile + Module Manager (Phase 1B foundation slice). */
class SettingsController
{
    public function __construct(
        private Auth $auth,
        private WorkspaceContext $workspaceContext,
        private Entitlements $entitlements,
        private WorkspaceRepository $workspaces
    ) {
    }

    public function index(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $currentRole = $this->requireManageSettings($workspace);
        $auth = $this->auth;

        require __DIR__ . '/../../Views/settings/index.php';
    }

    public function updateProfile(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $this->requireManageSettings($workspace);

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/settings');
        }

        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            $this->redirect('/crm-saas/settings?settings_error=empty_name');
        }

        $this->workspaces->updateProfile((int) $workspace->id, [
            'name' => $name,
            'business_category' => trim($_POST['business_category'] ?? '') ?: null,
            'address' => trim($_POST['address'] ?? '') ?: null,
            'phone' => trim($_POST['phone'] ?? '') ?: null,
            'email' => trim($_POST['email'] ?? '') ?: null,
            'website' => trim($_POST['website'] ?? '') ?: null,
            'logo_url' => trim($_POST['logo_url'] ?? '') ?: null,
        ]);

        $this->redirect('/crm-saas/settings?msg=settings_profile_updated');
    }

    public function updateModules(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $this->requireManageSettings($workspace);

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/settings');
        }

        $enabled = $_POST['enabled_modules'] ?? [];
        $disabled = [];
        foreach (array_keys(Modules::optional()) as $slug) {
            if (!in_array($slug, $enabled, true)) {
                $disabled[] = $slug;
            }
        }

        $this->workspaces->updateDisabledModules((int) $workspace->id, implode(',', $disabled));
        $this->redirect('/crm-saas/settings?msg=settings_modules_updated');
    }

    private function requireManageSettings(object $workspace): string
    {
        $role = $this->workspaceContext->currentRole($workspace);
        if (!Roles::can($role, 'manage_settings')) {
            http_response_code(403);
            exit('সেটিংস পরিবর্তন করার অনুমতি আপনার নেই।');
        }
        return $role;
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
