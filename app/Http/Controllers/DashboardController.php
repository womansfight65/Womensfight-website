<?php

namespace CrmSaas\Http\Controllers;

use CrmSaas\Http\WorkspaceContext;
use CrmSaas\Leads\LeadRepository;
use SaasCore\Entitlements\Entitlements;

class DashboardController
{
    public function __construct(
        private WorkspaceContext $workspaceContext,
        private Entitlements $entitlements,
        private LeadRepository $leads
    ) {
    }

    public function show(): void
    {
        $workspace = $this->workspaceContext->requireWorkspace();

        if (!$this->entitlements->canUse((int) $workspace->id, 'crm-saas')) {
            http_response_code(402);
            echo 'Your WF-Lead CRM subscription is not active for this workspace.';
            return;
        }

        $leads = $this->leads->forWorkspace((int) $workspace->id);
        require __DIR__ . '/../../Views/dashboard.php';
    }
}
