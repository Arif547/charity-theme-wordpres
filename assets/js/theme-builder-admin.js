/**
 * Charity Theme Builder — admin screen behavior.
 *
 * Card grid filtering/search · 2-step create modal · condition builder
 * modal with live plain-language summary & priority · status toggle,
 * inline rename, duplicate, delete. All via admin-ajax (charity_tb_nonce).
 */
( function ( $ ) {
	'use strict';

	var TB = window.charityTB || { conditions: {}, terms: {}, i18n: {} };

	function post( action, data ) {
		return $.post( TB.ajaxUrl, $.extend( { action: action, nonce: TB.nonce }, data ) );
	}

	/* ══════════ Modal helpers ══════════ */

	function openModal( id ) {
		$( id ).prop( 'hidden', false );
		$( 'body' ).addClass( 'charity-tb-modal-open' );
	}

	function closeModals() {
		$( '.charity-tb-modal' ).prop( 'hidden', true );
		$( 'body' ).removeClass( 'charity-tb-modal-open' );
	}

	$( document ).on( 'click', '.charity-tb-modal__close, .charity-tb-modal__backdrop', closeModals );
	$( document ).on( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			closeModals();
		}
	} );

	/* ══════════ Toolbar: filter tabs + search ══════════ */

	function applyFilter() {
		var type   = $( '.charity-tb-tab.is-active' ).data( 'filter' ) || 'all';
		var query  = ( $( '.charity-tb-search' ).val() || '' ).toLowerCase().trim();
		var shown  = 0;
		var $cards = $( '.charity-tb-card[data-id]' );

		$cards.each( function () {
			var $c      = $( this );
			var trashed = 'trash' === $c.data( 'status' );
			var matches = ! query || String( $c.data( 'title' ) ).indexOf( query ) !== -1;
			var ok;

			if ( 'trash' === type ) {
				ok = trashed && matches;
			} else {
				ok = ! trashed && ( 'all' === type || $c.data( 'type' ) === type ) && matches;
			}

			$c.toggle( ok );
			if ( ok ) {
				shown++;
			}
		} );

		$( '[data-empty="filter"]' ).prop( 'hidden', ! ( $cards.length && ! shown ) );
	}

	$( document ).on( 'click', '.charity-tb-tab', function () {
		$( '.charity-tb-tab' ).removeClass( 'is-active' );
		$( this ).addClass( 'is-active' );
		applyFilter();
	} );

	$( document ).on( 'input', '.charity-tb-search', applyFilter );

	/* ══════════ Add New — 2-step modal ══════════ */

	var newType = '';

	$( document ).on( 'click', '.charity-tb-open-new', function () {
		newType = '';
		$( '#charity-tb-new-modal .charity-tb-step[data-step="1"]' ).prop( 'hidden', false );
		$( '#charity-tb-new-modal .charity-tb-step[data-step="2"]' ).prop( 'hidden', true );
		openModal( '#charity-tb-new-modal' );
	} );

	$( document ).on( 'click', '.charity-tb-typecard:not(:disabled)', function () {
		newType = $( this ).data( 'type' );
		var label = $( this ).find( 'strong' ).text();
		$( '#charity-tb-new-modal .charity-tb-step[data-step="1"]' ).prop( 'hidden', true );
		$( '#charity-tb-new-modal .charity-tb-step[data-step="2"]' ).prop( 'hidden', false );
		$( '.charity-tb-step2-title' ).text( label + ' — name your template' );
		$( '.charity-tb-new-cond' ).val( 'entire' ).trigger( 'change' );
		$( '.charity-tb-new-status-input' ).prop( 'checked', true ).trigger( 'change' );
		$( '.charity-tb-new-name' ).val( '' ).trigger( 'focus' );
	} );

	// Active/Disabled toggle label in the create modal.
	$( document ).on( 'change', '.charity-tb-new-status-input', function () {
		$( '.charity-tb-new-status-text' ).text(
			this.checked
				? ( TB.i18n.statusOn || 'Active — starts showing as soon as you publish the design' )
				: ( TB.i18n.statusOff || 'Disabled — will not show until you enable it from the card' )
		);
	} );

	// Cascading term picker for the create-modal condition select.
	$( document ).on( 'change', '.charity-tb-new-cond', function () {
		var key   = $( this ).val();
		var cond  = TB.conditions[ key ] || {};
		var list  = cond.terms ? TB.terms[ cond.terms ] : ( cond.posts ? TB.posts[ cond.posts ] : null );
		var $term = $( '.charity-tb-new-term' );

		if ( ! list ) {
			$term.prop( 'hidden', true ).empty();
			return;
		}
		$term.empty().append( $( '<option value="0"></option>' ).text( TB.i18n.allTerms || '— All —' ) );
		$.each( list, function ( i, t ) {
			$term.append( $( '<option></option>' ).attr( 'value', t.id ).text( t.name ) );
		} );
		$term.prop( 'hidden', false );
	} );

	$( document ).on( 'click', '.charity-tb-step__back', function () {
		$( '#charity-tb-new-modal .charity-tb-step[data-step="2"]' ).prop( 'hidden', true );
		$( '#charity-tb-new-modal .charity-tb-step[data-step="1"]' ).prop( 'hidden', false );
	} );

	// openEditor=true (the default, "Design with Elementor →") jumps straight
	// into the Elementor editor for the new template; openEditor=false ("Save
	// Only") just creates it — name + condition + status all saved — and
	// stays on this screen, so designing can happen later from the card.
	function createTemplate( openEditor ) {
		if ( ! newType ) {
			return;
		}
		var $buttons = $( '.charity-tb-new-go, .charity-tb-new-save-only' ).prop( 'disabled', true );
		post( 'charity_tb_create', {
			tpl_type: newType,
			tpl_name: $( '.charity-tb-new-name' ).val(),
			tpl_cond: $( '.charity-tb-new-cond' ).val() || 'later',
			tpl_term: parseInt( $( '.charity-tb-new-term' ).val() || '0', 10 ) || 0,
			tpl_status: $( '.charity-tb-new-status-input' ).prop( 'checked' ) ? 'publish' : 'draft'
		} ).done( function ( res ) {
			if ( res && res.success ) {
				if ( openEditor && TB.elementor && res.data.editUrl ) {
					window.location.href = res.data.editUrl;
				} else {
					window.location.reload();
				}
			} else {
				$buttons.prop( 'disabled', false );
			}
		} );
	}

	$( document ).on( 'click', '.charity-tb-new-go', function () {
		createTemplate( true );
	} );
	$( document ).on( 'click', '.charity-tb-new-save-only', function () {
		createTemplate( false );
	} );
	$( document ).on( 'keydown', '.charity-tb-new-name', function ( e ) {
		if ( 'Enter' === e.key ) {
			e.preventDefault();
			createTemplate( true );
		}
	} );

	/* ══════════ Condition builder modal ══════════ */

	var $activeCard = null;

	function ruleRow( rule ) {
		rule = rule || { mode: 'include', cond: 'entire', term: 0 };

		var $row = $( '<div class="charity-tb-rule"></div>' );

		var $mode = $( '<select class="charity-tb-rule__mode"></select>' )
			.append( $( '<option value="include"></option>' ).text( TB.i18n.include || 'Show on' ) )
			.append( $( '<option value="exclude"></option>' ).text( TB.i18n.exclude || 'Hide on' ) )
			.val( rule.mode );

		var $cond = $( '<select class="charity-tb-rule__cond"></select>' );
		$.each( TB.conditions, function ( key, cond ) {
			$cond.append( $( '<option></option>' ).attr( 'value', key ).text( cond.label ) );
		} );
		$cond.val( rule.cond && TB.conditions[ rule.cond ] ? rule.cond : 'entire' );

		var $term = $( '<select class="charity-tb-rule__term" hidden></select>' );

		function refreshTerm() {
			var condKey = $cond.val();
			var cond    = TB.conditions[ condKey ] || {};
			var list    = cond.terms ? TB.terms[ cond.terms ] : ( cond.posts ? TB.posts[ cond.posts ] : null );
			if ( ! list ) {
				$term.prop( 'hidden', true ).empty();
				return;
			}
			$term.empty().append( $( '<option value="0"></option>' ).text( TB.i18n.allTerms || '— All —' ) );
			$.each( list, function ( i, t ) {
				$term.append( $( '<option></option>' ).attr( 'value', t.id ).text( t.name ) );
			} );
			$term.val( String( rule.term || 0 ) ).prop( 'hidden', false );
			if ( null === $term.val() ) {
				$term.val( '0' );
			}
		}

		function refreshTone() {
			$row.toggleClass( 'is-exclude', 'exclude' === $mode.val() );
		}

		$cond.on( 'change', function () {
			refreshTerm();
			updateSummary();
		} );
		$mode.on( 'change', function () {
			refreshTone();
			updateSummary();
		} );
		$term.on( 'change', updateSummary );

		refreshTerm();
		refreshTone();

		var $remove = $( '<button type="button" class="charity-tb-rule__remove" title="Remove"><span class="dashicons dashicons-no-alt"></span></button>' )
			.on( 'click', function () {
				$row.remove();
				updateSummary();
			} );

		return $row.append( $mode, $cond, $term, $remove );
	}

	function ruleLabel( $row ) {
		var condKey = $row.find( '.charity-tb-rule__cond' ).val();
		var label   = TB.conditions[ condKey ] ? TB.conditions[ condKey ].label : condKey;
		var $term   = $row.find( '.charity-tb-rule__term' );

		if ( ! $term.prop( 'hidden' ) && parseInt( $term.val(), 10 ) > 0 ) {
			label = label.replace( '…', ': ' + $term.find( 'option:selected' ).text() );
		} else {
			label = label.replace( '…', '' );
		}
		return label;
	}

	// Live plain-language summary.
	function updateSummary() {
		var includes = [];
		var excludes = [];

		$( '#charity-tb-conds-modal .charity-tb-rule' ).each( function () {
			var $row = $( this );
			if ( 'exclude' === $row.find( '.charity-tb-rule__mode' ).val() ) {
				excludes.push( ruleLabel( $row ) );
			} else {
				includes.push( ruleLabel( $row ) );
			}
		} );

		var text;
		if ( ! includes.length ) {
			text = TB.i18n.sumNone || 'Nowhere yet.';
		} else {
			text = ( TB.i18n.sumShow || 'Appears on:' ) + ' ' + includes.join( ', ' );
			if ( excludes.length ) {
				text += ' — ' + ( TB.i18n.sumHide || 'except:' ) + ' ' + excludes.join( ', ' );
			}
		}
		$( '.charity-tb-summary__text' ).text( text );
	}

	// Preview-post picker: only shown for template types that resolve to real
	// dynamic content (see charityTB.previewPosts, built from PHP's
	// charity_tb_preview_post_type_map()).
	function refreshPreviewPostPicker( $card ) {
		var type    = $card.data( 'type' );
		var posts   = ( TB.previewPosts && TB.previewPosts[ type ] ) || null;
		var $wrap   = $( '.charity-tb-preview-post' );
		var $select = $( '.charity-tb-preview-post__input' );

		if ( ! posts ) {
			$wrap.prop( 'hidden', true );
			return;
		}

		$select.empty().append(
			$( '<option value="0"></option>' ).text( TB.i18n.previewAuto || '— Most recent post (automatic) —' )
		);
		$.each( posts, function ( i, p ) {
			$select.append( $( '<option></option>' ).attr( 'value', p.id ).text( p.title ) );
		} );
		$select.val( String( $card.attr( 'data-preview-post' ) || '0' ) );
		if ( null === $select.val() ) {
			$select.val( '0' );
		}
		$wrap.prop( 'hidden', false );
	}

	$( document ).on( 'click', '.charity-tb-conds-open', function () {
		$activeCard = $( this ).closest( '.charity-tb-card' );

		var rules = [];
		try {
			rules = JSON.parse( $activeCard.attr( 'data-rules' ) || '[]' ) || [];
		} catch ( e ) {}

		var $box = $( '#charity-tb-conds-modal .charity-tb-rules' ).empty();
		$.each( rules, function ( i, rule ) {
			$box.append( ruleRow( rule ) );
		} );

		$( '.charity-tb-priority__input' ).val( $activeCard.attr( 'data-priority' ) || 10 );
		refreshPreviewPostPicker( $activeCard );
		$( '#charity-tb-conds-modal .charity-tb-save-msg' ).text( '' );

		updateSummary();
		openModal( '#charity-tb-conds-modal' );
	} );

	$( document ).on( 'click', '.charity-tb-add-rule', function () {
		$( '#charity-tb-conds-modal .charity-tb-rules' ).append( ruleRow() );
		updateSummary();
	} );

	$( document ).on( 'click', '.charity-tb-save-rules', function () {
		if ( ! $activeCard ) {
			return;
		}
		var $btn  = $( this ).prop( 'disabled', true );
		var rules = [];

		$( '#charity-tb-conds-modal .charity-tb-rule' ).each( function () {
			rules.push( {
				mode: $( this ).find( '.charity-tb-rule__mode' ).val(),
				cond: $( this ).find( '.charity-tb-rule__cond' ).val(),
				term: parseInt( $( this ).find( '.charity-tb-rule__term' ).val() || '0', 10 ) || 0
			} );
		} );

		var priority   = parseInt( $( '.charity-tb-priority__input' ).val(), 10 ) || 10;
		var previewId  = parseInt( $( '.charity-tb-preview-post__input' ).val() || '0', 10 ) || 0;

		post( 'charity_tb_save_conditions', {
			tpl_id: $activeCard.data( 'id' ),
			rules: JSON.stringify( rules ),
			priority: priority,
			preview_post_id: previewId
		} ).done( function ( res ) {
			$btn.prop( 'disabled', false );
			if ( res && res.success ) {
				$activeCard.find( '.charity-tb-card__conds' ).html( res.data.summary );
				$activeCard.find( '.charity-tb-prio-label' ).text( res.data.priority );
				$activeCard.attr( 'data-rules', JSON.stringify( rules ) );
				$activeCard.attr( 'data-priority', res.data.priority );
				$activeCard.attr( 'data-preview-post', res.data.previewPostId || 0 );
				$( '#charity-tb-conds-modal .charity-tb-save-msg' ).text( TB.i18n.saved || 'Saved' );
				setTimeout( closeModals, 700 );
			}
		} );
	} );

	/* ══════════ Card actions ══════════ */

	// Status toggle switch.
	$( document ).on( 'change', '.charity-tb-status-input', function () {
		var $input = $( this );
		var $card  = $input.closest( '.charity-tb-card' );
		$input.prop( 'disabled', true );
		post( 'charity_tb_toggle', { tpl_id: $card.data( 'id' ) } ).done( function ( res ) {
			$input.prop( 'disabled', false );
			if ( res && res.success ) {
				var active = 'publish' === res.data.status;
				$input.prop( 'checked', active );
				$card.toggleClass( 'is-disabled', ! active );
			} else {
				$input.prop( 'checked', ! $input.prop( 'checked' ) );
			}
		} );
	} );

	// Inline rename (not for trashed templates).
	$( document ).on( 'click', '.charity-tb-title', function () {
		var $title = $( this );
		if ( $title.data( 'editing' ) || $title.closest( '.charity-tb-card' ).hasClass( 'is-trash' ) ) {
			return;
		}
		$title.data( 'editing', true );

		var current = $title.text();
		var $input  = $( '<input type="text" class="charity-tb-title-input">' ).val( current );
		$title.hide().after( $input );
		$input.trigger( 'focus' ).trigger( 'select' );

		function finish( save ) {
			var name = $input.val().trim();
			$input.remove();
			$title.show().data( 'editing', false );

			if ( ! save || ! name || name === current ) {
				return;
			}
			var $card = $title.closest( '.charity-tb-card' );
			post( 'charity_tb_rename', { tpl_id: $card.data( 'id' ), tpl_name: name } ).done( function ( res ) {
				if ( res && res.success ) {
					$title.text( res.data.title );
					$card.attr( 'data-title', res.data.title.toLowerCase() );
				}
			} );
		}

		$input.on( 'keydown', function ( e ) {
			if ( 'Enter' === e.key ) {
				finish( true );
			}
			if ( 'Escape' === e.key ) {
				finish( false );
			}
		} );
		$input.on( 'blur', function () {
			finish( true );
		} );
	} );

	// Duplicate.
	$( document ).on( 'click', '.charity-tb-duplicate', function () {
		var $btn = $( this ).prop( 'disabled', true );
		post( 'charity_tb_duplicate', { tpl_id: $btn.closest( '.charity-tb-card' ).data( 'id' ) } ).done( function ( res ) {
			if ( res && res.success ) {
				window.location.reload();
			} else {
				$btn.prop( 'disabled', false );
			}
		} );
	} );

	// Move to Trash (recoverable).
	$( document ).on( 'click', '.charity-tb-delete', function () {
		if ( ! window.confirm( TB.i18n.confirmTrash || 'Move to Trash?' ) ) {
			return;
		}
		post( 'charity_tb_delete', { tpl_id: $( this ).closest( '.charity-tb-card' ).data( 'id' ) } ).done( function ( res ) {
			if ( res && res.success ) {
				window.location.reload();
			}
		} );
	} );

	// Restore from Trash (comes back as Disabled).
	$( document ).on( 'click', '.charity-tb-restore', function () {
		post( 'charity_tb_restore', { tpl_id: $( this ).closest( '.charity-tb-card' ).data( 'id' ) } ).done( function ( res ) {
			if ( res && res.success ) {
				window.location.reload();
			}
		} );
	} );

	// Permanent delete (Trash tab only).
	$( document ).on( 'click', '.charity-tb-delete-perm', function () {
		if ( ! window.confirm( TB.i18n.confirmDelete || 'Delete permanently?' ) ) {
			return;
		}
		var $card = $( this ).closest( '.charity-tb-card' );
		post( 'charity_tb_delete', { tpl_id: $card.data( 'id' ), force: 1 } ).done( function ( res ) {
			if ( res && res.success ) {
				$card.fadeOut( 150, function () {
					$card.remove();
					applyFilter();
				} );
			}
		} );
	} );
} )( jQuery );
