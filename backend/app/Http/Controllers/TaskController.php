<?php

namespace CrmSaas\Http\Controllers;

use CrmSaas\Leads\LeadRepository;
use CrmSaas\Http\WorkspaceContext;
use CrmSaas\Tasks\TaskRepository;
use SaasCore\Auth\Auth;
use SaasCore\Entitlements\Entitlements;

class TaskController
{
    public function __construct(
        private Auth $auth,
        private WorkspaceContext $workspaceContext,
        private Entitlements $entitlements,
        private TaskRepository $tasks,
        private LeadRepository $leads
    ) {
    }

    public function index(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $workspaceId = (int) $workspace->id;

        $tasksByStatus = $this->tasks->forWorkspaceGrouped($workspaceId);
        $leads = $this->leads->forWorkspace($workspaceId);
        $members = $this->tasks->workspaceMembers($workspaceId);
        $auth = $this->auth;
        $currentRole = $this->workspaceContext->currentRole($workspace);

        require __DIR__ . '/../../Views/tasks/index.php';
    }

    public function create(): void
    {
        $workspace = $this->requireEntitledWorkspace();

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/tasks');
        }

        $title = trim($_POST['title'] ?? '');
        if ($title === '') {
            $this->redirect('/crm-saas/tasks');
        }

        [$leadId, $customerPhone, $channel, $status, $priority, $assignedUserId] = $this->readSharedFields((int) $workspace->id);

        $taskId = $this->tasks->create(
            (int) $workspace->id,
            $this->auth->currentUserId(),
            $title,
            $channel,
            trim($_POST['due_date'] ?? '') ?: null,
            $leadId,
            $status,
            trim($_POST['description'] ?? '') ?: null,
            $customerPhone,
            trim($_POST['start_date'] ?? '') ?: null,
            trim($_POST['follow_up_at'] ?? '') ?: null,
            $priority,
            $assignedUserId
        );

        $this->redirect('/crm-saas/tasks?msg=task_created');
    }

    public function update(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $taskId = (int) ($_POST['id'] ?? 0);

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/tasks');
        }

        $existing = $this->tasks->find((int) $workspace->id, $taskId);
        if (!$existing) {
            http_response_code(404);
            echo 'Task not found.';
            return;
        }

        $title = trim($_POST['title'] ?? '');
        if ($title === '') {
            $this->redirect('/crm-saas/tasks');
        }

        [$leadId, $customerPhone, $channel, $status, $priority, $assignedUserId] = $this->readSharedFields((int) $workspace->id);

        if ($status !== $existing->status) {
            $this->tasks->updateStatus((int) $workspace->id, $taskId, $status);
        }

        $this->tasks->update(
            (int) $workspace->id,
            $taskId,
            $title,
            $channel,
            trim($_POST['due_date'] ?? '') ?: null,
            $leadId,
            trim($_POST['description'] ?? '') ?: null,
            $customerPhone,
            trim($_POST['start_date'] ?? '') ?: null,
            trim($_POST['follow_up_at'] ?? '') ?: null,
            $priority,
            $assignedUserId
        );

        $this->redirect('/crm-saas/tasks?msg=task_updated');
    }

    public function move(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $taskId = (int) ($_POST['id'] ?? 0);
        $status = trim($_POST['status'] ?? '');
        $ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->respondMove(false, $ajax, 'Invalid request.');
        }

        if (!array_key_exists($status, TaskRepository::STATUSES)) {
            $this->respondMove(false, $ajax, 'Invalid status.');
        }

        $this->tasks->updateStatus((int) $workspace->id, $taskId, $status);
        $this->respondMove(true, $ajax);
    }

    public function delete(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $taskId = (int) ($_POST['id'] ?? 0);

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/tasks');
        }

        if (!\CrmSaas\Team\Roles::can($this->workspaceContext->currentRole($workspace), 'delete_records')) {
            http_response_code(403);
            exit('এই টাস্ক ডিলিট করার অনুমতি আপনার নেই।');
        }

        $this->tasks->delete((int) $workspace->id, $taskId);
        $this->redirect('/crm-saas/tasks?msg=task_deleted');
    }

    /** @return array{0:?int,1:?string,2:string,3:string,4:string,5:?int} */
    private function readSharedFields(int $workspaceId): array
    {
        $leadId = !empty($_POST['lead_id']) ? (int) $_POST['lead_id'] : null;
        $customerPhone = trim($_POST['customer_phone'] ?? '') ?: null;

        $channel = trim($_POST['channel'] ?? '') ?: 'other';
        if (!array_key_exists($channel, TaskRepository::CHANNELS)) {
            $channel = 'other';
        }

        $status = trim($_POST['status'] ?? '');
        if (!array_key_exists($status, TaskRepository::STATUSES)) {
            $status = 'awaiting';
        }

        $priority = trim($_POST['priority'] ?? '') ?: 'medium';
        if (!array_key_exists($priority, TaskRepository::PRIORITIES)) {
            $priority = 'medium';
        }

        $assignedUserId = !empty($_POST['assigned_user_id']) ? (int) $_POST['assigned_user_id'] : null;
        if ($assignedUserId !== null) {
            $validIds = array_map(fn ($m) => (int) $m->id, $this->tasks->workspaceMembers($workspaceId));
            if (!in_array($assignedUserId, $validIds, true)) {
                $assignedUserId = null;
            }
        }

        return [$leadId, $customerPhone, $channel, $status, $priority, $assignedUserId];
    }

    private function respondMove(bool $ok, bool $ajax, string $error = ''): void
    {
        if ($ajax) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => $ok, 'error' => $error]);
            exit;
        }
        $this->redirect('/crm-saas/tasks');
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
