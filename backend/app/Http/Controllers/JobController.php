<?php

namespace CrmSaas\Http\Controllers;

use CrmSaas\Accounts\AccountRepository;
use CrmSaas\Http\WorkspaceContext;
use CrmSaas\Jobs\JobRepository;
use CrmSaas\Leads\LeadRepository;
use SaasCore\Auth\Auth;
use SaasCore\Entitlements\Entitlements;

class JobController
{
    public function __construct(
        private Auth $auth,
        private WorkspaceContext $workspaceContext,
        private Entitlements $entitlements,
        private JobRepository $jobs,
        private LeadRepository $leads,
        private AccountRepository $accounts
    ) {
    }

    public function index(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $currentRole = $this->requireFinancialAccess($workspace);

        $period = $_GET['period'] ?? 'all';
        [$from, $to] = $this->periodRange($period);

        $jobs = $this->jobs->forWorkspaceBetween((int) $workspace->id, $from, $to);
        $summary = $this->jobs->summaryBetween((int) $workspace->id, $from, $to);
        $leadOptions = $this->leads->forWorkspace((int) $workspace->id);
        $accountOptions = $this->accounts->forWorkspace((int) $workspace->id);
        $auth = $this->auth;

        require __DIR__ . '/../../Views/jobs/index.php';
    }

    public function create(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $this->requireFinancialAccess($workspace);

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/jobs');
        }

        $jobType = trim($_POST['job_type'] ?? '') ?: null;
        $amountTotal = $_POST['amount_total'] !== '' ? (float) $_POST['amount_total'] : null;
        $amountCollected = (float) ($_POST['amount_collected'] ?? 0);
        $expense = (float) ($_POST['expense'] ?? 0);
        $leadId = !empty($_POST['lead_id']) ? (int) $_POST['lead_id'] : null;
        $accountId = !empty($_POST['account_id']) ? (int) $_POST['account_id'] : null;

        $this->jobs->create(
            (int) $workspace->id,
            $this->auth->currentUserId(),
            $jobType,
            $amountTotal,
            $amountCollected,
            $expense,
            $leadId,
            $accountId
        );

        $this->redirect('/crm-saas/jobs');
    }

    public function edit(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $currentRole = $this->requireFinancialAccess($workspace);
        $jobId = (int) ($_GET['id'] ?? 0);

        $job = $this->jobs->find((int) $workspace->id, $jobId);
        if (!$job) {
            http_response_code(404);
            echo 'Job not found.';
            return;
        }

        $leadOptions = $this->leads->forWorkspace((int) $workspace->id);
        $accountOptions = $this->accounts->forWorkspace((int) $workspace->id);
        $auth = $this->auth;

        require __DIR__ . '/../../Views/jobs/edit.php';
    }

    public function update(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $this->requireFinancialAccess($workspace);
        $jobId = (int) ($_POST['id'] ?? 0);

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/jobs/edit?id=' . $jobId);
        }

        $job = $this->jobs->find((int) $workspace->id, $jobId);
        if (!$job) {
            http_response_code(404);
            echo 'Job not found.';
            return;
        }

        $jobType = trim($_POST['job_type'] ?? '') ?: null;
        $amountTotal = $_POST['amount_total'] !== '' ? (float) $_POST['amount_total'] : null;
        $amountCollected = (float) ($_POST['amount_collected'] ?? 0);
        $expense = (float) ($_POST['expense'] ?? 0);
        $leadId = !empty($_POST['lead_id']) ? (int) $_POST['lead_id'] : null;
        $accountId = !empty($_POST['account_id']) ? (int) $_POST['account_id'] : null;

        $this->jobs->update(
            (int) $workspace->id,
            $jobId,
            $jobType,
            $amountTotal,
            $amountCollected,
            $expense,
            $leadId,
            $accountId
        );

        $this->redirect('/crm-saas/jobs');
    }

    public function delete(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $role = $this->requireFinancialAccess($workspace);
        $jobId = (int) ($_POST['id'] ?? 0);

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/jobs');
        }

        if (!\CrmSaas\Team\Roles::can($role, 'delete_records')) {
            http_response_code(403);
            exit('এই হিসাব ডিলিট করার অনুমতি আপনার নেই।');
        }

        $this->jobs->delete((int) $workspace->id, $jobId);
        $this->redirect('/crm-saas/jobs');
    }

    /** @return array{0: ?string, 1: ?string} */
    private function periodRange(string $period): array
    {
        if ($period !== 'week' && $period !== 'month') {
            return [null, null];
        }

        $to = new \DateTimeImmutable('tomorrow');
        $from = $period === 'week' ? $to->modify('-7 days') : $to->modify('-30 days');

        return [$from->format('Y-m-d 00:00:00'), $to->format('Y-m-d 00:00:00')];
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

    /** কাজের হিসাব (Jobs) is financial data — only owner/admin/manager may see or touch it, and only if the module is enabled. */
    private function requireFinancialAccess(object $workspace): string
    {
        if (!\CrmSaas\Workspaces\Modules::isEnabled($workspace, \CrmSaas\Workspaces\Modules::JOBS)) {
            http_response_code(404);
            exit('এই মডিউলটি আপনার ওয়ার্কস্পেসে বন্ধ করা আছে।');
        }

        $role = $this->workspaceContext->currentRole($workspace);
        if (!\CrmSaas\Team\Roles::can($role, 'view_financials')) {
            http_response_code(403);
            exit('আর্থিক হিসাব দেখার অনুমতি আপনার নেই।');
        }
        return $role;
    }

    private function redirect(string $path): void
    {
        header('Location: ' . $path);
        exit;
    }
}
