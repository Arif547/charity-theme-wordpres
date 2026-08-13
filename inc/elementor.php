<?php
/**
 * Elementor compatibility helpers.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check whether a page is built with Elementor.
 * Safe to call even when Elementor is not installed.
 *
 * @param int|null $post_id Optional post ID.
 * @return bool
 */
function charity_is_elementor_page( $post_id = null ) {
	if ( ! did_action( 'elementor/loaded' ) ) {
		return false;
	}

	$post_id = $post_id ? $post_id : get_the_ID();
	if ( ! $post_id ) {
		return false;
	}

	$document = \Elementor\Plugin::$instance->documents->get( $post_id );
	return $document && $document->is_built_with_elementor();
}

/**
 * Decide whether the sidebar should be shown.
 *
 * @return bool
 */
function charity_has_sidebar() {
	if ( is_page_template( 'templates/full-width.php' ) ) {
		return false;
	}
	if ( charity_is_elementor_page() ) {
		return false;
	}
	return is_active_sidebar( 'sidebar-1' );
}

/**
 * Add a body class on Elementor-built pages.
 *
 * @param array $classes Body classes.
 * @return array
 */
function charity_elementor_body_class( $classes ) {
	if ( charity_is_elementor_page() ) {
		$classes[] = 'elementor-built-page';
	}
	return $classes;
}
add_filter( 'body_class', 'charity_elementor_body_class' );

/**
 * Enables per-post Elementor editing ("Edit with Elementor") for Campaign
 * and Event, so an admin can build custom content for an individual
 * campaign/event beyond the plain editor + meta box fields — the result
 * renders exactly where the_content() already sits inside the Single
 * Campaign / Single Event Theme Builder templates (hero, progress bar,
 * donate button stay as they are; only the body becomes freely designable).
 *
 * Elementor keeps this as a plain wp_option ('elementor_cpt_support'), so
 * this only ever adds the two post types once — guarded the same way as
 * charity_volunteer_maybe_seed_teams() below, so an admin who later
 * unchecks either one under Elementor → Settings → General → Post Types
 * has that choice respected rather than silently re-forced on every load.
 */
function charity_maybe_enable_elementor_cpt_support() {
	if ( get_option( 'charity_elementor_cpt_support_seeded' ) ) {
		return;
	}

	$supported = get_option( 'elementor_cpt_support', array( 'post', 'page' ) );
	$merged    = array_values( array_unique( array_merge( $supported, array( 'charity_campaign', 'charity_event' ) ) ) );

	if ( $merged !== $supported ) {
		update_option( 'elementor_cpt_support', $merged );
	}
	update_option( 'charity_elementor_cpt_support_seeded', 1 );
}
add_action( 'after_switch_theme', 'charity_maybe_enable_elementor_cpt_support' );
// Also on init (not just theme activation) — covers this feature being
// added to a theme that's already active, where after_switch_theme will
// never fire again.
add_action( 'init', 'charity_maybe_enable_elementor_cpt_support', 20 );

/**
 * Register core locations for Elementor Pro's Theme Builder so it can
 * override the header and footer cleanly.
 */
function charity_register_elementor_locations( $elementor_theme_manager ) {
	$elementor_theme_manager->register_all_core_location();
}
add_action( 'elementor/theme/register_locations', 'charity_register_elementor_locations' );

/**
 * Output the header. If Elementor Pro has a header template assigned to the
 * 'header' location, that is used; otherwise the theme's header.php is used.
 */
function charity_render_header() {
	$rendered = false;

	// 1) Elementor Pro Theme Builder location (if Pro is active).
	if ( function_exists( 'elementor_theme_do_location' ) ) {
		$rendered = elementor_theme_do_location( 'header' );
	}

	// 2) Charity Theme Builder template with matching display conditions.
	if ( ! $rendered && function_exists( 'charity_tb_locate' ) ) {
		$rendered = charity_tb_render( charity_tb_locate( 'header' ) );
	}

	// 3) Explicitly excluded via a rule on a published header template —
	// render nothing at all, don't fall back to the theme default.
	if ( ! $rendered && function_exists( 'charity_tb_is_excluded' ) && charity_tb_is_excluded( 'header' ) ) {
		return;
	}

	// 4) Customizer-driven default header.
	if ( ! $rendered ) {
		get_template_part( 'template-parts/header', 'default' );
	}
}

/**
 * Output the footer, with the same Elementor-aware logic as the header.
 */
function charity_render_footer() {
	$rendered = false;

	// 1) Elementor Pro Theme Builder location (if Pro is active).
	if ( function_exists( 'elementor_theme_do_location' ) ) {
		$rendered = elementor_theme_do_location( 'footer' );
	}

	// 2) Charity Theme Builder template with matching display conditions.
	if ( ! $rendered && function_exists( 'charity_tb_locate' ) ) {
		$rendered = charity_tb_render( charity_tb_locate( 'footer' ) );
	}

	// 3) Explicitly excluded via a rule on a published footer template —
	// render nothing at all, don't fall back to the theme default.
	if ( ! $rendered && function_exists( 'charity_tb_is_excluded' ) && charity_tb_is_excluded( 'footer' ) ) {
		return;
	}

	// 4) Customizer-driven default footer.
	if ( ! $rendered ) {
		get_template_part( 'template-parts/footer', 'default' );
	}
}
