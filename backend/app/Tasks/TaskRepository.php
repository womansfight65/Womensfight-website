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

    public function __construct(private PDO $db)
    {
    }

    /** @return array<string,object[]> status => tasks (due date asc, no-date last), with linked lead's name/phone joined in */
    public function forWorkspaceGrouped(int $workspaceId): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, l.name AS lead_name, l.phone AS lead_phone
             FROM crm_tasks t
             LEFT JOIN crm_leads l ON l.id = t.lead_id
             WHERE t.workspace_id = ?
             ORDER BY (t.due_date IS NULL), t.due_date ASC, t.created_at ASC"
        );
        $stmt->execute([$workspaceId]);

        $grouped = array_fill_keys(array_keys(self::STATUSES), []);
        foreach ($stmt->fetchAll() as $task) {
            $status = array_key_exists($task->status, $grouped) ? $task->status : 'awaiting';
            $grouped[$status][] = $task;
        }
        return $grouped;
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
        ?int $leadId,
        string $status = 'awaiting'
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO crm_tasks (workspace_id, lead_id, title, channel, due_date, status, created_by_user_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$workspaceId, $leadId, $title, $channel, $dueDate, $status, $createdByUserId]);
        return (int) $this->db->lastInsertId();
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
