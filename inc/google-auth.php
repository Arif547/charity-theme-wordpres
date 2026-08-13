<?php
/**
 * Google Sign-In — admin settings page (under the "Charity" menu) + OAuth
 * 2.0 flow.
 *
 * Fully custom (no plugin): the admin pastes a Client ID/Secret from a
 * Google Cloud OAuth app under Charity → Google Sign-In (same top-level
 * menu as every other Charity settings screen — see inc/admin-dashboard.php
 * / inc/theme-builder.php's admin page for the sibling pattern this
 * follows), and the "Continue with Google" button on the Account Auth
 * widget (inc/my-account-render.php) automatically switches from
 * disabled/"coming soon" to a real link the moment both are filled in.
 *
 * Flow: button links to Google's consent screen → Google redirects back
 * to the My Account page with ?charity_google_callback=1&code=...&state=...
 * → we exchange the code for a token, fetch the profile, and log the
 * matching (or newly created) WP user in via WooCommerce's own
 * wc_set_customer_auth_cookie() — same "native hooks" approach used for
 * every other auth path in this theme.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ==================================================================
 * 1. Settings fields — embedded as the "Google Sign-In" tab on the
 *    unified Charity → Account Settings page (inc/email-verification.php
 *    owns the actual admin menu entry + page chrome/tabs; this file only
 *    supplies its own save-handling and a fields partial to render
 *    inside that page's tab body).
 * ================================================================== */

/**
 * Processes a submitted Google Sign-In form, if present. Call this before
 * any output on whatever admin page embeds charity_google_render_settings_fields().
 *
 * @return bool True if settings were just saved this request.
 */
function charity_google_handle_settings_save() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return false;
	}
	if ( ! isset( $_POST['charity_google_save'] ) || ! check_admin_referer( 'charity_google_settings', 'charity_google_nonce' ) ) {
		return false;
	}
	update_option( 'charity_google_client_id', sanitize_text_field( wp_unslash( $_POST['charity_google_client_id'] ) ) );
	// Blank secret field = "leave the existing one alone" — so the
	// stored secret is never round-tripped back into the page HTML.
	if ( '' !== trim( wp_unslash( $_POST['charity_google_client_secret'] ) ) ) {
		update_option( 'charity_google_client_secret', sanitize_text_field( wp_unslash( $_POST['charity_google_client_secret'] ) ) );
	}
	update_option( 'charity_google_show_button', isset( $_POST['charity_google_show_button'] ) ? 'yes' : 'no' );
	return true;
}

/**
 * Whether the "Continue with Google" button/divider should render at all
 * on the Account Auth widget — independent of charity_google_is_configured(),
 * so an admin can hide it even while credentials are saved (e.g. taking it
 * offline temporarily) or hide the disabled "coming soon" state before
 * setting Google Sign-In up.
 */
function charity_google_show_button() {
	return 'yes' === get_option( 'charity_google_show_button', 'yes' );
}

/**
 * Outputs just the Google Sign-In fields (no <div class="wrap">/<h1> —
 * the embedding page supplies that chrome).
 *
 * @param bool $saved Whether to show the "Saved." notice.
 */
