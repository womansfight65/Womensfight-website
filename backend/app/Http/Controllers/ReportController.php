<?php

namespace CrmSaas\Http\Controllers;

use CrmSaas\Http\WorkspaceContext;
use CrmSaas\Leads\LeadRepository;
use SaasCore\Entitlements\Entitlements;

class ReportController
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
            exit('Your WF-Lead CRM subscription is not active for this workspace.');
        }

        if (!\CrmSaas\Workspaces\Modules::isEnabled($workspace, \CrmSaas\Workspaces\Modules::REPORTS)) {
            http_response_code(404);
            exit('এই মডিউলটি আপনার ওয়ার্কস্পেসে বন্ধ করা আছে।');
        }

        $period = ($_GET['period'] ?? 'month') === 'week' ? 'week' : 'month';
        $to = new \DateTimeImmutable('tomorrow');
        $from = $period === 'week' ? $to->modify('-7 days') : $to->modify('-30 days');

        $fromSql = $from->format('Y-m-d 00:00:00');
        $toSql = $to->format('Y-m-d 00:00:00');

        $leadsInPeriod = $this->leads->forWorkspaceBetween((int) $workspace->id, $fromSql, $toSql);
        $bySource = $this->leads->countBySourceBetween((int) $workspace->id, $fromSql, $toSql);
        $byStatus = $this->leads->countByStatus((int) $workspace->id);
        $currentRole = $this->workspaceContext->currentRole($workspace);

        require __DIR__ . '/../../Views/reports/index.php';
    }
}
