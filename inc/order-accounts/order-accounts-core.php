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

define( 'WFA_OA_DB_VERSION', '1.1' );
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
			expense_category VARCHAR(60) NOT NULL DEFAULT '',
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
			KEY delivery_date (delivery_date),
			KEY expense_category (expense_category)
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

/**
 * Preset list for the "ব্যয়ের খাত" (expense category) field, plus a
 * "+ Custom" sentinel the UI swaps for free text — same pattern as
 * Lead CRM's Course/Service field.
 */
function wfa_oa_expense_categories() {
	return array( 'Production Cost', 'Freelancer / Staff Payment', 'Software / Tools', 'Logistics / Delivery', 'Office / Admin', 'Other' );
}

/**
 * Shared WHERE-clause builder for search/year/month/category filters
 * — used by wfa_oa_query_orders(), wfa_oa_get_stats() and the
 * category-breakdown table, so the three never drift out of sync with
 * each other for the same filter selection. Year/month filter on
 * work_start_date; an order with no start date is excluded whenever a
 * year or month filter is active (there's no date to match against).
 */
function wfa_oa_build_where( $args ) {
	global $wpdb;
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
	if ( '' !== $args['year'] ) {
		$where[]  = 'YEAR(work_start_date) = %d';
		$params[] = (int) $args['year'];
	}
	if ( '' !== $args['month'] ) {
		$where[]  = 'MONTH(work_start_date) = %d';
		$params[] = (int) $args['month'];
	}
	if ( '' !== $args['category'] ) {
		$where[]  = 'expense_category = %s';
		$params[] = $args['category'];
	}

	return array( $where, $params );
}

function wfa_oa_filter_defaults() {
	return array( 'search' => '', 'year' => '', 'month' => '', 'category' => '' );
}

function wfa_oa_get_stats( $args = array() ) {
	global $wpdb;
	$table = wfa_oa_orders_table();
	$args  = wp_parse_args( $args, wfa_oa_filter_defaults() );

	list( $where, $params ) = wfa_oa_build_where( $args );
	$where_sql = implode( ' AND ', $where );

	$select = function ( $expr ) use ( $wpdb, $table, $where_sql, $params ) {
		$sql = "SELECT {$expr} FROM {$table} WHERE {$where_sql}";
		return $params ? $wpdb->get_var( $wpdb->prepare( $sql, $params ) ) : $wpdb->get_var( $sql );
	};

	return array(
		'total_orders'  => (int) $select( 'COUNT(*)' ),
		'total_income'  => (float) $select( 'COALESCE(SUM(total_income),0)' ),
		'total_expense' => (float) $select( 'COALESCE(SUM(total_expense),0)' ),
		'total_ad'      => (float) $select( 'COALESCE(SUM(ad_deposit),0)' ),
		'total_profit'  => (float) $select( 'COALESCE(SUM(total_profit),0)' ),
	);
}

/**
 * "ব্যয় কোন খাতে হচ্ছে" breakdown — total other_expense grouped by
 * expense_category, respecting whatever year/month/search filter is
 * currently active, so it always matches what the table above it shows.
 */
function wfa_oa_get_expense_breakdown( $args = array() ) {
	global $wpdb;
	$table = wfa_oa_orders_table();
	$args  = wp_parse_args( $args, wfa_oa_filter_defaults() );

	list( $where, $params ) = wfa_oa_build_where( $args );
	$where_sql = implode( ' AND ', $where );
	$sql       = "SELECT expense_category, SUM(other_expense) AS total FROM {$table} WHERE {$where_sql} AND other_expense > 0 GROUP BY expense_category ORDER BY total DESC";

	return $params ? $wpdb->get_results( $wpdb->prepare( $sql, $params ) ) : $wpdb->get_results( $sql );
}

/**
 * Distinct years present in the data (for the Year filter dropdown) —
 * always includes the current year even with no orders yet, so the
 * filter isn't empty on a fresh install.
 */
function wfa_oa_available_years() {
	global $wpdb;
	$table = wfa_oa_orders_table();
	$years = $wpdb->get_col( "SELECT DISTINCT YEAR(work_start_date) FROM {$table} WHERE work_start_date IS NOT NULL ORDER BY YEAR(work_start_date) DESC" );
	$years = array_map( 'intval', $years );

	// Always offer a fixed range (2024–2035) regardless of data, so
	// future-dated orders can be filed/filtered in advance.
	for ( $y = 2035; $y >= 2024; $y-- ) {
		if ( ! in_array( $y, $years, true ) ) {
			$years[] = $y;
		}
	}
	rsort( $years );
	return $years;
}

function wfa_oa_query_orders( $args = array() ) {
	global $wpdb;
	$table = wfa_oa_orders_table();
	$args  = wp_parse_args( $args, array_merge( wfa_oa_filter_defaults(), array( 'limit' => 200 ) ) );

	list( $where, $params ) = wfa_oa_build_where( $args );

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
require_once __DIR__ . '/order-accounts-ad-ledger.php';
