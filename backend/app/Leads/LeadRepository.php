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

    public function create(
        int $workspaceId,
        int $createdByUserId,
        string $name,
        ?string $email,
        ?string $phone,
        ?string $source,
        ?int $accountId = null,
        ?string $address = null,
        ?string $productName = null,
        ?string $orderDate = null,
        ?string $deliveryDate = null
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO crm_leads (workspace_id, account_id, name, email, phone, address, source, product_name, order_date, delivery_date, created_by_user_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$workspaceId, $accountId, $name, $email, $phone, $address, $source, $productName, $orderDate, $deliveryDate, $createdByUserId]);
        return (int) $this->db->lastInsertId();
    }

    public function updateStatus(int $workspaceId, int $leadId, string $status): void
    {
        $stmt = $this->db->prepare('UPDATE crm_leads SET status = ? WHERE workspace_id = ? AND id = ?');
        $stmt->execute([$status, $workspaceId, $leadId]);
    }

    public function update(
        int $workspaceId,
        int $leadId,
        string $name,
        ?string $email,
        ?string $phone,
        ?string $source,
        ?int $accountId,
        ?string $address = null,
        ?string $productName = null,
        ?string $orderDate = null,
        ?string $deliveryDate = null
    ): void {
        $stmt = $this->db->prepare(
            'UPDATE crm_leads SET name = ?, email = ?, phone = ?, address = ?, source = ?, product_name = ?, order_date = ?, delivery_date = ?, account_id = ?
             WHERE workspace_id = ? AND id = ?'
        );
        $stmt->execute([$name, $email, $phone, $address, $source, $productName, $orderDate, $deliveryDate, $accountId, $workspaceId, $leadId]);
    }

    public function linkAccount(int $workspaceId, int $leadId, int $accountId): void
    {
        $stmt = $this->db->prepare('UPDATE crm_leads SET account_id = ? WHERE workspace_id = ? AND id = ?');
        $stmt->execute([$accountId, $workspaceId, $leadId]);
    }

    public function delete(int $workspaceId, int $leadId): void
    {
        $stmt = $this->db->prepare('DELETE FROM crm_leads WHERE workspace_id = ? AND id = ?');
        $stmt->execute([$workspaceId, $leadId]);
    }

    /** @return object[] */
    public function forAccount(int $workspaceId, int $accountId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM crm_leads WHERE workspace_id = ? AND account_id = ? ORDER BY created_at DESC'
        );
        $stmt->execute([$workspaceId, $accountId]);
        return $stmt->fetchAll();
    }

    public function setNextFollowUp(int $workspaceId, int $leadId, ?string $nextFollowUpAt): void
    {
        $stmt = $this->db->prepare('UPDATE crm_leads SET next_follow_up_at = ? WHERE workspace_id = ? AND id = ?');
        $stmt->execute([$nextFollowUpAt, $workspaceId, $leadId]);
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

    public function countForWorkspace(int $workspaceId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM crm_leads WHERE workspace_id = ?');
        $stmt->execute([$workspaceId]);
        return (int) $stmt->fetchColumn();
    }

    /** @return array<string,int> status => count */
    public function countByStatus(int $workspaceId): array
    {
        $stmt = $this->db->prepare(
            'SELECT status, COUNT(*) AS total FROM crm_leads WHERE workspace_id = ? GROUP BY status'
        );
        $stmt->execute([$workspaceId]);
        $counts = [];
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row->status] = (int) $row->total;
        }
        return $counts;
    }

    /** Leads created in [$from, $to), newest first. */
    public function forWorkspaceBetween(int $workspaceId, string $from, string $to): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM crm_leads WHERE workspace_id = ? AND created_at >= ? AND created_at < ? ORDER BY created_at DESC'
        );
        $stmt->execute([$workspaceId, $from, $to]);
        return $stmt->fetchAll();
    }

    /** @return array<string,int> source => count, for leads created in [$from, $to). */
    public function countBySourceBetween(int $workspaceId, string $from, string $to): array
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(source, 'unknown') AS source, COUNT(*) AS total
             FROM crm_leads WHERE workspace_id = ? AND created_at >= ? AND created_at < ?
             GROUP BY source ORDER BY total DESC"
        );
        $stmt->execute([$workspaceId, $from, $to]);
        $counts = [];
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row->source] = (int) $row->total;
        }
        return $counts;
    }

    /** @return array<string,int> one of the 6 fixed LeadSources slugs => all-time count */
    public function countBySourceFixed(int $workspaceId): array
    {
        return $this->countBySourceFixedBetween($workspaceId, null, null);
    }

    /** @return array<string,int> one of the 6 fixed LeadSources slugs => count, for leads created in [$from, $to) (or all time if both are null) */
    public function countBySourceFixedBetween(int $workspaceId, ?string $from, ?string $to): array
    {
        $counts = array_fill_keys(array_keys(LeadSources::labels()), 0);

        $sql = 'SELECT source, COUNT(*) AS total FROM crm_leads WHERE workspace_id = ?';
        $params = [$workspaceId];
        if ($from !== null && $to !== null) {
            $sql .= ' AND created_at >= ? AND created_at < ?';
            $params[] = $from;
            $params[] = $to;
        }
        $sql .= ' GROUP BY source';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        foreach ($stmt->fetchAll() as $row) {
            $slug = array_key_exists($row->source ?? '', $counts) ? $row->source : LeadSources::REFERRAL;
            $counts[$slug] += (int) $row->total;
        }
        return $counts;
    }

    public function countCreatedToday(int $workspaceId): int
    {
        $todayStart = (new \DateTimeImmutable('today'))->format('Y-m-d 00:00:00');
        $tomorrowStart = (new \DateTimeImmutable('tomorrow'))->format('Y-m-d 00:00:00');
        return count($this->forWorkspaceBetween($workspaceId, $todayStart, $tomorrowStart));
    }

    public function countFollowUpsToday(int $workspaceId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM crm_leads
             WHERE workspace_id = ? AND status NOT IN ('won', 'lost')
               AND next_follow_up_at >= CURDATE() AND next_follow_up_at < CURDATE() + INTERVAL 1 DAY"
        );
        $stmt->execute([$workspaceId]);
        return (int) $stmt->fetchColumn();
    }

    public function countFollowUpsOverdue(int $workspaceId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM crm_leads
             WHERE workspace_id = ? AND status NOT IN ('won', 'lost')
               AND next_follow_up_at IS NOT NULL AND next_follow_up_at < CURDATE()"
        );
        $stmt->execute([$workspaceId]);
        return (int) $stmt->fetchColumn();
    }

    /** Most-overdue-first leads whose follow-up date has passed. @return object[] */
    public function overdueFollowUps(int $workspaceId, int $limit = 5): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM crm_leads
             WHERE workspace_id = ? AND status NOT IN ('won', 'lost')
               AND next_follow_up_at IS NOT NULL AND next_follow_up_at < CURDATE()
             ORDER BY next_follow_up_at ASC
             LIMIT ?"
        );
        $stmt->bindValue(1, $workspaceId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Most recent activity notes across every lead in the workspace, newest first. @return object[] with ->lead_name */
    public function recentActivities(int $workspaceId, int $limit = 8): array
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, l.name AS lead_name
             FROM crm_activities a
             JOIN crm_leads l ON l.id = a.lead_id
             WHERE a.workspace_id = ?
             ORDER BY a.created_at DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $workspaceId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
