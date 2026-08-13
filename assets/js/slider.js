/**
 * Charity — shared slider / grid behaviors.
 *
 * - initSlider : Swiper sliders ([data-charity-slider])
 * - initMix    : per-device grid/slider switch ([data-charity-modes]),
 *                including its own client-side numbered pagination
 *
 * Works on the frontend and inside the Elementor editor.
 */
(function () {
	'use strict';

	/* Normalize a widget config into an ascending list of min-width bands. */
	function bandList(cfg) {
		var bands = [];
		if (cfg.bps && cfg.bps.length) {
			// Dynamic band list built from ALL active Elementor breakpoints
			// (incl. custom ones like Laptop / Mobile Extra).
			cfg.bps.forEach(function (b) {
				bands.push({
					min: b.min || 0,
					spv: b.spv || 1,
					gap: (typeof b.gap === 'number') ? b.gap : 12,
					grp: b.grp || 0
				});
			});
		} else {
			// Fallback: legacy fixed desktop/tablet/mobile config
			bands = [
				{ min: 0,    spv: cfg.mobile || 1,  gap: (typeof cfg.gapMobile === 'number') ? cfg.gapMobile : 12, grp: cfg.groupMobile || 0 },
				{ min: 768,  spv: cfg.tablet || 2,  gap: (typeof cfg.gapTablet === 'number') ? cfg.gapTablet : 16, grp: cfg.groupTablet || 0 },
				{ min: 1025, spv: cfg.desktop || 4, gap: (typeof cfg.gap === 'number') ? cfg.gap : 20,            grp: cfg.groupDesktop || 0 }
			];
		}
		bands.sort(function (a, b) { return a.min - b.min; });
		return bands;
	}

	/* The band that applies at the current window width. */
	function activeBand(cfg) {
		var bands = bandList(cfg);
		var w = window.innerWidth;
		var out = bands[0];
		bands.forEach(function (b) {
			if (w >= b.min) out = b;
		});
		return out;
	}

	/* Build Swiper options from a widget's JSON config.

	   Responsive values are resolved HERE (activeBand) and passed as flat
	   options — deliberately NOT via Swiper's own `breakpoints` engine.
	   Two different Swiper builds can be driving these sliders (the theme's
	   CDN Swiper 11 on the frontend, but inside the Elementor editor
	   preview Elementor's own bundled older Swiper can win the window.Swiper
	   race — same version clash previously documented for the lightbox),
	   and their breakpoint engines don't behave identically. Owning the
	   band math ourselves makes every version behave the same; the resize
	   watchers in initSlider/initMix rebuild the instance when a resize
	   (incl. the editor resizing its preview iframe on device switch)
	   crosses into a different band. */
	function buildOptions(wrap, swiperEl, cfg) {
		var slideCount = swiperEl.querySelectorAll('.swiper-slide').length;
		var band = activeBand(cfg);
		var options = {
			speed: cfg.speed || 600,
			watchOverflow: true,
			watchSlidesProgress: true,
			slidesPerView: band.spv,
			spaceBetween: band.gap
		};
		if (cfg.perGroup) {
			options.slidesPerGroup = (band.grp > 0) ? band.grp : band.spv;
		}

		// Loop only makes sense when there are more slides than fit one view
		options.loop = !!cfg.loop && slideCount > band.spv;

		// Loop mode teleports between cloned slides on bullet clicks, which
		// kills the animation when sliding by groups. Rewind keeps every
		// transition animated (end → start slides back smoothly instead).
		if (cfg.perGroup && options.loop) {
			options.loop = false;
			options.rewind = true;
		}

		if (cfg.autoplay) {
			options.autoplay = {
				delay: cfg.delay || 3500,
				disableOnInteraction: false,
				pauseOnMouseEnter: !!cfg.pauseHover
			};
		}

		var dots = wrap.querySelector('.charity-slider__dots');
		if (dots) {
			options.pagination = { el: dots, clickable: true };
			// Opt-in only (cfg.dotsMax) — caps how many bullets ever show at
			// once regardless of slide count. Deliberately NOT using Swiper's
			// own dynamicBullets/dynamicMainBullets here: combined with
			// loop:true (this widget's default) it's a documented rough edge
			// in Swiper that can silently fail to render any bullets at all.
			// capBullets() below is a small, self-contained replacement that
			// doesn't depend on that internal Swiper behavior — plain
			// show/hide of a sliding window of bullets around the active one.
			if (cfg.dotsMax > 0) {
				options.on = options.on || {};
				options.on.init = function () { capBullets(this, dots, cfg.dotsMax); };
				options.on.slideChange = function () { capBullets(this, dots, cfg.dotsMax); };
				options.on.paginationUpdate = function () { capBullets(this, dots, cfg.dotsMax); };
			}
		}

		var prev = wrap.querySelector('.charity-slider__prev');
		var next = wrap.querySelector('.charity-slider__next');
		if (prev && next) {
			options.navigation = { prevEl: prev, nextEl: next };
		}

		return options;
	}

	/* Hide every pagination bullet outside a `max`-wide window centered on
	   the active slide (clamped to the ends), so however many slides exist,
	   never more than `max` bullets are visible at once. */
	function capBullets(swiperInstance, dots, max) {
		var bullets = dots.querySelectorAll('.swiper-pagination-bullet');
		var total = bullets.length;
		if (!max || total <= max) {
			bullets.forEach(function (b) { b.classList.remove('charity-dot-hidden'); });
			return;
		}
		var active = (null != swiperInstance.realIndex) ? swiperInstance.realIndex : swiperInstance.activeIndex;
		var half = Math.floor(max / 2);
		var start = Math.min(Math.max(0, active - half), total - max);
		var end = start + max;
		bullets.forEach(function (b, i) {
			b.classList.toggle('charity-dot-hidden', i < start || i >= end);
		});
	}

	function parseCfg(wrap) {
		var cfg = {};
		try {
			cfg = JSON.parse(wrap.getAttribute('data-charity-slider') || '{}');
		} catch (e) {
			cfg = {};
		}
		return cfg;
	}

	/* (Re)create the Swiper instance for a plain slider wrapper. */
	function mountSlider(wrap, swiperEl, raw) {
		if (wrap._charitySwiper) {
			wrap._charitySwiper.destroy(true, true);
			wrap._charitySwiper = null;
		}
		var cfg = parseCfg(wrap);
		wrap.dataset.charityInit = '1';
		wrap.dataset.charityCfgRaw = raw;
		wrap._charityBandSig = JSON.stringify(activeBand(cfg));
		wrap._charitySwiper = new window.Swiper(swiperEl, buildOptions(wrap, swiperEl, cfg));
	}

	/* ── Plain slider ── */
	function initSlider(wrap) {
		if (!window.Swiper) return;
		// Mixed-mode wrappers are handled by initMix
		if (wrap.hasAttribute('data-charity-modes')) return;

		var swiperEl = wrap.querySelector('.charity-slider__swiper');
		if (!swiperEl) return;

		var raw = wrap.getAttribute('data-charity-slider') || '{}';

		// The Elementor editor sometimes updates a widget's settings (e.g.
		// Slides Per View) on the SAME persisted DOM node rather than
		// swapping in a fresh one. Without this check the old Swiper
		// instance — and its old options — would live on forever until a
		// full editor reload.
		if (wrap.dataset.charityInit && wrap.dataset.charityCfgRaw === raw) return;

		mountSlider(wrap, swiperEl, raw);

		// Flat options mean WE own responsive behavior: rebuild whenever a
		// resize lands in a different band. This is also what makes the
		// Elementor editor's device switcher work — switching device resizes
		// the preview iframe, which fires resize in the iframe's window.
		if (!wrap._charityBandWatch) {
			wrap._charityBandWatch = true;
			var timer;
			window.addEventListener('resize', function () {
				clearTimeout(timer);
				timer = setTimeout(function () {
					if (!document.body.contains(wrap) || !wrap._charitySwiper) return;
					if (JSON.stringify(activeBand(parseCfg(wrap))) !== wrap._charityBandSig) {
						mountSlider(wrap, swiperEl, wrap.getAttribute('data-charity-slider') || '{}');
					}
				}, 120);
			});
		}
	}

	/* ── Per-device grid/slider switch ── */
	function initMix(wrap) {
		if (!window.Swiper) return;

		if (wrap.dataset.charityMix) {
			// Already set up — the Elementor editor may have updated settings
			// (e.g. Slides Per View) on this same persisted node instead of
			// swapping in a fresh one. Re-apply so a changed value doesn't
			// stay stuck on the old Swiper instance until a full reload.
			if (wrap._charityMixApply) wrap._charityMixApply();
			return;
		}
		wrap.dataset.charityMix = '1';

		var swiperEl = wrap.querySelector('.charity-slider__swiper');
		if (!swiperEl) return;

		var modes = {};
		try {
			modes = JSON.parse(wrap.getAttribute('data-charity-modes') || '{}');
		} catch (e) {
			modes = {};
		}

		var cfg = parseCfg(wrap);
		var swiper = null;
		var mqDesktop = window.matchMedia('(min-width: 1025px)');
		var mqTablet  = window.matchMedia('(min-width: 768px) and (max-width: 1024.98px)');

		function currentMode() {
			var d = modes.desktop || 'grid';
			var t = modes.tablet || d;
			var m = modes.mobile || t;
			if (mqDesktop.matches) return d;
			if (mqTablet.matches)  return t;
			return m;
		}

		/* ── Numbered pagination in grid mode (same nav as the Tour Grid;
		      slides are the grid items). Only active when the widget rendered
		      a .charity-grid-pagination nav + data-grid-per-page. ── */
		var pagNav = wrap.querySelector('.charity-grid-pagination');
		var pagFallback = parseInt(wrap.getAttribute('data-grid-per-page'), 10) || 0;
		var pagBands = [];
		try {
			pagBands = JSON.parse(wrap.getAttribute('data-grid-per-page-bps') || '[]');
		} catch (e) {
			pagBands = [];
		}
		pagBands.sort(function (a, b) { return a.min - b.min; });

		var pagPrevHtml = '<svg viewBox="0 0 24 24" width="16" height="16"><path d="M15 18l-6-6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		var pagNextHtml = '<svg viewBox="0 0 24 24" width="16" height="16"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		if (pagNav) {
			var pTpl = pagNav.querySelector('.charity-pg-tpl--prev');
			var nTpl = pagNav.querySelector('.charity-pg-tpl--next');
			if (pTpl && pTpl.innerHTML.trim()) pagPrevHtml = pTpl.innerHTML;
			if (nTpl && nTpl.innerHTML.trim()) pagNextHtml = nTpl.innerHTML;
		}

		var pagPer = 0;
		var pagCurrent = 0;

		function pagSlides() {
			return Array.prototype.slice.call(swiperEl.querySelectorAll('.swiper-slide'));
		}

		function pagPerNow() {
			var w = window.innerWidth;
			var per = pagFallback;
			pagBands.forEach(function (b) {
				if (w >= b.min && b.val > 0) per = b.val;
			});
			return per;
		}

		function pagShowAll() {
			pagSlides().forEach(function (it) { it.style.display = ''; });
			if (pagNav) pagNav.style.display = 'none';
		}

		function pagBuild() {
			if (!pagNav || !pagFallback) return;

			var items = pagSlides();
			pagPer = pagPerNow();
			var pages = Math.ceil(items.length / pagPer);
			pagNav.innerHTML = '';

			if (pages <= 1) {
				pagShowAll();
				return;
			}
			pagNav.style.display = '';

			function makeButton(html, cls, label) {
				var b = document.createElement('button');
				b.type = 'button';
				b.className = cls;
				b.innerHTML = html;
				if (label) b.setAttribute('aria-label', label);
				return b;
			}

			var prevBtn = makeButton(pagPrevHtml, 'charity-grid-pagination__prev', 'Previous page');
			var nextBtn = makeButton(pagNextHtml, 'charity-grid-pagination__next', 'Next page');
			var numBtns = [];

			function goTo(page) {
				pagCurrent = Math.max(0, Math.min(pages - 1, page));
				items.forEach(function (it, i) {
					it.style.display = (i >= pagCurrent * pagPer && i < (pagCurrent + 1) * pagPer) ? '' : 'none';
				});
				numBtns.forEach(function (b, i) {
					b.classList.toggle('active', i === pagCurrent);
				});
				prevBtn.disabled = pagCurrent === 0;
				nextBtn.disabled = pagCurrent === pages - 1;
			}

			pagNav.appendChild(prevBtn);
			for (var i = 0; i < pages; i++) {
				var nb = makeButton(String(i + 1), 'charity-grid-pagination__num', 'Page ' + (i + 1));
				nb.dataset.page = i;
				pagNav.appendChild(nb);
				numBtns.push(nb);
			}
			pagNav.appendChild(nextBtn);

			prevBtn.addEventListener('click', function () { goTo(pagCurrent - 1); });
			nextBtn.addEventListener('click', function () { goTo(pagCurrent + 1); });
			numBtns.forEach(function (b) {
				b.addEventListener('click', function () { goTo(parseInt(b.dataset.page, 10)); });
			});

			goTo(pagCurrent);
		}

		// raw config + resolved band together: a rebuild is due when EITHER
		// the settings changed (editor edit on a persisted node) or a resize
		// crossed into a different band (flat options — see buildOptions).
		var sliderSig = '';

		function apply() {
			if ('slider' === currentMode()) {
				wrap.classList.remove('charity-mix--grid');
				// Swiper needs every slide visible before it measures
				pagShowAll();
				var raw = wrap.getAttribute('data-charity-slider') || '{}';
				var sig = raw + '|' + JSON.stringify(activeBand(parseCfg(wrap)));
				if (swiper && sig !== sliderSig) {
					swiper.destroy(true, true);
					swiper = null;
				}
				if (!swiper) {
					cfg = parseCfg(wrap);
					swiper = new window.Swiper(swiperEl, buildOptions(wrap, swiperEl, cfg));
					sliderSig = sig;
				}
			} else {
				if (swiper) {
					swiper.destroy(true, true);
					swiper = null;
				}
				wrap.classList.add('charity-mix--grid');
				pagBuild();
			}
		}

		wrap._charityMixApply = apply;

		apply();
		[mqDesktop, mqTablet].forEach(function (mq) {
			if (mq.addEventListener) mq.addEventListener('change', apply);
			else mq.addListener(apply);
		});

		// Band watcher for slider mode (grid mode has its own pag listener)
		var bandTimer;
		window.addEventListener('resize', function () {
			clearTimeout(bandTimer);
			bandTimer = setTimeout(function () {
				if ('slider' === currentMode()) apply();
			}, 120);
		});

		// Rebuild when a breakpoint change alters the grid page size
		if (pagNav && pagFallback) {
			var pagResizeTimer;
			window.addEventListener('resize', function () {
				clearTimeout(pagResizeTimer);
				pagResizeTimer = setTimeout(function () {
					if ('slider' !== currentMode() && pagPerNow() !== pagPer) pagBuild();
				}, 150);
			});
		}
	}

	function initAll(scope) {
		var root = scope && scope.querySelectorAll ? scope : document;
		root.querySelectorAll('[data-charity-modes]').forEach(initMix);
		root.querySelectorAll('.charity-slider').forEach(initSlider);
	}

	// Frontend
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { initAll(document); });
	} else {
		initAll(document);
	}

	// Elementor editor / frontend hook (re-fires when a widget re-renders).
	// Elementor announces readiness with jQuery(window).trigger(
	// 'elementor/frontend/init') — a jQuery-only event that native
	// addEventListener can NEVER hear. Listening natively (the old code
	// here) meant these hooks never registered, so inside the editor a
	// re-rendered slider widget silently never re-initialized — the root
	// cause of edited values (Slides Per View etc.) not taking effect
	// until a full editor reload. Cover every load-order case: register
	// immediately if Elementor is already up, else via the jQuery event
	// (plus the native one, harmless, in case a future Elementor
	// dispatches natively).
	function registerElementorHooks() {
		if (registerElementorHooks.done) return;
		if (!(window.elementorFrontend && window.elementorFrontend.hooks)) return;
		registerElementorHooks.done = true;
		['charity_location_slider', 'charity_tour_slider', 'charity_tour_glass_slider', 'charity_showcase', 'charity_testimonials', 'charity_blog', 'charity_content_slider'].forEach(function (widget) {
			window.elementorFrontend.hooks.addAction(
				'frontend/element_ready/' + widget + '.default',
				function ($scope) {
					var el = $scope && $scope[0] ? $scope[0] : $scope;
					if (el && el.querySelectorAll) initAll(el);
				}
			);
		});
	}
	registerElementorHooks();
	if (window.jQuery) {
		window.jQuery(window).on('elementor/frontend/init', registerElementorHooks);
	}
	window.addEventListener('elementor/frontend/init', registerElementorHooks);

	// Exposed so the Tour Filter Bar widget can re-init a single grid/slider
	// wrapper after an AJAX swap replaces its content with fresh HTML
	// (caller must clear el.dataset.charityInit first to bypass the guard).
	window.charitySliderInit = { initAll: initAll, initSlider: initSlider };
})();
