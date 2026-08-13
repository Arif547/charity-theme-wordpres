<?php
/**
 * Single Campaign — when a "Single Campaign" Theme Builder template
 * matches (Charity → Theme Builder → Add New → Single Campaign), it
 * replaces the hero + content below entirely — same locate+render engine
 * single.php uses for 'single_post' (see inc/theme-builder.php). Falls
 * back to the hero (image + progress panel) + campaign content below when
 * no template matches.
 *
 * @package Charity
 */

get_header();

while ( have_posts() ) :
	the_post();

	$charity_campaign_rendered = function_exists( 'charity_tb_locate_multi' )
		? charity_tb_render( charity_tb_locate_multi( array( 'campaign', 'custom' ) ) )
		: false;

	if ( ! $charity_campaign_rendered ) :

	$campaign_id = get_the_ID();
	$goal        = charity_campaign_get_goal( $campaign_id );
	$raised      = charity_campaign_get_raised( $campaign_id );
	$percent     = charity_campaign_get_percent( $campaign_id );
	$donors      = charity_campaign_get_donor_count( $campaign_id );
	$deadline    = charity_campaign_get_deadline( $campaign_id );
	$donate_url  = charity_campaign_get_donate_url( $campaign_id );
	$video_url   = charity_campaign_get_video_url( $campaign_id );
	$gallery_ids = charity_campaign_get_gallery_ids( $campaign_id );
	?>

	<div class="site-container">
		<div class="charity-content-wrap charity-content-wrap--no-sidebar site-main">
			<main class="content-area">

				<div class="charity-campaign-single__hero">

					<div class="charity-campaign-single__media">
						<?php if ( has_post_thumbnail() ) : ?>
							<?php the_post_thumbnail( 'large' ); ?>
						<?php endif; ?>
					</div>

					<div class="charity-campaign-single__panel">
						<h1 class="page-title"><?php the_title(); ?></h1>

						<div class="charity-campaign-card__progress">
							<div class="charity-campaign-card__bar">
								<div class="charity-campaign-card__bar-fill" style="width:<?php echo esc_attr( $percent ); ?>%"></div>
							</div>
							<div class="charity-campaign-card__stats">
								<span class="charity-campaign-card__raised"><?php echo esc_html( charity_campaign_format_money( $raised ) ); ?> <?php esc_html_e( 'raised', 'charity' ); ?></span>
								<span class="charity-campaign-card__percent"><?php echo esc_html( $percent ); ?>%</span>
							</div>
							<?php if ( $goal > 0 ) : ?>
								<div class="charity-campaign-card__goal"><?php
									/* translators: %s: formatted goal amount. */
									echo esc_html( sprintf( __( 'of %s goal', 'charity' ), charity_campaign_format_money( $goal ) ) );
								?></div>
							<?php endif; ?>
							<?php if ( $donors > 0 ) : ?>
								<div class="charity-campaign-card__donors"><?php
									/* translators: %d: donor count. */
									echo esc_html( sprintf( _n( '%d donor', '%d donors', $donors, 'charity' ), $donors ) );
								?></div>
							<?php endif; ?>
						</div>

						<?php if ( ! charity_campaign_is_donatable( $campaign_id ) ) : ?>
							<span class="charity-campaign-card__cta charity-campaign-card__cta--disabled"><?php echo esc_html( charity_campaign_get_status_label( $campaign_id ) ); ?></span>
						<?php elseif ( function_exists( 'charity_donation_get_product_id' ) && charity_donation_get_product_id() ) : ?>
							<button type="button" class="charity-campaign-card__cta" data-charity-donate-trigger
								data-campaign-id="<?php echo esc_attr( $campaign_id ); ?>"
								data-campaign-title="<?php the_title_attribute(); ?>"><?php esc_html_e( 'Donate Now', 'charity' ); ?></button>
						<?php else : ?>
							<a class="charity-campaign-card__cta" href="<?php echo esc_url( $donate_url ); ?>"><?php esc_html_e( 'Donate Now', 'charity' ); ?></a>
						<?php endif; ?>

						<?php if ( '' !== trim( $deadline ) ) : ?>
							<p class="charity-campaign-single__deadline">
								<?php
								/* translators: %s: deadline date. */
								echo esc_html( sprintf( __( 'Campaign ends %s', 'charity' ), date_i18n( get_option( 'date_format' ), strtotime( $deadline ) ) ) );
								?>
							</p>
						<?php endif; ?>
					</div>

				</div>

				<div class="charity-campaign-single__content">
					<?php the_content(); ?>
				</div>

				<?php if ( $video_url ) : ?>
					<div class="charity-campaign-single__video">
						<?php
						$embed = wp_oembed_get( $video_url );
						if ( $embed ) {
							echo $embed; // phpcs:ignore WordPress.Security.EscapeOutput -- wp_oembed_get() returns WP-sanitized embed markup, not raw user input.
						} else {
							?>
							<a class="charity-campaign-single__video-link" href="<?php echo esc_url( $video_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Watch video', 'charity' ); ?></a>
							<?php
						}
						?>
					</div>
				<?php endif; ?>

				<?php if ( $gallery_ids ) : ?>
					<div class="charity-campaign-single__gallery">
						<?php foreach ( $gallery_ids as $attachment_id ) :
							$full_url = wp_get_attachment_url( $attachment_id );
							if ( ! $full_url ) {
								continue;
							}
							?>
							<a class="charity-campaign-single__gallery-item" href="<?php echo esc_url( $full_url ); ?>" target="_blank" rel="noopener">
								<?php echo wp_get_attachment_image( $attachment_id, 'medium', false, array( 'loading' => 'lazy' ) ); ?>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

			</main>
		</div>
	</div>

	<?php
	endif;
endwhile;

get_footer();
