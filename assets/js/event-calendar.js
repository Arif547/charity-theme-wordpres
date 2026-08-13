/**
 * Charity — Event Calendar date-click behavior. Month navigation (Prev/
 * Next) is a normal link + page reload; only the date click is JS-driven,
 * reading from the JSON data island already on the page (no request).
 * Works on the frontend and inside the Elementor editor.
 */
(function () {
	'use strict';

	function initCalendar(cal) {
		if (cal.dataset.charityInit) return;
		cal.dataset.charityInit = '1';

		var dataEl = cal.querySelector('.charity-cal__data');
		var monthLabelEl = cal.querySelector('.charity-cal__month-label');
		var detail = cal.querySelector('.charity-cal-detail');
		var emptyText = cal.getAttribute('data-empty-text') || 'No events on this day.';
		var monthLabel = monthLabelEl ? monthLabelEl.textContent.trim() : '';

		var eventsByDay = {};
		if (dataEl) {
			try {
				eventsByDay = JSON.parse(dataEl.textContent || '{}');
			} catch (e) {
				eventsByDay = {};
			}
		}

		function escapeHtml(str) {
			var div = document.createElement('div');
			div.textContent = String(str);
			return div.innerHTML;
		}

		function renderDay(day) {
			var events = eventsByDay[day] || eventsByDay[String(day)] || [];
			var heading = monthLabel ? (day + ' ' + monthLabel) : ('Day ' + day);

			var html = '<h3 class="charity-cal-detail__heading">' + escapeHtml(heading) + '</h3>';

			if (!events.length) {
				html += '<p class="charity-cal-detail__empty">' + escapeHtml(emptyText) + '</p>';
			} else {
				html += '<div class="charity-cal-detail__list">';
				events.forEach(function (ev) {
					html += '<a class="charity-cal-detail__item" href="' + escapeHtml(ev.url || '#') + '">';
					html += '<span class="charity-cal-detail__item-title">' + escapeHtml(ev.title || '') + '</span>';
					if (ev.time) {
						html += '<span class="charity-cal-detail__item-time">' + escapeHtml(ev.time) + '</span>';
					}
					html += '</a>';
				});
				html += '</div>';
			}

			if (detail) detail.innerHTML = html;
		}

		cal.querySelectorAll('.charity-cal__day[data-day]').forEach(function (dayEl) {
			dayEl.addEventListener('click', function () {
				cal.querySelectorAll('.charity-cal__day.is-selected').forEach(function (el) {
					el.classList.remove('is-selected');
				});
				dayEl.classList.add('is-selected');
				renderDay(dayEl.getAttribute('data-day'));
			});
		});
	}

	function initAll(scope) {
		var root = scope && scope.querySelectorAll ? scope : document;
		root.querySelectorAll('.charity-cal').forEach(initCalendar);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { initAll(document); });
	} else {
		initAll(document);
	}

	window.addEventListener('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction(
				'frontend/element_ready/charity_event_calendar.default',
				function ($scope) {
					var el = $scope && $scope[0] ? $scope[0] : $scope;
					if (el && el.querySelectorAll) initAll(el);
				}
			);
		}
	});
})();
