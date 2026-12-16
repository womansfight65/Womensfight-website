<?php
/**
 * SaaS Core — shared infrastructure for every path-based SaaS product
 * (womensfight.com/{product}-saas/): workspaces, membership,
 * per-product subscriptions/entitlements, and the shared login +
 * rewrite-route helpers products build on. Holds no product-specific
 * logic itself (no leads, no invoices, ...) — see crm-saas/ for the
 * first product built on top of this.
 *
 * This file is the single entry point functions.php requires — it
 * loads its sibling files itself, same convention as every existing
 * module (inc/leadcrm/crm-core.php, inc/invoice/invoice-core.php, …).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/core-db.php';
require_once __DIR__ . '/core-auth.php';
require_once __DIR__ . '/core-workspace.php';
require_once __DIR__ . '/core-entitlements.php';
require_once __DIR__ . '/core-rewrite.php';
