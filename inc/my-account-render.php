<?php
/**
 * My Account — render engine. Delegated to by widget-account-sidebar.php
 * and widget-account-content.php, same split established by
 * inc/checkout-render.php for the Checkout/Order Received widgets.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ==================================================================
 * Small shared helpers
 * ================================================================== */

function charity_account_setting( $settings, $key, $default = '' ) {
	return isset( $settings[ $key ] ) && '' !== $settings[ $key ] ? $settings[ $key ] : $default;
}

/**
 * Optional card-title icon (Iconify name), echoed before the title text.
 * Every card title accepts a "{$prefix}_icon" setting — empty by default
 * (no icon shown) except where a card's own default provides one.
 */
function charity_account_title_icon( $settings, $prefix, $default_icon = '' ) {
	$icon = charity_account_setting( $settings, $prefix . '_icon', $default_icon );
	if ( ! empty( $icon ) ) {
		printf( '<iconify-icon class="charity-account-card__title-icon" icon="%s"></iconify-icon>', esc_attr( $icon ) );
	}
}

/**
 * Show/hide toggle button for a password field — always the immediate
 * next sibling of the <input type="password"> it controls, inside a
 * shared ".charity-account-password-input" wrapper (see my-account.css /
 * my-account.js for the matching styling and click handler).
 */
function charity_account_password_toggle() {
	?>
	<button type="button" class="charity-account-password-toggle" data-charity-password-toggle aria-label="<?php esc_attr_e( 'Show password', 'charity' ); ?>" aria-pressed="false">
		<iconify-icon icon="mingcute:eye-line"></iconify-icon>
	</button>
	<?php
}

function charity_account_current_user_avatar_url() {
	return get_avatar_url( get_current_user_id() );
}

/**
 * Very small user-agent → {browser, os} reader. Not a full UA-parsing
 * library — just enough to label the mockup's "Chrome on macOS" style rows.
 */
function charity_account_parse_ua( $ua ) {
	$browser = __( 'Unknown Browser', 'charity' );
	$os      = __( 'Unknown OS', 'charity' );

	if ( preg_match( '/Edg\//', $ua ) ) {
		$browser = 'Edge';
	} elseif ( preg_match( '/OPR\//', $ua ) ) {
		$browser = 'Opera';
	} elseif ( preg_match( '/Chrome\//', $ua ) ) {
		$browser = 'Chrome';
	} elseif ( preg_match( '/Firefox\//', $ua ) ) {
		$browser = 'Firefox';
	} elseif ( preg_match( '/Safari\//', $ua ) ) {
		$browser = 'Safari';
	}

	if ( preg_match( '/Windows/', $ua ) ) {
		$os = 'Windows';
	} elseif ( preg_match( '/Mac OS X/', $ua ) ) {
		$os = 'macOS';
	} elseif ( preg_match( '/Android/', $ua ) ) {
		$os = 'Android';
	} elseif ( preg_match( '/iPhone|iPad/', $ua ) ) {
		$os = 'iOS';
	} elseif ( preg_match( '/Linux/', $ua ) ) {
		$os = 'Linux';
	}

	return array( 'browser' => $browser, 'os' => $os );
}

/**
 * Real browser-brand icon (Iconify "logos" set) for a browser name
 * returned by charity_account_parse_ua(), with a generic device fallback
 * for anything unrecognized.
 */
function charity_account_browser_icon( $browser ) {
	$map = array(
		'Chrome'  => 'logos:chrome',
		'Firefox' => 'logos:firefox',
		'Safari'  => 'logos:safari',
		'Edge'    => 'logos:microsoft-edge',
		'Opera'   => 'logos:opera',
	);
	return isset( $map[ $browser ] ) ? $map[ $browser ] : 'mingcute:computer-line';
}

/* ==================================================================
 * Sidebar widget
 * ================================================================== */

function charity_account_render_sidebar( $settings, $is_editor ) {
	$active = $is_editor ? 'profile-settings' : charity_account_active_endpoint();

	$nav_items = array(
		'profile-settings'  => array(
			'label' => charity_account_setting( $settings, 'nav_profile_label', __( 'Profile Settings', 'charity' ) ),
			'icon'  => charity_account_setting( $settings, 'nav_profile_icon', 'mingcute:user-3-line' ),
		),
		'my-volunteering'   => array(
			'label' => charity_account_setting( $settings, 'nav_volunteering_label', __( 'My Volunteering', 'charity' ) ),
			'icon'  => charity_account_setting( $settings, 'nav_volunteering_icon', 'mingcute:hand-heart-line' ),
		),
		'my-donations'      => array(
			'label' => charity_account_setting( $settings, 'nav_donations_label', __( 'My Donations', 'charity' ) ),
			'icon'  => charity_account_setting( $settings, 'nav_donations_icon', 'mingcute:heart-line' ),
		),
		'security-settings' => array(
			'label' => charity_account_setting( $settings, 'nav_security_label', __( 'Security Settings', 'charity' ) ),
			'icon'  => charity_account_setting( $settings, 'nav_security_icon', 'mingcute:shield-line' ),
		),
	);

	$logo_text     = charity_account_setting( $settings, 'logo_text', get_bloginfo( 'name' ) );
	$collapse_icon = charity_account_setting( $settings, 'collapse_icon', 'mingcute:layout-left-line' );
	$user          = wp_get_current_user();
	?>
	<aside class="charity-account-sidebar" data-charity-sidebar>
		<div class="charity-account-sidebar__top">
			<a class="charity-account-sidebar__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php
				$site_logo_id = get_theme_mod( 'custom_logo' );
				if ( ! empty( $settings['logo_image']['url'] ) ) :
					// Admin explicitly set a logo on this widget — use it as-is.
					?>
					<img src="<?php echo esc_url( $settings['logo_image']['url'] ); ?>" alt="<?php echo esc_attr( $logo_text ); ?>" />
				<?php elseif ( $site_logo_id ) : ?>
					<?php echo wp_get_attachment_image( $site_logo_id, 'full', false, array( 'alt' => get_bloginfo( 'name' ) ) ); ?>
				<?php else : ?>
					<span><?php echo esc_html( $logo_text ); ?></span>
				<?php endif; ?>
			</a>
			<button type="button" class="charity-account-sidebar__collapse" data-charity-sidebar-toggle aria-expanded="true" aria-label="<?php esc_attr_e( 'Collapse sidebar', 'charity' ); ?>">
				<iconify-icon icon="<?php echo esc_attr( $collapse_icon ); ?>"></iconify-icon>
			</button>
		</div>
		<hr class="charity-account-sidebar__divider" />
		<nav class="charity-account-sidebar__nav">
			<?php foreach ( $nav_items as $slug => $item ) :
				$url = $is_editor ? '#' : wc_get_account_endpoint_url( $slug );
				$is_active = ( $slug === $active );
				?>
				<a class="charity-account-sidebar__nav-item<?php echo $is_active ? ' is-active' : ''; ?>" href="<?php echo esc_url( $url ); ?>" title="<?php echo esc_attr( $item['label'] ); ?>">
					<iconify-icon icon="<?php echo esc_attr( $item['icon'] ); ?>"></iconify-icon>
					<span><?php echo esc_html( $item['label'] ); ?></span>
				</a>
			<?php endforeach; ?>
		</nav>
		<div class="charity-account-sidebar__footer">
			<div class="charity-account-sidebar__footer-card">
				<div class="charity-account-sidebar__user-info">
					<img class="charity-account-sidebar__avatar" src="<?php echo esc_url( charity_account_current_user_avatar_url() ); ?>" alt="" />
					<div class="charity-account-sidebar__user">
						<span class="charity-account-sidebar__name"><?php echo esc_html( $user->display_name ); ?></span>
						<span class="charity-account-sidebar__email"><?php echo esc_html( $user->user_email ); ?></span>
					</div>
				</div>
				<a class="charity-account-sidebar__logout" href="<?php echo $is_editor ? '#' : esc_url( wc_logout_url() ); ?>" title="<?php esc_attr_e( 'Log out', 'charity' ); ?>">
					<iconify-icon icon="mingcute:exit-line"></iconify-icon>
				</a>
			</div>
		</div>
	</aside>
	<?php
	if ( 'yes' === charity_account_setting( $settings, 'mobile_layout_tablet' ) && function_exists( 'charity_account_sidebar_tablet_css' ) ) :
		?>
		<style><?php echo charity_account_sidebar_tablet_css(); ?></style>
	<?php endif; ?>
	<?php
}

