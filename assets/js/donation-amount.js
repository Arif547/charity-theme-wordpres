/**
 * Charity — Donation Amount Selector.
 * Works on the frontend and inside the Elementor editor.
 */
(function () {
	'use strict';

	function initWidget(el) {
		if (el.dataset.charityInit) return;
		el.dataset.charityInit = '1';

		var mode = el.getAttribute('data-mode') || 'url';
		var baseUrl = el.getAttribute('data-base-url') || '#';
		var productId = el.getAttribute('data-product-id') || '';
		var campaignId = el.getAttribute('data-campaign-id') || '';
		var submit = el.querySelector('.charity-da__submit');
		var tiles = el.querySelectorAll('.charity-da__tile');
		var customWrap = el.querySelector('.charity-da__custom-wrap');
		var customInput = el.querySelector('.charity-da__custom-input');

		var state = { amount: null };

		function updateHref() {
			if (!submit) return;
			if (baseUrl === '#' || !state.amount) {
				submit.setAttribute('href', baseUrl);
				return;
			}
			var url;
			try {
				url = new URL(baseUrl, window.location.href);
			} catch (e) {
				submit.setAttribute('href', baseUrl);
				return;
			}
			if ('woocommerce' === mode && productId) {
				url.searchParams.set('add-to-cart', productId);
				url.searchParams.set('quantity', '1');
				url.searchParams.set('donation_amount', state.amount);
				if (campaignId) url.searchParams.set('campaign_id', campaignId);
			} else {
				url.searchParams.set('amount', state.amount);
			}
			submit.setAttribute('href', url.toString());
		}

		tiles.forEach(function (tile) {
			tile.addEventListener('click', function () {
				tiles.forEach(function (t) { t.classList.remove('is-active'); });
				tile.classList.add('is-active');

				var isCustom = tile.getAttribute('data-amount') === 'custom';
				if (customWrap) {
					customWrap.hidden = !isCustom;
				}

				if (isCustom) {
					state.amount = customInput ? customInput.value : null;
					if (customInput) customInput.focus();
				} else {
					state.amount = tile.getAttribute('data-amount');
				}
				updateHref();
			});
		});

		if (customInput) {
			customInput.addEventListener('input', function () {
				state.amount = customInput.value;
				updateHref();
			});
		}
	}

	function initAll(scope) {
		var root = scope && scope.querySelectorAll ? scope : document;
		root.querySelectorAll('.charity-da').forEach(initWidget);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { initAll(document); });
	} else {
		initAll(document);
	}

	window.addEventListener('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction(
				'frontend/element_ready/charity_donation_amount.default',
				function ($scope) {
					var el = $scope && $scope[0] ? $scope[0] : $scope;
					if (el && el.querySelectorAll) initAll(el);
				}
			);
		}
	});
})();
