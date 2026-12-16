<?php
/**
 * Template for the "WF-Lead CRM" SaaS product page (slug: crm-saas).
 * WordPress's template hierarchy picks this file automatically for
 * any page whose slug is "crm-saas" — same mechanism as the existing
 * page-crm-lead.php, page-wf-invoice.php, etc. Nothing in functions.php
 * registers this page's routing/SEO/menu; see crm-saas/crm-saas.php
 * for the one require_once line that loads this product's PHP.
 *
 * Deliberately skips get_header()/get_footer() — this is a product
 * dashboard, not a marketing page.
 *
 * One-time manual setup required (see README.md): create a WordPress
 * Page with slug "crm-saas", then use the "SaaS Routes Sync" button
 * (saas-core/core-rewrite.php) so /crm-saas/leads etc. resolve.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( isset( $_GET['wfsaas_logout'] ) ) {
	wp_logout();
	wp_safe_redirect( get_permalink() );
	exit;
}

$self = trailingslashit( get_permalink() );

if ( ! wfsaas_user_can_access() ) {
	$login_error = wfsaas_handle_login_post( $self . (string) get_query_var( 'wf_crm_route' ) );
	wp_enqueue_style( 'womensfight-style', get_stylesheet_uri() );
	wp_enqueue_style( 'wfsaas-core', get_template_directory_uri() . '/saas-core/assets/core.css', array( 'womensfight-style' ) );
	?><!DOCTYPE html>
	<html <?php language_attributes(); ?>>
	<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>লগইন — WF-Lead CRM</title>
	<?php wp_head(); ?>
	</head>
	<body <?php body_class( 'wfsaas-shell' ); ?>>
		<?php wfsaas_render_login_screen( $login_error ); ?>
	<?php wp_footer(); ?>
	</body>
	</html>
	<?php
	exit;
}

$user_id    = get_current_user_id();
$workspaces = wfsaas_get_user_workspaces( $user_id );

$onboard_error = '';
if ( ! $workspaces && isset( $_POST['wfsaas_create_workspace'] ) ) {
	if ( ! isset( $_POST['wfsaas_workspace_nonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['wfsaas_workspace_nonce'] ), 'wfsaas_create_workspace' ) ) {
		$onboard_error = 'Security check failed, আবার চেষ্টা করুন।';
	} elseif ( empty( $_POST['workspace_name'] ) ) {
		$onboard_error = 'Workspace-এর নাম দিন।';
	} else {
		wfsaas_create_workspace( wp_unslash( $_POST['workspace_name'] ), $user_id );
		wp_safe_redirect( $self );
		exit;
	}
	$workspaces = wfsaas_get_user_workspaces( $user_id );
}

wp_enqueue_style( 'womensfight-style', get_stylesheet_uri() );
wp_enqueue_style( 'wfsaas-core', get_template_directory_uri() . '/saas-core/assets/core.css', array( 'womensfight-style' ) );
wp_enqueue_style( 'wfsaas-crm', get_template_directory_uri() . '/crm-saas/assets/crm-saas.css', array( 'wfsaas-core' ) );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>WF-Lead CRM</title>
<?php wp_head(); ?>
</head>
<body <?php body_class( 'wfsaas-shell' ); ?>>

<?php if ( ! $workspaces ) : ?>
	<?php wfsaas_crm_render_onboarding( $onboard_error ); ?>
<?php else :
	$workspace_id = wfsaas_current_workspace_id( $user_id );
	$route        = trim( (string) get_query_var( 'wf_crm_route' ), '/' );
	$route_parts  = $route ? explode( '/', $route ) : array();
	$section      = $route_parts[0] ?? '';

	if ( ! wfsaas_workspace_can_use( $workspace_id, 'crm-saas' ) ) :
		wfsaas_crm_render_topbar( $section ?: 'dashboard', $workspaces, $workspace_id );
		?>
		<div class="wfsaas-main">
			<p class="wfsaas-auth-error">এই Workspace-এর crm-saas সাবস্ক্রিপশন সক্রিয় নেই।</p>
		</div>
	<?php else :
		$post_error = wfsaas_crm_handle_post( $workspace_id, $self . $route );
		wfsaas_crm_render_topbar( $section ?: 'dashboard', $workspaces, $workspace_id );

		if ( 'leads' === $section && isset( $route_parts[1] ) ) {
			wfsaas_crm_render_lead_detail( $workspace_id, (int) $route_parts[1], $post_error );
		} elseif ( 'leads' === $section ) {
			wfsaas_crm_render_leads_list( $workspace_id, $post_error );
		} else {
			wfsaas_crm_render_dashboard( $workspace_id );
		}
	endif;
endif; ?>

<?php wp_footer(); ?>
</body>
</html>
