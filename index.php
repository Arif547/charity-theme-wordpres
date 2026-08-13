<?php
/**
 * The main template file.
 *
 * @package Charity
 */

get_header();
?>

<div class="site-container">
	<div class="site-main">

		<main class="content-area">
			<?php if ( have_posts() ) : ?>

				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/content' );
				endwhile;
				?>

				<?php the_posts_navigation(); ?>

			<?php else : ?>

				<p><?php esc_html_e( 'Nothing found.', 'charity' ); ?></p>

			<?php endif; ?>
		</main><!-- .content-area -->

		<?php
		if ( charity_has_sidebar() ) {
			get_sidebar();
		}
		?>

	</div><!-- .site-main -->
</div><!-- .site-container -->

<?php
get_footer();
