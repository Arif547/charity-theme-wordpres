<?php
/**
 * Events archive — when an "Event Archive" Theme Builder template matches
 * (Charity → Theme Builder → Add New → Event Archive), it replaces the
 * grid below entirely — same locate+render engine single.php uses for
 * 'single_post' (see inc/theme-builder.php). Falls back to nearest-
 * upcoming-first events (charity_event_upcoming_query_args()) rendered as
 * charity_event_card_html() cards — the same markup the Events List
 * Elementor widget renders — when no template matches.
 *
 * @package Charity
 */

get_header();

$charity_event_archive_rendered = function_exists( 'charity_tb_locate_multi' )
	? charity_tb_render( charity_tb_locate_multi( array( 'event_archive', 'custom' ) ) )
	: false;

if ( ! $charity_event_archive_rendered ) :
	$charity_events_query = new WP_Query( charity_event_upcoming_query_args( array( 'posts_per_page' => 12 ) ) );
	?>

	<div class="site-container">
		<div class="charity-content-wrap charity-content-wrap--no-sidebar site-main">

			<main class="content-area">

				<header class="page-header">
					<h1 class="page-title"><?php post_type_archive_title(); ?></h1>
				</header>

				<?php if ( $charity_events_query->have_posts() ) : ?>

					<div class="charity-event-grid" style="--charity-event-cols: 3;">
						<?php
						while ( $charity_events_query->have_posts() ) :
							$charity_events_query->the_post();
							echo charity_event_card_html( get_the_ID() ); // phpcs:ignore WordPress.Security.EscapeOutput -- already escaped field-by-field inside charity_event_card_html().
						endwhile;
						wp_reset_postdata();
						?>
					</div>

				<?php else : ?>

					<p><?php esc_html_e( 'No upcoming events right now — check back soon.', 'charity' ); ?></p>

				<?php endif; ?>

			</main>

		</div>
	</div>

	<?php
endif;

get_footer();
