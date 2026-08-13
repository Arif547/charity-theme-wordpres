<?php
/**
 * Elementor Widget: Single Product
 *
 * A thin Elementor wrapper — the gallery, variations, price, add-to-cart
 * form, tabs, and related products all belong to inc/product-render.php,
 * which fires WooCommerce's own single-product hooks unmodified. This file
 * only supplies the controls (layout + full style depth) and hands them to
 * the renderer. Only renders on a real WooCommerce single product page.
 *
 * Style defaults here are deliberately plain — dropped on a blank page with
 * nothing set, this should look like WooCommerce's own default single
 * product page, just laid out in our column structure.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;

class Charity_Widget_Product extends Widget_Base {

	public function get_name()       { return 'charity_product'; }
	public function get_title()      { return __( 'Single Product', 'charity' ); }
	public function get_icon()       { return 'eicon-product-images'; }
	public function get_categories() { return [ 'charity-checkout' ]; }
	public function get_keywords()   { return [ 'product', 'single', 'shop', 'woocommerce', 'charity' ]; }

	public function get_style_depends()  { return [ 'charity-product', 'woocommerce-general' ]; }
	public function get_script_depends() { return [ 'charity-product', 'wc-single-product', 'wc-add-to-cart-variation' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT: Layout ═══════════════ */
		$this->start_controls_section( 'section_layout', [
			'label' => __( 'Layout', 'charity' ),
		] );

		$this->add_control( 'layout', [
			'label'       => __( 'Layout', 'charity' ),
			'type'        => Controls_Manager::SELECT,
			'options'     => [
				'right' => __( 'Gallery on Left', 'charity' ),
				'left'  => __( 'Gallery on Right', 'charity' ),
			],
			'default'     => 'right',
			'description' => __( 'Where the image gallery sits relative to the product summary.', 'charity' ),
		] );

		$this->add_control( 'show_details', [
			'label'       => __( 'Show Description / Reviews Tabs', 'charity' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => __( 'Also controls the Upsells and Related Products sections below it — all three come from the same WooCommerce hook.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Layout ═══════════════ */
		$this->start_controls_section( 'section_style_layout', [
			'label' => __( 'Layout', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'gallery_width', [
			'label'      => __( 'Gallery Column Width', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 260, 'max' => 700 ], '%' => [ 'min' => 20, 'max' => 60 ] ],
			'default'    => [ 'unit' => '%', 'size' => 50 ],
			'selectors'  => [ '{{WRAPPER}} .charity-product__gallery' => 'width: {{SIZE}}{{UNIT}}; flex: 0 0 {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'column_gap', [
			'label'     => __( 'Gap Between Columns', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'   => [ 'size' => 48 ],
			'selectors' => [ '{{WRAPPER}} .charity-product' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'details_margin_top', [
			'label'     => __( 'Details Section Top Spacing', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 120 ] ],
			'default'   => [ 'size' => 48 ],
			'selectors' => [ '{{WRAPPER}} .charity-product__details' => 'margin-top: {{SIZE}}{{UNIT}};' ],
			'condition' => [ 'show_details' => 'yes' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Gallery ═══════════════ */
		$this->start_controls_section( 'section_style_gallery', [
			'label' => __( 'Gallery', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'gallery_radius', [
			'label'     => __( 'Main Image Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [
				'{{WRAPPER}} .charity-product__gallery .woocommerce-product-gallery__image img' => 'border-radius: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'gallery_thumb_size', [
			'label'     => __( 'Thumbnail Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 40, 'max' => 160 ] ],
			'default'   => [ 'size' => 80 ],
			'selectors' => [
				'{{WRAPPER}} .flex-control-thumbs li' => 'width: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_control( 'gallery_thumb_radius', [
			'label'     => __( 'Thumbnail Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'   => [ 'size' => 6 ],
			'selectors' => [
				'{{WRAPPER}} .flex-control-thumbs li img' => 'border-radius: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_control( 'sale_badge_bg', [
			'label'     => __( 'Sale Badge Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-product span.onsale' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'sale_badge_color', [
			'label'     => __( 'Sale Badge Text', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-product span.onsale' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Title & Rating ═══════════════ */
		$this->start_controls_section( 'section_style_title', [
			'label' => __( 'Title & Rating', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'title_color', [
			'label'     => __( 'Title Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-product__summary .product_title' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'title_typography',
			'selector' => '{{WRAPPER}} .charity-product__summary .product_title',
		] );

		$this->add_control( 'rating_star_color', [
			'label'     => __( 'Star Rating Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#F59E0B',
			'selectors' => [ '{{WRAPPER}} .charity-product__summary .star-rating' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Price ═══════════════ */
		$this->start_controls_section( 'section_style_price', [
			'label' => __( 'Price', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'price_color', [
			'label'     => __( 'Price Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-product__summary p.price' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'price_sale_color', [
			'label'     => __( 'Sale Price Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#DC2626',
			'selectors' => [ '{{WRAPPER}} .charity-product__summary p.price ins .woocommerce-Price-amount' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'price_original_color', [
			'label'     => __( 'Original Price Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#9CA3AF',
			'selectors' => [ '{{WRAPPER}} .charity-product__summary p.price del .woocommerce-Price-amount' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'price_typography',
			'selector' => '{{WRAPPER}} .charity-product__summary p.price',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Add to Cart ═══════════════ */
		$this->start_controls_section( 'section_style_cart', [
			'label' => __( 'Add to Cart', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'cart_button_padding', [
			'label'      => __( 'Button Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '14', 'right' => '28', 'bottom' => '14', 'left' => '28', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-product__summary .single_add_to_cart_button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'cart_button_radius', [
			'label'     => __( 'Button Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 6 ],
			'selectors' => [ '{{WRAPPER}} .charity-product__summary .single_add_to_cart_button' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->start_controls_tabs( 'tabs_cart_button' );

		$this->start_controls_tab( 'tab_cart_button_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'cart_button_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-product__summary .single_add_to_cart_button' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'cart_button_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-product__summary .single_add_to_cart_button' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_cart_button_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'cart_button_color_hover', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-product__summary .single_add_to_cart_button:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'cart_button_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#374151',
			'selectors' => [ '{{WRAPPER}} .charity-product__summary .single_add_to_cart_button:hover' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_responsive_control( 'quantity_height', [
			'label'     => __( 'Quantity Input Height', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 28, 'max' => 72 ] ],
			'default'   => [ 'size' => 48 ],
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-product__summary .quantity .qty' => 'height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Tabs ═══════════════ */
		$this->start_controls_section( 'section_style_tabs', [
			'label'     => __( 'Description / Reviews Tabs', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_details' => 'yes' ],
		] );

		$this->add_control( 'tabs_nav_color', [
			'label'     => __( 'Tab Label Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#6B7280',
			'selectors' => [ '{{WRAPPER}} .charity-product__details ul.tabs li a' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'tabs_nav_active_color', [
			'label'     => __( 'Active Tab Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-product__details ul.tabs li.active a' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'tabs_nav_active_border', [
			'label'     => __( 'Active Tab Underline', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-product__details ul.tabs li.active' => 'border-bottom-color: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	protected function render() {
		if ( ! function_exists( 'WC' ) || ! class_exists( 'WooCommerce' ) || ! function_exists( 'charity_product_render' ) ) {
			return;
		}

		$is_editor = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode();

		if ( ! is_product() && ! $is_editor ) {
			return;
		}

		charity_product_render( $this->get_settings_for_display(), $is_editor );
	}
}
