<?php
/**
 * Checkout — rendering engine
 *
 * Builds the checkout page ourselves instead of using the
 * `[woocommerce_checkout]` shortcode, the same technique real Elementor
 * addons (e.g. HappyAddons, RoyalAddons, XPro) use for a "free" custom
 * checkout widget: open ONE native `<form class="checkout woocommerce-checkout">`
 * and lay WooCommerce's own pieces into our layout by calling its real
 * template functions/hooks directly —
 *   - WC()->checkout()->get_checkout_fields() + woocommerce_form_field()
 *     for customer fields (so field requirements/validation/i18n/3rd-party
 *     field extensions all stay exactly what WooCommerce says they are)
 *   - woocommerce_checkout_payment() for the gateway list, saved methods,
 *     terms checkbox, and Place Order button (100% native — this file
 *     never touches payment data or order creation)
 *   - do_action('woocommerce_before/after_checkout_form', ...) so any
 *     other plugin hooked into the normal checkout still fires
 * Nothing here re-implements validation, payment, or order creation —
 * WooCommerce's own `process_checkout` AJAX handler (bound to this same
 * `form.checkout` by wc-checkout.js) still owns all of that.
 *
 * Our own order summary (cart item name+image+qty+pricing) is
 * registered as a WooCommerce fragment (`woocommerce_update_order_review_fragments`),
 * so it live-refreshes through WooCommerce's OWN `update_checkout` AJAX
 * whenever a field, coupon, or shipping method changes — no parallel
 * update system.
 *
 * @package Charity
 */

if (!defined('ABSPATH'))
	exit;

/** Whether WooCommerce's cart/checkout objects exist this request. */
function charity_checkout_available()
{
	return function_exists('WC') && WC()->cart instanceof WC_Cart && function_exists('wc_get_checkout_url');
}

/**
 * WooCommerce redirects an empty-cart visit to the Checkout page straight
 * to the Cart page (see wc_template_redirect() in WC core) — that runs on
 * `template_redirect`, well before our own template_include swap even
 * gets a chance to run, so a visitor never sees this widget's own empty-
 * cart message (see charity_checkout_render_empty()) at all. Disable that
 * redirect, but only when a Theme Builder Checkout template actually
 * exists to show something in its place — otherwise leave WooCommerce's
 * default behavior alone.
 */
function charity_checkout_maybe_disable_empty_cart_redirect( $redirect ) {
	if ( function_exists( 'charity_tb_locate_multi' ) && charity_tb_locate_multi( array( 'checkout', 'custom' ) ) ) {
		return false;
	}
	return $redirect;
}
add_filter( 'woocommerce_checkout_redirect_empty_cart', 'charity_checkout_maybe_disable_empty_cart_redirect' );

/**
 * Which state the checkout page is in for this request — WooCommerce
 * routes the thank-you page and the "pay for order" page through the
 * same page as the checkout form, and each needs different output.
 *
 * @return string One of: order-received | order-pay | empty | checkout.
 */
function charity_checkout_state()
{
	if (function_exists('is_wc_endpoint_url')) {
		if (is_wc_endpoint_url('order-received')) {
			return 'order-received';
		}
		if (is_wc_endpoint_url('order-pay')) {
			return 'order-pay';
		}
	}

	if (!charity_checkout_available() || WC()->cart->is_empty()) {
		return 'empty';
	}

	return 'checkout';
}

/** A widget setting with a fallback, sanitized as text. */
function charity_checkout_setting($settings, $key, $fallback = '')
{
	$value = isset($settings[$key]) ? sanitize_text_field((string) $settings[$key]) : '';
	return ('' !== $value) ? $value : $fallback;
}

/* ──────────────────────────────────────────────────────────────
 * Settings <-> WooCommerce session
 * The billing-fields filter and the AJAX fragment callback both run
 * outside the Elementor widget's own PHP scope (a fresh AJAX request
 * has no widget instance) — stash the display-only settings the render
 * pass needs in the WC session, same trick WooCommerce itself uses for
 * per-session display state.
 * ────────────────────────────────────────────────────────────── */

function charity_checkout_store_settings($settings)
{
	if (!function_exists('WC') || !WC()->session) {
		return;
	}
	$keys = array(
		'show_gender_field',
		'hide_company',
		'hide_address_2',
		'hide_phone',
		'show_login',
		'show_account',
		'show_order_notes',
		'show_coupon',
		'summary_title',
		'pricing_title',
		'date_label',
		'subtotal_label',
		'discount_label',
		'total_label',
		'coupon_placeholder',
		'coupon_button_text',
	);
	$stored = array();
	foreach ($keys as $key) {
		if (isset($settings[$key])) {
			$stored[$key] = is_scalar($settings[$key]) ? sanitize_text_field((string) $settings[$key]) : '';
		}
	}
	WC()->session->set('charity_checkout_settings', $stored);
}

function charity_checkout_get_stored_settings()
{
	if (!function_exists('WC') || !WC()->session) {
		return array();
	}
	$stored = WC()->session->get('charity_checkout_settings');
	return is_array($stored) ? $stored : array();
}

/* ──────────────────────────────────────────────────────────────
 * Gender — a real, natively-registered billing field (not a hardcoded
 * input), added the same way any WooCommerce extension adds one: the
 * woocommerce_billing_fields filter. Only appears when the widget's
 * "Show Gender Field" toggle is on (read from session — see above), and
 * its value is saved onto the order the native way.
 * ────────────────────────────────────────────────────────────── */

function charity_checkout_billing_fields_filter($fields)
{
	$settings = charity_checkout_get_stored_settings();
	if ('yes' !== ($settings['show_gender_field'] ?? 'yes')) {
		return $fields;
	}
	$fields['billing_gender'] = array(
		'label' => __('Gender', 'charity'),
		'type' => 'select',
		'required' => false,
		'class' => array('form-row-wide', 'charity-col-half'),
		'priority' => 45,
		'options' => array(
			'' => __('Select…', 'charity'),
			'male' => __('Male', 'charity'),
			'female' => __('Female', 'charity'),
			'other' => __('Other', 'charity'),
		),
	);
	return $fields;
}
add_filter('woocommerce_billing_fields', 'charity_checkout_billing_fields_filter');

function charity_checkout_save_gender_meta($order_id)
{
	if (isset($_POST['billing_gender'])) {
		$order = wc_get_order($order_id);
		if ($order) {
			$order->update_meta_data('_billing_gender', sanitize_text_field(wp_unslash($_POST['billing_gender'])));
			$order->save();
		}
	}
}
add_action('woocommerce_checkout_update_order_meta', 'charity_checkout_save_gender_meta');

/* ──────────────────────────────────────────────────────────────
 * Fragment: keeps our summary card in sync with WooCommerce's own
 * update_checkout AJAX (fires natively on field blur / coupon change /
 * shipping method change) — no separate refresh system of our own.
 * ────────────────────────────────────────────────────────────── */

