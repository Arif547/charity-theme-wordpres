<?php
/**
 * The template for displaying 404 (not found) pages.
 *
 * @package Charity
 */

get_header();
?>

<div class="site-container">
	<div class="site-main">

		<main class="content-area">
			<section class="error-404">
				<h1 class="page-title"><?php esc_html_e( 'Page not found', 'charity' ); ?></h1>
				<p><?php esc_html_e( 'The page you requested could not be found. Try a search instead.', 'charity' ); ?></p>
				<?php get_search_form(); ?>
			</section>
		</main><!-- .content-area -->

	</div><!-- .site-main -->
</div><!-- .site-container -->

<?php
get_footer();
