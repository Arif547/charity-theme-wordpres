<?php
/**
 * Donations — routes the Donate Button popup, the Campaign "Donate Now"
 * button, and the Donation Amount Selector widget through a single real
 * WooCommerce product, so a donation is an actual paid order: the
 * customer's chosen amount overrides that product's price in the cart,
 * WooCommerce's own checkout (inc/checkout-render.php) takes payment
 * exactly like it would for any other product, and — if the donation was
 * started from a Campaign — that campaign's "raised" total and donor
 * count update automatically once the order completes.
 *
 * Nothing here reimplements payment or order handling; it only hooks into
 * WooCommerce's own cart/order pipeline (add_cart_item_data, before_
 * calculate_totals, order line items, order status transitions).
 *
 * One-time donations only — recurring/monthly billing would need the
 * WooCommerce Subscriptions extension, out of scope here.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ==================================================================
 * 1. The "Donation" product — created once, reused after that.
 * ================================================================== */

/**
 * Find (or create, the first time it's needed) the hidden WooCommerce
 * product every donation adds to the cart. Its own price is never
 * actually charged — woocommerce_before_calculate_totals below always
 * overrides it with the customer's chosen amount — so $1 is just a
 * harmless placeholder WooCommerce requires every product to have.
 *
 * @return int Product ID, or 0 if WooCommerce isn't active.
 */
function charity_donation_get_product_id() {
	if ( ! class_exists( 'WC_Product_Simple' ) ) {
		return 0;
	}

	$stored_id = (int) get_option( 'charity_donation_product_id' );
	if ( $stored_id && 'product' === get_post_type( $stored_id ) ) {
		return $stored_id;
	}

	// Fall back to an SKU lookup — covers the option having been lost
	// (e.g. a database restore) without creating a duplicate product.
	$existing_id = wc_get_product_id_by_sku( 'charity-donation' );
	if ( $existing_id ) {
		update_option( 'charity_donation_product_id', $existing_id );
		return $existing_id;
	}

	$product = new WC_Product_Simple();
	$product->set_name( __( 'Donation', 'charity' ) );
	$product->set_sku( 'charity-donation' );
	$product->set_regular_price( '1' );
	$product->set_price( '1' );
	$product->set_virtual( true );
	$product->set_catalog_visibility( 'hidden' ); // Never appears in shop/search — only reachable via the donate flow's own add-to-cart link.
	$product->set_status( 'publish' );
	$product->set_sold_individually( true ); // One donation per cart line — a second donation is a second line, not a merged quantity.
	$product_id = $product->save();

	if ( $product_id ) {
		update_option( 'charity_donation_product_id', $product_id );
	}

	return $product_id;
}

/**
 * The minimum a donation amount is allowed to be, in the store's own
 * currency unit. Checks, in order: the campaign's own override (Campaign
 * Details meta box → Fundraising → "Minimum Donation"), then the site-wide
 * setting (Customize → Fundraising → Donation Settings) if enabled, then
 * falls back to a bare technical floor of 1 so a tampered/zero amount can
 * never reach the cart even with the site-wide minimum turned off.
 *
 * @param int $campaign_id Optional charity_campaign post ID.
 */
function charity_donation_min_amount( $campaign_id = 0 ) {
	if ( $campaign_id && function_exists( 'charity_campaign_get_min_donation' ) ) {
		$campaign_min = charity_campaign_get_min_donation( $campaign_id );
		if ( $campaign_min > 0 ) {
			return $campaign_min;
		}
	}
	if ( ! get_theme_mod( 'charity_donation_min_enabled', false ) ) {
		return 1.0;
	}
	return max( 1.0, (float) get_theme_mod( 'charity_donation_min_amount', 5 ) );
}

/**
 * The message shown when a donation amount falls below
 * charity_donation_min_amount() — %s in the Customizer text is replaced
 * with the formatted minimum amount.
 */
function charity_donation_min_message( $min_amount ) {
	$template = get_theme_mod( 'charity_donation_min_message', __( 'Please enter at least %s to donate.', 'charity' ) );
	if ( false === strpos( $template, '%s' ) ) {
		$template .= ' %s';
	}
	return sprintf( $template, charity_campaign_format_money( $min_amount ) );
}

