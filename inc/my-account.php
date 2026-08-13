<?php
/**
 * My Account — Theme Builder wiring, custom endpoints, avatar handling,
 * login logging, and AJAX save handlers for Profile Settings / Security
 * Settings.
 *
 * Same template_include swap pattern as Checkout/Order Received (see
 * inc/checkout.php) — WooCommerce's My Account page is a real WP `page`, so
 * it can't be targeted by the normal post-type template hierarchy.
 *
 * The dashboard pages are real WooCommerce My Account **endpoints**
 * (/my-account/profile-settings/, /my-account/security-settings/) rather
 * than separate published Theme Builder templates — one 'my_account'
 * template contains a persistent sidebar widget + a single content widget
 * that switches on the current endpoint (WC()->query->get_current_endpoint()).
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ==================================================================
 * 1. Theme Builder template swap
 * ================================================================== */

function charity_my_account_template_include( $template ) {
	if ( ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
		return $template;
	}
	if ( ! function_exists( 'charity_tb_locate_multi' ) || ! charity_tb_locate_multi( array( 'my_account', 'custom' ) ) ) {
		return $template;
	}

	$override = get_template_directory() . '/template-parts/my-account/my-account-tb.php';
	return file_exists( $override ) ? $override : $template;
}
add_filter( 'template_include', 'charity_my_account_template_include', 22 );

/* ==================================================================
 * 2. Custom endpoints — profile-settings / security-settings
 * ================================================================== */

function charity_account_endpoints() {
	return array( 'profile-settings', 'security-settings', 'my-volunteering', 'my-donations' );
}

function charity_account_add_endpoints() {
	foreach ( charity_account_endpoints() as $slug ) {
		add_rewrite_endpoint( $slug, EP_ROOT | EP_PAGES );
	}
}
add_action( 'init', 'charity_account_add_endpoints' );

function charity_account_query_vars( $vars ) {
	foreach ( charity_account_endpoints() as $slug ) {
		$vars[ $slug ] = $slug;
	}
	return $vars;
}
add_filter( 'woocommerce_get_query_vars', 'charity_account_query_vars' );

function charity_account_menu_items( $items ) {
	$logout = isset( $items['customer-logout'] ) ? $items['customer-logout'] : __( 'Logout', 'charity' );
	return array(
		'profile-settings'  => __( 'Profile Settings', 'charity' ),
		'my-volunteering'   => __( 'My Volunteering', 'charity' ),
		'my-donations'      => __( 'My Donations', 'charity' ),
		'security-settings' => __( 'Security Settings', 'charity' ),
		'customer-logout'   => $logout,
	);
}
add_filter( 'woocommerce_account_menu_items', 'charity_account_menu_items' );

/**
 * Returns the active custom endpoint slug, or '' when none is active
 * (bare /my-account/ — the default "dashboard" endpoint).
 */
function charity_account_current_endpoint() {
	if ( ! function_exists( 'WC' ) || ! WC()->query ) {
		return '';
	}
	$endpoint = WC()->query->get_current_endpoint();
	return in_array( $endpoint, charity_account_endpoints(), true ) ? $endpoint : '';
}

/**
 * Same as charity_account_current_endpoint(), but defaults to
 * 'profile-settings' for bare /my-account/ visits (the native "dashboard"
 * endpoint), since that's the page we render when nothing more specific
 * is active.
 */
function charity_account_active_endpoint() {
	$endpoint = charity_account_current_endpoint();
	return $endpoint ? $endpoint : 'profile-settings';
}

/**
 * add_rewrite_endpoint() needs a one-time rewrite-rules flush before its
 * new slugs resolve (otherwise /my-account/profile-settings/ 404s) — gated
 * behind an option so this never runs on every request.
 */
function charity_account_maybe_flush_rewrites() {
	$endpoints = charity_account_endpoints();
	// Storing the actual endpoint list (not just a flag) makes this
	// self-healing — adding/renaming an endpoint here automatically
	// triggers one more flush instead of silently 404ing until someone
	// remembers to do it manually.
	if ( get_option( 'charity_account_endpoints_flushed' ) === $endpoints ) {
		return;
	}
	charity_account_add_endpoints();
	flush_rewrite_rules();
	update_option( 'charity_account_endpoints_flushed', $endpoints );
}
add_action( 'init', 'charity_account_maybe_flush_rewrites', 20 );

