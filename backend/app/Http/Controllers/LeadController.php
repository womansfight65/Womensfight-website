<?php

namespace CrmSaas\Http\Controllers;

use CrmSaas\Accounts\AccountRepository;
use CrmSaas\Http\WorkspaceContext;
use CrmSaas\Leads\LeadRepository;
use SaasCore\Auth\Auth;
use SaasCore\Entitlements\Entitlements;

class LeadController
{
    public function __construct(
        private Auth $auth,
        private WorkspaceContext $workspaceContext,
        private Entitlements $entitlements,
        private LeadRepository $leads,
        private AccountRepository $accounts
    ) {
    }

    public function index(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $leads = $this->leads->forWorkspace((int) $workspace->id);
        $accounts = $this->accounts->forWorkspace((int) $workspace->id);
        $statusCounts = $this->leads->countByStatus((int) $workspace->id);
        $members = $this->leads->workspaceMembers((int) $workspace->id);
        $auth = $this->auth;
        $currentRole = $this->workspaceContext->currentRole($workspace);
        require __DIR__ . '/../../Views/leads/index.php';
    }

    public function create(): void
    {
        $workspace = $this->requireEntitledWorkspace();

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/leads');
        }

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '') ?: null;
        $phone = trim($_POST['phone'] ?? '') ?: null;
        $address = trim($_POST['address'] ?? '') ?: null;
        $source = trim($_POST['source'] ?? '') ?: null;
        $productName = trim($_POST['product_name'] ?? '') ?: null;
        $orderDate = trim($_POST['order_date'] ?? '') ?: null;
        $deliveryDate = trim($_POST['delivery_date'] ?? '') ?: null;
        $accountId = !empty($_POST['account_id']) ? (int) $_POST['account_id'] : null;

        $this->leads->create(
            (int) $workspace->id,
            $this->auth->currentUserId(),
            $name,
            $email,
            $phone,
            $source,
            $accountId,
            $address,
            $productName,
            $orderDate,
            $deliveryDate,
            $this->readExtraFields((int) $workspace->id)
        );
        $this->redirect('/crm-saas/leads?msg=lead_created');
    }

    public function show(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $leadId = (int) ($_GET['id'] ?? 0);

        $lead = $this->leads->find((int) $workspace->id, $leadId);
        if (!$lead) {
            http_response_code(404);
            echo 'Lead not found.';
            return;
        }

        $activities = $this->leads->activitiesFor((int) $workspace->id, $leadId);
        $auth = $this->auth;
        $currentRole = $this->workspaceContext->currentRole($workspace);
        require __DIR__ . '/../../Views/leads/show.php';
    }

    public function addActivity(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $leadId = (int) ($_POST['lead_id'] ?? 0);

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/leads/show?id=' . $leadId);
        }

        $lead = $this->leads->find((int) $workspace->id, $leadId);
        if (!$lead) {
            http_response_code(404);
            echo 'Lead not found.';
            return;
        }

        $note = trim($_POST['note'] ?? '');
        if ($note !== '') {
            $this->leads->addActivity((int) $workspace->id, $leadId, $this->auth->currentUserId(), $note);
        }

        $nextFollowUpDate = trim($_POST['next_follow_up_at'] ?? '');
        if ($nextFollowUpDate !== '') {
            $this->leads->setNextFollowUp((int) $workspace->id, $leadId, $nextFollowUpDate . ' 00:00:00');
        }

        $status = trim($_POST['status'] ?? '');
        if ($status !== '') {
            $this->leads->updateStatus((int) $workspace->id, $leadId, $status);
        }

        $this->redirect('/crm-saas/leads/show?id=' . $leadId . '&msg=lead_updated');
    }

    public function edit(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $leadId = (int) ($_GET['id'] ?? 0);

        $lead = $this->leads->find((int) $workspace->id, $leadId);
        if (!$lead) {
            http_response_code(404);
            echo 'Lead not found.';
            return;
        }

        $accounts = $this->accounts->forWorkspace((int) $workspace->id);
        $members = $this->leads->workspaceMembers((int) $workspace->id);
        $auth = $this->auth;
        $currentRole = $this->workspaceContext->currentRole($workspace);
        require __DIR__ . '/../../Views/leads/edit.php';
    }

    public function update(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $leadId = (int) ($_POST['id'] ?? 0);

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/leads/edit?id=' . $leadId);
        }

        $lead = $this->leads->find((int) $workspace->id, $leadId);
        if (!$lead) {
            http_response_code(404);
            echo 'Lead not found.';
            return;
        }

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '') ?: null;
        $phone = trim($_POST['phone'] ?? '') ?: null;
        $address = trim($_POST['address'] ?? '') ?: null;
        $source = trim($_POST['source'] ?? '') ?: null;
        $productName = trim($_POST['product_name'] ?? '') ?: null;
        $orderDate = trim($_POST['order_date'] ?? '') ?: null;
        $deliveryDate = trim($_POST['delivery_date'] ?? '') ?: null;
        $accountId = !empty($_POST['account_id']) ? (int) $_POST['account_id'] : null;

        $this->leads->update(
            (int) $workspace->id,
            $leadId,
            $name,
            $email,
            $phone,
            $source,
            $accountId,
            $address,
            $productName,
            $orderDate,
            $deliveryDate,
            $this->readExtraFields((int) $workspace->id)
        );
        $this->redirect('/crm-saas/leads/show?id=' . $leadId . '&msg=lead_updated');
    }

    /** @return array<string,mixed> the Phase 1 premium-form fields shared by create() and update() */
    private function readExtraFields(int $workspaceId): array
    {
        $nextFollowUpAt = trim($_POST['next_follow_up_at'] ?? '') ?: null;
        if ($nextFollowUpAt !== null) {
            $nextFollowUpAt = str_replace('T', ' ', $nextFollowUpAt);
            if (strlen($nextFollowUpAt) === 16) {
                $nextFollowUpAt .= ':00';
            }
        }

        $interestLevel = trim($_POST['interest_level'] ?? '') ?: null;
        if ($interestLevel !== null && !array_key_exists($interestLevel, \CrmSaas\Leads\LeadFormOptions::interestLevels())) {
            $interestLevel = null;
        }

        $priority = trim($_POST['priority'] ?? '') ?: 'medium';
        if (!array_key_exists($priority, \CrmSaas\Leads\LeadFormOptions::priorities())) {
            $priority = 'medium';
        }

        $paymentMethod = trim($_POST['payment_method'] ?? '') ?: null;
        if ($paymentMethod !== null && !array_key_exists($paymentMethod, \CrmSaas\Leads\LeadFormOptions::paymentMethods())) {
            $paymentMethod = null;
        }

        $paymentStatus = trim($_POST['payment_status'] ?? '') ?: 'unpaid';
        if (!array_key_exists($paymentStatus, \CrmSaas\Leads\LeadFormOptions::paymentStatuses())) {
            $paymentStatus = 'unpaid';
        }

        $assignedUserId = !empty($_POST['assigned_user_id']) ? (int) $_POST['assigned_user_id'] : null;
        if ($assignedUserId !== null) {
            $validIds = array_map(fn ($m) => (int) $m->id, $this->leads->workspaceMembers($workspaceId));
            if (!in_array($assignedUserId, $validIds, true)) {
                $assignedUserId = null;
            }
        }

        $productPrice = trim($_POST['product_price'] ?? '');
        $discount = trim($_POST['discount'] ?? '');
        $paidAmount = trim($_POST['paid_amount'] ?? '');

        return [
            'next_follow_up_at' => $nextFollowUpAt,
            'alt_phone' => trim($_POST['alt_phone'] ?? '') ?: null,
            'company_name' => trim($_POST['company_name'] ?? '') ?: null,
            'requirements' => trim($_POST['requirements'] ?? '') ?: null,
            'interest_level' => $interestLevel,
            'priority' => $priority,
            'product_price' => $productPrice !== '' ? (float) $productPrice : null,
            'discount' => $discount !== '' ? (float) $discount : 0,
            'paid_amount' => $paidAmount !== '' ? (float) $paidAmount : 0,
            'payment_method' => $paymentMethod,
            'payment_status' => $paymentStatus,
            'assigned_user_id' => $assignedUserId,
            'notes' => trim($_POST['notes'] ?? '') ?: null,
            'special_instructions' => trim($_POST['special_instructions'] ?? '') ?: null,
        ];
    }

    public function convertToCustomer(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $leadId = (int) ($_POST['id'] ?? 0);

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/leads');
        }

        $lead = $this->leads->find((int) $workspace->id, $leadId);
        if (!$lead) {
            http_response_code(404);
            echo 'Lead not found.';
            return;
        }

        if (!$lead->account_id) {
            $accountId = $this->accounts->create(
                (int) $workspace->id,
                $this->auth->currentUserId(),
                $lead->name !== '' ? $lead->name : ('Lead #' . $lead->id),
                null,
                null,
                $lead->phone
            );
            $this->leads->linkAccount((int) $workspace->id, $leadId, $accountId);
            $this->leads->updateStatus((int) $workspace->id, $leadId, 'won');
            $this->redirect('/crm-saas/accounts/show?id=' . $accountId . '&msg=lead_converted');
            return;
        }

        $this->redirect('/crm-saas/accounts/show?id=' . (int) $lead->account_id);
    }

    public function delete(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $leadId = (int) ($_POST['id'] ?? 0);

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/leads');
        }

        if (!\CrmSaas\Team\Roles::can($this->workspaceContext->currentRole($workspace), 'delete_records')) {
            http_response_code(403);
            exit('এই লিড ডিলিট করার অনুমতি আপনার নেই।');
        }

        $this->leads->delete((int) $workspace->id, $leadId);
        $this->redirect('/crm-saas/leads?msg=lead_deleted');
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
