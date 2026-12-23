-- Switch crm_tasks from a simple pending/done flag to a 5-stage board
-- status (awaiting, in_progress, delivered, in_revision, completed), so
-- the Tasks page can render as a Kanban board like a production pipeline.

UPDATE crm_tasks SET status = 'awaiting' WHERE status = 'pending';
UPDATE crm_tasks SET status = 'completed' WHERE status = 'done';
ALTER TABLE crm_tasks ALTER COLUMN status SET DEFAULT 'awaiting';
