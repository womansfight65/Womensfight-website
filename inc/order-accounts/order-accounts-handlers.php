<?php
/**
 * Order Accounts — AJAX handlers. Every handler:
 * - requires is_user_logged_in() + current_user_can(WFA_OA_CAP)
 * - verifies the 'wfa_oa_nonce' nonce
 * - sanitizes all input, uses $wpdb->prepare()/insert()/update() with
 *   carefully counted format arrays
 * - returns wp_send_json_success()/wp_send_json_error()
 *
 * Registered only as wp_ajax_* (never wp_ajax_nopriv_*) — a logged-out
 * visitor gets WordPress's standard "0" response, nothing else.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wfa_oa_ajax_guard() {
	if ( ! wfa_oa_user_can_access() ) {
		wp_send_json_error( array( 'message' => 'অনুমতি নেই।' ), 403 );
	}
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['nonce'] ), 'wfa_oa_nonce' ) ) {
		wp_send_json_error( array( 'message' => 'Security check failed, পেজ রিফ্রেশ করুন।' ), 403 );
	}
}

function wfa_oa_ajax_get_dashboard() {
	wfa_oa_ajax_guard();

	$args = array(
		'search'   => isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '',
		'year'     => isset( $_POST['year'] ) ? sanitize_text_field( wp_unslash( $_POST['year'] ) ) : '',
		'month'    => isset( $_POST['month'] ) ? sanitize_text_field( wp_unslash( $_POST['month'] ) ) : '',
		'category' => isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : '',
	);

	ob_start();
	wfa_oa_render_stats_cards( $args );
	$stats_html = ob_get_clean();

	ob_start();
	wfa_oa_render_expense_breakdown( $args );
	$breakdown_html = ob_get_clean();

	ob_start();
	wfa_oa_render_orders_table( wfa_oa_query_orders( $args ) );
	$table_html = ob_get_clean();

	wp_send_json_success( array( 'stats' => $stats_html, 'breakdown' => $breakdown_html, 'table' => $table_html ) );
}
add_action( 'wp_ajax_wfa_oa_get_dashboard', 'wfa_oa_ajax_get_dashboard' );

function wfa_oa_ajax_get_drawer() {
	wfa_oa_ajax_guard();
	$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;

	ob_start();
	wfa_oa_render_order_drawer( $order_id );
	wp_send_json_success( array( 'html' => ob_get_clean() ) );
}
add_action( 'wp_ajax_wfa_oa_get_drawer', 'wfa_oa_ajax_get_drawer' );

function wfa_oa_ajax_get_new_order_form() {
	wfa_oa_ajax_guard();
	ob_start();
	wfa_oa_render_new_order_form();
	wp_send_json_success( array( 'html' => ob_get_clean() ) );
}
add_action( 'wp_ajax_wfa_oa_get_new_order_form', 'wfa_oa_ajax_get_new_order_form' );

/**
 * Shared field collection used by both create and update — sanitizes
 * every field and computes total_expense/total_profit from the raw
 * income/expense/ad-deposit inputs.
 */
