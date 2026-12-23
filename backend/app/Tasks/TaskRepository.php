<?php

namespace CrmSaas\Tasks;

use PDO;

class TaskRepository
{
    public const CHANNELS = [
        'call' => 'মোবাইল কল',
        'sms' => 'মোবাইল মেসেজ',
        'whatsapp' => 'WhatsApp মেসেজ',
        'messenger' => 'মেসেঞ্জার মেসেজ',
        'other' => 'অন্যান্য',
    ];

    public const STATUSES = [
        'awaiting' => 'অপেক্ষমান',
        'in_progress' => 'চলছে',
        'delivered' => 'ডেলিভার হয়েছে',
        'in_revision' => 'সংশোধন চলছে',
        'completed' => 'সম্পন্ন',
    ];

    public const PRIORITIES = [
        'low' => 'নিম্ন',
        'medium' => 'মাঝারি',
        'high' => 'উচ্চ',
        'urgent' => 'জরুরি',
    ];

    public function __construct(private PDO $db)
    {
    }

    /** @return object[] all workspace tasks, due-date-first, with lead + assignee names joined in */
    public function forWorkspace(int $workspaceId): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, l.name AS lead_name, l.phone AS lead_phone, u.name AS assigned_name
             FROM crm_tasks t
             LEFT JOIN crm_leads l ON l.id = t.lead_id
             LEFT JOIN users u ON u.id = t.assigned_user_id
             WHERE t.workspace_id = ?
             ORDER BY (t.due_date IS NULL), t.due_date ASC, t.created_at ASC"
        );
        $stmt->execute([$workspaceId]);
        return $stmt->fetchAll();
    }

    /** @return array<string,object[]> status => tasks, grouped from forWorkspace() */
    public function forWorkspaceGrouped(int $workspaceId): array
    {
        $grouped = array_fill_keys(array_keys(self::STATUSES), []);
        foreach ($this->forWorkspace($workspaceId) as $task) {
            $status = array_key_exists($task->status, $grouped) ? $task->status : 'awaiting';
            $grouped[$status][] = $task;
        }
        return $grouped;
    }

    /** @return object[] id, name — workspace members eligible for task assignment */
    public function workspaceMembers(int $workspaceId): array
    {
        $stmt = $this->db->prepare(
            'SELECT u.id, u.name
             FROM workspace_members m
             INNER JOIN users u ON u.id = m.user_id
             WHERE m.workspace_id = ?
             ORDER BY u.name ASC'
        );
        $stmt->execute([$workspaceId]);
        return $stmt->fetchAll();
    }

    public function find(int $workspaceId, int $taskId): ?object
    {
        $stmt = $this->db->prepare(
            'SELECT t.*, l.name AS lead_name, l.phone AS lead_phone
             FROM crm_tasks t
             LEFT JOIN crm_leads l ON l.id = t.lead_id
             WHERE t.workspace_id = ? AND t.id = ?'
        );
        $stmt->execute([$workspaceId, $taskId]);
        $task = $stmt->fetch();
        return $task !== false ? $task : null;
    }

    public function create(
        int $workspaceId,
        int $createdByUserId,
        string $title,
        string $channel,
        ?string $dueDate,
        ?int $leadId,
        string $status = 'awaiting',
        ?string $description = null,
        ?string $customerPhone = null,
        ?string $startDate = null,
        ?string $followUpAt = null,
        string $priority = 'medium',
        ?int $assignedUserId = null
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO crm_tasks
                (workspace_id, lead_id, title, channel, description, customer_phone, start_date,
                 due_date, follow_up_at, status, priority, assigned_user_id, created_by_user_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $workspaceId, $leadId, $title, $channel, $description, $customerPhone, $startDate,
            $dueDate, $followUpAt, $status, $priority, $assignedUserId, $createdByUserId,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(
        int $workspaceId,
        int $taskId,
        string $title,
        string $channel,
        ?string $dueDate,
        ?int $leadId,
        ?string $description,
        ?string $customerPhone,
        ?string $startDate,
        ?string $followUpAt,
        string $priority,
        ?int $assignedUserId
    ): void {
        $stmt = $this->db->prepare(
            'UPDATE crm_tasks SET
                lead_id = ?, title = ?, channel = ?, description = ?, customer_phone = ?,
                start_date = ?, due_date = ?, follow_up_at = ?, priority = ?, assigned_user_id = ?
             WHERE workspace_id = ? AND id = ?'
        );
        $stmt->execute([
            $leadId, $title, $channel, $description, $customerPhone,
            $startDate, $dueDate, $followUpAt, $priority, $assignedUserId,
            $workspaceId, $taskId,
        ]);
    }

    public function updateStatus(int $workspaceId, int $taskId, string $status): void
    {
        $completedAt = $status === 'completed' ? date('Y-m-d H:i:s') : null;
        $stmt = $this->db->prepare(
            'UPDATE crm_tasks SET status = ?, completed_at = ? WHERE workspace_id = ? AND id = ?'
        );
        $stmt->execute([$status, $completedAt, $workspaceId, $taskId]);
    }

    public function delete(int $workspaceId, int $taskId): void
    {
        $stmt = $this->db->prepare('DELETE FROM crm_tasks WHERE workspace_id = ? AND id = ?');
        $stmt->execute([$workspaceId, $taskId]);
    }
}
