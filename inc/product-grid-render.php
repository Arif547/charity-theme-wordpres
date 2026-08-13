<?php
/**
 * Product Grid — rendering engine
 *
 * Same technique as inc/product-render.php: WooCommerce's own per-product
 * hook sequence (sale badge, thumbnail, title, rating, price, add-to-cart
 * button — the exact hooks templates/content-product.php fires, unmodified)
 * renders each card, so a plugin that decorates shop-loop products (custom
 * badges, wishlist buttons, quick-view) keeps working here exactly as it
 * would on WooCommerce's own shop page. This file only owns the grid
 * layout and the query that decides which products to show.
 *
 * Two source modes:
 *   - 'current': the page's own main query — used when this widget is
 *     placed in an "Archive" Theme Builder template targeting the Shop
 *     page / a product category / a product tag, so browsing, sorting,
 *     and pagination are all the real WooCommerce ones (see
 *     charity_product_grid_using_main_query()).
 *   - everything else ('all' / 'featured' / 'on_sale' / 'category' /
 *     'tag'): a self-contained WP_Query, for dropping a curated product
 *     grid onto any page (e.g. "Featured Products" on the homepage).
 *
 * Nothing in this file computes a price, or writes to the cart.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** Whether WooCommerce is active. */
function charity_product_grid_available() {
	return function_exists( 'WC' ) && class_exists( 'WC_Product' );
}

/** A widget setting with a fallback, sanitized as text. */
function charity_product_grid_setting( $settings, $key, $fallback = '' ) {
	$value = isset( $settings[ $key ] ) ? sanitize_text_field( (string) $settings[ $key ] ) : '';
	return ( '' !== $value ) ? $value : $fallback;
}

/** A yes/no switcher setting. */
function charity_product_grid_enabled( $settings, $key, $default = 'yes' ) {
	$value = isset( $settings[ $key ] ) ? $settings[ $key ] : $default;
	return 'yes' === $value;
}

/**
 * Is this request an archive/search context this widget can legitimately
 * drive off the main query? Mirrors the conditions charity_tb_conditions()
 * already offers for the Archive Theme Builder type (Shop, Product
 * Category, Product Tag) plus a product-only search.
 */
function charity_product_grid_using_main_query( $settings ) {
	if ( 'current' !== ( $settings['source'] ?? 'current' ) ) {
		return false;
	}
	if ( function_exists( 'is_shop' ) && is_shop() ) {
		return true;
	}
	if ( function_exists( 'is_product_category' ) && is_product_category() ) {
		return true;
	}
	if ( function_exists( 'is_product_tag' ) && is_product_tag() ) {
		return true;
	}
	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		return true;
	}
	return is_search() && 'product' === get_query_var( 'post_type' );
}

/**
 * Elementor's add_responsive_control() stores the desktop value under the
 * control's own key and the tablet/mobile overrides under `{key}_tablet` /
 * `{key}_mobile` — read all three and emit the matching CSS custom
 * properties inline, consumed by the @media rules in
 * assets/css/product-grid.css (fixed 1024px/767px breakpoints, matching
 * every other responsive widget in this theme — see assets/css/cart.css).
 */
function charity_product_grid_columns_style( $settings ) {
	$desktop = charity_product_grid_setting( $settings, 'columns', '3' );
	$tablet  = charity_product_grid_setting( $settings, 'columns_tablet', '' );
	$mobile  = charity_product_grid_setting( $settings, 'columns_mobile', '' );

	$style = '--charity-pg-cols: ' . $desktop . ';';
	if ( '' !== $tablet ) {
		$style .= ' --charity-pg-cols-tablet: ' . $tablet . ';';
	}
	if ( '' !== $mobile ) {
		$style .= ' --charity-pg-cols-mobile: ' . $mobile . ';';
	}
	return $style;
}

/* ──────────────────────────────────────────────────────────────
 * Render
 * ────────────────────────────────────────────────────────────── */

