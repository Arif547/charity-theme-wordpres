/**
 * Generic AJAX filtering for the Donations / Campaigns / Donors admin
 * pages — one shared module instead of three near-identical ones, since
 * all three follow the same shape: a filter form (search + dropdowns),
 * optional tab links, a results container (table/grid + pagination), and
 * a server-side AJAX handler that re-renders just that results container.
 *
 * Every control here already works as a real link/form without JS (see
 * each page's own render function in inc/*-admin.php) — this only
 * intercepts those to avoid a full page reload. A failed fetch falls back
 * to a real navigation instead of leaving the click looking dead, same
 * pattern as the Donation Analytics chart's period switching.
 *
 * Markup contract (see inc/donations-admin.php, inc/campaigns-admin.php,
 * inc/donors-admin.php for the actual usage):
 *   [data-ajax-filter][data-ajax-action][data-ajax-nonce]  — page wrapper
 *     [data-ajax-filter-form]                              — search + selects
 *     [data-ajax-filter-results]                            — swapped on response
 *       .page-numbers[href]                                 — pagination (delegated)
 *     [data-ajax-link][href]                                 — tabs / one-off toggle links
 *       [data-ajax-tabgroup]                                 — also: give it 'is-active',
 *                                                               strip 'is-active' from siblings
 *
 * @package Charity
 */
( function () {
	'use strict';

	function ready( fn ) {
		if ( 'loading' !== document.readyState ) {
			fn();
		} else {
			document.addEventListener( 'DOMContentLoaded', fn );
		}
	}

	function debounce( fn, wait ) {
		var timer = null;
		function debounced() {
			var args = arguments;
			clearTimeout( timer );
			timer = setTimeout( function () { fn.apply( null, args ); }, wait );
		}
		debounced.cancel = function () { clearTimeout( timer ); };
		return debounced;
	}

	function initFilterWrap( wrap ) {
		if ( 'undefined' === typeof charityAdminAjax ) {
			return;
		}
		var action  = wrap.getAttribute( 'data-ajax-action' );
		var nonce   = wrap.getAttribute( 'data-ajax-nonce' );
		var form    = wrap.querySelector( '[data-ajax-filter-form]' );
		var results = wrap.querySelector( '[data-ajax-filter-results]' );
		if ( ! action || ! nonce || ! form || ! results ) {
			return;
		}

		function setLoading( isLoading ) {
			results.classList.toggle( 'is-ajax-loading', isLoading );
		}

		function currentUrl( overrides ) {
			var url = new URL( window.location.href );
			// Start from the form's own current state so a submit always
			// carries every filter, not just the one control that changed.
			new FormData( form ).forEach( function ( value, key ) {
				if ( value ) {
					url.searchParams.set( key, value );
				} else {
					url.searchParams.delete( key );
				}
			} );
			Object.keys( overrides || {} ).forEach( function ( key ) {
				var value = overrides[ key ];
				if ( value ) {
					url.searchParams.set( key, value );
				} else {
					url.searchParams.delete( key );
				}
			} );
			return url;
		}

		function submitFilters( overrides ) {
			var url = currentUrl( overrides );
			var fallbackUrl = url.toString();

			setLoading( true );

			var body = new URLSearchParams( url.search );
			body.set( 'action', action );
			body.set( 'nonce', nonce );

			fetch( charityAdminAjax.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body.toString(),
			} )
				.then( function ( res ) { return res.json(); } )
				.then( function ( json ) {
					if ( ! json || ! json.success || 'undefined' === typeof json.data.html ) {
						throw new Error( 'bad response' );
					}
					results.innerHTML = json.data.html;
					if ( window.history && window.history.replaceState ) {
						window.history.replaceState( null, '', fallbackUrl );
					}
					results.scrollIntoView( { block: 'nearest' } );
				} )
				.catch( function () {
					window.location.href = fallbackUrl;
				} )
				.finally( function () {
					setLoading( false );
				} );
		}

		// Search — debounced as-you-type, immediate on Enter/button submit.
		var debouncedSubmit = debounce( function () { submitFilters( { paged: '' } ); }, 400 );
		var searchInput = form.querySelector( 'input[type="search"]' );
		if ( searchInput ) {
			searchInput.addEventListener( 'input', debouncedSubmit );
		}
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			debouncedSubmit.cancel();
			submitFilters( { paged: '' } );
		} );

		// Dropdowns — submit immediately on change (their own onchange="this.form.submit()"
		// still works as a no-JS fallback; this just intercepts it first).
		Array.prototype.forEach.call( form.querySelectorAll( 'select' ), function ( select ) {
			select.addEventListener( 'change', function ( e ) {
				e.preventDefault();
				submitFilters( { paged: '' } );
			} );
		} );

		// Tabs / one-off links (segment tabs, status tabs, the Donations
		// "Pending" stat link) + pagination links inside the results
		// container — delegated on the wrapper so dynamically-swapped
		// pagination links work without rebinding.
		wrap.addEventListener( 'click', function ( e ) {
			var tabLink = e.target.closest( '[data-ajax-link]' );
			if ( tabLink ) {
				e.preventDefault();
				if ( tabLink.hasAttribute( 'data-ajax-tabgroup' ) ) {
					Array.prototype.forEach.call( tabLink.parentElement.children, function ( sib ) {
						sib.classList.remove( 'is-active' );
					} );
					tabLink.classList.add( 'is-active' );
				}
				var params = Object.fromEntries( new URL( tabLink.href, window.location.href ).searchParams );
				params.paged = '';
				submitFilters( params );
				return;
			}

			var pageLink = e.target.closest( '[data-ajax-filter-results] a.page-numbers' );
			if ( pageLink && pageLink.href && ! pageLink.classList.contains( 'dots' ) ) {
				e.preventDefault();
				var pageParams = Object.fromEntries( new URL( pageLink.href, window.location.href ).searchParams );
				submitFilters( pageParams );
			}
		} );
	}

	ready( function () {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-ajax-filter]' ), initFilterWrap );
	} );
} )();
