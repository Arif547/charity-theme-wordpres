<?php
/**
 * Elementor Widget: Event Card
 *
 * Renders one event — pick a specific one, or leave it on "Current Event"
 * to auto-show whichever charity_event post the page actually is (for
 * building a custom single-event layout). Shares its markup with the
 * archive template and the Events List widget via charity_event_card_html()
 * (inc/events.php), and every part of that markup — image, date badge,
 * title, meta row, register button — has its own Style-tab controls here.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

class Charity_Widget_Event_Card extends Widget_Base {

	public function get_name()       { return 'charity_event_card'; }
	public function get_title()      { return __( 'Event Card', 'charity' ); }
	public function get_icon()       { return 'eicon-post'; }
	public function get_categories() { return [ 'charity-events' ]; }
	public function get_keywords()   { return [ 'event', 'calendar', 'register', 'charity' ]; }

	public function get_style_depends() { return [ 'charity-events' ]; }

	private function event_options() {
		$options = [ 'current' => __( 'Current Event (dynamic)', 'charity' ) ];
		$posts   = get_posts( [
			'post_type'      => 'charity_event',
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
			'label' => __( 'Content', 'charity' ),
		] );

		$this->add_control( 'event_id', [
			'label'       => __( 'Event', 'charity' ),
			'type'        => Controls_Manager::SELECT2,
			'options'     => $this->event_options(),
			'default'     => 'current',
			'description' => __( '"Current Event" reads whichever event post the page is — use that when this widget is placed on a single Event template.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Card ═══════════════ */
		$this->start_controls_section( 'section_card_style', [
			'label' => __( 'Card', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'card_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-event-card' => 'background: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'card_border',
			'selector' => '{{WRAPPER}} .charity-event-card',
		] );

		$this->add_control( 'card_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 14, 'unit' => 'px' ],
			'selectors' => [ '{{WRAPPER}} .charity-event-card' => 'border-radius: {{SIZE}}{{UNIT}}; overflow: hidden;' ],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'card_shadow',
			'selector' => '{{WRAPPER}} .charity-event-card',
		] );

		$this->add_responsive_control( 'body_padding', [
			'label'      => __( 'Body Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%', 'custom' ],
			'default'    => [ 'top' => '18', 'right' => '20', 'bottom' => '22', 'left' => '20', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-event-card__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Date Badge ═══════════════ */
		$this->start_controls_section( 'section_badge_style', [
			'label' => __( 'Date Badge', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'badge_show', [
			'label'   => __( 'Show', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
			'selectors_dictionary' => [ 'yes' => 'flex', 'no' => 'none' ],
			'selectors' => [ '{{WRAPPER}} .charity-event-card__date-badge' => 'display: {{VALUE}};' ],
		] );

		$this->add_control( 'badge_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-event-card__date-badge' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'badge_day_color', [
			'label'     => __( 'Day Number Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d1d1f',
			'selectors' => [ '{{WRAPPER}} .charity-event-card__date-day' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'badge_month_color', [
			'label'     => __( 'Month Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#e8722c',
			'selectors' => [ '{{WRAPPER}} .charity-event-card__date-month' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Title ═══════════════ */
		$this->start_controls_section( 'section_title_style', [
			'label' => __( 'Title', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'title_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d1d1f',
			'selectors' => [ '{{WRAPPER}} .charity-event-card__title a' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'title_color_hover', [
			'label'     => __( 'Hover Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-event-card__title a:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'title_typography',
			'selector' => '{{WRAPPER}} .charity-event-card__title',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Meta (date/time/location) ═══════════════ */
		$this->start_controls_section( 'section_meta_style', [
			'label' => __( 'Meta (Date / Time / Location)', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'meta_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#6e6e73',
			'selectors' => [ '{{WRAPPER}} .charity-event-card__meta-item' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'meta_icon_color', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#2a6b56',
			'selectors' => [ '{{WRAPPER}} .charity-event-card__meta-icon' => 'color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'meta_icon_size', [
			'label'      => __( 'Icon Size', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 30 ] ],
			'default'    => [ 'size' => 15, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-event-card__meta-icon' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'meta_typography',
			'selector' => '{{WRAPPER}} .charity-event-card__meta-item',
		] );

		$this->add_responsive_control( 'meta_gap', [
			'label'      => __( 'Gap Between Lines', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 24 ] ],
			'default'    => [ 'size' => 6, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-event-card__meta' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Register Button ═══════════════ */
		$this->start_controls_section( 'section_button_style', [
			'label' => __( 'Register Button', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab( 'button_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'button_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => get_theme_mod( 'charity_donate_bg', '#e8722c' ),
			'selectors' => [ '{{WRAPPER}} .charity-event-card__cta' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'button_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => get_theme_mod( 'charity_donate_color', '#ffffff' ),
			'selectors' => [ '{{WRAPPER}} .charity-event-card__cta' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'button_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'button_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-event-card__cta:hover' => 'background: {{VALUE}}; filter:none;' ],
		] );

		$this->add_control( 'button_color_hover', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-event-card__cta:hover' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'button_typography',
			'selector' => '{{WRAPPER}} .charity-event-card__cta',
		] );

		$this->add_responsive_control( 'button_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%', 'custom' ],
			'default'    => [ 'top' => '11', 'right' => '20', 'bottom' => '11', 'left' => '20', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-event-card__cta' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_control( 'button_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 999, 'unit' => 'px' ],
			'selectors' => [ '{{WRAPPER}} .charity-event-card__cta' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$event_id = ( 'current' === $s['event_id'] || empty( $s['event_id'] ) )
			? get_the_ID()
			: (int) $s['event_id'];

		if ( ! $event_id || 'charity_event' !== get_post_type( $event_id ) ) {
			if ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'Select an event, or place this widget on a single Event page.', 'charity' ) . '</p>';
			}
			return;
		}

		echo charity_event_card_html( $event_id ); // phpcs:ignore WordPress.Security.EscapeOutput -- already escaped field-by-field inside charity_event_card_html().
	}
}