/* ==================================================================
 * 3. Avatar — custom upload, no existing Gravatar system to build on
 * ================================================================== */

function charity_account_avatar_url( $url, $id_or_email, $args ) {
	$user_id = 0;
	if ( is_numeric( $id_or_email ) ) {
		$user_id = (int) $id_or_email;
	} elseif ( $id_or_email instanceof WP_User ) {
		$user_id = (int) $id_or_email->ID;
	} elseif ( $id_or_email instanceof WP_Comment && isset( $id_or_email->user_id ) ) {
		$user_id = (int) $id_or_email->user_id;
	} elseif ( is_string( $id_or_email ) ) {
		$user = get_user_by( 'email', $id_or_email );
		if ( $user ) {
			$user_id = $user->ID;
		}
	}
	if ( ! $user_id ) {
		return $url;
	}

	$attachment_id = (int) get_user_meta( $user_id, 'charity_avatar_id', true );
	if ( ! $attachment_id ) {
		return $url;
	}

	// Always serve the original upload — the display size (which ranges from
	// a small sidebar avatar up to a large, admin-resizable 200px+ profile
	// avatar) is controlled entirely by CSS/Elementor, so requesting a fixed
	// small crop here (e.g. 96x96) made larger avatars look pixelated.
	$custom = wp_get_attachment_image_url( $attachment_id, 'full' );
	return $custom ? $custom : $url;
}
add_filter( 'get_avatar_url', 'charity_account_avatar_url', 10, 3 );

/**
 * The "Header Account Button" markup — logged out: an icon + login text;
 * logged in: the visitor's avatar + display name. Shared between the
 * Elementor widget (widget-header-account.php, which resolves its icon via
 * \Elementor\Icons_Manager) and the Customizer-driven default header
 * (template-parts/header-default.php, which resolves its icon via a plain
 * theme_mod SVG choice) — both sides pre-resolve their own icon markup and
 * pass it in, so this function only ever deals with the shared name/avatar
 * structure, not which icon system produced it.
 *
 * @param array $args {
 *     @type string      $login_text   Text shown when logged out.
 *     @type string      $link         Destination URL. Empty = My Account page.
 *     @type string      $link_target  '_blank' or ''.
 *     @type bool        $nofollow     Add rel="nofollow" (combined with "noopener" when target is _blank).
 *     @type string      $icon_html    Pre-rendered, trusted icon markup for the logged-out state.
 *     @type bool|null   $is_logged_in Force a state (used for Elementor editor preview); null = real is_user_logged_in().
 *     @type string      $extra_class  Extra class(es) on the outer <a>.
 * }
 */
