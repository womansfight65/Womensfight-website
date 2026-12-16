<?php
/**
 * WF-Lead CRM — POST handlers. Every one re-checks entitlement and
 * membership itself (never trusts that the page that linked here
 * already checked) and every write is workspace-scoped.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Called by page-crm-saas.php before rendering, so a redirect (on
 * success) can happen before any HTML is sent. Returns an error
 * string to show inline, or '' if there was nothing to handle.
 */
function wfsaas_crm_handle_post( $workspace_id, $redirect_to ) {
	if ( isset( $_POST['wfsaas_crm_create_lead'] ) ) {
		return wfsaas_crm_handle_create_lead( $workspace_id, $redirect_to );
	}
	if ( isset( $_POST['wfsaas_crm_update_status'] ) ) {
		return wfsaas_crm_handle_update_status( $workspace_id, $redirect_to );
	}
	if ( isset( $_POST['wfsaas_crm_add_activity'] ) ) {
		return wfsaas_crm_handle_add_activity( $workspace_id, $redirect_to );
	}
	return '';
}

function wfsaas_crm_handle_create_lead( $workspace_id, $redirect_to ) {
	if ( ! isset( $_POST['wfsaas_crm_nonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['wfsaas_crm_nonce'] ), 'wfsaas_crm_action' ) ) {
		return 'Security check failed, আবার চেষ্টা করুন।';
	}
	$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	if ( '' === $name ) {
		return 'নাম আবশ্যক।';
	}

	global $wpdb;
	$wpdb->insert(
		wfsaas_crm_leads_table(),
		array(
			'workspace_id' => $workspace_id,
			'name'         => $name,
			'phone'        => isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '',
			'email'        => isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '',
			'source'       => isset( $_POST['source'] ) ? sanitize_text_field( wp_unslash( $_POST['source'] ) ) : '',
			'status'       => 'new',
			'notes'        => isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '',
			'created_by'   => get_current_user_id(),
			'created_at'   => current_time( 'mysql' ),
			'updated_at'   => current_time( 'mysql' ),
		)
	);

	wp_safe_redirect( $redirect_to );
	exit;
}

function wfsaas_crm_handle_update_status( $workspace_id, $redirect_to ) {
	if ( ! isset( $_POST['wfsaas_crm_nonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['wfsaas_crm_nonce'] ), 'wfsaas_crm_action' ) ) {
		return 'Security check failed, আবার চেষ্টা করুন।';
	}
	$lead_id = isset( $_POST['lead_id'] ) ? (int) $_POST['lead_id'] : 0;
	$status  = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
	$valid   = wfsaas_crm_statuses();

	if ( ! $lead_id || ! isset( $valid[ $status ] ) ) {
		return 'তথ্য সঠিক নয়।';
	}
	// Ownership check — a lead from another workspace can never be touched,
	// even if someone guesses its numeric id.
	if ( ! wfsaas_crm_get_lead( $workspace_id, $lead_id ) ) {
		return 'এই Lead খুঁজে পাওয়া যায়নি।';
	}

	global $wpdb;
	$wpdb->update(
		wfsaas_crm_leads_table(),
		array( 'status' => $status, 'updated_at' => current_time( 'mysql' ) ),
		array( 'id' => $lead_id, 'workspace_id' => $workspace_id )
	);

	wp_safe_redirect( $redirect_to );
	exit;
}

function wfsaas_crm_handle_add_activity( $workspace_id, $redirect_to ) {
	if ( ! isset( $_POST['wfsaas_crm_nonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['wfsaas_crm_nonce'] ), 'wfsaas_crm_action' ) ) {
		return 'Security check failed, আবার চেষ্টা করুন।';
	}
	$lead_id = isset( $_POST['lead_id'] ) ? (int) $_POST['lead_id'] : 0;
	$note    = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';

	if ( ! $lead_id || '' === $note ) {
		return 'নোট লিখুন।';
	}
	if ( ! wfsaas_crm_get_lead( $workspace_id, $lead_id ) ) {
		return 'এই Lead খুঁজে পাওয়া যায়নি।';
	}

	global $wpdb;
	$wpdb->insert(
		wfsaas_crm_activities_table(),
		array(
			'lead_id'      => $lead_id,
			'workspace_id' => $workspace_id,
			'note'         => $note,
			'created_by'   => get_current_user_id(),
			'created_at'   => current_time( 'mysql' ),
		)
	);

	wp_safe_redirect( $redirect_to );
	exit;
}
