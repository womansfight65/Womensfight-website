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
        $newAccounts = $this->accounts->countCreatedBetween($workspaceId, $from, $to);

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
        $averageOrderValue = $jobSummary->jobCount > 0 ? $jobSummary->totalCollected / $jobSummary->jobCount : 0.0;

        $leadStatusCounts = $this->leads->countByStatus($workspaceId);
        $newStatusCount = $leadStatusCounts['new'] ?? 0;

        [$revenueLabels, $revenueSeries, $ordersSeries] = $this->revenueChartData($workspaceId, $period, $from, $to);

        $overdueLeads = $this->leads->overdueFollowUps($workspaceId, 5);
        $recentActivities = $this->leads->recentActivities($workspaceId, 8);
        $currentRole = $this->workspaceContext->currentRole($workspace);

        require __DIR__ . '/../../Views/overview.php';
    }

    /** @return array{0: string[], 1: float[], 2: int[]} labels, daily/monthly collected amounts, daily/monthly job counts */
    private function revenueChartData(int $workspaceId, string $period, ?string $from, ?string $to): array
    {
        if ($period === 'year' || $period === 'all') {
            $rangeTo = $to !== null ? new \DateTimeImmutable($to) : new \DateTimeImmutable('tomorrow');
            $rangeFrom = $from !== null ? new \DateTimeImmutable($from) : $rangeTo->modify('-11 months');
            $buckets = $this->jobs->monthlyBetween($workspaceId, $from, $to);

            $labels = [];
            $collected = [];
            $counts = [];
            $cursor = $rangeFrom->modify('first day of this month');
            while ($cursor < $rangeTo) {
                $key = $cursor->format('Y-m');
                $labels[] = $cursor->format('M Y');
                $collected[] = $buckets[$key]['collected'] ?? 0.0;
                $counts[] = $buckets[$key]['count'] ?? 0;
                $cursor = $cursor->modify('+1 month');
            }
            return [$labels, $collected, $counts];
        }

        $rangeTo = new \DateTimeImmutable($to);
        $rangeFrom = new \DateTimeImmutable($from);
        $buckets = $this->jobs->dailyBetween($workspaceId, $from, $to);

        $labels = [];
        $collected = [];
        $counts = [];
        $cursor = $rangeFrom;
        while ($cursor < $rangeTo) {
            $key = $cursor->format('Y-m-d');
            $labels[] = $cursor->format('j M');
            $collected[] = $buckets[$key]['collected'] ?? 0.0;
            $counts[] = $buckets[$key]['count'] ?? 0;
            $cursor = $cursor->modify('+1 day');
        }
        return [$labels, $collected, $counts];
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
