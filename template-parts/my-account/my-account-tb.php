<?php
/**
 * Renders a "My Account" Theme Builder template in place of the default
 * WooCommerce My Account page content. Only ever loaded via
 * charity_my_account_template_include() (see inc/my-account.php), which has
 * already confirmed a matching, published My Account template exists.
 *
 * Honors the WC My Account page's own Elementor "Page Layout" setting —
 * unlike Checkout/Order Received (which always keep the theme header and
 * footer), picking "Elementor Canvas" here truly removes them, replicating
 * Elementor's own canvas.php shell (bare doctype/head/body via wp_head()/
 * wp_body_open()/wp_footer(), no header.php/footer.php) since this file
 * otherwise bypasses the normal template_include flow Elementor's canvas
 * template would have used.
 *
 * @package Charity
 */

$charity_my_account_page_id = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'myaccount' ) : 0;
$charity_my_account_canvas  = $charity_my_account_page_id
	&& 'elementor_canvas' === get_page_template_slug( $charity_my_account_page_id );

if ( $charity_my_account_canvas ) :
	?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
	<?php charity_tb_render( charity_tb_locate_multi( array( 'my_account', 'custom' ) ) ); ?>
<?php wp_footer(); ?>
</body>
</html>
	<?php
else :
	get_header();
	charity_tb_render( charity_tb_locate_multi( array( 'my_account', 'custom' ) ) );
	get_footer();
endif;
