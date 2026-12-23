-- Adds lead follow-up scheduling and a "Jobs" (work/deal) financial tracking entity.

ALTER TABLE crm_leads
    ADD COLUMN next_follow_up_at DATETIME NULL AFTER status;

-- Jobs: a unit of work/deal, optionally linked to a lead and/or account, with
-- simple income/expense/due tracking. amount_total is the agreed contract
-- value; when it is NULL the job has no agreed price yet, and is excluded
-- from the profit/due totals (it still counts as a job).
CREATE TABLE IF NOT EXISTS crm_jobs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    workspace_id INT UNSIGNED NOT NULL,
    lead_id INT UNSIGNED NULL,
    account_id INT UNSIGNED NULL,
    job_type VARCHAR(120) NULL,
    amount_total DECIMAL(12,2) NULL,
    amount_collected DECIMAL(12,2) NOT NULL DEFAULT 0,
    expense DECIMAL(12,2) NOT NULL DEFAULT 0,
    status VARCHAR(32) NOT NULL DEFAULT 'ongoing',
    created_by_user_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_crm_jobs_workspace (workspace_id),
    KEY idx_crm_jobs_lead (lead_id),
    KEY idx_crm_jobs_account (account_id),
    CONSTRAINT fk_crm_jobs_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE,
    CONSTRAINT fk_crm_jobs_lead FOREIGN KEY (lead_id) REFERENCES crm_leads (id) ON DELETE SET NULL,
    CONSTRAINT fk_crm_jobs_account FOREIGN KEY (account_id) REFERENCES crm_accounts (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
