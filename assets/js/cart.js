/**
 * Charity — Cart widget
 *
 * Progressive enhancement over WooCommerce's own cart form. This script
 * never updates the cart itself: everything it does ends in submitting the
 * SAME native <form class="woocommerce-cart-form"> with the SAME
 * `update_cart` submitter WooCommerce's own "Update cart" button uses, so
 * WC_Form_Handler::update_cart_action() stays the only thing that writes
 * to the cart.
 *
 *   - Marks the widget as JS-capable (.charity-cart--js). Every enhancement
 *     below is scoped to that class, so with JavaScript off the plain
 *     "Update cart" button is visible and enabled and the cart still works.
 *   - Auto-update on: the button is hidden (CSS) and a quantity change
 *     submits the form after a short idle delay.
 *   - Auto-update off: the button starts visually inert and becomes active
 *     as soon as a quantity actually changes (.is-dirty).
 *
 * All listeners are delegated from `document` on purpose — WooCommerce's
 * own cart.js replaces .woocommerce-cart-form wholesale after a coupon or
 * remove-item AJAX call, which would silently drop element-bound handlers.
 * The classes this script toggles live on the OUTER .charity-cart wrapper,
 * which survives those replacements.
 */
(function () {
	'use strict';

	var SUBMIT_DELAY = 600;
	var timers = new WeakMap();

	function carts() {
		return document.querySelectorAll('.charity-cart[data-auto-update]');
	}

	function markJs() {
		var list = carts();
		for (var i = 0; i < list.length; i++) {
			list[i].classList.add('charity-cart--js');
		}
	}

	/**
	 * Submit the cart form the way the native button would — including the
	 * `update_cart` name/value, which is what WooCommerce checks for.
	 */
	function submitUpdate(form) {
		var button = form.querySelector('[name="update_cart"]');

		if (button && typeof form.requestSubmit === 'function') {
			form.requestSubmit(button);
			return;
		}

		// Older browsers: no requestSubmit(submitter), so carry the flag in
		// a hidden field instead. Same POST body either way.
		var flag = form.querySelector('input[type="hidden"][name="update_cart"]');
		if (!flag) {
			flag = document.createElement('input');
			flag.type = 'hidden';
			flag.name = 'update_cart';
			flag.value = '1';
			form.appendChild(flag);
		}
		form.submit();
	}

	function onQuantityChange(event) {
		var input = event.target;
		if (!input || !input.classList || !input.classList.contains('qty')) {
			return;
		}

		var cart = input.closest('.charity-cart');
		var form = input.closest('.woocommerce-cart-form');
		if (!cart || !form) {
			return;
		}

		cart.classList.add('is-dirty');

		if ('1' !== cart.getAttribute('data-auto-update')) {
			return;
		}

		// Coalesce a burst of arrow-key/stepper changes into one submit.
		window.clearTimeout(timers.get(form));
		timers.set(form, window.setTimeout(function () {
			submitUpdate(form);
		}, SUBMIT_DELAY));
	}

	function init() {
		markJs();
		document.addEventListener('change', onQuantityChange);
		document.addEventListener('input', onQuantityChange);
	}

	if ('loading' === document.readyState) {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
