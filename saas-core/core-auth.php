<?php
/**
 * SaaS Core — authentication. Reuses WordPress's own user accounts
 * and wp_signon() (same mechanism as inc/leadcrm/page-crm-lead.php),
 * so one WP login works across every SaaS product. A dedicated
 * capability keeps a plain SaaS customer out of wp-admin entirely —
 * they only ever see product pages like /crm-saas/.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WFSAAS_CAP', 'wfsaas_access' );

function wfsaas_maybe_register_role() {
	if ( ! get_role( 'wfsaas_customer' ) ) {
		add_role( 'wfsaas_customer', 'SaaS Customer', array( 'read' => true, WFSAAS_CAP => true ) );
	}
	$admin = get_role( 'administrator' );
	if ( $admin && ! $admin->has_cap( WFSAAS_CAP ) ) {
		$admin->add_cap( WFSAAS_CAP );
	}
}
add_action( 'init', 'wfsaas_maybe_register_role' );

function wfsaas_user_can_access() {
	return is_user_logged_in() && current_user_can( WFSAAS_CAP );
}

/**
 * Shared login form + handler, used by every SaaS product's front
 * controller (e.g. page-crm-saas.php) so each product doesn't need
 * its own copy. $redirect_to is where a successful login lands —
 * callers pass the current product URL.
 */
function wfsaas_handle_login_post( $redirect_to ) {
	if ( ! isset( $_POST['wfsaas_login_submit'] ) ) {
		return '';
	}
	if ( ! isset( $_POST['wfsaas_login_nonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['wfsaas_login_nonce'] ), 'wfsaas_login' ) ) {
		return 'Security check failed, আবার চেষ্টা করুন।';
	}
	$creds = array(
		'user_login'    => isset( $_POST['wfsaas_username'] ) ? sanitize_text_field( wp_unslash( $_POST['wfsaas_username'] ) ) : '',
		'user_password' => isset( $_POST['wfsaas_password'] ) ? $_POST['wfsaas_password'] : '',
		'remember'      => true,
	);
	$user = wp_signon( $creds, is_ssl() );
	if ( is_wp_error( $user ) ) {
		return 'ভুল Username বা Password।';
	}
	wp_safe_redirect( $redirect_to );
	exit;
}

function wfsaas_render_login_screen( $error = '' ) {
	?>
	<div class="wfsaas-auth-wrap">
		<div class="wfsaas-auth-card">
			<h1>Women&rsquo;s Fight SaaS</h1>
			<p class="wfsaas-auth-sub">আপনার অ্যাকাউন্ট দিয়ে লগইন করুন।</p>
			<?php if ( $error ) : ?>
				<p class="wfsaas-auth-error"><?php echo esc_html( $error ); ?></p>
			<?php endif; ?>
			<form method="post">
				<?php wp_nonce_field( 'wfsaas_login', 'wfsaas_login_nonce' ); ?>
				<label>Username বা Email<input type="text" name="wfsaas_username" required></label>
				<label>Password<input type="password" name="wfsaas_password" required></label>
				<button type="submit" name="wfsaas_login_submit" value="1" class="wfsaas-btn wfsaas-btn-primary">লগইন করুন</button>
			</form>
		</div>
	</div>
	<?php
}
