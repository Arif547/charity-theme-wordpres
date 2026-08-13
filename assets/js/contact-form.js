/**
 * Charity Contact Form — AJAX submit, client-side required-field validation,
 * loading/success/error states. The field schema and mail/message settings
 * are read straight off the form's data-fields / data-settings attributes
 * (embedded by the widget at render time) — no separate lookup needed.
 */
( function () {
	'use strict';

	function getFieldValue( wrap, type ) {
		if ( 'checkbox' === type ) {
			var box = wrap.querySelector( 'input[type="checkbox"]' );
			return box && box.checked ? 'yes' : '';
		}
		var el = wrap.querySelector( 'input, textarea, select' );
		return el ? el.value : '';
	}

	function setFieldError( wrap, message ) {
		wrap.classList.toggle( 'has-error', !! message );
		var err = wrap.querySelector( '.charity-contact-field__error' );
		if ( err ) {
			err.textContent = message || '';
		}
	}

	function showMessage( box, text, type ) {
		box.textContent = text || '';
		box.classList.remove( 'charity-contact-msg--success', 'charity-contact-msg--error' );
		if ( text ) {
			box.classList.add( 'charity-contact-msg--' + type );
			box.hidden = false;
		} else {
			box.hidden = true;
		}
	}

	function initForm( form ) {
		if ( form.dataset.tzContactInit ) {
			return;
		}
		form.dataset.tzContactInit = '1';

		var schema = [];
		var settings = {};
		try {
			schema = JSON.parse( form.getAttribute( 'data-fields' ) || '[]' );
		} catch ( e ) {
			schema = [];
		}
		try {
			settings = JSON.parse( form.getAttribute( 'data-settings' ) || '{}' );
		} catch ( e ) {
			settings = {};
		}

		var nonce   = form.getAttribute( 'data-nonce' ) || '';
		var msgBox  = form.querySelector( '.charity-contact-msg' );
		var btn     = form.querySelector( '.charity-contact-btn' );
		var btnText = btn ? btn.querySelector( '.charity-contact-btn-text' ) : null;

		function fail( reason ) {
			// eslint-disable-next-line no-console
			console.error( '[Charity Contact Form] ' + reason );
			showMessage( msgBox, settings.error_message || 'Something went wrong. Please try again.', 'error' );
		}

		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();

			if ( ! window.charityContactData || ! window.charityContactData.ajaxUrl ) {
				fail( 'charityContactData.ajaxUrl is missing — the charity-contact-form script was not localized correctly.' );
				return;
			}

			showMessage( msgBox, '', 'error' );

			var fields = [];
			var hasError = false;
			var firstInvalid = null;

			schema.forEach( function ( f ) {
				var wrap = form.querySelector( '.charity-contact-field[data-name="' + f.name + '"]' );
				if ( ! wrap ) {
					return;
				}
				var value = getFieldValue( wrap, f.type );

				var error = '';
				if ( f.required && ! value.trim() && 'checkbox' !== f.type ) {
					error = 'This field is required.';
				} else if ( f.required && 'checkbox' === f.type && 'yes' !== value ) {
					error = 'This must be checked.';
				} else if ( 'email' === f.type && value && ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( value ) ) {
					error = 'Enter a valid email address.';
				}

				setFieldError( wrap, error );
				if ( error ) {
					hasError = true;
					if ( ! firstInvalid ) {
						firstInvalid = wrap.querySelector( 'input, textarea, select' );
					}
				}

				fields.push( { name: f.name, label: f.label, type: f.type, required: !! f.required, is_reply: !! f.is_reply, value: value } );
			} );

			if ( hasError ) {
				showMessage( msgBox, settings.error_message || 'Please fix the highlighted fields.', 'error' );
				if ( firstInvalid ) {
					firstInvalid.focus();
				}
				return;
			}

			var hpInput = form.querySelector( '.charity-contact-hp input' );
			var tsInput = form.querySelector( 'input[name="ts"]' );

			var body = new URLSearchParams();
			body.set( 'action', 'charity_contact_submit' );
			body.set( 'nonce', nonce );
			body.set( 'fields', JSON.stringify( fields ) );
			body.set( 'settings', JSON.stringify( settings ) );
			body.set( 'page_title', document.title );
			body.set( 'page_url', window.location.href );
			body.set( 'hp', hpInput ? hpInput.value : '' );
			body.set( 'ts', tsInput ? tsInput.value : '' );

			form.classList.add( 'is-sending' );
			if ( btn ) {
				btn.disabled = true;
			}
			if ( btnText && btn ) {
				btnText.textContent = btn.getAttribute( 'data-sending-text' ) || 'Sending…';
			}

			fetch( window.charityContactData.ajaxUrl, {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body.toString(),
				credentials: 'same-origin'
			} )
				.then( function ( r ) {
					// wp_send_json_error() replies with a non-2xx HTTP status
					// (400/403/429/500) but a normal JSON body containing the
					// real message ("Too many submissions...", field errors,
					// etc.) — throwing on !r.ok here would skip straight to
					// the generic catch() below and lose it. Only a truly
					// broken response (PHP fatal before JSON was ever sent)
					// fails to parse, and that's already handled by the
					// catch() on this parse call.
					return r.json();
				} )
				.then( function ( res ) {
					if ( ! res || ! res.success ) {
						var data = res && res.data ? res.data : {};
						if ( data.fields ) {
							Object.keys( data.fields ).forEach( function ( name ) {
								var wrap = form.querySelector( '.charity-contact-field[data-name="' + name + '"]' );
								if ( wrap ) {
									setFieldError( wrap, data.fields[ name ] );
								}
							} );
						}
						showMessage( msgBox, data.message || settings.error_message || 'Please fix the highlighted fields.', 'error' );
						return;
					}

					showMessage( msgBox, ( res.data && res.data.message ) || settings.success_message || 'Thanks! Your message has been sent.', 'success' );
					form.reset();
					schema.forEach( function ( f ) {
						var wrap = form.querySelector( '.charity-contact-field[data-name="' + f.name + '"]' );
						if ( wrap ) {
							setFieldError( wrap, '' );
						}
					} );
				} )
				.catch( function ( err ) {
					fail( 'Request failed: ' + ( err && err.message ? err.message : err ) );
				} )
				.finally( function () {
					form.classList.remove( 'is-sending' );
					if ( btn ) {
						btn.disabled = false;
					}
					if ( btnText && btn ) {
						btnText.textContent = btn.getAttribute( 'data-default-text' ) || 'Send Message';
					}
				} );
		} );
	}

	function initAll( scope ) {
		var root = scope || document;
		root.querySelectorAll( '.charity-contact-form' ).forEach( initForm );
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
					'frontend/element_ready/charity_contact_form.default',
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