/* ==================================================================
 * Content widget — dispatch
 * ================================================================== */

function charity_account_render_content( $settings, $is_editor ) {
	// The editor has no real URL/endpoint to detect a page from, so without
	// this every page but Profile Settings would be permanently invisible
	// (and therefore unstylable) in the Elementor canvas. This control only
	// affects what's shown while editing — never the live site.
	$endpoint = $is_editor
		? charity_account_setting( $settings, 'editor_preview_page', 'profile-settings' )
		: charity_account_active_endpoint();

	echo '<div class="charity-account-content">';

	// A native WooCommerce endpoint (Orders, Downloads, Addresses, Payment
	// Methods, View/Pay Order, Edit Account — or anything a plugin adds the
	// same way) is active — this widget only ever implements our own
	// Profile/Security pages, so without this a customer landing on any of
	// those from an order email or a "My Orders" link would silently see
	// Profile Settings instead. Deferring to WooCommerce's own dispatch
	// keeps every native page working exactly as it does with no Theme
	// Builder template published at all.
	if ( ! $is_editor ) {
		$native = charity_account_native_endpoint_action();
		if ( $native ) {
			echo '<div class="charity-account-content__native woocommerce-MyAccount-content">';
			do_action( $native['hook'], $native['value'] );
			echo '</div></div>';
			return;
		}
	}

	switch ( $endpoint ) {
		case 'security-settings':
			charity_account_render_security( $settings );
			break;
		case 'my-volunteering':
			charity_account_render_volunteering( $settings );
			break;
		case 'my-donations':
			charity_account_render_donations( $settings );
			break;
		default:
			charity_account_render_profile( $settings );
			break;
	}
	echo '</div>';
}

/**
 * Mirrors WooCommerce's own woocommerce_account_content() dispatch (see
 * wc-template-functions.php) — find the current request's first query var
 * that has a matching registered 'woocommerce_account_{var}_endpoint'
 * action. Returns null for our own custom endpoints and the bare
 * dashboard, which charity_account_render_content() renders itself.
 *
 * @return array{hook:string,value:mixed}|null
 */
function charity_account_native_endpoint_action() {
	global $wp;
	if ( empty( $wp->query_vars ) ) {
		return null;
	}
	foreach ( $wp->query_vars as $key => $value ) {
		if ( 'pagename' === $key || in_array( $key, charity_account_endpoints(), true ) ) {
			continue;
		}
		$hook = 'woocommerce_account_' . $key . '_endpoint';
		if ( has_action( $hook ) ) {
			return array( 'hook' => $hook, 'value' => $value );
		}
	}
	return null;
}

/* ==================================================================
 * "Need help?" card — reused on all 3 pages
 * ================================================================== */

function charity_account_render_help_card( $settings ) {
	$title    = charity_account_setting( $settings, 'help_title', __( 'Need help?', 'charity' ) );
	$subtitle = charity_account_setting( $settings, 'help_subtitle', __( 'We\'re here to help you 24/7', 'charity' ) );
	$chat      = charity_account_setting( $settings, 'help_chat_text', __( 'Live Chat', 'charity' ) );
	$chat_desc = charity_account_setting( $settings, 'help_chat_desc', __( 'Chat with our support team', 'charity' ) );
	$chat_icon = charity_account_setting( $settings, 'help_chat_icon', 'ant-design:message-outlined' );
	$support      = charity_account_setting( $settings, 'help_support_text', __( 'Contact Support', 'charity' ) );
	$support_desc = charity_account_setting( $settings, 'help_support_desc', __( '+321 4545 8989', 'charity' ) );
	$support_icon = charity_account_setting( $settings, 'help_support_icon', 'lucide:phone' );

	// URL controls return an array ({url, is_external, nofollow}), not a
	// plain string — never pass them through charity_account_setting().
	$chat_url    = ! empty( $settings['help_chat_link']['url'] ) ? $settings['help_chat_link']['url'] : '#';
	$support_url = ! empty( $settings['help_support_link']['url'] ) ? $settings['help_support_link']['url'] : 'tel:+3214545 8989';
	?>
	<div class="charity-account-card charity-account-help-card">
		<div class="charity-account-card__header">
			<h2 class="charity-account-card__title"><?php charity_account_title_icon( $settings, 'help', 'hugeicons:customer-support' ); ?><?php echo esc_html( $title ); ?></h2>
			<p class="charity-account-card__subtitle"><?php echo esc_html( $subtitle ); ?></p>
		</div>
		<hr class="charity-account-card__hr" />
		<div class="charity-account-help-list">
			<a class="charity-account-help-row" href="<?php echo esc_url( $chat_url ); ?>">
				<iconify-icon class="charity-account-help-row__icon" icon="<?php echo esc_attr( $chat_icon ); ?>"></iconify-icon>
				<span class="charity-account-help-row__text">
					<strong><?php echo esc_html( $chat ); ?></strong>
					<span><?php echo esc_html( $chat_desc ); ?></span>
				</span>
			</a>
			<a class="charity-account-help-row" href="<?php echo esc_url( $support_url ); ?>">
				<iconify-icon class="charity-account-help-row__icon" icon="<?php echo esc_attr( $support_icon ); ?>"></iconify-icon>
				<span class="charity-account-help-row__text">
					<strong><?php echo esc_html( $support ); ?></strong>
					<span><?php echo esc_html( $support_desc ); ?></span>
				</span>
			</a>
		</div>
	</div>
	<?php
}

/* ==================================================================
 * Profile Settings
 * ================================================================== */

