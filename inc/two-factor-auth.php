<?php
/**
 * Two-Factor Authentication — real TOTP (RFC 6238), authenticator-app
 * based (Google Authenticator / Authy / etc). No external library, no
 * external service, no per-use cost — the algorithm is small enough to
 * implement directly.
 *
 * Login-gate design note: rather than hooking WordPress's global
 * 'wp_authenticate_user' filter (which would also intercept wp-admin's
 * own /wp-login.php and risk locking an admin out of wp-admin if they
 * turn 2FA on for their own account), this only intercepts logins
 * submitted through THIS theme's own Account Auth form — recognized by
 * its exact $_POST field set (username/password/login/woocommerce-login-
 * nonce). wp-admin's native login form uses different field names
 * (log/pwd/wp-submit) and is never touched by any of this.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ==================================================================
 * 1. TOTP core (RFC 6238) — base32 + HOTP (RFC 4226) + TOTP
 * ================================================================== */

function charity_2fa_base32_encode( $data ) {
	$alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
	$bits     = '';
	foreach ( str_split( $data ) as $char ) {
		$bits .= str_pad( decbin( ord( $char ) ), 8, '0', STR_PAD_LEFT );
	}
	$output = '';
	foreach ( str_split( $bits, 5 ) as $chunk ) {
		$chunk   = str_pad( $chunk, 5, '0', STR_PAD_RIGHT );
		$output .= $alphabet[ bindec( $chunk ) ];
	}
	return $output;
}

function charity_2fa_base32_decode( $data ) {
	$alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
	$data     = strtoupper( preg_replace( '/[^A-Za-z2-7]/', '', (string) $data ) );
	$bits     = '';
	foreach ( str_split( $data ) as $char ) {
		$pos = strpos( $alphabet, $char );
		if ( false === $pos ) {
			continue;
		}
		$bits .= str_pad( decbin( $pos ), 5, '0', STR_PAD_LEFT );
	}
	$output = '';
	foreach ( str_split( $bits, 8 ) as $byte ) {
		if ( 8 !== strlen( $byte ) ) {
			continue; // drop incomplete trailing bits
		}
		$output .= chr( bindec( $byte ) );
	}
	return $output;
}

function charity_2fa_generate_secret( $length = 20 ) {
	$bytes = function_exists( 'random_bytes' ) ? random_bytes( $length ) : openssl_random_pseudo_bytes( $length );
	return charity_2fa_base32_encode( $bytes );
}

function charity_2fa_hotp( $secret, $counter ) {
	$binary_secret  = charity_2fa_base32_decode( $secret );
	$binary_counter = pack( 'N*', 0 ) . pack( 'N*', $counter ); // 8-byte big-endian counter
	$hash           = hash_hmac( 'sha1', $binary_counter, $binary_secret, true );
	$offset         = ord( $hash[19] ) & 0xf;
	$code           = ( ( ord( $hash[ $offset ] ) & 0x7f ) << 24 )
		| ( ( ord( $hash[ $offset + 1 ] ) & 0xff ) << 16 )
		| ( ( ord( $hash[ $offset + 2 ] ) & 0xff ) << 8 )
		| ( ord( $hash[ $offset + 3 ] ) & 0xff );
	return str_pad( (string) ( $code % 1000000 ), 6, '0', STR_PAD_LEFT );
}

function charity_2fa_totp( $secret, $time = null ) {
	$time    = null === $time ? time() : $time;
	$counter = (int) floor( $time / 30 );
	return charity_2fa_hotp( $secret, $counter );
}

/**
 * Accepts a ±30s clock-drift window (3 total steps) — standard TOTP
 * leniency so a slightly-off device clock doesn't lock people out.
 */
function charity_2fa_verify_code( $secret, $code ) {
	$code = preg_replace( '/\s+/', '', (string) $code );
	if ( ! preg_match( '/^\d{6}$/', $code ) ) {
		return false;
	}
	$time = time();
	for ( $i = -1; $i <= 1; $i++ ) {
		if ( hash_equals( charity_2fa_totp( $secret, $time + ( $i * 30 ) ), $code ) ) {
			return true;
		}
	}
	return false;
}

