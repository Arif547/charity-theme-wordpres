<?php
/**
 * Renders a "Search Results" Theme Builder template in place of the
 * default search.php content. Only ever loaded via
 * charity_search_template_include() (see inc/archive-search-404.php),
 * which has already confirmed a matching, published Search Results
 * template exists.
 *
 * @package Charity
 */

get_header();
charity_tb_render( charity_tb_locate_multi( array( 'search', 'custom' ) ) );
get_footer();
