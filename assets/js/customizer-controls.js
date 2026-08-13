/**
 * Charity — Customizer controls pane.
 *
 * Behavior for the Elementor-style dimensions control
 * (Charity_Dimensions_Control): 4 side inputs + link toggle,
 * serialized to the hidden JSON input the setting is bound to.
 */
( function ( $ ) {
	'use strict';

	function syncValue( $wrap ) {
		var data = { linked: $wrap.hasClass( 'is-linked' ) };
		$wrap.find( '.charity-dim__input' ).each( function () {
			data[ $( this ).data( 'side' ) ] = parseInt( this.value, 10 ) || 0;
		} );
		$wrap.find( '.charity-dim__value' )
			.val( JSON.stringify( data ) )
			.trigger( 'change' );
	}

	$( document ).on( 'input change', '.charity-dim__input', function () {
		var $wrap = $( this ).closest( '.charity-dim' );
		if ( $wrap.hasClass( 'is-linked' ) ) {
			$wrap.find( '.charity-dim__input' ).val( this.value );
		}
		syncValue( $wrap );
	} );

	$( document ).on( 'click', '.charity-dim__link', function ( e ) {
		e.preventDefault();
		var $wrap = $( this ).closest( '.charity-dim' );
		$wrap.toggleClass( 'is-linked' );
		var linked = $wrap.hasClass( 'is-linked' );
		$( this ).attr( 'aria-pressed', linked ? 'true' : 'false' );
		if ( linked ) {
			$wrap.find( '.charity-dim__input' )
				.val( $wrap.find( '.charity-dim__input' ).first().val() );
		}
		syncValue( $wrap );
	} );
} )( jQuery );
