-- Daily tasks: simple to-do items, optionally linked to a lead, with a
-- "channel" hint (call / sms / whatsapp / messenger / other) used to show
-- a quick-contact link on the task when it's tied to a lead with a phone.

CREATE TABLE IF NOT EXISTS crm_tasks (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    workspace_id INT UNSIGNED NOT NULL,
    lead_id INT UNSIGNED NULL,
    title VARCHAR(190) NOT NULL,
    channel VARCHAR(20) NOT NULL DEFAULT 'other',
    due_date DATE NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    created_by_user_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_crm_tasks_workspace (workspace_id),
    KEY idx_crm_tasks_lead (lead_id),
    CONSTRAINT fk_crm_tasks_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE,
    CONSTRAINT fk_crm_tasks_lead FOREIGN KEY (lead_id) REFERENCES crm_leads (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
