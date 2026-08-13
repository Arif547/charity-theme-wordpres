<?php
/**
 * The template for displaying single pages.
 *
 * Drops the sidebar and width constraint automatically on Elementor pages.
 *
 * @package Charity
 */

get_header();

$charity_is_elementor  = charity_is_elementor_page();
$charity_content_class = $charity_is_elementor ? 'content-area content-area--full' : 'content-area';
?>

<div class="site-container">
	<div class="site-main">

		<main class="<?php echo esc_attr( $charity_content_class ); ?>">
			<?php
			while ( have_posts() ) :
				the_post();
				?>

				<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry' ); ?>>

					<?php if ( ! $charity_is_elementor ) : ?>
						<header class="entry-header">
							<h1 class="entry-title"><?php the_title(); ?></h1>
						</header>
					<?php endif; ?>

					<div class="entry-content">
						<?php
						the_content();

						wp_link_pages(
							array(
								'before' => '<div class="page-links">' . esc_html__( 'Pages:', 'charity' ),
								'after'  => '</div>',
							)
						);
						?>
					</div><!-- .entry-content -->

				</article>

				<?php
				if ( comments_open() || get_comments_number() ) {
					comments_template();
				}
				?>

			<?php endwhile; ?>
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