function charity_product_grid_render( $settings, $is_editor = false ) {
	if ( ! charity_product_grid_available() ) {
		return;
	}

	if ( $is_editor ) {
		charity_product_grid_render_editor_preview( $settings );
		return;
	}

	$use_main_query = charity_product_grid_using_main_query( $settings );

	if ( $use_main_query ) {
		global $wp_query;
		$query      = $wp_query;
		$has_result = have_posts();
	} else {
		$query      = charity_product_grid_build_query( $settings );
		$has_result = $query->have_posts();
	}

	$cols_style = charity_product_grid_columns_style( $settings );
	?>
	<div class="charity-product-grid">
		<?php if ( $use_main_query ) : ?>
			<?php do_action( 'woocommerce_before_shop_loop' ); ?>
		<?php elseif ( charity_product_grid_enabled( $settings, 'show_toolbar', 'no' ) ) : ?>
			<div class="charity-product-grid__toolbar">
				<?php woocommerce_result_count(); ?>
			</div>
		<?php endif; ?>

		<?php if ( $has_result ) : ?>
			<ul class="products charity-product-grid__list" style="<?php echo esc_attr( $cols_style ); ?>">
				<?php
				while ( $query->have_posts() ) :
					$query->the_post();
					charity_product_grid_render_card( $settings );
				endwhile;
				?>
			</ul>

			<?php if ( $use_main_query ) : ?>
				<?php do_action( 'woocommerce_after_shop_loop' ); ?>
			<?php endif; ?>
		<?php else : ?>
			<p class="charity-product-grid__empty woocommerce-info">
				<?php echo esc_html( charity_product_grid_setting( $settings, 'empty_text', __( 'No products were found.', 'charity' ) ) ); ?>
			</p>
		<?php endif; ?>
	</div>
	<?php

	if ( ! $use_main_query ) {
		wp_reset_postdata();
	}
}

/**
 * Build the self-contained WP_Query for every non-'current' source mode.
 */
function charity_product_grid_build_query( $settings ) {
	$source  = charity_product_grid_setting( $settings, 'source', 'all' );
	$limit   = max( 1, (int) charity_product_grid_setting( $settings, 'limit', '8' ) );
	$orderby = charity_product_grid_setting( $settings, 'orderby', 'date' );
	$order   = 'asc' === strtolower( charity_product_grid_setting( $settings, 'order', 'desc' ) ) ? 'ASC' : 'DESC';

	$args = array(
		'post_type'           => 'product',
		'post_status'         => 'publish',
		'posts_per_page'      => $limit,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'meta_query'          => array(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- small, bounded product queries only.
		'tax_query'           => array(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small, bounded product queries only.
	);

	switch ( $orderby ) {
		case 'price':
			$args['orderby']  = 'meta_value_num';
			$args['meta_key'] = '_price'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- WooCommerce's own indexed product-price meta.
			break;
		case 'popularity':
			$args['orderby']  = 'meta_value_num';
			$args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- WooCommerce's own sales-count meta.
			break;
		case 'rating':
			$args['orderby']  = 'meta_value_num';
			$args['meta_key'] = '_wc_average_rating'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- WooCommerce's own indexed rating meta.
			break;
		case 'title':
			$args['orderby'] = 'title';
			break;
		case 'random':
			$args['orderby'] = 'rand';
			break;
		default:
			$args['orderby'] = 'date';
	}
	$args['order'] = $order;

	if ( 'featured' === $source ) {
		$args['tax_query'][] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => 'featured',
		);
	} elseif ( 'on_sale' === $source && function_exists( 'wc_get_product_ids_on_sale' ) ) {
		$ids              = wc_get_product_ids_on_sale();
		$args['post__in'] = ! empty( $ids ) ? $ids : array( 0 );
	} elseif ( 'category' === $source ) {
		$term = charity_product_grid_setting( $settings, 'category', '' );
		if ( '' !== $term ) {
			$args['tax_query'][] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'slug',
				'terms'    => explode( ',', $term ),
			);
		}
	} elseif ( 'tag' === $source ) {
		$term = charity_product_grid_setting( $settings, 'tag', '' );
		if ( '' !== $term ) {
			$args['tax_query'][] = array(
				'taxonomy' => 'product_tag',
				'field'    => 'slug',
				'terms'    => explode( ',', $term ),
			);
		}
	}

	// Every WooCommerce product query needs the same catalog-visibility
	// exclusions the shop page itself applies (hidden/out-of-stock-hidden
	// products) — this filter is WooCommerce's own, already wired to every
	// front-end product query via pre_get_posts; a plain WP_Query with
	// post_type=product picks it up automatically as long as it isn't
	// suppressed, which nothing here does.
	return new WP_Query( $args );
}

/**
 * One product card. Mirrors WooCommerce's own templates/content-product.php
 * hook sequence exactly, wrapped in our own class for styling.
 */
