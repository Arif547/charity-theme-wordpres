<?php
/**
 * Elementor Widget: Order Received
 *
 * The "Thank you" page shown right after checkout. Built the same way as
 * the Checkout widget (inc/checkout-render.php): 100% native WooCommerce
 * data — the order object via wc_get_order() with WooCommerce's own
 * order-key security check (never trusts a bare order ID from the URL),
 * and the item list driven by WooCommerce's own order-item APIs
 * (wc_get_product(), get_formatted_meta_data()) so it works for any
 * product, not a specific product type. This widget only supplies layout,
 * labels, and Style controls around it.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

class Charity_Widget_Order_Received extends Widget_Base {

	public function get_name()       { return 'charity_order_received'; }
	public function get_title()      { return __( 'Order Received', 'charity' ); }
	public function get_icon()       { return 'eicon-check-circle-o'; }
	public function get_categories() { return [ 'charity-checkout' ]; }
	public function get_keywords()   { return [ 'order', 'thank you', 'checkout', 'received', 'confirmation', 'woocommerce', 'charity' ]; }

	public function get_style_depends() { return [ 'charity-checkout' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT ═══════════════ */
		$this->start_controls_section( 'section_content', [
			'label' => __( 'Text', 'charity' ),
		] );

		$this->add_control( 'heading', [
			'label'   => __( 'Heading', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Thank you — your order is confirmed!', 'charity' ),
		] );

		$this->add_control( 'subheading', [
			'label'   => __( 'Subheading', 'charity' ),
			'type'    => Controls_Manager::TEXTAREA,
			'default' => __( 'A confirmation email is on its way. Here are your order details.', 'charity' ),
		] );

		$this->add_control( 'order_card_title', [
			'label'   => __( 'Order Details Card Title', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Order Summary', 'charity' ),
		] );

		$this->add_control( 'order_number_label', [
			'label'   => __( '"Order Number" Label', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Order Number', 'charity' ),
		] );

		$this->add_control( 'date_label', [
			'label'   => __( '"Date" Label', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Date', 'charity' ),
		] );

		$this->add_control( 'email_label', [
			'label'   => __( '"Email" Label', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Email', 'charity' ),
		] );

		$this->add_control( 'payment_method_label', [
			'label'   => __( '"Payment Method" Label', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Payment Method', 'charity' ),
		] );

		$this->add_control( 'total_label', [
			'label'   => __( '"Total" Label', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Total', 'charity' ),
		] );

		$this->add_control( 'items_card_title', [
			'label'   => __( 'Items Card Title', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Order Items', 'charity' ),
		] );

		$this->add_control( 'show_items', [
			'label'   => __( 'Show Order Items', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'show_billing', [
			'label'   => __( 'Show Billing Details', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'billing_card_title', [
			'label'     => __( 'Billing Card Title', 'charity' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'Billing Details', 'charity' ),
			'condition' => [ 'show_billing' => 'yes' ],
		] );

		$this->add_control( 'not_found_text', [
			'label'   => __( '"Order Not Found" Text', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'We couldn\'t find that order.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Heading ═══════════════ */
		$this->start_controls_section( 'section_style_heading', [
			'label' => __( 'Heading', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'success_icon_color', [
			'label'     => __( 'Success Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#0b6e54',
			'selectors' => [ '{{WRAPPER}} .charity-order-received__success-icon' => 'color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'success_icon_size', [
			'label'     => __( 'Success Icon Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'   => [ 'size' => 40 ],
			'selectors' => [ '{{WRAPPER}} .charity-order-received__success-icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'heading_color', [
			'label'     => __( 'Heading Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-order-received__heading' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'heading_typography',
			'selector'       => '{{WRAPPER}} .charity-order-received__heading',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_family' => [ 'default' => 'Open Sans' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 32 ] ],
				'font_weight' => [ 'default' => '700' ],
			],
		] );

		$this->add_control( 'subheading_color', [
			'label'     => __( 'Subheading Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-order-received__subheading' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'subheading_typography',
			'selector'       => '{{WRAPPER}} .charity-order-received__subheading',
			'fields_options' => [
				'typography' => [ 'default' => 'custom' ],
				'font_size'  => [ 'default' => [ 'unit' => 'px', 'size' => 16 ] ],
			],
		] );

		$this->add_responsive_control( 'heading_gap', [
			'label'     => __( 'Gap Below Subheading', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 28 ],
			'selectors' => [ '{{WRAPPER}} .charity-order-received__intro' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Cards ═══════════════ */
		$this->start_controls_section( 'section_style_cards', [
			'label' => __( 'Cards', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'card_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-checkout-card' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'           => 'card_border',
			'selector'       => '{{WRAPPER}} .charity-checkout-card',
			'fields_options' => [
				'color' => [ 'default' => '#EBEBEB' ],
				'width' => [ 'default' => [ 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1', 'unit' => 'px' ] ],
			],
		] );

		$this->add_responsive_control( 'card_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 16 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout-card' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'card_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '20', 'right' => '20', 'bottom' => '20', 'left' => '20', 'unit' => 'px', 'isLinked' => true ],
			'selectors'  => [ '{{WRAPPER}} .charity-checkout-card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'card_gap', [
			'label'     => __( 'Gap Between Cards', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 20 ],
			'selectors' => [ '{{WRAPPER}} .charity-order-received__cards' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'card_shadow',
			'selector' => '{{WRAPPER}} .charity-checkout-card',
		] );

		$this->add_control( 'card_title_color', [
			'label'     => __( 'Card Title Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-checkout-card__title' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'card_title_typography',
			'selector'       => '{{WRAPPER}} .charity-checkout-card__title',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 20 ] ],
				'font_weight' => [ 'default' => '600' ],
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Rows ═══════════════ */
		$this->start_controls_section( 'section_style_rows', [
			'label' => __( 'Order Detail Rows', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'row_label_color', [
			'label'     => __( 'Label Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'selectors' => [ '{{WRAPPER}} .charity-checkout-row__label' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'row_value_color', [
			'label'     => __( 'Value Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-checkout-row__value' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'row_typography',
			'selector'       => '{{WRAPPER}} .charity-checkout-row__label, {{WRAPPER}} .charity-checkout-row__value',
			'fields_options' => [
				'typography' => [ 'default' => 'custom' ],
				'font_size'  => [ 'default' => [ 'unit' => 'px', 'size' => 15 ] ],
			],
		] );

		$this->add_control( 'total_color', [
			'label'     => __( 'Total Row Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#0b6e54',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-checkout-row--total .charity-checkout-row__value' => 'color: {{VALUE}}; font-weight: 700; font-size: 1.2em;' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Order Items ═══════════════ */
		$this->start_controls_section( 'section_style_items', [
			'label'     => __( 'Order Items', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_items' => 'yes' ],
		] );

		$this->add_responsive_control( 'items_img_size', [
			'label'     => __( 'Image Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 30, 'max' => 120 ] ],
			'default'   => [ 'size' => 56 ],
			'selectors' => [ '{{WRAPPER}} .charity-order-received__item-img, {{WRAPPER}} .charity-order-received__item-img img' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'items_img_radius', [
			'label'     => __( 'Image Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 10 ],
			'selectors' => [ '{{WRAPPER}} .charity-order-received__item-img, {{WRAPPER}} .charity-order-received__item-img img' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'items_gap', [
			'label'     => __( 'Gap Between Image and Text', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 14 ],
			'selectors' => [ '{{WRAPPER}} .charity-order-received__item' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'items_row_padding', [
			'label'     => __( 'Gap Between Items', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 12 ],
			'selectors' => [ '{{WRAPPER}} .charity-order-received__item' => 'padding-top: {{SIZE}}{{UNIT}}; padding-bottom: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'items_title_color', [
			'label'     => __( 'Item Name Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#0b6e54',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-order-received__item-title' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'items_title_typography',
			'selector'       => '{{WRAPPER}} .charity-order-received__item-title',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 15 ] ],
				'font_weight' => [ 'default' => '600' ],
			],
		] );

		$this->add_control( 'items_meta_color', [
			'label'     => __( 'Item Meta Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-order-received__item-meta' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'items_price_color', [
			'label'     => __( 'Price Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-order-received__item-price' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'items_price_typography',
			'selector'       => '{{WRAPPER}} .charity-order-received__item-price',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 15 ] ],
				'font_weight' => [ 'default' => '700' ],
			],
		] );

		$this->end_controls_section();
	}

	protected function render() {
		if ( ! function_exists( 'WC' ) || ! class_exists( 'WooCommerce' ) || ! function_exists( 'charity_order_received_render' ) ) {
			return;
		}

		$is_editor = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode();

		if ( ! is_order_received_page() && ! $is_editor ) {
			return;
		}

		charity_order_received_render( $this->get_settings_for_display(), $is_editor );
	}
}
