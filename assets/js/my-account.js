/**
 * My Account — avatar upload, form saves, password strength meter, and
 * preference toggles. Every request hits a small dedicated AJAX handler in
 * inc/my-account.php; this file only collects field values and shows the
 * response — no client-side validation duplicates server-side rules.
 */
( function ( $ ) {
	'use strict';

	if ( typeof window.charityAccountData === 'undefined' ) {
		return;
	}

	var data = window.charityAccountData;

	function showMessage( $form, message, isError ) {
		$form.find( '.charity-account-form__msg' )
			.text( message || '' )
			.toggleClass( 'is-error', !! isError )
			.toggleClass( 'is-success', ! isError && !! message );
	}

	// wp_send_json_error() replies with a non-2xx HTTP status (400/401/403),
	// so jQuery always routes those into a request's .fail() callback, never
	// .done() — but the specific message the server sent ("Your password is
	// incorrect.", "That code is incorrect...") is still right there in the
	// response body. Every .fail() callback below must read it through this
	// instead of falling straight to the generic errorText, or every server
	// error looks like the same blank "Something went wrong".
	function ajaxErrorMessage( jqXHR ) {
		var json = jqXHR && jqXHR.responseJSON;
		return ( json && json.data && json.data.message ) || data.errorText;
	}

	/* ---------------- Password show/hide toggle ---------------- */

	$( document ).on( 'click', '[data-charity-password-toggle]', function () {
		var $btn      = $( this );
		var $input    = $btn.siblings( 'input' );
		var isHidden  = 'password' === $input.attr( 'type' );

		$input.attr( 'type', isHidden ? 'text' : 'password' );
		$btn.attr( 'aria-pressed', isHidden ? 'true' : 'false' );
		$btn.find( 'iconify-icon' ).attr( 'icon', isHidden ? 'mingcute:eye-close-line' : 'mingcute:eye-line' );
	} );

	/* ---------------- Avatar upload ---------------- */

	$( document ).on( 'click', '[data-charity-avatar-trigger]', function () {
		$( this ).closest( '.charity-profile-card__avatar-col' ).find( '[data-charity-avatar-input]' ).trigger( 'click' );
	} );

	$( document ).on( 'change', '[data-charity-avatar-input]', function () {
		var input = this;
		if ( ! input.files || ! input.files[ 0 ] ) {
			return;
		}

		var formData = new FormData();
		formData.append( 'action', 'charity_account_upload_avatar' );
		formData.append( 'nonce', data.nonce );
		formData.append( 'avatar', input.files[ 0 ] );

		$.ajax( {
			url: data.ajaxUrl,
			type: 'POST',
			data: formData,
			processData: false,
			contentType: false,
		} ).done( function ( response ) {
			if ( response && response.success ) {
				$( '.charity-account-avatar img, .charity-account-sidebar__avatar' ).attr( 'src', response.data.url );
			} else {
				window.alert( ( response && response.data && response.data.message ) || data.errorText );
			}
		} ).fail( function ( jqXHR ) {
			window.alert( ajaxErrorMessage( jqXHR ) );
		} );
	} );

	/* ---------------- Generic profile/address/emergency/password forms ---------------- */

	var ACTIONS = {
		profile: 'charity_account_save_profile',
		address: 'charity_account_save_address',
		emergency: 'charity_account_save_emergency',
		password: 'charity_account_change_password',
		'apply-volunteer': 'charity_account_apply_volunteer',
	};

	$( document ).on( 'submit', '.charity-account-form', function ( e ) {
		var $form  = $( this );
		var kind   = $form.data( 'charity-account-form' );
		var action = ACTIONS[ kind ];
		// Login/register/forgot-password forms share this same class but
		// have no data-charity-account-form attribute (they submit natively
		// to WC_Form_Handler on wp_loaded, see widget-account-auth.php) —
		// preventDefault() must NOT fire for those, or their real POST
		// never reaches the server and login/register/reset all silently
		// no-op.
		if ( ! action ) {
			return;
		}
		e.preventDefault();

		var payload = { action: action, nonce: data.nonce };
		$form.find( 'input, select, textarea' ).each( function () {
			if ( this.name ) {
				payload[ this.name ] = this.value;
			}
		} );

		var $btn = $form.find( 'button[type="submit"]' );
		$btn.prop( 'disabled', true );
		showMessage( $form, '', false );

		$.post( data.ajaxUrl, payload ).done( function ( response ) {
			if ( response && response.success ) {
				showMessage( $form, ( response.data && response.data.message ) || data.savedText, false );
				if ( 'password' === kind ) {
					$form[ 0 ].reset();
					$form.find( '.charity-account-password-strength__bar span' ).css( 'width', '0%' );
					$form.find( '[data-charity-strength-word]' ).text( '' );
				} else if ( 'apply-volunteer' === kind ) {
					// Reload so the card swaps from the apply-form to the new
					// application's real status, same pattern as the Bookings
					// cancel flow below.
					window.location.reload();
				}
			} else {
				showMessage( $form, ( response && response.data && response.data.message ) || data.errorText, true );
			}
		} ).fail( function ( jqXHR ) {
			showMessage( $form, ajaxErrorMessage( jqXHR ), true );
		} ).always( function () {
			$btn.prop( 'disabled', false );
		} );
	} );

	/* ---------------- Password strength meter ---------------- */

	function scorePassword( value ) {
		var score = 0;
		if ( value.length >= 8 ) score++;
		if ( value.length >= 12 ) score++;
		if ( /[A-Z]/.test( value ) && /[a-z]/.test( value ) ) score++;
		if ( /\d/.test( value ) ) score++;
		if ( /[^A-Za-z0-9]/.test( value ) ) score++;
		return score; // 0-5
	}

	$( document ).on( 'input', '[data-charity-password-strength]', function () {
		var value = this.value;
		var $wrap = $( this ).closest( '.charity-account-form' ).find( '[data-charity-strength-bar]' );
		var $bar  = $wrap.find( '.charity-account-password-strength__bar span' );
		var $word = $wrap.find( '[data-charity-strength-word]' );

		if ( ! value ) {
			$bar.css( { width: '0%', backgroundColor: 'rgba(17, 43, 35, 0.16)' } );
			$word.text( '' );
			return;
		}

		var score = scorePassword( value );
		var pct   = Math.min( 100, ( score / 5 ) * 100 );
		var color = '#b3261e';
		var label = data.weakText;

		if ( score >= 4 ) {
			color = '#00AD6B';
			label = data.strongText;
		} else if ( score >= 2 ) {
			color = '#b8860b';
			label = data.mediumText;
		}

		$bar.css( { width: pct + '%', backgroundColor: color } );
		$word.css( 'color', color ).text( label );
	} );

	/* ---------------- Preference toggles (2FA / login alert) ---------------- */

	$( document ).on( 'change', '[data-charity-toggle]', function () {
		var $input = $( this );
		var key    = $input.data( 'charity-toggle' );

		$.post( data.ajaxUrl, {
			action: 'charity_account_save_toggle',
			nonce: data.nonce,
			key: key,
			value: this.checked ? 'yes' : 'no',
		} ).fail( function ( jqXHR ) {
			$input.prop( 'checked', ! $input.prop( 'checked' ) );
			window.alert( ajaxErrorMessage( jqXHR ) );
		} );
	} );

	/* ---------------- Booking Details — customer note save ---------------- */

	$( document ).on( 'click', '[data-charity-booking-note-save]', function () {
		var $btn  = $( this );
		var $wrap = $btn.closest( '.charity-booking-detail__notes' );
		var note  = $wrap.find( '[data-charity-booking-note]' ).val();

		$btn.prop( 'disabled', true );
		showMessage( $wrap, '', false );

		$.post( data.ajaxUrl, {
			action: 'charity_account_save_booking_note',
			nonce: data.nonce,
			order_id: $btn.data( 'order-id' ),
			item_id: $btn.data( 'item-id' ),
			note: note,
		} ).done( function ( response ) {
			if ( response && response.success ) {
				showMessage( $wrap, ( response.data && response.data.message ) || data.savedText, false );
			} else {
				showMessage( $wrap, ( response && response.data && response.data.message ) || data.errorText, true );
			}
		} ).fail( function ( jqXHR ) {
			showMessage( $wrap, ajaxErrorMessage( jqXHR ), true );
		} ).always( function () {
			$btn.prop( 'disabled', false );
		} );
	} );

	/* ---------------- Invoice — "Download Invoice" opens the browser's own
	   Print dialog (Save as PDF); this theme has no PDF library, so this is
	   the real download mechanism, not a placeholder. See the @media print
	   rules in my-account.css for what actually prints. ---------------- */

	$( document ).on( 'click', '[data-charity-print-invoice]', function () {
		window.print();
	} );

	/* ---------------- Booking Details — cancel booking (confirmation modal) ---------------- */

	function closeCancelModal() {
		var $modal = $( '[data-charity-cancel-modal]' );
		$modal.attr( 'hidden', true );
		$modal.find( '[data-charity-cancel-reason]' ).val( '' );
		$modal.find( '[data-charity-cancel-modal-error]' ).removeClass( 'is-visible' ).text( '' );
	}

	$( document ).on( 'click', '[data-charity-cancel-modal-open]', function () {
		var $modal = $( '[data-charity-cancel-modal]' );
		if ( ! $modal.length ) {
			return;
		}
		$modal.removeAttr( 'hidden' );
		$modal.find( '[data-charity-cancel-reason]' ).trigger( 'focus' );
	} );

	$( document ).on( 'click', '[data-charity-cancel-modal-close]', function ( e ) {
		e.preventDefault();
		closeCancelModal();
	} );

	$( document ).on( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && $( '[data-charity-cancel-modal]' ).is( ':not([hidden])' ) ) {
			closeCancelModal();
		}
	} );

	$( document ).on( 'click', '[data-charity-cancel-modal-confirm]', function () {
		var $btn    = $( this );
		var $modal  = $btn.closest( '[data-charity-cancel-modal]' );
		var $reason = $modal.find( '[data-charity-cancel-reason]' );
		var $error  = $modal.find( '[data-charity-cancel-modal-error]' );
		var reason  = $.trim( $reason.val() );

		if ( ! reason ) {
			$error.text( data.cancelReasonRequiredText || data.errorText ).addClass( 'is-visible' );
			$reason.trigger( 'focus' );
			return;
		}
		$error.removeClass( 'is-visible' ).text( '' );

		var $pageBtn = $( '[data-charity-cancel-modal-open]' );
		var $status  = $pageBtn.find( '[data-charity-cancel-status]' );

		$btn.prop( 'disabled', true );
		$pageBtn.prop( 'disabled', true );

		$.post( data.ajaxUrl, {
			action: 'charity_account_cancel_booking',
			nonce: data.nonce,
			order_id: $btn.data( 'order-id' ),
			item_id: $btn.data( 'item-id' ),
			reason: reason,
		} ).done( function ( response ) {
			if ( response && response.success ) {
				// Server state changed (cancelled, or a request was flagged) —
				// reload so the status badge and this whole card reflect the
				// real, current order state instead of a guessed-at JS copy.
				if ( $status.length ) {
					$status.text( ( response.data && response.data.message ) || data.savedText );
				}
				window.location.reload();
			} else {
				$error.text( ( response && response.data && response.data.message ) || data.errorText ).addClass( 'is-visible' );
				$btn.prop( 'disabled', false );
				$pageBtn.prop( 'disabled', false );
			}
		} ).fail( function ( jqXHR ) {
			$error.text( ajaxErrorMessage( jqXHR ) ).addClass( 'is-visible' );
			$btn.prop( 'disabled', false );
			$pageBtn.prop( 'disabled', false );
		} );
	} );

	/* ---------------- Edit Booking modal ---------------- */

	function closeEditBookingModal( $modal ) {
		$modal.attr( 'hidden', true );
		$modal.find( '[data-charity-edit-booking-error]' ).removeClass( 'is-visible' ).text( '' );
	}

	$( document ).on( 'click', '[data-charity-edit-booking-open]', function () {
		var target = $( this ).attr( 'data-charity-edit-booking-open' );
		var $modal = target ? $( target ) : $();
		if ( ! $modal.length ) {
			return;
		}
		$modal.removeAttr( 'hidden' );
	} );

	$( document ).on( 'click', '[data-charity-edit-booking-close]', function ( e ) {
		e.preventDefault();
		closeEditBookingModal( $( this ).closest( '.charity-edit-booking-modal' ) );
	} );

	$( document ).on( 'keydown', function ( e ) {
		if ( 'Escape' !== e.key ) {
			return;
		}
		$( '.charity-edit-booking-modal' ).not( '[hidden]' ).each( function () {
			closeEditBookingModal( $( this ) );
		} );
	} );

	$( document ).on( 'input', '.charity-edit-booking-modal textarea[data-charity-edit-booking-field="note"]', function () {
		var $textarea = $( this );
		var max       = parseInt( $textarea.attr( 'maxlength' ), 10 ) || 200;
		$textarea.closest( '.charity-edit-booking-modal__field' )
			.find( '[data-charity-edit-booking-count]' )
			.text( $textarea.val().length + '/' + max );
	} );

	$( document ).on( 'click', '[data-charity-edit-booking-save]', function () {
		var $btn    = $( this );
		var $modal  = $btn.closest( '.charity-edit-booking-modal' );
		var $error  = $modal.find( '[data-charity-edit-booking-error]' );

		var addons = [];
		$modal.find( '[data-charity-edit-booking-addon]:checked' ).each( function () {
			addons.push( $( this ).val() );
		} );

		$error.removeClass( 'is-visible' ).text( '' );
		$btn.prop( 'disabled', true );

		$.post( data.ajaxUrl, {
			action: 'charity_account_update_booking',
			nonce: data.nonce,
			order_id: $btn.data( 'order-id' ),
			item_id: $btn.data( 'item-id' ),
			traveler_name: $modal.find( '[data-charity-edit-booking-field="traveler_name"]' ).val(),
			traveler_phone: $modal.find( '[data-charity-edit-booking-field="traveler_phone"]' ).val(),
			pickup_location: $modal.find( '[data-charity-edit-booking-field="pickup_location"]' ).val(),
			note: $modal.find( '[data-charity-edit-booking-field="note"]' ).val(),
			addons: addons,
		} ).done( function ( response ) {
			if ( response && response.success ) {
				// "pending_payment" means the priced part of the request
				// (a paid order's Additional Services) was NOT applied — the
				// customer needs to see that distinction, not just a generic
				// "saved" reload, since it explains why the total hasn't
				// changed yet.
				if ( response.data && 'pending_payment' === response.data.state ) {
					window.alert( response.data.message );
					if ( response.data.pay_url ) {
						// A real WooCommerce payment page for exactly the
						// amount owed — send them straight there instead of
						// reloading back to a page that still shows the old
						// total (which would just look like nothing happened).
						window.location.href = response.data.pay_url;
						return;
					}
				}
				// Reload so every page that shows this booking's price
				// (this modal's own summary, the Booking Details page, My
				// Bookings row) reflects the real, just-saved order state.
				window.location.reload();
			} else {
				$error.text( ( response && response.data && response.data.message ) || data.errorText ).addClass( 'is-visible' );
				$btn.prop( 'disabled', false );
			}
		} ).fail( function ( jqXHR ) {
			$error.text( ajaxErrorMessage( jqXHR ) ).addClass( 'is-visible' );
			$btn.prop( 'disabled', false );
		} );
	} );

	/* ---------------- Write Review modal ---------------- */

	function paintStars( $input, value ) {
		$input.find( '.charity-star-input__star' ).each( function () {
			$( this ).toggleClass( 'is-filled', parseInt( $( this ).data( 'charity-star' ), 10 ) <= value );
		} );
	}

	$( document ).on( 'click', '.charity-star-input__star', function () {
		var $star  = $( this );
		var $input = $star.closest( '[data-charity-star-input]' );
		var value  = parseInt( $star.data( 'charity-star' ), 10 );
		$input.find( '[data-charity-review-field="rating"]' ).val( value );
		paintStars( $input, value );
	} );

	function closeReviewModal( $modal ) {
		$modal.attr( 'hidden', true );
		$modal.find( '[data-charity-review-modal-error]' ).removeClass( 'is-visible' ).text( '' );
		$modal.find( '[data-charity-review-modal-success]' ).removeClass( 'is-visible' ).text( '' );
	}

	$( document ).on( 'click', '[data-charity-review-open]', function () {
		var target = $( this ).attr( 'data-charity-review-open' );
		var $modal = target ? $( target ) : $();
		if ( ! $modal.length ) {
			return;
		}
		$modal.removeAttr( 'hidden' );
	} );

	$( document ).on( 'click', '[data-charity-review-modal-close]', function ( e ) {
		e.preventDefault();
		closeReviewModal( $( this ).closest( '.charity-review-modal' ) );
	} );

	$( document ).on( 'keydown', function ( e ) {
		if ( 'Escape' !== e.key ) {
			return;
		}
		$( '.charity-review-modal' ).not( '[hidden]' ).each( function () {
			closeReviewModal( $( this ) );
		} );
	} );

	$( document ).on( 'click', '[data-charity-review-modal-submit]', function () {
		var $btn     = $( this );
		var $modal   = $btn.closest( '.charity-review-modal' );
		var $error   = $modal.find( '[data-charity-review-modal-error]' );
		var $success = $modal.find( '[data-charity-review-modal-success]' );
		var rating   = parseInt( $modal.find( '[data-charity-review-field="rating"]' ).val(), 10 ) || 0;
		var review   = $.trim( $modal.find( '[data-charity-review-field="review"]' ).val() );

		$error.removeClass( 'is-visible' ).text( '' );
		$success.removeClass( 'is-visible' ).text( '' );

		if ( ! rating ) {
			$error.text( data.reviewRatingRequiredText || data.errorText ).addClass( 'is-visible' );
			return;
		}
		if ( ! review ) {
			$error.text( data.reviewTextRequiredText || data.errorText ).addClass( 'is-visible' );
			return;
		}

		$btn.prop( 'disabled', true );

		$.post( data.ajaxUrl, {
			action: 'charity_account_submit_review',
			nonce: data.nonce,
			tour_id: $btn.data( 'tour-id' ),
			rating: rating,
			review: review,
			name: $modal.find( '[data-charity-review-field="name"]' ).val(),
			email: $modal.find( '[data-charity-review-field="email"]' ).val(),
		} ).done( function ( response ) {
			if ( response && response.success ) {
				$success.text( ( response.data && response.data.message ) || data.savedText ).addClass( 'is-visible' );
				window.setTimeout( function () {
					closeReviewModal( $modal );
				}, 1800 );
			} else {
				$error.text( ( response && response.data && response.data.message ) || data.errorText ).addClass( 'is-visible' );
			}
			$btn.prop( 'disabled', false );
		} ).fail( function ( jqXHR ) {
			$error.text( ajaxErrorMessage( jqXHR ) ).addClass( 'is-visible' );
			$btn.prop( 'disabled', false );
		} );
	} );

	/* ---------------- Account Auth — login/register/forgot-password toggle ---------------- */

	$( document ).on( 'click', '[data-charity-auth-switch]', function () {
		var target = $( this ).data( 'charity-auth-switch' );
		var $auth  = $( this ).closest( '.charity-account-auth' );

		$auth.find( '.charity-account-auth__panel' ).attr( 'hidden', true );
		$auth.find( '[data-charity-auth-panel="' + target + '"]' ).removeAttr( 'hidden' );
		$auth.attr( 'data-charity-auth-active', target );
	} );

	// The register form only shows Name/Email — no separate "choose a
	// username" field — so the hidden username WC_Form_Handler needs is
	// derived here from the email right before the form's native submit.
	// A random suffix keeps it collision-safe without a server round trip;
	// on the rare case it's still taken, WC's own "username already
	// registered" error shows and simply resubmitting tries a fresh suffix.
	$( document ).on( 'submit', '[data-charity-register-form]', function () {
		var $form    = $( this );
		var email    = $form.find( 'input[name="email"]' ).val() || '';
		var local    = ( email.split( '@' )[ 0 ] || 'user' ).toLowerCase().replace( /[^a-z0-9]/g, '' );
		var base     = local || 'user';
		var suffix   = Math.floor( 1000 + Math.random() * 9000 );

		$form.find( '[data-charity-auth-username]' ).val( base + suffix );
	} );

	// Reveal the Team/Message fields only once "I want to volunteer" is
	// checked — kept hidden (not removed) so the fields simply submit
	// empty when unchecked, no extra JS needed on the PHP side to ignore them.
	$( document ).on( 'change', '[data-charity-interest-volunteer]', function () {
		$( this )
			.closest( '[data-charity-interest-group]' )
			.find( '[data-charity-interest-volunteer-fields]' )
			.attr( 'hidden', ! this.checked );
	} );

	/* ---------------- Two-Factor Authentication — setup / disable ---------------- */

	$( document ).on( 'click', '[data-charity-2fa-start]', function () {
		var $card = $( this ).closest( '[data-charity-2fa]' );

		$.post( data.ajaxUrl, { action: 'charity_2fa_start_setup', nonce: data.nonce } )
			.done( function ( response ) {
				if ( ! response || ! response.success ) {
					window.alert( ( response && response.data && response.data.message ) || data.errorText );
					return;
				}
				var d = response.data;
				$card.find( '[data-charity-2fa-secret]' ).text( d.secret );

				var $qr = $card.find( '[data-charity-2fa-qr]' ).empty();
				if ( window.qrcode && d.otpauth_uri ) {
					try {
						var qr = window.qrcode( 0, 'M' );
						qr.addData( d.otpauth_uri );
						qr.make();
						$qr.html( qr.createSvgTag( 4 ) );
					} catch ( e ) {
						// QR generation failed — manual key entry below still works.
					}
				}

				var $list = $card.find( '[data-charity-2fa-backup-codes]' ).empty();
				$.each( d.backup_codes, function ( i, code ) {
					$list.append( $( '<span></span>' ).text( code ) );
				} );

				$card.find( '.charity-2fa__off' ).attr( 'hidden', true );
				$card.find( '.charity-2fa__setup' ).removeAttr( 'hidden' );
			} )
			.fail( function ( jqXHR ) {
				window.alert( ajaxErrorMessage( jqXHR ) );
			} );
	} );

	$( document ).on( 'change', '[data-charity-2fa-saved-codes]', function () {
		var $card = $( this ).closest( '[data-charity-2fa]' );
		$card.find( '[data-charity-2fa-confirm]' ).prop( 'disabled', ! this.checked );
	} );

	$( document ).on( 'click', '[data-charity-2fa-copy-secret]', function () {
		var text = $( this ).closest( '.charity-2fa__secret-box' ).find( '[data-charity-2fa-secret]' ).text();
		if ( navigator.clipboard ) {
			navigator.clipboard.writeText( text );
		}
	} );

	$( document ).on( 'click', '[data-charity-2fa-confirm]', function () {
		var $card = $( this ).closest( '[data-charity-2fa]' );
		var $btn  = $( this );
		var code  = $card.find( '[data-charity-2fa-confirm-code]' ).val();
		var $msg  = $card.find( '[data-charity-2fa-setup-msg]' );

		$btn.prop( 'disabled', true );
		$.post( data.ajaxUrl, { action: 'charity_2fa_confirm_setup', nonce: data.nonce, code: code } )
			.done( function ( response ) {
				if ( response && response.success ) {
					window.location.reload();
				} else {
					$msg.text( ( response && response.data && response.data.message ) || data.errorText ).addClass( 'is-error' );
					$btn.prop( 'disabled', false );
				}
			} )
			.fail( function ( jqXHR ) {
				$msg.text( ajaxErrorMessage( jqXHR ) ).addClass( 'is-error' );
				$btn.prop( 'disabled', false );
			} );
	} );

	$( document ).on( 'click', '[data-charity-2fa-disable]', function () {
		var $card    = $( this ).closest( '[data-charity-2fa]' );
		var $btn     = $( this );
		var password = $card.find( '[data-charity-2fa-disable-password]' ).val();
		var $msg     = $card.find( '[data-charity-2fa-disable-msg]' );

		$btn.prop( 'disabled', true );
		$.post( data.ajaxUrl, { action: 'charity_2fa_disable', nonce: data.nonce, password: password } )
			.done( function ( response ) {
				if ( response && response.success ) {
					window.location.reload();
				} else {
					$msg.text( ( response && response.data && response.data.message ) || data.errorText ).addClass( 'is-error' );
					$btn.prop( 'disabled', false );
				}
			} )
			.fail( function ( jqXHR ) {
				$msg.text( ajaxErrorMessage( jqXHR ) ).addClass( 'is-error' );
				$btn.prop( 'disabled', false );
			} );
	} );

	/* ---------------- Two-Factor Authentication — login-time verification ---------------- */

	$( document ).on( 'click', '[data-charity-2fa-verify-submit]', function () {
		var $panel = $( this ).closest( '[data-charity-2fa-verify-form]' );
		var $btn   = $( this );
		var token  = $panel.find( '[data-charity-2fa-verify-token]' ).val();
		var code   = $panel.find( '[data-charity-2fa-verify-code]' ).val();
		var $msg   = $panel.find( '[data-charity-2fa-verify-msg]' );

		$btn.prop( 'disabled', true );
		$.post( data.ajaxUrl, { action: 'charity_2fa_verify_login', nonce: data.nonce, token: token, code: code } )
			.done( function ( response ) {
				if ( response && response.success && response.data && response.data.redirect ) {
					window.location.href = response.data.redirect;
				} else {
					$msg.text( ( response && response.data && response.data.message ) || data.errorText ).addClass( 'is-error' );
					$btn.prop( 'disabled', false );
				}
			} )
			.fail( function ( jqXHR ) {
				$msg.text( ajaxErrorMessage( jqXHR ) ).addClass( 'is-error' );
				$btn.prop( 'disabled', false );
			} );
	} );

	/* ---------------- Sidebar collapse/expand (desktop/tablet only) ----------------
	 * Below 900px the collapse button itself is hidden (see my-account.css)
	 * — navigation becomes a fixed bottom tab bar there instead, so this
	 * persisted collapsed/expanded preference only matters ≥901px. */

	var SIDEBAR_COLLAPSE_KEY = 'charityAccountSidebarCollapsed';

	function applySidebarCollapsed( $sidebar, collapsed ) {
		$sidebar.toggleClass( 'is-collapsed', collapsed );
		$sidebar.find( '[data-charity-sidebar-toggle]' ).attr( 'aria-expanded', collapsed ? 'false' : 'true' );
	}

	// Apply the saved state with transitions suppressed first, so restoring
	// a collapsed sidebar on page load doesn't visibly animate open-then-shut.
	$( '[data-charity-sidebar]' ).each( function () {
		var $sidebar  = $( this ).addClass( 'no-transition' );
		var collapsed = window.localStorage.getItem( SIDEBAR_COLLAPSE_KEY ) === '1';
		applySidebarCollapsed( $sidebar, collapsed );
		void $sidebar[ 0 ].offsetWidth; // force reflow before re-enabling transitions
		$sidebar.removeClass( 'no-transition' );
	} );

	$( document ).on( 'click', '[data-charity-sidebar-toggle]', function () {
		var $sidebar  = $( this ).closest( '[data-charity-sidebar]' );
		var collapsed = ! $sidebar.hasClass( 'is-collapsed' );
		applySidebarCollapsed( $sidebar, collapsed );
		window.localStorage.setItem( SIDEBAR_COLLAPSE_KEY, collapsed ? '1' : '0' );
	} );

} )( jQuery );
