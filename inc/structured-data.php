<?php
/**
 * Schema.org JSON-LD structured data.
 *
 * Product rich snippets (price + rating, the two things Google actually
 * shows in search results for a product listing) for WooCommerce
 * products, BlogPosting for blog posts, and a sitewide Organization block
 * every BlogPosting.publisher points back to. Deliberately separate from
 * whatever an SEO plugin (Yoast/RankMath) might also output — a site
 * running an SEO plugin alongside this ends up with two independent
 * <script type="application/ld+json"> blocks, which Google explicitly
 * supports (multiple JSON-LD blocks per page).
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Sitewide Organization block — also embedded as BlogPosting.publisher.
 */
function charity_structured_data_organization() {
	$data = array(
		'@context' => 'https://schema.org',
		'@type'    => 'Organization',
		'name'     => get_bloginfo( 'name' ),
		'url'      => home_url( '/' ),
	);

	if ( has_custom_logo() ) {
		$logo_id  = get_theme_mod( 'custom_logo' );
		$logo_url = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';
		if ( $logo_url ) {
			$data['logo'] = $logo_url;
		}
	}

	return $data;
}

/**
 * Product schema for a single WooCommerce product — price/currency/
 * availability and aggregate rating come straight from the product's own
 * WooCommerce data (wc_get_product()), never fabricated placeholder
 * values.
 */
function charity_structured_data_product( $product_id ) {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return null;
	}
	$product = wc_get_product( $product_id );
	if ( ! $product ) {
		return null;
	}

	$price = (float) $product->get_price();
	if ( $price <= 0 ) {
		return null; // No real price yet — an Offer without one would be invalid/misleading markup.
	}

	$currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD';
	$image    = wp_get_attachment_image_url( $product->get_image_id(), 'large' );
	$desc     = $product->get_short_description();
	if ( '' === $desc ) {
		$desc = $product->get_description();
	}

	$data = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'Product',
		'name'        => $product->get_name(),
		'url'         => get_permalink( $product_id ),
		'description' => wp_strip_all_tags( $desc ),
		'offers'      => array(
			'@type'         => 'Offer',
			'price'         => number_format( $price, 2, '.', '' ),
			'priceCurrency' => $currency,
			'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut',
			'url'           => get_permalink( $product_id ),
		),
	);

	if ( $image ) {
		$data['image'] = $image;
	}

	if ( $product->get_review_count() > 0 ) {
		$data['aggregateRating'] = array(
			'@type'       => 'AggregateRating',
			'ratingValue' => $product->get_average_rating(),
			'reviewCount' => $product->get_review_count(),
		);
	}

	return $data;
}

/**
 * BlogPosting schema for a single blog post.
 */
function charity_structured_data_post( $post_id ) {
	$image = get_the_post_thumbnail_url( $post_id, 'large' );

	$data = array(
		'@context'         => 'https://schema.org',
		'@type'            => 'BlogPosting',
		'headline'         => get_the_title( $post_id ),
		'url'              => get_permalink( $post_id ),
		'datePublished'    => get_the_date( 'c', $post_id ),
		'dateModified'     => get_the_modified_date( 'c', $post_id ),
		'publisher'        => charity_structured_data_organization(),
		'mainEntityOfPage' => array(
			'@type' => 'WebPage',
			'@id'   => get_permalink( $post_id ),
		),
	);

	// Omitted rather than left empty when the post has no real author (e.g.
	// author ID 0, or a since-deleted user) — an empty author.name is
	// invalid/flagged by Google's Rich Results validator, and Schema.org
	// treats a missing optional property as perfectly fine.
	$author_name = get_the_author_meta( 'display_name', get_post_field( 'post_author', $post_id ) );
	if ( '' !== $author_name ) {
		$data['author'] = array(
			'@type' => 'Person',
			'name'  => $author_name,
		);
	}

	if ( $image ) {
		$data['image'] = $image;
	}

	return $data;
}

/**
 * Print every applicable JSON-LD block for the current request — one
 * Organization block always, plus one Product/BlogPosting block on the
 * page types that have one. Multiple <script type="application/ld+json">
 * tags on one page is explicitly valid per Google's own documentation.
 */
function charity_output_structured_data() {
	if ( is_admin() ) {
		return;
	}

	$blocks   = array();
	$blocks[] = charity_structured_data_organization();

	if ( function_exists( 'is_product' ) && is_product() ) {
		$product_data = charity_structured_data_product( get_the_ID() );
		if ( $product_data ) {
			$blocks[] = $product_data;
		}
	} elseif ( is_singular( 'post' ) ) {
		$blocks[] = charity_structured_data_post( get_the_ID() );
	}

	foreach ( $blocks as $block ) {
		echo '<script type="application/ld+json">' . wp_json_encode( $block, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON-encoded, not HTML.
	}
}
add_action( 'wp_head', 'charity_output_structured_data' );
