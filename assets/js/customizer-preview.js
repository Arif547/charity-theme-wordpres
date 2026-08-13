/**
 * Charity - Customizer live preview.
 *
 * Updates the preview instantly for settings that use 'postMessage'
 * transport, so the user sees changes without a full refresh.
 */
( function ( $ ) {
	'use strict';

	// Set a CSS custom property on :root.
	function setRootVar( name, val ) {
		document.documentElement.style.setProperty( name, val );
	}

	/* --- Typography: size & scale --- */

	wp.customize( 'charity_body_font_size', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-body-size', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	wp.customize( 'charity_heading_scale', function ( value ) {
		value.bind( function ( newScale ) {
			setRootVar( '--charity-heading-scale', parseInt( newScale, 10 ) / 100 );
		} );
	} );

	/* --- Typography: colors --- */

	wp.customize( 'charity_body_color', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-body-color', newColor );
		} );
	} );

	wp.customize( 'charity_heading_color', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-heading-color', newColor );
		} );
	} );

	wp.customize( 'charity_link_color', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-link-color', newColor );
		} );
	} );

	/* --- Header & footer colors --- */

	wp.customize( 'charity_header_bg', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-header-bg', newColor );
		} );
	} );

	wp.customize( 'charity_footer_bg', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-footer-bg', newColor );
		} );
	} );

	wp.customize( 'charity_footer_text', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-footer-text', newColor );
		} );
	} );

	/* --- Footer: general --- */

	wp.customize( 'charity_footer_bg_image', function ( value ) {
		value.bind( function ( newUrl ) {
			setRootVar( '--charity-ft-img', newUrl ? 'url(' + newUrl + ')' : 'none' );
			var overlaySetting = wp.customize( 'charity_footer_overlay' );
			var overlay        = overlaySetting ? parseInt( overlaySetting.get(), 10 ) : 30;
			setRootVar( '--charity-ft-overlay', 'rgba(0,0,0,' + ( newUrl ? overlay / 100 : 0 ) + ')' );
		} );
	} );

	wp.customize( 'charity_footer_overlay', function ( value ) {
		value.bind( function ( newVal ) {
			var imgSetting = wp.customize( 'charity_footer_bg_image' );
			var hasImg     = imgSetting && imgSetting.get();
			setRootVar( '--charity-ft-overlay', 'rgba(0,0,0,' + ( hasImg ? ( parseInt( newVal, 10 ) || 0 ) / 100 : 0 ) + ')' );
		} );
	} );

	/* --- Footer: brand --- */

	wp.customize( 'charity_footer_logo_text', function ( value ) {
		value.bind( function ( newText ) {
			var fallback = ( window.charityPreviewData && window.charityPreviewData.siteName ) || '';
			$( '.charity-ft__logo a' ).text( newText && newText.trim() !== '' ? newText : fallback );
		} );
	} );

	wp.customize( 'charity_footer_logo_size', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-ft-logo-size', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	wp.customize( 'charity_footer_logo_color', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-ft-logo-color', newColor || 'var(--charity-footer-text)' );
		} );
	} );

	wp.customize( 'charity_footer_tagline', function ( value ) {
		value.bind( function ( newText ) {
			var fallback = ( window.charityPreviewData && window.charityPreviewData.siteTagline ) || '';
			var text     = newText && newText.trim() !== '' ? newText : fallback;
			$( '.charity-ft__tagline' ).text( text ).toggle( text.trim() !== '' );
		} );
	} );

	wp.customize( 'charity_footer_tagline_size', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-ft-tag-size', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	wp.customize( 'charity_footer_tagline_color', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-ft-tag-color', newColor || 'var(--charity-footer-text)' );
		} );
	} );

	/* --- Footer: payment badges --- */

	wp.customize( 'charity_footer_pay_show', function ( value ) {
		value.bind( function ( isShown ) {
			$( '.charity-ft__payments' ).toggle( !! isShown );
		} );
	} );

	wp.customize( 'charity_footer_pay_title', function ( value ) {
		value.bind( function ( newText ) {
			$( '.charity-ft__pay-title' ).text( newText );
		} );
	} );

	wp.customize( 'charity_footer_pay_title_size', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-ft-pay-size', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	[ 'visa', 'amex', 'mastercard', 'paypal', 'payoneer', 'gpay' ].forEach( function ( card ) {
		wp.customize( 'charity_footer_pay_' + card, function ( value ) {
			value.bind( function ( isShown ) {
				$( '.charity-ft__card--' + card ).toggle( !! isShown );
			} );
		} );
	} );

	/* --- Footer: menu columns --- */

	wp.customize( 'charity_footer_social_title', function ( value ) {
		value.bind( function ( newText ) {
			$( '.charity-ft__col-title--social' ).text( newText );
		} );
	} );

	wp.customize( 'charity_footer_pages_title', function ( value ) {
		value.bind( function ( newText ) {
			$( '.charity-ft__col-title--pages' ).text( newText );
		} );
	} );

	wp.customize( 'charity_footer_col_title_size', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-ft-title-size', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	wp.customize( 'charity_footer_col_title_color', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-ft-title-color', newColor || 'var(--charity-footer-text)' );
		} );
	} );

	wp.customize( 'charity_footer_link_size', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-ft-link-size', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	wp.customize( 'charity_footer_link_color', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-ft-link-color', newColor || 'var(--charity-footer-text)' );
		} );
	} );

	wp.customize( 'charity_footer_link_hover', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-ft-link-hover', newColor || 'var(--charity-ft-link-color)' );
		} );
	} );

	/* --- Footer: bottom bar --- */

	wp.customize( 'charity_footer_text_content', function ( value ) {
		value.bind( function ( newText ) {
			if ( newText && newText.trim() !== '' ) {
				$( '.charity-ft__copy' ).html( newText );
			}
		} );
	} );

	wp.customize( 'charity_footer_bottom_size', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-ft-bottom-size', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	wp.customize( 'charity_footer_bottom_color', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-ft-bottom-color', newColor || 'var(--charity-footer-text)' );
		} );
	} );

	/* --- Header: sticky --- */

	wp.customize( 'charity_header_sticky', function ( value ) {
		value.bind( function ( isSticky ) {
			$( '.site-header' ).toggleClass( 'site-header--sticky', !! isSticky );
		} );
	} );

	/* --- Header: nav colors --- */

	wp.customize( 'charity_header_nav_color', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-nav-color', newColor || '#1f2937' );
		} );
	} );

	wp.customize( 'charity_header_nav_active', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-nav-active', newColor || '#14432f' );
		} );
	} );

	/* --- Header: logo & nav sizing --- */

	wp.customize( 'charity_logo_height', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-logo-h', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	wp.customize( 'charity_nav_font_size', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-nav-size', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	wp.customize( 'charity_nav_gap', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-nav-gap', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	/* --- Header: CTA button --- */

	wp.customize( 'charity_header_cta_show', function ( value ) {
		value.bind( function ( isShown ) {
			$( '.charity-hd' ).toggleClass( 'charity-hd--no-cta', ! isShown );
		} );
	} );

	wp.customize( 'charity_header_cta_text', function ( value ) {
		value.bind( function ( newText ) {
			$( '.charity-hd__cta-text' ).text( newText );
		} );
	} );

	wp.customize( 'charity_header_cta_url', function ( value ) {
		value.bind( function ( newUrl ) {
			$( '.charity-hd__cta' ).attr( 'href', newUrl || '#' );
		} );
	} );

	wp.customize( 'charity_header_cta_new_tab', function ( value ) {
		value.bind( function ( isBlank ) {
			var $cta = $( '.charity-hd__cta' );
			if ( isBlank ) {
				$cta.attr( { target: '_blank', rel: 'noopener' } );
			} else {
				$cta.removeAttr( 'target' ).removeAttr( 'rel' );
			}
		} );
	} );

	wp.customize( 'charity_header_cta_bg', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-cta-bg', newColor || '#064e3b' );
			// No custom hover color set → auto hover shade follows the new bg.
			var hoverSetting = wp.customize( 'charity_header_cta_hover_bg' );
			if ( ! hoverSetting || ! hoverSetting.get() ) {
				setRootVar( '--charity-cta-hover-bg', newColor || '#064e3b' );
			}
		} );
	} );

	wp.customize( 'charity_header_cta_color', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-cta-color', newColor || '#ffffff' );
		} );
	} );

	wp.customize( 'charity_header_cta_icon_color', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-cta-icon-color', newColor || 'var(--charity-cta-color)' );
		} );
	} );

	wp.customize( 'charity_header_cta_radius', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-cta-radius', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	wp.customize( 'charity_header_cta_text_size', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-cta-size', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	wp.customize( 'charity_header_cta_circle_bg', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-cta-circle-bg', newColor || 'transparent' );
		} );
	} );

	wp.customize( 'charity_header_cta_circle_border', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-cta-circle-border', newColor || 'rgba(255,255,255,.65)' );
		} );
	} );

	/* --- Header: CTA icon / sizes / hover --- */

	// SVG markup comes from PHP (charity_header_cta_icons) via wp_localize_script.
	var ctaIcons = ( window.charityPreviewData && window.charityPreviewData.ctaIcons ) || {};

	function renderCtaIcon( icon ) {
		var $cta = $( '.charity-hd__cta' );
		if ( 'none' === icon ) {
			$cta.addClass( 'charity-hd__cta--no-icon' );
			return;
		}
		$cta.removeClass( 'charity-hd__cta--no-icon' );

		var html;
		if ( 'custom' === icon ) {
			var urlSetting = wp.customize( 'charity_header_cta_icon_custom' );
			var url        = urlSetting ? urlSetting.get() : '';
			html = url
				? '<img src="' + url + '" alt="">'
				: ctaIcons[ 'arrow-top-right' ];
		} else {
			html = ctaIcons[ icon ] || ctaIcons[ 'arrow-top-right' ];
		}
		if ( html ) {
			$cta.find( '.charity-hd__cta-circle' ).html( html );
		}
	}

	wp.customize( 'charity_header_cta_icon', function ( value ) {
		value.bind( renderCtaIcon );
	} );

	wp.customize( 'charity_header_cta_icon_custom', function ( value ) {
		value.bind( function () {
			var iconSetting = wp.customize( 'charity_header_cta_icon' );
			if ( iconSetting && 'custom' === iconSetting.get() ) {
				renderCtaIcon( 'custom' );
			}
		} );
	} );

	wp.customize( 'charity_header_width', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-hd-w', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	wp.customize( 'charity_header_cta_hover_bg', function ( value ) {
		value.bind( function ( newColor ) {
			if ( newColor ) {
				setRootVar( '--charity-cta-hover-bg', newColor );
				setRootVar( '--charity-cta-hover-filter', 'none' );
			} else {
				setRootVar( '--charity-cta-hover-bg', '' );
				setRootVar( '--charity-cta-hover-filter', 'brightness(1.15)' );
			}
		} );
	} );

	wp.customize( 'charity_header_cta_icon_size', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-cta-icon-size', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	wp.customize( 'charity_header_cta_circle_size', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-cta-circle-size', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	/* --- Header: menu typography --- */

	// Load a Google font stylesheet into the preview on demand.
	function loadPreviewFont( key, font ) {
		if ( ! font.google ) {
			return;
		}
		var id = 'charity-preview-font-' + key;
		if ( document.getElementById( id ) ) {
			return;
		}
		var link = document.createElement( 'link' );
		link.id   = id;
		link.rel  = 'stylesheet';
		link.href = 'https://fonts.googleapis.com/css2?family=' +
			encodeURIComponent( font.google )
				.replace( /%3A/g, ':' ).replace( /%3B/g, ';' )
				.replace( /%2C/g, ',' ).replace( /%40/g, '@' )
				.replace( /%2B/g, '+' ) +
			'&display=swap';
		document.head.appendChild( link );
	}

	wp.customize( 'charity_nav_font_family', function ( value ) {
		value.bind( function ( newKey ) {
			var fonts = ( window.charityPreviewData && window.charityPreviewData.fonts ) || {};
			if ( 'inherit' === newKey || ! fonts[ newKey ] ) {
				setRootVar( '--charity-nav-font', 'var(--charity-body-font)' );
				return;
			}
			loadPreviewFont( newKey, fonts[ newKey ] );
			setRootVar( '--charity-nav-font', fonts[ newKey ].stack );
		} );
	} );

	wp.customize( 'charity_nav_font_weight', function ( value ) {
		value.bind( function ( newWeight ) {
			setRootVar( '--charity-nav-weight', newWeight );
		} );
	} );

	wp.customize( 'charity_nav_line_height', function ( value ) {
		value.bind( function ( newLh ) {
			setRootVar( '--charity-nav-lh', parseFloat( newLh ) || 1.5 );
		} );
	} );

	wp.customize( 'charity_nav_transform', function ( value ) {
		value.bind( function ( newTransform ) {
			setRootVar( '--charity-nav-transform', newTransform || 'none' );
		} );
	} );

	/* --- Header: CTA typography & spacing --- */

	wp.customize( 'charity_header_cta_font_family', function ( value ) {
		value.bind( function ( newKey ) {
			var fonts = ( window.charityPreviewData && window.charityPreviewData.fonts ) || {};
			if ( 'inherit' === newKey || ! fonts[ newKey ] ) {
				setRootVar( '--charity-cta-font', 'var(--charity-body-font)' );
				return;
			}
			loadPreviewFont( newKey, fonts[ newKey ] );
			setRootVar( '--charity-cta-font', fonts[ newKey ].stack );
		} );
	} );

	wp.customize( 'charity_header_cta_font_weight', function ( value ) {
		value.bind( function ( newWeight ) {
			setRootVar( '--charity-cta-weight', newWeight );
		} );
	} );

	// Elementor-style dimension settings → 4 CSS vars each.
	function bindDimensions( settingId, varPrefix ) {
		wp.customize( settingId, function ( value ) {
			value.bind( function ( json ) {
				var dims = {};
				try {
					dims = JSON.parse( json ) || {};
				} catch ( err ) {}
				[ 'top', 'right', 'bottom', 'left' ].forEach( function ( side ) {
					setRootVar(
						varPrefix + side.charAt( 0 ),
						( parseInt( dims[ side ], 10 ) || 0 ) + 'px'
					);
				} );
			} );
		} );
	}

	bindDimensions( 'charity_header_cta_padding', '--charity-cta-pad-' );
	bindDimensions( 'charity_header_cta_margin', '--charity-cta-m-' );

	/* --- Header: Account Button ---
	   Note: the logged-out markup (login text + icon) only exists in the
	   DOM when the preview is viewed as a logged-out visitor — while
	   previewing logged in (the normal case for whoever's in the
	   Customizer), only the avatar+name markup is rendered, so those two
	   settings won't visibly change here even though they apply correctly
	   once saved. The colors/size/radius settings below use CSS variables
	   shared by both states, so those always preview live either way. */

	wp.customize( 'charity_header_account_show', function ( value ) {
		value.bind( function ( isShown ) {
			$( '.charity-hd' ).toggleClass( 'charity-hd--no-account', ! isShown );
		} );
	} );

	wp.customize( 'charity_header_account_text', function ( value ) {
		value.bind( function ( newText ) {
			$( '.charity-hd__account.is-logged-out .charity-header-account__name' ).text( newText );
		} );
	} );

	wp.customize( 'charity_header_account_link', function ( value ) {
		value.bind( function ( newUrl ) {
			if ( newUrl ) {
				$( '.charity-hd__account' ).attr( 'href', newUrl );
			}
		} );
	} );

	wp.customize( 'charity_header_account_new_tab', function ( value ) {
		value.bind( function ( isBlank ) {
			var $account = $( '.charity-hd__account' );
			if ( isBlank ) {
				$account.attr( { target: '_blank', rel: 'noopener' } );
			} else {
				$account.removeAttr( 'target' ).removeAttr( 'rel' );
			}
		} );
	} );

	// SVG markup comes from PHP (charity_header_account_icons) via wp_localize_script.
	var accountIcons = ( window.charityPreviewData && window.charityPreviewData.accountIcons ) || {};

	function renderAccountIcon( icon ) {
		var $iconWrap = $( '.charity-hd__account.is-logged-out .charity-header-account__icon--arrow' );
		if ( ! $iconWrap.length ) {
			return;
		}
		if ( 'none' === icon ) {
			$iconWrap.html( '' );
			return;
		}

		var html;
		if ( 'custom' === icon ) {
			var urlSetting = wp.customize( 'charity_header_account_icon_custom' );
			var url        = urlSetting ? urlSetting.get() : '';
			html = url ? '<img src="' + url + '" alt="">' : accountIcons.user;
		} else {
			html = accountIcons[ icon ] || accountIcons.user;
		}
		if ( html ) {
			$iconWrap.html( html );
		}
	}

	wp.customize( 'charity_header_account_icon', function ( value ) {
		value.bind( renderAccountIcon );
	} );

	wp.customize( 'charity_header_account_icon_custom', function ( value ) {
		value.bind( function () {
			var iconSetting = wp.customize( 'charity_header_account_icon' );
			if ( iconSetting && 'custom' === iconSetting.get() ) {
				renderAccountIcon( 'custom' );
			}
		} );
	} );

	wp.customize( 'charity_header_account_bg', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-ha-bg', newColor || '#064e3b' );
		} );
	} );

	wp.customize( 'charity_header_account_bg_hover', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-ha-bg-hover', newColor || '#053f2f' );
		} );
	} );

	wp.customize( 'charity_header_account_color', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-ha-color', newColor || '#ffffff' );
		} );
	} );

	wp.customize( 'charity_header_account_icon_bg', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-ha-icon-bg', newColor || '#ffffff' );
		} );
	} );

	wp.customize( 'charity_header_account_icon_color', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-ha-icon-color', newColor || '#112b23' );
		} );
	} );

	wp.customize( 'charity_header_account_circle_size', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-ha-circle-size', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	wp.customize( 'charity_header_account_radius', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-ha-radius', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	/* --- Fundraising: Donate Button (inc/customizer.php's 'charity_donate'
	   section) --- */

	function updateDonateHover() {
		var accentSetting = wp.customize( 'charity_donate_bg' );
		var hoverSetting   = wp.customize( 'charity_donate_hover_bg' );
		var accent = accentSetting ? accentSetting.get() : '#e8722c';
		var hover  = hoverSetting ? hoverSetting.get() : '';
		setRootVar( '--charity-donate-hover-bg', hover || accent || '#e8722c' );
		setRootVar( '--charity-donate-hover-filter', hover ? 'none' : 'brightness(1.1)' );
	}

	wp.customize( 'charity_donate_bg', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-donate-bg', newColor || '#e8722c' );
			updateDonateHover();
		} );
	} );

	wp.customize( 'charity_donate_color', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-donate-color', newColor || '#ffffff' );
		} );
	} );

	wp.customize( 'charity_donate_hover_bg', function ( value ) {
		value.bind( function () {
			updateDonateHover();
		} );
	} );

	wp.customize( 'charity_donate_font_family', function ( value ) {
		value.bind( function ( newKey ) {
			var fonts = ( window.charityPreviewData && window.charityPreviewData.fonts ) || {};
			if ( 'inherit' === newKey || ! fonts[ newKey ] ) {
				setRootVar( '--charity-donate-font', 'var(--charity-body-font)' );
				return;
			}
			loadPreviewFont( newKey, fonts[ newKey ] );
			setRootVar( '--charity-donate-font', fonts[ newKey ].stack );
		} );
	} );

	wp.customize( 'charity_donate_font_weight', function ( value ) {
		value.bind( function ( newWeight ) {
			setRootVar( '--charity-donate-weight', newWeight );
		} );
	} );

	wp.customize( 'charity_donate_font_size', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-donate-size', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	wp.customize( 'charity_donate_radius', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-donate-radius', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	bindDimensions( 'charity_donate_padding', '--charity-donate-pad-' );
	bindDimensions( 'charity_donate_margin', '--charity-donate-m-' );

	/* --- Fundraising: Donate Popup (inc/customizer.php's
	   'charity_donate_modal' section) — the shared "Make a Donation" modal.
	   Its own Donate button reuses the charity-donate-* vars bound above,
	   not duplicated here. --- */

	// #rrggbb -> "r,g,b", for building the fixed-55%-opacity overlay color.
	function hexToRgbTriplet( hex ) {
		var m = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec( hex || '' );
		if ( ! m ) {
			return '15,51,39';
		}
		return [ parseInt( m[ 1 ], 16 ), parseInt( m[ 2 ], 16 ), parseInt( m[ 3 ], 16 ) ].join( ',' );
	}

	wp.customize( 'charity_donate_modal_width', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-donate-modal-width', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	wp.customize( 'charity_donate_modal_bg', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-donate-modal-bg', newColor || '#ffffff' );
		} );
	} );

	wp.customize( 'charity_donate_modal_radius', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-donate-modal-radius', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	bindDimensions( 'charity_donate_modal_padding', '--charity-donate-modal-pad-' );

	wp.customize( 'charity_donate_modal_overlay', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-donate-modal-overlay', 'rgba(' + hexToRgbTriplet( newColor ) + ',.55)' );
		} );
	} );

	wp.customize( 'charity_donate_modal_title_color', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-donate-modal-title', newColor || '#1d1d1f' );
		} );
	} );

	wp.customize( 'charity_donate_modal_title_font_family', function ( value ) {
		value.bind( function ( newKey ) {
			var fonts = ( window.charityPreviewData && window.charityPreviewData.fonts ) || {};
			if ( 'inherit' === newKey || ! fonts[ newKey ] ) {
				setRootVar( '--charity-donate-modal-title-font', 'var(--charity-heading-font)' );
				return;
			}
			loadPreviewFont( newKey, fonts[ newKey ] );
			setRootVar( '--charity-donate-modal-title-font', fonts[ newKey ].stack );
		} );
	} );

	wp.customize( 'charity_donate_modal_title_weight', function ( value ) {
		value.bind( function ( newWeight ) {
			setRootVar( '--charity-donate-modal-title-weight', newWeight );
		} );
	} );

	wp.customize( 'charity_donate_modal_title_size', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-donate-modal-title-size', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	wp.customize( 'charity_donate_modal_subtitle_color', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-donate-modal-subtitle-color', newColor || '#6e6e73' );
		} );
	} );

	wp.customize( 'charity_donate_modal_subtitle_size', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-donate-modal-subtitle-size', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	wp.customize( 'charity_donate_modal_tile_bg', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-donate-modal-tile-bg', newColor || '#f5f4f0' );
		} );
	} );

	wp.customize( 'charity_donate_modal_tile_color', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-donate-modal-tile-color', newColor || '#1d1d1f' );
		} );
	} );

	wp.customize( 'charity_donate_modal_tile_border', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-donate-modal-tile-border', newColor || '#e5e7eb' );
		} );
	} );

	wp.customize( 'charity_donate_modal_tile_size', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-donate-modal-tile-size', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	wp.customize( 'charity_donate_modal_tile_radius', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-donate-modal-tile-radius', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	wp.customize( 'charity_donate_modal_input_border', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-donate-modal-input-border', newColor || '#e5e7eb' );
		} );
	} );

	wp.customize( 'charity_donate_modal_input_radius', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-donate-modal-input-radius', parseInt( newSize, 10 ) + 'px' );
		} );
	} );

	wp.customize( 'charity_donate_modal_close_bg', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-donate-modal-close-bg', newColor || '#f5f4f0' );
		} );
	} );

	wp.customize( 'charity_donate_modal_close_color', function ( value ) {
		value.bind( function ( newColor ) {
			setRootVar( '--charity-donate-modal-close-color', newColor || '#1d1d1f' );
		} );
	} );

	wp.customize( 'charity_donate_modal_close_size', function ( value ) {
		value.bind( function ( newSize ) {
			setRootVar( '--charity-donate-modal-close-size', parseInt( newSize, 10 ) + 'px' );
		} );
	} );
} )( jQuery );