/**
 * The extra amount to add on top of a donation when the donor checks
 * "Cover the transaction fee" (Customize → Fundraising → Donation
 * Settings) — a percentage of the base amount, or a flat amount.
 */
function charity_donation_calc_fee( $base_amount ) {
	if ( ! get_theme_mod( 'charity_donation_fee_enabled', false ) ) {
		return 0.0;
	}
	$type   = get_theme_mod( 'charity_donation_fee_type', 'percent' );
	$amount = (float) get_theme_mod( 'charity_donation_fee_amount', 3 );
	if ( 'fixed' === $type ) {
		return max( 0, $amount );
	}
	return round( $base_amount * ( max( 0, $amount ) / 100 ), 2 );
}

/* ==================================================================
 * 2. URL builder — every donate trigger (popup, Amount Selector) links
 * through this so the query args stay identical everywhere.
 * ================================================================== */

/**
 * Build the URL a donate form/link should submit to: WooCommerce's own
 * `add-to-cart` query param does the actual cart add on page load; the
 * extra `donation_amount` / `campaign_id` args are read back out by
 * charity_donation_capture_cart_item_data() below.
 *
 * @param float $amount      Donation amount (already validated by the caller).
 * @param int   $campaign_id Optional charity_campaign post ID.
 * @return string
 */
function charity_donation_build_url( $amount, $campaign_id = 0 ) {
	$product_id = charity_donation_get_product_id();
	if ( ! $product_id ) {
		return '';
	}

	$args = array(
		'add-to-cart'      => $product_id,
		'quantity'         => 1,
		'donation_amount'  => max( charity_donation_min_amount( $campaign_id ), (float) $amount ),
	);
	if ( $campaign_id ) {
		$args['campaign_id'] = (int) $campaign_id;
	}

	return add_query_arg( $args, home_url( '/' ) );
}

/* ==================================================================
 * 3. Cart — capture the amount/campaign, override the price, show both
 * in the cart/checkout line item.
 * ================================================================== */

