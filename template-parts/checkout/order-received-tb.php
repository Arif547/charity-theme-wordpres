<?php
/**
 * Renders an "Order Received" Theme Builder template in place of the
 * default WooCommerce thank-you page content. Only ever loaded via
 * charity_order_received_template_include() (see inc/checkout.php), which
 * has already confirmed a matching, published Order Received template
 * exists.
 *
 * @package Charity
 */

get_header();
charity_tb_render( charity_tb_locate_multi( array( 'order_received', 'custom' ) ) );
get_footer();
