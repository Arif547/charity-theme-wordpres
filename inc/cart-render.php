<?php
/**
 * Cart — rendering engine
 *
 * Same technique as inc/checkout-render.php: we own the layout, WooCommerce
 * owns the logic. Every number, link, and input here comes from WooCommerce's
 * own template functions and filters, so quantity updates, coupons, shipping,
 * taxes, and third-party cart extensions behave exactly as they do on
 * WooCommerce's stock cart page —
 *
 *   - ONE native `<form class="woocommerce-cart-form" method="post">` posting
 *     to wc_get_cart_url() with wp_nonce_field('woocommerce-cart',
 *     'woocommerce-cart-nonce') and `cart[<key>][qty]` inputs built by
 *     woocommerce_quantity_input() — the exact contract
 *     WC_Form_Handler::update_cart_action() reads. "Update cart" and "Apply
 *     coupon" are therefore processed by WooCommerce itself, not by us.
 *   - Every per-row value passes through its native filter
 *     (woocommerce_cart_item_name / _thumbnail / _price / _quantity /
 *     _subtotal / _remove_link / _visible / _class / _permalink), so plugins
 *     that decorate cart rows keep working.
 *   - Totals mirror WooCommerce's own templates/cart/cart-totals.php: same
 *     do_action() sequence, same wc_cart_totals_*_html() helpers.
 *
 * WHY THE MARKUP IS A <table>, not the div/flex layout the Checkout widget
 * uses: the cart's hook contract is table-shaped. wc_cart_totals_shipping_html()
 * emits `<tr>`s, and every plugin hooked to woocommerce_cart_contents /
 * _cart_totals_before_order_total / _after_shipping emits `<tr>`s too — a div
 * layout would drop them into invalid markup. WooCommerce's own
 * `shop_table_responsive` class already exists for exactly this, and
 * assets/css/cart.css turns the table into a card layout below the mobile
 * breakpoint. Every cell also carries an `charity-cart__*` class so Elementor's
 * Style controls have a stable, theme-owned selector to target.
 *
 * WHY THE TOTALS ARE ALSO A TEMPLATE OVERRIDE (see the wc_get_template filter
 * at the bottom): WooCommerce's shipping calculator refreshes totals through
 * its own `get_cart_totals` AJAX endpoint, which re-renders
 * cart/cart-totals.php and does `$('div.cart_totals').replaceWith(response)`.
 * Without the override the visitor's styled totals card would be silently
 * swapped for WooCommerce's default markup mid-session.
 *
 * Nothing in this file computes a price, validates a coupon, or writes to the
 * cart.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** Whether WooCommerce's cart object exists this request. */
function charity_cart_available() {
	return function_exists( 'WC' ) && WC()->cart instanceof WC_Cart && function_exists( 'wc_get_cart_url' );
}

/** A widget setting with a fallback, sanitized as text. */
function charity_cart_setting( $settings, $key, $fallback = '' ) {
	$value = isset( $settings[ $key ] ) ? sanitize_text_field( (string) $settings[ $key ] ) : '';
	return ( '' !== $value ) ? $value : $fallback;
}

/** A yes/no switcher setting. */
function charity_cart_enabled( $settings, $key, $default = 'yes' ) {
	$value = isset( $settings[ $key ] ) ? $settings[ $key ] : $default;
	return 'yes' === $value;
}

/* ──────────────────────────────────────────────────────────────
 * Settings <-> WooCommerce session
 *
 * The cart-totals template override runs during WooCommerce's own AJAX
 * requests, which have no Elementor widget instance to read settings from.
 * Same trick (and same reasoning) as charity_checkout_store_settings().
 * ────────────────────────────────────────────────────────────── */

function charity_cart_store_settings( $settings ) {
	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return;
	}

	$keys = array(
		'totals_title',
		'subtotal_label',
		'total_label',
		'checkout_button_text',
		'continue_button_text',
	);

	$stored = array();
	foreach ( $keys as $key ) {
		if ( isset( $settings[ $key ] ) ) {
			$stored[ $key ] = is_array( $settings[ $key ] ) ? $settings[ $key ] : (string) $settings[ $key ];
		}
	}
	// URL controls are arrays — kept whole so the "Continue Shopping" link
	// survives an AJAX totals refresh.
	if ( isset( $settings['continue_button_link'] ) && is_array( $settings['continue_button_link'] ) ) {
		$stored['continue_button_link'] = $settings['continue_button_link'];
	}

	WC()->session->set( 'charity_cart_settings', $stored );
}

/**
 * @return array|null The stashed settings, or null when this widget has
 *                    never rendered for this visitor (in which case nothing
 *                    should be overridden).
 */
function charity_cart_get_stored_settings() {
	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return null;
	}
	$stored = WC()->session->get( 'charity_cart_settings' );
	return is_array( $stored ) ? $stored : null;
}

/* ──────────────────────────────────────────────────────────────
 * Render
 * ────────────────────────────────────────────────────────────── */

