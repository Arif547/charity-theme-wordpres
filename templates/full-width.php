<?php
/**
 * Template Name: Full Width
 *
 * No sidebar, no width constraint — ideal for Elementor pages.
 *
 * @package Charity
 */

get_header();
?>

<div class="site-main site-main--full">
	<main class="content-area content-area--full">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry entry--full' ); ?>>
				<div class="entry-content">
					<?php the_content(); ?>
				</div>
			</article>
		<?php endwhile; ?>
	</main><!-- .content-area -->
</div><!-- .site-main -->

<?php
get_footer();
