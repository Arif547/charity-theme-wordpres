/**
 * Charity Nav Menu widget — hamburger collapse (breakpoint via data-bp),
 * mobile accordion submenus, outside-click close.
 */
( function () {
	'use strict';

	function initNav( root ) {
		if ( ! root || root.dataset.tzNavInit ) {
			return;
		}
		root.dataset.tzNavInit = '1';

		var bp     = parseInt( root.getAttribute( 'data-bp' ) || '0', 10 );
		var toggle = root.querySelector( '.charity-nav__toggle' );
		var wrap   = root.querySelector( '.charity-nav__wrap' );
		var closing = null;

		function closePanel( instant ) {
			if ( ! root.classList.contains( 'is-open' ) ) {
				return;
			}
			if ( toggle ) {
				toggle.setAttribute( 'aria-expanded', 'false' );
			}

			// Animate out, then hide (unless instant).
			if ( ! instant && wrap && root.classList.contains( 'is-collapsed' ) ) {
				wrap.classList.remove( 'is-anim' );
				closing = setTimeout( function () {
					root.classList.remove( 'is-open' );
					closing = null;
				}, 300 );
			} else {
				if ( wrap ) {
					wrap.classList.remove( 'is-anim' );
				}
				root.classList.remove( 'is-open' );
			}
		}

		function openPanel() {
			if ( closing ) {
				clearTimeout( closing );
				closing = null;
			}
			root.classList.add( 'is-open' );
			if ( toggle ) {
				toggle.setAttribute( 'aria-expanded', 'true' );
			}
			positionPanel();
			// Two frames so the browser paints display:block first,
			// then the opacity/transform transition can run.
			if ( wrap ) {
				window.requestAnimationFrame( function () {
					window.requestAnimationFrame( function () {
						wrap.classList.add( 'is-anim' );
					} );
				} );
			}
		}

		function setCollapsed( on ) {
			root.classList.toggle( 'is-collapsed', on );
			if ( ! on ) {
				closePanel( true );
				root.querySelectorAll( '.is-sub-open' ).forEach( function ( li ) {
					li.classList.remove( 'is-sub-open' );
				} );
			}
		}

		if ( bp > 0 && window.matchMedia ) {
			var mq      = window.matchMedia( '(max-width:' + bp + 'px)' );
			var handler = function ( e ) {
				setCollapsed( e.matches );
			};
			setCollapsed( mq.matches );
			if ( mq.addEventListener ) {
				mq.addEventListener( 'change', handler );
			} else if ( mq.addListener ) {
				mq.addListener( handler );
			}
		}

		// Anchor the panel to whichever side has more room and clamp its
		// width to the viewport, so it never overflows the screen.
		function positionPanel() {
			if ( ! wrap || ! root.classList.contains( 'is-open' ) ) {
				return;
			}
			var rect       = root.getBoundingClientRect();
			var spaceRight = window.innerWidth - rect.left; // panel grows rightwards
			var spaceLeft  = rect.right;                    // panel grows leftwards
			wrap.classList.toggle( 'is-anchor-right', spaceLeft > spaceRight );
			wrap.style.maxWidth = Math.max( 180, Math.max( spaceLeft, spaceRight ) - 12 ) + 'px';
		}

		if ( toggle ) {
			toggle.addEventListener( 'click', function ( e ) {
				e.stopPropagation();
				if ( root.classList.contains( 'is-open' ) && ! closing ) {
					closePanel();
				} else {
					openPanel();
				}
			} );
		}

		window.addEventListener( 'resize', positionPanel );

		// In collapsed mode, tapping the indicator icon opens the submenu
		// (tapping the link text still navigates).
		root.addEventListener( 'click', function ( e ) {
			var arrow = e.target.closest ? e.target.closest( '.charity-nav__arrow' ) : null;
			if ( ! arrow || ! root.classList.contains( 'is-collapsed' ) ) {
				return;
			}
			e.preventDefault();
			e.stopPropagation();
			var li = arrow.closest( 'li' );
			if ( li ) {
				li.classList.toggle( 'is-sub-open' );
			}
		} );

		document.addEventListener( 'click', function ( e ) {
			if ( root.classList.contains( 'is-open' ) && ! root.contains( e.target ) ) {
				closePanel();
			}
		} );
	}

	function initAll( scope ) {
		( scope || document ).querySelectorAll( '.charity-nav' ).forEach( initNav );
	}

	if ( 'loading' !== document.readyState ) {
		initAll();
	} else {
		document.addEventListener( 'DOMContentLoaded', function () {
			initAll();
		} );
	}

	// Elementor editor / frontend re-init.
	if ( window.jQuery ) {
		window.jQuery( window ).on( 'elementor/frontend/init', function () {
			if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
				window.elementorFrontend.hooks.addAction(
					'frontend/element_ready/charity_nav_menu.default',
					function ( $scope ) {
						initAll( $scope[ 0 ] );
					}
				);
			}
		} );
	}
} )();
