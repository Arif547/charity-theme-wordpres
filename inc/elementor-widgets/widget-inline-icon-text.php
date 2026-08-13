<?php
/**
 * Elementor Widget: Inline Icon Text
 *
 * A single flowing sentence built from ordered segments — plain text,
 * highlighted (accent color) text, and standalone icons — that sit
 * inline mid-sentence, like:
 * "Trusted by [icon] 2,000+ customers since [icon] 2010."
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Background;

class Charity_Widget_Inline_Icon_Text extends Widget_Base {

	public function get_name()       { return 'charity_inline_icon_text'; }
	public function get_title()      { return __( 'Inline Icon Text', 'charity' ); }
	public function get_icon()       { return 'eicon-icon-box'; }
	public function get_categories() { return [ 'charity-content' ]; }
	public function get_keywords()   { return [ 'inline', 'icon', 'text', 'highlight', 'sentence', 'charity' ]; }

	public function get_style_depends() { return [ 'charity-inline-icon-text' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT ═══════════════ */
		$this->start_controls_section( 'section_content', [
			'label' => __( 'Content', 'charity' ),
		] );

		$repeater = new Repeater();

		$repeater->add_control( 'type', [
			'label'   => __( 'Segment Type', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'text'      => __( 'Plain Text', 'charity' ),
				'highlight' => __( 'Highlighted Text', 'charity' ),
				'icon'      => __( 'Icon', 'charity' ),
			],
			'default' => 'text',
		] );

		$repeater->add_control( 'text', [
			'label'     => __( 'Text', 'charity' ),
			'type'      => Controls_Manager::TEXTAREA,
			'rows'      => 2,
			'default'   => __( 'Some text… ', 'charity' ),
			'condition' => [ 'type' => [ 'text', 'highlight' ] ],
		] );

		$repeater->add_control( 'icon', [
			'label'     => __( 'Icon', 'charity' ),
			'type'      => Controls_Manager::ICONS,
			'default'   => [ 'value' => 'fas fa-star', 'library' => 'fa-solid' ],
			'condition' => [ 'type' => 'icon' ],
		] );

		$repeater->add_control( 'override', [
			'label'        => __( 'Custom Style For This Icon', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => '',
			'description'  => __( 'Off = use the global "Icon Badge" style below. On = override just this icon.', 'charity' ),
			'condition'    => [ 'type' => 'icon' ],
		] );

		// NOTE: selectors below combine .charity-iit__badge WITH {{CURRENT_ITEM}}
		// (no space — one compound selector) rather than just {{CURRENT_ITEM}}
		// alone. Both target the exact same element (render() puts both
		// classes on the same <span>), but the compound form is MORE specific
		// than the global ".charity-iit__badge" rule in the Style tab, so the
		// per-item override always wins regardless of CSS output order.
		$repeater->add_control( 'item_icon_color', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'condition' => [ 'type' => 'icon', 'override' => 'yes' ],
			'selectors' => [
				'{{WRAPPER}} .charity-iit__badge{{CURRENT_ITEM}}'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-iit__badge{{CURRENT_ITEM}} svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
			],
		] );

		$repeater->add_group_control( Group_Control_Background::get_type(), [
			'name'      => 'item_bg',
			'types'     => [ 'classic', 'gradient' ],
			'selector'  => '{{WRAPPER}} .charity-iit__badge{{CURRENT_ITEM}}',
			'condition' => [ 'type' => 'icon', 'override' => 'yes' ],
		] );

		$repeater->add_control( 'item_icon_size', [
			'label'      => __( 'Icon Size (px)', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 48 ] ],
			'condition'  => [ 'type' => 'icon', 'override' => 'yes' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-iit__badge{{CURRENT_ITEM}} svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-iit__badge{{CURRENT_ITEM}} i'   => 'font-size: {{SIZE}}{{UNIT}};',
			],
		] );

		$repeater->add_control( 'item_box_size', [
			'label'       => __( 'Box Size (px)', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 16, 'max' => 80 ] ],
			'description' => __( 'Leave empty for automatic size based on padding.', 'charity' ),
			'condition'   => [ 'type' => 'icon', 'override' => 'yes' ],
			'selectors'   => [
				'{{WRAPPER}} .charity-iit__badge{{CURRENT_ITEM}}' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
			],
		] );

		$repeater->add_control( 'item_box_radius', [
			'label'       => __( 'Box Radius (px)', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'description' => __( 'A large value (e.g. 999) makes it a full circle.', 'charity' ),
			'condition'   => [ 'type' => 'icon', 'override' => 'yes' ],
			'selectors'   => [
				'{{WRAPPER}} .charity-iit__badge{{CURRENT_ITEM}}' => 'border-radius: {{SIZE}}{{UNIT}};',
			],
		] );

		$repeater->add_control( 'item_valign', [
			'label'     => __( 'Vertical Align', 'charity' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [
				'baseline'    => __( 'Baseline', 'charity' ),
				'middle'      => __( 'Middle', 'charity' ),
				'text-top'    => __( 'Top', 'charity' ),
				'text-bottom' => __( 'Bottom', 'charity' ),
				'sub'         => __( 'Sub', 'charity' ),
				'super'       => __( 'Super', 'charity' ),
			],
			'condition' => [ 'type' => 'icon', 'override' => 'yes' ],
			'selectors' => [
				'{{WRAPPER}} .charity-iit__badge{{CURRENT_ITEM}}' => 'vertical-align: {{VALUE}};',
			],
		] );

		$repeater->add_control( 'item_margin', [
			'label'      => __( 'Space Around This Badge', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', 'custom' ],
			'condition'  => [ 'type' => 'icon', 'override' => 'yes' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-iit__badge{{CURRENT_ITEM}}' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );

		$this->add_control( 'segments', [
			'label'       => __( 'Segments', 'charity' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'title_field' => '{{{ type == "icon" ? "🔸 Icon" : ( type == "highlight" ? "🟢 " + text : text ) }}}',
			'default'     => [
				[ 'type' => 'text', 'text' => __( 'Trusted by', 'charity' ) ],
				[ 'type' => 'icon', 'icon' => [ 'value' => 'fas fa-users', 'library' => 'fa-solid' ] ],
				[ 'type' => 'highlight', 'text' => __( '2,000+ customers', 'charity' ) ],
				[ 'type' => 'text', 'text' => __( 'since', 'charity' ) ],
				[ 'type' => 'icon', 'icon' => [ 'value' => 'fas fa-calendar', 'library' => 'fa-solid' ] ],
				[ 'type' => 'highlight', 'text' => __( '2010.', 'charity' ) ],
			],
		] );

		$this->add_control( 'html_tag', [
			'label'     => __( 'HTML Tag', 'charity' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [
				'p'    => 'p',
				'div'  => 'div',
				'span' => 'span',
				'h2'   => 'h2',
				'h3'   => 'h3',
				'h4'   => 'h4',
			],
			'default'   => 'p',
			'separator' => 'before',
		] );

		$this->add_responsive_control( 'text_align', [
			'label'     => __( 'Alignment', 'charity' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'left'    => [ 'title' => __( 'Left', 'charity' ), 'icon' => 'eicon-text-align-left' ],
				'center'  => [ 'title' => __( 'Center', 'charity' ), 'icon' => 'eicon-text-align-center' ],
				'right'   => [ 'title' => __( 'Right', 'charity' ), 'icon' => 'eicon-text-align-right' ],
				'justify' => [ 'title' => __( 'Justify', 'charity' ), 'icon' => 'eicon-text-align-justify' ],
			],
			'selectors' => [
				'{{WRAPPER}} .charity-iit' => 'text-align: {{VALUE}};',
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Text ═══════════════ */
		$this->start_controls_section( 'section_text_style', [
			'label' => __( 'Text', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'text_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d1d1f',
			'selectors' => [
				'{{WRAPPER}} .charity-iit' => 'color: {{VALUE}};',
			],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'text_typography',
			'selector' => '{{WRAPPER}} .charity-iit',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Highlighted Text ═══════════════ */
		$this->start_controls_section( 'section_highlight_style', [
			'label' => __( 'Highlighted Text', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'highlight_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [
				'{{WRAPPER}} .charity-iit__hl' => 'color: {{VALUE}};',
			],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'highlight_typography',
			'label'    => __( 'Typography', 'charity' ),
			'selector' => '{{WRAPPER}} .charity-iit__hl',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Icon Badge (global default) ═══════════════ */
		$this->start_controls_section( 'section_icon_style', [
			'label' => __( 'Icon Badge', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'icon_style_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => __( 'This is the default look for every icon. Enable "Custom Style" on a segment in Content to override a single icon.', 'charity' ),
			'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
		] );

		$this->add_control( 'icon_heading_badge', [
			'label'     => __( 'Badge', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_group_control( Group_Control_Background::get_type(), [
			'name'     => 'icon_bg',
			'types'    => [ 'classic', 'gradient' ],
			'selector' => '{{WRAPPER}} .charity-iit__badge',
		] );

		$this->add_responsive_control( 'icon_box_size', [
			'label'       => __( 'Box Size', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', 'em', 'custom' ],
			'range'       => [ 'px' => [ 'min' => 12, 'max' => 80 ] ],
			'description' => __( 'Leave empty for automatic size based on padding.', 'charity' ),
			'selectors'   => [
				'{{WRAPPER}} .charity-iit__badge' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'icon_box_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%', 'custom' ],
			'default'    => [ 'top' => '6', 'right' => '6', 'bottom' => '6', 'left' => '6', 'unit' => 'px', 'isLinked' => true ],
			'selectors'  => [
				'{{WRAPPER}} .charity-iit__badge' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'icon_box_radius', [
			'label'      => __( 'Border Radius', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%', 'custom' ],
			'default'    => [ 'top' => '50', 'right' => '50', 'bottom' => '50', 'left' => '50', 'unit' => '%', 'isLinked' => true ],
			'selectors'  => [
				'{{WRAPPER}} .charity-iit__badge' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'icon_border',
			'selector' => '{{WRAPPER}} .charity-iit__badge',
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'icon_shadow',
			'selector' => '{{WRAPPER}} .charity-iit__badge',
		] );

		$this->add_control( 'icon_heading_icon', [
			'label'     => __( 'Icon', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'icon_color', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [
				'{{WRAPPER}} .charity-iit__badge'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-iit__badge svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
			],
		] );

		$this->add_responsive_control( 'icon_size', [
			'label'      => __( 'Icon Size', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 48 ] ],
			'default'    => [ 'size' => 14, 'unit' => 'px' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-iit__badge svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-iit__badge i'   => 'font-size: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_control( 'icon_heading_spacing', [
			'label'     => __( 'Position & Spacing', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_responsive_control( 'icon_valign', [
			'label'     => __( 'Vertical Align', 'charity' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [
				'baseline'    => __( 'Baseline', 'charity' ),
				'middle'      => __( 'Middle', 'charity' ),
				'text-top'    => __( 'Top', 'charity' ),
				'text-bottom' => __( 'Bottom', 'charity' ),
				'sub'         => __( 'Sub', 'charity' ),
				'super'       => __( 'Super', 'charity' ),
			],
			'default'   => 'middle',
			'selectors' => [
				'{{WRAPPER}} .charity-iit__badge' => 'vertical-align: {{VALUE}};',
			],
		] );

		$this->add_responsive_control( 'badge_margin', [
			'label'      => __( 'Space Around Badge', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', 'custom' ],
			'default'    => [ 'top' => '0', 'right' => '6', 'bottom' => '0', 'left' => '6', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [
				'{{WRAPPER}} .charity-iit__badge' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );

		$this->end_controls_section();
	}

	protected function render() {
		$s        = $this->get_settings_for_display();
		$segments = ! empty( $s['segments'] ) && is_array( $s['segments'] ) ? $s['segments'] : [];
		$tag      = in_array( $s['html_tag'] ?? 'p', [ 'p', 'div', 'span', 'h2', 'h3', 'h4' ], true ) ? $s['html_tag'] : 'p';

		echo '<' . esc_attr( $tag ) . ' class="charity-iit" style="margin:0;">';

		foreach ( $segments as $item ) {
			$type = isset( $item['type'] ) ? $item['type'] : 'text';

			if ( 'icon' === $type ) {
				$override    = ! empty( $item['override'] ) && 'yes' === $item['override'];
				$item_class  = 'charity-iit__badge';
				if ( $override && ! empty( $item['_id'] ) ) {
					$item_class .= ' elementor-repeater-item-' . esc_attr( $item['_id'] );
				}
				echo '<span class="' . esc_attr( $item_class ) . '">';
				if ( ! empty( $item['icon']['value'] ) ) {
					Icons_Manager::render_icon( $item['icon'], [ 'aria-hidden' => 'true' ] );
				}
				echo '</span>';
				continue;
			}

			$text = isset( $item['text'] ) ? $item['text'] : '';
			if ( '' === trim( $text ) ) {
				continue;
			}

			$class = 'highlight' === $type ? 'charity-iit__hl' : 'charity-iit__text';
			printf(
				'<span class="%s">%s</span>',
				esc_attr( $class ),
				nl2br( esc_html( $text ) ) // phpcs:ignore WordPress.Security.EscapeOutput -- nl2br output of escaped text.
			);
		}

		echo '</' . esc_attr( $tag ) . '>';
	}
}
