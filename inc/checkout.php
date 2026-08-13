<?php
/**
 * Checkout — Theme Builder wiring
 *
 * WooCommerce's Checkout page is a real WP `page` whose slug is admin-
 * configurable (WooCommerce → Settings → Advanced), so it can't be targeted
 * by the normal page-{slug}.php template-hierarchy. Instead this hooks
 * `template_include` and checks is_checkout() directly, then defers to
 * the same locate+render Theme Builder engine used everywhere else (see
 * inc/theme-builder.php) — template type 'checkout', condition
 * 'wc_checkout' (already registered in charity_tb_conditions()).
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function charity_checkout_template_include( $template ) {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
		return $template;
	}

	// The Thank You / order-received view is a different page's job (order
	// confirmation, not the checkout form) — has its own Theme Builder type
	// ('order_received', see below), never the 'checkout' one, even though
	// is_checkout() is also true for it.
	if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
		return $template;
	}
	if ( ! function_exists( 'charity_tb_locate_multi' ) || ! charity_tb_locate_multi( array( 'checkout', 'custom' ) ) ) {
		return $template;
	}

	$override = get_template_directory() . '/template-parts/checkout/checkout-tb.php';
	return file_exists( $override ) ? $override : $template;
}
add_filter( 'template_include', 'charity_checkout_template_include', 20 );

/**
 * Same idea as the checkout swap above, but for the "Thank you" / order-
 * received page — its own Theme Builder type so it can be designed
 * separately from the checkout form itself. Falls back to WooCommerce's
 * own native thank-you output (still rendered inside the Checkout
 * widget's endpoint passthrough — see charity_checkout_render_endpoint())
 * when no 'order_received' template has been published.
 */
function charity_order_received_template_include( $template ) {
	if ( ! function_exists( 'is_order_received_page' ) || ! is_order_received_page() ) {
		return $template;
	}
	if ( ! function_exists( 'charity_tb_locate_multi' ) || ! charity_tb_locate_multi( array( 'order_received', 'custom' ) ) ) {
		return $template;
	}

	$override = get_template_directory() . '/template-parts/checkout/order-received-tb.php';
	return file_exists( $override ) ? $override : $template;
}
add_filter( 'template_include', 'charity_order_received_template_include', 21 );
