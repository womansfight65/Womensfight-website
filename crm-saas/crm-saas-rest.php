<?php
/**
 * WF-Lead CRM — REST API, namespaced wf-saas-crm/v1 (same convention
 * as the existing wfa-crm/v1 namespace in inc/leadcrm/crm-rest-api.php).
 * Not used by the server-rendered pages above (those use plain POST
 * forms so the product works with no JS) — this exists for future
 * integrations (a mobile app, Zapier, etc.) and is gated exactly the
 * same way: logged in, a member of the workspace, and that workspace
 * entitled to crm-saas.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wfsaas_crm_rest_permission_check( $request ) {
	if ( ! wfsaas_user_can_access() ) {
		return new WP_Error( 'wfsaas_forbidden', 'লগইন প্রয়োজন।', array( 'status' => 401 ) );
	}
	$workspace_id = (int) $request->get_param( 'workspace_id' );
	if ( ! $workspace_id || ! wfsaas_user_is_member( $workspace_id, get_current_user_id() ) ) {
		return new WP_Error( 'wfsaas_forbidden', 'এই Workspace-এ আপনার অ্যাক্সেস নেই।', array( 'status' => 403 ) );
	}
	if ( ! wfsaas_workspace_can_use( $workspace_id, 'crm-saas' ) ) {
		return new WP_Error( 'wfsaas_forbidden', 'এই Workspace-এর crm-saas সাবস্ক্রিপশন সক্রিয় নেই।', array( 'status' => 402 ) );
	}
	return true;
}

function wfsaas_crm_rest_list_leads( $request ) {
	$workspace_id = (int) $request->get_param( 'workspace_id' );
	$leads        = wfsaas_crm_get_leads( $workspace_id );
	return rest_ensure_response( $leads );
}

function wfsaas_crm_rest_create_lead( $request ) {
	$workspace_id = (int) $request->get_param( 'workspace_id' );
	global $wpdb;
	$wpdb->insert(
		wfsaas_crm_leads_table(),
		array(
			'workspace_id' => $workspace_id,
			'name'         => sanitize_text_field( $request->get_param( 'name' ) ),
			'phone'        => sanitize_text_field( (string) $request->get_param( 'phone' ) ),
			'email'        => sanitize_email( (string) $request->get_param( 'email' ) ),
			'source'       => sanitize_text_field( (string) $request->get_param( 'source' ) ),
			'status'       => 'new',
			'notes'        => sanitize_textarea_field( (string) $request->get_param( 'notes' ) ),
			'created_by'   => get_current_user_id(),
			'created_at'   => current_time( 'mysql' ),
			'updated_at'   => current_time( 'mysql' ),
		)
	);
	return rest_ensure_response( array( 'lead_id' => (int) $wpdb->insert_id ) );
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'wf-saas-crm/v1',
			'/leads',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => 'wfsaas_crm_rest_list_leads',
					'permission_callback' => 'wfsaas_crm_rest_permission_check',
					'args'                => array( 'workspace_id' => array( 'required' => true, 'type' => 'integer' ) ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => 'wfsaas_crm_rest_create_lead',
					'permission_callback' => 'wfsaas_crm_rest_permission_check',
					'args'                => array(
						'workspace_id' => array( 'required' => true, 'type' => 'integer' ),
						'name'         => array( 'required' => true, 'type' => 'string' ),
					),
				),
			)
		);
	}
);