function charity_render_header_account_button( $args = array() ) {
	$args = wp_parse_args( $args, array(
		'login_text'   => __( 'Log In', 'charity' ),
		'link'         => '',
		'link_target'  => '',
		'nofollow'     => false,
		'icon_html'    => '',
		'is_logged_in' => null,
		'extra_class'  => '',
	) );

	$is_logged_in = null === $args['is_logged_in'] ? is_user_logged_in() : (bool) $args['is_logged_in'];

	$link = $args['link'] ? $args['link'] : ( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' ) );

	$name       = '';
	$avatar_url = '';
	if ( $is_logged_in ) {
		$user_id    = get_current_user_id();
		$user       = $user_id ? get_userdata( $user_id ) : false;
		$name       = $user ? $user->display_name : __( 'Account', 'charity' );
		$avatar_url = function_exists( 'get_avatar_url' ) ? get_avatar_url( $user_id ?: 0 ) : '';
	}

	$classes = 'charity-header-account' . ( $is_logged_in ? ' is-logged-in' : ' is-logged-out' );
	if ( $args['extra_class'] ) {
		$classes .= ' ' . $args['extra_class'];
	}

	$rel = array();
	if ( '_blank' === $args['link_target'] ) {
		$rel[] = 'noopener';
	}
	if ( $args['nofollow'] ) {
		$rel[] = 'nofollow';
	}
	$link_attrs = $args['link_target'] ? ' target="' . esc_attr( $args['link_target'] ) . '"' : '';
	$link_attrs .= $rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : '';
	?>
	<a href="<?php echo esc_url( $link ); ?>"<?php echo $link_attrs; // phpcs:ignore WordPress.Security.EscapeOutput -- built from esc_attr()'d parts above. ?> class="<?php echo esc_attr( $classes ); ?>">
		<?php if ( $is_logged_in ) : ?>
			<span class="charity-header-account__name"><?php echo esc_html( $name ); ?></span>
			<span class="charity-header-account__icon charity-header-account__icon--avatar">
				<?php if ( $avatar_url ) : ?>
					<img src="<?php echo esc_url( $avatar_url ); ?>" alt="" />
				<?php endif; ?>
			</span>
		<?php else : ?>
			<span class="charity-header-account__name"><?php echo esc_html( $args['login_text'] ); ?></span>
			<span class="charity-header-account__icon charity-header-account__icon--arrow">
				<?php echo $args['icon_html']; // phpcs:ignore WordPress.Security.EscapeOutput -- caller-resolved trusted icon markup (theme SVG or Elementor Icons_Manager output). ?>
			</span>
		<?php endif; ?>
	</a>
	<?php
}

function charity_account_ajax_upload_avatar() {
	if ( ! check_ajax_referer( 'charity_account_nonce', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh and try again.', 'charity' ) ), 403 );
	}
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => __( 'You must be logged in.', 'charity' ) ), 401 );
	}
	if ( empty( $_FILES['avatar'] ) ) {
		wp_send_json_error( array( 'message' => __( 'No file uploaded.', 'charity' ) ), 400 );
	}

	$file          = $_FILES['avatar'];
	$allowed_types = array( 'image/jpeg', 'image/png' );
	if ( ! in_array( $file['type'], $allowed_types, true ) ) {
		wp_send_json_error( array( 'message' => __( 'Only JPG or PNG images are allowed.', 'charity' ) ), 400 );
	}
	if ( $file['size'] > 2 * 1024 * 1024 ) {
		wp_send_json_error( array( 'message' => __( 'Image must be under 2MB.', 'charity' ) ), 400 );
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	$attachment_id = media_handle_upload( 'avatar', 0 );
	if ( is_wp_error( $attachment_id ) ) {
		wp_send_json_error( array( 'message' => $attachment_id->get_error_message() ), 500 );
	}

	$user_id = get_current_user_id();
	$old_id  = (int) get_user_meta( $user_id, 'charity_avatar_id', true );
	update_user_meta( $user_id, 'charity_avatar_id', $attachment_id );
	if ( $old_id && $old_id !== $attachment_id ) {
		wp_delete_attachment( $old_id, true );
	}

	wp_send_json_success( array( 'url' => wp_get_attachment_image_url( $attachment_id, 'full' ) ) );
}
add_action( 'wp_ajax_charity_account_upload_avatar', 'charity_account_ajax_upload_avatar' );

/* ==================================================================
 * 4. Login Activity — capped log of {time, user agent} per user
 * ================================================================== */

function charity_account_log_login( $user_login, $user ) {
	if ( ! ( $user instanceof WP_User ) ) {
		return;
	}
	$log = get_user_meta( $user->ID, 'charity_login_log', true );
	if ( ! is_array( $log ) ) {
		$log = array();
	}
	array_unshift( $log, array(
		'time' => time(),
		'ua'   => isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '',
	) );
	update_user_meta( $user->ID, 'charity_login_log', array_slice( $log, 0, 5 ) );

	charity_account_maybe_send_login_alert( $user );
}
add_action( 'wp_login', 'charity_account_log_login', 10, 2 );

/**
 * Real email notification for the "Get login alert" toggle in Security
 * Settings — uses WordPress's own wp_mail() (whatever mail transport the
 * site already has configured), no third-party service.
 */
function charity_account_maybe_send_login_alert( $user ) {
	if ( ! get_user_meta( $user->ID, 'charity_login_alert_enabled', true ) ) {
		return;
	}
	if ( ! function_exists( 'charity_account_parse_ua' ) ) {
		return;
	}

	$ua      = charity_account_parse_ua( isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '' );
	$ip      = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : __( 'unknown', 'charity' );
	$when    = date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) );
	$site    = get_bloginfo( 'name' );

	$subject = sprintf(
		/* translators: %s: site name */
		__( '[%s] New login to your account', 'charity' ),
		$site
	);

	$message = sprintf(
		/* translators: 1: display name, 2: site name, 3: browser, 4: OS, 5: date/time, 6: IP address */
		__( "Hi %1\$s,\n\nYour %2\$s account was just signed into:\n\nDevice: %3\$s on %4\$s\nTime: %5\$s\nIP address: %6\$s\n\nIf this was you, no action is needed. If you don't recognize this activity, change your password right away from Security Settings.", 'charity' ),
		$user->display_name,
		$site,
		$ua['browser'],
		$ua['os'],
		$when,
		$ip
	);

	wp_mail( $user->user_email, $subject, $message );
}

