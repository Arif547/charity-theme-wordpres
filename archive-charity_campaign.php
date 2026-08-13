<?php
/**
 * Campaigns archive — when a "Campaign Archive" Theme Builder template
 * matches (Charity → Theme Builder → Add New → Campaign Archive), it
 * replaces the grid below entirely — same locate+render engine single.php
 * uses for 'single_post' (see inc/theme-builder.php). Falls back to a
 * grid of charity_campaign_card_html() cards (inc/campaigns.php) — the
 * same markup the Campaign Grid Elementor widget renders — when no
 * template matches.
 *
 * @package Charity
 */

get_header();

$charity_campaign_archive_rendered = function_exists( 'charity_tb_locate_multi' )
	? charity_tb_render( charity_tb_locate_multi( array( 'campaign_archive', 'custom' ) ) )
	: false;

if ( ! $charity_campaign_archive_rendered ) :
	?>

	<div class="site-container">
		<div class="charity-content-wrap charity-content-wrap--no-sidebar site-main">

			<main class="content-area">

				<header class="page-header">
					<?php the_archive_title( '<h1 class="page-title">', '</h1>' ); ?>
					<?php the_archive_description( '<div class="archive-description">', '</div>' ); ?>
				</header>

				<?php
				$charity_campaign_cats   = get_terms( array( 'taxonomy' => 'charity_campaign_cat', 'hide_empty' => true ) );
				$charity_campaign_active = sanitize_title( get_query_var( 'campaign_cat' ) );
				?>
				<?php if ( ! is_wp_error( $charity_campaign_cats ) && ! empty( $charity_campaign_cats ) ) : ?>
					<nav class="charity-campaign-filter" aria-label="<?php esc_attr_e( 'Filter campaigns by category', 'charity' ); ?>">
						<a href="<?php echo esc_url( remove_query_arg( 'campaign_cat' ) ); ?>" class="charity-campaign-filter__pill<?php echo '' === $charity_campaign_active ? ' is-active' : ''; ?>"><?php esc_html_e( 'All', 'charity' ); ?></a>
						<?php foreach ( $charity_campaign_cats as $charity_campaign_cat_term ) : ?>
							<a href="<?php echo esc_url( add_query_arg( 'campaign_cat', $charity_campaign_cat_term->slug ) ); ?>" class="charity-campaign-filter__pill<?php echo $charity_campaign_active === $charity_campaign_cat_term->slug ? ' is-active' : ''; ?>"><?php echo esc_html( $charity_campaign_cat_term->name ); ?></a>
						<?php endforeach; ?>
					</nav>
				<?php endif; ?>

				<?php if ( have_posts() ) : ?>

					<div class="charity-campaign-grid" style="--charity-campaign-cols: 3;">
						<?php
						while ( have_posts() ) :
							the_post();
							echo charity_campaign_card_html( get_the_ID() ); // phpcs:ignore WordPress.Security.EscapeOutput -- already escaped field-by-field inside charity_campaign_card_html().
						endwhile;
						?>
					</div>

					<?php the_posts_navigation(); ?>

				<?php else : ?>

					<p><?php esc_html_e( 'No campaigns yet.', 'charity' ); ?></p>

				<?php endif; ?>

			</main>

		</div>
	</div>

	<?php
endif;

get_footer();
