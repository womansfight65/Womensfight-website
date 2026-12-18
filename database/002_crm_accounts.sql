-- CRM "Accounts" (companies/organizations a lead or customer belongs to).
-- Workspace-scoped, like crm_leads. A lead can optionally belong to an account.

CREATE TABLE IF NOT EXISTS crm_accounts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    workspace_id INT UNSIGNED NOT NULL,
    name VARCHAR(190) NOT NULL,
    industry VARCHAR(120) NULL,
    website VARCHAR(190) NULL,
    phone VARCHAR(40) NULL,
    notes TEXT NULL,
    created_by_user_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_crm_accounts_workspace (workspace_id),
    CONSTRAINT fk_crm_accounts_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE crm_leads
    ADD COLUMN account_id INT UNSIGNED NULL AFTER workspace_id,
    ADD KEY idx_crm_leads_account (account_id),
    ADD CONSTRAINT fk_crm_leads_account FOREIGN KEY (account_id) REFERENCES crm_accounts (id) ON DELETE SET NULL;