function charity_account_render_profile( $settings ) {
	$user_id  = get_current_user_id();
	$customer = class_exists( 'WC_Customer' ) ? new WC_Customer( $user_id ) : null;

	$full_name = $customer ? trim( $customer->get_billing_first_name() . ' ' . $customer->get_billing_last_name() ) : '';
	$email     = $customer ? $customer->get_billing_email() : '';
	$phone     = $customer ? $customer->get_billing_phone() : '';
	$address   = $customer ? $customer->get_billing_address_1() : '';
	$country   = $customer ? $customer->get_billing_country() : '';
	$city      = $customer ? $customer->get_billing_city() : '';
	$state     = $customer ? $customer->get_billing_state() : '';
	$postcode  = $customer ? $customer->get_billing_postcode() : '';

	$dob         = get_user_meta( $user_id, 'charity_dob', true );
	$gender      = get_user_meta( $user_id, 'billing_gender', true );
	$nationality = get_user_meta( $user_id, 'charity_nationality', true );

	$em_name    = get_user_meta( $user_id, 'charity_emergency_name', true );
	$em_rel     = get_user_meta( $user_id, 'charity_emergency_relationship', true );
	$em_phone   = get_user_meta( $user_id, 'charity_emergency_phone', true );

	$countries = function_exists( 'WC' ) ? WC()->countries->get_countries() : array();
	?>
	<h1 class="charity-account-page__title"><?php echo esc_html( charity_account_setting( $settings, 'profile_heading', __( 'Profile Settings', 'charity' ) ) ); ?></h1>
	<p class="charity-account-page__subtitle"><?php echo esc_html( charity_account_setting( $settings, 'profile_subheading', __( 'Manage your personal information and preferences.', 'charity' ) ) ); ?></p>

	<div class="charity-account-profile__grid">
		<div class="charity-account-profile__main">

			<div class="charity-account-card charity-profile-card">
				<h2 class="charity-account-card__title charity-account-card__title--divided"><?php charity_account_title_icon( $settings, 'personal_info' ); ?><?php echo esc_html( charity_account_setting( $settings, 'personal_info_title', __( 'Personal Information', 'charity' ) ) ); ?></h2>

				<form class="charity-account-form" data-charity-account-form="profile">
					<div class="charity-profile-card__body">
						<div class="charity-profile-card__avatar-col">
							<div class="charity-account-avatar">
								<img src="<?php echo esc_url( charity_account_current_user_avatar_url() ); ?>" alt="" />
							</div>
							<button type="button" class="charity-account-btn charity-account-btn--outline" data-charity-avatar-trigger>
								<iconify-icon icon="mingcute:upload-2-line"></iconify-icon>
								<?php echo esc_html( charity_account_setting( $settings, 'change_photo_text', __( 'Change Photo', 'charity' ) ) ); ?>
							</button>
							<input type="file" accept="image/jpeg,image/png" data-charity-avatar-input hidden />
							<p class="charity-account-hint"><?php esc_html_e( 'JPG, PNG up to 2MB', 'charity' ); ?></p>
						</div>

						<div class="charity-profile-card__fields">
							<div class="charity-account-field-row">
								<div class="charity-account-field">
									<label><?php esc_html_e( 'Full Name', 'charity' ); ?></label>
									<input type="text" name="full_name" placeholder="<?php esc_attr_e( 'Enter your name', 'charity' ); ?>" value="<?php echo esc_attr( $full_name ); ?>" />
								</div>
								<div class="charity-account-field">
									<label><?php esc_html_e( 'Email Address', 'charity' ); ?></label>
									<input type="email" name="email" placeholder="<?php esc_attr_e( 'Enter your email', 'charity' ); ?>" value="<?php echo esc_attr( $email ); ?>" />
								</div>
							</div>
							<div class="charity-account-field-row">
								<div class="charity-account-field">
									<label><?php esc_html_e( 'Phone Number', 'charity' ); ?></label>
									<input type="text" name="phone" placeholder="<?php esc_attr_e( 'Enter your phone number', 'charity' ); ?>" value="<?php echo esc_attr( $phone ); ?>" />
								</div>
								<div class="charity-account-field">
									<label><?php esc_html_e( 'Date of Birth', 'charity' ); ?></label>
									<input type="date" name="dob" value="<?php echo esc_attr( $dob ); ?>" />
								</div>
							</div>
							<div class="charity-account-field-row">
								<div class="charity-account-field">
									<label><?php esc_html_e( 'Gender', 'charity' ); ?></label>
									<select name="gender">
										<option value=""><?php esc_html_e( 'Select…', 'charity' ); ?></option>
										<option value="male" <?php selected( $gender, 'male' ); ?>><?php esc_html_e( 'Male', 'charity' ); ?></option>
										<option value="female" <?php selected( $gender, 'female' ); ?>><?php esc_html_e( 'Female', 'charity' ); ?></option>
										<option value="other" <?php selected( $gender, 'other' ); ?>><?php esc_html_e( 'Other', 'charity' ); ?></option>
									</select>
								</div>
								<div class="charity-account-field">
									<label><?php esc_html_e( 'Nationality', 'charity' ); ?></label>
									<select name="nationality">
										<option value=""><?php esc_html_e( 'Select…', 'charity' ); ?></option>
										<?php foreach ( $countries as $code => $label ) : ?>
											<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $nationality, $code ); ?>><?php echo esc_html( $label ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>
						</div>
					</div>

					<button type="submit" class="charity-account-btn charity-account-btn--primary">
						<?php echo esc_html( charity_account_setting( $settings, 'save_changes_text', __( 'Save Changes', 'charity' ) ) ); ?>
					</button>
					<span class="charity-account-form__msg" role="status"></span>
				</form>
			</div>

			<div class="charity-account-card">
				<h2 class="charity-account-card__title charity-account-card__title--divided"><?php charity_account_title_icon( $settings, 'address_info' ); ?><?php echo esc_html( charity_account_setting( $settings, 'address_info_title', __( 'Address Information', 'charity' ) ) ); ?></h2>
				<form class="charity-account-form" data-charity-account-form="address">
					<div class="charity-account-form__fields">
						<div class="charity-account-field">
							<label><?php esc_html_e( 'Street Address', 'charity' ); ?></label>
							<input type="text" name="address" placeholder="<?php esc_attr_e( 'Enter your street address', 'charity' ); ?>" value="<?php echo esc_attr( $address ); ?>" />
						</div>
						<div class="charity-account-field-row">
							<div class="charity-account-field">
								<label><?php esc_html_e( 'Country', 'charity' ); ?></label>
								<select name="country">
									<option value=""><?php esc_html_e( 'Select Country', 'charity' ); ?></option>
									<?php foreach ( $countries as $code => $label ) : ?>
										<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $country, $code ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="charity-account-field">
								<label><?php esc_html_e( 'City', 'charity' ); ?></label>
								<input type="text" name="city" placeholder="<?php esc_attr_e( 'Enter your city', 'charity' ); ?>" value="<?php echo esc_attr( $city ); ?>" />
							</div>
						</div>
						<div class="charity-account-field-row">
							<div class="charity-account-field">
								<label><?php esc_html_e( 'State/Region', 'charity' ); ?></label>
								<input type="text" name="state" placeholder="<?php esc_attr_e( 'Enter state or region', 'charity' ); ?>" value="<?php echo esc_attr( $state ); ?>" />
							</div>
							<div class="charity-account-field">
								<label><?php esc_html_e( 'Postal Code', 'charity' ); ?></label>
								<input type="text" name="postcode" placeholder="<?php esc_attr_e( 'Enter postal code', 'charity' ); ?>" value="<?php echo esc_attr( $postcode ); ?>" />
							</div>
						</div>
					</div>
					<button type="submit" class="charity-account-btn charity-account-btn--primary">
						<?php echo esc_html( charity_account_setting( $settings, 'save_changes_text', __( 'Save Changes', 'charity' ) ) ); ?>
					</button>
					<span class="charity-account-form__msg" role="status"></span>
				</form>
			</div>

		</div>

		<div class="charity-account-profile__side">
			<div class="charity-account-card charity-account-emergency-card">
				<div class="charity-account-card__header">
					<h2 class="charity-account-card__title"><?php charity_account_title_icon( $settings, 'emergency', 'lucide:phone' ); ?><?php echo esc_html( charity_account_setting( $settings, 'emergency_title', __( 'Emergency Contact', 'charity' ) ) ); ?></h2>
					<p class="charity-account-card__subtitle"><?php echo esc_html( charity_account_setting( $settings, 'emergency_subtitle', __( 'We\'re here to help you 24/7', 'charity' ) ) ); ?></p>
				</div>
				<hr class="charity-account-card__hr" />
				<form class="charity-account-form" data-charity-account-form="emergency">
					<div class="charity-account-form__fields">
						<div class="charity-account-info-row">
							<label><?php esc_html_e( 'Contact Name', 'charity' ); ?></label>
							<input type="text" name="name" value="<?php echo esc_attr( $em_name ); ?>" />
						</div>
						<div class="charity-account-info-row">
							<label><?php esc_html_e( 'Relationship', 'charity' ); ?></label>
							<input type="text" name="relationship" value="<?php echo esc_attr( $em_rel ); ?>" />
						</div>
						<div class="charity-account-info-row">
							<label><?php esc_html_e( 'Phone Number', 'charity' ); ?></label>
							<input type="text" name="phone" value="<?php echo esc_attr( $em_phone ); ?>" />
						</div>
					</div>
					<button type="submit" class="charity-account-btn charity-account-btn--primary charity-account-btn--full">
						<?php echo esc_html( charity_account_setting( $settings, 'update_info_text', __( 'Update Info', 'charity' ) ) ); ?>
					</button>
					<span class="charity-account-form__msg" role="status"></span>
				</form>
			</div>

			<?php charity_account_render_help_card( $settings ); ?>
		</div>
	</div>
	<?php
}

