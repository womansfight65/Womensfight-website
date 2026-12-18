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

        $period = $_GET['period'] ?? 'all';
        [$from, $to] = $this->periodRange($period);

        $totalLeads = $this->leads->countForWorkspace($workspaceId);
        $totalAccounts = $this->accounts->countForWorkspace($workspaceId);

        $monthStart = (new \DateTimeImmutable('tomorrow'))->modify('-30 days')->format('Y-m-d 00:00:00');
        $now = (new \DateTimeImmutable('tomorrow'))->format('Y-m-d 00:00:00');
        $newThisMonth = count($this->leads->forWorkspaceBetween($workspaceId, $monthStart, $now));
        $newToday = $this->leads->countCreatedToday($workspaceId);
        $followUpsToday = $this->leads->countFollowUpsToday($workspaceId);
        $followUpsOverdue = $this->leads->countFollowUpsOverdue($workspaceId);

        $sourceCounts = $this->leads->countBySourceFixedBetween($workspaceId, $from, $to);
        $sourceLabels = LeadSources::labels();
        unset($sourceCounts[LeadSources::REFERRAL], $sourceLabels[LeadSources::REFERRAL]);

        $jobSummary = $this->jobs->summaryBetween($workspaceId, $from, $to);

        require __DIR__ . '/../../Views/overview.php';
    }

    /** @return array{0: ?string, 1: ?string} */
    private function periodRange(string $period): array
    {
        if (!in_array($period, ['week', 'month', 'year'], true)) {
            return [null, null];
        }

        $to = new \DateTimeImmutable('tomorrow');
        $from = match ($period) {
            'week' => $to->modify('-7 days'),
            'month' => $to->modify('-30 days'),
            'year' => $to->modify('-365 days'),
        };

        return [$from->format('Y-m-d 00:00:00'), $to->format('Y-m-d 00:00:00')];
    }
}
