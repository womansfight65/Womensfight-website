<?php
/**
 * SaaS Core — shared tables: workspaces, workspace membership, and
 * per-product subscriptions. Every path-based SaaS product (crm-saas,
 * and later invoice-saas/stock-saas/etc.) reads these three tables to
 * answer "which workspace is this request for, and is that workspace
 * entitled to this product" — it never defines its own account system.
 *
 * Product-specific data (e.g. crm-saas's leads) lives in that
 * product's own tables, each with a workspace_id column, in that
 * product's own directory. saas-core never touches product tables.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WFSAAS_CORE_DB_VERSION', '1.0' );

function wfsaas_workspaces_table() {
	global $wpdb;
	return $wpdb->prefix . 'wfsaas_workspaces';
}
function wfsaas_workspace_members_table() {
	global $wpdb;
	return $wpdb->prefix . 'wfsaas_workspace_members';
}
function wfsaas_subscriptions_table() {
	global $wpdb;
	return $wpdb->prefix . 'wfsaas_subscriptions';
}

/**
 * Safe to run on every request — dbDelta only ever creates tables or
 * adds columns/keys that are missing; it never drops or alters
 * existing data. Gated by a stored version so it is a no-op once the
 * schema is current, same pattern as every other module in this theme
 * (see inc/leadcrm/crm-core.php).
 */
function wfsaas_core_maybe_upgrade_db() {
	if ( get_option( 'wfsaas_core_db_version' ) === WFSAAS_CORE_DB_VERSION ) {
		return;
	}

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	global $wpdb;
	$charset_collate = $wpdb->get_charset_collate();

	dbDelta(
		"CREATE TABLE " . wfsaas_workspaces_table() . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(190) NOT NULL,
			slug VARCHAR(190) NOT NULL,
			owner_user_id BIGINT UNSIGNED NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY slug (slug),
			KEY owner_user_id (owner_user_id)
		) {$charset_collate};"
	);

	dbDelta(
		"CREATE TABLE " . wfsaas_workspace_members_table() . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			workspace_id BIGINT UNSIGNED NOT NULL,
			user_id BIGINT UNSIGNED NOT NULL,
			role VARCHAR(20) NOT NULL DEFAULT 'member',
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY workspace_user (workspace_id, user_id),
			KEY user_id (user_id)
		) {$charset_collate};"
	);

	dbDelta(
		"CREATE TABLE " . wfsaas_subscriptions_table() . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			workspace_id BIGINT UNSIGNED NOT NULL,
			product_slug VARCHAR(40) NOT NULL,
			plan VARCHAR(40) NOT NULL DEFAULT 'trial',
			status VARCHAR(20) NOT NULL DEFAULT 'trialing',
			current_period_end DATETIME NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY workspace_product (workspace_id, product_slug),
			KEY product_slug (product_slug)
		) {$charset_collate};"
	);

	update_option( 'wfsaas_core_db_version', WFSAAS_CORE_DB_VERSION );
}
add_action( 'init', 'wfsaas_core_maybe_upgrade_db' );
