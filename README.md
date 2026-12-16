# WF-Lead CRM (standalone SaaS)

Standalone PHP application, independent of WordPress. Deploys to
`womensfight.com/crm-saas/` as a separate Hostinger "Deploy from GitHub"
connection, alongside (not replacing) the existing WordPress site deploy.

- `public/` — deploys to `public_html/crm-saas/` (web root: index.php, .htaccess, assets).
- `app/` — backend code (bootstrap, routes, views, vendored saas-core). Not meant to be
  web-accessible; see `public/.htaccess` and the deployment notes below.
- `database/` — this product's own migrations (crm_leads, crm_activities), run separately
  from saas-core's own core/migrations.

See `app/vendor/saas-core/VERSION` for which shared-core version is vendored in.
