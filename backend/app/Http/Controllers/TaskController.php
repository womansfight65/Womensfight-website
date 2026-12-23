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
        $auth = $this->auth;

        require __DIR__ . '/../../Views/tasks/index.php';
    }

    public function create(): void
    {
        $workspace = $this->requireEntitledWorkspace();

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/tasks');
        }

        $title = trim($_POST['title'] ?? '');
        $channel = trim($_POST['channel'] ?? '') ?: 'other';
        $dueDate = trim($_POST['due_date'] ?? '') ?: null;
        $leadId = !empty($_POST['lead_id']) ? (int) $_POST['lead_id'] : null;
        $status = trim($_POST['status'] ?? '');
        if (!array_key_exists($status, TaskRepository::STATUSES)) {
            $status = 'awaiting';
        }

        if ($title !== '') {
            $this->tasks->create((int) $workspace->id, $this->auth->currentUserId(), $title, $channel, $dueDate, $leadId, $status);
        }

        $this->redirect('/crm-saas/tasks');
    }

    public function move(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $taskId = (int) ($_POST['id'] ?? 0);
        $status = trim($_POST['status'] ?? '');

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/tasks');
        }

        if (array_key_exists($status, TaskRepository::STATUSES)) {
            $this->tasks->updateStatus((int) $workspace->id, $taskId, $status);
        }

        $this->redirect('/crm-saas/tasks');
    }

    public function delete(): void
    {
        $workspace = $this->requireEntitledWorkspace();
        $taskId = (int) ($_POST['id'] ?? 0);

        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $this->redirect('/crm-saas/tasks');
        }

        $this->tasks->delete((int) $workspace->id, $taskId);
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
