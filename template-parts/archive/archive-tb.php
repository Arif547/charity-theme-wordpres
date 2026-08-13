<?php
/**
 * Renders an "Archive" Theme Builder template in place of the
 * default archive.php content. Only ever loaded via
 * charity_archive_template_include() (see inc/archive-search-404.php),
 * which has already confirmed a matching, published Archive
 * template exists.
 *
 * @package Charity
 */

get_header();
charity_tb_render( charity_tb_locate_multi( array( 'archive', 'custom' ) ) );
get_footer();
