<?php
/**
 * Admin Accent Color — one constant that recolors every Charity
 * admin screen (Dashboard, Theme Builder, Widget Manager, Contact
 * Submissions, Account Settings).
 *
 * Those screens' CSS files were never one shared stylesheet — each has its
 * own file, and most reference their green accent as a literal hex value
 * rather than a shared CSS custom property (a leftover from Tripzo, this
 * theme's origin — see charity-project-status memory). Rather than
 * merge five stylesheets into one (real risk of regressing each screen's own
 * layout), every one of those literal hex values was converted to
 * `var(--charity-accent-*, <original hex>)` — the CSS custom property wins
 * when defined, the original color is the fallback when it isn't. This file
 * is the only thing that ever defines that custom property: one inline
 * `<style>` block, printed once per admin page load, computed from the
 * single color below.
 *
 * A live GUI color picker for this was tried first and pulled after the
 * second round of UX bugs (Iris's expand-in-place panel breaking the card's
 * layout, then a live-preview/save mismatch) — a whole settings screen,
 * AJAX endpoint, and a second copy of the HSL math (kept in sync with PHP by
 * hand, in JS) turned out to be a lot of ongoing surface for a color nobody
 * but the person forking this theme into their next one will ever touch.
 * That person is a developer working in this file already — changing the
 * one line below is the actual "customize it yourself" path now.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ==================================================================
 * 1. The color — change this one line to rebrand every admin screen
 * ================================================================== */

/**
 * A generic dark slate, not tied to any theme's brand. Filterable so a
 * child theme (or a future fork that would rather not touch this file
 * directly) can override it without a settings screen.
 */
function charity_admin_accent_color() {
	$color = apply_filters( 'charity_admin_accent_color', '#1F2937' );
	return sanitize_hex_color( $color ) ? $color : '#1F2937';
}

/* ==================================================================
 * 2. Palette derivation
 *
 * The original Tripzo palette had 3 hand-picked tones (base/dark/light)
 * plus 2 near-white tints (bg/border) — computing all 5 from one base hex
 * via HSL lighten/darken is what makes a single color the only input
 * needed for what used to be 5 separately hand-tuned values.
 * ================================================================== */

function charity_hex_to_hsl( $hex ) {
	$hex = ltrim( $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	$r = hexdec( substr( $hex, 0, 2 ) ) / 255;
	$g = hexdec( substr( $hex, 2, 2 ) ) / 255;
	$b = hexdec( substr( $hex, 4, 2 ) ) / 255;

	$max = max( $r, $g, $b );
	$min = min( $r, $g, $b );
	$l   = ( $max + $min ) / 2;

	if ( $max === $min ) {
		return array( 0.0, 0.0, $l * 100 );
	}

	$d = $max - $min;
	$s = $l > 0.5 ? $d / ( 2 - $max - $min ) : $d / ( $max + $min );

	switch ( $max ) {
		case $r:
			$h = ( $g - $b ) / $d + ( $g < $b ? 6 : 0 );
			break;
		case $g:
			$h = ( $b - $r ) / $d + 2;
			break;
		default:
			$h = ( $r - $g ) / $d + 4;
	}
	$h /= 6;

	return array( $h * 360, $s * 100, $l * 100 );
}

function charity_hsl_to_hex( $h, $s, $l ) {
	$h = fmod( $h, 360 ) / 360;
	$s = max( 0, min( 100, $s ) ) / 100;
	$l = max( 0, min( 100, $l ) ) / 100;

	if ( 0.0 === $s ) {
		$r = $g = $b = $l;
	} else {
		$hue2rgb = function ( $p, $q, $t ) {
			if ( $t < 0 ) { $t += 1; }
			if ( $t > 1 ) { $t -= 1; }
			if ( $t < 1 / 6 ) { return $p + ( $q - $p ) * 6 * $t; }
			if ( $t < 1 / 2 ) { return $q; }
			if ( $t < 2 / 3 ) { return $p + ( $q - $p ) * ( 2 / 3 - $t ) * 6; }
			return $p;
		};
		$q = $l < 0.5 ? $l * ( 1 + $s ) : $l + $s - $l * $s;
		$p = 2 * $l - $q;
		$r = $hue2rgb( $p, $q, $h + 1 / 3 );
		$g = $hue2rgb( $p, $q, $h );
		$b = $hue2rgb( $p, $q, $h - 1 / 3 );
	}

	return sprintf( '#%02x%02x%02x', round( $r * 255 ), round( $g * 255 ), round( $b * 255 ) );
}

/**
 * @param string|null $hex Base color, or null to use charity_admin_accent_color().
 * @return array{accent:string,accent-dark:string,accent-light:string,accent-bg:string,accent-border:string}
 */
function charity_admin_accent_palette( $hex = null ) {
	$hex = $hex ? $hex : charity_admin_accent_color();
	list( $h, $s, $l ) = charity_hex_to_hsl( $hex );

	return array(
		'accent'        => $hex,
		'accent-dark'   => charity_hsl_to_hex( $h, $s, max( 0, $l - 12 ) ),
		'accent-light'  => charity_hsl_to_hex( $h, $s, min( 100, $l + 14 ) ),
		// bg/border are near-white tints of the hue, not the base lightened
		// further — this is what keeps a badge/pill readable regardless of
		// how dark or light the chosen accent itself is.
		'accent-bg'     => charity_hsl_to_hex( $h, min( 55, max( 15, $s ) ), 94 ),
		'accent-border' => charity_hsl_to_hex( $h, min( 45, max( 10, $s ) ), 90 ),
	);
}

/* ==================================================================
 * 3. Inline style — printed once on every Charity admin screen
 * ================================================================== */

function charity_admin_accent_screens() {
	return array(
		'toplevel_page_charity-dashboard',
		'charity_page_charity-theme-builder',
		'charity_page_charity-widget-manager',
		'charity_page_charity-contact-submissions',
		'charity_page_charity-account-settings',
	);
}

/**
 * admin_head fires with no $hook_suffix argument (unlike
 * admin_enqueue_scripts, which every other charity_*_admin_assets() function
 * in this theme keys off) — the current screen's id is the same value,
 * just read a different way.
 */
function charity_admin_accent_inline_style() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! in_array( $screen->id, charity_admin_accent_screens(), true ) ) {
		return;
	}

	$palette = charity_admin_accent_palette();
	echo '<style id="charity-admin-accent-vars">:root{';
	foreach ( $palette as $key => $value ) {
		printf( '--charity-%s:%s;', esc_attr( $key ), esc_attr( $value ) );
	}
	echo '}</style>';
}
add_action( 'admin_head', 'charity_admin_accent_inline_style' );
