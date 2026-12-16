<?php
/**
 * WF-Lead CRM — a path-based SaaS product mounted at /crm-saas/, built
 * on saas-core/ (workspaces, login, entitlements). Fully separate from
 * the existing Academy-admissions CRM at /crm-lead/ (inc/leadcrm/) —
 * no shared tables, no shared code.
 *
 * This file is the single entry point functions.php requires for this
 * product — it loads its sibling files itself, same convention as
 * every other module.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/crm-saas-db.php';
require_once __DIR__ . '/crm-saas-handlers.php';
require_once __DIR__ . '/crm-saas-render.php';
require_once __DIR__ . '/crm-saas-rest.php';

/**
 * Registers the /crm-saas/{anything} -> wf_crm_route rewrite on every
 * request (cheap, and how WordPress's own rules work too). Whether
 * this actually takes effect without a flush is a separate concern —
 * see saas-core/core-rewrite.php's admin notice for that.
 */
add_action(
	'init',
	function () {
		wfsaas_register_product_route( 'crm-saas', 'wf_crm_route' );
	}
);

add_filter(
	'query_vars',
	function ( $vars ) {
		$vars[] = 'wf_crm_route';
		return $vars;
	}
);
