<?php

namespace CrmSaas\Http;

use SaasCore\Auth\Auth;
use SaasCore\Workspace\WorkspaceRepository;

/** Resolves which workspace the current request is acting on, and bails out with a redirect if there is none. */
class WorkspaceContext
{
    public function __construct(private Auth $auth, private WorkspaceRepository $workspaces)
    {
    }

    public function requireWorkspace(): object
    {
        $userId = $this->auth->currentUserId();
        $all = $this->workspaces->forUser($userId);

        if (!$all) {
            header('Location: /crm-saas/onboarding');
            exit;
        }

        $requested = isset($_GET['ws']) ? (int) $_GET['ws'] : null;
        $remembered = $_COOKIE['crm_saas_ws'] ?? null;
        $currentId = $this->workspaces->resolveCurrent($userId, $all, $requested, $remembered);

        foreach ($all as $workspace) {
            if ((int) $workspace->id === $currentId) {
                return $workspace;
            }
        }

        header('Location: /crm-saas/onboarding');
        exit;
    }

    /** The current user's normalized role (owner/admin/manager/employee) in the given workspace. */
    public function currentRole(object $workspace): string
    {
        $role = $this->workspaces->roleFor((int) $workspace->id, $this->auth->currentUserId());
        return \CrmSaas\Team\Roles::normalize($role);
    }
}