function charity_2fa_otpauth_uri( $secret, $user_email ) {
	$label = rawurlencode( 'Charity:' . $user_email );
	return 'otpauth://totp/' . $label . '?secret=' . $secret . '&issuer=' . rawurlencode( 'Charity' ) . '&algorithm=SHA1&digits=6&period=30';
}

/** Groups a base32 secret into 4-char chunks for easier manual typing. */
function charity_2fa_format_secret_for_display( $secret ) {
	return trim( chunk_split( $secret, 4, ' ' ) );
}

/* ==================================================================
 * 2. Backup codes — one-time use, hashed storage
 * ================================================================== */

function charity_2fa_generate_backup_codes( $count = 8 ) {
	$codes = array();
	for ( $i = 0; $i < $count; $i++ ) {
		$bytes   = function_exists( 'random_bytes' ) ? random_bytes( 5 ) : openssl_random_pseudo_bytes( 5 );
		$codes[] = strtoupper( substr( bin2hex( $bytes ), 0, 8 ) );
	}
	return $codes;
}

/**
 * Verifies a backup code against the user's stored (hashed) set and, if
 * valid, removes it so it can't be reused. Returns true/false.
 */
function charity_2fa_consume_backup_code( $user_id, $code ) {
	$code   = strtoupper( trim( (string) $code ) );
	$hashes = get_user_meta( $user_id, 'charity_2fa_backup_codes', true );
	if ( ! is_array( $hashes ) || ! $code ) {
		return false;
	}
	foreach ( $hashes as $i => $hash ) {
		if ( wp_check_password( $code, $hash, $user_id ) ) {
			unset( $hashes[ $i ] );
			update_user_meta( $user_id, 'charity_2fa_backup_codes', array_values( $hashes ) );
			return true;
		}
	}
	return false;
}

/* ==================================================================
 * 3. Enrollment AJAX — start / confirm / disable
 * ================================================================== */

function charity_2fa_ajax_start_setup() {
	if ( ! check_ajax_referer( 'charity_account_nonce', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh and try again.', 'charity' ) ), 403 );
	}
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => __( 'You must be logged in.', 'charity' ) ), 401 );
	}

	$user_id = get_current_user_id();
	$user    = wp_get_current_user();
	$secret  = charity_2fa_generate_secret();
	$codes   = charity_2fa_generate_backup_codes();

	update_user_meta( $user_id, 'charity_2fa_secret_pending', $secret );
	update_user_meta( $user_id, 'charity_2fa_backup_codes_pending', array_map( 'wp_hash_password', $codes ) );

	wp_send_json_success( array(
		'secret'       => charity_2fa_format_secret_for_display( $secret ),
		'otpauth_uri'  => charity_2fa_otpauth_uri( $secret, $user->user_email ),
		'backup_codes' => $codes,
	) );
}
add_action( 'wp_ajax_charity_2fa_start_setup', 'charity_2fa_ajax_start_setup' );

function charity_2fa_ajax_confirm_setup() {
	if ( ! check_ajax_referer( 'charity_account_nonce', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh and try again.', 'charity' ) ), 403 );
	}
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => __( 'You must be logged in.', 'charity' ) ), 401 );
	}

	$user_id = get_current_user_id();
	$secret  = get_user_meta( $user_id, 'charity_2fa_secret_pending', true );
	$codes   = get_user_meta( $user_id, 'charity_2fa_backup_codes_pending', true );
	$code    = isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '';

	if ( ! $secret ) {
		wp_send_json_error( array( 'message' => __( 'Start setup again — nothing pending.', 'charity' ) ), 400 );
	}
	if ( ! charity_2fa_verify_code( $secret, $code ) ) {
		wp_send_json_error( array( 'message' => __( 'That code is incorrect or expired — try the current code from your app.', 'charity' ) ), 400 );
	}

	update_user_meta( $user_id, 'charity_2fa_secret', $secret );
	update_user_meta( $user_id, 'charity_2fa_backup_codes', is_array( $codes ) ? $codes : array() );
	update_user_meta( $user_id, 'charity_2fa_enabled', 1 );
	delete_user_meta( $user_id, 'charity_2fa_secret_pending' );
	delete_user_meta( $user_id, 'charity_2fa_backup_codes_pending' );

	wp_send_json_success( array( 'message' => __( 'Two-factor authentication is now on.', 'charity' ) ) );
}
add_action( 'wp_ajax_charity_2fa_confirm_setup', 'charity_2fa_ajax_confirm_setup' );

