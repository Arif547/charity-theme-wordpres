<?php
/**
 * Elementor Widget: Donation Amount Selector
 *
 * A row of quick-pick amount tiles (+ an optional custom-amount field).
 * Selecting an amount and clicking "Continue" adds the real WooCommerce
 * "Donation" product to the cart at that price (inc/donations.php —
 * charity_donation_get_product_id() / the woocommerce_before_calculate_
 * totals price override) and goes straight to checkout — one-time
 * payment only; recurring/monthly would need WooCommerce Subscriptions.
 * Optionally linked to a specific Campaign, which credits that
 * campaign's raised total once the order completes.
 *
 * Falls back to a plain configurable URL (old behavior) if WooCommerce
 * or the donation product isn't available.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;

class Charity_Widget_Donation_Amount extends Widget_Base {

	public function get_name()       { return 'charity_donation_amount'; }
	public function get_title()      { return __( 'Donation Amount Selector', 'charity' ); }
	public function get_icon()       { return 'eicon-price-table'; }
	public function get_categories() { return [ 'charity-fundraising' ]; }
	public function get_keywords()   { return [ 'donation', 'amount', 'tiers', 'pricing', 'recurring', 'charity' ]; }

	public function get_style_depends()  { return [ 'charity-donation-amount' ]; }
	public function get_script_depends() { return [ 'charity-donation-amount' ]; }

	private function campaign_options() {
		$options = [ '' => __( '— None (general donation) —', 'charity' ) ];
		$posts   = get_posts( [
			'post_type'      => 'charity_campaign',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		] );
		foreach ( $posts as $post ) {
			$options[ $post->ID ] = $post->post_title;
		}
		return $options;
	}

	protected function register_controls() {

		/* ═══════════════ CONTENT ═══════════════ */
		$this->start_controls_section( 'section_content', [
			'label' => __( 'Amounts', 'charity' ),
		] );

		$repeater = new Repeater();

		$repeater->add_control( 'label', [
			'label'   => __( 'Label', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => '$25',
		] );

		$repeater->add_control( 'value', [
			'label'   => __( 'Amount', 'charity' ),
			'type'    => Controls_Manager::NUMBER,
			'default' => 25,
			'min'     => 1,
		] );

		$this->add_control( 'amounts', [
			'label'       => __( 'Amount Tiles', 'charity' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'title_field' => '{{{ label }}}',
			'default'     => [
				[ 'label' => '$25', 'value' => 25 ],
				[ 'label' => '$50', 'value' => 50 ],
				[ 'label' => '$100', 'value' => 100 ],
				[ 'label' => '$250', 'value' => 250 ],
			],
		] );

		$this->add_control( 'show_custom', [
			'label'   => __( 'Show "Custom Amount" Tile', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'campaign_id', [
			'label'       => __( 'Link to Campaign', 'charity' ),
			'type'        => Controls_Manager::SELECT2,
			'options'     => $this->campaign_options(),
			'separator'   => 'before',
			'description' => __( 'Optional — when set, this campaign\'s raised total/donor count updates automatically once the donation is paid.', 'charity' ),
		] );

		$this->add_control( 'donate_url', [
			'label'       => __( 'Fallback URL (if WooCommerce is unavailable)', 'charity' ),
			'type'        => Controls_Manager::URL,
			'placeholder' => 'https://…',
			'default'     => [ 'url' => get_theme_mod( 'charity_donate_url', '' ) ],
			'description' => __( 'Only used if WooCommerce/the Donation product isn\'t set up. Amount is appended as ?amount=. Defaults to Customizer → Fundraising → Donate Button URL.', 'charity' ),
		] );

		$this->add_control( 'button_text', [
			'label'   => __( 'Button Text', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => get_theme_mod( 'charity_donate_text', __( 'Donate Now', 'charity' ) ),
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Tiles ═══════════════ */
		$this->start_controls_section( 'section_tiles_style', [
			'label' => __( 'Tiles', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'tiles_columns', [
			'label'   => __( 'Columns', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'default' => '3',
			'options' => [ '2' => '2', '3' => '3', '4' => '4', '5' => '5' ],
			'selectors' => [
				'{{WRAPPER}} .charity-da__tiles' => 'grid-template-columns: repeat({{VALUE}}, 1fr);',
			],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'tile_typography',
			'selector' => '{{WRAPPER}} .charity-da__tile',
		] );

		$this->start_controls_tabs( 'tile_tabs' );

		$this->start_controls_tab( 'tile_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'tile_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#f5f4f0',
			'selectors' => [ '{{WRAPPER}} .charity-da__tile' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'tile_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d1d1f',
			'selectors' => [ '{{WRAPPER}} .charity-da__tile' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'tile_tab_active', [ 'label' => __( 'Selected', 'charity' ) ] );

		$this->add_control( 'tile_bg_active', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#2a6b56',
			'selectors' => [ '{{WRAPPER}} .charity-da__tile.is-active' => 'background: {{VALUE}}; border-color: {{VALUE}};' ],
		] );

		$this->add_control( 'tile_color_active', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-da__tile.is-active' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control( 'tile_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 10, 'unit' => 'px' ],
			'selectors' => [ '{{WRAPPER}} .charity-da__tile' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Button ═══════════════ */
		$this->start_controls_section( 'section_button_style', [
			'label' => __( 'Continue Button', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'btn_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => get_theme_mod( 'charity_donate_bg', '#e8722c' ),
			'selectors' => [ '{{WRAPPER}} .charity-da__submit' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'btn_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => get_theme_mod( 'charity_donate_color', '#ffffff' ),
			'selectors' => [ '{{WRAPPER}} .charity-da__submit' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$product_id = function_exists( 'charity_donation_get_product_id' ) ? charity_donation_get_product_id() : 0;

		if ( $product_id ) {
			$mode       = 'woocommerce';
			$base_url   = home_url( '/' );
		} else {
			$mode       = 'url';
			$base_url   = ! empty( $s['donate_url']['url'] ) ? $s['donate_url']['url'] : get_theme_mod( 'charity_donate_url', '' );
			$base_url   = $base_url ? $base_url : '#';
		}
		?>
		<div class="charity-da" data-mode="<?php echo esc_attr( $mode ); ?>" data-base-url="<?php echo esc_url( $base_url ); ?>" data-product-id="<?php echo esc_attr( $product_id ); ?>" data-campaign-id="<?php echo esc_attr( $s['campaign_id'] ); ?>">

			<div class="charity-da__tiles">
				<?php foreach ( $s['amounts'] as $tile ) : ?>
					<button type="button" class="charity-da__tile" data-amount="<?php echo esc_attr( $tile['value'] ); ?>"><?php echo esc_html( $tile['label'] ); ?></button>
				<?php endforeach; ?>

				<?php if ( 'yes' === $s['show_custom'] ) : ?>
					<button type="button" class="charity-da__tile charity-da__tile--custom" data-amount="custom"><?php esc_html_e( 'Custom', 'charity' ); ?></button>
				<?php endif; ?>
			</div>

			<?php if ( 'yes' === $s['show_custom'] ) : ?>
				<div class="charity-da__custom-wrap" hidden>
					<label class="screen-reader-text" for="charity-da-custom-<?php echo esc_attr( $this->get_id() ); ?>"><?php esc_html_e( 'Custom amount', 'charity' ); ?></label>
					<input type="number" min="1" step="1" class="charity-da__custom-input" id="charity-da-custom-<?php echo esc_attr( $this->get_id() ); ?>" placeholder="<?php esc_attr_e( 'Enter amount', 'charity' ); ?>">
				</div>
			<?php endif; ?>

			<a class="charity-da__submit" href="<?php echo esc_url( $base_url ); ?>"><?php echo esc_html( $s['button_text'] ); ?></a>
		</div>
		<?php
	}
}