function charity_checkout_fragments_filter($fragments)
{
	if (!is_array($fragments)) {
		return $fragments;
	}
	$settings = charity_checkout_get_stored_settings();
	if (empty($settings)) {
		return $fragments; // Not a Charity-built checkout page.
	}
	ob_start();
	echo '<div class="charity-checkout__summary-region" data-charity-checkout-summary>';
	charity_checkout_render_summary($settings, false);
	echo '</div>';
	$fragments['.charity-checkout__summary-region'] = ob_get_clean();
	return $fragments;
}
add_filter('woocommerce_update_order_review_fragments', 'charity_checkout_fragments_filter');

/* ──────────────────────────────────────────────────────────────
 * Coupon — plain AJAX controls, never a nested <form> (the whole
 * checkout is already one WooCommerce form). Applies/removes on
 * WooCommerce's own session cart via its own coupon methods, then the
 * client triggers WooCommerce's own `update_checkout` so totals AND
 * payment-gateway availability refresh through WooCommerce itself.
 * ────────────────────────────────────────────────────────────── */

function charity_checkout_ajax_apply_coupon()
{
	check_ajax_referer('charity_checkout_coupon', 'nonce');
	if (!charity_checkout_available()) {
		wp_send_json_error(array('message' => __('Your cart is unavailable — please reload the page.', 'charity')), 400);
	}
	$code = isset($_POST['coupon']) ? sanitize_text_field(wp_unslash($_POST['coupon'])) : '';
	if ('' === $code) {
		wp_send_json_error(array('message' => __('Enter a coupon code first.', 'charity')), 400);
	}
	wc_clear_notices();
	$applied = WC()->cart->apply_coupon($code);
	if (!$applied) {
		$errors = wc_get_notices('error');
		$message = '';
		foreach ($errors as $notice) {
			$message = wp_specialchars_decode(wp_strip_all_tags($notice['notice']), ENT_QUOTES);
			break;
		}
		wc_clear_notices();
		wp_send_json_error(array('message' => $message ? $message : __('This coupon could not be applied.', 'charity')));
	}
	wc_clear_notices();
	wp_send_json_success(array('message' => __('Coupon applied.', 'charity')));
}
add_action('wp_ajax_charity_checkout_apply_coupon', 'charity_checkout_ajax_apply_coupon');
add_action('wp_ajax_nopriv_charity_checkout_apply_coupon', 'charity_checkout_ajax_apply_coupon');

function charity_checkout_ajax_remove_coupon()
{
	check_ajax_referer('charity_checkout_coupon', 'nonce');
	if (!charity_checkout_available()) {
		wp_send_json_error(array('message' => __('Your cart is unavailable — please reload the page.', 'charity')), 400);
	}
	$code = isset($_POST['coupon']) ? sanitize_text_field(wp_unslash($_POST['coupon'])) : '';
	WC()->cart->remove_coupon($code);
	wp_send_json_success(array('message' => __('Coupon removed.', 'charity')));
}
add_action('wp_ajax_charity_checkout_remove_coupon', 'charity_checkout_ajax_remove_coupon');
add_action('wp_ajax_nopriv_charity_checkout_remove_coupon', 'charity_checkout_ajax_remove_coupon');

/* ──────────────────────────────────────────────────────────────
 * Render
 * ────────────────────────────────────────────────────────────── */

/**
 * Render whichever state applies to this request.
 *
 * @param array $settings  Widget settings.
 * @param bool  $is_editor Elementor editor context.
 */
function charity_checkout_render($settings, $is_editor = false)
{
	if ($is_editor) {
		charity_checkout_render_editor_preview($settings);
		return;
	}

	if (!charity_checkout_available()) {
		return;
	}

	switch (charity_checkout_state()) {
		case 'order-received':
			charity_checkout_render_endpoint('order-received');
			return;
		case 'order-pay':
			charity_checkout_render_endpoint('order-pay');
			return;
		case 'empty':
			charity_checkout_render_empty($settings);
			return;
	}

	charity_checkout_render_form($settings);
}

/**
 * Thank-you / pay-for-order pages: handed straight to WooCommerce's own
 * shortcode router, which performs order-key/customer/guest-email
 * verification and renders the native templates — reimplementing either
 * would risk losing gateway callbacks and access checks. The checkout
 * FORM built below is never used for these two states.
 */
function charity_checkout_render_endpoint($state)
{
	printf('<div class="charity-checkout charity-checkout--%s">', esc_attr(sanitize_html_class($state)));
	echo '<div class="charity-checkout-card">';
	if (class_exists('WC_Shortcode_Checkout')) {
		WC_Shortcode_Checkout::output(array()); // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce's own native output.
	}
	echo '</div></div>';
}

