/**
 * Charity — shared Donate popup. Any element with data-charity-donate-
 * trigger opens it; optional data-campaign-id / data-campaign-title /
 * data-amounts (comma list, e.g. "25,50,100,250") / data-min-amount
 * customize it per trigger. The form itself is a plain GET to
 * WooCommerce's own add-to-cart handling — no AJAX, no custom endpoint;
 * charityDonateData (localized in inc/donations.php) carries the
 * site-wide minimum/fee settings this file needs client-side.
 */
(function () {
	'use strict';

	var DEFAULT_AMOUNTS = [25, 50, 100, 250];
	var data = window.charityDonateData || {};

	function money( n ) {
		var symbol = data.currencySymbol || '$';
		return symbol + Number( n ).toLocaleString( undefined, { maximumFractionDigits: 2 } );
	}

	// Mirrors charity_donation_calc_fee() in inc/donations.php — server
	// still recomputes this itself from the same Customizer settings
	// rather than trusting a client-sent number; this copy is only for
	// the live "total with fee" preview.
	function calcFee( base ) {
		if ( ! data.feeEnabled || ! ( base > 0 ) ) return 0;
		var amount = Math.max( 0, parseFloat( data.feeAmount ) || 0 );
		if ( 'fixed' === data.feeType ) return amount;
		return Math.round( base * ( amount / 100 ) * 100 ) / 100;
	}

	function init() {
		var modal = document.getElementById( 'charity-donate-modal' );
		if ( ! modal ) return;

		var dialog       = modal.querySelector( '.charity-donate-modal__dialog' );
		var titleEl      = modal.querySelector( '.charity-donate-modal__title' );
		var subtitleEl   = modal.querySelector( '.charity-donate-modal__subtitle' );
		var tilesEl      = modal.querySelector( '.charity-donate-modal__tiles' );
		var customInput  = modal.querySelector( '.charity-donate-modal__custom-input' );
		var amountField  = modal.querySelector( '.charity-donate-modal__amount-field' );
		var campaignField = modal.querySelector( '.charity-donate-modal__campaign-field' );
		var submitBtn    = modal.querySelector( '.charity-donate-modal__submit' );
		var errorEl      = modal.querySelector( '.charity-donate-modal__error' );
		var feeCheckbox  = modal.querySelector( '.charity-donate-modal__fee-checkbox' );
		var feeAmountEl  = modal.querySelector( '.charity-donate-modal__fee-amount' );
		var form         = modal.querySelector( '.charity-donate-modal__form' );
		var lastFocused  = null;
		var currentMin   = parseFloat( data.minAmount ) || 1;
		var currentBase  = 0;

		function minMessage( min ) {
			var template = data.minMessageRaw || 'Please enter at least %s to donate.';
			return template.replace( '%s', money( min ) );
		}

		function showError( message ) {
			if ( ! errorEl ) return;
			errorEl.textContent = message;
			errorEl.hidden = ! message;
		}

		function updateFeePreview() {
			if ( ! feeAmountEl ) return;
			var covering = feeCheckbox && feeCheckbox.checked;
			var fee = covering ? calcFee( currentBase ) : 0;
			feeAmountEl.textContent = fee > 0 ? ' (+' + money( fee ) + ')' : '';
		}

		function selectAmount( amount, sourceTile ) {
			currentBase = amount > 0 ? amount : 0;
			amountField.value = currentBase || '';
			tilesEl.querySelectorAll( '.charity-donate-modal__tile' ).forEach( function ( t ) {
				t.classList.toggle( 'is-active', t === sourceTile );
			} );
			customInput.classList.toggle( 'is-active', ! sourceTile && amount > 0 );

			var belowMin = currentBase > 0 && currentBase < currentMin;
			showError( belowMin ? minMessage( currentMin ) : '' );
			submitBtn.disabled = ! ( currentBase > 0 ) || belowMin;

			updateFeePreview();
			var label = modal.getAttribute( 'data-donate-label' ) || 'Donate';
			if ( currentBase > 0 ) {
				var total = currentBase + ( feeCheckbox && feeCheckbox.checked ? calcFee( currentBase ) : 0 );
				submitBtn.textContent = label + ' ' + money( total );
			} else {
				submitBtn.textContent = label;
			}
		}

		if ( feeCheckbox ) {
			feeCheckbox.addEventListener( 'change', function () {
				selectAmount( currentBase, tilesEl.querySelector( '.charity-donate-modal__tile.is-active' ) );
			} );
		}

		if ( form ) {
			form.addEventListener( 'submit', function ( e ) {
				if ( currentBase > 0 && currentBase < currentMin ) {
					e.preventDefault();
					showError( minMessage( currentMin ) );
				}
			} );
		}

		function buildTiles( amounts ) {
			tilesEl.innerHTML = '';
			amounts.forEach( function ( amount ) {
				var btn = document.createElement( 'button' );
				btn.type = 'button';
				btn.className = 'charity-donate-modal__tile';
				btn.textContent = money( amount );
				btn.setAttribute( 'data-amount', amount );
				btn.addEventListener( 'click', function () {
					customInput.value = '';
					selectAmount( amount, btn );
				} );
				tilesEl.appendChild( btn );
			} );
		}

		function open( trigger ) {
			var campaignId    = trigger.getAttribute( 'data-campaign-id' ) || '';
			var campaignTitle = trigger.getAttribute( 'data-campaign-title' ) || '';
			var amountsAttr   = trigger.getAttribute( 'data-amounts' );
			var minAttr       = trigger.getAttribute( 'data-min-amount' );
			var amounts = amountsAttr
				? amountsAttr.split( ',' ).map( function ( a ) { return parseFloat( a ); } ).filter( function ( a ) { return a > 0; } )
				: DEFAULT_AMOUNTS;

			currentMin = ( minAttr && parseFloat( minAttr ) > 0 ) ? parseFloat( minAttr ) : ( parseFloat( data.minAmount ) || 1 );
			customInput.min = currentMin;

			titleEl.textContent = trigger.getAttribute( 'data-donate-title' ) || 'Make a Donation';
			modal.setAttribute( 'data-donate-label', trigger.getAttribute( 'data-donate-label' ) || 'Donate' );

			if ( campaignTitle ) {
				subtitleEl.textContent = 'For ' + campaignTitle;
				subtitleEl.hidden = false;
			} else {
				subtitleEl.hidden = true;
			}

			campaignField.value = campaignId;
			customInput.value = '';
			if ( feeCheckbox ) feeCheckbox.checked = false;
			showError( '' );
			buildTiles( amounts );
			selectAmount( 0, null );

			lastFocused = document.activeElement;
			modal.hidden = false;
			document.body.style.overflow = 'hidden';
			var firstTile = tilesEl.querySelector( '.charity-donate-modal__tile' );
			( firstTile || customInput ).focus();
		}

		function close() {
			modal.hidden = true;
			document.body.style.overflow = '';
			if ( lastFocused && lastFocused.focus ) lastFocused.focus();
		}

		document.addEventListener( 'click', function ( e ) {
			var trigger = e.target.closest( '[data-charity-donate-trigger]' );
			if ( trigger ) {
				e.preventDefault();
				open( trigger );
				return;
			}
			if ( e.target.closest( '[data-charity-donate-close]' ) ) {
				close();
			}
		} );

		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! modal.hidden ) close();
		} );

		customInput.addEventListener( 'input', function () {
			var val = parseFloat( customInput.value );
			selectAmount( val > 0 ? val : 0, null );
		} );

		// Trap focus within the dialog while it's open.
		modal.addEventListener( 'keydown', function ( e ) {
			if ( 'Tab' !== e.key || modal.hidden ) return;
			var focusable = dialog.querySelectorAll( 'button, input, [tabindex]:not([tabindex="-1"])' );
			if ( ! focusable.length ) return;
			var first = focusable[ 0 ];
			var last  = focusable[ focusable.length - 1 ];
			if ( e.shiftKey && document.activeElement === first ) {
				e.preventDefault();
				last.focus();
			} else if ( ! e.shiftKey && document.activeElement === last ) {
				e.preventDefault();
				first.focus();
			}
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
