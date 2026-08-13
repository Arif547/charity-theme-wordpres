/**
 * Volunteer Application Form — AJAX submit, client-side required-field
 * validation, loading/success/error states. Fixed field set (name/email/
 * phone/team/message), unlike the Contact Form's dynamic schema — so this
 * reads each field directly by name instead of iterating a JSON schema.
 */
( function () {
	'use strict';

	function fieldWrap( form, name ) {
		return form.querySelector( '.charity-vf__field[data-name="' + name + '"]' );
	}

	function fieldValue( form, name ) {
		var wrap = fieldWrap( form, name );
		if ( ! wrap ) {
			return '';
		}
		var el = wrap.querySelector( 'input, textarea, select' );
		return el ? el.value : '';
	}

	function setFieldError( form, name, message ) {
		var wrap = fieldWrap( form, name );
		if ( ! wrap ) {
			return;
		}
		wrap.classList.toggle( 'has-error', !! message );
		var err = wrap.querySelector( '.charity-vf__error' );
		if ( err ) {
			err.textContent = message || '';
		}
	}

	function showMessage( box, text, type ) {
		box.textContent = text || '';
		box.classList.remove( 'charity-vf__msg--success', 'charity-vf__msg--error' );
		if ( text ) {
			box.classList.add( 'charity-vf__msg--' + type );
			box.hidden = false;
		} else {
			box.hidden = true;
		}
	}

	function initForm( form ) {
		if ( form.dataset.vfInit ) {
			return;
		}
		form.dataset.vfInit = '1';

		var nonce           = form.getAttribute( 'data-nonce' ) || '';
		var eventId         = form.getAttribute( 'data-event-id' ) || '';
		var successMessage  = form.getAttribute( 'data-success-message' ) || 'Thanks for applying! We’ll be in touch soon.';
		var errorMessage    = form.getAttribute( 'data-error-message' ) || 'Something went wrong. Please try again.';
		var msgBox          = form.querySelector( '.charity-vf__msg' );
		var btn             = form.querySelector( '.charity-vf__submit' );

		function fail( reason ) {
			// eslint-disable-next-line no-console
			console.error( '[Volunteer Form] ' + reason );
			showMessage( msgBox, errorMessage, 'error' );
		}

		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();

			if ( ! window.charityVolunteerData || ! window.charityVolunteerData.ajaxUrl ) {
				fail( 'charityVolunteerData.ajaxUrl is missing — the charity-volunteer-form script was not localized correctly.' );
				return;
			}

			showMessage( msgBox, '', 'error' );
			setFieldError( form, 'name', '' );
			setFieldError( form, 'email', '' );

			var name  = fieldValue( form, 'name' ).trim();
			var email = fieldValue( form, 'email' ).trim();

			var hasError = false;
			var firstInvalid = null;

			if ( ! name ) {
				setFieldError( form, 'name', 'Please enter your name.' );
				hasError = true;
				firstInvalid = firstInvalid || fieldWrap( form, 'name' );
			}
			if ( ! email || ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( email ) ) {
				setFieldError( form, 'email', 'Enter a valid email address.' );
				hasError = true;
				firstInvalid = firstInvalid || fieldWrap( form, 'email' );
			}

			if ( hasError ) {
				showMessage( msgBox, 'Please fix the highlighted fields.', 'error' );
				if ( firstInvalid ) {
					var focusable = firstInvalid.querySelector( 'input, textarea, select' );
					if ( focusable ) {
						focusable.focus();
					}
				}
				return;
			}

			var hpInput = form.querySelector( '.charity-vf__hp input' );
			var tsInput = form.querySelector( 'input[name="ts"]' );

			var body = new URLSearchParams();
			body.set( 'action', 'charity_volunteer_submit' );
			body.set( 'nonce', nonce );
			body.set( 'name', name );
			body.set( 'email', email );
			body.set( 'phone', fieldValue( form, 'phone' ) );
			body.set( 'team', fieldValue( form, 'team' ) );
			body.set( 'message', fieldValue( form, 'message' ) );
			body.set( 'event_id', eventId );
			body.set( 'success_message', successMessage );
			body.set( 'hp', hpInput ? hpInput.value : '' );
			body.set( 'ts', tsInput ? tsInput.value : '' );

			form.classList.add( 'is-sending' );
			if ( btn ) {
				btn.disabled = true;
				btn.textContent = btn.getAttribute( 'data-sending-text' ) || 'Sending…';
			}

			fetch( window.charityVolunteerData.ajaxUrl, {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body.toString(),
				credentials: 'same-origin'
			} )
				.then( function ( r ) { return r.json(); } )
				.then( function ( res ) {
					if ( ! res || ! res.success ) {
						var data = res && res.data ? res.data : {};
						if ( data.fields ) {
							Object.keys( data.fields ).forEach( function ( fieldName ) {
								setFieldError( form, fieldName, data.fields[ fieldName ] );
							} );
						}
						showMessage( msgBox, data.message || errorMessage, 'error' );
						return;
					}

					showMessage( msgBox, ( res.data && res.data.message ) || successMessage, 'success' );
					form.reset();
				} )
				.catch( function ( err ) {
					fail( 'Request failed: ' + ( err && err.message ? err.message : err ) );
				} )
				.finally( function () {
					form.classList.remove( 'is-sending' );
					if ( btn ) {
						btn.disabled = false;
						btn.textContent = btn.getAttribute( 'data-default-text' ) || 'Apply to Volunteer';
					}
				} );
		} );
	}

	function initAll( scope ) {
		var root = scope || document;
		root.querySelectorAll( '.charity-vf' ).forEach( initForm );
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
					'frontend/element_ready/charity_volunteer_form.default',
					function ( $scope ) {
						var el = $scope && $scope[ 0 ] ? $scope[ 0 ] : $scope;
						if ( el && el.querySelectorAll ) {
							initAll( el );
						}
					}
				);
			}
		} );
	}
} )();