/**
 * Render whichever state applies to this request.
 *
 * @param array $settings  Widget settings.
 * @param bool  $is_editor Elementor editor context.
 */
function charity_cart_render( $settings, $is_editor = false ) {
	if ( $is_editor ) {
		charity_cart_render_editor_preview( $settings );
		return;
	}

	if ( ! charity_cart_available() ) {
		return;
	}

	charity_cart_store_settings( $settings );

	if ( WC()->cart->is_empty() ) {
		charity_cart_render_empty( $settings );
		return;
	}

	charity_cart_render_page( $settings );
}

/**
 * Empty cart. WooCommerce's own empty-cart template is replaced with our
 * styled version, but `woocommerce_cart_is_empty` still fires so anything
 * hooked there (recently-viewed products, plugin notices) still renders.
 */
function charity_cart_render_empty( $settings ) {
	$heading     = charity_cart_setting( $settings, 'empty_heading', __( 'Your cart is empty', 'charity' ) );
	$desc        = charity_cart_setting( $settings, 'empty_description', __( 'Looks like you haven\'t added anything yet.', 'charity' ) );
	$button_text = charity_cart_setting( $settings, 'empty_button_text', __( 'Continue Shopping', 'charity' ) );
	$button      = charity_cart_resolve_link( $settings, 'empty_button_link' );
	?>
	<div class="charity-cart charity-cart--empty">
		<?php do_action( 'woocommerce_before_cart' ); ?>
		<div class="charity-cart-card charity-cart__empty-card">
			<div class="charity-cart-card__title"><?php echo esc_html( $heading ); ?></div>
			<?php if ( '' !== $desc ) : ?>
				<p class="charity-cart__empty-desc"><?php echo esc_html( $desc ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== $button_text ) : ?>
				<a class="charity-cart__button charity-cart__button--primary" href="<?php echo esc_url( $button['url'] ); ?>"<?php echo $button['attr']; // phpcs:ignore WordPress.Security.EscapeOutput -- literal attribute strings built in charity_cart_resolve_link(). ?>>
					<?php echo esc_html( $button_text ); ?>
				</a>
			<?php endif; ?>
		</div>
		<?php do_action( 'woocommerce_cart_is_empty' ); ?>
	</div>
	<?php
}

/**
 * Resolve an Elementor URL control into a URL + target/rel attribute string,
 * falling back to the Shop page and then the home page.
 *
 * @return array{url:string, attr:string}
 */
function charity_cart_resolve_link( $settings, $key ) {
	$link = isset( $settings[ $key ] ) && is_array( $settings[ $key ] ) ? $settings[ $key ] : array();
	$url  = trim( (string) ( $link['url'] ?? '' ) );

	if ( '' === $url && function_exists( 'wc_get_page_permalink' ) ) {
		$url = wc_get_page_permalink( 'shop' );
	}
	if ( ! $url ) {
		$url = home_url( '/' );
	}

	$attr  = ! empty( $link['is_external'] ) ? ' target="_blank"' : '';
	$attr .= ! empty( $link['nofollow'] ) ? ' rel="nofollow"' : '';

	return array( 'url' => $url, 'attr' => $attr );
}

/**
 * The real cart: WooCommerce's native cart form + our totals card.
 */
function charity_cart_render_page( $settings ) {
	$layout = $settings['layout'] ?? 'right';
	$layout = in_array( $layout, array( 'right', 'left', 'bottom' ), true ) ? $layout : 'right';

	// Auto-update submits the same native form the "Update cart" button does
	// (see assets/js/cart.js) — a JS convenience over WooCommerce's own
	// submit, never a parallel update path.
	$auto_update = charity_cart_enabled( $settings, 'auto_update', 'yes' ) ? '1' : '0';

	// WooCommerce hooks its own notices output onto `woocommerce_before_cart`
	// — that's exactly where we want them (top of our wrapper), so unlike the
	// Checkout widget this one fires the action unchanged.
	?>
	<div class="charity-cart" data-layout="<?php echo esc_attr( $layout ); ?>" data-auto-update="<?php echo esc_attr( $auto_update ); ?>">
		<?php do_action( 'woocommerce_before_cart' ); ?>

		<div class="charity-cart__main">
			<?php charity_cart_render_form( $settings ); ?>
		</div>

		<div class="charity-cart__summary">
			<?php charity_cart_render_totals( $settings ); ?>
		</div>

		<?php if ( charity_cart_enabled( $settings, 'show_cross_sells', 'no' ) ) : ?>
			<div class="charity-cart__collaterals">
				<?php
				// WooCommerce core hooks BOTH woocommerce_cross_sell_display and
				// woocommerce_cart_totals to this action. We've already rendered
				// the totals card above, so lift that one callback for this pass
				// (leaving cross-sells and any plugin additions intact), then put
				// it straight back.
				$totals_priority = has_action( 'woocommerce_cart_collaterals', 'woocommerce_cart_totals' );
				if ( false !== $totals_priority ) {
					remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cart_totals', $totals_priority );
				}

				do_action( 'woocommerce_cart_collaterals' );

				if ( false !== $totals_priority ) {
					add_action( 'woocommerce_cart_collaterals', 'woocommerce_cart_totals', $totals_priority );
				}
				?>
			</div>
		<?php endif; ?>

		<?php do_action( 'woocommerce_after_cart' ); ?>
	</div>
	<?php
}