function charity_2fa_ajax_disable() {
	if ( ! check_ajax_referer( 'charity_account_nonce', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh and try again.', 'charity' ) ), 403 );
	}
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => __( 'You must be logged in.', 'charity' ) ), 401 );
	}

	$user_id  = get_current_user_id();
	$user     = get_userdata( $user_id );
	$password = isset( $_POST['password'] ) ? (string) $_POST['password'] : '';

	if ( ! $user || ! wp_check_password( $password, $user->user_pass, $user_id ) ) {
		wp_send_json_error( array( 'message' => __( 'Your password is incorrect.', 'charity' ) ), 400 );
	}

	delete_user_meta( $user_id, 'charity_2fa_enabled' );
	delete_user_meta( $user_id, 'charity_2fa_secret' );
	delete_user_meta( $user_id, 'charity_2fa_backup_codes' );

	wp_send_json_success( array( 'message' => __( 'Two-factor authentication is now off.', 'charity' ) ) );
}
add_action( 'wp_ajax_charity_2fa_disable', 'charity_2fa_ajax_disable' );

/* ==================================================================
 * 4. Login gate — intercept password-correct logins for 2FA-enabled
 * accounts BEFORE WooCommerce's own process_login() runs, only for
 * submissions through this theme's own Account Auth form.
 * ================================================================== */

function charity_2fa_intercept_login() {
	if ( ! isset( $_POST['login'], $_POST['username'], $_POST['password'], $_POST['woocommerce-login-nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce-login-nonce'] ) ), 'woocommerce-login' ) ) {
		return; // let WC's own process_login() produce the normal invalid-nonce error
	}

	$login = sanitize_user( wp_unslash( $_POST['username'] ) );
	$user  = is_email( $login ) ? get_user_by( 'email', $login ) : get_user_by( 'login', $login );
	if ( ! $user || ! get_user_meta( $user->ID, 'charity_2fa_enabled', true ) ) {
		return; // no 2FA on this account — let WC handle login exactly as before
	}

	$password = (string) $_POST['password'];
	if ( ! wp_check_password( $password, $user->user_pass, $user->ID ) ) {
		return; // wrong password — let WC's process_login() show the normal error
	}

	// Password is correct and this account has 2FA on: stop WooCommerce's
	// own process_login() from completing the login this request by
	// removing the POST key its own isset() check requires, then hand
	// off to the code-verification panel instead.
	unset( $_POST['login'] );

	$token = wp_generate_password( 32, false );
	set_transient(
		'charity_2fa_pending_' . $token,
		array(
			'user_id'  => $user->ID,
			'remember' => isset( $_POST['rememberme'] ),
			'redirect' => isset( $_POST['redirect'] ) ? esc_url_raw( wp_unslash( $_POST['redirect'] ) ) : '',
			'attempts' => 0,
		),
		5 * MINUTE_IN_SECONDS
	);

	// Consumed by charity_account_render_auth() to switch the Account
	// Auth widget straight to the "verify-2fa" panel.
	$GLOBALS['charity_2fa_pending_token'] = $token;
}
add_action( 'wp_loaded', 'charity_2fa_intercept_login', 15 ); // before WC_Form_Handler::process_login() at priority 20

