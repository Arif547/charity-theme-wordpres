<?php
/**
 * Renders a "404 Page" Theme Builder template in place of the default
 * 404.php content. Only ever loaded via charity_404_template_include()
 * (see inc/archive-search-404.php), which has already confirmed a
 * matching, published 404 Page template exists.
 *
 * @package Charity
 */

get_header();
charity_tb_render( charity_tb_locate_multi( array( 'error', 'custom' ) ) );
get_footer();