/**
 * The native cart form + items table. Structure mirrors WooCommerce's own
 * templates/cart/cart.php (same classes, same hook order) so plugin output
 * that expects `<tr>`s lands somewhere valid.
 */
function charity_cart_render_form( $settings ) {
	$remove_last = 'end' === ( $settings['remove_position'] ?? 'end' );
	$show_thumb  = charity_cart_enabled( $settings, 'show_thumbnail', 'yes' );
	$show_head   = charity_cart_enabled( $settings, 'show_column_labels', 'yes' );

	// Column count for the full-width "actions" row — kept in sync with the
	// <th> list below so an added/removed column can't break the colspan.
	$columns = 4 + ( $show_thumb ? 1 : 0 );

	$label_product  = charity_cart_setting( $settings, 'label_product', __( 'Product', 'charity' ) );
	$label_price    = charity_cart_setting( $settings, 'label_price', __( 'Price', 'charity' ) );
	$label_quantity = charity_cart_setting( $settings, 'label_quantity', __( 'Quantity', 'charity' ) );
	$label_subtotal = charity_cart_setting( $settings, 'label_subtotal', __( 'Subtotal', 'charity' ) );
	$items_title    = charity_cart_setting( $settings, 'items_title', __( 'Cart', 'charity' ) );

	$remove_th = '<th class="product-remove charity-cart__col charity-cart__col--remove">&nbsp;</th>';
	?>
	<form class="woocommerce-cart-form charity-cart__form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
		<?php do_action( 'woocommerce_before_cart_table' ); ?>

		<div class="charity-cart-card charity-cart-card--items">
			<?php if ( '' !== $items_title ) : ?>
				<div class="charity-cart-card__title"><?php echo esc_html( $items_title ); ?></div>
				<div class="charity-cart-card__divider"></div>
			<?php endif; ?>

			<table class="shop_table shop_table_responsive cart woocommerce-cart-form__contents charity-cart__table" cellspacing="0">
				<thead<?php echo $show_head ? '' : ' class="screen-reader-text"'; ?>>
					<tr>
						<?php if ( ! $remove_last ) { echo $remove_th; /* phpcs:ignore WordPress.Security.EscapeOutput -- static markup. */ } ?>
						<?php if ( $show_thumb ) : ?>
							<th class="product-thumbnail charity-cart__col charity-cart__col--thumb">&nbsp;</th>
						<?php endif; ?>
						<th class="product-name charity-cart__col charity-cart__col--product"><?php echo esc_html( $label_product ); ?></th>
						<th class="product-price charity-cart__col charity-cart__col--price"><?php echo esc_html( $label_price ); ?></th>
						<th class="product-quantity charity-cart__col charity-cart__col--qty"><?php echo esc_html( $label_quantity ); ?></th>
						<th class="product-subtotal charity-cart__col charity-cart__col--subtotal"><?php echo esc_html( $label_subtotal ); ?></th>
						<?php if ( $remove_last ) { echo $remove_th; /* phpcs:ignore WordPress.Security.EscapeOutput -- static markup. */ } ?>
					</tr>
				</thead>
				<tbody>
					<?php
					do_action( 'woocommerce_before_cart_contents' );

					foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
						charity_cart_render_item( $cart_item_key, $cart_item, $settings, $remove_last, $show_thumb );
					}

					do_action( 'woocommerce_cart_contents' );
					?>

					<tr class="charity-cart__row charity-cart__row--actions">
						<td colspan="<?php echo esc_attr( $columns + 1 ); ?>" class="actions charity-cart__actions">
							<?php if ( charity_cart_enabled( $settings, 'show_coupon', 'yes' ) && wc_coupons_enabled() ) : ?>
								<?php $coupon_button = charity_cart_setting( $settings, 'coupon_button_text', __( 'Apply coupon', 'charity' ) ); ?>
								<div class="coupon charity-cart__coupon">
									<label for="coupon_code" class="screen-reader-text"><?php esc_html_e( 'Coupon:', 'charity' ); ?></label>
									<input type="text" name="coupon_code" class="input-text charity-cart__coupon-input" id="coupon_code" value="" placeholder="<?php echo esc_attr( charity_cart_setting( $settings, 'coupon_placeholder', __( 'Coupon code', 'charity' ) ) ); ?>" />
									<button type="submit" class="button charity-cart__button charity-cart__button--secondary" name="apply_coupon" value="<?php echo esc_attr( $coupon_button ); ?>"><?php echo esc_html( $coupon_button ); ?></button>
									<?php do_action( 'woocommerce_cart_coupon' ); ?>
								</div>
							<?php endif; ?>

							<?php $update_button = charity_cart_setting( $settings, 'update_button_text', __( 'Update cart', 'charity' ) ); ?>
							<button type="submit" class="button charity-cart__button charity-cart__button--secondary charity-cart__update" name="update_cart" value="<?php echo esc_attr( $update_button ); ?>"><?php echo esc_html( $update_button ); ?></button>

							<?php do_action( 'woocommerce_cart_actions' ); ?>
							<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
						</td>
					</tr>

					<?php do_action( 'woocommerce_after_cart_contents' ); ?>
				</tbody>
			</table>
		</div>

		<?php do_action( 'woocommerce_after_cart_table' ); ?>
	</form>
	<?php
}

