<?php
/**
 * Renders a "Single Product" Theme Builder template in place of
 * WooCommerce's own single-product.php. Only ever loaded via
 * charity_product_template_include() (see inc/product.php), which has
 * already confirmed a matching, published Single Product template exists.
 *
 * get_header( 'shop' ) / get_footer( 'shop' ) — same shop-specific header/
 * footer slug WooCommerce's own single-product.php uses, so a theme that
 * registers header-shop.php/footer-shop.php template parts still gets them
 * here; this theme doesn't, so both fall back to the normal header/footer.
 */

get_header( 'shop' );
charity_tb_render( charity_tb_locate_multi( array( 'product', 'custom' ) ) );
get_footer( 'shop' );
