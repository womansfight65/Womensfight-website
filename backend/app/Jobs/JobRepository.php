<?php

namespace CrmSaas\Jobs;

use PDO;

class JobRepository
{
    public function __construct(private PDO $db)
    {
    }

    /** @return object[] */
    public function forWorkspaceBetween(int $workspaceId, ?string $from, ?string $to): array
    {
        $sql = 'SELECT * FROM crm_jobs WHERE workspace_id = ?';
        $params = [$workspaceId];
        if ($from !== null && $to !== null) {
            $sql .= ' AND created_at >= ? AND created_at < ?';
            $params[] = $from;
            $params[] = $to;
        }
        $sql .= ' ORDER BY created_at DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $workspaceId, int $jobId): ?object
    {
        $stmt = $this->db->prepare('SELECT * FROM crm_jobs WHERE workspace_id = ? AND id = ?');
        $stmt->execute([$workspaceId, $jobId]);
        $job = $stmt->fetch();
        return $job !== false ? $job : null;
    }

    /** @return object[] */
    public function forAccount(int $workspaceId, int $accountId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM crm_jobs WHERE workspace_id = ? AND account_id = ? ORDER BY created_at DESC'
        );
        $stmt->execute([$workspaceId, $accountId]);
        return $stmt->fetchAll();
    }

    public function create(
        int $workspaceId,
        int $createdByUserId,
        ?string $jobType,
        ?float $amountTotal,
        float $amountCollected,
        float $expense,
        ?int $leadId = null,
        ?int $accountId = null
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO crm_jobs (workspace_id, lead_id, account_id, job_type, amount_total, amount_collected, expense, created_by_user_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$workspaceId, $leadId, $accountId, $jobType, $amountTotal, $amountCollected, $expense, $createdByUserId]);
        return (int) $this->db->lastInsertId();
    }

    public function update(
        int $workspaceId,
        int $jobId,
        ?string $jobType,
        ?float $amountTotal,
        float $amountCollected,
        float $expense,
        ?int $leadId,
        ?int $accountId
    ): void {
        $stmt = $this->db->prepare(
            'UPDATE crm_jobs SET job_type = ?, amount_total = ?, amount_collected = ?, expense = ?, lead_id = ?, account_id = ?
             WHERE workspace_id = ? AND id = ?'
        );
        $stmt->execute([$jobType, $amountTotal, $amountCollected, $expense, $leadId, $accountId, $workspaceId, $jobId]);
    }

    public function delete(int $workspaceId, int $jobId): void
    {
        $stmt = $this->db->prepare('DELETE FROM crm_jobs WHERE workspace_id = ? AND id = ?');
        $stmt->execute([$workspaceId, $jobId]);
    }

    /**
     * Financial summary for jobs created in [$from, $to) (or all time if both are null).
     * Only jobs with an agreed amount_total count toward profit/due — a job with
     * no price yet is counted, but flagged separately as "unpriced".
     *
     * @return object{jobCount:int, unpricedCount:int, totalCollected:float, totalExpense:float, totalProfit:float, totalDue:float}
     */
    public function summaryBetween(int $workspaceId, ?string $from, ?string $to): object
    {
        $sql = 'SELECT
                    COUNT(*) AS job_count,
                    SUM(CASE WHEN amount_total IS NULL THEN 1 ELSE 0 END) AS unpriced_count,
                    COALESCE(SUM(amount_collected), 0) AS total_collected,
                    COALESCE(SUM(expense), 0) AS total_expense,
                    COALESCE(SUM(CASE WHEN amount_total IS NOT NULL THEN amount_total - expense ELSE 0 END), 0) AS total_profit,
                    COALESCE(SUM(CASE WHEN amount_total IS NOT NULL THEN amount_total - amount_collected ELSE 0 END), 0) AS total_due
                FROM crm_jobs WHERE workspace_id = ?';
        $params = [$workspaceId];
        if ($from !== null && $to !== null) {
            $sql .= ' AND created_at >= ? AND created_at < ?';
            $params[] = $from;
            $params[] = $to;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return (object) [
            'jobCount' => (int) $row->job_count,
            'unpricedCount' => (int) $row->unpriced_count,
            'totalCollected' => (float) $row->total_collected,
            'totalExpense' => (float) $row->total_expense,
            'totalProfit' => (float) $row->total_profit,
            'totalDue' => (float) $row->total_due,
        ];
    }

    /** @return array<string,array{collected:float,count:int}> 'Y-m-d' => totals, for jobs created in [$from, $to) */
    public function dailyBetween(int $workspaceId, string $from, string $to): array
    {
        $stmt = $this->db->prepare(
            'SELECT DATE(created_at) AS day, COALESCE(SUM(amount_collected), 0) AS collected, COUNT(*) AS cnt
             FROM crm_jobs WHERE workspace_id = ? AND created_at >= ? AND created_at < ?
             GROUP BY DATE(created_at)'
        );
        $stmt->execute([$workspaceId, $from, $to]);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[$row->day] = ['collected' => (float) $row->collected, 'count' => (int) $row->cnt];
        }
        return $out;
    }

    /** @return array<string,array{collected:float,count:int}> 'Y-m' => totals, for jobs created in [$from, $to) (or all time if both are null) */
    public function monthlyBetween(int $workspaceId, ?string $from, ?string $to): array
    {
        $sql = "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COALESCE(SUM(amount_collected), 0) AS collected, COUNT(*) AS cnt
                FROM crm_jobs WHERE workspace_id = ?";
        $params = [$workspaceId];
        if ($from !== null && $to !== null) {
            $sql .= ' AND created_at >= ? AND created_at < ?';
            $params[] = $from;
            $params[] = $to;
        }
        $sql .= " GROUP BY DATE_FORMAT(created_at, '%Y-%m')";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[$row->month] = ['collected' => (float) $row->collected, 'count' => (int) $row->cnt];
        }
        return $out;
    }
}
