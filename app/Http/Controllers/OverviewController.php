<?php

namespace CrmSaas\Http\Controllers;

use CrmSaas\Accounts\AccountRepository;
use CrmSaas\Http\WorkspaceContext;
use CrmSaas\Jobs\JobRepository;
use CrmSaas\Leads\LeadRepository;
use CrmSaas\Leads\LeadSources;
use SaasCore\Entitlements\Entitlements;

class OverviewController
{
    public function __construct(
        private WorkspaceContext $workspaceContext,
        private Entitlements $entitlements,
        private LeadRepository $leads,
        private AccountRepository $accounts,
        private JobRepository $jobs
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

        $workspaceId = (int) $workspace->id;

        $totalLeads = $this->leads->countForWorkspace($workspaceId);
        $totalAccounts = $this->accounts->countForWorkspace($workspaceId);

        $monthStart = (new \DateTimeImmutable('tomorrow'))->modify('-30 days')->format('Y-m-d 00:00:00');
        $now = (new \DateTimeImmutable('tomorrow'))->format('Y-m-d 00:00:00');
        $newThisMonth = count($this->leads->forWorkspaceBetween($workspaceId, $monthStart, $now));
        $newToday = $this->leads->countCreatedToday($workspaceId);
        $followUpsToday = $this->leads->countFollowUpsToday($workspaceId);
        $followUpsOverdue = $this->leads->countFollowUpsOverdue($workspaceId);

        $sourceCounts = $this->leads->countBySourceFixed($workspaceId);
        $sourceLabels = LeadSources::labels();

        $jobSummary = $this->jobs->summaryBetween($workspaceId, null, null);

        require __DIR__ . '/../../Views/overview.php';
    }
}
