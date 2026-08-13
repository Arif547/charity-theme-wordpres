<?php
/**
 * Email Verification — optional, admin-toggleable requirement that new
 * accounts confirm their email address (via a link) before they can log
 * in. Off by default (Charity → Account Settings), so existing behavior is
 * unchanged until an admin explicitly turns it on.
 *
 * Flow: on woocommerce_created_customer we store an unverified flag + a
 * random token and email a confirmation link, then — since WC's own
 * process_registration() logs the new user in immediately right after
 * that hook runs — we force a logout on the SAME request once WC is done,
 * so the new account isn't actually usable until the link is clicked.
 * Every later login attempt through this theme's own login form is
 * intercepted (same "unset $_POST['login'] before WC_Form_Handler runs"
 * pattern as inc/two-factor-auth.php's 2FA gate) and blocked with a
 * resend link until the account is verified.
 *
 * Accounts that existed before this feature was turned on (no
 * charity_email_verified meta at all) are never gated — only accounts that
 * were actually created while verification was required (meta explicitly
 * 'no') are blocked.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ==================================================================
 * 1. Admin settings page — Charity → Account Settings
 *    One unified, tabbed page: "General" (this file's own email
 *    verification toggle) + "Google Sign-In" (fields supplied by
 *    inc/google-auth.php — see charity_google_render_settings_fields()).
 *    Each tab is its own <form>/nonce, so the two features' save logic
 *    stays fully independent; this page only supplies shared chrome.
 * ================================================================== */

function charity_account_settings_admin_menu() {
	add_submenu_page(
		'charity-dashboard',
		__( 'Account Settings', 'charity' ),
		__( 'Account Settings', 'charity' ),
		'edit_theme_options',
		'charity-account-settings',
		'charity_account_settings_render_page'
	);
}
add_action( 'admin_menu', 'charity_account_settings_admin_menu' );

function charity_email_verify_handle_settings_save() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return false;
	}
	if ( ! isset( $_POST['charity_account_settings_save'] ) || ! check_admin_referer( 'charity_account_settings', 'charity_account_settings_nonce' ) ) {
		return false;
	}
	update_option( 'charity_email_verification_enabled', isset( $_POST['charity_email_verification_enabled'] ) ? 'yes' : 'no' );
	return true;
}