function charity_checkout_render_empty($settings)
{
	$heading = charity_checkout_setting($settings, 'empty_heading', __('Your cart is empty', 'charity'));
	$desc = charity_checkout_setting($settings, 'empty_description', __('Add something to your cart before checking out.', 'charity'));
	$button_text = charity_checkout_setting($settings, 'empty_button_text', __('Continue Shopping', 'charity'));
	$button_url = trim((string) ($settings['empty_button_link']['url'] ?? ''));
	if ('' === $button_url && function_exists('wc_get_page_permalink')) {
		$button_url = wc_get_page_permalink('shop');
	}
	if (!$button_url) {
		$button_url = home_url('/');
	}
	$button_target = !empty($settings['empty_button_link']['is_external']) ? ' target="_blank"' : '';
	$button_nofollow = !empty($settings['empty_button_link']['nofollow']) ? ' rel="nofollow"' : '';
	?>
	<div class="charity-checkout charity-checkout--empty">
		<div class="charity-checkout-card charity-checkout__empty-card">
			<div class="charity-checkout-card__title"><?php echo esc_html($heading); ?></div>
			<p class="charity-checkout__empty-desc"><?php echo esc_html($desc); ?></p>
			<?php if ('' !== $button_text) : ?>
				<a class="charity-checkout__button charity-checkout__button--primary" href="<?php echo esc_url($button_url); ?>"<?php echo $button_target . $button_nofollow; ?>>
					<span class="charity-checkout__place-order-text"><?php echo esc_html($button_text); ?></span>
					<span class="charity-checkout__place-order-icon">
						<svg class="charity-checkout__place-order-icon-svg" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M0.749809 12.6465L12.0635 1.3328C11.7719 1.04134 11.3799 0.874273 10.9734 0.868295L2.74689 0.749939M12.6464 10.6494L12.528 2.42288C12.5217 2.0166 12.3543 1.6248 12.0628 1.33352" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</span>
				</a>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * The real checkout: one native form, WooCommerce's own field/payment
 * output, our own layout + order summary around it.
 */
function charity_checkout_render_form($settings)
{
	$checkout = WC()->checkout();

	charity_checkout_store_settings($settings);

	$layout = $settings['layout'] ?? 'right';
	$layout = in_array($layout, array('right', 'left', 'top'), true) ? $layout : 'right';

	// WooCommerce's own "Have a coupon?" bar is hooked to this same
	// action. We already show our own coupon field inside the summary
	// card (see charity_checkout_render_coupon()) — two coupon inputs on
	// one page is just confusing, so lift that one native callback for
	// this render pass only and put it straight back afterwards.
	$suppress_native_coupon = 'yes' === ($settings['show_coupon'] ?? 'yes');
	if ($suppress_native_coupon) {
		remove_action('woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10);
	}

	// WooCommerce also hooks its own notices output onto this same action
	// — which would print raw/unstyled notices ABOVE this entire widget
	// (this action fires before our own markup even opens). We render
	// notices ourselves, in our own styled slot inside the form below, so
	// lift the native callback for this render pass and put it back after.
	remove_action('woocommerce_before_checkout_form', 'woocommerce_output_all_notices', 10);

	// Same story for the native "Returning customer? Click here to login"
	// prompt — we render our own styled+positioned version below (guarded
	// by the show_login setting, and using the same "a.showlogin" trigger
	// class WooCommerce's own core checkout.js already listens for
	// globally, so no extra JS is needed here). Always lift the native one
	// (not just when show_login is "yes") so our own visibility check below
	// is the single source of truth — otherwise turning show_login OFF
	// would still leak the unstyled native prompt through.
	remove_action('woocommerce_before_checkout_form', 'woocommerce_checkout_login_form', 10);

	do_action('woocommerce_before_checkout_form', $checkout);

	if ($suppress_native_coupon) {
		add_action('woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10);
	}
	add_action('woocommerce_before_checkout_form', 'woocommerce_output_all_notices', 10);
	add_action('woocommerce_before_checkout_form', 'woocommerce_checkout_login_form', 10);

	if (!$checkout->is_registration_enabled() && $checkout->is_registration_required() && !is_user_logged_in()) {
		echo '<div class="charity-checkout charity-checkout-card">';
		echo esc_html(apply_filters('woocommerce_checkout_must_be_logged_in_message', __('You must be logged in to checkout.', 'woocommerce')));
		echo '</div>';
		return;
	}
	?>
	<div class="charity-checkout" data-layout="<?php echo esc_attr($layout); ?>">
		<div class="charity-checkout__main">
			<?php if ('yes' === ($settings['show_login'] ?? 'yes') && !is_user_logged_in() && 'yes' === get_option('woocommerce_enable_checkout_login_reminder')): ?>
				<div class="charity-checkout__login">
					<?php
					// Hand-rolled instead of woocommerce_login_form() — that
					// template puts its "hidden" toggle on the <form> itself,
					// which wasn't reliably reopening on click regardless of
					// which click-handling approach was tried. Hiding only an
					// inner wrapper around the fields (leaving the <form> and
					// the toggle message always visible/untouched) turned out
					// to be what actually works, so that's what this replicates
					// — same field names/nonce as WooCommerce's own template
					// (global/form-login.php), so native login processing
					// (WC_Form_Handler::process_login()) still picks it up
					// unchanged. "a.showlogin" is deliberately NOT used (see
					// assets/js/checkout-builder.js) — WooCommerce core's own
					// checkout.js also listens for that class globally, and
					// having both bound to the same link double-toggled it.
					//
					// This is its own <form>, a sibling of (not nested inside)
					// <form name="checkout"> below — nesting two <form>
					// elements is invalid HTML and browsers auto-correct it
					// in ways that would break the checkout form's own
					// submission, so this whole block lives outside it and a
					// wrapper (.charity-checkout__main) handles the "stacked
					// above the checkout form, same column" layout instead.
					?>
					<form method="post" class="woocommerce-form woocommerce-form-login login">
						<?php do_action('woocommerce_login_form_start'); ?>
						<p><?php esc_html_e('Already have an account?', 'charity'); ?> <a href="#" data-charity-checkout-login-toggle="1"><?php esc_html_e('Click here to login', 'charity'); ?></a></p>
						<div class="charity-checkout__login-fields">
							<?php do_action('woocommerce_login_form'); ?>
							<p class="form-row form-row-first">
								<label for="username"><?php esc_html_e('Username or email', 'charity'); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'charity'); ?></span></label>
								<input type="text" class="input-text" name="username" id="username" autocomplete="username" required aria-required="true" />
							</p>
							<p class="form-row form-row-last">
								<label for="password"><?php esc_html_e('Password', 'charity'); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e('Required', 'charity'); ?></span></label>
								<input class="input-text woocommerce-Input" type="password" name="password" id="password" autocomplete="current-password" required aria-required="true" />
							</p>
							<div class="clear"></div>
							<p class="form-row">
								<label class="woocommerce-form__label woocommerce-form__label-for-checkbox woocommerce-form-login__rememberme">
									<input class="woocommerce-form__input woocommerce-form__input-checkbox" name="rememberme" type="checkbox" id="rememberme" value="forever" /> <span><?php esc_html_e('Remember me', 'charity'); ?></span>
								</label>
								<?php wp_nonce_field('woocommerce-login', 'woocommerce-login-nonce'); ?>
								<input type="hidden" name="redirect" value="<?php echo esc_url(wc_get_checkout_url()); ?>" />
								<button type="submit" class="woocommerce-button button woocommerce-form-login__submit" name="login" value="<?php esc_attr_e('Login', 'charity'); ?>"><?php esc_html_e('Login', 'charity'); ?></button>
							</p>
							<p class="lost_password">
								<a href="<?php echo esc_url(wp_lostpassword_url()); ?>"><?php esc_html_e('Lost your password?', 'charity'); ?></a>
							</p>
							<div class="clear"></div>
						</div>
						<?php do_action('woocommerce_login_form_end'); ?>
					</form>
				</div>
			<?php endif; ?>

			<form name="checkout" method="post" class="checkout woocommerce-checkout charity-checkout__form"
				action="<?php echo esc_url(wc_get_checkout_url()); ?>" enctype="multipart/form-data" novalidate="novalidate">

				<?php
				// woocommerce_output_all_notices() always echoes its own
				// wrapper div even with zero notices inside, so checking the
				// buffered output for "empty" never works — check the real
				// notice count instead. A CSS `:empty` rule doesn't work here
				// either way (template whitespace still counts as content for
				// that selector) — either check still leaves an empty div
				// eating a flex gap, so skip rendering the wrapper entirely
				// when there's nothing to show.
				if (function_exists('wc_notice_count') && wc_notice_count() > 0):
					?>
					<div class="charity-checkout__notices" data-charity-checkout-notices>
						<?php if (function_exists('woocommerce_output_all_notices'))
							woocommerce_output_all_notices(); ?>
					</div>
				<?php endif; ?>

				<?php charity_checkout_render_customer_card($settings, $checkout); ?>
				<?php charity_checkout_render_payment_card($settings); ?>

			</form>
		</div>

		<div class="charity-checkout__summary">
			<div class="charity-checkout__summary-region" data-charity-checkout-summary>
				<?php charity_checkout_render_summary($settings, false); ?>
			</div>
		</div>
	</div>
	<?php
	do_action('woocommerce_after_checkout_form', $checkout);
}

/**
 * Customer details card — customer/billing details + order notes, built
 * entirely from WooCommerce's own registered checkout fields.
 */
function charity_checkout_render_customer_card($settings, $checkout)
{
	echo '<div class="charity-checkout-card charity-checkout__customer" id="customer_details">';

	$heading = charity_checkout_setting($settings, 'customer_heading', __('Billing Details', 'charity'));
	if ('' !== $heading) {
		printf('<div class="charity-checkout-card__title">%s</div>', esc_html($heading));
	}

	do_action('woocommerce_checkout_before_customer_details');

	echo '<div class="woocommerce-billing-fields">';
	do_action('woocommerce_before_checkout_billing_form', $checkout);

	echo '<div class="charity-checkout__fields">';
	foreach ($checkout->get_checkout_fields('billing') as $key => $field) {
		if (charity_checkout_field_hidden($key, $field, $settings)) {
			continue;
		}
		woocommerce_form_field($key, charity_checkout_prepare_field($key, $field), $checkout->get_value($key));
	}
	echo '</div>';

	do_action('woocommerce_after_checkout_billing_form', $checkout);
	echo '</div>';

	if (charity_checkout_needs_shipping()) {
		echo '<div class="woocommerce-shipping-fields charity-checkout__section">';
		do_action('woocommerce_before_checkout_shipping_form', $checkout);
		echo '<div class="charity-checkout__fields">';
		foreach ($checkout->get_checkout_fields('shipping') as $key => $field) {
			woocommerce_form_field($key, charity_checkout_prepare_field($key, $field), $checkout->get_value($key));
		}
		echo '</div>';
		do_action('woocommerce_after_checkout_shipping_form', $checkout);
		echo '</div>';
	}

	if ('yes' === ($settings['show_account'] ?? 'no') && !is_user_logged_in() && $checkout->is_registration_enabled()) {
		echo '<div class="woocommerce-account-fields charity-checkout__section">';
		if (!$checkout->is_registration_required()) {
			printf(
				'<p class="form-row form-row-wide create-account"><label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox"><input class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" id="createaccount" %1$s type="checkbox" name="createaccount" value="1" /> <span>%2$s</span></label></p>',
				checked((true === $checkout->get_value('createaccount') || true === apply_filters('woocommerce_create_account_default_checked', false)), true, false),
				esc_html__('Create an account?', 'charity')
			);
		}
		do_action('woocommerce_before_checkout_registration_form', $checkout);
		foreach ($checkout->get_checkout_fields('account') as $key => $field) {
			woocommerce_form_field($key, $field, $checkout->get_value($key));
		}
		do_action('woocommerce_after_checkout_registration_form', $checkout);
		echo '</div>';
	}

	if ('yes' === ($settings['show_order_notes'] ?? 'yes') && apply_filters('woocommerce_enable_order_notes_field', 'yes' === get_option('woocommerce_enable_order_comments', 'yes'))) {
		$notes_fields = $checkout->get_checkout_fields('order');
		if (!empty($notes_fields)) {
			echo '<div class="charity-checkout__section woocommerce-additional-fields">';
			do_action('woocommerce_before_order_notes', $checkout);
			foreach ($notes_fields as $key => $field) {
				woocommerce_form_field($key, $field, $checkout->get_value($key));
			}
			do_action('woocommerce_after_order_notes', $checkout);
			echo '</div>';
		}
	}

	do_action('woocommerce_checkout_after_customer_details');

	echo '</div>';
}

/** Presentation-only field tweaks (2-column pairing) — never changes requiredness. */
function charity_checkout_prepare_field($key, $field)
{
	$half_fields = array(
		'billing_first_name',
		'billing_last_name',
		'billing_email',
		'billing_phone',
		'billing_city',
		'billing_postcode',
		'billing_country',
		'billing_gender',
	);
	if (in_array($key, $half_fields, true)) {
		$classes = isset($field['class']) ? (array) $field['class'] : array();
		$classes = array_values(array_diff($classes, array('form-row-wide', 'form-row-first', 'form-row-last')));
		$classes[] = 'charity-col-half';
		$field['class'] = $classes;
	}
	return $field;
}

/** A hideable-but-optional field, per widget settings. Required always wins. */
function charity_checkout_field_hidden($key, $field, $settings)
{
	$map = array(
		'billing_company' => 'hide_company',
		'billing_address_2' => 'hide_address_2',
		'billing_phone' => 'hide_phone',
	);
	if (!isset($map[$key])) {
		return false;
	}
	if ('yes' !== ($settings[$map[$key]] ?? '')) {
		return false;
	}
	return empty($field['required']);
}

function charity_checkout_needs_shipping()
{
	return charity_checkout_available() && WC()->cart->needs_shipping_address();
}

/**
 * Payment card — 100% native: woocommerce_checkout_payment() renders the
 * gateway list, each gateway's own fields, saved methods, the terms
 * checkbox, and the Place Order button. Nothing here touches payment
 * data or creates the order.
 */
function charity_checkout_render_payment_card($settings)
{
	echo '<div class="charity-checkout-card charity-checkout__payment">';
	$heading = charity_checkout_setting($settings, 'payment_heading', __('Payment', 'charity'));
	if ('' !== $heading) {
		printf('<div class="charity-checkout-card__title">%s</div>', esc_html($heading));
	}
	woocommerce_checkout_payment();
	echo '</div>';
}

/**
 * The right-hand summary — cart item list + pricing breakdown, built
 * entirely from WooCommerce's own cart contents and cart TOTALS
 * (subtotal/discount/total — real, tax-aware figures we never recompute).
 * Registered as a WooCommerce fragment (see charity_checkout_fragments_filter())
 * so it refreshes automatically through WooCommerce's own update_checkout AJAX.
 */
function charity_checkout_render_summary($s, $is_editor)
{
	if (WC()->cart->is_empty()) {
		if ($is_editor) {
			echo '<div class="charity-checkout-card"><p style="color:#64748b;margin:0;">' . esc_html__('Cart is empty — this fills in with the real order summary once a visitor has something in their cart.', 'charity') . '</p></div>';
		}
		return;
	}

	$symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '$';
	$fmt = function ($val) use ($symbol) {
		$p = (float) $val;
		return $symbol . (fmod($p, 1) == 0 ? number_format($p, 0) : number_format($p, 2));
	};

	foreach (WC()->cart->get_cart() as $cart_item) {
		charity_checkout_render_cart_item_card($cart_item, $s, $fmt);
	}

	$subtotal = (float) WC()->cart->get_subtotal();
	$discount = (float) WC()->cart->get_discount_total();
	$total = (float) WC()->cart->get_total('edit');
	?>
	<div class="charity-checkout-card charity-checkout-card--pricing">
		<div class="charity-checkout-card__title">
			<?php echo esc_html($s['pricing_title'] ?: __('Order Summary', 'charity')); ?></div>
		<div class="charity-checkout-card__divider"></div>

		<div class="charity-checkout-row charity-checkout-row--subtotal">
			<span
				class="charity-checkout-row__label"><?php echo esc_html($s['subtotal_label'] ?: __('Subtotal', 'charity')); ?></span>
			<span class="charity-checkout-row__value"><?php echo esc_html($fmt($subtotal)); ?></span>
		</div>

		<?php if ('yes' === ($s['show_coupon'] ?? 'yes')): ?>
			<?php charity_checkout_render_coupon($s); ?>
		<?php endif; ?>

		<?php if ($discount > 0): ?>
			<div class="charity-checkout-row charity-checkout-row--discount">
				<span
					class="charity-checkout-row__label"><?php echo esc_html($s['discount_label'] ?: __('Discount (Coupon)', 'charity')); ?></span>
				<span class="charity-checkout-row__value">-<?php echo esc_html($fmt($discount)); ?></span>
			</div>
		<?php endif; ?>

		<div class="charity-checkout-card__divider"></div>
		<div class="charity-checkout-row charity-checkout-row--total">
			<span
				class="charity-checkout-row__label"><?php echo esc_html($s['total_label'] ?: __('Total', 'charity')); ?></span>
			<span class="charity-checkout-row__value"><?php echo esc_html($fmt($total)); ?></span>
		</div>
	</div>
	<?php
}

/** Compact inline coupon control — plain AJAX, no nested <form>. */
function charity_checkout_render_coupon($s)
{
	$applied = WC()->cart->get_applied_coupons();
	?>
	<div class="charity-checkout__coupon" data-charity-checkout-coupon>
		<?php if (!empty($applied)): ?>
			<ul class="charity-checkout__coupon-list">
				<?php foreach ($applied as $code): ?>
					<li class="charity-checkout__coupon-item">
						<span><?php echo esc_html(strtoupper($code)); ?></span>
						<button type="button" class="charity-checkout__coupon-remove"
							data-charity-coupon-remove="<?php echo esc_attr($code); ?>"
							aria-label="<?php echo esc_attr(sprintf(__('Remove coupon %s', 'charity'), $code)); ?>">&times;</button>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else: ?>
			<div class="charity-checkout__coupon-form">
				<input type="text" class="charity-checkout__coupon-input"
					placeholder="<?php echo esc_attr($s['coupon_placeholder'] ?: __('Coupon code', 'charity')); ?>"
					autocomplete="off" data-charity-coupon-input>
				<button type="button" class="charity-checkout__button charity-checkout__button--secondary"
					data-charity-coupon-apply><?php echo esc_html($s['coupon_button_text'] ?: __('Apply', 'charity')); ?></button>
			</div>
		<?php endif; ?>
		<div class="charity-checkout__coupon-feedback" role="status" aria-live="polite"></div>
	</div>
	<?php
}

/**
 * One cart item — driven entirely by WooCommerce's own cart contents
 * (product image/name via wc_get_product(), quantity, and line total) so
 * this works for any product, not a specific type of purchase.
 *
 * A donation cart item is the one exception: it's always the same shared
 * hidden "Donation" product (see charity_donation_get_product_id() in
 * inc/donations.php), which has no image and whose generic name ("Donation")
 * isn't meaningful on its own — so when the item carries a charity_campaign_id
 * (set by charity_donation_capture_cart_item_data()), the linked campaign's
 * own featured image/title/permalink are shown instead.
 */
function charity_checkout_render_cart_item_card($cart_item, $s, $fmt)
{
	$product = $cart_item['data'] ?? null;
	if (!$product instanceof WC_Product) {
		return;
	}

	$qty = (int) ($cart_item['quantity'] ?? 1);
	$campaign_id = (int) ($cart_item['charity_campaign_id'] ?? 0);

	$img = $campaign_id ? get_the_post_thumbnail_url($campaign_id, 'medium') : '';
	if (!$img) {
		$img = get_the_post_thumbnail_url($product->get_id(), 'medium');
	}
	$title = $campaign_id ? get_the_title($campaign_id) : $product->get_name();
	$edit_url = $campaign_id
		? get_permalink($campaign_id)
		: get_permalink($product->get_parent_id() ? $product->get_parent_id() : $product->get_id());
	$line_total = isset($cart_item['line_total']) ? (float) $cart_item['line_total'] + (float) ($cart_item['line_tax'] ?? 0) : (float) $product->get_price() * $qty;
	?>
	<div class="charity-checkout-card charity-checkout-card--item">
		<?php if ($img): ?>
			<img class="charity-checkout-card__img" src="<?php echo esc_url($img); ?>"
				alt="<?php echo esc_attr($title); ?>">
		<?php endif; ?>
		<div class="charity-checkout-card__body">
			<?php if ($qty > 1): ?>
				<span class="charity-checkout-card__eyebrow"><?php echo esc_html(sprintf(__('Qty: %d', 'charity'), $qty)); ?></span>
			<?php endif; ?>
			<div class="charity-checkout-card__title"><?php echo esc_html($title); ?></div>
		</div>
		<div class="charity-checkout-card__item-price"><?php echo esc_html($fmt($line_total)); ?></div>
		<?php if ($edit_url): ?>
			<a class="charity-checkout-card__edit" href="<?php echo esc_url($edit_url); ?>"
				aria-label="<?php esc_attr_e('View product', 'charity'); ?>">
				<iconify-icon icon="mingcute:edit-line" width="18" height="18" aria-hidden="true"></iconify-icon>
			</a>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Elementor editor preview — sample data only, never the editing user's
 * real cart/session.
 */
function charity_checkout_render_editor_preview($settings)
{
	$layout = $settings['layout'] ?? 'right';
	$layout = in_array($layout, array('right', 'left', 'top'), true) ? $layout : 'right';
	?>
	<div class="charity-checkout charity-checkout--preview" data-layout="<?php echo esc_attr($layout); ?>">
		<div class="charity-checkout__editor-badge">
			<?php esc_html_e('Checkout preview (sample data) — order and payment actions are disabled inside Elementor.', 'charity'); ?>
		</div>
		<div class="charity-checkout__main">
			<div class="charity-checkout__form">
				<?php charity_checkout_render_customer_card_preview($settings); ?>
				<?php charity_checkout_render_payment_card_preview($settings); ?>
			</div>
		</div>
		<div class="charity-checkout__summary">
			<?php charity_checkout_render_summary_preview($settings); ?>
		</div>
	</div>
	<?php
}

/**
 * Billing details card preview — WooCommerce's own REAL checkout field
 * definitions (so labels/required flags/the widget's hide-field toggles
 * are all accurate), rendered as inert disabled inputs. Never reads or
 * submits real data — no <form> action, nothing hooked to a real cart.
 */
function charity_checkout_render_customer_card_preview($settings)
{
	echo '<div class="charity-checkout-card">';

	$heading = charity_checkout_setting($settings, 'customer_heading', __('Billing Details', 'charity'));
	if ('' !== $heading) {
		printf('<div class="charity-checkout-card__title">%s</div>', esc_html($heading));
	}

	$fields = array();
	if (function_exists('WC') && WC()->checkout()) {
		$fields = WC()->checkout()->get_checkout_fields('billing');
		$fields = apply_filters('woocommerce_billing_fields', $fields);
	}

	echo '<div class="charity-checkout__fields">';
	if (!empty($fields)) {
		foreach ($fields as $key => $field) {
			if (charity_checkout_field_hidden($key, $field, $settings)) {
				continue;
			}
			$field = charity_checkout_prepare_field($key, $field);
			$half = in_array('charity-col-half', (array) ($field['class'] ?? array()), true);
			$wide = !$half;
			$label = isset($field['label']) ? $field['label'] : ucwords(str_replace(array('billing_', '_'), array('', ' '), $key));
			$is_select = in_array($field['type'] ?? 'text', array('select', 'country', 'state'), true);
			$is_textarea = 'textarea' === ($field['type'] ?? 'text');
			printf(
				'<p class="form-row %s"><label>%s%s</label>',
				$wide ? 'form-row-wide' : 'charity-col-half',
				esc_html($label),
				!empty($field['required']) ? ' <span class="required">*</span>' : ''
			);
			if ($is_select) {
				echo '<select disabled><option>' . esc_html__('Select…', 'charity') . '</option></select>';
			} elseif ($is_textarea) {
				echo '<textarea disabled></textarea>';
			} else {
				printf('<input type="text" class="input-text" placeholder="%s" disabled>', esc_attr(isset($field['placeholder']) ? $field['placeholder'] : $label));
			}
			echo '</p>';
		}
	}

	if ('yes' === ($settings['show_order_notes'] ?? 'yes')) {
		printf(
			'<p class="form-row form-row-wide"><label>%s</label><textarea disabled placeholder="%s"></textarea></p>',
			esc_html__('Additional Information or Requirements', 'charity'),
			esc_attr__('Notes about your order, e.g. special notes for delivery.', 'charity')
		);
	}
	echo '</div></div>';
}

/**
 * Payment card preview — the site's REAL enabled gateways (title/
 * description/icon), shown as inert disabled radios so a designer can
 * style the actual list they'll see live, without any real order/
 * payment action being possible inside the editor.
 */
function charity_checkout_render_payment_card_preview($settings)
{
	echo '<div class="charity-checkout-card">';

	$heading = charity_checkout_setting($settings, 'payment_heading', __('Payment', 'charity'));
	if ('' !== $heading) {
		printf('<div class="charity-checkout-card__title">%s</div>', esc_html($heading));
	}

	$gateways = array();
	if (function_exists('WC') && WC()->payment_gateways()) {
		foreach (WC()->payment_gateways()->payment_gateways() as $gateway) {
			if ('yes' === $gateway->enabled) {
				$gateways[] = $gateway;
			}
		}
	}

	if (empty($gateways)) {
		echo '<p style="color:#5F6F68;margin:0 0 12px;">' . esc_html__('No payment gateways are enabled yet — enable at least one in WooCommerce → Settings → Payments.', 'charity') . '</p>';
	} else {
		echo '<ul class="wc_payment_methods payment_methods methods">';
		foreach ($gateways as $i => $gateway) {
			printf('<li class="wc_payment_method payment_method_%s"%s>', esc_attr($gateway->id), 0 === $i ? ' style="border-bottom:1px solid #f1f3f5;padding-bottom:10px;"' : '');
			printf('<input type="radio" class="input-radio" disabled %s /> ', checked(0, $i, false));
			printf('<label>%s', esc_html($gateway->get_title()));
			if ($gateway->get_icon()) {
				echo ' ' . wp_kses_post($gateway->get_icon());
			}
			echo '</label>';
			if (0 === $i && $gateway->get_description()) {
				printf('<div class="payment_box"><p>%s</p></div>', wp_kses_post(wpautop(wptexturize($gateway->get_description()))));
			}
			echo '</li>';
		}
		echo '</ul>';
	}

	printf(
		'<p style="font-size:13px;color:#5F6F68;"><label><input type="checkbox" disabled> %s</label></p>',
		esc_html__('I have read and agree to the website terms and conditions', 'charity')
	);

	?>
	<button type="button" class="charity-checkout__place-order" disabled>
		<span class="charity-checkout__place-order-text"><?php esc_html_e('Place Order', 'charity'); ?></span>
		<span class="charity-checkout__place-order-icon">
			<svg class="charity-checkout__place-order-icon-svg" viewBox="0 0 14 14" fill="none"
				xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
				<path
					d="M0.749809 12.6465L12.0635 1.3328C11.7719 1.04134 11.3799 0.874273 10.9734 0.868295L2.74689 0.749939M12.6464 10.6494L12.528 2.42288C12.5217 2.0166 12.3543 1.6248 12.0628 1.33352"
					stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
			</svg>
		</span>
	</button>
	<?php

	echo '</div>';
}

/**
 * Summary preview — fabricated sample cart items (never the editing
 * user's real cart), so the item cards, pricing breakdown, and coupon
 * control all render fully populated and stylable exactly like they will
 * on a real checkout.
 */
function charity_checkout_render_summary_preview($settings)
{
	$symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '$';
	$s = $settings;
	$sample_items = array(
		array('title' => __('Sample Product', 'charity'), 'qty' => 2, 'price' => $symbol . '150.00'),
		array('title' => __('Another Product', 'charity'), 'qty' => 1, 'price' => $symbol . '100.00'),
	);
	foreach ($sample_items as $item):
		?>
		<div class="charity-checkout-card charity-checkout-card--item">
			<div class="charity-checkout-card__img charity-checkout-card__img--placeholder" aria-hidden="true">
				<svg viewBox="0 0 24 24" width="28" height="28">
					<path d="M4 7l1.5-3h13L20 7M4 7h16M4 7v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7" fill="none" stroke="currentColor" stroke-width="1.5" />
				</svg>
			</div>
			<div class="charity-checkout-card__body">
				<?php if ($item['qty'] > 1): ?>
					<span class="charity-checkout-card__eyebrow"><?php echo esc_html(sprintf(__('Qty: %d', 'charity'), $item['qty'])); ?></span>
				<?php endif; ?>
				<div class="charity-checkout-card__title"><?php echo esc_html($item['title']); ?></div>
			</div>
			<div class="charity-checkout-card__item-price"><?php echo esc_html($item['price']); ?></div>
		</div>
	<?php endforeach; ?>

	<div class="charity-checkout-card charity-checkout-card--pricing">
		<div class="charity-checkout-card__title">
			<?php echo esc_html($s['pricing_title'] ?: __('Order Summary', 'charity')); ?></div>
		<div class="charity-checkout-card__divider"></div>

		<div class="charity-checkout-row charity-checkout-row--subtotal">
			<span
				class="charity-checkout-row__label"><?php echo esc_html($s['subtotal_label'] ?: __('Subtotal', 'charity')); ?></span>
			<span class="charity-checkout-row__value"><?php echo esc_html($symbol . '400.00'); ?></span>
		</div>

		<?php if ('yes' === ($s['show_coupon'] ?? 'yes')): ?>
			<div class="charity-checkout__coupon">
				<div class="charity-checkout__coupon-form">
					<input type="text" class="charity-checkout__coupon-input"
						placeholder="<?php echo esc_attr($s['coupon_placeholder'] ?: __('Coupon code', 'charity')); ?>"
						disabled>
					<button type="button" class="charity-checkout__button charity-checkout__button--secondary"
						disabled><?php echo esc_html($s['coupon_button_text'] ?: __('Apply', 'charity')); ?></button>
				</div>
			</div>
		<?php endif; ?>

		<div class="charity-checkout-row charity-checkout-row--discount">
			<span
				class="charity-checkout-row__label"><?php echo esc_html($s['discount_label'] ?: __('Discount (Coupon)', 'charity')); ?></span>
			<span class="charity-checkout-row__value">-<?php echo esc_html($symbol . '0.00'); ?></span>
		</div>

		<div class="charity-checkout-card__divider"></div>
		<div class="charity-checkout-row charity-checkout-row--total">
			<span
				class="charity-checkout-row__label"><?php echo esc_html($s['total_label'] ?: __('Total', 'charity')); ?></span>
			<span class="charity-checkout-row__value"><?php echo esc_html($symbol . '400'); ?></span>
		</div>
	</div>
	<?php
}

/* ──────────────────────────────────────────────────────────────
 * Order Received ("Thank you") page
 * ────────────────────────────────────────────────────────────── */

/**
 * The order for this request, applying WooCommerce's own order-key
 * security check (never trusts a bare order ID from the URL) — the exact
 * same check WC_Shortcode_Checkout::order_received() uses, so a visitor
 * can only ever see their own order here.
 *
 * @return WC_Order|false
 */
function charity_order_received_get_order() {
	global $wp;
	$order_id = isset( $wp->query_vars['order-received'] ) ? absint( $wp->query_vars['order-received'] ) : 0;
	$order_id = (int) apply_filters( 'woocommerce_thankyou_order_id', $order_id );
	if ( $order_id <= 0 ) {
		return false;
	}
	$order_key = apply_filters( 'woocommerce_thankyou_order_key', empty( $_GET['key'] ) ? '' : wc_clean( wp_unslash( $_GET['key'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$order     = wc_get_order( $order_id );
	if ( ! $order instanceof WC_Order || ! hash_equals( $order->get_order_key(), (string) $order_key ) ) {
		return false;
	}
	return $order;
}

function charity_order_received_render( $settings, $is_editor = false ) {
	if ( $is_editor ) {
		charity_order_received_render_preview( $settings );
		return;
	}

	$order = charity_order_received_get_order();
	?>
	<div class="charity-order-received">
		<div class="charity-order-received__intro">
			<?php charity_order_received_success_icon(); ?>
			<h1 class="charity-order-received__heading"><?php echo esc_html( charity_checkout_setting( $settings, 'heading', __( 'Thank you — your order is confirmed!', 'charity' ) ) ); ?></h1>
			<?php $subheading = charity_checkout_setting( $settings, 'subheading', '' ); ?>
			<?php if ( '' !== $subheading ) : ?>
				<p class="charity-order-received__subheading"><?php echo esc_html( $subheading ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( ! $order ) : ?>
			<div class="charity-checkout-card">
				<p><?php echo esc_html( charity_checkout_setting( $settings, 'not_found_text', __( 'We couldn\'t find that order.', 'charity' ) ) ); ?></p>
			</div>
			<?php return; ?>
		<?php endif; ?>

		<div class="charity-order-received__cards">
			<?php charity_order_received_render_summary_card( $order, $settings ); ?>

			<?php if ( 'yes' === ( $settings['show_items'] ?? 'yes' ) ) : ?>
				<?php charity_order_received_render_items_card( $order, $settings ); ?>
			<?php endif; ?>

			<?php if ( 'yes' === ( $settings['show_billing'] ?? 'yes' ) ) : ?>
				<?php charity_order_received_render_billing_card( $order, $settings ); ?>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

function charity_order_received_render_summary_card( $order, $s ) {
	?>
	<div class="charity-checkout-card">
		<div class="charity-checkout-card__title"><?php echo esc_html( charity_checkout_setting( $s, 'order_card_title', __( 'Order Summary', 'charity' ) ) ); ?></div>
		<div class="charity-checkout-card__divider"></div>

		<div class="charity-checkout-row">
			<span class="charity-checkout-row__label"><?php echo esc_html( charity_checkout_setting( $s, 'order_number_label', __( 'Order Number', 'charity' ) ) ); ?></span>
			<span class="charity-checkout-row__value"><?php echo esc_html( $order->get_order_number() ); ?></span>
		</div>
		<div class="charity-checkout-row">
			<span class="charity-checkout-row__label"><?php echo esc_html( charity_checkout_setting( $s, 'date_label', __( 'Date', 'charity' ) ) ); ?></span>
			<span class="charity-checkout-row__value"><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></span>
		</div>
		<div class="charity-checkout-row">
			<span class="charity-checkout-row__label"><?php echo esc_html( charity_checkout_setting( $s, 'email_label', __( 'Email', 'charity' ) ) ); ?></span>
			<span class="charity-checkout-row__value"><?php echo esc_html( $order->get_billing_email() ); ?></span>
		</div>
		<div class="charity-checkout-row">
			<span class="charity-checkout-row__label"><?php echo esc_html( charity_checkout_setting( $s, 'payment_method_label', __( 'Payment Method', 'charity' ) ) ); ?></span>
			<span class="charity-checkout-row__value"><?php echo esc_html( $order->get_payment_method_title() ); ?></span>
		</div>

		<div class="charity-checkout-card__divider"></div>
		<div class="charity-checkout-row charity-checkout-row--total">
			<span class="charity-checkout-row__label"><?php echo esc_html( charity_checkout_setting( $s, 'total_label', __( 'Total', 'charity' ) ) ); ?></span>
			<span class="charity-checkout-row__value"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></span>
		</div>
	</div>
	<?php
}

/**
 * The item list — built from the same card/row visual language as the
 * rest of this page (and the Checkout summary) instead of reusing
 * WooCommerce's emails/email-order-items.php table, whose markup carries
 * a lot of inline, email-client-oriented styling that fights a real
 * page's own CSS. Image/link/quantity/variation meta all come from
 * WooCommerce's own order-item APIs (wc_get_product(), get_formatted_meta_data())
 * — nothing here assumes what's actually being sold.
 */
function charity_order_received_render_items_card( $order, $s ) {
	$items = $order->get_items();
	if ( empty( $items ) ) {
		return;
	}
	?>
	<div class="charity-checkout-card charity-order-received__items">
		<div class="charity-checkout-card__title"><?php echo esc_html( charity_checkout_setting( $s, 'items_card_title', __( 'Order Items', 'charity' ) ) ); ?></div>
		<div class="charity-checkout-card__divider"></div>
		<?php foreach ( $items as $item ) : ?>
			<?php charity_order_received_render_item_row( $item, $order ); ?>
		<?php endforeach; ?>
	</div>
	<?php
}

function charity_order_received_render_item_row( $item, $order ) {
	$product   = $item->get_product();
	$target_id = $product ? $product->get_id() : 0;

	// A donation line item's own product is always the shared hidden
	// "Donation" product (no image) — show the linked campaign's own
	// featured image/permalink instead when the order item carries one
	// (see charity_donation_save_order_item_meta() in inc/donations.php).
	$campaign_id = $item instanceof WC_Order_Item ? (int) $item->get_meta( '_charity_campaign_id' ) : 0;
	if ( $campaign_id ) {
		$target_id = $campaign_id;
	}

	$img = $target_id ? get_the_post_thumbnail( $target_id, array( 72, 72 ) ) : '';

	$permalink = $campaign_id ? get_permalink( $campaign_id ) : ( $product ? $product->get_permalink() : '' );

	$meta_bits = array();
	$qty = $item->get_quantity();
	if ( $qty > 1 ) {
		$meta_bits[] = sprintf( _n( 'Qty: %d', 'Qty: %d', $qty, 'charity' ), $qty );
	}
	foreach ( $item->get_formatted_meta_data() as $meta ) {
		$meta_bits[] = wp_strip_all_tags( $meta->display_key ) . ': ' . wp_strip_all_tags( $meta->display_value );
	}
	?>
	<div class="charity-order-received__item">
		<?php if ( $img ) : ?>
			<div class="charity-order-received__item-img"><?php echo wp_kses_post( $img ); ?></div>
		<?php endif; ?>
		<div class="charity-order-received__item-body">
			<?php if ( $permalink ) : ?>
				<a class="charity-order-received__item-title" href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $item->get_name() ); ?></a>
			<?php else : ?>
				<span class="charity-order-received__item-title"><?php echo esc_html( $item->get_name() ); ?></span>
			<?php endif; ?>
			<?php if ( ! empty( $meta_bits ) ) : ?>
				<div class="charity-order-received__item-meta"><?php echo esc_html( implode( ' · ', $meta_bits ) ); ?></div>
			<?php endif; ?>
		</div>
		<div class="charity-order-received__item-price"><?php echo wp_kses_post( $order->get_formatted_line_subtotal( $item ) ); ?></div>
	</div>
	<?php
}

/** A small celebratory checkmark — purely decorative, color/size are Style controls. */
function charity_order_received_success_icon() {
	?>
	<div class="charity-order-received__success-icon" aria-hidden="true">
		<svg viewBox="0 0 24 24" width="32" height="32"><circle cx="12" cy="12" r="11" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M7 12.5 10.3 16 17 8.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
	</div>
	<?php
}

function charity_order_received_render_billing_card( $order, $s ) {
	$address = $order->get_formatted_billing_address();
	if ( ! $address ) {
		return;
	}
	?>
	<div class="charity-checkout-card">
		<div class="charity-checkout-card__title"><?php echo esc_html( charity_checkout_setting( $s, 'billing_card_title', __( 'Billing Details', 'charity' ) ) ); ?></div>
		<div class="charity-checkout-card__divider"></div>
		<p class="charity-order-received__address"><?php echo wp_kses_post( $address ); ?></p>
		<?php if ( $order->get_billing_phone() ) : ?>
			<p class="charity-order-received__address"><?php echo esc_html( $order->get_billing_phone() ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Elementor editor preview — sample data only, never a real order.
 * Shows all three cards (summary, booked items, billing) fully populated
 * with realistic sample data so every part of the page can be styled
 * without needing a real order.
 */
function charity_order_received_render_preview( $settings ) {
	$symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '$';
	?>
	<div class="charity-order-received charity-checkout--preview">
		<div class="charity-checkout__editor-badge"><?php esc_html_e( 'Order Received preview (sample data) — this fills in with the real order once a visitor lands here after checkout.', 'charity' ); ?></div>
		<div class="charity-order-received__intro">
			<?php charity_order_received_success_icon(); ?>
			<h1 class="charity-order-received__heading"><?php echo esc_html( charity_checkout_setting( $settings, 'heading', __( 'Thank you — your order is confirmed!', 'charity' ) ) ); ?></h1>
			<?php $subheading = charity_checkout_setting( $settings, 'subheading', '' ); ?>
			<?php if ( '' !== $subheading ) : ?>
				<p class="charity-order-received__subheading"><?php echo esc_html( $subheading ); ?></p>
			<?php endif; ?>
		</div>
		<div class="charity-order-received__cards">

			<div class="charity-checkout-card">
				<div class="charity-checkout-card__title"><?php echo esc_html( charity_checkout_setting( $settings, 'order_card_title', __( 'Order Summary', 'charity' ) ) ); ?></div>
				<div class="charity-checkout-card__divider"></div>
				<div class="charity-checkout-row"><span class="charity-checkout-row__label"><?php echo esc_html( charity_checkout_setting( $settings, 'order_number_label', __( 'Order Number', 'charity' ) ) ); ?></span><span class="charity-checkout-row__value">#1042</span></div>
				<div class="charity-checkout-row"><span class="charity-checkout-row__label"><?php echo esc_html( charity_checkout_setting( $settings, 'date_label', __( 'Date', 'charity' ) ) ); ?></span><span class="charity-checkout-row__value"><?php echo esc_html( date_i18n( get_option( 'date_format' ) ) ); ?></span></div>
				<div class="charity-checkout-row"><span class="charity-checkout-row__label"><?php echo esc_html( charity_checkout_setting( $settings, 'email_label', __( 'Email', 'charity' ) ) ); ?></span><span class="charity-checkout-row__value">jane@example.com</span></div>
				<div class="charity-checkout-row"><span class="charity-checkout-row__label"><?php echo esc_html( charity_checkout_setting( $settings, 'payment_method_label', __( 'Payment Method', 'charity' ) ) ); ?></span><span class="charity-checkout-row__value"><?php esc_html_e( 'Credit Card', 'charity' ); ?></span></div>
				<div class="charity-checkout-card__divider"></div>
				<div class="charity-checkout-row charity-checkout-row--total"><span class="charity-checkout-row__label"><?php echo esc_html( charity_checkout_setting( $settings, 'total_label', __( 'Total', 'charity' ) ) ); ?></span><span class="charity-checkout-row__value"><?php echo esc_html( $symbol . '400.00' ); ?></span></div>
			</div>

			<?php if ( 'yes' === ( $settings['show_items'] ?? 'yes' ) ) : ?>
				<div class="charity-checkout-card charity-order-received__items">
					<div class="charity-checkout-card__title"><?php echo esc_html( charity_checkout_setting( $settings, 'items_card_title', __( 'Order Items', 'charity' ) ) ); ?></div>
					<div class="charity-checkout-card__divider"></div>
					<div class="charity-order-received__item">
						<div class="charity-order-received__item-img charity-order-received__item-img--placeholder" aria-hidden="true">
							<svg viewBox="0 0 24 24" width="24" height="24"><path d="M4 7l1.5-3h13L20 7M4 7h16M4 7v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
						</div>
						<div class="charity-order-received__item-body">
							<span class="charity-order-received__item-title"><?php esc_html_e( 'Sample Product', 'charity' ); ?></span>
							<div class="charity-order-received__item-meta"><?php echo esc_html( sprintf( __( 'Qty: %d', 'charity' ), 2 ) ); ?></div>
						</div>
						<div class="charity-order-received__item-price"><?php echo esc_html( $symbol . '300.00' ); ?></div>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( 'yes' === ( $settings['show_billing'] ?? 'yes' ) ) : ?>
				<div class="charity-checkout-card">
					<div class="charity-checkout-card__title"><?php echo esc_html( charity_checkout_setting( $settings, 'billing_card_title', __( 'Billing Details', 'charity' ) ) ); ?></div>
					<div class="charity-checkout-card__divider"></div>
					<p class="charity-order-received__address"><?php esc_html_e( 'Jane Doe', 'charity' ); ?><br><?php esc_html_e( '1 Main St, Springfield, CA 90001', 'charity' ); ?><br><?php esc_html_e( 'United States', 'charity' ); ?></p>
					<p class="charity-order-received__address">+1 (555) 123-4567</p>
				</div>
			<?php endif; ?>

		</div>
	</div>
	<?php
}
