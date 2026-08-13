/**
 * Booking Checkout — coupon controls.
 *
 * Field validation, gateway selection, and order submission all belong
 * to WooCommerce's own wc-checkout.js, bound to the same form.checkout
 * this widget renders — untouched here. This file only wires the
 * coupon apply/remove buttons: a plain AJAX call against WooCommerce's
 * own cart, then a trigger of WooCommerce's OWN `update_checkout` event
 * so totals, the summary fragment, and gateway availability all refresh
 * through WooCommerce's native mechanism — no parallel recompute.
 */
( function ( $ ) {
	'use strict';

	if ( typeof window.charityCheckoutData === 'undefined' ) {
		return;
	}

	var data = window.charityCheckoutData;

	function setFeedback( $root, message, isError ) {
		var $fb = $root.find( '[data-charity-checkout-coupon] .charity-checkout__coupon-feedback' );
		$fb.text( message || '' ).toggleClass( 'is-error', !! isError ).toggleClass( 'is-success', ! isError && !! message );
	}

	// wp_send_json_error() replies with a non-2xx HTTP status, so jQuery
	// routes those into .fail(), not .done() — the specific message
	// ("This coupon could not be applied.", etc.) is still in the response
	// body though, so .fail() callbacks must read it instead of always
	// falling back to the generic errorText.
	function ajaxErrorMessage( jqXHR ) {
		var json = jqXHR && jqXHR.responseJSON;
		return ( json && json.data && json.data.message ) || data.errorText;
	}

	function applyCoupon( $root ) {
		var $input = $root.find( '[data-charity-coupon-input]' );
		var code   = $.trim( $input.val() );
		var $btn   = $root.find( '[data-charity-coupon-apply]' );

		if ( ! code ) {
			setFeedback( $root, data.enterCodeText, true );
			return;
		}

		$btn.prop( 'disabled', true );
		setFeedback( $root, data.applyingText, false );

		$.post( data.ajaxUrl, {
			action: 'charity_checkout_apply_coupon',
			nonce: data.nonce,
			coupon: code,
		} ).done( function ( response ) {
			if ( response && response.success ) {
				$( document.body ).trigger( 'update_checkout' );
			} else {
				$btn.prop( 'disabled', false );
				setFeedback( $root, ( response && response.data && response.data.message ) || data.errorText, true );
			}
		} ).fail( function ( jqXHR ) {
			$btn.prop( 'disabled', false );
			setFeedback( $root, ajaxErrorMessage( jqXHR ), true );
		} );
	}

	function removeCoupon( $root, code ) {
		$.post( data.ajaxUrl, {
			action: 'charity_checkout_remove_coupon',
			nonce: data.nonce,
			coupon: code,
		} ).done( function ( response ) {
			if ( response && response.success ) {
				$( document.body ).trigger( 'update_checkout' );
			}
		} );
	}

	// WooCommerce's own #place_order button is plain text — no room for a
	// custom icon in its native markup. Inject one as real DOM (not a CSS
	// background-image) so it stays a normal styleable element; re-run
	// after every updated_checkout since WooCommerce replaces the whole
	// payment fragment (and the button with it) on each refresh.
	var PLACE_ORDER_ICON = '<svg class="charity-checkout__place-order-icon-svg" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M0.749809 12.6465L12.0635 1.3328C11.7719 1.04134 11.3799 0.874273 10.9734 0.868295L2.74689 0.749939M12.6464 10.6494L12.528 2.42288C12.5217 2.0166 12.3543 1.6248 12.0628 1.33352" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';

	function injectPlaceOrderIcon() {
		var $btn = $( '#place_order' );
		if ( ! $btn.length || $btn.find( '.charity-checkout__place-order-icon' ).length ) {
			return;
		}
		var text = $.trim( $btn.text() );
		$btn.html(
			'<span class="charity-checkout__place-order-text">' + text + '</span>' +
			'<span class="charity-checkout__place-order-icon">' + PLACE_ORDER_ICON + '</span>'
		);
	}

	$( injectPlaceOrderIcon );
	$( document.body ).on( 'updated_checkout payment_method_selected', injectPlaceOrderIcon );

	$( document.body ).on( 'click', '[data-charity-coupon-apply]', function ( e ) {
		e.preventDefault();
		applyCoupon( $( this ).closest( '.charity-checkout' ) );
	} );

	$( document.body ).on( 'keydown', '[data-charity-coupon-input]', function ( e ) {
		if ( 13 === e.which ) {
			e.preventDefault();
			applyCoupon( $( this ).closest( '.charity-checkout' ) );
		}
	} );

	$( document.body ).on( 'click', '[data-charity-coupon-remove]', function ( e ) {
		e.preventDefault();
		removeCoupon( $( this ).closest( '.charity-checkout' ), $( this ).data( 'charity-coupon-remove' ) );
	} );

	// After WooCommerce's own update_checkout AJAX replaces our summary
	// fragment, clear any stale feedback text left over from a prior
	// coupon action.
	$( document.body ).on( 'updated_checkout', function () {
		$( '.charity-checkout' ).each( function () {
			setFeedback( $( this ), '', false );
		} );
	} );

	// "Already have an account? Click here to login" — toggles the fields
	// wrapper only (not the <form> itself; see inc/checkout-render.php for
	// why), binding directly to the link (this script tag is already after
	// it in document order). Toggles a class rather than inline display —
	// the open/close animation is a plain CSS transition (see checkout.css)
	// on max-height/opacity, which display:none can't animate.
	var loginToggles = document.querySelectorAll( '[data-charity-checkout-login-toggle]' );
	for ( var i = 0; i < loginToggles.length; i++ ) {
		loginToggles[ i ].addEventListener( 'click', function ( e ) {
			e.preventDefault();
			var fields = document.querySelector( '.charity-checkout__login-fields' );
			if ( ! fields ) {
				return;
			}
			fields.classList.toggle( 'is-open' );
		} );
	}
} )( jQuery );
