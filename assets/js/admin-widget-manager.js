/**
 * Charity — Widget Manager admin page.
 * Per-widget AJAX toggle (no page reload) + client-side title search.
 */
(function ($) {
	'use strict';

	function updateStat(id, delta) {
		var $el = $(id);
		var val = parseInt($el.text(), 10) || 0;
		$el.text(val + delta);
	}

	$(document).on('change', '.charity-wm-toggle', function () {
		var $checkbox = $(this);
		var $switch = $checkbox.closest('.charity-wm-switch');
		var $card = $checkbox.closest('.charity-wm-card');
		var file = $checkbox.data('file');
		var enabled = $checkbox.is(':checked');

		$switch.addClass('is-saving');
		$checkbox.prop('disabled', true);

		$.post(charityWidgetManager.ajaxUrl, {
			action: 'charity_toggle_widget',
			nonce: charityWidgetManager.nonce,
			file: file,
			enabled: enabled ? 'true' : 'false'
		}).done(function (res) {
			if (res && res.success) {
				$card.toggleClass('is-disabled', !enabled);
				updateStat('#charity-wm-active-count', enabled ? 1 : -1);
				updateStat('#charity-wm-inactive-count', enabled ? -1 : 1);
			} else {
				// Revert on failure
				$checkbox.prop('checked', !enabled);
				window.alert((res && res.data && res.data.message) || 'Could not save. Please try again.');
			}
		}).fail(function () {
			$checkbox.prop('checked', !enabled);
			window.alert('Could not save. Please try again.');
		}).always(function () {
			$switch.removeClass('is-saving');
			$checkbox.prop('disabled', false);
		});
	});

	/* ── Search filter ── */
	var $search = $('#charity-wm-search');
	if ($search.length) {
		$search.on('input', function () {
			var q = $(this).val().toLowerCase().trim();
			var anyVisible = false;

			$('.charity-wm-section').each(function () {
				var $section = $(this);
				var sectionHasMatch = false;

				$section.find('.charity-wm-card').each(function () {
					var $card = $(this);
					var match = '' === q || ($card.data('widget-title') + '').indexOf(q) !== -1;
					$card.toggleClass('charity-wm-hidden', !match);
					if (match) sectionHasMatch = true;
				});

				$section.toggle(sectionHasMatch);
				if (sectionHasMatch) anyVisible = true;
			});

			$('#charity-wm-empty-search').toggle(!anyVisible);
		});
	}
})(jQuery);