/* ==================================================================
 * Security Settings
 * ================================================================== */

function charity_account_render_security( $settings ) {
	$user_id = get_current_user_id();
	$log     = get_user_meta( $user_id, 'charity_login_log', true );
	if ( ! is_array( $log ) ) {
		$log = array();
	}

	$twofa_on  = (bool) get_user_meta( $user_id, 'charity_2fa_enabled', true );
	$alert_on  = (bool) get_user_meta( $user_id, 'charity_login_alert_enabled', true );
	?>
	<h1 class="charity-account-page__title"><?php echo esc_html( charity_account_setting( $settings, 'security_heading', __( 'Password & Security', 'charity' ) ) ); ?></h1>
	<p class="charity-account-page__subtitle"><?php echo esc_html( charity_account_setting( $settings, 'security_subheading', __( 'Keep your account safe and up to date.', 'charity' ) ) ); ?></p>

	<div class="charity-account-security__grid">
		<div class="charity-account-security__main">

			<div class="charity-account-card">
				<h2 class="charity-account-card__title charity-account-card__title--divided"><?php charity_account_title_icon( $settings, 'password' ); ?><?php echo esc_html( charity_account_setting( $settings, 'password_title', __( 'Change Password', 'charity' ) ) ); ?></h2>
				<form class="charity-account-form" data-charity-account-form="password">
					<div class="charity-account-form__fields">
						<div class="charity-account-field">
							<label><?php esc_html_e( 'Current Password', 'charity' ); ?></label>
							<div class="charity-account-password-input">
								<input type="password" name="current_password" autocomplete="current-password" />
								<?php charity_account_password_toggle(); ?>
							</div>
						</div>
						<div class="charity-account-field">
							<label><?php esc_html_e( 'New Password', 'charity' ); ?></label>
							<div class="charity-account-password-input">
								<input type="password" name="new_password" autocomplete="new-password" data-charity-password-strength />
								<?php charity_account_password_toggle(); ?>
							</div>
						</div>
						<div class="charity-account-password-strength" data-charity-strength-bar>
							<p class="charity-account-password-strength__label"><?php esc_html_e( 'Password Strength:', 'charity' ); ?> <span data-charity-strength-word></span></p>
							<div class="charity-account-password-strength__bar"><span></span></div>
						</div>
						<div class="charity-account-field">
							<label><?php esc_html_e( 'Confirm New Password', 'charity' ); ?></label>
							<div class="charity-account-password-input">
								<input type="password" name="confirm_password" autocomplete="new-password" />
								<?php charity_account_password_toggle(); ?>
							</div>
						</div>
					</div>
					<button type="submit" class="charity-account-btn charity-account-btn--primary">
						<?php echo esc_html( charity_account_setting( $settings, 'update_password_text', __( 'Update Password', 'charity' ) ) ); ?>
					</button>
					<span class="charity-account-form__msg" role="status"></span>
				</form>
			</div>

			<div class="charity-account-card">
				<h2 class="charity-account-card__title charity-account-card__title--divided"><?php charity_account_title_icon( $settings, 'twofa' ); ?><?php echo esc_html( charity_account_setting( $settings, 'twofa_title', __( 'Two-Factor Authentication', 'charity' ) ) ); ?></h2>
				<div class="charity-2fa" data-charity-2fa data-charity-2fa-enabled="<?php echo $twofa_on ? '1' : '0'; ?>">

					<div class="charity-2fa__off" <?php echo $twofa_on ? 'hidden' : ''; ?>>
						<p class="charity-account-note">
							<?php echo esc_html( charity_account_setting( $settings, 'twofa_off_note', __( 'Add an extra layer of security using an authenticator app like Google Authenticator or Authy.', 'charity' ) ) ); ?>
						</p>
						<button type="button" class="charity-account-btn charity-account-btn--primary" data-charity-2fa-start>
							<?php echo esc_html( charity_account_setting( $settings, 'twofa_enable_text', __( 'Enable Two-Factor Authentication', 'charity' ) ) ); ?>
						</button>
					</div>

					<div class="charity-2fa__setup" hidden>
						<p class="charity-account-note">
							<?php echo esc_html( charity_account_setting( $settings, 'twofa_setup_note', __( 'Scan or manually enter this key into your authenticator app:', 'charity' ) ) ); ?>
						</p>
						<div class="charity-2fa__qr" data-charity-2fa-qr></div>
						<div class="charity-2fa__secret-box">
							<code data-charity-2fa-secret></code>
							<button type="button" class="charity-account-btn charity-account-btn--outline" data-charity-2fa-copy-secret>
								<?php esc_html_e( 'Copy', 'charity' ); ?>
							</button>
						</div>
						<div class="charity-account-field">
							<label><?php esc_html_e( 'Enter the 6-digit code from your app', 'charity' ); ?></label>
							<input type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" data-charity-2fa-confirm-code placeholder="123456" />
						</div>

						<div class="charity-2fa__backup-codes">
							<p class="charity-account-note">
								<?php echo esc_html( charity_account_setting( $settings, 'twofa_backup_note', __( 'Save these backup codes — each one works once if you ever lose your device.', 'charity' ) ) ); ?>
							</p>
							<div class="charity-2fa__backup-codes-list" data-charity-2fa-backup-codes></div>
							<label class="charity-account-auth__remember">
								<input type="checkbox" data-charity-2fa-saved-codes />
								<?php esc_html_e( "I've saved these backup codes", 'charity' ); ?>
							</label>
						</div>

						<button type="button" class="charity-account-btn charity-account-btn--primary" data-charity-2fa-confirm disabled>
							<?php echo esc_html( charity_account_setting( $settings, 'twofa_confirm_text', __( 'Confirm & Enable', 'charity' ) ) ); ?>
						</button>
						<span class="charity-account-form__msg" data-charity-2fa-setup-msg role="status"></span>
					</div>

					<div class="charity-2fa__on" <?php echo $twofa_on ? '' : 'hidden'; ?>>
						<p class="charity-account-note">
							<?php echo esc_html( charity_account_setting( $settings, 'twofa_on_note', __( 'Two-factor authentication is currently ON for your account.', 'charity' ) ) ); ?>
						</p>
						<div class="charity-account-field">
							<label><?php esc_html_e( 'Enter your password to disable', 'charity' ); ?></label>
							<div class="charity-account-password-input">
								<input type="password" data-charity-2fa-disable-password />
								<?php charity_account_password_toggle(); ?>
							</div>
						</div>
						<button type="button" class="charity-account-btn charity-account-btn--outline" data-charity-2fa-disable>
							<?php echo esc_html( charity_account_setting( $settings, 'twofa_disable_text', __( 'Disable Two-Factor Authentication', 'charity' ) ) ); ?>
						</button>
						<span class="charity-account-form__msg" data-charity-2fa-disable-msg role="status"></span>
					</div>

				</div>
			</div>

			<div class="charity-account-card">
				<h2 class="charity-account-card__title charity-account-card__title--divided"><?php charity_account_title_icon( $settings, 'login_activity' ); ?><?php echo esc_html( charity_account_setting( $settings, 'login_activity_title', __( 'Login Activity', 'charity' ) ) ); ?></h2>
				<div class="charity-account-toggle-row">
					<div class="charity-account-toggle-row__text">
						<span class="charity-account-toggle-row__title"><?php echo esc_html( charity_account_setting( $settings, 'login_alert_title', __( 'Get login alert', 'charity' ) ) ); ?></span>
						<span class="charity-account-toggle-row__subtitle"><?php echo esc_html( charity_account_setting( $settings, 'login_alert_subtitle', __( 'Get alert when you login.', 'charity' ) ) ); ?></span>
					</div>
					<label class="charity-account-switch">
						<input type="checkbox" data-charity-toggle="charity_login_alert_enabled" <?php checked( $alert_on ); ?> />
						<span></span>
					</label>
				</div>
			</div>

		</div>

		<div class="charity-account-security__side">
			<?php charity_account_render_help_card( $settings ); ?>

			<div class="charity-account-card">
				<div class="charity-account-card__header">
					<h2 class="charity-account-card__title"><?php charity_account_title_icon( $settings, 'recent_activity', 'fluent:shifts-activity-20-filled' ); ?><?php echo esc_html( charity_account_setting( $settings, 'recent_activity_title', __( 'Recent login activity', 'charity' ) ) ); ?></h2>
					<p class="charity-account-card__subtitle"><?php echo esc_html( charity_account_setting( $settings, 'recent_activity_subtitle', __( 'We\'re here to help you 24/7', 'charity' ) ) ); ?></p>
				</div>
				<hr class="charity-account-card__hr" />
				<?php if ( $log ) : ?>
					<div class="charity-account-login-list">
						<?php foreach ( $log as $entry ) :
							$ua = charity_account_parse_ua( isset( $entry['ua'] ) ? $entry['ua'] : '' );
							?>
							<div class="charity-account-login-row">
								<iconify-icon icon="<?php echo esc_attr( charity_account_browser_icon( $ua['browser'] ) ); ?>"></iconify-icon>
								<div class="charity-account-login-row__body">
									<span class="charity-account-login-row__device"><?php printf( esc_html__( '%1$s on %2$s', 'charity' ), esc_html( $ua['browser'] ), esc_html( $ua['os'] ) ); ?></span>
									<span class="charity-account-login-row__time"><?php echo esc_html( human_time_diff( (int) $entry['time'] ) . ' ' . __( 'ago', 'charity' ) ); ?></span>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<p class="charity-account-empty"><?php esc_html_e( 'No recent login activity recorded yet.', 'charity' ); ?></p>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
}

