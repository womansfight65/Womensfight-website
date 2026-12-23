<?php

namespace CrmSaas\Http\Controllers;

use CrmSaas\Http\WorkspaceContext;
use CrmSaas\Team\Roles;
use SaasCore\Auth\Auth;
use SaasCore\Entitlements\Entitlements;
use SaasCore\Workspace\WorkspaceRepository;

/** Settings → Team: owner/admin manage who belongs to the workspace and what role they hold. */
class TeamController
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
        $currentRole = $this->requireManageTeam($workspace);

        $members = $this->workspaces->members((int) $workspace->id);
        $auth = $this->auth;

        require __DIR__ . '/../../Views/team/index.php';
    }

    public function add(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $this->requireManageTeam($workspace);

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/team');
        }

        $email = trim($_POST['email'] ?? '');
        $role = trim($_POST['role'] ?? '');
        if (!in_array($role, Roles::assignable(), true)) {
            $role = Roles::EMPLOYEE;
        }

        $error = null;
        if ($email === '') {
            $error = 'empty_email';
        } else {
            $result = $this->workspaces->addMemberByEmail((int) $workspace->id, $email, $role);
            if (!$result['ok']) {
                $error = $result['error'];
            }
        }

        $this->redirect('/crm-saas/team' . ($error ? '?team_error=' . $error : '?msg=team_member_added'));
    }

    public function updateRole(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $this->requireManageTeam($workspace);

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/team');
        }

        $userId = (int) ($_POST['user_id'] ?? 0);
        $role = trim($_POST['role'] ?? '');
        if (!in_array($role, Roles::assignable(), true)) {
            $this->redirect('/crm-saas/team');
        }

        $currentUserRole = $this->workspaces->roleFor((int) $workspace->id, $userId);
        if (Roles::normalize($currentUserRole) === Roles::OWNER) {
            // The workspace owner's role is fixed; changing it here could strand the workspace with no owner.
            $this->redirect('/crm-saas/team?team_error=cannot_change_owner');
        }

        $this->workspaces->updateRole((int) $workspace->id, $userId, $role);
        $this->redirect('/crm-saas/team?msg=team_role_updated');
    }

    public function remove(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $this->requireManageTeam($workspace);

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/team');
        }

        $userId = (int) ($_POST['user_id'] ?? 0);
        $targetRole = $this->workspaces->roleFor((int) $workspace->id, $userId);
        if (Roles::normalize($targetRole) === Roles::OWNER) {
            $this->redirect('/crm-saas/team?team_error=cannot_remove_owner');
        }

        $this->workspaces->removeMember((int) $workspace->id, $userId);
        $this->redirect('/crm-saas/team?msg=team_member_removed');
    }

    private function requireManageTeam(object $workspace): string
    {
        $role = $this->workspaceContext->currentRole($workspace);
        if (!Roles::can($role, 'manage_team')) {
            http_response_code(403);
            exit('টিম পরিচালনা করার অনুমতি আপনার নেই।');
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
