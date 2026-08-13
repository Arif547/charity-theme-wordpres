/**
 * Charity Timeline — scroll-spy active mode.
 *
 * When the widget's Active Mode is "On Scroll" (data-active-mode="scroll"),
 * the item whose center is closest to the middle of the viewport gets the
 * active class as you scroll, so year/dot/card colors change progressively.
 */
( function () {
	'use strict';

	function initTimeline( root ) {
		if ( ! root || root.dataset.tzTlInit ) {
			return;
		}
		root.dataset.tzTlInit = '1';

		if ( 'scroll' !== root.getAttribute( 'data-active-mode' ) ) {
			return;
		}

		var items = Array.prototype.slice.call( root.querySelectorAll( '.charity-tl__item' ) );
		if ( ! items.length ) {
			return;
		}

		var ticking = false;

		function update() {
			ticking = false;

			var middle   = window.innerHeight / 2;
			var best     = null;
			var bestDist = Infinity;

			items.forEach( function ( item ) {
				var rect = item.getBoundingClientRect();
				var dist = Math.abs( rect.top + rect.height / 2 - middle );
				if ( dist < bestDist ) {
					bestDist = dist;
					best     = item;
				}
			} );

			items.forEach( function ( item ) {
				item.classList.toggle( 'charity-tl__item--active', item === best );
			} );
		}

		function requestUpdate() {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( update );
			}
		}

		window.addEventListener( 'scroll', requestUpdate, { passive: true } );
		window.addEventListener( 'resize', requestUpdate );
		update();
	}

	function initAll( scope ) {
		( scope || document ).querySelectorAll( '.charity-tl' ).forEach( initTimeline );
	}

	if ( 'loading' !== document.readyState ) {
		initAll();
	} else {
		document.addEventListener( 'DOMContentLoaded', function () {
			initAll();
		} );
	}

	if ( window.jQuery ) {
		window.jQuery( window ).on( 'elementor/frontend/init', function () {
			if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
				window.elementorFrontend.hooks.addAction(
					'frontend/element_ready/charity_timeline.default',
					function ( $scope ) {
						initAll( $scope[ 0 ] );
					}
				);
			}
		} );
	}
} )();
