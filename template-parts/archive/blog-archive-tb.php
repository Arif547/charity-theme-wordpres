<?php
/**
 * Renders a "Blog Archive" Theme Builder template in place of the
 * default archive.php content for the blog index / post category / tag /
 * date / author archives. Only ever loaded via
 * charity_blog_archive_template_include() (see inc/archive-search-404.php),
 * which has already confirmed a matching, published Blog Archive
 * template exists.
 *
 * @package Charity
 */

get_header();
charity_tb_render( charity_tb_locate_multi( array( 'blog_archive', 'custom' ) ) );
get_footer();
