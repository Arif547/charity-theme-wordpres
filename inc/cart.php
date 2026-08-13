<?php
/**
 * Cart — Theme Builder wiring
 *
 * WooCommerce's Cart page is a real WP `page` whose slug is admin-
 * configurable (WooCommerce → Settings → Advanced), so it can't be targeted
 * by the normal page-{slug}.php template hierarchy. Same solution as
 * inc/checkout.php: hook `template_include`, check is_cart() directly, then
 * defer to the same locate+render Theme Builder engine used everywhere else
 * (see inc/theme-builder.php) — template type 'cart', condition 'wc_cart'
 * (already registered in charity_tb_conditions()).
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function charity_cart_template_include( $template ) {
	if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
		return $template;
	}
	if ( ! function_exists( 'charity_tb_locate_multi' ) || ! charity_tb_locate_multi( array( 'cart', 'custom' ) ) ) {
		return $template;
	}

	$override = get_template_directory() . '/template-parts/cart/cart-tb.php';
	return file_exists( $override ) ? $override : $template;
}
// Priority 19 — ahead of the checkout (20) and order-received (21) swaps, so
// the three WooCommerce page swaps run in the order a buyer meets them. The
// conditions are mutually exclusive either way; this just keeps them readable.
add_filter( 'template_include', 'charity_cart_template_include', 19 );