function charity_product_grid_render_card( $settings ) {
	global $product;
	$product = wc_get_product( get_the_ID() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- same global WooCommerce's own content-product.php sets.

	if ( ! $product instanceof WC_Product || ! $product->is_visible() ) {
		return;
	}

	$show_rating      = charity_product_grid_enabled( $settings, 'show_rating', 'yes' );
	$show_price       = charity_product_grid_enabled( $settings, 'show_price', 'yes' );
	$show_add_to_cart = charity_product_grid_enabled( $settings, 'show_add_to_cart', 'yes' );

	// woocommerce_after_shop_loop_item_title carries BOTH the rating (native
	// callback woocommerce_template_loop_rating) and the price
	// (woocommerce_template_loop_price) as separate callbacks on the same
	// action — lifting the one this card's settings say to hide (and
	// restoring it right after) is the only way to toggle them
	// independently without touching WooCommerce's own callback wiring.
	// Same lift/restore technique inc/checkout-render.php and
	// inc/cart-render.php already use elsewhere in this theme.
	if ( ! $show_rating ) {
		remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );
	}
	if ( ! $show_price ) {
		remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10 );
	}
	// woocommerce_after_shop_loop_item also carries
	// woocommerce_template_loop_product_link_close (priority 5) — that still
	// has to fire even when Add to Cart is hidden, since it closes the <a>
	// tag woocommerce_template_loop_product_link_open opened around the
	// image/title, so only the add-to-cart callback itself gets lifted.
	if ( ! $show_add_to_cart ) {
		remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
	}
	?>
	<li <?php wc_product_class( 'charity-product-grid__card', $product ); ?>>
		<?php
		do_action( 'woocommerce_before_shop_loop_item' );

		if ( charity_product_grid_enabled( $settings, 'show_image', 'yes' ) ) {
			do_action( 'woocommerce_before_shop_loop_item_title' );
		}

		do_action( 'woocommerce_shop_loop_item_title' );
		do_action( 'woocommerce_after_shop_loop_item_title' );
		do_action( 'woocommerce_after_shop_loop_item' );
		?>
	</li>
	<?php
	if ( ! $show_rating ) {
		add_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );
	}
	if ( ! $show_price ) {
		add_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10 );
	}
	if ( ! $show_add_to_cart ) {
		add_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
	}
}

/**
 * Elementor editor preview — sample cards only.
 */
function charity_product_grid_render_editor_preview( $settings ) {
	$cols_style = charity_product_grid_columns_style( $settings );
	$symbol     = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '$';
	$cards      = array(
		array( 'name' => __( 'Sample Product One', 'charity' ), 'price' => 29.00, 'sale' => false ),
		array( 'name' => __( 'Sample Product Two', 'charity' ), 'price' => 45.00, 'sale' => true ),
		array( 'name' => __( 'Sample Product Three', 'charity' ), 'price' => 19.00, 'sale' => false ),
	);
	?>
	<div class="charity-product-grid charity-product-grid--preview">
		<div class="charity-product-grid__editor-badge">
			<?php esc_html_e( 'Product Grid preview (sample data) — sorting, add-to-cart, and pagination are disabled inside Elementor.', 'charity' ); ?>
		</div>
		<ul class="products charity-product-grid__list" style="<?php echo esc_attr( $cols_style ); ?>">
			<?php foreach ( $cards as $card ) : ?>
				<li class="product charity-product-grid__card">
					<div class="charity-product-grid__thumb-placeholder">
						<?php if ( $card['sale'] ) : ?>
							<span class="onsale"><?php esc_html_e( 'Sale!', 'charity' ); ?></span>
						<?php endif; ?>
					</div>
					<h2 class="woocommerce-loop-product__title"><?php echo esc_html( $card['name'] ); ?></h2>
					<?php if ( charity_product_grid_enabled( $settings, 'show_rating', 'yes' ) ) : ?>
						<div class="charity-product-grid__rating-placeholder">★★★★☆</div>
					<?php endif; ?>
					<?php if ( charity_product_grid_enabled( $settings, 'show_price', 'yes' ) ) : ?>
						<span class="price"><span class="woocommerce-Price-amount amount"><?php echo esc_html( $symbol . number_format( $card['price'], 2 ) ); ?></span></span>
					<?php endif; ?>
					<?php if ( charity_product_grid_enabled( $settings, 'show_add_to_cart', 'yes' ) ) : ?>
						<span class="button charity-product-grid__add-to-cart-placeholder"><?php esc_html_e( 'Add to cart', 'charity' ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
}