/**
 * One cart row. Every displayed value goes through the same filter
 * WooCommerce's own templates/cart/cart.php passes it through, so a plugin
 * that decorates cart rows sees an identical filter chain here.
 */
function charity_cart_render_item( $cart_item_key, $cart_item, $settings, $remove_last, $show_thumb ) {
	$product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );

	if ( ! $product instanceof WC_Product ) {
		return;
	}
	if ( ! $product->exists() || $cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
		return;
	}

	$product_permalink = apply_filters( 'woocommerce_cart_item_permalink', $product->is_visible() ? $product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
	$row_class         = apply_filters( 'woocommerce_cart_item_class', 'cart_item woocommerce-cart-form__cart-item charity-cart__row charity-cart__row--item', $cart_item, $cart_item_key );
	$thumbnail         = apply_filters( 'woocommerce_cart_item_thumbnail', $product->get_image(), $cart_item, $cart_item_key );
	$name              = apply_filters( 'woocommerce_cart_item_name', $product->get_name(), $cart_item, $cart_item_key );

	$remove_html = apply_filters(
		'woocommerce_cart_item_remove_link',
		sprintf(
			'<a href="%s" class="remove charity-cart__remove" aria-label="%s" data-product_id="%s" data-product_sku="%s">&times;</a>',
			esc_url( wc_get_cart_remove_url( $cart_item_key ) ),
			/* translators: %s: product name */
			esc_attr( sprintf( __( 'Remove %s from cart', 'charity' ), wp_strip_all_tags( $name ) ) ),
			esc_attr( $product->get_id() ),
			esc_attr( $product->get_sku() )
		),
		$cart_item_key
	);
	$remove_td = '<td class="product-remove charity-cart__col charity-cart__col--remove">' . $remove_html . '</td>';
	?>
	<tr class="<?php echo esc_attr( $row_class ); ?>">

		<?php if ( ! $remove_last ) { echo $remove_td; /* phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce's own filtered link HTML. */ } ?>

		<?php if ( $show_thumb ) : ?>
			<td class="product-thumbnail charity-cart__col charity-cart__col--thumb">
				<?php
				if ( ! $product_permalink ) {
					echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce's own filtered image HTML.
				} else {
					printf( '<a href="%s">%s</a>', esc_url( $product_permalink ), $thumbnail ); // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce's own filtered image HTML.
				}
				?>
			</td>
		<?php endif; ?>

		<td class="product-name charity-cart__col charity-cart__col--product" data-title="<?php echo esc_attr( charity_cart_setting( $settings, 'label_product', __( 'Product', 'charity' ) ) ); ?>">
			<span class="charity-cart__name">
				<?php
				if ( ! $product_permalink ) {
					echo wp_kses_post( $name . '&nbsp;' );
				} else {
					echo wp_kses_post( sprintf( '<a href="%s">%s</a>', esc_url( $product_permalink ), $name ) );
				}
				?>
			</span>
			<?php
			do_action( 'woocommerce_after_cart_item_name', $cart_item, $cart_item_key );

			// Variation / add-on data — WooCommerce's own formatter.
			echo wc_get_formatted_cart_item_data( $cart_item ); // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce's own escaped output.

			// Backorder notice, exactly as WooCommerce's cart template shows it.
			if ( $product->backorders_require_notification() && $product->is_on_backorder( $cart_item['quantity'] ) ) {
				echo wp_kses_post( apply_filters( 'woocommerce_cart_item_backorder_notification', '<p class="backorder_notification">' . esc_html__( 'Available on backorder', 'charity' ) . '</p>', $product ) );
			}
			?>
		</td>

		<td class="product-price charity-cart__col charity-cart__col--price" data-title="<?php echo esc_attr( charity_cart_setting( $settings, 'label_price', __( 'Price', 'charity' ) ) ); ?>">
			<?php echo apply_filters( 'woocommerce_cart_item_price', WC()->cart->get_product_price( $product ), $cart_item, $cart_item_key ); // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce's own price HTML. ?>
		</td>

		<td class="product-quantity charity-cart__col charity-cart__col--qty" data-title="<?php echo esc_attr( charity_cart_setting( $settings, 'label_quantity', __( 'Quantity', 'charity' ) ) ); ?>">
			<?php
			if ( $product->is_sold_individually() ) {
				$min_quantity = 1;
				$max_quantity = 1;
			} else {
				$min_quantity = 0;
				$max_quantity = $product->get_max_purchase_quantity();
			}

			// woocommerce_quantity_input() produces the `cart[<key>][qty]` input
			// WC_Form_Handler::update_cart_action() reads — this IS the whole
			// quantity-update mechanism, unmodified.
			$product_quantity = woocommerce_quantity_input(
				array(
					'input_name'   => "cart[{$cart_item_key}][qty]",
					'input_value'  => $cart_item['quantity'],
					'max_value'    => $max_quantity,
					'min_value'    => $min_quantity,
					'product_name' => $product->get_name(),
				),
				$product,
				false
			);

			echo apply_filters( 'woocommerce_cart_item_quantity', $product_quantity, $cart_item_key, $cart_item ); // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce's own input HTML.
			?>
		</td>

		<td class="product-subtotal charity-cart__col charity-cart__col--subtotal" data-title="<?php echo esc_attr( charity_cart_setting( $settings, 'label_subtotal', __( 'Subtotal', 'charity' ) ) ); ?>">
			<?php echo apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $product, $cart_item['quantity'] ), $cart_item, $cart_item_key ); // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce's own price HTML. ?>
		</td>

		<?php if ( $remove_last ) { echo $remove_td; /* phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce's own filtered link HTML. */ } ?>

	</tr>
	<?php
}

