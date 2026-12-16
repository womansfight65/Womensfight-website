<?php
/**
 * WF-Lead CRM (crm-saas) — own tables, every row workspace-scoped.
 * Deliberately separate from inc/leadcrm/'s wfa_crm_* tables (that
 * module is Academy-admissions-specific and untouched by this one) —
 * see saas-core/README context in the repo for why.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WFSAAS_CRM_DB_VERSION', '1.0' );

function wfsaas_crm_leads_table() {
	global $wpdb;
	return $wpdb->prefix . 'wfsaas_crm_leads';
}
function wfsaas_crm_activities_table() {
	global $wpdb;
	return $wpdb->prefix . 'wfsaas_crm_activities';
}

function wfsaas_crm_maybe_upgrade_db() {
	if ( get_option( 'wfsaas_crm_db_version' ) === WFSAAS_CRM_DB_VERSION ) {
		return;
	}

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	global $wpdb;
	$charset_collate = $wpdb->get_charset_collate();

	dbDelta(
		"CREATE TABLE " . wfsaas_crm_leads_table() . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			workspace_id BIGINT UNSIGNED NOT NULL,
			name VARCHAR(190) NOT NULL,
			phone VARCHAR(40) NOT NULL DEFAULT '',
			email VARCHAR(190) NOT NULL DEFAULT '',
			source VARCHAR(60) NOT NULL DEFAULT '',
			status VARCHAR(20) NOT NULL DEFAULT 'new',
			notes TEXT NULL,
			created_by BIGINT UNSIGNED NOT NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY workspace_status (workspace_id, status)
		) {$charset_collate};"
	);

	dbDelta(
		"CREATE TABLE " . wfsaas_crm_activities_table() . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			lead_id BIGINT UNSIGNED NOT NULL,
			workspace_id BIGINT UNSIGNED NOT NULL,
			note TEXT NOT NULL,
			created_by BIGINT UNSIGNED NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY lead_id (lead_id)
		) {$charset_collate};"
	);

	update_option( 'wfsaas_crm_db_version', WFSAAS_CRM_DB_VERSION );
}
add_action( 'init', 'wfsaas_crm_maybe_upgrade_db' );

function wfsaas_crm_statuses() {
	return array(
		'new'         => 'New',
		'contacted'   => 'Contacted',
		'qualified'   => 'Qualified',
		'won'         => 'Won',
		'lost'        => 'Lost',
	);
}

/** Always workspace-scoped — this is the multi-tenant isolation boundary. */
function wfsaas_crm_get_leads( $workspace_id ) {
	global $wpdb;
	$table = wfsaas_crm_leads_table();
	return $wpdb->get_results(
		$wpdb->prepare( "SELECT * FROM {$table} WHERE workspace_id = %d ORDER BY created_at DESC", $workspace_id )
	);
}

/** Returns null if the lead doesn't belong to this workspace — callers must check. */
function wfsaas_crm_get_lead( $workspace_id, $lead_id ) {
	global $wpdb;
	$table = wfsaas_crm_leads_table();
	return $wpdb->get_row(
		$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d AND workspace_id = %d", $lead_id, $workspace_id )
	);
}

function wfsaas_crm_get_activities( $workspace_id, $lead_id ) {
	global $wpdb;
	$table = wfsaas_crm_activities_table();
	return $wpdb->get_results(
		$wpdb->prepare( "SELECT * FROM {$table} WHERE lead_id = %d AND workspace_id = %d ORDER BY created_at DESC", $lead_id, $workspace_id )
	);
}
