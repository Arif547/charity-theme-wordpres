<?php
/**
 * Elementor Widget: Cart
 *
 * A thin Elementor wrapper — every row, quantity input, coupon field, and
 * total belongs to inc/cart-render.php, which builds the cart out of
 * WooCommerce's own native form contract, template functions, and filters.
 * This file only supplies the controls (layout + text + full style depth)
 * and hands them to the renderer. Only renders on the real WooCommerce
 * Cart page.
 *
 * Style defaults here are deliberately plain (neutral greys, inherited
 * font) — dropped on a blank page with nothing set, this should look like
 * a default block, with every bit of visual identity coming from the
 * controls rather than from the stylesheet.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

class Charity_Widget_Cart extends Widget_Base {

	public function get_name()       { return 'charity_cart'; }
	public function get_title()      { return __( 'Cart', 'charity' ); }
	public function get_icon()       { return 'eicon-cart-medium'; }
	public function get_categories() { return [ 'charity-checkout' ]; }
	public function get_keywords()   { return [ 'cart', 'basket', 'shop', 'woocommerce', 'charity' ]; }

	public function get_style_depends()  { return [ 'charity-cart' ]; }
	public function get_script_depends() { return [ 'charity-cart' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT: Layout ═══════════════ */
		$this->start_controls_section( 'section_layout', [
			'label' => __( 'Layout', 'charity' ),
		] );

		$this->add_control( 'layout', [
			'label'       => __( 'Layout', 'charity' ),
			'type'        => Controls_Manager::SELECT,
			'options'     => [
				'right'  => __( 'Totals on Right', 'charity' ),
				'left'   => __( 'Totals on Left', 'charity' ),
				'bottom' => __( 'Totals Below (stacked)', 'charity' ),
			],
			'default'     => 'right',
			'description' => __( 'Where the totals card sits relative to the cart table. Every color/spacing/size below stays editable regardless of layout.', 'charity' ),
		] );

		$this->add_control( 'remove_position', [
			'label'   => __( '"Remove" Column Position', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'end'   => __( 'End of the row', 'charity' ),
				'start' => __( 'Start of the row', 'charity' ),
			],
			'default' => 'end',
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Cart Table ═══════════════ */
		$this->start_controls_section( 'section_table', [
			'label' => __( 'Cart Table', 'charity' ),
		] );

		$this->add_control( 'items_title', [
			'label'       => __( 'Cart Card Title', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => __( 'Cart', 'charity' ),
			'description' => __( 'Leave blank to hide the title.', 'charity' ),
		] );

		$this->add_control( 'show_thumbnail', [
			'label'   => __( 'Show Product Image', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'show_column_labels', [
			'label'       => __( 'Show Column Headings', 'charity' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => __( 'When off, the headings stay in the markup for screen readers but are hidden visually.', 'charity' ),
		] );

		$this->add_control( 'label_product', [
			'label'   => __( '"Product" Column Label', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Product', 'charity' ),
		] );

		$this->add_control( 'label_price', [
			'label'   => __( '"Price" Column Label', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Price', 'charity' ),
		] );

		$this->add_control( 'label_quantity', [
			'label'   => __( '"Quantity" Column Label', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Quantity', 'charity' ),
		] );

		$this->add_control( 'label_subtotal', [
			'label'   => __( '"Subtotal" Column Label', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Subtotal', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Actions ═══════════════ */
		$this->start_controls_section( 'section_actions', [
			'label' => __( 'Coupon & Update', 'charity' ),
		] );

		$this->add_control( 'show_coupon', [
			'label'       => __( 'Show Coupon Field', 'charity' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => __( 'Hidden automatically when coupons are turned off in WooCommerce → Settings → General.', 'charity' ),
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
			'default'   => __( 'Apply coupon', 'charity' ),
			'condition' => [ 'show_coupon' => 'yes' ],
		] );

		$this->add_control( 'update_button_text', [
			'label'   => __( '"Update Cart" Button Text', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Update cart', 'charity' ),
		] );

		$this->add_control( 'auto_update', [
			'label'       => __( 'Update Cart Automatically', 'charity' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => __( 'Submits the cart as soon as a quantity changes, so the visitor never has to press "Update cart". The button stays in the markup as the no-JavaScript fallback.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Totals ═══════════════ */
		$this->start_controls_section( 'section_totals', [
			'label' => __( 'Totals', 'charity' ),
		] );

		$this->add_control( 'totals_title', [
			'label'       => __( 'Totals Card Title', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => __( 'Cart Totals', 'charity' ),
			'description' => __( 'Leave blank to hide the title.', 'charity' ),
		] );

		$this->add_control( 'subtotal_label', [
			'label'   => __( '"Subtotal" Label', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Subtotal', 'charity' ),
		] );

		$this->add_control( 'total_label', [
			'label'   => __( '"Total" Label', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Total', 'charity' ),
		] );

		$this->add_control( 'checkout_button_text', [
			'label'   => __( 'Checkout Button Text', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Proceed to Checkout', 'charity' ),
		] );

		$this->add_control( 'continue_button_text', [
			'label'       => __( '"Continue Shopping" Button Text', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => '',
			'description' => __( 'Leave blank to hide this second button.', 'charity' ),
		] );

		$this->add_control( 'continue_button_link', [
			'label'       => __( '"Continue Shopping" Link', 'charity' ),
			'type'        => Controls_Manager::URL,
			'placeholder' => __( 'https://your-site.com/shop/', 'charity' ),
			'description' => __( 'Leave blank to fall back to the Shop page URL.', 'charity' ),
			'condition'   => [ 'continue_button_text!' => '' ],
		] );

		$this->add_control( 'show_cross_sells', [
			'label'       => __( 'Show Cross-Sells', 'charity' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'no',
			'separator'   => 'before',
			'description' => __( 'WooCommerce\'s own "You may be interested in…" block, built from the cross-sell products set on each product.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Empty Cart ═══════════════ */
		$this->start_controls_section( 'section_empty', [
			'label'       => __( 'Empty Cart', 'charity' ),
			'description' => __( 'Shown in place of the table and totals when the visitor\'s cart has nothing in it.', 'charity' ),
		] );

		$this->add_control( 'empty_heading', [
			'label'   => __( 'Heading', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Your cart is empty', 'charity' ),
		] );

		$this->add_control( 'empty_description', [
			'label'   => __( 'Description', 'charity' ),
			'type'    => Controls_Manager::TEXTAREA,
			'default' => __( 'Looks like you haven\'t added anything yet.', 'charity' ),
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
			'description' => __( 'Point this at whichever page actually lists your products. Leave blank to fall back to the Shop page URL.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Layout ═══════════════ */
		$this->start_controls_section( 'section_style_layout', [
			'label' => __( 'Layout', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'summary_width', [
			'label'      => __( 'Totals Column Width', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 240, 'max' => 560 ], '%' => [ 'min' => 20, 'max' => 60 ] ],
			'default'    => [ 'unit' => 'px', 'size' => 360 ],
			'selectors'  => [ '{{WRAPPER}} .charity-cart:not([data-layout="bottom"]) .charity-cart__summary' => 'width: {{SIZE}}{{UNIT}}; flex: 0 0 {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'column_gap', [
			'label'     => __( 'Gap Between Columns', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'   => [ 'size' => 24 ],
			'selectors' => [ '{{WRAPPER}} .charity-cart' => 'gap: {{SIZE}}{{UNIT}};' ],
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
			'selectors' => [ '{{WRAPPER}} .charity-cart-card' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'           => 'card_border',
			'selector'       => '{{WRAPPER}} .charity-cart-card',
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
			'selectors' => [ '{{WRAPPER}} .charity-cart-card' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'card_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%' ],
			'default'    => [ 'top' => '24', 'right' => '24', 'bottom' => '24', 'left' => '24', 'unit' => 'px', 'isLinked' => true ],
			'selectors'  => [ '{{WRAPPER}} .charity-cart-card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'card_shadow',
			'selector' => '{{WRAPPER}} .charity-cart-card',
		] );

		$this->add_control( 'card_title_heading', [
			'label'     => __( 'Card Title', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'card_title_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-cart-card__title' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'card_title_typography',
			'selector' => '{{WRAPPER}} .charity-cart-card__title',
		] );

		$this->add_control( 'card_divider_color', [
			'label'     => __( 'Divider Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#E5E7EB',
			'selectors' => [ '{{WRAPPER}} .charity-cart-card__divider' => 'background-color: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Table Head ═══════════════ */
		$this->start_controls_section( 'section_style_thead', [
			'label'     => __( 'Column Headings', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_column_labels' => 'yes' ],
		] );

		$this->add_control( 'thead_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#6B7280',
			'selectors' => [ '{{WRAPPER}} .charity-cart__table thead th' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'thead_typography',
			'selector' => '{{WRAPPER}} .charity-cart__table thead th',
		] );

		$this->add_control( 'thead_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '',
			'selectors' => [ '{{WRAPPER}} .charity-cart__table thead th' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'thead_border_color', [
			'label'     => __( 'Bottom Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#E5E7EB',
			'selectors' => [ '{{WRAPPER}} .charity-cart__table thead th' => 'border-bottom-color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'thead_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '0', 'right' => '8', 'bottom' => '12', 'left' => '8', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-cart__table thead th' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Cart Rows ═══════════════ */
		$this->start_controls_section( 'section_style_rows', [
			'label' => __( 'Cart Rows', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'row_padding', [
			'label'      => __( 'Cell Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '16', 'right' => '8', 'bottom' => '16', 'left' => '8', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-cart__table tbody td' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_control( 'row_border_color', [
			'label'     => __( 'Row Divider Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#F3F4F6',
			'selectors' => [ '{{WRAPPER}} .charity-cart__table tbody td' => 'border-bottom-color: {{VALUE}};' ],
		] );

		$this->add_control( 'product_name_heading', [
			'label'     => __( 'Product Name', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'product_name_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [
				'{{WRAPPER}} .charity-cart__name'   => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-cart__name a' => 'color: {{VALUE}};',
			],
		] );

		$this->add_control( 'product_name_hover_color', [
			'label'     => __( 'Hover Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-cart__name a:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'product_name_typography',
			'selector' => '{{WRAPPER}} .charity-cart__name, {{WRAPPER}} .charity-cart__name a',
		] );

		$this->add_control( 'product_meta_color', [
			'label'       => __( 'Variation / Meta Color', 'charity' ),
			'type'        => Controls_Manager::COLOR,
			'default'     => '#6B7280',
			'description' => __( 'Variation and add-on details WooCommerce prints under the product name.', 'charity' ),
			'selectors'   => [ '{{WRAPPER}} .charity-cart__col--product .variation' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'price_heading', [
			'label'     => __( 'Price & Subtotal', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'price_color', [
			'label'     => __( 'Price Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#374151',
			'selectors' => [ '{{WRAPPER}} .charity-cart__col--price' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'subtotal_color', [
			'label'     => __( 'Subtotal Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-cart__col--subtotal' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'price_typography',
			'selector' => '{{WRAPPER}} .charity-cart__col--price, {{WRAPPER}} .charity-cart__col--subtotal',
		] );

		$this->add_control( 'thumb_heading', [
			'label'     => __( 'Product Image', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
			'condition' => [ 'show_thumbnail' => 'yes' ],
		] );

		$this->add_responsive_control( 'thumb_size', [
			'label'     => __( 'Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 32, 'max' => 200 ] ],
			'default'   => [ 'size' => 72 ],
			'selectors' => [
				'{{WRAPPER}} .charity-cart__col--thumb img'                 => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-cart__thumb-placeholder'              => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
			],
			'condition' => [ 'show_thumbnail' => 'yes' ],
		] );

		$this->add_responsive_control( 'thumb_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'   => [ 'size' => 6 ],
			'selectors' => [
				'{{WRAPPER}} .charity-cart__col--thumb img'    => 'border-radius: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-cart__thumb-placeholder' => 'border-radius: {{SIZE}}{{UNIT}};',
			],
			'condition' => [ 'show_thumbnail' => 'yes' ],
		] );

		$this->add_control( 'remove_heading', [
			'label'     => __( '"Remove" Button', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'remove_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#9CA3AF',
			'selectors' => [ '{{WRAPPER}} .charity-cart__remove' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'remove_hover_color', [
			'label'     => __( 'Hover Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-cart__remove:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'remove_size', [
			'label'     => __( 'Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 12, 'max' => 40 ] ],
			'default'   => [ 'size' => 22 ],
			'selectors' => [ '{{WRAPPER}} .charity-cart__remove' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Quantity ═══════════════ */
		$this->start_controls_section( 'section_style_qty', [
			'label' => __( 'Quantity Input', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'qty_width', [
			'label'     => __( 'Width', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 48, 'max' => 200 ] ],
			'default'   => [ 'size' => 84 ],
			'selectors' => [ '{{WRAPPER}} .charity-cart__col--qty .quantity .qty' => 'width: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'qty_height', [
			'label'     => __( 'Height', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 28, 'max' => 72 ] ],
			'default'   => [ 'size' => 40 ],
			'selectors' => [ '{{WRAPPER}} .charity-cart__col--qty .quantity .qty' => 'height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'qty_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-cart__col--qty .quantity .qty' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'qty_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-cart__col--qty .quantity .qty' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'           => 'qty_border',
			'selector'       => '{{WRAPPER}} .charity-cart__col--qty .quantity .qty',
			'fields_options' => [
				'border' => [ 'default' => 'solid' ],
				'color'  => [ 'default' => '#D1D5DB' ],
				'width'  => [ 'default' => [ 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1', 'unit' => 'px' ] ],
			],
		] );

		$this->add_responsive_control( 'qty_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 6 ],
			'selectors' => [ '{{WRAPPER}} .charity-cart__col--qty .quantity .qty' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Coupon ═══════════════ */
		$this->start_controls_section( 'section_style_coupon', [
			'label'     => __( 'Coupon Field', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_coupon' => 'yes' ],
		] );

		$this->add_responsive_control( 'coupon_width', [
			'label'      => __( 'Input Width', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%' ],
			'range'      => [ 'px' => [ 'min' => 100, 'max' => 400 ], '%' => [ 'min' => 20, 'max' => 100 ] ],
			'default'    => [ 'unit' => 'px', 'size' => 200 ],
			'selectors'  => [ '{{WRAPPER}} .charity-cart__coupon-input' => 'width: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'coupon_bg', [
			'label'     => __( 'Input Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-cart__coupon-input' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'coupon_color', [
			'label'     => __( 'Input Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-cart__coupon-input' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'coupon_placeholder_color', [
			'label'     => __( 'Placeholder Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#9CA3AF',
			'selectors' => [ '{{WRAPPER}} .charity-cart__coupon-input::placeholder' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'           => 'coupon_border',
			'selector'       => '{{WRAPPER}} .charity-cart__coupon-input',
			'fields_options' => [
				'border' => [ 'default' => 'solid' ],
				'color'  => [ 'default' => '#D1D5DB' ],
				'width'  => [ 'default' => [ 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1', 'unit' => 'px' ] ],
			],
		] );

		$this->add_responsive_control( 'coupon_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 6 ],
			'selectors' => [ '{{WRAPPER}} .charity-cart__coupon-input' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Buttons ═══════════════ */
		$this->start_controls_section( 'section_style_buttons', [
			'label' => __( 'Buttons', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'button_typography',
			'selector' => '{{WRAPPER}} .charity-cart__button',
		] );

		$this->add_responsive_control( 'button_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '12', 'right' => '20', 'bottom' => '12', 'left' => '20', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-cart__button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'button_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 6 ],
			'selectors' => [ '{{WRAPPER}} .charity-cart__button' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		/* — Primary (Checkout / Empty-cart) — */
		$this->add_control( 'primary_button_heading', [
			'label'     => __( 'Primary Button', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->start_controls_tabs( 'tabs_primary_button' );

		$this->start_controls_tab( 'tab_primary_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'primary_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-cart__button--primary' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'primary_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-cart__button--primary' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'primary_border_color', [
			'label'     => __( 'Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-cart__button--primary' => 'border-color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_primary_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'primary_color_hover', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-cart__button--primary:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'primary_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#374151',
			'selectors' => [ '{{WRAPPER}} .charity-cart__button--primary:hover' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'primary_border_color_hover', [
			'label'     => __( 'Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-cart__button--primary:hover' => 'border-color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();
		$this->end_controls_tabs();

		/* — Secondary (Coupon / Update cart) — */
		$this->add_control( 'secondary_button_heading', [
			'label'     => __( 'Secondary Buttons', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->start_controls_tabs( 'tabs_secondary_button' );

		$this->start_controls_tab( 'tab_secondary_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'secondary_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-cart__button--secondary' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'secondary_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#F3F4F6',
			'selectors' => [ '{{WRAPPER}} .charity-cart__button--secondary' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'secondary_border_color', [
			'label'     => __( 'Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#D1D5DB',
			'selectors' => [ '{{WRAPPER}} .charity-cart__button--secondary' => 'border-color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_secondary_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'secondary_color_hover', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-cart__button--secondary:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'secondary_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#E5E7EB',
			'selectors' => [ '{{WRAPPER}} .charity-cart__button--secondary:hover' => 'background-color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();
		$this->end_controls_tabs();

		/* — Ghost ("Continue Shopping") — */
		$this->add_control( 'ghost_button_heading', [
			'label'     => __( '"Continue Shopping" Button', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
			'condition' => [ 'continue_button_text!' => '' ],
		] );

		$this->add_control( 'ghost_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#374151',
			'selectors' => [ '{{WRAPPER}} .charity-cart__button--ghost' => 'color: {{VALUE}};' ],
			'condition' => [ 'continue_button_text!' => '' ],
		] );

		$this->add_control( 'ghost_color_hover', [
			'label'     => __( 'Hover Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-cart__button--ghost:hover' => 'color: {{VALUE}};' ],
			'condition' => [ 'continue_button_text!' => '' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Totals ═══════════════ */
		$this->start_controls_section( 'section_style_totals', [
			'label' => __( 'Totals', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'totals_label_color', [
			'label'     => __( 'Label Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#6B7280',
			'selectors' => [ '{{WRAPPER}} .charity-cart__total-label' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'totals_label_typography',
			'selector' => '{{WRAPPER}} .charity-cart__total-label',
		] );

		$this->add_control( 'totals_value_color', [
			'label'     => __( 'Value Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-cart__total-value' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'totals_value_typography',
			'selector' => '{{WRAPPER}} .charity-cart__total-value',
		] );

		$this->add_control( 'grand_total_heading', [
			'label'     => __( 'Grand Total Row', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'grand_total_label_color', [
			'label'     => __( 'Label Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-cart__total-row--total .charity-cart__total-label' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'grand_total_value_color', [
			'label'     => __( 'Value Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-cart__total-row--total .charity-cart__total-value' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'grand_total_typography',
			'selector' => '{{WRAPPER}} .charity-cart__total-row--total .charity-cart__total-label, {{WRAPPER}} .charity-cart__total-row--total .charity-cart__total-value',
		] );

		$this->add_responsive_control( 'totals_row_padding', [
			'label'      => __( 'Row Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '10', 'right' => '0', 'bottom' => '10', 'left' => '0', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-cart__totals th, {{WRAPPER}} .charity-cart__totals td' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Empty Cart ═══════════════ */
		$this->start_controls_section( 'section_style_empty', [
			'label' => __( 'Empty Cart', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'empty_align', [
			'label'     => __( 'Alignment', 'charity' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'left'   => [ 'title' => __( 'Left', 'charity' ),   'icon' => 'eicon-text-align-left' ],
				'center' => [ 'title' => __( 'Center', 'charity' ), 'icon' => 'eicon-text-align-center' ],
				'right'  => [ 'title' => __( 'Right', 'charity' ),  'icon' => 'eicon-text-align-right' ],
			],
			'default'   => 'center',
			'selectors' => [ '{{WRAPPER}} .charity-cart__empty-card' => 'text-align: {{VALUE}};' ],
		] );

		$this->add_control( 'empty_heading_color', [
			'label'     => __( 'Heading Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => [ '{{WRAPPER}} .charity-cart__empty-card .charity-cart-card__title' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'empty_heading_typography',
			'selector' => '{{WRAPPER}} .charity-cart__empty-card .charity-cart-card__title',
		] );

		$this->add_control( 'empty_desc_color', [
			'label'     => __( 'Description Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#6B7280',
			'selectors' => [ '{{WRAPPER}} .charity-cart__empty-desc' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'empty_desc_typography',
			'selector' => '{{WRAPPER}} .charity-cart__empty-desc',
		] );

		$this->end_controls_section();
	}

	protected function render() {
		if ( ! function_exists( 'WC' ) || ! class_exists( 'WooCommerce' ) || ! function_exists( 'charity_cart_render' ) ) {
			return;
		}

		$is_editor = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode();

		if ( ! is_cart() && ! $is_editor ) {
			return;
		}

		charity_cart_render( $this->get_settings_for_display(), $is_editor );
	}
}
