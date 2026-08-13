/**
 * Charity — Impact Counter count-up animation.
 * Works on the frontend and inside the Elementor editor.
 */
(function () {
	'use strict';

	function animate(el) {
		if (el.dataset.charityInit) return;
		el.dataset.charityInit = '1';

		var target = parseFloat(el.getAttribute('data-target')) || 0;
		var duration = parseInt(el.getAttribute('data-duration'), 10) || 1600;
		var valueEl = el.querySelector('.charity-impact-counter__value');
		if (!valueEl) return;

		var decimals = (String(target).split('.')[1] || '').length;
		var start = null;

		function step(ts) {
			if (start === null) start = ts;
			var progress = Math.min((ts - start) / duration, 1);
			var eased = 1 - Math.pow(1 - progress, 3);
			var current = target * eased;
			valueEl.textContent = decimals
				? current.toFixed(decimals)
				: Math.round(current).toLocaleString();
			if (progress < 1) {
				window.requestAnimationFrame(step);
			} else {
				valueEl.textContent = decimals ? target.toFixed(decimals) : target.toLocaleString();
			}
		}

		window.requestAnimationFrame(step);
	}

	function initAll(scope) {
		var root = scope && scope.querySelectorAll ? scope : document;
		var counters = root.querySelectorAll('.charity-impact-counter');
		if (!counters.length) return;

		if (!('IntersectionObserver' in window)) {
			counters.forEach(animate);
			return;
		}

		var observer = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) {
					animate(entry.target);
					observer.unobserve(entry.target);
				}
			});
		}, { threshold: 0.4 });

		counters.forEach(function (el) { observer.observe(el); });
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { initAll(document); });
	} else {
		initAll(document);
	}

	window.addEventListener('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction(
				'frontend/element_ready/charity_impact_counter.default',
				function ($scope) {
					var el = $scope && $scope[0] ? $scope[0] : $scope;
					if (el && el.querySelectorAll) initAll(el);
				}
			);
		}
	});
})();
