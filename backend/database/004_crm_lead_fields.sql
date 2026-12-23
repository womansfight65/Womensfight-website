-- Expand crm_leads into a free-form order/lead intake form: address, which product
-- they want, order date, delivery date. No field is required at the form level.

ALTER TABLE crm_leads
    ADD COLUMN address VARCHAR(255) NULL AFTER phone,
    ADD COLUMN product_name VARCHAR(190) NULL AFTER source,
    ADD COLUMN order_date DATE NULL AFTER product_name,
    ADD COLUMN delivery_date DATE NULL AFTER order_date;
