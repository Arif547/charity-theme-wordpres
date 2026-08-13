/**
 * Campaign Details meta box — shows/hides the Emergency Message field
 * based on the "Mark as Urgent" toggle. Plain vanilla JS (no jQuery
 * dependency needed for a single delegated change listener).
 */
document.addEventListener( 'change', function ( e ) {
	if ( ! e.target.matches( '[data-charity-urgent-toggle]' ) ) {
		return;
	}
	var message = document.querySelector( '[data-charity-urgent-message]' );
	if ( message ) {
		message.hidden = ! e.target.checked;
	}
} );

/**
 * Gallery field — opens the real wp.media picker (multiple images), keeps
 * a comma-separated list of attachment IDs in a hidden input the normal
 * save handler already reads (see charity_campaign_save_meta() in
 * inc/campaigns.php), and renders/removes thumbnail previews without a
 * page reload.
 */
document.addEventListener( 'DOMContentLoaded', function () {
	var wrap = document.querySelector( '[data-charity-gallery]' );
	if ( ! wrap || 'undefined' === typeof wp || ! wp.media ) {
		return;
	}

	var grid   = wrap.querySelector( '[data-charity-gallery-grid]' );
	var input  = wrap.querySelector( '[data-charity-gallery-input]' );
	var addBtn = wrap.querySelector( '[data-charity-gallery-add]' );
	var frame;

	function currentIds() {
		return input.value ? input.value.split( ',' ).filter( Boolean ) : [];
	}

	function addItem( attachment ) {
		var item = document.createElement( 'div' );
		item.className = 'charity-campaign-meta__gallery-item';
		item.setAttribute( 'data-id', attachment.id );

		var img = document.createElement( 'img' );
		img.src = ( attachment.sizes && attachment.sizes.thumbnail ) ? attachment.sizes.thumbnail.url : attachment.url;
		item.appendChild( img );

		var remove = document.createElement( 'button' );
		remove.type = 'button';
		remove.className = 'charity-campaign-meta__gallery-remove';
		remove.setAttribute( 'data-charity-gallery-remove', '' );
		remove.setAttribute( 'aria-label', 'Remove image' );
		remove.innerHTML = '&times;';
		item.appendChild( remove );

		grid.appendChild( item );
	}

	addBtn.addEventListener( 'click', function ( e ) {
		e.preventDefault();
		if ( ! frame ) {
			frame = wp.media( { title: 'Select Images', multiple: true, library: { type: 'image' } } );
			frame.on( 'select', function () {
				var ids = currentIds();
				frame.state().get( 'selection' ).each( function ( attachment ) {
					attachment = attachment.toJSON();
					var idStr = String( attachment.id );
					if ( -1 === ids.indexOf( idStr ) ) {
						ids.push( idStr );
						addItem( attachment );
					}
				} );
				input.value = ids.join( ',' );
			} );
		}
		frame.open();
	} );

	grid.addEventListener( 'click', function ( e ) {
		if ( ! e.target.matches( '[data-charity-gallery-remove]' ) ) {
			return;
		}
		var item = e.target.closest( '.charity-campaign-meta__gallery-item' );
		if ( ! item ) {
			return;
		}
		var id  = item.getAttribute( 'data-id' );
		var ids = currentIds().filter( function ( existing ) { return existing !== id; } );
		input.value = ids.join( ',' );
		item.remove();
	} );
} );
