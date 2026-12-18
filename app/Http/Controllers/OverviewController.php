<?php

namespace CrmSaas\Http\Controllers;

use CrmSaas\Accounts\AccountRepository;
use CrmSaas\Http\WorkspaceContext;
use CrmSaas\Leads\LeadRepository;
use SaasCore\Entitlements\Entitlements;

class OverviewController
{
    public function __construct(
        private WorkspaceContext $workspaceContext,
        private Entitlements $entitlements,
        private LeadRepository $leads,
        private AccountRepository $accounts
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

        $totalLeads = $this->leads->countForWorkspace((int) $workspace->id);
        $totalAccounts = $this->accounts->countForWorkspace((int) $workspace->id);
        $byStatus = $this->leads->countByStatus((int) $workspace->id);

        $weekStart = (new \DateTimeImmutable('tomorrow'))->modify('-7 days')->format('Y-m-d 00:00:00');
        $monthStart = (new \DateTimeImmutable('tomorrow'))->modify('-30 days')->format('Y-m-d 00:00:00');
        $now = (new \DateTimeImmutable('tomorrow'))->format('Y-m-d 00:00:00');

        $newThisWeek = count($this->leads->forWorkspaceBetween((int) $workspace->id, $weekStart, $now));
        $newThisMonth = count($this->leads->forWorkspaceBetween((int) $workspace->id, $monthStart, $now));
        $recentLeads = array_slice($this->leads->forWorkspace((int) $workspace->id), 0, 5);

        require __DIR__ . '/../../Views/overview.php';
    }
}
