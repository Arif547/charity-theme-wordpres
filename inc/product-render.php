<?php
/**
 * Single Product — rendering engine
 *
 * Same technique as inc/cart-render.php and inc/checkout-render.php: we own
 * the layout, WooCommerce owns everything else. Every hook fired here is the
 * EXACT SAME hook WooCommerce's own templates/content-single-product.php
 * fires, in the same order, with the same default callbacks still attached
 * (title, rating, price, excerpt, add-to-cart form, meta, sharing, tabs,
 * upsells, related products) — so gallery zoom/lightbox, variation
 * switching, quantity stepper, and the add-to-cart AJAX button all keep
 * working exactly as they do on WooCommerce's own template, because they
 * ARE WooCommerce's own template output, just wrapped in our markup.
 *
 * Nothing in this file computes a price, resolves a variation, or writes to
 * the cart.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** Whether this request has a real product to render. */
function charity_product_available() {
	return function_exists( 'is_product' ) && is_product() && class_exists( 'WC_Product' );
}

/** A yes/no switcher setting. */
function charity_product_enabled( $settings, $key, $default = 'yes' ) {
	$value = isset( $settings[ $key ] ) ? $settings[ $key ] : $default;
	return 'yes' === $value;
}

/**
 * Render whichever state applies to this request.
 *
 * @param array $settings  Widget settings.
 * @param bool  $is_editor Elementor editor context.
 */
function charity_product_render( $settings, $is_editor = false ) {
	if ( $is_editor ) {
		charity_product_render_editor_preview( $settings );
		return;
	}

	if ( ! charity_product_available() ) {
		return;
	}

	// Mirrors WooCommerce's own single-product.php: the_post() is what
	// fires wc_setup_product_data() (hooked to the_post — see WooCommerce's
	// wc-template-functions.php), which is what populates global $product.
	// Without an actual loop pass, every woocommerce_template_single_*
	// callback below would have no product to read from.
	if ( ! have_posts() ) {
		return;
	}
	the_post();

	global $product;
	if ( ! $product instanceof WC_Product || ! $product->is_visible() ) {
		return;
	}

	charity_product_render_page( $settings, $product );
}

/**
 * The real product page: WooCommerce's own gallery + summary + tabs/related
 * hook sequence, laid out in our own two-column wrapper.
 */
function charity_product_render_page( $settings, $product ) {
	$layout = $settings['layout'] ?? 'right';
	$layout = in_array( $layout, array( 'right', 'left' ), true ) ? $layout : 'right';

	do_action( 'woocommerce_before_single_product' );

	if ( post_password_required() ) {
		echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput -- WordPress core's own escaped form.
		return;
	}
	?>
	<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'charity-product', $product ); ?> data-layout="<?php echo esc_attr( $layout ); ?>">

		<div class="charity-product__gallery">
			<?php
			/**
			 * Same hook WooCommerce's own content-single-product.php fires —
			 * sale flash + the full image gallery (zoom/lightbox JS included).
			 */
			do_action( 'woocommerce_before_single_product_summary' );
			?>
		</div>

		<div class="summary entry-summary charity-product__summary">
			<?php
			/**
			 * Title, rating, price, short description, add-to-cart form
			 * (variations included), meta (SKU/categories/tags), sharing —
			 * every one of these is a real WooCommerce callback, unmodified.
			 */
			do_action( 'woocommerce_single_product_summary' );
			?>
		</div>

		<?php if ( charity_product_enabled( $settings, 'show_details', 'yes' ) ) : ?>
			<div class="charity-product__details">
				<?php
				/**
				 * Description/Additional-Information/Reviews tabs, upsells,
				 * and related products — same hook, same native callbacks.
				 */
				do_action( 'woocommerce_after_single_product_summary' );
				?>
			</div>
		<?php endif; ?>

	</div>
	<?php
	do_action( 'woocommerce_after_single_product' );
}

/**
 * Elementor editor preview — sample data only. The editor has no real
 * product in the main query (it's editing a Theme Builder template, not a
 * live product), so this renders a static mock-up of the same layout.
 */
function charity_product_render_editor_preview( $settings ) {
	$layout = $settings['layout'] ?? 'right';
	$layout = in_array( $layout, array( 'right', 'left' ), true ) ? $layout : 'right';
	$symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '$';
	?>
	<div class="charity-product charity-product--preview" data-layout="<?php echo esc_attr( $layout ); ?>">
		<div class="charity-product__editor-badge">
			<?php esc_html_e( 'Single Product preview (sample data) — gallery, variations, and add-to-cart are disabled inside Elementor.', 'charity' ); ?>
		</div>

		<div class="charity-product__gallery">
			<div class="charity-product__gallery-placeholder"></div>
		</div>

		<div class="summary entry-summary charity-product__summary">
			<h1 class="product_title entry-title"><?php esc_html_e( 'Sample Product', 'charity' ); ?></h1>
			<div class="charity-product__rating-placeholder">★★★★☆ <span>(12)</span></div>
			<p class="price"><span class="woocommerce-Price-amount amount"><?php echo esc_html( $symbol . '49.00' ); ?></span></p>
			<div class="woocommerce-product-details__short-description">
				<p><?php esc_html_e( 'A short sample description of the product appears here, pulled from the product\'s excerpt.', 'charity' ); ?></p>
			</div>
			<div class="charity-product__cart-placeholder">
				<span class="quantity"><input type="number" class="qty" value="1" readonly /></span>
				<span class="button charity-product__add-to-cart-placeholder"><?php esc_html_e( 'Add to cart', 'charity' ); ?></span>
			</div>
		</div>

		<?php if ( charity_product_enabled( $settings, 'show_details', 'yes' ) ) : ?>
			<div class="charity-product__details">
				<div class="charity-product__tabs-placeholder">
					<span class="charity-product__tab-placeholder"><?php esc_html_e( 'Description', 'charity' ); ?></span>
					<span class="charity-product__tab-placeholder"><?php esc_html_e( 'Additional Information', 'charity' ); ?></span>
					<span class="charity-product__tab-placeholder"><?php esc_html_e( 'Reviews', 'charity' ); ?></span>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
