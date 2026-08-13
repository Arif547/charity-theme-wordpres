<?php
/**
 * The template for displaying archive pages (post list — Home, Category,
 * Tag, Date, Author). Every visual choice comes from the Customizer's
 * "Blog Archive" section — see inc/customizer.php's charity_get_blog_
 * archive_settings(). A published "Blog Archive" Theme Builder template
 * overrides this entire file instead (see inc/archive-search-404.php's
 * charity_blog_archive_template_include()).
 *
 * @package Charity
 */

$charity_blog_settings = charity_get_blog_archive_settings();
$charity_has_sidebar    = charity_has_sidebar() && 'none' !== $charity_blog_settings['sidebar'];

get_header();
?>

<div class="site-container">
	<div class="charity-content-wrap<?php
		echo $charity_has_sidebar && 'left' === $charity_blog_settings['sidebar'] ? ' charity-content-wrap--sidebar-left' : '';
		echo ! $charity_has_sidebar ? ' charity-content-wrap--no-sidebar' : '';
	?> site-main">

		<main class="content-area">

			<header class="page-header">
				<?php
				the_archive_title( '<h1 class="page-title">', '</h1>' );
				the_archive_description( '<div class="archive-description">', '</div>' );
				?>
			</header>

			<?php if ( have_posts() ) : ?>

				<div class="<?php echo 'grid' === $charity_blog_settings['layout'] ? 'charity-blog-grid' : 'charity-blog-list'; ?>"
					<?php if ( 'grid' === $charity_blog_settings['layout'] ) : ?>
						style="--charity-blog-cols: <?php echo esc_attr( $charity_blog_settings['columns'] ); ?>;"
					<?php endif; ?>
				>
					<?php
					while ( have_posts() ) :
						the_post();
						get_template_part( 'template-parts/content' );
					endwhile;
					?>
				</div>

				<?php the_posts_navigation(); ?>

			<?php else : ?>

				<p><?php esc_html_e( 'Nothing found.', 'charity' ); ?></p>

			<?php endif; ?>

		</main><!-- .content-area -->

		<?php if ( $charity_has_sidebar ) : ?>
			<?php get_sidebar(); ?>
		<?php endif; ?>

	</div><!-- .charity-content-wrap -->
</div><!-- .site-container -->

<?php
get_footer();
