<?php
/**
 * Order Accounts — private, login-gated internal dashboard at
 * /order-accounts/.
 *
 * Deliberately does NOT use get_header()/get_footer() — this is an
 * internal team tool, not a public marketing page, so the site nav,
 * WhatsApp float, Meta Pixel/GA4 (wp_head) etc. are all skipped. It
 * only enqueues the main stylesheet (for shared color tokens/fonts)
 * plus its own scoped CSS/JS from inc/order-accounts/assets/.
 *
 * Access: WordPress's own login system (wp_signon), gated by the
 * WFA_OA_CAP capability (see inc/order-accounts/order-accounts-core.php)
 * — granted to the "Order Accounts User" role and to Administrators.
 * A logged-in user without that capability sees "access denied",
 * never the dashboard.
 *
 * Fully isolated like Lead CRM, Academy and WF Simple Accounts —
 * functions.php only has the one require_once line for
 * inc/order-accounts/order-accounts-core.php.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$login_error = '';

if ( isset( $_POST['oa_login_submit'] ) ) {
	if ( ! isset( $_POST['oa_login_nonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['oa_login_nonce'] ), 'wfa_oa_login' ) ) {
		$login_error = 'Security check failed, আবার চেষ্টা করুন।';
	} else {
		$creds = array(
			'user_login'    => isset( $_POST['oa_username'] ) ? sanitize_text_field( wp_unslash( $_POST['oa_username'] ) ) : '',
			'user_password' => isset( $_POST['oa_password'] ) ? $_POST['oa_password'] : '',
			'remember'      => true,
		);
		$user = wp_signon( $creds, is_ssl() );
		if ( is_wp_error( $user ) ) {
			$login_error = 'ভুল Username বা Password।';
		} else {
			wp_safe_redirect( get_permalink() );
			exit;
		}
	}
}

if ( isset( $_GET['oa_logout'] ) ) {
	wp_logout();
	wp_safe_redirect( get_permalink() );
	exit;
}

$logged_in  = is_user_logged_in();
$can_access = wfa_oa_user_can_access();
$logo_icon  = esc_url( get_template_directory_uri() . '/assets/img/logo-icon.png' );
$logo_full  = esc_url( get_template_directory_uri() . '/assets/img/logo-full.png' );
$style_uri  = get_stylesheet_uri();
$oa_css_uri = esc_url( get_template_directory_uri() . '/inc/order-accounts/assets/oa.css' );
$oa_js_uri  = esc_url( get_template_directory_uri() . '/inc/order-accounts/assets/oa.js' );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Order Accounts — Women's Fight</title>
<link rel="icon" href="<?php echo $logo_icon; ?>">
<link rel="stylesheet" href="<?php echo esc_url( $style_uri ); ?>">
<link rel="stylesheet" href="<?php echo $oa_css_uri; ?>">
</head>
<body class="wfa-oa-body">

<?php if ( $can_access ) : ?>

	<div class="wfa-oa-topbar">
		<div class="brand"><img src="<?php echo $logo_full; ?>" alt="Women's Fight" height="30"> Order Accounts</div>
		<div class="who">
			<span><?php echo esc_html( wp_get_current_user()->display_name ); ?></span>
			<a href="<?php echo esc_url( add_query_arg( 'oa_logout', '1', get_permalink() ) ); ?>">লগআউট</a>
		</div>
	</div>

	<div class="oa-wrap">
		<?php wfa_oa_render_dashboard(); ?>
	</div>

	<div class="oa-drawer-overlay" id="oa-drawer-overlay">
		<div class="oa-drawer" id="oa-drawer"></div>
	</div>

	<script>
	var wfaOa = {
		ajaxUrl: <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>,
		nonce: <?php echo wp_json_encode( wp_create_nonce( 'wfa_oa_nonce' ) ); ?>
	};
	</script>
	<script src="<?php echo $oa_js_uri; ?>"></script>

<?php elseif ( $logged_in ) : ?>

	<div class="oa-login-wrap">
		<div class="oa-login-card">
			<h1>অনুমতি নেই</h1>
			<p class="sub">আপনার একাউন্টে Order Accounts দেখার অনুমতি নেই। প্রয়োজনে Administrator-এর সাথে যোগাযোগ করুন।</p>
			<a class="oa-hint" href="<?php echo esc_url( add_query_arg( 'oa_logout', '1', get_permalink() ) ); ?>">অন্য একাউন্টে লগইন করুন →</a>
		</div>
	</div>

<?php else : ?>

	<div class="oa-login-wrap">
		<div class="oa-login-card">
			<h1>Order Accounts</h1>
			<p class="sub">শুধুমাত্র অনুমোদিত Team Member-দের জন্য।</p>
			<?php if ( $login_error ) : ?>
				<div class="oa-login-error"><?php echo esc_html( $login_error ); ?></div>
			<?php endif; ?>
			<form method="post">
				<label for="oa_username">Username বা Email</label>
				<input type="text" id="oa_username" name="oa_username" required autofocus>
				<label for="oa_password">Password</label>
				<input type="password" id="oa_password" name="oa_password" required>
				<?php wp_nonce_field( 'wfa_oa_login', 'oa_login_nonce' ); ?>
				<button type="submit" name="oa_login_submit" value="1" class="btn btn-primary btn-block">লগইন করুন</button>
			</form>
		</div>
	</div>

<?php endif; ?>

</body>
</html>
