<?php
/**
 * WooCommerce `cart/cart-totals.php` override.
 *
 * Loaded only through charity_cart_totals_template_override() (see
 * inc/cart-render.php), which points WooCommerce's own wc_get_template()
 * at this file once the Cart widget has rendered for the current visitor.
 * Its whole job is to keep the DESIGNED totals card in place when
 * WooCommerce refreshes totals over AJAX (shipping calculator, coupon
 * apply/remove, item removal) — without it, `div.cart_totals` would be
 * replaced with WooCommerce's default markup mid-session.
 *
 * Settings come from the WC session stash rather than an Elementor widget
 * instance, because these AJAX requests have no widget instance to read.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( function_exists( 'charity_cart_render_totals' ) && function_exists( 'charity_cart_get_stored_settings' ) ) {
	$charity_cart_settings = charity_cart_get_stored_settings();
	charity_cart_render_totals( is_array( $charity_cart_settings ) ? $charity_cart_settings : array() );
}