/* ==================================================================
 * My Donations — read-only lifetime giving history for the logged-in
 * account, sourced from the same rows the Donations admin page uses
 * (inc/donations-admin.php), filtered to this user via
 * charity_donations_get_rows_for_user().
 * ================================================================== */

function charity_account_render_donations( $settings ) {
	$user_id  = get_current_user_id();
	$customer = class_exists( 'WC_Customer' ) ? new WC_Customer( $user_id ) : null;
	$email    = $customer ? $customer->get_billing_email() : '';
	if ( ! $email ) {
		$current_user = wp_get_current_user();
		$email        = $current_user ? $current_user->user_email : '';
	}

	$rows = function_exists( 'charity_donations_get_rows_for_user' ) ? charity_donations_get_rows_for_user( $user_id, $email ) : array();

	$total = 0;
	foreach ( $rows as $row ) {
		$total += $row['amount'];
	}

	$has_volunteer_app = function_exists( 'charity_volunteer_get_for_user' ) && charity_volunteer_get_for_user( $user_id, $email );
	?>
	<h1 class="charity-account-page__title"><?php echo esc_html( charity_account_setting( $settings, 'donations_heading', __( 'My Donations', 'charity' ) ) ); ?></h1>
	<p class="charity-account-page__subtitle"><?php echo esc_html( charity_account_setting( $settings, 'donations_subheading', __( "A record of every gift you've made — thank you for your generosity.", 'charity' ) ) ); ?></p>

	<div class="charity-account-card">
		<h2 class="charity-account-card__title charity-account-card__title--divided"><?php charity_account_title_icon( $settings, 'donations_summary', 'mingcute:heart-line' ); ?><?php echo esc_html( charity_account_setting( $settings, 'donations_summary_title', __( 'Lifetime Giving', 'charity' ) ) ); ?></h2>

		<div class="charity-account-donation-stats">
			<div class="charity-account-donation-stat">
				<span class="charity-account-donation-stat__value"><?php echo wp_kses_post( wc_price( $total ) ); ?></span>
				<span class="charity-account-donation-stat__label"><?php esc_html_e( 'Total Donated', 'charity' ); ?></span>
			</div>
			<div class="charity-account-donation-stat">
				<span class="charity-account-donation-stat__value"><?php echo esc_html( count( $rows ) ); ?></span>
				<span class="charity-account-donation-stat__label"><?php esc_html_e( 'Donations Made', 'charity' ); ?></span>
			</div>
		</div>

		<?php if ( $rows ) : ?>
			<div class="charity-account-donation-list">
				<?php foreach ( $rows as $row ) :
					$permalink = $row['campaign_id'] ? get_permalink( $row['campaign_id'] ) : '';
					?>
					<div class="charity-account-donation-row">
						<div class="charity-account-donation-row__thumb">
							<?php if ( $row['campaign_image'] ) : ?>
								<?php echo wp_kses_post( $row['campaign_image'] ); ?>
							<?php else : ?>
								<iconify-icon icon="mingcute:heart-line"></iconify-icon>
							<?php endif; ?>
						</div>
						<div class="charity-account-donation-row__body">
							<span class="charity-account-donation-row__title">
								<?php if ( $permalink ) : ?>
									<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $row['campaign_title'] ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $row['campaign_title'] ); ?>
								<?php endif; ?>
							</span>
							<span class="charity-account-donation-row__meta"><?php echo esc_html( $row['order_date'] . ' · #' . $row['order_number'] ); ?></span>
						</div>
						<div class="charity-account-donation-row__end">
							<span class="charity-account-donation-row__amount"><?php echo wp_kses_post( wc_price( $row['amount'] ) ); ?></span>
							<span class="charity-account-status-badge charity-account-status-badge--<?php echo esc_attr( $row['order_status'] ); ?>"><?php echo esc_html( $row['status_label'] ); ?></span>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<p class="charity-account-empty"><?php esc_html_e( "You haven't made a donation yet — when you do, it'll show up here.", 'charity' ); ?></p>
		<?php endif; ?>
	</div>

	<?php if ( ! $has_volunteer_app ) : ?>
		<div class="charity-account-card charity-account-cross-prompt">
			<iconify-icon icon="mingcute:hand-heart-line"></iconify-icon>
			<div class="charity-account-cross-prompt__body">
				<h3><?php echo esc_html( charity_account_setting( $settings, 'donations_volunteer_prompt_title', __( 'Interested in volunteering too?', 'charity' ) ) ); ?></h3>
				<p><?php echo esc_html( charity_account_setting( $settings, 'donations_volunteer_prompt_text', __( 'Give your time as well as your generosity — join our volunteer team.', 'charity' ) ) ); ?></p>
			</div>
			<a class="charity-account-btn charity-account-btn--outline" href="<?php echo esc_url( function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'my-volunteering' ) : '#' ); ?>"><?php esc_html_e( 'Become a Volunteer', 'charity' ); ?></a>
		</div>
	<?php endif; ?>
	<?php
}

/* ==================================================================
 * My Volunteering — shows the logged-in account's own volunteer
 * application status if one exists (charity_volunteer_get_for_user()),
 * otherwise a "Become a Volunteer" mini-form that AJAX-submits into a
 * new application via charity_account_ajax_apply_volunteer()
 * (inc/my-account.php) — the same entry point the registration-time
 * checkbox uses, just reachable later for an existing account.
 * ================================================================== */

