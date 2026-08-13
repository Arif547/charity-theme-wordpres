<?php
/**
 * Elementor Widget: Icon Badge (pill)
 *
 * A small icon + text pill/tag — "Our Team" style badge. The border can be
 * a plain solid color OR a true CSS gradient, using the classic two-layer
 * trick: an outer wrapper painted with the border color/gradient, whose
 * padding IS the border thickness, wrapping an inner layer with its own
 * solid/gradient fill. No extra markup needed beyond that.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Box_Shadow;

class Charity_Widget_Badge extends Widget_Base {

	public function get_name()       { return 'charity_badge'; }
	public function get_title()      { return __( 'Icon Badge', 'charity' ); }
	public function get_icon()       { return 'eicon-lock-user'; }
	public function get_categories() { return [ 'charity-content' ]; }
	public function get_keywords()   { return [ 'badge', 'pill', 'tag', 'label', 'icon', 'chip', 'charity' ]; }

	public function get_style_depends() { return [ 'charity-badge' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT ═══════════════ */
		$this->start_controls_section( 'section_content', [
			'label' => __( 'Content', 'charity' ),
		] );

		$this->add_control( 'text', [
			'label'   => __( 'Text', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'New', 'charity' ),
		] );

		$this->add_control( 'icon', [
			'label'   => __( 'Icon', 'charity' ),
			'type'    => Controls_Manager::ICONS,
			'default' => [ 'value' => 'fas fa-paper-plane', 'library' => 'fa-solid' ],
		] );

		$this->add_control( 'icon_position', [
			'label'   => __( 'Icon Position', 'charity' ),
			'type'    => Controls_Manager::CHOOSE,
			'options' => [
				'before' => [ 'title' => __( 'Before Text', 'charity' ), 'icon' => 'eicon-h-align-left' ],
				'after'  => [ 'title' => __( 'After Text', 'charity' ), 'icon' => 'eicon-h-align-right' ],
			],
			'default' => 'before',
			'toggle'  => false,
		] );

		$this->add_control( 'link_switch', [
			'label'     => __( 'Make It A Link', 'charity' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => '',
			'separator' => 'before',
		] );

		$this->add_control( 'link', [
			'label'       => __( 'Link', 'charity' ),
			'type'        => Controls_Manager::URL,
			'placeholder' => 'https://…',
			'default'     => [ 'url' => '#' ],
			'condition'   => [ 'link_switch' => 'yes' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Badge ═══════════════ */
		$this->start_controls_section( 'section_badge_style', [
			'label' => __( 'Badge', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'border_type', [
			'label'   => __( 'Border Style', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'none'     => __( 'None', 'charity' ),
				'solid'    => __( 'Solid Color', 'charity' ),
				'gradient' => __( 'Gradient', 'charity' ),
			],
			'default'      => 'solid',
			'prefix_class' => 'charity-badge--border-',
		] );

		$this->add_responsive_control( 'border_width', [
			'label'      => __( 'Border Thickness', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 10 ] ],
			'default'    => [ 'size' => 1, 'unit' => 'px' ],
			'condition'  => [ 'border_type!' => 'none' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-badge' => 'padding: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'badge_radius', [
			'label'      => __( 'Border Radius', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => [ 'size' => 999, 'unit' => 'px' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-badge, {{WRAPPER}} .charity-badge__inner' => 'border-radius: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'badge_padding', [
			'label'      => __( 'Inner Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%', 'custom' ],
			'default'    => [ 'top' => '4', 'right' => '14', 'bottom' => '4', 'left' => '14', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [
				'{{WRAPPER}} .charity-badge__inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'badge_gap', [
			'label'      => __( 'Gap Between Icon And Text', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => [ 'size' => 6, 'unit' => 'px' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-badge__inner' => 'gap: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'badge_shadow',
			'selector' => '{{WRAPPER}} .charity-badge',
		] );

		$this->start_controls_tabs( 'badge_tabs' );

		$this->start_controls_tab( 'badge_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_group_control( Group_Control_Background::get_type(), [
			'name'     => 'fill_bg',
			'types'    => [ 'classic', 'gradient' ],
			'selector' => '{{WRAPPER}} .charity-badge__inner',
			'label'    => __( 'Fill Background', 'charity' ),
		] );

		$this->add_control( 'border_color', [
			'label'     => __( 'Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'condition' => [ 'border_type' => 'solid' ],
			'selectors' => [
				'{{WRAPPER}} .charity-badge' => 'background: {{VALUE}};',
			],
		] );

		$this->add_group_control( Group_Control_Background::get_type(), [
			'name'      => 'border_gradient',
			'types'     => [ 'gradient' ],
			'condition' => [ 'border_type' => 'gradient' ],
			'selector'  => '{{WRAPPER}} .charity-badge',
			'label'     => __( 'Border Gradient', 'charity' ),
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'badge_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_group_control( Group_Control_Background::get_type(), [
			'name'     => 'fill_bg_hover',
			'types'    => [ 'classic', 'gradient' ],
			'selector' => '{{WRAPPER}} .charity-badge:hover .charity-badge__inner',
			'label'    => __( 'Fill Background', 'charity' ),
		] );

		$this->add_control( 'border_color_hover', [
			'label'     => __( 'Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'condition' => [ 'border_type' => 'solid' ],
			'selectors' => [
				'{{WRAPPER}} .charity-badge:hover' => 'background: {{VALUE}};',
			],
		] );

		$this->add_group_control( Group_Control_Background::get_type(), [
			'name'      => 'border_gradient_hover',
			'types'     => [ 'gradient' ],
			'condition' => [ 'border_type' => 'gradient' ],
			'selector'  => '{{WRAPPER}} .charity-badge:hover',
			'label'     => __( 'Border Gradient', 'charity' ),
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ═══════════════ STYLE: Icon ═══════════════ */
		$this->start_controls_section( 'section_icon_style', [
			'label' => __( 'Icon', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'icon_size', [
			'label'      => __( 'Size', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 60 ] ],
			'default'    => [ 'size' => 18, 'unit' => 'px' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-badge__icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-badge__icon i'   => 'font-size: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'icon_rotate', [
			'label'      => __( 'Rotate', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'deg', 'custom' ],
			'range'      => [ 'deg' => [ 'min' => -180, 'max' => 180 ] ],
			'default'    => [ 'size' => 0, 'unit' => 'deg' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-badge__icon' => 'transform: rotate({{SIZE}}{{UNIT}});',
			],
		] );

		$this->start_controls_tabs( 'icon_tabs' );

		$this->start_controls_tab( 'icon_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'icon_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [
				'{{WRAPPER}} .charity-badge__icon'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-badge__icon svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
			],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'icon_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'icon_color_hover', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [
				'{{WRAPPER}} .charity-badge:hover .charity-badge__icon'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-badge:hover .charity-badge__icon svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
			],
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ═══════════════ STYLE: Text ═══════════════ */
		$this->start_controls_section( 'section_text_style', [
			'label' => __( 'Text', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'text_typography',
			'selector' => '{{WRAPPER}} .charity-badge__text',
		] );

		$this->start_controls_tabs( 'text_tabs' );

		$this->start_controls_tab( 'text_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'text_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-badge__text' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'text_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'text_color_hover', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-badge:hover .charity-badge__text' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$is_link = ! empty( $s['link_switch'] ) && 'yes' === $s['link_switch'] && ! empty( $s['link']['url'] );
		$tag     = $is_link ? 'a' : 'div';

		$attrs = '';
		if ( $is_link ) {
			$attrs .= ' href="' . esc_url( $s['link']['url'] ) . '"';
			if ( ! empty( $s['link']['is_external'] ) ) {
				$attrs .= ' target="_blank"';
			}
			if ( ! empty( $s['link']['nofollow'] ) ) {
				$attrs .= ' rel="nofollow"';
			}
		}

		$icon_html = '';
		if ( ! empty( $s['icon']['value'] ) ) {
			ob_start();
			echo '<span class="charity-badge__icon">';
			Icons_Manager::render_icon( $s['icon'], [ 'aria-hidden' => 'true' ] );
			echo '</span>';
			$icon_html = ob_get_clean();
		}

		$text_html = ! empty( $s['text'] ) ? '<span class="charity-badge__text">' . esc_html( $s['text'] ) . '</span>' : '';

		echo '<' . esc_attr( $tag ) . ' class="charity-badge"' . $attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- $attrs built from esc_url/static strings above.
		echo '<span class="charity-badge__inner">';

		if ( 'after' === ( $s['icon_position'] ?? 'before' ) ) {
			echo $text_html . $icon_html; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped/controlled pieces above.
		} else {
			echo $icon_html . $text_html; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped/controlled pieces above.
		}

		echo '</span>';
		echo '</' . esc_attr( $tag ) . '>';
	}
}