function charity_2fa_ajax_verify_login() {
	if ( ! check_ajax_referer( 'charity_account_nonce', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh and try again.', 'charity' ) ), 403 );
	}

	$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
	$code  = isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '';
	$state = $token ? get_transient( 'charity_2fa_pending_' . $token ) : false;

	if ( ! $state ) {
		wp_send_json_error( array( 'message' => __( 'This sign-in attempt has expired — please log in again.', 'charity' ) ), 400 );
	}

	$user_id = (int) $state['user_id'];
	$secret  = get_user_meta( $user_id, 'charity_2fa_secret', true );

	$ok = $secret && charity_2fa_verify_code( $secret, $code );
	if ( ! $ok ) {
		$ok = charity_2fa_consume_backup_code( $user_id, $code );
	}

	if ( ! $ok ) {
		$state['attempts'] = (int) $state['attempts'] + 1;
		if ( $state['attempts'] >= 5 ) {
			delete_transient( 'charity_2fa_pending_' . $token );
			wp_send_json_error( array( 'message' => __( 'Too many incorrect attempts — please log in again.', 'charity' ), 'expired' => true ), 400 );
		}
		set_transient( 'charity_2fa_pending_' . $token, $state, 5 * MINUTE_IN_SECONDS );
		wp_send_json_error( array( 'message' => __( 'Incorrect code — please try again.', 'charity' ) ), 400 );
	}

	delete_transient( 'charity_2fa_pending_' . $token );

	if ( function_exists( 'wc_set_customer_auth_cookie' ) ) {
		wc_set_customer_auth_cookie( $user_id );
	} else {
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, ! empty( $state['remember'] ) );
	}

	$redirect = ! empty( $state['redirect'] ) ? $state['redirect'] : ( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' ) );
	wp_send_json_success( array( 'redirect' => $redirect ) );
}
add_action( 'wp_ajax_nopriv_charity_2fa_verify_login', 'charity_2fa_ajax_verify_login' );
add_action( 'wp_ajax_charity_2fa_verify_login', 'charity_2fa_ajax_verify_login' );

/* ==================================================================
 * 5. Admin escape hatch — reset a locked-out user's 2FA from wp-admin
 * ================================================================== */

function charity_2fa_admin_profile_field( $user ) {
	if ( ! current_user_can( 'edit_user', $user->ID ) || ! current_user_can( 'edit_users' ) ) {
		return;
	}
	$enabled = get_user_meta( $user->ID, 'charity_2fa_enabled', true );
	?>
	<h2><?php esc_html_e( 'Two-Factor Authentication', 'charity' ); ?></h2>
	<table class="form-table">
		<tr>
			<th><?php esc_html_e( 'Status', 'charity' ); ?></th>
			<td>
				<?php echo $enabled ? esc_html__( 'Enabled', 'charity' ) : esc_html__( 'Disabled', 'charity' ); ?>
				<?php if ( $enabled ) : ?>
					<label style="margin-left:12px;">
						<input type="checkbox" name="charity_2fa_admin_reset" value="1" />
						<?php esc_html_e( 'Reset (turn off) 2FA for this user — use if they are locked out', 'charity' ); ?>
					</label>
				<?php endif; ?>
			</td>
		</tr>
	</table>
	<?php
}
add_action( 'show_user_profile', 'charity_2fa_admin_profile_field' );
add_action( 'edit_user_profile', 'charity_2fa_admin_profile_field' );

function charity_2fa_admin_profile_save( $user_id ) {
	if ( ! current_user_can( 'edit_user', $user_id ) || ! current_user_can( 'edit_users' ) ) {
		return;
	}
	if ( ! empty( $_POST['charity_2fa_admin_reset'] ) ) {
		delete_user_meta( $user_id, 'charity_2fa_enabled' );
		delete_user_meta( $user_id, 'charity_2fa_secret' );
		delete_user_meta( $user_id, 'charity_2fa_backup_codes' );
	}
}
add_action( 'personal_options_update', 'charity_2fa_admin_profile_save' );
add_action( 'edit_user_profile_update', 'charity_2fa_admin_profile_save' );