function charity_account_render_volunteering( $settings ) {
	$user_id      = get_current_user_id();
	$current_user = wp_get_current_user();
	$customer     = class_exists( 'WC_Customer' ) ? new WC_Customer( $user_id ) : null;
	$email        = ( $customer && $customer->get_billing_email() ) ? $customer->get_billing_email() : ( $current_user ? $current_user->user_email : '' );

	$app_id = function_exists( 'charity_volunteer_get_for_user' ) ? charity_volunteer_get_for_user( $user_id, $email ) : 0;

	$has_donations = function_exists( 'charity_donations_get_rows_for_user' ) && charity_donations_get_rows_for_user( $user_id, $email );
	?>
	<h1 class="charity-account-page__title"><?php echo esc_html( charity_account_setting( $settings, 'volunteering_heading', __( 'My Volunteering', 'charity' ) ) ); ?></h1>
	<p class="charity-account-page__subtitle"><?php echo esc_html( charity_account_setting( $settings, 'volunteering_subheading', __( 'Track your application and see where you can help next.', 'charity' ) ) ); ?></p>

	<div class="charity-account-card">
		<?php if ( $app_id && function_exists( 'charity_volunteer_get_status' ) ) :
			$status   = charity_volunteer_get_status( $app_id );
			$team     = charity_volunteer_get_team( $app_id );
			$hours    = charity_volunteer_get_hours( $app_id );
			$message  = charity_volunteer_get_message( $app_id );
			$event_id = charity_volunteer_get_event_id( $app_id );
			?>
			<div class="charity-account-card__header charity-account-card__header--split">
				<h2 class="charity-account-card__title"><?php charity_account_title_icon( $settings, 'volunteering_status', 'mingcute:hand-heart-line' ); ?><?php echo esc_html( charity_account_setting( $settings, 'volunteering_status_title', __( 'Application Status', 'charity' ) ) ); ?></h2>
				<span class="charity-account-status-badge charity-account-status-badge--<?php echo esc_attr( $status ); ?>"><?php echo esc_html( charity_volunteer_status_label( $status ) ); ?></span>
			</div>
			<hr class="charity-account-card__hr" />
			<div class="charity-account-volunteer-detail">
				<div class="charity-account-info-row">
					<label><?php esc_html_e( 'Applied On', 'charity' ); ?></label>
					<span><?php echo esc_html( get_the_date( 'M j, Y', $app_id ) ); ?></span>
				</div>
				<?php if ( $team ) : ?>
					<div class="charity-account-info-row">
						<label><?php esc_html_e( 'Team', 'charity' ); ?></label>
						<span><?php echo esc_html( $team ); ?></span>
					</div>
				<?php endif; ?>
				<?php if ( $event_id ) : ?>
					<div class="charity-account-info-row">
						<label><?php esc_html_e( 'Event', 'charity' ); ?></label>
						<span><a href="<?php echo esc_url( get_permalink( $event_id ) ); ?>"><?php echo esc_html( get_the_title( $event_id ) ); ?></a></span>
					</div>
				<?php endif; ?>
				<div class="charity-account-info-row">
					<label><?php esc_html_e( 'Hours Logged', 'charity' ); ?></label>
					<span><?php echo esc_html( $hours ); ?></span>
				</div>
			</div>
			<?php if ( $message ) : ?>
				<p class="charity-account-note"><?php echo esc_html( $message ); ?></p>
			<?php endif; ?>
		<?php else : ?>
			<div class="charity-account-card__header">
				<h2 class="charity-account-card__title"><?php charity_account_title_icon( $settings, 'volunteering_apply', 'mingcute:hand-heart-line' ); ?><?php echo esc_html( charity_account_setting( $settings, 'volunteering_apply_title', __( 'Become a Volunteer', 'charity' ) ) ); ?></h2>
				<p class="charity-account-card__subtitle"><?php echo esc_html( charity_account_setting( $settings, 'volunteering_apply_subtitle', __( "Tell us how you'd like to help — we'll be in touch.", 'charity' ) ) ); ?></p>
			</div>
			<hr class="charity-account-card__hr" />
			<form class="charity-account-form" data-charity-account-form="apply-volunteer">
				<div class="charity-account-form__fields">
					<?php $teams = function_exists( 'charity_volunteer_get_all_teams' ) ? charity_volunteer_get_all_teams() : array(); ?>
					<?php if ( ! empty( $teams ) ) : ?>
						<div class="charity-account-field">
							<label><?php esc_html_e( 'Team', 'charity' ); ?></label>
							<select name="team">
								<option value=""><?php esc_html_e( '— Select a team —', 'charity' ); ?></option>
								<?php foreach ( $teams as $term ) : ?>
									<option value="<?php echo esc_attr( $term->term_id ); ?>"><?php echo esc_html( $term->name ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					<?php endif; ?>
					<div class="charity-account-field">
						<label><?php esc_html_e( 'Availability / Message', 'charity' ); ?></label>
						<textarea name="message" rows="3"></textarea>
					</div>
				</div>
				<button type="submit" class="charity-account-btn charity-account-btn--primary">
					<?php echo esc_html( charity_account_setting( $settings, 'volunteering_apply_submit_text', __( 'Submit Application', 'charity' ) ) ); ?>
				</button>
				<span class="charity-account-form__msg" role="status"></span>
			</form>
		<?php endif; ?>
	</div>

	<?php if ( ! $has_donations ) :
		$campaigns_link = get_post_type_archive_link( 'charity_campaign' );
		?>
		<div class="charity-account-card charity-account-cross-prompt">
			<iconify-icon icon="mingcute:heart-line"></iconify-icon>
			<div class="charity-account-cross-prompt__body">
				<h3><?php echo esc_html( charity_account_setting( $settings, 'volunteering_donate_prompt_title', __( 'Want to support with a donation?', 'charity' ) ) ); ?></h3>
				<p><?php echo esc_html( charity_account_setting( $settings, 'volunteering_donate_prompt_text', __( 'Every gift, big or small, helps us do more.', 'charity' ) ) ); ?></p>
			</div>
			<a class="charity-account-btn charity-account-btn--outline" href="<?php echo esc_url( $campaigns_link ? $campaigns_link : home_url( '/' ) ); ?>"><?php esc_html_e( 'Explore Campaigns', 'charity' ); ?></a>
		</div>
	<?php endif; ?>
	<?php
}

/* ==================================================================
 * Account Auth — logged-out login / register / forgot-password card.
 * Markup only; all processing is WooCommerce's own native
 * WC_Form_Handler (hooked on wp_loaded, fires regardless of template —
 * see inc/my-account.php for the confirm-password/terms-agreement
 * validation and the name-split-into-billing-fields hook layered on
 * top of it). The register form's "username" field is a hidden input
 * auto-filled by JS from the email + a random suffix right before
 * submit — see the register-form handler in assets/js/my-account.js —
 * since the design only shows Name/Email, not a separate username.
 * ================================================================== */

function charity_account_auth_submit_icon() {
	?>
	<span class="charity-account-auth__submit-icon">
		<svg viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M0.749809 12.6465L12.0635 1.3328C11.7719 1.04134 11.3799 0.874273 10.9734 0.868295L2.74689 0.749939M12.6464 10.6494L12.528 2.42288C12.5217 2.0166 12.3543 1.6248 12.0628 1.33352" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
	</span>
	<?php
}

function charity_account_render_auth( $settings ) {
	$redirect = wc_get_page_permalink( 'myaccount' );

	$pending_2fa_token = isset( $GLOBALS['charity_2fa_pending_token'] ) ? $GLOBALS['charity_2fa_pending_token'] : '';

	$active_panel = 'login';
	if ( $pending_2fa_token ) {
		$active_panel = 'verify-2fa';
	} elseif ( isset( $_GET['reset-link-sent'] ) ) {
		$active_panel = 'forgot-password';
	} elseif ( isset( $_POST['register'] ) ) {
		$active_panel = 'register';
	} elseif ( isset( $_POST['wc_reset_password'] ) ) {
		$active_panel = 'forgot-password';
	}

	// wc_get_notices()/wc_clear_notices() need WC()->session, which is only
	// initialized on a real front-end request — Elementor's editor loads
	// this widget's render() through wp-admin (admin_action_elementor) to
	// let the admin preview/style it, and WC()->session is null there.
	$has_wc_session = function_exists( 'WC' ) && WC() instanceof WooCommerce && WC()->session;

	$errors    = $has_wc_session && function_exists( 'wc_get_notices' ) ? wc_get_notices( 'error' ) : array();
	$successes = $has_wc_session && function_exists( 'wc_get_notices' ) ? wc_get_notices( 'success' ) : array();
	if ( $has_wc_session && function_exists( 'wc_clear_notices' ) ) {
		wc_clear_notices();
	}

	$terms_page_id = function_exists( 'wc_terms_and_conditions_page_id' ) ? wc_terms_and_conditions_page_id() : 0;
	$terms_url     = $terms_page_id ? get_permalink( $terms_page_id ) : '';
	?>
	<div class="charity-account-auth" data-charity-auth-active="<?php echo esc_attr( $active_panel ); ?>">
		<div class="charity-account-card charity-account-auth__card">

			<?php foreach ( $errors as $notice ) : ?>
				<div class="charity-account-auth__notice charity-account-auth__notice--error"><?php echo wp_kses_post( is_array( $notice ) ? $notice['notice'] : $notice ); ?></div>
			<?php endforeach; ?>
			<?php foreach ( $successes as $notice ) : ?>
				<div class="charity-account-auth__notice charity-account-auth__notice--success"><?php echo wp_kses_post( is_array( $notice ) ? $notice['notice'] : $notice ); ?></div>
			<?php endforeach; ?>

			<!-- Login panel -->
			<div class="charity-account-auth__panel" data-charity-auth-panel="login" <?php echo 'login' !== $active_panel ? 'hidden' : ''; ?>>
				<h2 class="charity-account-card__title charity-account-auth__heading"><?php echo esc_html( charity_account_setting( $settings, 'login_heading', __( 'Welcome Back!', 'charity' ) ) ); ?></h2>
				<p class="charity-account-auth__subheading"><?php echo esc_html( charity_account_setting( $settings, 'login_subheading', __( 'Login your account to get your access.', 'charity' ) ) ); ?></p>
				<form method="post" class="charity-account-form charity-account-auth__form">
					<div class="charity-account-field">
						<label><?php esc_html_e( 'Email / Username', 'charity' ); ?></label>
						<input type="text" name="username" placeholder="<?php esc_attr_e( 'Enter your email or username*', 'charity' ); ?>" required />
					</div>
					<div class="charity-account-field">
						<label><?php esc_html_e( 'Password', 'charity' ); ?></label>
						<div class="charity-account-password-input">
							<input type="password" name="password" placeholder="********" required />
							<?php charity_account_password_toggle(); ?>
						</div>
					</div>
					<div class="charity-account-auth__row">
						<label class="charity-account-auth__remember">
							<input type="checkbox" name="rememberme" value="forever" />
							<?php echo esc_html( charity_account_setting( $settings, 'remember_text', __( 'Save Login', 'charity' ) ) ); ?>
						</label>
						<button type="button" class="charity-account-auth__forgot" data-charity-auth-switch="forgot-password">
							<?php echo esc_html( charity_account_setting( $settings, 'forgot_password_text', __( 'Forgot password?', 'charity' ) ) ); ?>
						</button>
					</div>
					<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
					<input type="hidden" name="redirect" value="<?php echo esc_url( $redirect ); ?>" />
					<button type="submit" name="login" value="Log in" class="charity-account-btn charity-account-btn--primary charity-account-auth__submit">
						<span class="charity-account-auth__submit-text"><?php echo esc_html( charity_account_setting( $settings, 'login_button_text', __( 'Log in', 'charity' ) ) ); ?></span>
						<?php charity_account_auth_submit_icon(); ?>
					</button>
				</form>

				<?php if ( ! function_exists( 'charity_google_show_button' ) || charity_google_show_button() ) : ?>
					<?php charity_account_render_auth_divider( $settings ); ?>
					<?php charity_account_render_auth_google( $settings ); ?>
				<?php endif; ?>

				<p class="charity-account-auth__switch">
					<?php echo esc_html( charity_account_setting( $settings, 'switch_to_register_text', __( 'Don\'t have an account?', 'charity' ) ) ); ?>
					<button type="button" data-charity-auth-switch="register"><?php echo esc_html( charity_account_setting( $settings, 'switch_to_register_link', __( 'Sign Up', 'charity' ) ) ); ?></button>
				</p>
			</div>

			<!-- Register panel -->
			<div class="charity-account-auth__panel" data-charity-auth-panel="register" <?php echo 'register' !== $active_panel ? 'hidden' : ''; ?>>
				<h2 class="charity-account-card__title charity-account-auth__heading"><?php echo esc_html( charity_account_setting( $settings, 'register_heading', __( 'Create Account!', 'charity' ) ) ); ?></h2>
				<p class="charity-account-auth__subheading"><?php echo esc_html( charity_account_setting( $settings, 'register_subheading', __( 'Sign up to start planning your next adventure.', 'charity' ) ) ); ?></p>
				<form method="post" class="charity-account-form charity-account-auth__form" data-charity-register-form>
					<div class="charity-account-auth__row-2">
						<div class="charity-account-field">
							<label><?php esc_html_e( 'Name', 'charity' ); ?></label>
							<input type="text" name="name" placeholder="<?php esc_attr_e( 'Enter your full name*', 'charity' ); ?>" required />
						</div>
						<div class="charity-account-field">
							<label><?php esc_html_e( 'Email', 'charity' ); ?></label>
							<input type="email" name="email" placeholder="<?php esc_attr_e( 'Enter your mail*', 'charity' ); ?>" required />
						</div>
					</div>
					<div class="charity-account-auth__row-2">
						<div class="charity-account-field">
							<label><?php esc_html_e( 'Password', 'charity' ); ?></label>
							<div class="charity-account-password-input">
								<input type="password" name="password" placeholder="<?php esc_attr_e( 'Create a password*', 'charity' ); ?>" minlength="8" required data-charity-password-strength />
								<?php charity_account_password_toggle(); ?>
							</div>
						</div>
						<div class="charity-account-field">
							<label><?php esc_html_e( 'Confirm Password', 'charity' ); ?></label>
							<div class="charity-account-password-input">
								<input type="password" name="password_confirm" placeholder="<?php esc_attr_e( 'Confirm your password*', 'charity' ); ?>" minlength="8" required />
								<?php charity_account_password_toggle(); ?>
							</div>
						</div>
					</div>
					<div class="charity-account-password-strength" data-charity-strength-bar>
						<p class="charity-account-password-strength__label"><?php esc_html_e( 'Password Strength:', 'charity' ); ?> <span data-charity-strength-word></span></p>
						<div class="charity-account-password-strength__bar"><span></span></div>
					</div>

					<div class="charity-account-auth__interest" data-charity-interest-group>
						<p class="charity-account-auth__interest-label"><?php echo esc_html( charity_account_setting( $settings, 'interest_heading', __( 'What brings you here? (optional)', 'charity' ) ) ); ?></p>
						<label class="charity-account-auth__checkbox">
							<input type="checkbox" name="interest_volunteer" value="1" data-charity-interest-volunteer />
							<span><?php echo esc_html( charity_account_setting( $settings, 'interest_volunteer_text', __( 'I want to volunteer', 'charity' ) ) ); ?></span>
						</label>
						<label class="charity-account-auth__checkbox">
							<input type="checkbox" name="interest_donate" value="1" />
							<span><?php echo esc_html( charity_account_setting( $settings, 'interest_donate_text', __( 'I want to donate', 'charity' ) ) ); ?></span>
						</label>

						<div class="charity-account-auth__interest-fields" data-charity-interest-volunteer-fields hidden>
							<?php $teams = function_exists( 'charity_volunteer_get_all_teams' ) ? charity_volunteer_get_all_teams() : array(); ?>
							<?php if ( ! empty( $teams ) ) : ?>
								<div class="charity-account-field">
									<label><?php esc_html_e( 'Team', 'charity' ); ?></label>
									<select name="interest_volunteer_team">
										<option value=""><?php esc_html_e( '— Select a team —', 'charity' ); ?></option>
										<?php foreach ( $teams as $term ) : ?>
											<option value="<?php echo esc_attr( $term->term_id ); ?>"><?php echo esc_html( $term->name ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
							<?php endif; ?>
							<div class="charity-account-field">
								<label><?php esc_html_e( 'Availability / Message', 'charity' ); ?></label>
								<textarea name="interest_volunteer_message" rows="2"></textarea>
							</div>
						</div>
					</div>

					<label class="charity-account-auth__terms">
						<input type="checkbox" name="terms" value="1" required />
						<span>
							<?php echo esc_html( charity_account_setting( $settings, 'terms_text', __( 'I agree to the', 'charity' ) ) ); ?>
							<?php if ( $terms_url ) : ?>
								<a href="<?php echo esc_url( $terms_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Terms & Conditions', 'charity' ); ?></a>
							<?php else : ?>
								<?php esc_html_e( 'Terms & Conditions', 'charity' ); ?>
							<?php endif; ?>
						</span>
					</label>
					<input type="hidden" name="username" data-charity-auth-username />
					<?php wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' ); ?>
					<input type="hidden" name="redirect" value="<?php echo esc_url( $redirect ); ?>" />
					<button type="submit" name="register" value="Register" class="charity-account-btn charity-account-btn--primary charity-account-auth__submit">
						<span class="charity-account-auth__submit-text"><?php echo esc_html( charity_account_setting( $settings, 'register_button_text', __( 'Sign up', 'charity' ) ) ); ?></span>
						<?php charity_account_auth_submit_icon(); ?>
					</button>
				</form>

				<?php if ( ! function_exists( 'charity_google_show_button' ) || charity_google_show_button() ) : ?>
					<?php charity_account_render_auth_divider( $settings ); ?>
					<?php charity_account_render_auth_google( $settings ); ?>
				<?php endif; ?>

				<p class="charity-account-auth__switch">
					<?php echo esc_html( charity_account_setting( $settings, 'switch_to_login_text', __( 'Already have an account?', 'charity' ) ) ); ?>
					<button type="button" data-charity-auth-switch="login"><?php echo esc_html( charity_account_setting( $settings, 'switch_to_login_link', __( 'Log In', 'charity' ) ) ); ?></button>
				</p>
			</div>

			<!-- Forgot password panel -->
			<div class="charity-account-auth__panel" data-charity-auth-panel="forgot-password" <?php echo 'forgot-password' !== $active_panel ? 'hidden' : ''; ?>>
				<h2 class="charity-account-card__title charity-account-auth__heading"><?php echo esc_html( charity_account_setting( $settings, 'forgot_heading', __( 'Reset Password', 'charity' ) ) ); ?></h2>

				<?php if ( isset( $_GET['reset-link-sent'] ) ) : ?>
					<p class="charity-account-auth__notice charity-account-auth__notice--success">
						<?php esc_html_e( 'A password reset link has been sent to your email address.', 'charity' ); ?>
					</p>
				<?php else : ?>
					<form method="post" class="charity-account-form charity-account-auth__form">
						<div class="charity-account-field">
							<label><?php esc_html_e( 'Username or Email', 'charity' ); ?></label>
							<input type="text" name="user_login" required />
						</div>
						<input type="hidden" name="wc_reset_password" value="true" />
						<?php wp_nonce_field( 'lost_password', 'woocommerce-lost-password-nonce' ); ?>
						<button type="submit" class="charity-account-btn charity-account-btn--primary charity-account-auth__submit">
							<span class="charity-account-auth__submit-text"><?php echo esc_html( charity_account_setting( $settings, 'forgot_button_text', __( 'Send Reset Link', 'charity' ) ) ); ?></span>
							<?php charity_account_auth_submit_icon(); ?>
						</button>
					</form>
				<?php endif; ?>

				<p class="charity-account-auth__switch">
					<?php echo esc_html( charity_account_setting( $settings, 'back_to_login_text', __( 'Remembered your password?', 'charity' ) ) ); ?>
					<button type="button" data-charity-auth-switch="login"><?php echo esc_html( charity_account_setting( $settings, 'back_to_login_link', __( 'Log In', 'charity' ) ) ); ?></button>
				</p>
			</div>

			<!-- 2FA verification panel — shown only right after a password-correct
			     login on an account with 2FA enabled (see charity_2fa_intercept_login()
			     in inc/two-factor-auth.php, which sets $pending_2fa_token). -->
			<div class="charity-account-auth__panel" data-charity-auth-panel="verify-2fa" <?php echo 'verify-2fa' !== $active_panel ? 'hidden' : ''; ?>>
				<h2 class="charity-account-card__title charity-account-auth__heading"><?php echo esc_html( charity_account_setting( $settings, 'twofa_verify_heading', __( 'Two-Factor Verification', 'charity' ) ) ); ?></h2>
				<p class="charity-account-note"><?php echo esc_html( charity_account_setting( $settings, 'twofa_verify_note', __( 'Enter the 6-digit code from your authenticator app, or one of your backup codes.', 'charity' ) ) ); ?></p>
				<div class="charity-account-form" data-charity-2fa-verify-form>
					<div class="charity-account-field">
						<label><?php esc_html_e( 'Verification Code', 'charity' ); ?></label>
						<input type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="8" data-charity-2fa-verify-code placeholder="123456" autofocus />
					</div>
					<input type="hidden" data-charity-2fa-verify-token value="<?php echo esc_attr( $pending_2fa_token ); ?>" />
					<button type="button" class="charity-account-btn charity-account-btn--primary charity-account-auth__submit" data-charity-2fa-verify-submit>
						<span class="charity-account-auth__submit-text"><?php echo esc_html( charity_account_setting( $settings, 'twofa_verify_button_text', __( 'Verify & Continue', 'charity' ) ) ); ?></span>
						<?php charity_account_auth_submit_icon(); ?>
					</button>
					<span class="charity-account-form__msg" data-charity-2fa-verify-msg role="status"></span>
				</div>
			</div>

		</div>
	</div>
	<?php
}

function charity_account_render_auth_divider( $settings ) {
	?>
	<div class="charity-account-auth__divider"><span><?php echo esc_html( charity_account_setting( $settings, 'divider_text', __( 'Or', 'charity' ) ) ); ?></span></div>
	<?php
}

/**
 * "Continue with Google" — UI only for now. Real Google Sign-In needs a
 * Google Cloud OAuth app (Client ID/Secret, authorized redirect URI) that
 * only the site owner can provision, plus either a social-login plugin or
 * a custom OAuth callback — neither exists on this site yet, so the
 * button is present but inert until that's set up.
 */
function charity_account_render_auth_google( $settings ) {
	$button_text = charity_account_setting( $settings, 'google_button_text', __( 'Continue with Google', 'charity' ) );
	$configured  = function_exists( 'charity_google_is_configured' ) && charity_google_is_configured();

	if ( $configured ) :
		?>
		<a href="<?php echo esc_url( charity_google_auth_url() ); ?>" class="charity-account-btn charity-account-btn--outline charity-account-auth__google">
			<iconify-icon icon="flat-color-icons:google"></iconify-icon>
			<?php echo esc_html( $button_text ); ?>
		</a>
		<?php
	else :
		?>
		<button type="button" class="charity-account-btn charity-account-btn--outline charity-account-auth__google" disabled title="<?php esc_attr_e( 'Coming soon', 'charity' ); ?>">
			<iconify-icon icon="flat-color-icons:google"></iconify-icon>
			<?php echo esc_html( $button_text ); ?>
		</button>
		<?php
	endif;
}

