-- Phase 1 of the premium Lead Form redesign: adds the fixed set of fields
-- from the new form's Lead Info / Order & Financial / Follow-up / Additional
-- Info sections. This is still a fixed-column schema (not yet the
-- metadata-driven custom-field builder from later phases) — every column
-- here is nullable or defaulted, so existing leads and every existing
-- query/report keep working unchanged.

ALTER TABLE crm_leads
    ADD COLUMN alt_phone VARCHAR(40) NULL AFTER phone,
    ADD COLUMN company_name VARCHAR(190) NULL AFTER address,
    ADD COLUMN requirements TEXT NULL AFTER product_name,
    ADD COLUMN interest_level VARCHAR(10) NULL AFTER requirements,
    ADD COLUMN priority VARCHAR(10) NOT NULL DEFAULT 'medium' AFTER interest_level,
    ADD COLUMN product_price DECIMAL(12,2) NULL AFTER delivery_date,
    ADD COLUMN discount DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER product_price,
    ADD COLUMN total_amount DECIMAL(12,2) NULL AFTER discount,
    ADD COLUMN paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER total_amount,
    ADD COLUMN due_amount DECIMAL(12,2) NULL AFTER paid_amount,
    ADD COLUMN payment_method VARCHAR(30) NULL AFTER due_amount,
    ADD COLUMN payment_status VARCHAR(20) NOT NULL DEFAULT 'unpaid' AFTER payment_method,
    ADD COLUMN assigned_user_id INT UNSIGNED NULL AFTER next_follow_up_at,
    ADD COLUMN notes TEXT NULL AFTER assigned_user_id,
    ADD COLUMN special_instructions TEXT NULL AFTER notes,
    ADD KEY idx_crm_leads_assigned (assigned_user_id),
    ADD CONSTRAINT fk_crm_leads_assigned FOREIGN KEY (assigned_user_id) REFERENCES users (id) ON DELETE SET NULL;
