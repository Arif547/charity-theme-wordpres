<?php
/**
 * Renders a "Cart" Theme Builder template in place of the default
 * WooCommerce Cart page content. Only ever loaded via
 * charity_cart_template_include() (see inc/cart.php), which has already
 * confirmed a matching, published Cart template exists.
 *
 * @package Charity
 */

get_header();
charity_tb_render( charity_tb_locate_multi( array( 'cart', 'custom' ) ) );
get_footer();