function wfa_oa_collect_order_fields() {
	$total_income  = isset( $_POST['total_income'] ) ? (float) $_POST['total_income'] : 0;
	$other_expense = isset( $_POST['other_expense'] ) ? (float) $_POST['other_expense'] : 0;
	$ad_deposit    = isset( $_POST['ad_deposit'] ) ? (float) $_POST['ad_deposit'] : 0;
	list( $total_expense, $total_profit ) = wfa_oa_compute_totals( $total_income, $other_expense, $ad_deposit );

	return array(
		'customer_name'    => isset( $_POST['customer_name'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_name'] ) ) : '',
		'mobile'           => isset( $_POST['mobile'] ) ? sanitize_text_field( wp_unslash( $_POST['mobile'] ) ) : '',
		'product'          => isset( $_POST['product'] ) ? sanitize_text_field( wp_unslash( $_POST['product'] ) ) : '',
		'payment_amount'   => isset( $_POST['payment_amount'] ) ? round( (float) $_POST['payment_amount'], 2 ) : 0,
		'work_start_date'  => ! empty( $_POST['work_start_date'] ) ? sanitize_text_field( wp_unslash( $_POST['work_start_date'] ) ) : null,
		'delivery_date'    => ! empty( $_POST['delivery_date'] ) ? sanitize_text_field( wp_unslash( $_POST['delivery_date'] ) ) : null,
		'total_income'     => round( $total_income, 2 ),
		'other_expense'    => round( $other_expense, 2 ),
		'expense_category' => isset( $_POST['expense_category'] ) ? sanitize_text_field( wp_unslash( $_POST['expense_category'] ) ) : '',
		'ad_deposit'       => round( $ad_deposit, 2 ),
		'total_expense'    => $total_expense,
		'total_profit'     => $total_profit,
		'notes'            => isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '',
	);
}

function wfa_oa_ajax_create_order() {
	wfa_oa_ajax_guard();
	global $wpdb;

	$data = wfa_oa_collect_order_fields();
	if ( '' === $data['customer_name'] || '' === $data['mobile'] ) {
		wp_send_json_error( array( 'message' => 'নাম ও মোবাইল নং আবশ্যক।' ) );
	}

	$data['order_code'] = wfa_oa_next_order_code();
	$data['created_by'] = get_current_user_id();
	$data['created_at'] = current_time( 'mysql' );

	$wpdb->insert(
		wfa_oa_orders_table(),
		$data,
		array( '%s', '%s', '%s', '%f', '%s', '%s', '%f', '%f', '%s', '%f', '%f', '%f', '%s', '%s', '%d', '%s' )
	);

	wp_send_json_success( array( 'order_id' => $wpdb->insert_id ) );
}
add_action( 'wp_ajax_wfa_oa_create_order', 'wfa_oa_ajax_create_order' );

function wfa_oa_ajax_update_order() {
	wfa_oa_ajax_guard();
	global $wpdb;

	$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
	if ( ! $order_id || ! wfa_oa_get_order( $order_id ) ) {
		wp_send_json_error( array( 'message' => 'অর্ডার খুঁজে পাওয়া যায়নি।' ) );
	}

	$data = wfa_oa_collect_order_fields();
	if ( '' === $data['customer_name'] || '' === $data['mobile'] ) {
		wp_send_json_error( array( 'message' => 'নাম ও মোবাইল নং আবশ্যক।' ) );
	}

	$data['updated_by'] = get_current_user_id();
	$data['updated_at'] = current_time( 'mysql' );

	$wpdb->update(
		wfa_oa_orders_table(),
		$data,
		array( 'id' => $order_id ),
		array( '%s', '%s', '%s', '%f', '%s', '%s', '%f', '%f', '%s', '%f', '%f', '%f', '%s', '%d', '%s' ),
		array( '%d' )
	);

	ob_start();
	wfa_oa_render_order_drawer( $order_id );
	wp_send_json_success( array( 'html' => ob_get_clean() ) );
}
add_action( 'wp_ajax_wfa_oa_update_order', 'wfa_oa_ajax_update_order' );

/**
 * Delete an order permanently — admin-only (manage_options), same as
 * Lead CRM's delete, since this is destructive and irreversible.
 */
function wfa_oa_ajax_delete_order() {
	wfa_oa_ajax_guard();
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'শুধু Administrator অর্ডার ডিলিট করতে পারেন।' ), 403 );
	}
	global $wpdb;

	$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
	if ( ! $order_id || ! wfa_oa_get_order( $order_id ) ) {
		wp_send_json_error( array( 'message' => 'অর্ডার খুঁজে পাওয়া যায়নি।' ) );
	}

	$wpdb->delete( wfa_oa_orders_table(), array( 'id' => $order_id ), array( '%d' ) );
	wp_send_json_success( array( 'deleted' => true ) );
}
add_action( 'wp_ajax_wfa_oa_delete_order', 'wfa_oa_ajax_delete_order' );
