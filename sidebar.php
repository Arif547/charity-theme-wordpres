<?php
/**
 * The sidebar containing the main widget area.
 *
 * @package Charity
 */

if ( ! is_active_sidebar( 'sidebar-1' ) ) {
	return;
}
?>

<aside class="widget-area" aria-label="<?php esc_attr_e( 'Sidebar', 'charity' ); ?>">
	<?php dynamic_sidebar( 'sidebar-1' ); ?>
</aside><!-- .widget-area -->