function charity_google_render_settings_fields( $saved = false ) {
	$client_id    = get_option( 'charity_google_client_id', '' );
	$has_secret   = (bool) get_option( 'charity_google_client_secret', '' );
	$redirect_uri = charity_google_redirect_uri();
	$configured   = charity_google_is_configured();
	?>
	<div class="charity-settings-section">
		<div class="charity-settings-section__head">
			<h2><?php esc_html_e( 'Google Sign-In', 'charity' ); ?></h2>
			<span class="charity-settings-status <?php echo $configured ? 'is-on' : 'is-off'; ?>">
				<?php echo $configured ? esc_html__( 'Active', 'charity' ) : esc_html__( 'Not configured', 'charity' ); ?>
			</span>
		</div>
		<p class="charity-settings-section__desc"><?php esc_html_e( 'Lets customers sign in / register on the My Account page using their Google account. Turns on automatically once both fields below are filled in — no other setup needed.', 'charity' ); ?></p>

		<?php if ( $saved ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Saved.', 'charity' ); ?></p></div>
		<?php endif; ?>

		<details class="charity-settings-howto">
			<summary><?php esc_html_e( 'How to get your Client ID and Secret', 'charity' ); ?></summary>
			<ol>
				<li><?php printf( wp_kses_post( __( 'Go to <a href="%s" target="_blank" rel="noopener">Google Cloud Console</a> and create a project (or pick an existing one).', 'charity' ) ), 'https://console.cloud.google.com/' ); ?></li>
				<li><?php esc_html_e( 'In the left menu: APIs & Services → OAuth consent screen. Fill in an app name, support email, and audience (choose "External" unless this is an internal company site) — then save.', 'charity' ); ?></li>
				<li><?php esc_html_e( 'APIs & Services → Credentials → Create Credentials → OAuth client ID. Application type: Web application.', 'charity' ); ?></li>
				<li>
					<?php esc_html_e( 'Under "Authorized redirect URIs", add this exact URL:', 'charity' ); ?>
					<br><code><?php echo esc_html( $redirect_uri ); ?></code>
					<p class="description"><?php esc_html_e( 'Must match exactly (including https:// and no trailing slash difference) or Google will reject sign-ins.', 'charity' ); ?></p>
				</li>
				<li><?php esc_html_e( 'Click Create. Google shows a Client ID and Client Secret — copy both into the fields below.', 'charity' ); ?></li>
			</ol>
		</details>

		<form method="post">
			<?php wp_nonce_field( 'charity_google_settings', 'charity_google_nonce' ); ?>
			<label class="charity-settings-toggle-row">
				<span class="charity-settings-switch">
					<input type="checkbox" name="charity_google_show_button" value="1" <?php checked( charity_google_show_button() ); ?> />
					<span></span>
				</span>
				<span class="charity-settings-toggle-row__text">
					<span class="charity-settings-toggle-row__title"><?php esc_html_e( 'Show "Continue with Google" on the login/signup forms', 'charity' ); ?></span>
					<span class="charity-settings-toggle-row__subtitle"><?php esc_html_e( 'Turn this off to hide the button entirely — including its "Or" divider — whether or not Google Sign-In is configured below.', 'charity' ); ?></span>
				</span>
			</label>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="charity_google_client_id"><?php esc_html_e( 'Client ID', 'charity' ); ?></label></th>
					<td><input type="text" class="regular-text" id="charity_google_client_id" name="charity_google_client_id" value="<?php echo esc_attr( $client_id ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="charity_google_client_secret"><?php esc_html_e( 'Client Secret', 'charity' ); ?></label></th>
					<td>
						<input type="password" class="regular-text" autocomplete="off" id="charity_google_client_secret" name="charity_google_client_secret" value="" placeholder="<?php echo $has_secret ? esc_attr__( '•••••••• (saved — leave blank to keep it)', 'charity' ) : ''; ?>" />
						<p class="description"><?php esc_html_e( 'Only ever sent server-to-server to Google, never shown to visitors. Leave blank when saving other changes to keep the current secret.', 'charity' ); ?></p>
					</td>
				</tr>
			</table>
			<p class="submit">
				<button type="submit" name="charity_google_save" value="1" class="button button-primary"><?php esc_html_e( 'Save Changes', 'charity' ); ?></button>
			</p>
		</form>
	</div>
	<?php
}

/**
 * True once both credentials are filled in — everything downstream
 * (the button, the callback handler) gates on this.
 */
function charity_google_is_configured() {
	return (bool) ( get_option( 'charity_google_client_id' ) && get_option( 'charity_google_client_secret' ) );
}

/**
 * Must exactly match an "Authorized redirect URI" registered in the
 * Google Cloud OAuth client, or Google rejects the request outright.
 */
function charity_google_redirect_uri() {
	if ( ! function_exists( 'wc_get_page_permalink' ) ) {
		return home_url( '/' );
	}
	return add_query_arg( 'charity_google_callback', '1', wc_get_page_permalink( 'myaccount' ) );
}

/* ==================================================================
 * 2. Auth start — the "Continue with Google" link target
 * ================================================================== */

function charity_google_auth_url() {
	if ( ! charity_google_is_configured() ) {
		return '';
	}

	$state = wp_generate_password( 32, false );
	set_transient( 'charity_google_state_' . $state, 1, 10 * MINUTE_IN_SECONDS );

	return add_query_arg(
		array(
			'client_id'     => get_option( 'charity_google_client_id' ),
			'redirect_uri'  => charity_google_redirect_uri(),
			'response_type' => 'code',
			'scope'         => 'openid email profile',
			'state'         => $state,
			'prompt'        => 'select_account',
		),
		'https://accounts.google.com/o/oauth2/v2/auth'
	);
}

/* ==================================================================
 * 3. Callback — exchange code, fetch profile, log the user in
 * ================================================================== */

function charity_google_handle_callback() {
	if ( ! isset( $_GET['charity_google_callback'] ) ) {
		return;
	}

	$account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' );

	if ( ! charity_google_is_configured() || ! isset( $_GET['code'], $_GET['state'] ) ) {
		wp_safe_redirect( $account_url );
		exit;
	}

	$state = sanitize_text_field( wp_unslash( $_GET['state'] ) );
	if ( ! get_transient( 'charity_google_state_' . $state ) ) {
		if ( function_exists( 'wc_add_notice' ) ) {
			wc_add_notice( __( 'Google sign-in session expired — please try again.', 'charity' ), 'error' );
		}
		wp_safe_redirect( $account_url );
		exit;
	}
	delete_transient( 'charity_google_state_' . $state );

	$code = sanitize_text_field( wp_unslash( $_GET['code'] ) );

	$token_response = wp_remote_post(
		'https://oauth2.googleapis.com/token',
		array(
			'timeout' => 15,
			'body'    => array(
				'code'          => $code,
				'client_id'     => get_option( 'charity_google_client_id' ),
				'client_secret' => get_option( 'charity_google_client_secret' ),
				'redirect_uri'  => charity_google_redirect_uri(),
				'grant_type'    => 'authorization_code',
			),
		)
	);

	$access_token = '';
	if ( ! is_wp_error( $token_response ) ) {
		$token_body   = json_decode( wp_remote_retrieve_body( $token_response ), true );
		$access_token = isset( $token_body['access_token'] ) ? $token_body['access_token'] : '';
	}

	if ( ! $access_token ) {
		if ( function_exists( 'wc_add_notice' ) ) {
			wc_add_notice( __( 'Google sign-in failed — please try again.', 'charity' ), 'error' );
		}
		wp_safe_redirect( $account_url );
		exit;
	}

	$profile_response = wp_remote_get(
		'https://www.googleapis.com/oauth2/v3/userinfo',
		array(
			'timeout' => 15,
			'headers' => array( 'Authorization' => 'Bearer ' . $access_token ),
		)
	);

	$profile = is_wp_error( $profile_response ) ? array() : json_decode( wp_remote_retrieve_body( $profile_response ), true );

	if ( empty( $profile['email'] ) || empty( $profile['sub'] ) ) {
		if ( function_exists( 'wc_add_notice' ) ) {
			wc_add_notice( __( 'Google did not return an email address — please try again or use another sign-in method.', 'charity' ), 'error' );
		}
		wp_safe_redirect( $account_url );
		exit;
	}

	// Google's own claim that this email address is actually verified.
	// Without this check, anyone who controls an *unverified* address at
	// Google (allowed for some domain/Workspace configurations) could sign
	// in as any existing WordPress user sharing that email — trusting the
	// email match alone is an account-takeover hole.
	$email_verified = isset( $profile['email_verified'] )
		&& ( true === $profile['email_verified'] || 'true' === $profile['email_verified'] );
	if ( ! $email_verified ) {
		if ( function_exists( 'wc_add_notice' ) ) {
			wc_add_notice( __( 'Google could not confirm your email address is verified — please try again or use another sign-in method.', 'charity' ), 'error' );
		}
		wp_safe_redirect( $account_url );
		exit;
	}

	$email     = sanitize_email( $profile['email'] );
	$google_id = sanitize_text_field( $profile['sub'] );
	$name      = isset( $profile['name'] ) ? sanitize_text_field( $profile['name'] ) : '';

	$user = get_user_by( 'email', $email );

	if ( ! $user ) {
		if ( ! function_exists( 'wc_create_new_customer' ) ) {
			wp_safe_redirect( $account_url );
			exit;
		}

		$base_username = sanitize_user( current( explode( '@', $email ) ), true );
		if ( '' === $base_username ) {
			$base_username = 'user';
		}
		$username = $base_username;
		$suffix   = 1;
		while ( username_exists( $username ) ) {
			$username = $base_username . $suffix;
			$suffix++;
		}

		$user_id = wc_create_new_customer( $email, $username, wp_generate_password( 24 ) );
		if ( is_wp_error( $user_id ) ) {
			if ( function_exists( 'wc_add_notice' ) ) {
				wc_add_notice( $user_id->get_error_message(), 'error' );
			}
			wp_safe_redirect( $account_url );
			exit;
		}

		if ( $name ) {
			wp_update_user( array( 'ID' => $user_id, 'display_name' => $name ) );
		}
		$user = get_user_by( 'id', $user_id );
	}

	update_user_meta( $user->ID, 'charity_google_id', $google_id );

	if ( function_exists( 'wc_set_customer_auth_cookie' ) ) {
		wc_set_customer_auth_cookie( $user->ID );
	} else {
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID );
	}

	wp_safe_redirect( $account_url );
	exit;
}
add_action( 'template_redirect', 'charity_google_handle_callback' );