/**
 * The totals card — a re-labelled, re-styled version of WooCommerce's own
 * templates/cart/cart-totals.php with an identical do_action() sequence and
 * the same wc_cart_totals_*_html() helpers, so every figure (including tax
 * and shipping display rules) stays WooCommerce's call.
 *
 * Keeps the native `cart_totals` / `cart-subtotal` / `order-total` classes:
 * WooCommerce's own cart.js targets them when it refreshes totals over AJAX.
 */
function charity_cart_render_totals( $settings ) {
	$title    = charity_cart_setting( $settings, 'totals_title', __( 'Cart Totals', 'charity' ) );
	$calc_cls = ( function_exists( 'WC' ) && WC()->customer && WC()->customer->has_calculated_shipping() ) ? ' calculated_shipping' : '';
	?>
	<div class="cart_totals<?php echo esc_attr( $calc_cls ); ?> charity-cart-card charity-cart-card--totals">
		<?php do_action( 'woocommerce_before_cart_totals' ); ?>

		<?php if ( '' !== $title ) : ?>
			<div class="charity-cart-card__title"><?php echo esc_html( $title ); ?></div>
			<div class="charity-cart-card__divider"></div>
		<?php endif; ?>

		<table cellspacing="0" class="shop_table shop_table_responsive charity-cart__totals">
			<tr class="cart-subtotal charity-cart__total-row">
				<th class="charity-cart__total-label"><?php echo esc_html( charity_cart_setting( $settings, 'subtotal_label', __( 'Subtotal', 'charity' ) ) ); ?></th>
				<td class="charity-cart__total-value" data-title="<?php echo esc_attr( charity_cart_setting( $settings, 'subtotal_label', __( 'Subtotal', 'charity' ) ) ); ?>"><?php wc_cart_totals_subtotal_html(); ?></td>
			</tr>

			<?php foreach ( WC()->cart->get_coupons() as $code => $coupon ) : ?>
				<tr class="cart-discount coupon-<?php echo esc_attr( sanitize_title( $code ) ); ?> charity-cart__total-row charity-cart__total-row--coupon">
					<th class="charity-cart__total-label"><?php wc_cart_totals_coupon_label( $coupon ); ?></th>
					<td class="charity-cart__total-value" data-title="<?php echo esc_attr( wc_cart_totals_coupon_label( $coupon, false ) ); ?>"><?php wc_cart_totals_coupon_html( $coupon ); ?></td>
				</tr>
			<?php endforeach; ?>

			<?php if ( WC()->cart->needs_shipping() && WC()->cart->show_shipping() ) : ?>

				<?php do_action( 'woocommerce_cart_totals_before_shipping' ); ?>
				<?php wc_cart_totals_shipping_html(); ?>
				<?php do_action( 'woocommerce_cart_totals_after_shipping' ); ?>

			<?php elseif ( WC()->cart->needs_shipping() && 'yes' === get_option( 'woocommerce_enable_shipping_calc' ) ) : ?>

				<tr class="shipping charity-cart__total-row charity-cart__total-row--shipping">
					<th class="charity-cart__total-label"><?php esc_html_e( 'Shipping', 'charity' ); ?></th>
					<td class="charity-cart__total-value" data-title="<?php esc_attr_e( 'Shipping', 'charity' ); ?>"><?php woocommerce_shipping_calculator(); ?></td>
				</tr>

			<?php endif; ?>

			<?php foreach ( WC()->cart->get_fees() as $fee ) : ?>
				<tr class="fee charity-cart__total-row charity-cart__total-row--fee">
					<th class="charity-cart__total-label"><?php echo esc_html( $fee->name ); ?></th>
					<td class="charity-cart__total-value" data-title="<?php echo esc_attr( $fee->name ); ?>"><?php wc_cart_totals_fee_html( $fee ); ?></td>
				</tr>
			<?php endforeach; ?>

			<?php
			if ( wc_tax_enabled() && ! WC()->cart->display_prices_including_tax() ) {
				$taxable_address = WC()->customer->get_taxable_address();
				$estimated_text  = '';

				if ( WC()->customer->is_customer_outside_base() && ! WC()->customer->has_calculated_shipping() ) {
					/* translators: %s: location */
					$estimated_text = sprintf( ' <small>' . esc_html__( '(estimated for %s)', 'charity' ) . '</small>', WC()->countries->estimated_for_prefix( $taxable_address[0] ) . WC()->countries->countries[ $taxable_address[0] ] );
				}

				if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) {
					foreach ( WC()->cart->get_tax_totals() as $code => $tax ) {
						?>
						<tr class="tax-rate tax-rate-<?php echo esc_attr( sanitize_title( $code ) ); ?> charity-cart__total-row charity-cart__total-row--tax">
							<th class="charity-cart__total-label"><?php echo esc_html( $tax->label ) . wp_kses_post( $estimated_text ); ?></th>
							<td class="charity-cart__total-value" data-title="<?php echo esc_attr( $tax->label ); ?>"><?php echo wp_kses_post( $tax->formatted_amount ); ?></td>
						</tr>
						<?php
					}
				} else {
					?>
					<tr class="tax-total charity-cart__total-row charity-cart__total-row--tax">
						<th class="charity-cart__total-label"><?php echo esc_html( WC()->countries->tax_or_vat() ) . wp_kses_post( $estimated_text ); ?></th>
						<td class="charity-cart__total-value" data-title="<?php echo esc_attr( WC()->countries->tax_or_vat() ); ?>"><?php wc_cart_totals_taxes_total_html(); ?></td>
					</tr>
					<?php
				}
			}
			?>

			<?php do_action( 'woocommerce_cart_totals_before_order_total' ); ?>

			<tr class="order-total charity-cart__total-row charity-cart__total-row--total">
				<th class="charity-cart__total-label"><?php echo esc_html( charity_cart_setting( $settings, 'total_label', __( 'Total', 'charity' ) ) ); ?></th>
				<td class="charity-cart__total-value" data-title="<?php echo esc_attr( charity_cart_setting( $settings, 'total_label', __( 'Total', 'charity' ) ) ); ?>"><?php wc_cart_totals_order_total_html(); ?></td>
			</tr>

			<?php do_action( 'woocommerce_cart_totals_after_order_total' ); ?>
		</table>

		<div class="wc-proceed-to-checkout charity-cart__proceed">
			<?php
			// WooCommerce's own "Proceed to checkout" button is hooked here at
			// priority 20. We render our own styled+labelled button below, so
			// lift just that one callback for this render pass (everything else
			// hooked to the action — plugin express-checkout buttons, notices —
			// still fires), then put it straight back.
			$button_priority = has_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout' );
			if ( false !== $button_priority ) {
				remove_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', $button_priority );
			}
			?>
			<a href="<?php echo esc_url( wc_get_checkout_url() ); ?>" class="checkout-button button alt wc-forward charity-cart__button charity-cart__button--primary charity-cart__checkout-button">
				<?php echo esc_html( charity_cart_setting( $settings, 'checkout_button_text', __( 'Proceed to Checkout', 'charity' ) ) ); ?>
			</a>
			<?php
			do_action( 'woocommerce_proceed_to_checkout' );

			if ( false !== $button_priority ) {
				add_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', $button_priority );
			}
			?>

			<?php
			$continue_text = charity_cart_setting( $settings, 'continue_button_text', '' );
			if ( '' !== $continue_text ) :
				$continue = charity_cart_resolve_link( $settings, 'continue_button_link' );
				?>
				<a href="<?php echo esc_url( $continue['url'] ); ?>" class="charity-cart__button charity-cart__button--ghost charity-cart__continue-button"<?php echo $continue['attr']; // phpcs:ignore WordPress.Security.EscapeOutput -- literal attribute strings built in charity_cart_resolve_link(). ?>>
					<?php echo esc_html( $continue_text ); ?>
				</a>
			<?php endif; ?>
		</div>

		<?php do_action( 'woocommerce_after_cart_totals' ); ?>
	</div>
	<?php
}

