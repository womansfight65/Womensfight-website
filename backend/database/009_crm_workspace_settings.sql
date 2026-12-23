-- Business Settings (Module 19) + Module Manager (Module 19 optional-module toggles) foundation.
-- All columns nullable/defaulted so existing workspaces are unaffected.
ALTER TABLE workspaces
    ADD COLUMN business_category VARCHAR(100) NULL AFTER name,
    ADD COLUMN address VARCHAR(255) NULL AFTER business_category,
    ADD COLUMN phone VARCHAR(40) NULL AFTER address,
    ADD COLUMN email VARCHAR(190) NULL AFTER phone,
    ADD COLUMN website VARCHAR(190) NULL AFTER email,
    ADD COLUMN logo_url VARCHAR(255) NULL AFTER website,
    ADD COLUMN disabled_modules VARCHAR(255) NOT NULL DEFAULT '' AFTER logo_url;
