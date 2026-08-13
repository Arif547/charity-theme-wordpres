/**
 * Contact Submissions admin list — "select all" checkbox + a confirm
 * dialog (and an empty-selection guard) on the "Delete Selected" button.
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var selectAll = document.getElementById( 'charity-contact-select-all' );
		var rowChecks = document.querySelectorAll( '.charity-contact-row-check' );
		var bulkBtn   = document.querySelector( '.charity-contact-bulk-delete-btn' );

		if ( selectAll ) {
			selectAll.addEventListener( 'change', function () {
				rowChecks.forEach( function ( cb ) {
					cb.checked = selectAll.checked;
				} );
			} );
		}

		rowChecks.forEach( function ( cb ) {
			cb.addEventListener( 'change', function () {
				if ( ! cb.checked && selectAll ) {
					selectAll.checked = false;
				}
			} );
		} );

		if ( bulkBtn ) {
			bulkBtn.addEventListener( 'click', function ( e ) {
				var checked = document.querySelectorAll( '.charity-contact-row-check:checked' );
				if ( ! checked.length ) {
					e.preventDefault();
					window.alert( 'Select at least one submission first.' );
					return;
				}
				if ( ! window.confirm( 'Delete ' + checked.length + ' submission(s) permanently? This cannot be undone.' ) ) {
					e.preventDefault();
				}
			} );
		}
	} );
} )();
