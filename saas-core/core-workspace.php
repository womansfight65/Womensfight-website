<?php
/**
 * SaaS Core — workspaces. A workspace is the tenant boundary: every
 * product table carries a workspace_id, and every query a product
 * runs is scoped to one. A user can belong to more than one
 * workspace (e.g. their own business, plus a client's they help run),
 * which is how "one account, multiple SaaS products/workspaces" works.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wfsaas_get_user_workspaces( $user_id ) {
	global $wpdb;
	$w = wfsaas_workspaces_table();
	$m = wfsaas_workspace_members_table();
	return $wpdb->get_results(
		$wpdb->prepare(
			"SELECT w.* FROM {$w} w INNER JOIN {$m} m ON m.workspace_id = w.id WHERE m.user_id = %d ORDER BY w.name ASC",
			$user_id
		)
	);
}

function wfsaas_user_is_member( $workspace_id, $user_id ) {
	global $wpdb;
	$m = wfsaas_workspace_members_table();
	return (bool) $wpdb->get_var(
		$wpdb->prepare( "SELECT id FROM {$m} WHERE workspace_id = %d AND user_id = %d", $workspace_id, $user_id )
	);
}

/**
 * Creates a workspace, makes $user_id its owner, and starts a crm-saas
 * trial for it (see wfsaas_start_trial() in core-entitlements.php) so
 * a brand-new customer can use the product immediately — there is no
 * payment step to wait on yet.
 */
function wfsaas_create_workspace( $name, $user_id ) {
	global $wpdb;
	$name = sanitize_text_field( $name );
	$slug = sanitize_title( $name . '-' . $user_id . '-' . wp_generate_password( 4, false ) );

	$wpdb->insert(
		wfsaas_workspaces_table(),
		array(
			'name'          => $name,
			'slug'          => $slug,
			'owner_user_id' => $user_id,
			'created_at'    => current_time( 'mysql' ),
		)
	);
	$workspace_id = (int) $wpdb->insert_id;
	if ( ! $workspace_id ) {
		return 0;
	}

	$wpdb->insert(
		wfsaas_workspace_members_table(),
		array(
			'workspace_id' => $workspace_id,
			'user_id'      => $user_id,
			'role'         => 'owner',
			'created_at'   => current_time( 'mysql' ),
		)
	);

	wfsaas_start_trial( $workspace_id, 'crm-saas' );

	return $workspace_id;
}

/**
 * Resolves which workspace the current request is for: an explicit
 * ?ws=123 (only honoured if the current user is actually a member —
 * never trust the query string alone), else the last workspace the
 * browser remembers via cookie, else the user's first workspace.
 * Returns 0 if the user has none yet.
 */
function wfsaas_current_workspace_id( $user_id ) {
	$workspaces = wfsaas_get_user_workspaces( $user_id );
	if ( ! $workspaces ) {
		return 0;
	}

	$ids = wp_list_pluck( $workspaces, 'id' );

	if ( isset( $_GET['ws'] ) ) {
		$requested = (int) $_GET['ws'];
		if ( in_array( $requested, $ids, true ) ) {
			wfsaas_remember_workspace_cookie( $requested );
			return $requested;
		}
	}

	if ( isset( $_COOKIE['wfsaas_workspace'] ) ) {
		$remembered = (int) $_COOKIE['wfsaas_workspace'];
		if ( in_array( $remembered, $ids, true ) ) {
			return $remembered;
		}
	}

	return (int) $workspaces[0]->id;
}

function wfsaas_remember_workspace_cookie( $workspace_id ) {
	if ( ! headers_sent() ) {
		setcookie( 'wfsaas_workspace', (string) $workspace_id, time() + YEAR_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true );
	}
}
