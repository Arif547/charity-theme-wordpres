<?php
/**
 * Default site footer — Figma design: brand + payments left,
 * menu columns right, bottom bar with copyright + legal links.
 *
 * Everything is managed from Appearance → Customize → Footer
 * (background image/color, logo, tagline, payment badges, sizes, colors)
 * plus Appearance → Menus for the three footer menu locations.
 *
 * @package Charity
 */

$charity_ft_logo = get_theme_mod( 'charity_footer_logo_text', '' );
if ( '' === trim( $charity_ft_logo ) ) {
	$charity_ft_logo = get_bloginfo( 'name' );
}

$charity_ft_tagline = get_theme_mod( 'charity_footer_tagline', '' );
if ( '' === trim( $charity_ft_tagline ) ) {
	$charity_ft_tagline = get_bloginfo( 'description', 'display' );
}

$charity_pay_show  = get_theme_mod( 'charity_footer_pay_show', true );
$charity_pay_title = get_theme_mod( 'charity_footer_pay_title', __( 'We accept', 'charity' ) );
$charity_cards     = charity_footer_payment_cards();

$charity_social_title = get_theme_mod( 'charity_footer_social_title', __( 'Social', 'charity' ) );
$charity_pages_title  = get_theme_mod( 'charity_footer_pages_title', __( 'Pages', 'charity' ) );
?>
<footer class="charity-ft">
	<div class="charity-ft__container">

		<div class="charity-ft__top">

			<div class="charity-ft__brand">
				<h2 class="charity-ft__logo">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php echo esc_html( $charity_ft_logo ); ?></a>
				</h2>

				<p class="charity-ft__tagline"<?php echo '' === trim( $charity_ft_tagline ) ? ' style="display:none"' : ''; ?>><?php echo esc_html( $charity_ft_tagline ); ?></p>

				<div class="charity-ft__payments"<?php echo $charity_pay_show ? '' : ' style="display:none"'; ?>>
					<p class="charity-ft__pay-title"><?php echo esc_html( $charity_pay_title ); ?></p>
					<div class="charity-ft__cards">
						<?php foreach ( $charity_cards as $charity_slug => $charity_card ) : ?>
							<span class="charity-ft__card charity-ft__card--<?php echo esc_attr( $charity_slug ); ?>"
								role="img" aria-label="<?php echo esc_attr( $charity_card['label'] ); ?>"
								<?php echo get_theme_mod( 'charity_footer_pay_' . $charity_slug, true ) ? '' : ' style="display:none"'; ?>>
								<?php echo $charity_card['svg']; // phpcs:ignore WordPress.Security.EscapeOutput -- trusted theme SVG. ?>
							</span>
						<?php endforeach; ?>
					</div>
				</div>
			</div>

			<div class="charity-ft__links">

				<?php if ( has_nav_menu( 'footer_social' ) ) : ?>
					<div class="charity-ft__col">
						<h3 class="charity-ft__col-title charity-ft__col-title--social"><?php echo esc_html( $charity_social_title ); ?></h3>
						<?php
						wp_nav_menu(
							array(
								'theme_location' => 'footer_social',
								'container'      => false,
								'menu_class'     => 'charity-ft__menu',
								'depth'          => 1,
							)
						);
						?>
					</div>
				<?php endif; ?>

				<?php if ( has_nav_menu( 'footer' ) ) : ?>
					<div class="charity-ft__col">
						<h3 class="charity-ft__col-title charity-ft__col-title--pages"><?php echo esc_html( $charity_pages_title ); ?></h3>
						<?php
						wp_nav_menu(
							array(
								'theme_location' => 'footer',
								'container'      => false,
								'menu_class'     => 'charity-ft__menu',
								'depth'          => 1,
							)
						);
						?>
					</div>
				<?php endif; ?>

			</div>
		</div>

		<?php charity_render_footer_trust(); ?>

		<div class="charity-ft__bottom">
			<p class="charity-ft__copy"><?php echo wp_kses_post( charity_get_footer_text() ); ?></p>

			<?php if ( has_nav_menu( 'footer_legal' ) ) : ?>
				<nav class="charity-ft__legal" aria-label="<?php esc_attr_e( 'Legal', 'charity' ); ?>">
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'footer_legal',
							'container'      => false,
							'menu_class'     => 'charity-ft__legal-menu',
							'depth'          => 1,
						)
					);
					?>
				</nav>
			<?php endif; ?>
		</div>

	</div>
</footer>
