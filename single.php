<?php
/**
 * The template for displaying a single post.
 *
 * When a "Single Post" Theme Builder template matches this post (Charity →
 * Theme Builder → Add New → Single Post), it replaces the article markup
 * below entirely — same locate+render engine already used for the Header
 * and Footer (see inc/theme-builder.php, inc/elementor.php), just applied
 * to the content area instead. Falls back to the theme's own layout below
 * — every visual/toggle choice in that fallback comes from the
 * Customizer's "Single Post" section (inc/customizer.php's
 * charity_get_single_post_settings()) — when no template matches.
 *
 * @package Charity
 */

get_header();

while ( have_posts() ) :
	the_post();

	$charity_sp_rendered = function_exists( 'charity_tb_locate_multi' )
		? charity_tb_render( charity_tb_locate_multi( array( 'single_post', 'custom' ) ) )
		: false;

	if ( ! $charity_sp_rendered ) :
		$charity_s          = charity_get_single_post_settings();
		$charity_has_sidebar = charity_has_sidebar() && 'none' !== $charity_s['sidebar'];
		?>
		<div class="site-container">
			<div class="charity-content-wrap<?php
				echo $charity_has_sidebar && 'left' === $charity_s['sidebar'] ? ' charity-content-wrap--sidebar-left' : '';
				echo ! $charity_has_sidebar ? ' charity-content-wrap--no-sidebar' : '';
			?> site-main">

				<main class="content-area">

					<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry' ); ?>>

						<header class="charity-single-header entry-header">
							<?php if ( $charity_s['show_categories'] ) :
								$charity_cats = get_the_category();
								if ( ! empty( $charity_cats ) ) :
									?>
									<div class="charity-single-cats">
										<?php foreach ( $charity_cats as $charity_cat ) : ?>
											<a href="<?php echo esc_url( get_category_link( $charity_cat->term_id ) ); ?>"><?php echo esc_html( $charity_cat->name ); ?></a>
										<?php endforeach; ?>
									</div>
								<?php endif;
							endif; ?>

							<h1 class="charity-single-title entry-title"><?php the_title(); ?></h1>

							<?php if ( $charity_s['show_date'] || $charity_s['show_author'] ) : ?>
								<div class="charity-single-meta entry-meta">
									<?php if ( $charity_s['show_date'] ) : ?>
										<span class="posted-on"><?php echo esc_html( get_the_date() ); ?></span>
									<?php endif; ?>
									<?php if ( $charity_s['show_date'] && $charity_s['show_author'] ) : ?>
										<span class="sep" aria-hidden="true">&middot;</span>
									<?php endif; ?>
									<?php if ( $charity_s['show_author'] ) : ?>
										<span class="byline"><?php the_author(); ?></span>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</header>

						<?php if ( $charity_s['show_image'] && has_post_thumbnail() ) : ?>
							<div class="charity-single-thumbnail entry-thumbnail">
								<?php the_post_thumbnail( 'large' ); ?>
							</div>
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

						<?php if ( $charity_s['show_tags'] ) :
							$charity_tags = get_the_tags();
							if ( $charity_tags && ! is_wp_error( $charity_tags ) ) :
								?>
								<footer class="charity-single-tags entry-footer">
									<?php foreach ( $charity_tags as $charity_tag ) : ?>
										<a href="<?php echo esc_url( get_tag_link( $charity_tag->term_id ) ); ?>">#<?php echo esc_html( $charity_tag->name ); ?></a>
									<?php endforeach; ?>
								</footer>
							<?php endif;
						endif; ?>

						<?php if ( $charity_s['show_author_box'] ) :
							$charity_bio = get_the_author_meta( 'description' );
							if ( $charity_bio ) :
								?>
								<div class="charity-author-box">
									<div class="charity-author-box__avatar">
										<?php echo get_avatar( get_the_author_meta( 'ID' ), 64 ); ?>
									</div>
									<div class="charity-author-box__body">
										<span class="charity-author-box__label"><?php esc_html_e( 'Written by', 'charity' ); ?></span>
										<h3 class="charity-author-box__name"><?php the_author(); ?></h3>
										<p class="charity-author-box__bio"><?php echo esc_html( $charity_bio ); ?></p>
									</div>
								</div>
							<?php endif;
						endif; ?>

					</article>

					<?php if ( $charity_s['show_nav'] ) :
						$charity_prev = get_previous_post();
						$charity_next = get_next_post();
						if ( $charity_prev || $charity_next ) :
							?>
							<nav class="charity-post-nav" aria-label="<?php esc_attr_e( 'Post navigation', 'charity' ); ?>">
								<?php if ( $charity_prev ) : ?>
									<a class="charity-post-nav__link charity-post-nav__link--prev" href="<?php echo esc_url( get_permalink( $charity_prev ) ); ?>">
										<span class="charity-post-nav__label"><?php esc_html_e( '← Previous', 'charity' ); ?></span>
										<span class="charity-post-nav__title"><?php echo esc_html( get_the_title( $charity_prev ) ); ?></span>
									</a>
								<?php endif; ?>
								<?php if ( $charity_next ) : ?>
									<a class="charity-post-nav__link charity-post-nav__link--next" href="<?php echo esc_url( get_permalink( $charity_next ) ); ?>">
										<span class="charity-post-nav__label"><?php esc_html_e( 'Next →', 'charity' ); ?></span>
										<span class="charity-post-nav__title"><?php echo esc_html( get_the_title( $charity_next ) ); ?></span>
									</a>
								<?php endif; ?>
							</nav>
						<?php endif;
					endif; ?>

					<?php
					if ( $charity_s['show_comments'] && ( comments_open() || get_comments_number() ) ) {
						comments_template();
					}
					?>

				</main><!-- .content-area -->

				<?php if ( $charity_has_sidebar ) : ?>
					<?php get_sidebar(); ?>
				<?php endif; ?>

			</div><!-- .charity-content-wrap -->
		</div><!-- .site-container -->
		<?php
	endif;

endwhile;

get_footer();
