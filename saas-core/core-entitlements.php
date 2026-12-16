<?php
/**
 * SaaS Core — product registry + entitlement checks.
 *
 * Only "crm-saas" is implemented. The other eight are listed here as
 * known-but-not-built so saas-core's own code (the workspace switcher,
 * the subscriptions list) has real labels to show instead of a raw
 * slug, without any of them having a working product behind it yet.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wfsaas_product_registry() {
	return array(
		'crm-saas'         => array( 'label' => 'WF-Lead CRM', 'path' => '/crm-saas/', 'available' => true ),
		'invoice-saas'     => array( 'label' => 'Invoice', 'path' => '/invoice-saas/', 'available' => false ),
		'stock-saas'       => array( 'label' => 'Stock', 'path' => '/stock-saas/', 'available' => false ),
		'cashbook-saas'    => array( 'label' => 'Cashbook', 'path' => '/cashbook-saas/', 'available' => false ),
		'attendance-saas'  => array( 'label' => 'Attendance', 'path' => '/attendance-saas/', 'available' => false ),
		'booking-saas'     => array( 'label' => 'Booking', 'path' => '/booking-saas/', 'available' => false ),
		'task-saas'        => array( 'label' => 'Task', 'path' => '/task-saas/', 'available' => false ),
		'content-saas'     => array( 'label' => 'Content', 'path' => '/content-saas/', 'available' => false ),
		'quotation-saas'   => array( 'label' => 'Quotation', 'path' => '/quotation-saas/', 'available' => false ),
	);
}

/**
 * True only if the workspace has a subscription row for this product
 * whose status is 'active' or 'trialing', and (when set) the trial/
 * period hasn't already ended. No payment gateway exists yet, so the
 * only way a subscription row gets created right now is
 * wfsaas_start_trial() below — this function only ever reads.
 */
function wfsaas_workspace_can_use( $workspace_id, $product_slug ) {
	global $wpdb;
	$table = wfsaas_subscriptions_table();
	$row   = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT status, current_period_end FROM {$table} WHERE workspace_id = %d AND product_slug = %s",
			$workspace_id,
			$product_slug
		)
	);
	if ( ! $row ) {
		return false;
	}
	if ( ! in_array( $row->status, array( 'active', 'trialing' ), true ) ) {
		return false;
	}
	if ( $row->current_period_end && strtotime( $row->current_period_end ) < time() ) {
		return false;
	}
	return true;
}

/**
 * Placeholder entitlement grant until real payment management exists:
 * every new workspace gets a 14-day trial of crm-saas automatically,
 * so the product is usable end-to-end right now. This is a deliberate
 * stand-in, not a hidden default — flagged here for whoever wires up
 * real billing later to replace with an actual checkout flow.
 */
function wfsaas_start_trial( $workspace_id, $product_slug, $days = 14 ) {
	global $wpdb;
	$table = wfsaas_subscriptions_table();
	$wpdb->query(
		$wpdb->prepare(
			"INSERT INTO {$table} (workspace_id, product_slug, plan, status, current_period_end, created_at)
			 VALUES (%d, %s, 'trial', 'trialing', %s, %s)
			 ON DUPLICATE KEY UPDATE plan = plan",
			$workspace_id,
			$product_slug,
			gmdate( 'Y-m-d H:i:s', time() + $days * DAY_IN_SECONDS ),
			current_time( 'mysql' )
		)
	);
}
