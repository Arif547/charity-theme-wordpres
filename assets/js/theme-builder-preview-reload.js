/**
 * Charity Theme Builder — "Preview Post" live reload.
 *
 * The "Preview Post" Document Settings control (charity_preview_post_id —
 * see charity_tb_document_preview_control() in inc/theme-builder.php) is a
 * plain custom document setting, so Elementor has no built-in reason to
 * re-render anything when it changes (it only auto-reloads the preview for
 * its own "Page Template" setting — see the core ReloadPreview hook). This
 * autosaves the document (so our PHP-side sync — see
 * charity_tb_sync_document_preview_meta(), hooked on
 * 'elementor/document/after_save' — runs) and then reloads the preview
 * iframe, so picking a different post actually shows up without the editor
 * user having to manually click Update + refresh the browser themselves.
 */
( function () {
	'use strict';

	function bindWhenReady( attempt ) {
		attempt = attempt || 0;

		if ( window.elementor && elementor.settings && elementor.settings.page && elementor.settings.page.model ) {
			elementor.settings.page.model.on( 'change:charity_preview_post_id', function () {
				if ( window.$e && $e.run ) {
					$e.run( 'document/save/auto', { force: true } ).then( function () {
						elementor.reloadPreview();
					} );
				} else {
					// Very old/unexpected Elementor build without the command bus —
					// fall back to a plain reload of the whole editor.
					window.location.reload();
				}
			} );
			return;
		}

		// elementor.settings.page.model isn't ready the instant this script
		// runs (it's built up during the editor's own async bootstrap) —
		// poll briefly instead of guessing an exact "editor ready" event name.
		if ( attempt < 100 ) {
			setTimeout( function () { bindWhenReady( attempt + 1 ); }, 200 );
		}
	}

	bindWhenReady();
} )();
