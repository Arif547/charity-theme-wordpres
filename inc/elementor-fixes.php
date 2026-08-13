<?php
/**
 * Small, generic fixes for Elementor's own native widgets — theme-wide,
 * automatic, nothing a buyer needs to configure or reapply per page.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Hide-when-empty for Elementor's own Nested Accordion (`e-n-accordion`)
 * widget: an accordion item whose nested content ends up rendering
 * nothing (e.g. a dynamic widget pointed at a field the current post
 * never filled in) still gets a heading and a click target by default
 * in Elementor. This hides the whole item — heading included — whenever
 * its content area is genuinely empty.
 *
 * Runs on any page, for any nested-accordion instance, regardless of what
 * widgets a buyer nests inside it — not specific to Charity's own widgets.
 * Purely functional — it never touches how the accordion looks.
 */
function charity_elementor_accordion_hide_empty_script() {
	if ( is_admin() ) {
		return;
	}
	?>
	<script>
	document.addEventListener( 'DOMContentLoaded', function () {
		// Strips whitespace plus zero-width space (​) and non-breaking
		// space ( ) — common leftovers from pasted or rich-text-edited
		// titles/content — so an item that's visually empty isn't kept only
		// because of an invisible character.
		var EMPTY_RE = new RegExp( '[\\s\\u200B\\u00A0]+', 'g' );
		document.querySelectorAll( '.e-n-accordion-item' ).forEach( function ( item ) {
			var content = item.querySelector( ':scope > .e-con' );
			if ( ! content ) {
				return;
			}
			var text = content.textContent.replace( EMPTY_RE, '' );
			var hasMedia = content.querySelector( 'img, svg, iframe, video, audio, canvas' );
			if ( '' === text && ! hasMedia ) {
				item.style.display = 'none';
			}
		} );
	} );
	</script>
	<?php
}
add_action( 'wp_footer', 'charity_elementor_accordion_hide_empty_script' );

/**
 * Elementor's own lightbox and the theme's slider widgets both need a
 * global `window.Swiper` — Elementor ships its own build (v8, script
 * handle 'swiper') for the lightbox, the theme loads a newer one (v11,
 * handle 'charity-swiper') for its sliders. Whichever <script> tag
 * actually executes second wins that global slot, and WP's dependency
 * graph doesn't order the two relative to each other — on any page using
 * both (e.g. a gallery widget + a slider widget on the same template),
 * the theme's build can silently overwrite Elementor's. The lightbox
 * only reads `window.Swiper` on click — long after both scripts have
 * already run — so it can end up with the v11 class its v8-era init code
 * can't use, leaving it stuck on its loading spinner forever with no
 * visible error.
 *
 * Fix: stash Elementor's class the instant its own script finishes
 * loading, then force `window.Swiper` back to that stash right before any
 * lightbox click reaches Elementor's own handler — a capture-phase
 * listener runs before Elementor's bubble-phase one regardless of binding
 * order. The theme's own sliders are unaffected: they've already built
 * their instances using v11 by the time any click happens.
 */
function charity_elementor_swiper_conflict_guard() {
	if ( is_admin() || ! wp_script_is( 'swiper', 'registered' ) ) {
		return;
	}
	wp_add_inline_script( 'swiper', 'window.__charityElementorSwiper = window.Swiper;', 'after' );
}
add_action( 'wp_enqueue_scripts', 'charity_elementor_swiper_conflict_guard', 20 );

function charity_elementor_lightbox_swiper_restore_script() {
	if ( is_admin() ) {
		return;
	}
	?>
	<script>
	document.addEventListener( 'click', function ( e ) {
		if ( window.__charityElementorSwiper && e.target.closest( '[data-elementor-open-lightbox]' ) ) {
			window.Swiper = window.__charityElementorSwiper;
		}
	}, true );
	</script>
	<?php
}
add_action( 'wp_footer', 'charity_elementor_lightbox_swiper_restore_script' );
