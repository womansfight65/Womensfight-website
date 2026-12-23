<?php

namespace CrmSaas\Accounts;

use PDO;

class AccountRepository
{
    public function __construct(private PDO $db)
    {
    }

    /** @return object[] */
    public function forWorkspace(int $workspaceId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM crm_accounts WHERE workspace_id = ? ORDER BY name ASC');
        $stmt->execute([$workspaceId]);
        return $stmt->fetchAll();
    }

    public function find(int $workspaceId, int $accountId): ?object
    {
        $stmt = $this->db->prepare('SELECT * FROM crm_accounts WHERE workspace_id = ? AND id = ?');
        $stmt->execute([$workspaceId, $accountId]);
        $account = $stmt->fetch();
        return $account !== false ? $account : null;
    }

    public function create(
        int $workspaceId,
        int $createdByUserId,
        string $name,
        ?string $industry,
        ?string $website,
        ?string $phone
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO crm_accounts (workspace_id, name, industry, website, phone, created_by_user_id) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$workspaceId, $name, $industry, $website, $phone, $createdByUserId]);
        return (int) $this->db->lastInsertId();
    }

    public function countForWorkspace(int $workspaceId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM crm_accounts WHERE workspace_id = ?');
        $stmt->execute([$workspaceId]);
        return (int) $stmt->fetchColumn();
    }

    public function update(
        int $workspaceId,
        int $accountId,
        string $name,
        ?string $industry,
        ?string $website,
        ?string $phone
    ): void {
        $stmt = $this->db->prepare(
            'UPDATE crm_accounts SET name = ?, industry = ?, website = ?, phone = ? WHERE workspace_id = ? AND id = ?'
        );
        $stmt->execute([$name, $industry, $website, $phone, $workspaceId, $accountId]);
    }

    public function delete(int $workspaceId, int $accountId): void
    {
        $stmt = $this->db->prepare('DELETE FROM crm_accounts WHERE workspace_id = ? AND id = ?');
        $stmt->execute([$workspaceId, $accountId]);
    }
}
