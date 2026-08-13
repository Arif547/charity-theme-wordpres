<?php
/**
 * Renders a "Checkout" Theme Builder template in place of the default
 * WooCommerce Checkout page content. Only ever loaded via
 * charity_checkout_template_include() (see inc/checkout.php), which has
 * already confirmed a matching, published Checkout template exists.
 *
 * @package Charity
 */

get_header();
charity_tb_render( charity_tb_locate_multi( array( 'checkout', 'custom' ) ) );
get_footer();
