/**
 * Charity — Accordion (Custom Icons) toggle behavior.
 * Works on the frontend and inside the Elementor editor.
 */
(function () {
	'use strict';

	function initAccordion(acc) {
		if (acc.dataset.charityInit) return;
		acc.dataset.charityInit = '1';

		var multiple = acc.getAttribute('data-multiple') === 'yes';

		acc.querySelectorAll('.charity-acc__title').forEach(function (title) {
			function toggle() {
				var item = title.closest('.charity-acc__item');
				if (!item) return;
				var isOpen = item.classList.contains('is-open');

				if (!multiple && !isOpen) {
					acc.querySelectorAll('.charity-acc__item.is-open').forEach(function (other) {
						if (other !== item) {
							other.classList.remove('is-open');
							var t = other.querySelector('.charity-acc__title');
							if (t) t.setAttribute('aria-expanded', 'false');
						}
					});
				}

				item.classList.toggle('is-open', !isOpen);
				title.setAttribute('aria-expanded', String(!isOpen));
			}

			title.addEventListener('click', toggle);
			title.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' || e.key === ' ') {
					e.preventDefault();
					toggle();
				}
			});
		});
	}

	function initAll(scope) {
		var root = scope && scope.querySelectorAll ? scope : document;
		root.querySelectorAll('.charity-acc').forEach(initAccordion);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { initAll(document); });
	} else {
		initAll(document);
	}

	window.addEventListener('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction(
				'frontend/element_ready/charity_accordion.default',
				function ($scope) {
					var el = $scope && $scope[0] ? $scope[0] : $scope;
					if (el && el.querySelectorAll) initAll(el);
				}
			);
		}
	});
})();
