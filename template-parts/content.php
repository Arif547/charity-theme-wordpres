<?php
/**
 * Template part for displaying a post card in the Blog Archive list —
 * every visual/toggle choice here comes from the Customizer's "Blog
 * Archive" section (see inc/customizer.php's charity_get_blog_archive_
 * settings()).
 *
 * @package Charity
 */

$charity_s = charity_get_blog_archive_settings();

$charity_show_image = $charity_s['show_image'] && has_post_thumbnail();
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'charity-blog-entry entry' ); ?>>

	<?php if ( $charity_show_image ) : ?>
		<a class="charity-blog-entry__media" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1">
			<?php the_post_thumbnail( 'medium_large' ); ?>
		</a>
	<?php endif; ?>

	<div class="charity-blog-entry__body">

		<?php if ( $charity_s['show_category'] ) :
			$charity_cats = get_the_category();
			if ( ! empty( $charity_cats ) ) :
				?>
				<a class="charity-blog-entry__category" href="<?php echo esc_url( get_category_link( $charity_cats[0]->term_id ) ); ?>">
					<?php echo esc_html( $charity_cats[0]->name ); ?>
				</a>
			<?php endif;
		endif; ?>

		<h2 class="charity-blog-entry__title entry-title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</h2>

		<?php if ( 'post' === get_post_type() && ( $charity_s['show_date'] || $charity_s['show_author'] ) ) : ?>
			<div class="charity-blog-entry__meta entry-meta">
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

		<div class="charity-blog-entry__excerpt entry-summary">
			<?php echo esc_html( wp_trim_words( get_the_excerpt(), $charity_s['excerpt_length'], '…' ) ); ?>
		</div>

		<a class="charity-blog-entry__more read-more" href="<?php the_permalink(); ?>">
			<?php echo esc_html( $charity_s['read_more_text'] ); ?>
			<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
		</a>

	</div>

</article><!-- #post-<?php the_ID(); ?> -->