/* ==================================================================
 * 5. Profile Settings — save handlers
 * ================================================================== */

function charity_account_ajax_save_profile() {
	if ( ! check_ajax_referer( 'charity_account_nonce', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh and try again.', 'charity' ) ), 403 );
	}
	if ( ! is_user_logged_in() || ! class_exists( 'WC_Customer' ) ) {
		wp_send_json_error( array( 'message' => __( 'You must be logged in.', 'charity' ) ), 401 );
	}

	$user_id  = get_current_user_id();
	$customer = new WC_Customer( $user_id );

	$full_name = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : '';
	$parts     = preg_split( '/\s+/', trim( $full_name ), 2 );
	$customer->set_billing_first_name( isset( $parts[0] ) ? $parts[0] : '' );
	$customer->set_billing_last_name( isset( $parts[1] ) ? $parts[1] : '' );

	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	if ( $email && is_email( $email ) ) {
		$customer->set_billing_email( $email );
	}

	$customer->set_billing_phone( isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '' );
	$customer->save();

	update_user_meta( $user_id, 'charity_dob', isset( $_POST['dob'] ) ? sanitize_text_field( wp_unslash( $_POST['dob'] ) ) : '' );
	update_user_meta( $user_id, 'billing_gender', isset( $_POST['gender'] ) ? sanitize_text_field( wp_unslash( $_POST['gender'] ) ) : '' );
	update_user_meta( $user_id, 'charity_nationality', isset( $_POST['nationality'] ) ? sanitize_text_field( wp_unslash( $_POST['nationality'] ) ) : '' );

	wp_send_json_success( array( 'message' => __( 'Personal information saved.', 'charity' ) ) );
}
add_action( 'wp_ajax_charity_account_save_profile', 'charity_account_ajax_save_profile' );

function charity_account_ajax_save_address() {
	if ( ! check_ajax_referer( 'charity_account_nonce', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh and try again.', 'charity' ) ), 403 );
	}
	if ( ! is_user_logged_in() || ! class_exists( 'WC_Customer' ) ) {
		wp_send_json_error( array( 'message' => __( 'You must be logged in.', 'charity' ) ), 401 );
	}

	$customer = new WC_Customer( get_current_user_id() );
	$customer->set_billing_address_1( isset( $_POST['address'] ) ? sanitize_text_field( wp_unslash( $_POST['address'] ) ) : '' );
	$customer->set_billing_country( isset( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : '' );
	$customer->set_billing_city( isset( $_POST['city'] ) ? sanitize_text_field( wp_unslash( $_POST['city'] ) ) : '' );
	$customer->set_billing_state( isset( $_POST['state'] ) ? sanitize_text_field( wp_unslash( $_POST['state'] ) ) : '' );
	$customer->set_billing_postcode( isset( $_POST['postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['postcode'] ) ) : '' );
	$customer->save();

	wp_send_json_success( array( 'message' => __( 'Address saved.', 'charity' ) ) );
}
add_action( 'wp_ajax_charity_account_save_address', 'charity_account_ajax_save_address' );

function charity_account_ajax_save_emergency() {
	if ( ! check_ajax_referer( 'charity_account_nonce', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh and try again.', 'charity' ) ), 403 );
	}
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => __( 'You must be logged in.', 'charity' ) ), 401 );
	}

	$user_id = get_current_user_id();
	update_user_meta( $user_id, 'charity_emergency_name', isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '' );
	update_user_meta( $user_id, 'charity_emergency_relationship', isset( $_POST['relationship'] ) ? sanitize_text_field( wp_unslash( $_POST['relationship'] ) ) : '' );
	update_user_meta( $user_id, 'charity_emergency_phone', isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '' );

	wp_send_json_success( array( 'message' => __( 'Emergency contact updated.', 'charity' ) ) );
}
add_action( 'wp_ajax_charity_account_save_emergency', 'charity_account_ajax_save_emergency' );

/* ==================================================================
 * 6. Security Settings — password change + preference toggles
 * ================================================================== */

function charity_account_ajax_change_password() {
	if ( ! check_ajax_referer( 'charity_account_nonce', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh and try again.', 'charity' ) ), 403 );
	}
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => __( 'You must be logged in.', 'charity' ) ), 401 );
	}

	$user_id  = get_current_user_id();
	$user     = get_userdata( $user_id );
	$current  = isset( $_POST['current_password'] ) ? (string) $_POST['current_password'] : '';
	$new_pass = isset( $_POST['new_password'] ) ? (string) $_POST['new_password'] : '';
	$confirm  = isset( $_POST['confirm_password'] ) ? (string) $_POST['confirm_password'] : '';

	if ( ! $user || ! wp_check_password( $current, $user->user_pass, $user_id ) ) {
		wp_send_json_error( array( 'message' => __( 'Current password is incorrect.', 'charity' ) ), 400 );
	}
	if ( strlen( $new_pass ) < 8 ) {
		wp_send_json_error( array( 'message' => __( 'New password must be at least 8 characters.', 'charity' ) ), 400 );
	}
	if ( $new_pass !== $confirm ) {
		wp_send_json_error( array( 'message' => __( 'New password and confirmation do not match.', 'charity' ) ), 400 );
	}

	wp_set_password( $new_pass, $user_id );
	// Re-issue the auth cookie against the SAME session token (not a new
	// one) — wp_set_auth_cookie() without an explicit token silently starts
	// a brand-new session, and since nonces are keyed to the session token,
	// that stranded the page's already-embedded nonce, making every
	// following AJAX call on the page (a second password change, any other
	// account form) fail with a 403 until a full reload.
	wp_set_auth_cookie( $user_id, false, '', wp_get_session_token() );

	wp_send_json_success( array( 'message' => __( 'Password updated.', 'charity' ) ) );
}
add_action( 'wp_ajax_charity_account_change_password', 'charity_account_ajax_change_password' );

/**
 * 2FA / login-alert toggles — saved as a plain preference, no verification
 * or notification is actually wired up yet (see plan: "coming soon").
 */
function charity_account_ajax_save_toggle() {
	if ( ! check_ajax_referer( 'charity_account_nonce', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh and try again.', 'charity' ) ), 403 );
	}
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => __( 'You must be logged in.', 'charity' ) ), 401 );
	}

	$key     = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
	$allowed = array( 'charity_2fa_enabled', 'charity_login_alert_enabled' );
	if ( ! in_array( $key, $allowed, true ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid setting.', 'charity' ) ), 400 );
	}

	$value = ( ! empty( $_POST['value'] ) && 'yes' === $_POST['value'] ) ? 1 : 0;
	update_user_meta( get_current_user_id(), $key, $value );

	wp_send_json_success( array( 'message' => __( 'Preference saved.', 'charity' ) ) );
}
add_action( 'wp_ajax_charity_account_save_toggle', 'charity_account_ajax_save_toggle' );


/* ==================================================================
 * 7. Account Auth — reuses WC's native login/register/lost-password
 * processing (WC_Form_Handler, hooked on wp_loaded — see
 * widget-account-auth.php / charity_account_render_auth() for the
 * matching custom-markup forms). Only the parts WC doesn't natively
 * support (confirm-password check, Terms agreement, a single "Name"
 * field split into billing first/last name) are added here.
 * ================================================================== */

/**
 * WC's native registration form only ever has ONE password field —
 * "Confirm Password" is purely a UX addition from the design this custom
 * form matches, so it needs its own validation via the same filter WC
 * uses for all its own registration error checks.
 *
 * Deliberately ignores the $password argument WC passes in — when the
 * site's "Generate password" registration setting is on, WC_Form_Handler
 * hands this filter an empty string for $password regardless of what was
 * actually typed (see class-wc-form-handler.php's process_registration()),
 * which made this always report a mismatch even for two identical
 * passwords. Reading $_POST['password'] directly makes this correct
 * regardless of that site setting.
 */
function charity_account_validate_register_confirm_password( $errors, $username, $password, $email ) {
	if ( ! isset( $_POST['password'], $_POST['password_confirm'] ) ) {
		return $errors;
	}
	// Same 8-character floor as Security Settings' Change Password (see
	// charity_account_ajax_change_password()) — previously any password,
	// including a single character, was accepted at signup.
	if ( strlen( (string) $_POST['password'] ) < 8 ) {
		$errors->add( 'password_too_short', __( 'Password must be at least 8 characters.', 'charity' ) );
	}
	if ( (string) $_POST['password'] !== (string) $_POST['password_confirm'] ) {
		$errors->add( 'password_mismatch', __( 'Passwords do not match.', 'charity' ) );
	}
	// The Terms & Conditions checkbox is enforced client-side (required
	// attribute) but that alone doesn't stop a direct POST, so it's
	// re-checked here the same way the confirm-password field above is.
	if ( empty( $_POST['terms'] ) ) {
		$errors->add( 'terms_not_accepted', __( 'You must agree to the Terms & Conditions to create an account.', 'charity' ) );
	}
	return $errors;
}
add_filter( 'woocommerce_process_registration_errors', 'charity_account_validate_register_confirm_password', 10, 4 );

/**
 * Same "Generate password" setting also means wc_create_new_customer()
 * gives the new account a RANDOM password instead of the one the customer
 * just typed and confirmed above — silently discarding their input. Force
 * it to the real submitted password right after account creation so the
 * password field on this custom form actually does something, regardless
 * of that WooCommerce setting.
 */
function charity_account_apply_chosen_password_on_registration( $customer_id ) {
	if ( empty( $_POST['password'] ) ) {
		return;
	}
	// Runs on woocommerce_created_customer, which fires from inside
	// wc_create_new_customer() — BEFORE WC_Form_Handler::process_registration()
	// calls wc_set_customer_auth_cookie() further down. No session exists
	// for this brand-new user yet, so unlike the password-change flow
	// there's no prior session to preserve — WC's own subsequent call
	// issues the real cookie against this fresh password hash correctly.
	wp_set_password( wp_unslash( $_POST['password'] ), $customer_id );
}
add_action( 'woocommerce_created_customer', 'charity_account_apply_chosen_password_on_registration', 5 );

/**
 * "Name" isn't a native WooCommerce registration field — split it into
 * billing first/last name right after account creation, the same split
 * Profile Settings' "Full Name" field already uses (see
 * charity_account_ajax_save_profile() above), so both surfaces agree.
 */
function charity_account_save_name_on_registration( $customer_id ) {
	if ( empty( $_POST['name'] ) ) {
		return;
	}
	$full_name = sanitize_text_field( wp_unslash( $_POST['name'] ) );
	$parts     = preg_split( '/\s+/', trim( $full_name ), 2 );

	if ( class_exists( 'WC_Customer' ) ) {
		$customer = new WC_Customer( $customer_id );
		$customer->set_billing_first_name( isset( $parts[0] ) ? $parts[0] : '' );
		$customer->set_billing_last_name( isset( $parts[1] ) ? $parts[1] : '' );
		$customer->save();
	} else {
		update_user_meta( $customer_id, 'billing_first_name', isset( $parts[0] ) ? $parts[0] : '' );
		update_user_meta( $customer_id, 'billing_last_name', isset( $parts[1] ) ? $parts[1] : '' );
	}
}
add_action( 'woocommerce_created_customer', 'charity_account_save_name_on_registration' );

/**
 * Processes the "What brings you here?" checkboxes on the register panel
 * (inc/my-account-render.php) — same registration-form request as
 * charity_account_save_name_on_registration() above, so the volunteer
 * application/donor flag are created in the same request the account is,
 * not as a separate follow-up step.
 *
 * Checking "I want to volunteer" creates a real pending charity_volunteer
 * application (inc/volunteers.php) tied to the new account via user_id —
 * same shape as one submitted through the Volunteer Application Form
 * widget, just skipping its own name/email fields since those were
 * already collected by the registration form itself.
 *
 * "I want to donate" doesn't need to DO anything beyond a flag — an
 * actual donation only exists once a real WooCommerce order is placed
 * (inc/donations.php); this is purely a "the person told us this is why
 * they signed up" marker for outreach/segmentation.
 */
function charity_account_apply_registration_interests( $customer_id ) {
	if ( ! empty( $_POST['interest_donate'] ) ) {
		update_user_meta( $customer_id, '_charity_donor_interest', 1 );
	}

	if ( empty( $_POST['interest_volunteer'] ) || ! function_exists( 'charity_volunteer_create_for_user' ) ) {
		return;
	}

	$team_id = isset( $_POST['interest_volunteer_team'] ) ? absint( $_POST['interest_volunteer_team'] ) : 0;
	$message = isset( $_POST['interest_volunteer_message'] ) ? wp_unslash( $_POST['interest_volunteer_message'] ) : '';

	charity_volunteer_create_for_user( $customer_id, $team_id, $message );
}
add_action( 'woocommerce_created_customer', 'charity_account_apply_registration_interests' );

/**
 * "Become a Volunteer" mini-form on the My Account "My Volunteering" tab
 * (inc/my-account-render.php) — same charity_volunteer_create_for_user()
 * used at registration time (above), just reachable later for an existing
 * account holder who didn't check the box at signup. Re-checks for an
 * existing application server-side so a double-submit (e.g. two tabs)
 * can't create duplicates.
 */
function charity_account_ajax_apply_volunteer() {
	if ( ! check_ajax_referer( 'charity_account_nonce', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh and try again.', 'charity' ) ), 403 );
	}
	if ( ! is_user_logged_in() || ! function_exists( 'charity_volunteer_create_for_user' ) ) {
		wp_send_json_error( array( 'message' => __( 'You must be logged in.', 'charity' ) ), 401 );
	}

	$user_id = get_current_user_id();
	$email   = wp_get_current_user()->user_email;

	if ( function_exists( 'charity_volunteer_get_for_user' ) && charity_volunteer_get_for_user( $user_id, $email ) ) {
		wp_send_json_error( array( 'message' => __( 'You already have a volunteer application on file.', 'charity' ) ), 400 );
	}

	$team_id = isset( $_POST['team'] ) ? absint( $_POST['team'] ) : 0;
	$message = isset( $_POST['message'] ) ? wp_unslash( $_POST['message'] ) : '';

	$post_id = charity_volunteer_create_for_user( $user_id, $team_id, $message );
	if ( ! $post_id ) {
		wp_send_json_error( array( 'message' => __( 'Something went wrong. Please try again.', 'charity' ) ), 500 );
	}

	wp_send_json_success( array( 'message' => __( 'Application submitted! We\'ll be in touch soon.', 'charity' ) ) );
}
add_action( 'wp_ajax_charity_account_apply_volunteer', 'charity_account_ajax_apply_volunteer' );

/* ==================================================================
 * 8. Small layout helper — collapse an Elementor widget's own reserved
 * space when its render() has nothing to show (see widget-account-
 * sidebar.php / widget-account-content.php's logged-out guard).
 * ================================================================== */
function charity_account_hide_widget_wrapper( $widget ) {
	if ( ! is_object( $widget ) || ! method_exists( $widget, 'get_id' ) ) {
		return;
	}
	printf( '<style>.elementor-element-%s{display:none !important;}</style>', esc_attr( $widget->get_id() ) );
}

/* ==================================================================
 * 9. Mobile breakpoint — the sidebar's bottom-tab-bar layout and the
 * content grid's single-column stacking both key off Elementor's own
 * configured "Mobile" breakpoint (Site Settings → Layout → Breakpoints)
 * instead of a value hardcoded in our CSS, so changing it there is
 * enough — no separate Charity setting to keep in sync.
 * ================================================================== */

function charity_account_breakpoint( $device ) {
	if ( class_exists( '\Elementor\Plugin' ) && class_exists( '\Elementor\Core\Breakpoints\Manager' ) ) {
		$key = 'tablet' === $device ? \Elementor\Core\Breakpoints\Manager::BREAKPOINT_KEY_TABLET : \Elementor\Core\Breakpoints\Manager::BREAKPOINT_KEY_MOBILE;
		$breakpoint = \Elementor\Plugin::$instance->breakpoints->get_active_breakpoints( $key );
		if ( $breakpoint ) {
			return (int) $breakpoint->get_value();
		}
	}
	// Elementor's own defaults, used if Elementor isn't active.
	return 'tablet' === $device ? 1024 : 767;
}

function charity_account_mobile_breakpoint() {
	return charity_account_breakpoint( 'mobile' );
}

function charity_account_tablet_breakpoint() {
	return charity_account_breakpoint( 'tablet' );
}

/**
 * The sidebar's bottom-tab-bar/fixed-top-bar layout rules (no @media
 * wrapper) — shared between the always-on Mobile breakpoint and the
 * OPTIONAL Tablet breakpoint (see the "Also Use on Tablet" switcher on
 * the Account Sidebar widget, which echoes a second block scoped to
 * Elementor's Tablet breakpoint from within render()).
 */
function charity_account_sidebar_bottom_bar_css_body() {
	return "
	.charity-account-sidebar {
		position: static !important;
		width: auto !important;
		height: auto !important;
		overflow: visible !important;
	}

	.charity-account-sidebar__collapse,
	.charity-account-sidebar__divider {
		display: none;
	}

	.charity-account-sidebar__logo {
		display: inline-flex;
	}

	.charity-account-sidebar__top {
		position: fixed;
		top: 0;
		left: 0;
		z-index: 1000;
		box-sizing: border-box;
		width: 100%;
		height: 56px;
		padding: 0 16px;
		background: #ffffff;
		border-bottom: 1px solid #EBEBEB;
	}

	.charity-account-sidebar__footer {
		position: fixed;
		top: 0;
		right: 0;
		z-index: 1001;
		box-sizing: border-box;
		height: 56px;
		padding: 0 20px 0 16px;
		margin: 0;
		border-top: none;
		display: flex;
		align-items: center;
	}

	.charity-account-sidebar__footer-card {
		border: none;
		padding: 0;
		background: transparent;
		gap: 16px;
	}

	.charity-account-sidebar__user {
		display: none;
	}

	.charity-account-sidebar__nav {
		position: fixed;
		bottom: 0;
		left: 0;
		z-index: 1000;
		box-sizing: border-box;
		width: 100%;
		flex: none;
		flex-direction: row;
		justify-content: space-around;
		background: #ffffff;
		border-top: 1px solid #EBEBEB;
		overflow: visible;
	}

	.charity-account-sidebar__nav-item {
		flex: 1;
		flex-direction: column;
		justify-content: center;
		gap: 4px;
		min-height: 56px;
		padding: 6px 4px !important;
		border-radius: 0 !important;
	}

	.charity-account-sidebar__nav-item span {
		display: block;
		font-size: 11px;
		line-height: 14px;
	}
";
}

function charity_account_mobile_css() {
	$bp = charity_account_mobile_breakpoint();
	$body = charity_account_sidebar_bottom_bar_css_body();
	// Card-grid column stacking (Address Info/Emergency Contact/Need Help)
	// is NOT set here — it's the widget's own "Stack Cards" responsive
	// control (see widget-account-content.php), which defaults to
	// stacked on Mobile too, but is user-overridable per device. A
	// hardcoded rule here would silently fight that control.
	//
	// Same reasoning for top/bottom padding — it's the widget's own
	// "Content Top/Bottom Padding" responsive controls (section_style_content_area
	// in widget-account-content.php, same 72px/88px defaults), not set here,
	// so a hardcoded value can't silently fight the user's own override.
	return "
@media (max-width: {$bp}px) {
	.charity-account-content {
		box-sizing: border-box;
		width: 100%;
		max-width: 100%;
	}

	/* Long button labels ('Disable Two-Factor Authentication', etc.) used
	   nowrap+auto-width, which forced the button — and the card around it
	   — wider than the screen. Wrapping is safe here since these buttons
	   have no fixed width to begin with. */
	.charity-account-btn {
		white-space: normal;
		text-align: center;
	}

	/* Account Auth's Name/Email and Password/Confirm Password rows — the
	   2-column grid doesn't leave enough room per field on narrow screens,
	   so stack them instead of squeezing both side by side. */
	.charity-account-auth__row-2 {
		grid-template-columns: 1fr;
	}
{$body}
}
";
}

/**
 * Only echoed from charity_account_render_sidebar() when the widget's
 * "Also Use on Tablet" switcher is on — extends the same bottom-bar
 * layout up to Elementor's Tablet breakpoint too.
 */
function charity_account_sidebar_tablet_css() {
	$bp   = charity_account_tablet_breakpoint();
	$body = charity_account_sidebar_bottom_bar_css_body();
	return "
@media (max-width: {$bp}px) {
{$body}
}
";
}

function charity_account_enqueue_mobile_css() {
	wp_add_inline_style( 'charity-my-account', charity_account_mobile_css() );
}
add_action( 'wp_enqueue_scripts', 'charity_account_enqueue_mobile_css', 20 );
