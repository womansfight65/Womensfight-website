# WF-Lead CRM (standalone SaaS)

Standalone PHP application, independent of WordPress. Deploys via two
Hostinger "Deploy from GitHub" connections (both on branch `saas/wf-lead-crm`),
alongside (not replacing) the existing WordPress site deploy:

- `public/` — connection 1: source `public/`, destination `public_html/crm-saas/`
  (web root: index.php, .htaccess, assets).
- `backend/app/` — connection 2: source `backend/`, destination
  `public_html/wf-lead-crm-backend/`. Backend code (bootstrap, routes, views,
  vendored saas-core). Not meant to be web-accessible; see `backend/app/.htaccess`
  (`Require all denied`).
- `backend/database/` — this product's own migrations (crm_leads, crm_activities, ...),
  run manually via phpMyAdmin, separate from saas-core's own core/migrations.

`backend/app/config.php` holds real DB credentials and is never committed to git
(only `config.example.php` is tracked) — it's created once directly on the server
and connection 2's deploy must not delete it. If Hostinger's git deploy ever wipes
the destination folder before copying, re-create `config.php` there from
`config.example.php` after each deploy.

See `backend/app/vendor/saas-core/VERSION` for which shared-core version is vendored in.
