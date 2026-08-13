<?php
/**
 * Elementor Widget: Product Grid
 *
 * A thin Elementor wrapper — the query and every per-card value (sale
 * badge, thumbnail, title, rating, price, add-to-cart button) belong to
 * inc/product-grid-render.php, which fires WooCommerce's own shop-loop
 * hooks unmodified for a "Current Archive" grid and a self-contained
 * WP_Query for a curated one. This file only supplies the controls and
 * hands them to the renderer.
 *
 * Two uses:
 *   1. Dropped into an "Archive" Theme Builder template targeting the Shop
 *      page / a product category or tag — "Current Archive" source drives
 *      it off the real query, so sorting/pagination/result-count are all
 *      native WooCommerce.
 *   2. Dropped onto any page (e.g. the homepage) as a curated grid —
 *      "All Products" / "Featured" / "On Sale" / a specific category or tag.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

class Charity_Widget_Product_Grid extends Widget_Base {

	public function get_name()       { return 'charity_product_grid'; }
	public function get_title()      { return __( 'Product Grid', 'charity' ); }
	public function get_icon()       { return 'eicon-products'; }
	public function get_categories() { return [ 'charity-checkout' ]; }
	public function get_keywords()   { return [ 'product', 'grid', 'shop', 'archive', 'woocommerce', 'charity' ]; }

	public function get_style_depends() { return [ 'charity-product-grid', 'woocommerce-general' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT: Source ═══════════════ */
		$this->start_controls_section( 'section_source', [
			'label' => __( 'Source', 'charity' ),
		] );

		$this->add_control( 'source', [
			'label'       => __( 'Products To Show', 'charity' ),
			'type'        => Controls_Manager::SELECT,
			'options'     => [
				'current'  => __( 'Current Archive (Shop / Category / Tag / Search)', 'charity' ),
				'all'      => __( 'All Products', 'charity' ),
				'featured' => __( 'Featured Products', 'charity' ),
				'on_sale'  => __( 'On-Sale Products', 'charity' ),
				'category' => __( 'Specific Category', 'charity' ),
				'tag'      => __( 'Specific Tag', 'charity' ),
			],
			'default'     => 'current',
			'description' => __( '"Current Archive" only shows real products when this widget sits inside a Theme Builder Archive template on the Shop page, a product category/tag, or a product search — everywhere else, pick a specific source below.', 'charity' ),
		] );

		$this->add_control( 'category', [
			'label'       => __( 'Category Slug(s)', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => __( 'e.g. shoes, bags', 'charity' ),
			'description' => __( 'Comma-separated product category slugs.', 'charity' ),
			'condition'   => [ 'source' => 'category' ],
		] );

		$this->add_control( 'tag', [
			'label'       => __( 'Tag Slug(s)', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => __( 'e.g. new, bestseller', 'charity' ),
			'description' => __( 'Comma-separated product tag slugs.', 'charity' ),
			'condition'   => [ 'source' => 'tag' ],
		] );

		$this->add_control( 'limit', [
			'label'     => __( 'Number of Products', 'charity' ),
			'type'      => Controls_Manager::NUMBER,
			'min'       => 1,
			'max'       => 48,
			'default'   => 8,
			'condition' => [ 'source!' => 'current' ],
		] );

		$this->add_control( 'orderby', [
			'label'     => __( 'Order By', 'charity' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [
				'date'       => __( 'Newest', 'charity' ),
				'price'      => __( 'Price', 'charity' ),
				'popularity' => __( 'Popularity (sales)', 'charity' ),
				'rating'     => __( 'Average Rating', 'charity' ),
				'title'      => __( 'Title', 'charity' ),
				'random'     => __( 'Random', 'charity' ),
			],
			'default'   => 'date',
			'condition' => [ 'source!' => 'current' ],
		] );

		$this->add_control( 'order', [
			'label'     => __( 'Order', 'charity' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [
				'desc' => __( 'Descending', 'charity' ),
				'asc'  => __( 'Ascending', 'charity' ),
			],
			'default'   => 'desc',
			'condition' => [ 'source!' => 'current' ],
		] );

		$this->add_control( 'show_toolbar', [
			'label'       => __( 'Show Result Count', 'charity' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'no',
			'description' => __( 'WooCommerce\'s native "Showing X of Y results" text. On "Current Archive" this native row (which also carries the sort-order dropdown) always shows — this control only affects the curated sources.', 'charity' ),
			'condition'   => [ 'source!' => 'current' ],
		] );

		$this->add_control( 'empty_text', [
			'label'   => __( 'Empty Text', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'No products were found.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Card ═══════════════ */
		$this->start_controls_section( 'section_card', [
			'label' => __( 'Card', 'charity' ),
		] );

		$this->add_responsive_control( 'columns', [
			'label'          => __( 'Columns', 'charity' ),
			'type'           => Controls_Manager::SELECT,
			'options'        => [
				'1' => '1',
				'2' => '2',
				'3' => '3',
				'4' => '4',
				'5' => '5',
				'6' => '6',
			],
			'default'        => '3',
			'tablet_default' => '2',
			'mobile_default' => '1',
			'description'    => __( 'Desktop/Tablet/Mobile values are all applied via the responsive icons above.', 'charity' ),
		] );

		$this->add_control( 'show_image', [
			'label'   => __( 'Show Image', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'show_rating', [
			'label'   => __( 'Show Rating', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'show_price', [
			'label'   => __( 'Show Price', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'show_add_to_cart', [
			'label'   => __( 'Show Add to Cart Button', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Grid ═══════════════ */
		$this->start_controls_section( 'section_style_grid', [
			'label' => __( 'Grid', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'grid_gap', [
			'label'     => __( 'Gap', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 24 ],
			'selectors' => [ '{{WRAPPER}} .charity-product-grid__list' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Card ═══════════════ */
		$this->start_controls_section( 'section_style_card', [
			'label' => __( 'Card', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'card_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-product-grid__card' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'           => 'card_border',
			'selector'       => '{{WRAPPER}} .charity-product-grid__card',
			'fields_options' => [
				'border' => [ 'default' => 'solid' ],
				'color'  => [ 'default' => '#E5E7EB' ],
				'width'  => [ 'default' => [ 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1', 'unit' => 'px' ] ],
			],
		] );

		$this->add_responsive_control( 'card_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [
				'{{WRAPPER}} .charity-product-grid__card' => 'border-radius: {{SIZE}}{{UNIT}}; overflow: hidden;',
			],
		] );

		$this->add_responsive_control( 'card_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '16', 'right' => '16', 'bottom' => '20', 'left' => '16', 'unit' => 'px', 'isLinked' => true ],
			'selectors'  => [ '{{WRAPPER}} .charity-product-grid__card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'card_shadow',
			'selector' => '{{WRAPPER}} .charity-product-grid__card',
		] );

		$this->add_control( 'card_title_color', [
			'label'     => __( 'Title Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .woocommerce-loop-product__title' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'card_title_typography',
			'selector' => '{{WRAPPER}} .woocommerce-loop-product__title',
		] );

		$this->add_control( 'card_price_color', [
			'label'     => __( 'Price Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-product-grid__card .price' => 'color: {{VALUE}};' ],
			'condition' => [ 'show_price' => 'yes' ],
		] );

		$this->add_control( 'card_rating_color', [
			'label'     => __( 'Rating Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#F59E0B',
			'selectors' => [ '{{WRAPPER}} .charity-product-grid__card .star-rating' => 'color: {{VALUE}};' ],
			'condition' => [ 'show_rating' => 'yes' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Add to Cart ═══════════════ */
		$this->start_controls_section( 'section_style_button', [
			'label'     => __( 'Add to Cart Button', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_add_to_cart' => 'yes' ],
		] );

		$this->add_responsive_control( 'button_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '10', 'right' => '18', 'bottom' => '10', 'left' => '18', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-product-grid__card .button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'button_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 6 ],
			'selectors' => [ '{{WRAPPER}} .charity-product-grid__card .button' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->start_controls_tabs( 'tabs_button' );

		$this->start_controls_tab( 'tab_button_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'button_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-product-grid__card .button' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'button_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-product-grid__card .button' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_button_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'button_color_hover', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-product-grid__card .button:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'button_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#374151',
			'selectors' => [ '{{WRAPPER}} .charity-product-grid__card .button:hover' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ═══════════════ STYLE: Sale Badge ═══════════════ */
		$this->start_controls_section( 'section_style_badge', [
			'label' => __( 'Sale Badge', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'badge_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-product-grid__card span.onsale' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'badge_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-product-grid__card span.onsale' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	protected function render() {
		if ( ! function_exists( 'WC' ) || ! class_exists( 'WooCommerce' ) || ! function_exists( 'charity_product_grid_render' ) ) {
			return;
		}

		charity_product_grid_render( $this->get_settings_for_display(), class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() );
	}
}
