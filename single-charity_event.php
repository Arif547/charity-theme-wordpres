<?php
/**
 * Single Event — when a "Single Event" Theme Builder template matches
 * (Charity → Theme Builder → Add New → Single Event), it replaces the
 * hero + content below entirely — same locate+render engine single.php
 * uses for 'single_post' (see inc/theme-builder.php). Falls back to the
 * hero (image + date/time/location panel + Register button) + event
 * content below when no template matches.
 *
 * @package Charity
 */

get_header();

while ( have_posts() ) :
	the_post();

	$charity_event_rendered = function_exists( 'charity_tb_locate_multi' )
		? charity_tb_render( charity_tb_locate_multi( array( 'event', 'custom' ) ) )
		: false;

	if ( ! $charity_event_rendered ) :

	$event_id      = get_the_ID();
	$date          = charity_event_get_date( $event_id );
	$end_date      = charity_event_get_end_date( $event_id );
	$time          = charity_event_get_time( $event_id );
	$location      = charity_event_get_location( $event_id );
	$register_url  = charity_event_get_register_url( $event_id );
	$register_text = charity_event_get_register_text( $event_id );
	?>

	<div class="site-container">
		<div class="charity-content-wrap charity-content-wrap--no-sidebar site-main">
			<main class="content-area">

				<div class="charity-event-single__hero">

					<div class="charity-event-single__media">
						<?php if ( has_post_thumbnail() ) : ?>
							<?php the_post_thumbnail( 'large' ); ?>
						<?php endif; ?>
					</div>

					<div class="charity-event-single__panel">
						<h1 class="page-title"><?php the_title(); ?></h1>

						<div class="charity-event-card__meta">
							<?php if ( $date ) : ?>
								<span class="charity-event-card__meta-item charity-event-card__date">
									<span class="charity-event-card__meta-icon" aria-hidden="true"><?php echo charity_event_meta_icon( 'date' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static trusted SVG. ?></span>
									<?php
									echo esc_html( charity_event_format_date( $date ) );
									if ( $end_date && $end_date !== $date ) {
										echo esc_html( ' – ' . charity_event_format_date( $end_date ) );
									}
									?>
								</span>
							<?php endif; ?>
							<?php if ( $time ) : ?>
								<span class="charity-event-card__meta-item charity-event-card__time">
									<span class="charity-event-card__meta-icon" aria-hidden="true"><?php echo charity_event_meta_icon( 'time' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static trusted SVG. ?></span>
									<?php echo esc_html( $time ); ?>
								</span>
							<?php endif; ?>
							<?php if ( $location ) : ?>
								<span class="charity-event-card__meta-item charity-event-card__location">
									<span class="charity-event-card__meta-icon" aria-hidden="true"><?php echo charity_event_meta_icon( 'location' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static trusted SVG. ?></span>
									<?php echo esc_html( $location ); ?>
								</span>
							<?php endif; ?>
						</div>

						<a class="charity-event-card__cta" href="<?php echo esc_url( $register_url ); ?>"><?php echo esc_html( $register_text ); ?></a>
					</div>

				</div>

				<div class="charity-event-single__content">
					<?php the_content(); ?>
				</div>

			</main>
		</div>
	</div>

	<?php
	endif;
endwhile;

get_footer();
