/**
 * Donation Analytics — AJAX period/custom-range switching.
 *
 * Every control here (period buttons, the custom-range form) already
 * carries a real href/GET action, so the page works with JS disabled —
 * this only intercepts those to avoid a full admin page reload. If the
 * AJAX request itself fails, the click/submit is let through as a normal
 * navigation instead of silently doing nothing.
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

	ready( function () {
		var panel = document.getElementById( 'charity-donations-chart-panel' );
		if ( ! panel || 'undefined' === typeof charityDonationsAdmin ) {
			return;
		}

		var container   = document.getElementById( 'charity-donations-chart-container' );
		var toggle       = panel.querySelector( '.charity-donations-period-toggle' );
		var customForm   = panel.querySelector( '[data-custom-range-form]' );
		var customToggle = panel.querySelector( '[data-period-custom-toggle]' );

		function setLoading( isLoading ) {
			panel.classList.toggle( 'is-loading', isLoading );
		}

		function setCustomOpen( isOpen ) {
			if ( ! customForm || ! customToggle ) {
				return;
			}
			customForm.classList.toggle( 'is-open', isOpen );
			customToggle.setAttribute( 'aria-expanded', isOpen ? 'true' : 'false' );
		}

		function setActiveButton( period ) {
			var buttons = toggle.querySelectorAll( '.charity-donations-period-toggle__btn' );
			for ( var i = 0; i < buttons.length; i++ ) {
				var btn = buttons[ i ];
				var isCustomBtn = btn.hasAttribute( 'data-period-custom-toggle' );
				var matches = isCustomBtn ? ( 'custom' === period ) : ( btn.getAttribute( 'data-period' ) === period );
				btn.classList.toggle( 'is-active', matches );
			}
		}

		function fetchChart( params, fallbackUrl ) {
			setLoading( true );

			var body = new URLSearchParams( params );
			body.set( 'action', 'charity_donations_get_chart' );
			body.set( 'nonce', charityDonationsAdmin.nonce );

			fetch( charityDonationsAdmin.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body.toString(),
			} )
				.then( function ( res ) { return res.json(); } )
				.then( function ( json ) {
					if ( ! json || ! json.success || ! json.data ) {
						throw new Error( 'bad response' );
					}
					container.innerHTML = json.data.html;
					setActiveButton( json.data.period );
					if ( window.history && window.history.replaceState ) {
						window.history.replaceState( null, '', fallbackUrl );
					}
				} )
				.catch( function () {
					// AJAX failed for any reason — fall back to the real link/
					// form action instead of leaving the click looking dead.
					window.location.href = fallbackUrl;
				} )
				.finally( function () {
					setLoading( false );
				} );
		}

		if ( toggle ) {
			toggle.addEventListener( 'click', function ( e ) {
				var btn = e.target.closest( '.charity-donations-period-toggle__btn' );
				if ( ! btn || btn.hasAttribute( 'data-period-custom-toggle' ) ) {
					return;
				}
				e.preventDefault();
				setCustomOpen( false );
				var period = btn.getAttribute( 'data-period' );
				fetchChart( { period: period }, btn.getAttribute( 'href' ) );
			} );
		}

		if ( customToggle && customForm ) {
			customToggle.addEventListener( 'click', function ( e ) {
				e.stopPropagation();
				setCustomOpen( ! customForm.classList.contains( 'is-open' ) );
			} );

			// Outside click / Escape closes the popover — standard behavior
			// for any floating panel like this.
			document.addEventListener( 'click', function ( e ) {
				if ( customForm.classList.contains( 'is-open' ) && ! customForm.contains( e.target ) ) {
					setCustomOpen( false );
				}
			} );
			document.addEventListener( 'keydown', function ( e ) {
				if ( 'Escape' === e.key && customForm.classList.contains( 'is-open' ) ) {
					setCustomOpen( false );
					customToggle.focus();
				}
			} );
			customForm.addEventListener( 'click', function ( e ) {
				e.stopPropagation();
			} );
		}

		if ( customForm ) {
			customForm.addEventListener( 'submit', function ( e ) {
				var from = customForm.querySelector( '[name="from"]' ).value;
				var to   = customForm.querySelector( '[name="to"]' ).value;
				if ( ! from || ! to ) {
					return; // let the native GET submit + server-side fallback handle it
				}
				e.preventDefault();

				var url = new URL( window.location.href );
				url.searchParams.set( 'period', 'custom' );
				url.searchParams.set( 'from', from );
				url.searchParams.set( 'to', to );

				fetchChart( { period: 'custom', from: from, to: to }, url.toString() );
				setCustomOpen( false );
			} );
		}
	} );

	/* ---------------- Add Donation modal ---------------- */

	ready( function () {
		var modal = document.getElementById( 'charity-donations-add-modal' );
		var openBtn = document.querySelector( '[data-charity-add-donation-open]' );
		if ( ! modal || ! openBtn || 'undefined' === typeof charityDonationsAdmin ) {
			return;
		}

		var form      = modal.querySelector( '[data-charity-add-donation-form]' );
		var errorEl   = modal.querySelector( '.charity-donations-modal__error' );
		var submitBtn = modal.querySelector( '.charity-donations-modal__submit' );
		var dateField = modal.querySelector( '#charity-add-donation-date' );
		var lastFocused = null;

		function showError( message ) {
			errorEl.textContent = message;
			errorEl.hidden = ! message;
		}

		function open() {
			form.reset();
			showError( '' );
			if ( dateField && charityDonationsAdmin.today ) {
				dateField.value = charityDonationsAdmin.today;
			}
			lastFocused = document.activeElement;
			modal.hidden = false;
			document.body.style.overflow = 'hidden';
			var firstField = form.querySelector( 'input, select, textarea' );
			if ( firstField ) firstField.focus();
		}

		function close() {
			modal.hidden = true;
			document.body.style.overflow = '';
			if ( lastFocused && lastFocused.focus ) lastFocused.focus();
		}

		openBtn.addEventListener( 'click', open );

		modal.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '[data-charity-add-donation-close]' ) ) {
				close();
			}
		} );

		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! modal.hidden ) close();
		} );

		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			showError( '' );
			submitBtn.disabled = true;

			var body = new URLSearchParams( new FormData( form ) );
			body.set( 'action', 'charity_donations_add_manual' );
			body.set( 'nonce', charityDonationsAdmin.addNonce );

			fetch( charityDonationsAdmin.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body.toString(),
			} )
				.then( function ( res ) { return res.json(); } )
				.then( function ( json ) {
					if ( json && json.success ) {
						// A brand-new donation changes the KPI cards, chart, and
						// list — simplest correct thing is a full reload, same
						// pattern as other "this changed real data" actions
						// elsewhere in the admin (e.g. Bookings cancel).
						window.location.reload();
						return;
					}
					showError( ( json && json.data && json.data.message ) || 'Something went wrong. Please try again.' );
					submitBtn.disabled = false;
				} )
				.catch( function () {
					showError( 'Something went wrong. Please try again.' );
					submitBtn.disabled = false;
				} );
		} );
	} );
} )();