/**
 * Elementor editor preview — sample rows only, never the editing user's real
 * cart/session (the editor runs as an admin whose own cart is almost always
 * empty, which would leave the whole widget unstylable).
 */
function charity_cart_render_editor_preview( $settings ) {
	$layout = $settings['layout'] ?? 'right';
	$layout = in_array( $layout, array( 'right', 'left', 'bottom' ), true ) ? $layout : 'right';

	$remove_last = 'end' === ( $settings['remove_position'] ?? 'end' );
	$show_thumb  = charity_cart_enabled( $settings, 'show_thumbnail', 'yes' );
	$show_head   = charity_cart_enabled( $settings, 'show_column_labels', 'yes' );

	$symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '$';
	$rows   = array(
		array( 'name' => __( 'Sample Product', 'charity' ),         'price' => 49.00, 'qty' => 1 ),
		array( 'name' => __( 'Another Sample Product', 'charity' ), 'price' => 25.00, 'qty' => 2 ),
	);
	$subtotal = 0;
	foreach ( $rows as $row ) {
		$subtotal += $row['price'] * $row['qty'];
	}

	$label_product  = charity_cart_setting( $settings, 'label_product', __( 'Product', 'charity' ) );
	$label_price    = charity_cart_setting( $settings, 'label_price', __( 'Price', 'charity' ) );
	$label_quantity = charity_cart_setting( $settings, 'label_quantity', __( 'Quantity', 'charity' ) );
	$label_subtotal = charity_cart_setting( $settings, 'label_subtotal', __( 'Subtotal', 'charity' ) );
	$items_title    = charity_cart_setting( $settings, 'items_title', __( 'Cart', 'charity' ) );
	$totals_title   = charity_cart_setting( $settings, 'totals_title', __( 'Cart Totals', 'charity' ) );

	$remove_cell = '<td class="product-remove charity-cart__col charity-cart__col--remove"><span class="remove charity-cart__remove">&times;</span></td>';
	$remove_head = '<th class="product-remove charity-cart__col charity-cart__col--remove">&nbsp;</th>';
	?>
	<div class="charity-cart charity-cart--preview" data-layout="<?php echo esc_attr( $layout ); ?>">
		<div class="charity-cart__editor-badge">
			<?php esc_html_e( 'Cart preview (sample data) — quantity, coupon, and checkout actions are disabled inside Elementor.', 'charity' ); ?>
		</div>

		<div class="charity-cart__main">
			<div class="charity-cart__form">
				<div class="charity-cart-card charity-cart-card--items">
					<?php if ( '' !== $items_title ) : ?>
						<div class="charity-cart-card__title"><?php echo esc_html( $items_title ); ?></div>
						<div class="charity-cart-card__divider"></div>
					<?php endif; ?>

					<table class="shop_table shop_table_responsive cart charity-cart__table" cellspacing="0">
						<thead<?php echo $show_head ? '' : ' class="screen-reader-text"'; ?>>
							<tr>
								<?php if ( ! $remove_last ) { echo $remove_head; /* phpcs:ignore WordPress.Security.EscapeOutput -- static markup. */ } ?>
								<?php if ( $show_thumb ) : ?>
									<th class="product-thumbnail charity-cart__col charity-cart__col--thumb">&nbsp;</th>
								<?php endif; ?>
								<th class="product-name charity-cart__col charity-cart__col--product"><?php echo esc_html( $label_product ); ?></th>
								<th class="product-price charity-cart__col charity-cart__col--price"><?php echo esc_html( $label_price ); ?></th>
								<th class="product-quantity charity-cart__col charity-cart__col--qty"><?php echo esc_html( $label_quantity ); ?></th>
								<th class="product-subtotal charity-cart__col charity-cart__col--subtotal"><?php echo esc_html( $label_subtotal ); ?></th>
								<?php if ( $remove_last ) { echo $remove_head; /* phpcs:ignore WordPress.Security.EscapeOutput -- static markup. */ } ?>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $rows as $row ) : ?>
								<tr class="cart_item charity-cart__row charity-cart__row--item">
									<?php if ( ! $remove_last ) { echo $remove_cell; /* phpcs:ignore WordPress.Security.EscapeOutput -- static markup. */ } ?>
									<?php if ( $show_thumb ) : ?>
										<td class="product-thumbnail charity-cart__col charity-cart__col--thumb"><span class="charity-cart__thumb-placeholder"></span></td>
									<?php endif; ?>
									<td class="product-name charity-cart__col charity-cart__col--product" data-title="<?php echo esc_attr( $label_product ); ?>">
										<span class="charity-cart__name"><a href="#"><?php echo esc_html( $row['name'] ); ?></a></span>
									</td>
									<td class="product-price charity-cart__col charity-cart__col--price" data-title="<?php echo esc_attr( $label_price ); ?>"><?php echo esc_html( $symbol . number_format( $row['price'], 2 ) ); ?></td>
									<td class="product-quantity charity-cart__col charity-cart__col--qty" data-title="<?php echo esc_attr( $label_quantity ); ?>">
										<div class="quantity"><input type="number" class="qty" value="<?php echo esc_attr( $row['qty'] ); ?>" readonly /></div>
									</td>
									<td class="product-subtotal charity-cart__col charity-cart__col--subtotal" data-title="<?php echo esc_attr( $label_subtotal ); ?>"><?php echo esc_html( $symbol . number_format( $row['price'] * $row['qty'], 2 ) ); ?></td>
									<?php if ( $remove_last ) { echo $remove_cell; /* phpcs:ignore WordPress.Security.EscapeOutput -- static markup. */ } ?>
								</tr>
							<?php endforeach; ?>

							<tr class="charity-cart__row charity-cart__row--actions">
								<td colspan="<?php echo esc_attr( 5 + ( $show_thumb ? 1 : 0 ) ); ?>" class="actions charity-cart__actions">
									<?php if ( charity_cart_enabled( $settings, 'show_coupon', 'yes' ) ) : ?>
										<div class="coupon charity-cart__coupon">
											<input type="text" class="input-text charity-cart__coupon-input" value="" placeholder="<?php echo esc_attr( charity_cart_setting( $settings, 'coupon_placeholder', __( 'Coupon code', 'charity' ) ) ); ?>" readonly />
											<span class="button charity-cart__button charity-cart__button--secondary"><?php echo esc_html( charity_cart_setting( $settings, 'coupon_button_text', __( 'Apply coupon', 'charity' ) ) ); ?></span>
										</div>
									<?php endif; ?>
									<span class="button charity-cart__button charity-cart__button--secondary charity-cart__update"><?php echo esc_html( charity_cart_setting( $settings, 'update_button_text', __( 'Update cart', 'charity' ) ) ); ?></span>
								</td>
							</tr>
						</tbody>
					</table>
				</div>
			</div>
		</div>

		<div class="charity-cart__summary">
			<div class="cart_totals charity-cart-card charity-cart-card--totals">
				<?php if ( '' !== $totals_title ) : ?>
					<div class="charity-cart-card__title"><?php echo esc_html( $totals_title ); ?></div>
					<div class="charity-cart-card__divider"></div>
				<?php endif; ?>

				<table cellspacing="0" class="shop_table shop_table_responsive charity-cart__totals">
					<tr class="cart-subtotal charity-cart__total-row">
						<th class="charity-cart__total-label"><?php echo esc_html( charity_cart_setting( $settings, 'subtotal_label', __( 'Subtotal', 'charity' ) ) ); ?></th>
						<td class="charity-cart__total-value"><?php echo esc_html( $symbol . number_format( $subtotal, 2 ) ); ?></td>
					</tr>
					<tr class="order-total charity-cart__total-row charity-cart__total-row--total">
						<th class="charity-cart__total-label"><?php echo esc_html( charity_cart_setting( $settings, 'total_label', __( 'Total', 'charity' ) ) ); ?></th>
						<td class="charity-cart__total-value"><strong><?php echo esc_html( $symbol . number_format( $subtotal, 2 ) ); ?></strong></td>
					</tr>
				</table>

				<div class="wc-proceed-to-checkout charity-cart__proceed">
					<span class="checkout-button button charity-cart__button charity-cart__button--primary charity-cart__checkout-button">
						<?php echo esc_html( charity_cart_setting( $settings, 'checkout_button_text', __( 'Proceed to Checkout', 'charity' ) ) ); ?>
					</span>
					<?php $continue_text = charity_cart_setting( $settings, 'continue_button_text', '' ); ?>
					<?php if ( '' !== $continue_text ) : ?>
						<span class="charity-cart__button charity-cart__button--ghost charity-cart__continue-button"><?php echo esc_html( $continue_text ); ?></span>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
	<?php
}

/* ──────────────────────────────────────────────────────────────
 * cart/cart-totals.php override
 *
 * The shipping calculator refreshes totals through WooCommerce's own
 * `get_cart_totals` AJAX endpoint, which re-renders cart/cart-totals.php and
 * replaces `div.cart_totals` wholesale. Pointing that one template at our
 * renderer keeps the visitor's designed totals card in place across those
 * refreshes instead of silently reverting to WooCommerce's default markup.
 *
 * Gated on the session stash, which is only ever written by
 * charity_cart_render() — i.e. only after this widget has actually rendered
 * for this visitor. Same gating principle as the Checkout widget's fragment
 * callback.
 * ────────────────────────────────────────────────────────────── */

function charity_cart_totals_template_override( $template, $template_name ) {
	if ( 'cart/cart-totals.php' !== $template_name ) {
		return $template;
	}
	if ( null === charity_cart_get_stored_settings() ) {
		return $template;
	}

	$override = get_template_directory() . '/template-parts/cart/cart-totals.php';
	return file_exists( $override ) ? $override : $template;
}
add_filter( 'wc_get_template', 'charity_cart_totals_template_override', 10, 2 );