function charity_email_verify_render_settings_fields( $saved = false ) {
	$enabled = charity_email_verify_is_enabled();
	?>
	<div class="charity-settings-section">
		<div class="charity-settings-section__head">
			<h2><?php esc_html_e( 'Email Verification', 'charity' ); ?></h2>
			<span class="charity-settings-status <?php echo $enabled ? 'is-on' : 'is-off'; ?>">
				<?php echo $enabled ? esc_html__( 'On', 'charity' ) : esc_html__( 'Off', 'charity' ); ?>
			</span>
		</div>
		<p class="charity-settings-section__desc"><?php esc_html_e( 'Require new customers to confirm their email address before they can log in.', 'charity' ); ?></p>

		<?php if ( $saved ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Saved.', 'charity' ); ?></p></div>
		<?php endif; ?>

		<form method="post">
			<?php wp_nonce_field( 'charity_account_settings', 'charity_account_settings_nonce' ); ?>
			<label class="charity-settings-toggle-row">
				<span class="charity-settings-switch">
					<input type="checkbox" name="charity_email_verification_enabled" value="1" <?php checked( $enabled ); ?> />
					<span></span>
				</span>
				<span class="charity-settings-toggle-row__text">
					<span class="charity-settings-toggle-row__title"><?php esc_html_e( 'Require email verification after signup', 'charity' ); ?></span>
					<span class="charity-settings-toggle-row__subtitle"><?php esc_html_e( 'New signups get a confirmation link by email and can\'t log in until they click it. Accounts created before this was turned on are never affected.', 'charity' ); ?></span>
				</span>
			</label>
			<p class="description">
				<?php esc_html_e( 'Needs outgoing email (wp_mail) to actually be delivered — test a signup after enabling to confirm mail is working on this server.', 'charity' ); ?>
			</p>
			<p class="submit">
				<button type="submit" name="charity_account_settings_save" value="1" class="button button-primary"><?php esc_html_e( 'Save Changes', 'charity' ); ?></button>
			</p>
		</form>
	</div>
	<?php
}

function charity_account_settings_admin_assets( $hook ) {
	// See the matching comment in inc/theme-builder.php's
	// charity_tb_admin_assets() — every Charity submenu hook suffix
	// is prefixed "charity_page_", never "charity_page_".
	if ( 'charity_page_charity-account-settings' !== $hook ) {
		return;
	}
	$css = get_template_directory() . '/assets/css/admin-account-settings.css';
	wp_enqueue_style(
		'charity-account-settings-admin',
		get_template_directory_uri() . '/assets/css/admin-account-settings.css',
		array(),
		file_exists( $css ) ? filemtime( $css ) : CHARITY_VERSION
	);
}
add_action( 'admin_enqueue_scripts', 'charity_account_settings_admin_assets' );

function charity_account_settings_render_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	// Process whichever tab's form was submitted, before any output.
	$email_saved  = charity_email_verify_handle_settings_save();
	$google_saved = function_exists( 'charity_google_handle_settings_save' ) ? charity_google_handle_settings_save() : false;

	$tab  = ( isset( $_GET['tab'] ) && in_array( $_GET['tab'], array( 'google' ), true ) ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
	$tabs = array(
		'general' => __( 'General', 'charity' ),
		'google'  => __( 'Google Sign-In', 'charity' ),
	);
	?>
	<div class="wrap charity-settings">

		<div class="charity-settings-hero">
			<div>
				<h1><?php esc_html_e( 'Account Settings', 'charity' ); ?></h1>
				<p><?php esc_html_e( 'Everything that affects how customers sign up and log in on the My Account page.', 'charity' ); ?></p>
			</div>
			<span class="charity-settings-hero__badge dashicons dashicons-admin-users"></span>
		</div>

		<nav class="nav-tab-wrapper charity-settings-tabs">
			<?php foreach ( $tabs as $key => $label ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=charity-account-settings&tab=' . $key ) ); ?>" class="nav-tab <?php echo $tab === $key ? 'nav-tab-active' : ''; ?>">
					<?php echo esc_html( $label ); ?>
				</a>
			<?php endforeach; ?>
		</nav>

		<div class="charity-settings-panel">
			<?php if ( 'google' === $tab ) : ?>
				<?php if ( function_exists( 'charity_google_render_settings_fields' ) ) : ?>
					<?php charity_google_render_settings_fields( $google_saved ); ?>
				<?php else : ?>
					<p><?php esc_html_e( 'Google Sign-In is unavailable.', 'charity' ); ?></p>
				<?php endif; ?>
			<?php else : ?>
				<?php charity_email_verify_render_settings_fields( $email_saved ); ?>
			<?php endif; ?>
		</div>

	</div>
	<?php
}

function charity_email_verify_register_dashboard_tool() {
	if ( ! function_exists( 'charity_dashboard_register_tool' ) ) {
		return;
	}
	$bits = array();
	$bits[] = 'yes' === get_option( 'charity_email_verification_enabled', 'no' )
		? __( 'Email verification: ON', 'charity' )
		: __( 'Email verification: OFF', 'charity' );
	$bits[] = function_exists( 'charity_google_is_configured' ) && charity_google_is_configured()
		? __( 'Google Sign-In: Active', 'charity' )
		: __( 'Google Sign-In: Not configured', 'charity' );

	charity_dashboard_register_tool( 'account-settings', array(
		'label' => __( 'Account Settings', 'charity' ),
		'desc'  => implode( ' · ', $bits ),
		'icon'  => 'dashicons-admin-users',
		'url'   => admin_url( 'admin.php?page=charity-account-settings' ),
		'cap'   => 'edit_theme_options',
	) );
}
add_action( 'charity_dashboard_register_tools', 'charity_email_verify_register_dashboard_tool' );

function charity_email_verify_is_enabled() {
	return 'yes' === get_option( 'charity_email_verification_enabled', 'no' );
}

/* ==================================================================
 * 2. Send / resend the verification email
 * ================================================================== */

function charity_email_verify_send( $user_id ) {
	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return false;
	}

	// Simple per-user cooldown so a user mashing "resend" can't be used to
	// flood their own inbox (or, indirectly, spam mail-sending quota).
	if ( get_transient( 'charity_email_verify_cooldown_' . $user_id ) ) {
		return false;
	}
	set_transient( 'charity_email_verify_cooldown_' . $user_id, 1, 60 );

	$token = wp_generate_password( 32, false );
	update_user_meta( $user_id, 'charity_email_verification_token', $token );

	$verify_url = add_query_arg(
		array( 'charity_verify_email' => $token, 'uid' => $user_id ),
		wc_get_page_permalink( 'myaccount' )
	);

	$subject = sprintf( __( 'Verify your email for %s', 'charity' ), get_bloginfo( 'name' ) );
	$message = sprintf(
		/* translators: 1: display name, 2: verification link, 3: site name */
		__( "Hi %1\$s,\n\nPlease confirm your email address for your %3\$s account by clicking the link below:\n\n%2\$s\n\nIf you didn't create this account, you can safely ignore this email.", 'charity' ),
		$user->display_name,
		$verify_url,
		get_bloginfo( 'name' )
	);

	return wp_mail( $user->user_email, $subject, $message );
}

/* ==================================================================
 * 3. On registration — flag as unverified + email the link, then log the
 *    account back out once WC's own registration flow finishes logging
 *    it in (see file header for why this has to happen after, not here).
 * ================================================================== */

function charity_email_verify_flag_new_account( $customer_id ) {
	if ( ! charity_email_verify_is_enabled() ) {
		return;
	}
	update_user_meta( $customer_id, 'charity_email_verified', 'no' );
	charity_email_verify_send( $customer_id );
}
add_action( 'woocommerce_created_customer', 'charity_email_verify_flag_new_account', 20 );

function charity_email_verify_logout_new_unverified_account() {
	if ( ! isset( $_POST['register'] ) || ! charity_email_verify_is_enabled() ) {
		return;
	}
	if ( ! is_user_logged_in() ) {
		return; // registration didn't actually succeed (validation error etc.)
	}
	$user_id = get_current_user_id();
	if ( 'no' !== get_user_meta( $user_id, 'charity_email_verified', true ) ) {
		return;
	}
	wp_logout();
	wc_add_notice( __( 'Account created! Please check your email and click the verification link before logging in.', 'charity' ), 'success' );
}
add_action( 'wp_loaded', 'charity_email_verify_logout_new_unverified_account', 25 ); // after WC_Form_Handler::process_registration() (20)

/* ==================================================================
 * 4. Login gate — block sign-in for unverified accounts, same
 *    "preempt WC_Form_Handler::process_login() at wp_loaded" pattern
 *    inc/two-factor-auth.php uses for its own gate (runs one tick
 *    earlier so an unverified-and-2FA-enabled account sees this message
 *    first).
 * ================================================================== */

function charity_email_verify_intercept_login() {
	if ( ! isset( $_POST['login'], $_POST['username'], $_POST['password'], $_POST['woocommerce-login-nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce-login-nonce'] ) ), 'woocommerce-login' ) ) {
		return; // let WC's own process_login() produce the normal invalid-nonce error
	}

	$login = sanitize_user( wp_unslash( $_POST['username'] ) );
	$user  = is_email( $login ) ? get_user_by( 'email', $login ) : get_user_by( 'login', $login );
	if ( ! $user || 'no' !== get_user_meta( $user->ID, 'charity_email_verified', true ) ) {
		return; // no account, already verified, or never required for this account
	}

	$password = (string) $_POST['password'];
	if ( ! wp_check_password( $password, $user->user_pass, $user->ID ) ) {
		return; // wrong password — let WC's process_login() show the normal error
	}

	unset( $_POST['login'] );

	// The resend link is only handed out once the real password has just
	// been proven correct above — it is never derivable from the raw user
	// ID alone, so it can't be used to spam an arbitrary account's inbox.
	$resend_token = wp_generate_password( 32, false );
	set_transient( 'charity_email_verify_resend_' . $resend_token, $user->ID, 15 * MINUTE_IN_SECONDS );
	$resend_url = add_query_arg( 'charity_resend_verification', $resend_token, wc_get_page_permalink( 'myaccount' ) );

	wc_add_notice(
		sprintf(
			wp_kses_post( __( 'Please verify your email before logging in. <a href="%s">Resend verification email</a>', 'charity' ) ),
			esc_url( $resend_url )
		),
		'error'
	);
}
add_action( 'wp_loaded', 'charity_email_verify_intercept_login', 14 ); // before the 2FA gate (15) and WC's own process_login() (20)

