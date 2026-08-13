<?php
/**
 * Default site header — logo left, centered menu, CTA button right.
 *
 * Everything is managed from Appearance → Customize → Header
 * (colors, sticky, CTA button) plus Menus and Site Identity (logo).
 * Mobile menu is a CSS-only toggle (no extra JS).
 *
 * @package Charity
 */

$charity_sticky    = get_theme_mod( 'charity_header_sticky', false );
$charity_cta_show  = get_theme_mod( 'charity_header_cta_show', true );
$charity_cta_text  = get_theme_mod( 'charity_header_cta_text', __( 'Get Started', 'charity' ) );
$charity_cta_url   = get_theme_mod( 'charity_header_cta_url', '#' );
$charity_cta_blank = get_theme_mod( 'charity_header_cta_new_tab', false );
$charity_cta_icon = charity_sanitize_cta_icon( get_theme_mod( 'charity_header_cta_icon', 'arrow-top-right' ) );
$charity_icon_map = charity_header_cta_icons();

if ( 'custom' === $charity_cta_icon ) {
	$charity_custom_src = get_theme_mod( 'charity_header_cta_icon_custom', '' );
	$charity_icon_html  = $charity_custom_src
		? '<img src="' . esc_url( $charity_custom_src ) . '" alt="">'
		: $charity_icon_map['arrow-top-right']['svg'];
} elseif ( isset( $charity_icon_map[ $charity_cta_icon ] ) ) {
	$charity_icon_html = $charity_icon_map[ $charity_cta_icon ]['svg'];
} else {
	// 'none' — circle is hidden by CSS but keep markup for live preview.
	$charity_icon_html = $charity_icon_map['arrow-top-right']['svg'];
}

// Account button (login/register or avatar+name) — see inc/my-account.php's
// charity_render_header_account_button() for the shared markup this also
// feeds the Elementor "Header Account Button" widget with.
$charity_ha_show  = get_theme_mod( 'charity_header_account_show', true );
$charity_ha_text  = get_theme_mod( 'charity_header_account_text', __( 'Log In', 'charity' ) );
$charity_ha_link  = get_theme_mod( 'charity_header_account_link', '' );
$charity_ha_blank = get_theme_mod( 'charity_header_account_new_tab', false );

$charity_ha_icon     = function_exists( 'charity_sanitize_account_icon' ) ? charity_sanitize_account_icon( get_theme_mod( 'charity_header_account_icon', 'user' ) ) : 'user';
$charity_ha_icon_map = function_exists( 'charity_header_account_icons' ) ? charity_header_account_icons() : array();

if ( 'none' === $charity_ha_icon ) {
	$charity_ha_icon_html = '';
} elseif ( 'custom' === $charity_ha_icon ) {
	$charity_ha_custom_src = get_theme_mod( 'charity_header_account_icon_custom', '' );
	$charity_ha_icon_html  = $charity_ha_custom_src
		? '<img src="' . esc_url( $charity_ha_custom_src ) . '" alt="">'
		: ( isset( $charity_ha_icon_map['user'] ) ? $charity_ha_icon_map['user']['svg'] : '' );
} elseif ( isset( $charity_ha_icon_map[ $charity_ha_icon ] ) ) {
	$charity_ha_icon_html = $charity_ha_icon_map[ $charity_ha_icon ]['svg'];
} else {
	$charity_ha_icon_html = isset( $charity_ha_icon_map['user'] ) ? $charity_ha_icon_map['user']['svg'] : '';
}
?>
<header class="site-header<?php echo $charity_sticky ? ' site-header--sticky' : ''; ?>">
	<div class="site-container charity-hd<?php echo $charity_cta_show ? '' : ' charity-hd--no-cta'; ?><?php echo $charity_ha_show ? '' : ' charity-hd--no-account'; ?>">

		<div class="charity-hd__brand site-branding">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php else : ?>
				<div class="site-identity">
					<?php if ( is_front_page() && is_home() ) : ?>
						<h1 class="charity-hd__title site-title">
							<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bloginfo( 'name' ); ?></a>
						</h1>
					<?php else : ?>
						<p class="charity-hd__title site-title">
							<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bloginfo( 'name' ); ?></a>
						</p>
					<?php endif; ?>
					<?php
					$charity_description = get_bloginfo( 'description', 'display' );
					if ( $charity_description && get_theme_mod( 'charity_show_tagline', true ) ) :
						?>
						<p class="site-description"><?php echo esc_html( $charity_description ); ?></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>

		<!-- CSS-only mobile menu toggle -->
		<input type="checkbox" id="charity-nav-open" class="charity-hd__nav-check">

		<nav class="charity-hd__nav main-navigation" aria-label="<?php esc_attr_e( 'Primary', 'charity' ); ?>">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'menu_id'        => 'primary-menu',
						'container'      => false,
						'depth'          => 2,
					)
				);
			} else {
				echo '<p class="menu-hint">' . esc_html__( 'Assign a menu under Appearance → Menus.', 'charity' ) . '</p>';
			}
			?>
		</nav>

		<a class="charity-hd__cta<?php echo 'none' === $charity_cta_icon ? ' charity-hd__cta--no-icon' : ''; ?>"
		   href="<?php echo esc_url( $charity_cta_url ?: '#' ); ?>"<?php echo $charity_cta_blank ? ' target="_blank" rel="noopener"' : ''; ?>>
			<span class="charity-hd__cta-text"><?php echo esc_html( $charity_cta_text ); ?></span>
			<span class="charity-hd__cta-circle" aria-hidden="true"><?php echo $charity_icon_html; // phpcs:ignore WordPress.Security.EscapeOutput -- trusted theme SVG / esc_url'd img. ?></span>
		</a>

		<?php if ( function_exists( 'charity_render_header_account_button' ) ) : ?>
			<?php
			charity_render_header_account_button( array(
				'login_text'  => $charity_ha_text,
				'link'        => $charity_ha_link,
				'link_target' => $charity_ha_blank ? '_blank' : '',
				'icon_html'   => $charity_ha_icon_html,
				'extra_class' => 'charity-hd__account',
			) );
			?>
		<?php endif; ?>

		<label for="charity-nav-open" class="charity-hd__burger" aria-label="<?php esc_attr_e( 'Menu', 'charity' ); ?>">
			<span></span><span></span><span></span>
		</label>

	</div>
</header>
