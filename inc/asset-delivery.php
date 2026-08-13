<?php
/**
 * RTL + minified asset delivery — auto-swaps every registered `charity-*`
 * style/script's URL to a companion file when one exists, without needing
 * `rtl` => 'replace' or a '.min' suffix added at each of the 15+ scattered
 * wp_register_style()/wp_register_script() call sites across inc/. Instead,
 * ONE function runs once per request and rewrites the `src` already on
 * each registered handle, based on what actually exists on disk next to
 * the original file:
 *
 *   assets/css/main.css       → assets/css/main.min.css     (SCRIPT_DEBUG off)
 *   assets/css/main.css       → assets/css/main-rtl.css     (is_rtl())
 *   assets/js/slider.js → assets/js/slider.min.js
 *
 * RTL wins over minification for CSS when both apply (correctness over a
 * minor perf gain for that smaller RTL-visitor segment) — the -rtl.css
 * files are handwritten-quality output from rtlcss, not separately
 * minified; adding a 4th minified+RTL variant per file wasn't worth the
 * added generation/maintenance surface for what it'd save.
 *
 * Admin-only stylesheets (admin*.css, *-admin.css, customizer-controls.css)
 * still get minified (performance is still worth it in wp-admin) but were
 * NOT given -rtl.css companions — WordPress core's own admin-rtl.css
 * already handles wp-admin mirroring, so a per-file theme companion isn't
 * the applicable mechanism there.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function charity_optimize_asset_delivery() {
	$theme_uri = get_template_directory_uri();
	$theme_dir = get_template_directory();
	$use_min   = ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG );
	$use_rtl   = is_rtl();

	global $wp_styles, $wp_scripts;
	$registries = array(
		array( $wp_styles, '.css' ),
		array( $wp_scripts, '.js' ),
	);

	foreach ( $registries as $pair ) {
		list( $registry, $ext ) = $pair;
		if ( ! ( $registry instanceof WP_Dependencies ) ) {
			continue;
		}

		foreach ( $registry->registered as $handle => $item ) {
			if ( empty( $item->src ) || 0 !== strpos( $handle, 'charity-' ) ) {
				continue;
			}

			$query_pos = strpos( $item->src, '?' );
			$src       = false !== $query_pos ? substr( $item->src, 0, $query_pos ) : $item->src;
			$query     = false !== $query_pos ? substr( $item->src, $query_pos ) : '';

			// Only the theme's own assets — never a CDN/plugin URL.
			if ( 0 !== strpos( $src, $theme_uri ) ) {
				continue;
			}
			if ( $ext !== substr( $src, -strlen( $ext ) ) ) {
				continue;
			}

			$relative = substr( $src, strlen( $theme_uri ) ); // e.g. /assets/css/main.css
			$base     = substr( $relative, 0, -strlen( $ext ) );

			// Already pointing at a -rtl/.min variant (re-running this
			// function, or a handle registered that way on purpose) — leave it.
			if ( '-rtl' === substr( $base, -4 ) || '.min' === substr( $base, -4 ) ) {
				continue;
			}

			$candidate = $relative;

			if ( '.css' === $ext && $use_rtl && file_exists( $theme_dir . $base . '-rtl' . $ext ) ) {
				$candidate = $base . '-rtl' . $ext;
			} elseif ( $use_min && file_exists( $theme_dir . $base . '.min' . $ext ) ) {
				$candidate = $base . '.min' . $ext;
			}

			if ( $candidate !== $relative ) {
				$item->src = $theme_uri . $candidate . $query;
			}
		}
	}
}
add_action( 'wp_enqueue_scripts', 'charity_optimize_asset_delivery', 999 );
add_action( 'admin_enqueue_scripts', 'charity_optimize_asset_delivery', 999 );