function charity_donation_capture_cart_item_data( $cart_item_data, $product_id ) {
	if ( (int) $product_id !== charity_donation_get_product_id() ) {
		return $cart_item_data;
	}

	$campaign_id = 0;
	if ( ! empty( $_REQUEST['campaign_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- standard WC add-to-cart request, not a state-changing admin action.
		$maybe_campaign_id = absint( $_REQUEST['campaign_id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'charity_campaign' === get_post_type( $maybe_campaign_id ) ) {
			$campaign_id                           = $maybe_campaign_id;
			$cart_item_data['charity_campaign_id'] = $campaign_id;
		}
	}

	if ( isset( $_REQUEST['donation_amount'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		// Still clamped here too, as a hard safety net, on top of
		// charity_donation_validate_add_to_cart() below rejecting a
		// below-minimum amount before it ever reaches this point in the
		// normal flow — this is only a last-resort backstop.
		$amount = max( charity_donation_min_amount( $campaign_id ), (float) $_REQUEST['donation_amount'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$cart_item_data['charity_donation_amount'] = $amount;

		// The fee (if the donor opted to cover it) is computed here, from
		// the site's own Customizer settings — never trusted from the
		// client — and kept as a separate line from the donation amount so
		// campaign crediting (charity_donation_credit_campaign() below)
		// only ever counts the actual donation, not the processing-fee
		// top-up, even though both are charged together as one price.
		$cart_item_data['charity_donation_fee'] = ! empty( $_REQUEST['cover_fee'] ) ? charity_donation_calc_fee( $amount ) : 0.0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		// Forces a distinct cart line per amount so WooCommerce doesn't
		// merge two different donation amounts into one "quantity: 2" row.
		$cart_item_data['unique_key'] = md5( microtime() . wp_rand() );
	}

	if ( ! empty( $_REQUEST['anonymous'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$cart_item_data['charity_donation_anonymous'] = 1;
	}

	return $cart_item_data;
}
add_filter( 'woocommerce_add_cart_item_data', 'charity_donation_capture_cart_item_data', 10, 2 );

/**
 * Rejects — rather than silently clamping — an add-to-cart request whose
 * donation amount falls below the applicable minimum (campaign override or
 * site-wide setting), with a clear message. This is what actually stops a
 * too-low donation; the clamp still inside charity_donation_capture_cart_
 * item_data() above is only a last-resort backstop in case this filter is
 * ever bypassed.
 */
function charity_donation_validate_add_to_cart( $passed, $product_id ) {
	if ( (int) $product_id !== charity_donation_get_product_id() || ! isset( $_REQUEST['donation_amount'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check ahead of the add-to-cart itself.
		return $passed;
	}
	$amount      = (float) $_REQUEST['donation_amount']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$campaign_id = ! empty( $_REQUEST['campaign_id'] ) ? absint( $_REQUEST['campaign_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$min         = charity_donation_min_amount( $campaign_id );
	if ( $amount < $min ) {
		wc_add_notice( charity_donation_min_message( $min ), 'error' );
		return false;
	}
	return $passed;
}
add_filter( 'woocommerce_add_to_cart_validation', 'charity_donation_validate_add_to_cart', 10, 2 );

function charity_donation_override_price( $cart ) {
	if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
		return;
	}
	foreach ( $cart->get_cart() as $cart_item ) {
		if ( isset( $cart_item['charity_donation_amount'] ) ) {
			$fee = isset( $cart_item['charity_donation_fee'] ) ? (float) $cart_item['charity_donation_fee'] : 0.0;
			$cart_item['data']->set_price( (float) $cart_item['charity_donation_amount'] + $fee );
		}
	}
}
add_action( 'woocommerce_before_calculate_totals', 'charity_donation_override_price' );

function charity_donation_cart_item_display( $item_data, $cart_item ) {
	if ( isset( $cart_item['charity_donation_amount'] ) ) {
		$item_data[] = array(
			'name'  => __( 'Donation Amount', 'charity' ),
			'value' => wp_strip_all_tags( wc_price( $cart_item['charity_donation_amount'] ) ),
		);
	}
	if ( ! empty( $cart_item['charity_donation_fee'] ) ) {
		$item_data[] = array(
			'name'  => __( 'Transaction Fee Covered', 'charity' ),
			'value' => wp_strip_all_tags( wc_price( $cart_item['charity_donation_fee'] ) ),
		);
	}
	if ( ! empty( $cart_item['charity_campaign_id'] ) ) {
		$item_data[] = array(
			'name'  => __( 'Campaign', 'charity' ),
			'value' => esc_html( get_the_title( $cart_item['charity_campaign_id'] ) ),
		);
	}
	if ( ! empty( $cart_item['charity_donation_anonymous'] ) ) {
		$item_data[] = array(
			'name'  => __( 'Anonymous', 'charity' ),
			'value' => __( 'Yes', 'charity' ),
		);
	}
	return $item_data;
}
add_filter( 'woocommerce_get_item_data', 'charity_donation_cart_item_display', 10, 2 );

/**
 * Skip the cart page — a donation goes straight to checkout, same as
 * clicking "Buy Now" would on most donation-focused sites.
 *
 * WooCommerce's own woocommerce_add_to_cart_redirect filter passes a
 * second arg ($adding_to_cart, from class-wc-form-handler.php), but it's
 * NOT the product ID/object being added — it's an internal add-to-cart
 * handler result, so it's ignored here; the actual product being added is
 * read straight from the same $_REQUEST['add-to-cart'] WooCommerce itself
 * just used to decide what to add.
 */
function charity_donation_redirect_to_checkout( $url ) {
	// charity_donation_validate_add_to_cart() rejected the amount (below
	// minimum) and queued an error notice — don't send the donor on to an
	// empty checkout, let WooCommerce's own redirect (back to wherever they
	// were) show that notice instead.
	if ( function_exists( 'wc_notice_count' ) && wc_notice_count( 'error' ) > 0 ) {
		return $url;
	}
	if ( isset( $_REQUEST['donation_amount'], $_REQUEST['add-to-cart'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only redirect decision, not a state change.
		&& (int) $_REQUEST['add-to-cart'] === charity_donation_get_product_id() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return wc_get_checkout_url();
	}
	return $url;
}
add_filter( 'woocommerce_add_to_cart_redirect', 'charity_donation_redirect_to_checkout', 10, 1 );

/* ==================================================================
 * 4. Order — persist the amount/campaign onto the order line item so
 * they survive after the cart is cleared, then credit the campaign.
 * ================================================================== */

function charity_donation_save_order_item_meta( $item, $cart_item_key, $values, $order ) {
	if ( isset( $values['charity_donation_amount'] ) ) {
		$item->add_meta_data( '_charity_donation_amount', $values['charity_donation_amount'], true );
	}
	if ( ! empty( $values['charity_donation_fee'] ) ) {
		$item->add_meta_data( '_charity_donation_fee', $values['charity_donation_fee'], true );
	}
	if ( ! empty( $values['charity_donation_anonymous'] ) ) {
		$item->add_meta_data( '_charity_donation_anonymous', 1, true );
	}
	if ( ! empty( $values['charity_campaign_id'] ) ) {
		$item->add_meta_data( '_charity_campaign_id', $values['charity_campaign_id'], true );
		$item->add_meta_data( __( 'Campaign', 'charity' ), get_the_title( $values['charity_campaign_id'] ) );
	}
}
add_action( 'woocommerce_checkout_create_order_line_item', 'charity_donation_save_order_item_meta', 10, 4 );

/**
 * Credit every campaign-linked donation line item in this order to that
 * campaign's raised total / donor count — once. Hooked to both
 * "processing" and "completed" since which one a given payment gateway
 * actually reaches varies (e.g. many mark paid orders "processing", not
 * "completed"); the `_charity_campaign_credited` order meta flag stops a
 * second transition (processing → completed) from double-crediting it.
 */
function charity_donation_credit_campaign( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || $order->get_meta( '_charity_campaign_credited' ) ) {
		return;
	}

	$credited_any = false;
	foreach ( $order->get_items() as $item ) {
		$campaign_id = (int) $item->get_meta( '_charity_campaign_id' );
		$amount      = (float) $item->get_meta( '_charity_donation_amount' );
		if ( ! $campaign_id || $amount <= 0 || 'charity_campaign' !== get_post_type( $campaign_id ) ) {
			continue;
		}

		$raised = charity_campaign_get_raised( $campaign_id ) + $amount;
		$donors = charity_campaign_get_donor_count( $campaign_id ) + 1;
		update_post_meta( $campaign_id, '_charity_campaign_raised', $raised );
		update_post_meta( $campaign_id, '_charity_campaign_donor_count', $donors );
		$credited_any = true;
	}

	if ( $credited_any ) {
		$order->update_meta_data( '_charity_campaign_credited', 1 );
		$order->save();
	}
}
add_action( 'woocommerce_order_status_processing', 'charity_donation_credit_campaign' );
add_action( 'woocommerce_order_status_completed', 'charity_donation_credit_campaign' );

/* ==================================================================
 * 5. Shared "Donate" popup — one instance in the footer of every
 * frontend page (cheap, inert markup when nothing opens it), driven by
 * any element carrying data-charity-donate-trigger (see
 * assets/js/donate-modal.js). Any widget/template can open it: the
 * Donate Button widget's "Open Donation Popup" mode, and the Campaign
 * Card / single-campaign "Donate Now" button.
 * ================================================================== */

function charity_donation_render_modal() {
	if ( is_admin() || ! charity_donation_get_product_id() ) {
		return;
	}
	$product_id      = charity_donation_get_product_id();
	$anonymous_on    = get_theme_mod( 'charity_donation_anonymous_enabled', true );
	$anonymous_label = get_theme_mod( 'charity_donation_anonymous_label', __( 'Donate anonymously', 'charity' ) );
	$fee_on          = get_theme_mod( 'charity_donation_fee_enabled', false );
	$fee_label       = get_theme_mod( 'charity_donation_fee_label', __( "I'll cover the transaction fee so 100% of my donation goes to the cause", 'charity' ) );
	?>
	<div id="charity-donate-modal" class="charity-donate-modal" hidden>
		<div class="charity-donate-modal__overlay" data-charity-donate-close></div>
		<div class="charity-donate-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="charity-donate-modal-title">
			<button type="button" class="charity-donate-modal__close" data-charity-donate-close aria-label="<?php esc_attr_e( 'Close', 'charity' ); ?>">&times;</button>

			<h2 id="charity-donate-modal-title" class="charity-donate-modal__title"><?php esc_html_e( 'Make a Donation', 'charity' ); ?></h2>
			<p class="charity-donate-modal__subtitle" hidden></p>

			<form class="charity-donate-modal__form" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( $product_id ); ?>">
				<input type="hidden" name="quantity" value="1">
				<input type="hidden" name="donation_amount" class="charity-donate-modal__amount-field" value="">
				<input type="hidden" name="campaign_id" class="charity-donate-modal__campaign-field" value="">

				<div class="charity-donate-modal__tiles" role="radiogroup" aria-label="<?php esc_attr_e( 'Donation amount', 'charity' ); ?>"></div>

				<div class="charity-donate-modal__custom-wrap">
					<label for="charity-donate-modal-custom" class="screen-reader-text"><?php esc_html_e( 'Custom amount', 'charity' ); ?></label>
					<input type="number" min="<?php echo esc_attr( charity_donation_min_amount() ); ?>" step="1" id="charity-donate-modal-custom" class="charity-donate-modal__custom-input" placeholder="<?php esc_attr_e( 'Custom amount', 'charity' ); ?>">
				</div>

				<p class="charity-donate-modal__error" role="alert" hidden></p>

				<?php if ( $fee_on ) : ?>
					<label class="charity-donate-modal__checkbox-row">
						<input type="checkbox" name="cover_fee" value="1" class="charity-donate-modal__fee-checkbox">
						<span><?php echo esc_html( $fee_label ); ?><span class="charity-donate-modal__fee-amount"></span></span>
					</label>
				<?php endif; ?>

				<?php if ( $anonymous_on ) : ?>
					<label class="charity-donate-modal__checkbox-row">
						<input type="checkbox" name="anonymous" value="1">
						<span><?php echo esc_html( $anonymous_label ); ?></span>
					</label>
				<?php endif; ?>

				<button type="submit" class="charity-donate-modal__submit" disabled><?php esc_html_e( 'Donate', 'charity' ); ?></button>
			</form>
		</div>
	</div>
	<?php
}
add_action( 'wp_footer', 'charity_donation_render_modal' );

/**
 * The modal is injected site-wide via wp_footer above (not tied to one
 * widget's get_script_depends()), so its CSS/JS need their own explicit
 * enqueue too — registered in inc/elementor-registry.php's
 * charity_register_widget_assets() (priority 5), so this runs after that.
 */
function charity_donation_enqueue_assets() {
	if ( is_admin() || ! charity_donation_get_product_id() ) {
		return;
	}
	wp_enqueue_style( 'charity-donate-modal' );
	wp_enqueue_script( 'charity-donate-modal' );

	// Fee type/amount + the default min-amount message template: JS needs
	// these to compute the live "cover the fee" total and to show the
	// same admin-worded message as the server-side rejection, without a
	// round-trip, for the common case where the amount is typed and the
	// donor never actually submits a too-low value.
	wp_localize_script( 'charity-donate-modal', 'charityDonateData', array(
		'minAmount'    => charity_donation_min_amount(),
		'minMessage'   => charity_donation_min_message( charity_donation_min_amount() ),
		'minMessageRaw' => get_theme_mod( 'charity_donation_min_message', __( 'Please enter at least %s to donate.', 'charity' ) ),
		'feeEnabled'   => (bool) get_theme_mod( 'charity_donation_fee_enabled', false ),
		'feeType'      => get_theme_mod( 'charity_donation_fee_type', 'percent' ),
		'feeAmount'    => (float) get_theme_mod( 'charity_donation_fee_amount', 3 ),
		'currencySymbol' => function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '$',
	) );
}
add_action( 'wp_enqueue_scripts', 'charity_donation_enqueue_assets', 10 );
