<?php
/**
 * Order Accounts — per-customer-order profit tracker, fully isolated
 * module (own table, own login-gated front-end page, own AJAX
 * handlers). Does not touch Lead CRM, WF Simple Accounts' ledger
 * tables, or Client Projects.
 *
 * One new table:
 * - {$wpdb->prefix}wfa_oa_orders — one row per customer order, with
 *   income, expense (including an ad-deposit sub-field that's summed
 *   into the total) and profit.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WFA_OA_DB_VERSION', '1.0' );
define( 'WFA_OA_CAP', 'wfa_access_order_accounts' );

function wfa_oa_orders_table() {
	global $wpdb;
	return $wpdb->prefix . 'wfa_oa_orders';
}

/**
 * Table creation/upgrade — safe to run on every request; only ever
 * creates, never alters/drops existing data, gated by a stored
 * version so it's a no-op once current.
 */
function wfa_oa_maybe_upgrade_db() {
	if ( get_option( 'wfa_oa_db_version' ) === WFA_OA_DB_VERSION ) {
		return;
	}

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	global $wpdb;
	$charset_collate = $wpdb->get_charset_collate();

	dbDelta(
		"CREATE TABLE " . wfa_oa_orders_table() . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			order_code VARCHAR(20) NOT NULL,
			customer_name VARCHAR(190) NOT NULL DEFAULT '',
			mobile VARCHAR(40) NOT NULL DEFAULT '',
			product VARCHAR(190) NOT NULL DEFAULT '',
			payment_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
			work_start_date DATE NULL,
			delivery_date DATE NULL,
			total_income DECIMAL(12,2) NOT NULL DEFAULT 0,
			other_expense DECIMAL(12,2) NOT NULL DEFAULT 0,
			ad_deposit DECIMAL(12,2) NOT NULL DEFAULT 0,
			total_expense DECIMAL(12,2) NOT NULL DEFAULT 0,
			total_profit DECIMAL(12,2) NOT NULL DEFAULT 0,
			notes TEXT NULL,
			created_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			updated_by BIGINT UNSIGNED NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY  (id),
			KEY work_start_date (work_start_date),
			KEY delivery_date (delivery_date)
		) {$charset_collate};"
	);

	update_option( 'wfa_oa_db_version', WFA_OA_DB_VERSION );
}
add_action( 'init', 'wfa_oa_maybe_upgrade_db' );

/**
 * A dedicated "Order Accounts User" role with exactly one real
 * capability (WFA_OA_CAP) — a staff member logging in can reach ONLY
 * this dashboard, nothing else in wp-admin, because they have no
 * other capability at all. Administrators get the same capability
 * added directly so they can access it too without a role change.
 */
function wfa_oa_maybe_register_role() {
	if ( ! get_role( 'wfa_oa_user' ) ) {
		add_role( 'wfa_oa_user', 'Order Accounts User', array( 'read' => true, WFA_OA_CAP => true ) );
	}
	$admin = get_role( 'administrator' );
	if ( $admin && ! $admin->has_cap( WFA_OA_CAP ) ) {
		$admin->add_cap( WFA_OA_CAP );
	}
}
add_action( 'init', 'wfa_oa_maybe_register_role' );

function wfa_oa_user_can_access() {
	return is_user_logged_in() && current_user_can( WFA_OA_CAP );
}

/**
 * Human-readable, sequential order code (OA-00001, OA-00002, ...)
 * shown to staff instead of the raw auto-increment id.
 */
function wfa_oa_next_order_code() {
	global $wpdb;
	$table = wfa_oa_orders_table();
	$max   = (int) $wpdb->get_var( "SELECT MAX(id) FROM {$table}" );
	return sprintf( 'OA-%05d', $max + 1 );
}

/**
 * Recompute total_expense (other_expense + ad_deposit) and
 * total_profit (total_income - total_expense) from the two raw input
 * fields — called on every create/update so the stored totals never
 * drift from the fields staff actually typed.
 */
function wfa_oa_compute_totals( $total_income, $other_expense, $ad_deposit ) {
	$total_expense = round( (float) $other_expense + (float) $ad_deposit, 2 );
	$total_profit  = round( (float) $total_income - $total_expense, 2 );
	return array( $total_expense, $total_profit );
}

function wfa_oa_get_stats() {
	global $wpdb;
	$table = wfa_oa_orders_table();

	return array(
		'total_orders'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ),
		'total_income'  => (float) $wpdb->get_var( "SELECT COALESCE(SUM(total_income),0) FROM {$table}" ),
		'total_expense' => (float) $wpdb->get_var( "SELECT COALESCE(SUM(total_expense),0) FROM {$table}" ),
		'total_ad'      => (float) $wpdb->get_var( "SELECT COALESCE(SUM(ad_deposit),0) FROM {$table}" ),
		'total_profit'  => (float) $wpdb->get_var( "SELECT COALESCE(SUM(total_profit),0) FROM {$table}" ),
	);
}

function wfa_oa_query_orders( $args = array() ) {
	global $wpdb;
	$table = wfa_oa_orders_table();

	$defaults = array(
		'search' => '',
		'limit'  => 200,
	);
	$args = wp_parse_args( $args, $defaults );

	$where  = array( '1=1' );
	$params = array();

	if ( '' !== $args['search'] ) {
		$where[]  = '(customer_name LIKE %s OR mobile LIKE %s OR product LIKE %s OR order_code LIKE %s)';
		$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
		$params[] = $like;
		$params[] = $like;
		$params[] = $like;
		$params[] = $like;
	}

	$sql = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY id DESC LIMIT %d';
	$params[] = (int) $args['limit'];

	return $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
}

function wfa_oa_get_order( $order_id ) {
	global $wpdb;
	$table = wfa_oa_orders_table();
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $order_id ) );
}

require_once __DIR__ . '/order-accounts-render.php';
require_once __DIR__ . '/order-accounts-handlers.php';
