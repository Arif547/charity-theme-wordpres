<?php
/**
 * Single Product — Theme Builder wiring
 *
 * The theme ships no `single-product.php` of its own, so WooCommerce's own
 * `WC_Template_Loader::template_loader()` (hooked to `template_include` at
 * its default priority 10) resolves this request to its own bundled
 * `single-product.php` first. This filter runs after it (priority 18 — see
 * the note below), receives that already-resolved $template, and swaps in
 * the Theme Builder override only when one is actually published; otherwise
 * it returns WooCommerce's own template unchanged. Same
 * charity_tb_locate_multi()-based swap every other Theme Builder wiring file
 * uses (see inc/checkout.php, inc/cart.php).
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function charity_product_template_include( $template ) {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return $template;
	}
	if ( ! function_exists( 'charity_tb_locate_multi' ) || ! charity_tb_locate_multi( array( 'product', 'custom' ) ) ) {
		return $template;
	}

	$override = get_template_directory() . '/template-parts/product/product-tb.php';
	return file_exists( $override ) ? $override : $template;
}
// Priority 18 — ahead of Cart (19) / Checkout (20) / Order Received (21), so
// the four WooCommerce page swaps run in the order a buyer meets them.
add_filter( 'template_include', 'charity_product_template_include', 18 );
