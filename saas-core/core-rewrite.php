<?php
/**
 * SaaS Core — shared rewrite-rule registration for path-based SaaS
 * products, so /crm-saas/leads, /crm-saas/dashboard etc. are clean
 * URLs instead of ?view=leads query strings.
 *
 * Why this file exists at all: WordPress caches rewrite rules in the
 * database (the `rewrite_rules` option) and only regenerates them on
 * specific triggers (theme activation, a plugin flipping a flag,
 * visiting Settings → Permalinks and saving). A plain file deploy —
 * which is how this theme reaches the live site — changes the PHP
 * that *registers* a rule, but does NOT re-run that regeneration, so
 * a brand new rule can sit registered-but-not-applied until something
 * flushes it. The admin notice below is that "something": a one-click
 * button, safe to press any number of times, mirroring the existing
 * "পেজ ও মেনু আবার সিঙ্ক করুন" pattern in functions.php.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers "/{$slug}/{anything}" -> index.php?pagename={$slug}&{$query_var}={anything}
 * for a single-segment-or-deeper path under a product's own page, e.g.
 * wfsaas_register_product_route( 'crm-saas', 'wf_crm_route' ) matches
 * /crm-saas/leads and /crm-saas/leads/42 alike, leaving the bare
 * /crm-saas/ to resolve as the page's own default (dashboard) view.
 */
function wfsaas_register_product_route( $slug, $query_var ) {
	add_rewrite_tag( '%' . $query_var . '%', '([^&]+)' );
	add_rewrite_rule(
		'^' . $slug . '/(.+)/?$',
		'index.php?pagename=' . $slug . '&' . $query_var . '=$matches[1]',
		'top'
	);
}

define( 'WFSAAS_ROUTES_VERSION', '1' );

/**
 * Each product file calls wfsaas_register_product_route() on 'init'
 * (every request — registering a rule is cheap and required every
 * time, same as WordPress's own rewrite rules). This function only
 * decides whether the *admin notice/button* below should appear —
 * gated by a version so it stops nagging once someone has pressed it
 * after the current set of routes was registered.
 */
function wfsaas_routes_need_flush() {
	return get_option( 'wfsaas_routes_version' ) !== WFSAAS_ROUTES_VERSION;
}

function wfsaas_routes_flush_notice() {
	if ( ! current_user_can( 'manage_options' ) || ! wfsaas_routes_need_flush() ) {
		return;
	}
	$url = wp_nonce_url( admin_url( 'themes.php?wfsaas_flush_routes=1' ), 'wfsaas_flush_routes' );
	echo '<div class="notice notice-info"><p><strong>Women\'s Fight SaaS:</strong> নতুন SaaS route (/crm-saas/...) ঠিকভাবে কাজ করার জন্য একবার sync করা দরকার। ';
	echo '<a href="' . esc_url( $url ) . '" class="button button-primary">SaaS Routes Sync করুন</a></p></div>';
}
add_action( 'admin_notices', 'wfsaas_routes_flush_notice' );

function wfsaas_maybe_flush_routes() {
	if ( ! isset( $_GET['wfsaas_flush_routes'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	check_admin_referer( 'wfsaas_flush_routes' );

	flush_rewrite_rules( false );
	update_option( 'wfsaas_routes_version', WFSAAS_ROUTES_VERSION );

	wp_safe_redirect( remove_query_arg( array( 'wfsaas_flush_routes', '_wpnonce' ), wp_get_referer() ?: admin_url( 'themes.php' ) ) );
	exit;
}
add_action( 'admin_init', 'wfsaas_maybe_flush_routes' );
