<?php
/**
 * The template for displaying search results.
 *
 * @package Charity
 */

get_header();
?>

<div class="site-container">
	<div class="site-main">

		<main class="content-area">

			<header class="page-header">
				<h1 class="page-title">
					<?php
					/* translators: %s: search query. */
					printf( esc_html__( 'Search results for: %s', 'charity' ), '<span>' . esc_html( get_search_query() ) . '</span>' );
					?>
				</h1>
			</header>

			<?php if ( have_posts() ) : ?>

				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/content' );
				endwhile;
				?>

				<?php the_posts_navigation(); ?>

			<?php else : ?>

				<p><?php esc_html_e( 'No results found. Try a different search.', 'charity' ); ?></p>
				<?php get_search_form(); ?>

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