/* ==================================================================
 * 5. Front-end link handlers — clicking the email link, and the resend
 *    link surfaced by the login gate above.
 * ================================================================== */

function charity_email_verify_handle_links() {
	$redirect = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' );

	if ( isset( $_GET['charity_verify_email'], $_GET['uid'] ) ) {
		$user_id = absint( $_GET['uid'] );
		$token   = sanitize_text_field( wp_unslash( $_GET['charity_verify_email'] ) );
		$stored  = $user_id ? get_user_meta( $user_id, 'charity_email_verification_token', true ) : '';

		if ( $stored && hash_equals( $stored, $token ) ) {
			update_user_meta( $user_id, 'charity_email_verified', 'yes' );
			delete_user_meta( $user_id, 'charity_email_verification_token' );
			wc_add_notice( __( 'Email verified — you can now log in.', 'charity' ), 'success' );
		} else {
			wc_add_notice( __( 'This verification link is invalid or has expired.', 'charity' ), 'error' );
		}
		wp_safe_redirect( $redirect );
		exit;
	}

	if ( isset( $_GET['charity_resend_verification'] ) ) {
		$token   = sanitize_text_field( wp_unslash( $_GET['charity_resend_verification'] ) );
		$user_id = get_transient( 'charity_email_verify_resend_' . $token );

		if ( $user_id ) {
			delete_transient( 'charity_email_verify_resend_' . $token ); // one-time use
			if ( 'no' === get_user_meta( $user_id, 'charity_email_verified', true ) ) {
				charity_email_verify_send( $user_id );
			}
			wc_add_notice( __( 'Verification email resent — please check your inbox.', 'charity' ), 'success' );
		} else {
			wc_add_notice( __( 'This resend link has expired — please try logging in again.', 'charity' ), 'error' );
		}
		wp_safe_redirect( $redirect );
		exit;
	}
}
add_action( 'template_redirect', 'charity_email_verify_handle_links' );
