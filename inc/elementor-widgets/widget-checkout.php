<?php
/**
 * Elementor Widget: Checkout
 *
 * A thin Elementor wrapper — every field, form, payment gateway, and
 * summary output belongs to inc/checkout-render.php, which builds the
 * checkout the same way real Elementor addons build a "free" custom
 * checkout widget: one native `<form class="checkout woocommerce-checkout">`
 * carrying WooCommerce's own field/payment output straight through, so
 * field validation, gateway integration, coupon handling, and order
 * creation are 100% native WooCommerce. This file only supplies the
 * Elementor controls (layout + text + full style depth) and hands them
 * to the renderer. Only renders on the real WooCommerce Checkout page.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

class Charity_Widget_Checkout extends Widget_Base {

	public function get_name()       { return 'charity_checkout'; }
	public function get_title()      { return __( 'Checkout', 'charity' ); }
	public function get_icon()       { return 'eicon-cart'; }
	public function get_categories() { return [ 'charity-checkout' ]; }
	public function get_keywords()   { return [ 'checkout', 'cart', 'payment', 'order', 'woocommerce', 'charity' ]; }

	public function get_style_depends() { return [ 'charity-checkout' ]; }
	public function get_script_depends() { return [ 'charity-checkout', 'iconify-icon' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT: Layout ═══════════════ */
		$this->start_controls_section( 'section_layout', [
			'label' => __( 'Layout', 'charity' ),
		] );

		$this->add_control( 'layout', [
			'label'       => __( 'Layout', 'charity' ),
			'type'        => Controls_Manager::SELECT,
			'options'     => [
				'right' => __( 'Summary on Right', 'charity' ),
				'left'  => __( 'Summary on Left', 'charity' ),
				'top'   => __( 'Summary on Top (stacked)', 'charity' ),
			],
			'default'     => 'right',
			'description' => __( 'Where the order summary sits relative to the checkout form. Every color/spacing/size below stays editable regardless of layout.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Fields ═══════════════ */
		$this->start_controls_section( 'section_fields', [
			'label' => __( 'Customer Fields', 'charity' ),
		] );

		$this->add_control( 'customer_heading', [
			'label'   => __( 'Billing Details Card Title', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Billing Details', 'charity' ),
		] );

		$this->add_control( 'payment_heading', [
			'label'   => __( 'Payment Card Title', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Payment', 'charity' ),
		] );

		$this->add_control( 'show_gender_field', [
			'label'        => __( 'Show Gender Field', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'description'  => __( 'Adds a real, natively-registered "Gender" field (Male / Female / Other) to the checkout form.', 'charity' ),
		] );

		$this->add_control( 'show_order_notes', [
			'label'   => __( 'Show "Additional Information" Field', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'show_login', [
			'label'   => __( 'Show "Returning Customer" Login', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'show_account', [
			'label'   => __( 'Show "Create an Account" Option', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'no',
		] );

		$this->add_control( 'hide_company', [
			'label'   => __( 'Hide Company Field', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'hide_address_2', [
			'label'   => __( 'Hide Address Line 2', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Summary Text ═══════════════ */
		$this->start_controls_section( 'section_content', [
			'label' => __( 'Summary Text', 'charity' ),
		] );

		$this->add_control( 'summary_title', [
			'label'   => __( 'Order Items Card Title', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Order Items', 'charity' ),
		] );

		$this->add_control( 'pricing_title', [
			'label'   => __( 'Pricing Card Title', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Order Summary', 'charity' ),
		] );

		$this->add_control( 'subtotal_label', [
			'label'   => __( '"Subtotal" Label', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Subtotal', 'charity' ),
		] );

		$this->add_control( 'discount_label', [
			'label'   => __( '"Discount" Label', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Discount (Coupon)', 'charity' ),
		] );

		$this->add_control( 'total_label', [
			'label'   => __( '"Total" Label', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Total', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Coupon ═══════════════ */
		$this->start_controls_section( 'section_coupon', [
			'label' => __( 'Coupon', 'charity' ),
		] );

		$this->add_control( 'show_coupon', [
			'label'   => __( 'Show Coupon Field', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'coupon_placeholder', [
			'label'     => __( 'Coupon Input Placeholder', 'charity' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'Coupon code', 'charity' ),
			'condition' => [ 'show_coupon' => 'yes' ],
		] );

		$this->add_control( 'coupon_button_text', [
			'label'     => __( 'Coupon Button Text', 'charity' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'Apply', 'charity' ),
			'condition' => [ 'show_coupon' => 'yes' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Empty Cart ═══════════════ */
		$this->start_controls_section( 'section_empty', [
			'label'       => __( 'Empty Cart', 'charity' ),
			'description' => __( 'Shown instead of a "cart is empty" redirect to the Cart page when a visitor reaches Checkout with nothing booked.', 'charity' ),
		] );

		$this->add_control( 'empty_heading', [
			'label'   => __( 'Heading', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Your cart is empty', 'charity' ),
		] );

		$this->add_control( 'empty_description', [
			'label'   => __( 'Description', 'charity' ),
			'type'    => Controls_Manager::TEXTAREA,
			'default' => __( 'Add something to your cart before checking out.', 'charity' ),
		] );

		$this->add_control( 'empty_button_text', [
			'label'       => __( 'Button Text', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => __( 'Continue Shopping', 'charity' ),
			'description' => __( 'Leave blank to hide the button.', 'charity' ),
		] );

		$this->add_control( 'empty_button_link', [
			'label'       => __( 'Button Link', 'charity' ),
			'type'        => Controls_Manager::URL,
			'placeholder' => __( 'https://your-site.com/shop/', 'charity' ),
			'description' => __( 'Point this at whichever page actually lists your products (e.g. your homepage or a category page). Leave blank to fall back to the Shop page URL.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Layout ═══════════════ */
		$this->start_controls_section( 'section_style_layout', [
			'label' => __( 'Layout', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'summary_width', [
			'label'      => __( 'Summary Column Width', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 240, 'max' => 480 ], '%' => [ 'min' => 20, 'max' => 50 ] ],
			'default'    => [ 'unit' => 'px', 'size' => 405 ],
			'selectors'  => [ '{{WRAPPER}} .charity-checkout__summary' => 'width: {{SIZE}}{{UNIT}}; flex: 0 0 {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'column_gap', [
			'label'     => __( 'Gap Between Columns', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'   => [ 'size' => 30 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'card_gap', [
			'label'     => __( 'Gap Between Cards', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 24 ],
			'selectors' => [
				'{{WRAPPER}} .charity-checkout__form'    => 'gap: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-checkout__summary' => 'gap: {{SIZE}}{{UNIT}};',
			],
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
			'selectors' => [
				'{{WRAPPER}} .charity-checkout-card' => 'background-color: {{VALUE}};',
			],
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
				'font_family' => [ 'default' => 'Open Sans' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 24 ] ],
				'font_weight' => [ 'default' => '600' ],
			],
		] );

		$this->add_responsive_control( 'card_title_gap', [
			'label'     => __( 'Gap Below Card Title', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 50 ] ],
			'default'   => [ 'size' => 12 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout-card__title' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Cart Item Card ═══════════════ */
		$this->start_controls_section( 'section_style_item_card', [
			'label' => __( 'Cart Item Card', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'item_img_width', [
			'label'     => __( 'Image Width', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 40, 'max' => 260 ] ],
			'default'   => [ 'size' => 72 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout-card--item .charity-checkout-card__img' => 'width: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'item_img_height', [
			'label'     => __( 'Image Height', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 40, 'max' => 260 ] ],
			'default'   => [ 'size' => 72 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout-card--item .charity-checkout-card__img' => 'height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'item_img_radius', [
			'label'     => __( 'Image Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 10 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout-card--item .charity-checkout-card__img' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'item_card_gap', [
			'label'       => __( 'Gap Between Image and Text', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'     => [ 'size' => 16 ],
			'separator'   => 'before',
			'selectors'   => [ '{{WRAPPER}} .charity-checkout-card--item' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'item_eyebrow_gap', [
			'label'     => __( 'Gap Between Quantity and Name', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 4 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout-card__eyebrow' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'item_eyebrow_color', [
			'label'     => __( 'Quantity Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-checkout-card__eyebrow' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'item_eyebrow_typography',
			'selector'       => '{{WRAPPER}} .charity-checkout-card__eyebrow',
			'fields_options' => [
				'typography' => [ 'default' => 'custom' ],
				'font_size'  => [ 'default' => [ 'unit' => 'px', 'size' => 14 ] ],
			],
		] );

		$this->add_control( 'item_title_color', [
			'label'     => __( 'Item Name Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-checkout-card--item .charity-checkout-card__title' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'item_title_typography',
			'selector'       => '{{WRAPPER}} .charity-checkout-card--item .charity-checkout-card__title',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 16 ] ],
				'font_weight' => [ 'default' => '600' ],
			],
		] );

		$this->add_control( 'item_price_color', [
			'label'     => __( 'Item Price Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-checkout-card__item-price' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'item_price_typography',
			'selector'       => '{{WRAPPER}} .charity-checkout-card__item-price',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 15 ] ],
				'font_weight' => [ 'default' => '600' ],
			],
		] );

		$this->add_control( 'item_edit_icon_color', [
			'label'     => __( 'View Link Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-checkout-card--item .charity-checkout-card__edit' => 'color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'item_edit_icon_size', [
			'label'     => __( 'View Link Icon Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 10, 'max' => 40 ] ],
			'default'   => [ 'size' => 18 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout-card--item .charity-checkout-card__edit iconify-icon' => 'font-size: {{SIZE}}{{UNIT}}; width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Pricing Rows ═══════════════ */
		$this->start_controls_section( 'section_style_rows', [
			'label' => __( 'Pricing Rows', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'row_padding', [
			'label'     => __( 'Row Vertical Spacing', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 5 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout-card--pricing .charity-checkout-row' => 'padding-top: {{SIZE}}{{UNIT}}; padding-bottom: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'row_label_color', [
			'label'     => __( 'Label Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-checkout-card--pricing .charity-checkout-row__label' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'row_value_color', [
			'label'     => __( 'Value Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-checkout-card--pricing .charity-checkout-row__value' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'row_label_typography',
			'label'          => __( 'Label Typography', 'charity' ),
			'selector'       => '{{WRAPPER}} .charity-checkout-card--pricing .charity-checkout-row__label',
			'fields_options' => [
				'typography' => [ 'default' => 'custom' ],
				'font_size'  => [ 'default' => [ 'unit' => 'px', 'size' => 18 ] ],
			],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'row_value_typography',
			'label'          => __( 'Value Typography', 'charity' ),
			'selector'       => '{{WRAPPER}} .charity-checkout-card--pricing .charity-checkout-row__value',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 18 ] ],
				'font_weight' => [ 'default' => '600' ],
			],
		] );

		$this->add_control( 'total_color', [
			'label'     => __( 'Total Row Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-checkout-row--total .charity-checkout-row__value' => 'color: {{VALUE}}; font-weight: 700; font-size: 1.55em;' ],
		] );

		$this->add_control( 'discount_color', [
			'label'     => __( 'Discount Value Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#FF383C',
			'selectors' => [ '{{WRAPPER}} .charity-checkout-row--discount .charity-checkout-row__value' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Coupon ═══════════════ */
		$this->start_controls_section( 'section_style_coupon', [
			'label'     => __( 'Coupon', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_coupon' => 'yes' ],
		] );

		$this->add_control( 'coupon_input_bg', [
			'label'     => __( 'Input Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#F3F7F7',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__coupon-input' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'coupon_input_color', [
			'label'     => __( 'Input Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__coupon-input' => 'color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'coupon_input_radius', [
			'label'     => __( 'Input Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout__coupon-input' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'coupon_btn_bg', [
			'label'     => __( 'Apply Button Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__button--secondary' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'coupon_btn_color', [
			'label'     => __( 'Apply Button Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__button--secondary' => 'color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'coupon_btn_radius', [
			'label'     => __( 'Apply Button Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout__button--secondary' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'coupon_applied_bg', [
			'label'     => __( 'Applied Coupon Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#F3F7F7',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__coupon-item' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'coupon_applied_color', [
			'label'     => __( 'Applied Coupon Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__coupon-item' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Payment Box ═══════════════
		 * Only the OUTER shell around WooCommerce's native gateway list
		 * (woocommerce_checkout_payment()) is styleable here — each
		 * gateway's own fields (e.g. Stripe's Payment Element) render
		 * inside a secure cross-origin iframe the gateway controls, which
		 * no theme CSS can reach. */
		$this->start_controls_section( 'section_style_payment', [
			'label' => __( 'Payment Box', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'payment_gateway_gap_heading', [
			'label' => __( 'Gateway List', 'charity' ),
			'type'  => Controls_Manager::HEADING,
		] );

		$this->add_control( 'payment_gateway_border_color', [
			'label'     => __( 'Row Divider Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#F1F3F5',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__payment ul.payment_methods li' => 'border-bottom-color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'payment_gateway_row_padding', [
			'label'      => __( 'Row Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '10', 'right' => '0', 'bottom' => '10', 'left' => '0', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-checkout__payment ul.payment_methods li' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'payment_gateway_label_typography',
			'label'    => __( 'Gateway Label Typography', 'charity' ),
			'selector' => '{{WRAPPER}} .charity-checkout__payment ul.payment_methods li label',
		] );

		$this->add_control( 'payment_gateway_label_color', [
			'label'     => __( 'Gateway Label Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__payment ul.payment_methods li label' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'payment_radio_accent_color', [
			'label'     => __( 'Radio Accent Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#064E3B',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__payment ul.payment_methods li input.input-radio' => 'accent-color: {{VALUE}};' ],
		] );

		$this->add_control( 'payment_box_heading', [
			'label'     => __( 'Gateway Box (outer shell only)', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'payment_box_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#F3F7F7',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__payment .payment_box' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'payment_box_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '12', 'right' => '14', 'bottom' => '12', 'left' => '14', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-checkout__payment .payment_box' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'payment_box_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 10 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout__payment .payment_box' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'payment_box_border',
			'label'    => __( 'Border', 'charity' ),
			'selector' => '{{WRAPPER}} .charity-checkout__payment .payment_box',
		] );

		$this->add_responsive_control( 'payment_box_margin_top', [
			'label'     => __( 'Top Spacing', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout__payment .payment_box' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Form Fields ═══════════════ */
		$this->start_controls_section( 'section_style_fields', [
			'label' => __( 'Form Fields', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'field_gap', [
			'label'     => __( 'Gap Between Fields', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 50 ] ],
			'default'   => [ 'size' => 16 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout__fields' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'field_row_gap', [
			'label'     => __( 'Gap Below Each Field Row', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'   => [ 'size' => 4 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout__form .form-row label' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'section_gap', [
			'label'     => __( 'Gap Between Field Sections', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 16 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout__section' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'field_bg', [
			'label'     => __( 'Field Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#F3F7F7',
			'separator' => 'before',
			'selectors' => [
				'{{WRAPPER}} .charity-checkout__form input.input-text' => 'background-color: {{VALUE}};',
				'{{WRAPPER}} .charity-checkout__form textarea'         => 'background-color: {{VALUE}};',
				'{{WRAPPER}} .charity-checkout__form select'           => 'background-color: {{VALUE}};',
				'{{WRAPPER}} .charity-checkout__form .select2-container--default .select2-selection--single' => 'background-color: {{VALUE}};',
			],
		] );

		$this->add_control( 'field_text_color', [
			'label'       => __( 'Field Text Color', 'charity' ),
			'type'        => Controls_Manager::COLOR,
			'default'     => '#112B23',
			'description' => __( 'Color of real typed or pre-filled text — kept darker than the placeholder below so a field WooCommerce has already filled from a saved address never reads as empty.', 'charity' ),
			'selectors'   => [
				'{{WRAPPER}} .charity-checkout__form input.input-text' => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-checkout__form textarea'         => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-checkout__form select'           => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-checkout__form .select2-selection__rendered' => 'color: {{VALUE}};',
			],
		] );

		$this->add_control( 'field_placeholder_color', [
			'label'     => __( 'Field Placeholder Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'selectors' => [
				'{{WRAPPER}} .charity-checkout__form input.input-text::placeholder' => 'color: {{VALUE}}; opacity: 1;',
				'{{WRAPPER}} .charity-checkout__form textarea::placeholder'         => 'color: {{VALUE}}; opacity: 1;',
			],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'field_typography',
			'selector'       => '{{WRAPPER}} .charity-checkout__form input.input-text, {{WRAPPER}} .charity-checkout__form textarea, {{WRAPPER}} .charity-checkout__form select, {{WRAPPER}} .charity-checkout__form .select2-selection__rendered',
			'fields_options' => [
				'typography' => [ 'default' => 'custom' ],
				'font_size'  => [ 'default' => [ 'unit' => 'px', 'size' => 14 ] ],
			],
		] );

		$this->add_responsive_control( 'field_padding', [
			'label'      => __( 'Field Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '15', 'right' => '12', 'bottom' => '15', 'left' => '12', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [
				'{{WRAPPER}} .charity-checkout__form input.input-text' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				'{{WRAPPER}} .charity-checkout__form textarea'         => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				'{{WRAPPER}} .charity-checkout__form select'           => 'padding-top: {{TOP}}{{UNIT}}; padding-bottom: {{BOTTOM}}{{UNIT}}; padding-left: {{LEFT}}{{UNIT}};',
				'{{WRAPPER}} .charity-checkout__form .select2-selection__rendered' => 'padding-left: {{LEFT}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'field_radius', [
			'label'     => __( 'Field Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [
				'{{WRAPPER}} .charity-checkout__form input.input-text' => 'border-radius: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-checkout__form textarea'         => 'border-radius: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-checkout__form select'           => 'border-radius: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-checkout__form .select2-container--default .select2-selection--single' => 'border-radius: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_control( 'field_dropdown_icon_color', [
			'label'     => __( 'Dropdown Arrow Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [
				'{{WRAPPER}} .charity-checkout__form .select2-selection__arrow b' => 'border-top-color: {{VALUE}};',
			],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'field_border',
			'selector' => '{{WRAPPER}} .charity-checkout__form input.input-text, {{WRAPPER}} .charity-checkout__form textarea, {{WRAPPER}} .charity-checkout__form select',
		] );

		$this->add_control( 'field_label_color', [
			'label'     => __( 'Field Label Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__form .form-row label' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'field_label_typography',
			'selector'       => '{{WRAPPER}} .charity-checkout__form .form-row label',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 16 ] ],
				'font_weight' => [ 'default' => '600' ],
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Login Prompt ═══════════════ */
		$this->start_controls_section( 'section_style_login', [
			'label' => __( 'Login Prompt', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'login_message_bg', [
			'label'     => __( 'Message Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#F3F7F7',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__login form.login > p' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'login_message_color', [
			'label'     => __( 'Message Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__login form.login > p' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'login_toggle_color', [
			'label'     => __( '"Click here to login" Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#064E3B',
			'selectors' => [ '{{WRAPPER}} [data-charity-checkout-login-toggle]' => 'color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'login_fields_padding', [
			'label'      => __( 'Fields Card Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '18', 'right' => '18', 'bottom' => '18', 'left' => '18', 'unit' => 'px', 'isLinked' => true ],
			'separator'  => 'before',
			'selectors'  => [ '{{WRAPPER}} .charity-checkout__login-fields' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'login_fields_bg', [
			'label'     => __( 'Fields Card Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__login-fields' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'           => 'login_fields_border',
			'selector'       => '{{WRAPPER}} .charity-checkout__login-fields',
			'fields_options' => [
				'color' => [ 'default' => '#EBEBEB' ],
				'width' => [ 'default' => [ 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1', 'unit' => 'px' ] ],
			],
		] );
		$this->add_responsive_control( 'login_fields_radius', [
			'label'     => __( 'Fields Card Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout__login-fields' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'login_label_color', [
			'label'     => __( 'Field Label Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__login form.login label' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'login_field_bg', [
			'label'     => __( 'Field Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#F3F7F7',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__login form.login input.input-text' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'login_field_text_color', [
			'label'     => __( 'Field Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__login form.login input.input-text' => 'color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'login_field_radius', [
			'label'     => __( 'Field Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout__login form.login input.input-text' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'login_rememberme_gap', [
			'label'     => __( 'Gap Below "Remember Me"', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 5 ],
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__login form.login .woocommerce-form-login__rememberme' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'login_button_bg', [
			'label'     => __( 'Login Button Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#064E3B',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__login form.login .woocommerce-form-login__submit' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'login_button_color', [
			'label'     => __( 'Login Button Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__login form.login .woocommerce-form-login__submit' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'login_transition_duration', [
			'label'       => __( 'Open/Close Transition (ms)', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 800, 'step' => 10 ] ],
			'default'     => [ 'size' => 350 ],
			'separator'   => 'before',
			'description' => __( 'How long the login fields take to slide open/closed.', 'charity' ),
			'selectors'   => [ '{{WRAPPER}} .charity-checkout__login-fields' => 'transition-duration: {{SIZE}}ms;' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Place Order Button ═══════════════ */
		$this->start_controls_section( 'section_style_button', [
			'label' => __( 'Place Order Button', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->start_controls_tabs( 'btn_style_tabs' );

		$this->start_controls_tab( 'btn_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'btn_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#064E3B',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__form #place_order, {{WRAPPER}} .charity-checkout__button--primary' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );

		$this->add_control( 'btn_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__form #place_order, {{WRAPPER}} .charity-checkout__button--primary' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'btn_shadow',
			'selector' => '{{WRAPPER}} .charity-checkout__form #place_order, {{WRAPPER}} .charity-checkout__button--primary',
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'btn_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'btn_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-checkout__form #place_order:hover, {{WRAPPER}} .charity-checkout__button--primary:hover' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );

		$this->add_control( 'btn_color_hover', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-checkout__form #place_order:hover, {{WRAPPER}} .charity-checkout__button--primary:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'btn_shadow_hover',
			'selector' => '{{WRAPPER}} .charity-checkout__form #place_order:hover, {{WRAPPER}} .charity-checkout__button--primary:hover',
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control( 'btn_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 999 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout__form #place_order, {{WRAPPER}} .charity-checkout__button--primary' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'btn_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '4', 'right' => '4', 'bottom' => '4', 'left' => '22', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-checkout__form #place_order, {{WRAPPER}} .charity-checkout__button--primary' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'btn_gap', [
			'label'     => __( 'Gap Between Text and Icon', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 12 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout__form #place_order, {{WRAPPER}} .charity-checkout__button--primary' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'btn_typography',
			'selector'       => '{{WRAPPER}} .charity-checkout__form #place_order, {{WRAPPER}} .charity-checkout__button--primary',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 18 ] ],
				'font_weight' => [ 'default' => '600' ],
			],
		] );

		$this->start_controls_tabs( 'btn_icon_style_tabs', [ 'separator' => 'before' ] );

		$this->start_controls_tab( 'btn_icon_tab_normal', [ 'label' => __( 'Icon Normal', 'charity' ) ] );

		$this->add_control( 'btn_icon_bg', [
			'label'     => __( 'Icon Circle Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__place-order-icon' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'btn_icon_color', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-checkout__place-order-icon' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'btn_icon_tab_hover', [ 'label' => __( 'Icon Hover', 'charity' ) ] );

		$this->add_control( 'btn_icon_bg_hover', [
			'label'     => __( 'Icon Circle Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-checkout__form #place_order:hover .charity-checkout__place-order-icon, {{WRAPPER}} .charity-checkout__button--primary:hover .charity-checkout__place-order-icon' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'btn_icon_color_hover', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-checkout__form #place_order:hover .charity-checkout__place-order-icon, {{WRAPPER}} .charity-checkout__button--primary:hover .charity-checkout__place-order-icon' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'btn_icon_rotate_hover', [
			'label'     => __( 'Icon Rotate (deg)', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'deg' => [ 'min' => -180, 'max' => 180 ] ],
			'default'   => [ 'unit' => 'deg', 'size' => 45 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout__form #place_order:hover .charity-checkout__place-order-icon, {{WRAPPER}} .charity-checkout__button--primary:hover .charity-checkout__place-order-icon' => 'transform: rotate({{SIZE}}{{UNIT}});' ],
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control( 'btn_icon_circle_size', [
			'label'     => __( 'Icon Circle Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 20, 'max' => 70 ] ],
			'default'   => [ 'size' => 40 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout__place-order-icon' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'btn_icon_size', [
			'label'     => __( 'Icon Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 8, 'max' => 30 ] ],
			'default'   => [ 'size' => 14 ],
			'selectors' => [ '{{WRAPPER}} .charity-checkout__place-order-icon-svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	protected function render() {
		if ( ! function_exists( 'WC' ) || ! class_exists( 'WooCommerce' ) || ! function_exists( 'charity_checkout_render' ) ) {
			return;
		}

		$is_editor = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode();

		if ( ! is_checkout() && ! $is_editor ) {
			return;
		}

		charity_checkout_render( $this->get_settings_for_display(), $is_editor );
	}
}
