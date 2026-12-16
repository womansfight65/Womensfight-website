<?php

namespace CrmSaas\Leads;

use PDO;

class LeadRepository
{
    public function __construct(private PDO $db)
    {
    }

    /** @return object[] */
    public function forWorkspace(int $workspaceId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM crm_leads WHERE workspace_id = ? ORDER BY created_at DESC');
        $stmt->execute([$workspaceId]);
        return $stmt->fetchAll();
    }

    public function find(int $workspaceId, int $leadId): ?object
    {
        $stmt = $this->db->prepare('SELECT * FROM crm_leads WHERE workspace_id = ? AND id = ?');
        $stmt->execute([$workspaceId, $leadId]);
        $lead = $stmt->fetch();
        return $lead !== false ? $lead : null;
    }

    public function create(int $workspaceId, int $createdByUserId, string $name, ?string $email, ?string $phone, ?string $source): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO crm_leads (workspace_id, name, email, phone, source, created_by_user_id) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$workspaceId, $name, $email, $phone, $source, $createdByUserId]);
        return (int) $this->db->lastInsertId();
    }

    public function updateStatus(int $workspaceId, int $leadId, string $status): void
    {
        $stmt = $this->db->prepare('UPDATE crm_leads SET status = ? WHERE workspace_id = ? AND id = ?');
        $stmt->execute([$status, $workspaceId, $leadId]);
    }

    /** @return object[] */
    public function activitiesFor(int $workspaceId, int $leadId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM crm_activities WHERE workspace_id = ? AND lead_id = ? ORDER BY created_at DESC'
        );
        $stmt->execute([$workspaceId, $leadId]);
        return $stmt->fetchAll();
    }

    public function addActivity(int $workspaceId, int $leadId, int $userId, string $note): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO crm_activities (workspace_id, lead_id, user_id, note) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$workspaceId, $leadId, $userId, $note]);
    }
}
