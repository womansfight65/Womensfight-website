-- Extend crm_tasks for the premium Todo List redesign: free-text
-- description, an explicit customer phone (used when a task isn't
-- linked to a lead), start/follow-up dates, priority, and assignment
-- to a workspace member (reuses the existing users/workspace_members
-- tables — no new staff model).

ALTER TABLE crm_tasks
    ADD COLUMN description TEXT NULL AFTER title,
    ADD COLUMN customer_phone VARCHAR(30) NULL AFTER lead_id,
    ADD COLUMN start_date DATE NULL AFTER description,
    ADD COLUMN follow_up_at DATETIME NULL AFTER due_date,
    ADD COLUMN priority VARCHAR(10) NOT NULL DEFAULT 'medium' AFTER status,
    ADD COLUMN assigned_user_id INT UNSIGNED NULL AFTER priority,
    ADD KEY idx_crm_tasks_assigned (assigned_user_id),
    ADD CONSTRAINT fk_crm_tasks_assigned FOREIGN KEY (assigned_user_id) REFERENCES users (id) ON DELETE SET NULL;
