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

    public function __construct(private PDO $db)
    {
    }

    /** Pending tasks, soonest due first (no due date last), with the linked lead's name/phone joined in. @return object[] */
    public function pendingForWorkspace(int $workspaceId): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, l.name AS lead_name, l.phone AS lead_phone
             FROM crm_tasks t
             LEFT JOIN crm_leads l ON l.id = t.lead_id
             WHERE t.workspace_id = ? AND t.status = 'pending'
             ORDER BY (t.due_date IS NULL), t.due_date ASC, t.created_at ASC"
        );
        $stmt->execute([$workspaceId]);
        return $stmt->fetchAll();
    }

    /** Most recently completed tasks first. @return object[] */
    public function completedForWorkspace(int $workspaceId, int $limit = 20): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, l.name AS lead_name, l.phone AS lead_phone
             FROM crm_tasks t
             LEFT JOIN crm_leads l ON l.id = t.lead_id
             WHERE t.workspace_id = ? AND t.status = 'done'
             ORDER BY t.completed_at DESC
             LIMIT ?"
        );
        $stmt->bindValue(1, $workspaceId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function find(int $workspaceId, int $taskId): ?object
    {
        $stmt = $this->db->prepare('SELECT * FROM crm_tasks WHERE workspace_id = ? AND id = ?');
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
        ?int $leadId
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO crm_tasks (workspace_id, lead_id, title, channel, due_date, created_by_user_id)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$workspaceId, $leadId, $title, $channel, $dueDate, $createdByUserId]);
        return (int) $this->db->lastInsertId();
    }

    public function markDone(int $workspaceId, int $taskId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE crm_tasks SET status = 'done', completed_at = NOW() WHERE workspace_id = ? AND id = ?"
        );
        $stmt->execute([$workspaceId, $taskId]);
    }

    public function delete(int $workspaceId, int $taskId): void
    {
        $stmt = $this->db->prepare('DELETE FROM crm_tasks WHERE workspace_id = ? AND id = ?');
        $stmt->execute([$workspaceId, $taskId]);
    }
}
