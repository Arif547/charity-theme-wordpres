<?php
/**
 * Elementor Widget: Testimonials Slider
 *
 * Quote-card testimonials in a Swiper slider — quote icon, review text,
 * avatar, name and sub-title per item. Author block can sit below (default)
 * or above the text. Shares the slider chrome with the other sliders.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

class Charity_Widget_Testimonials extends Widget_Base {

	public function get_name()       { return 'charity_testimonials'; }
	public function get_title()      { return __( 'Testimonials Slider', 'charity' ); }
	public function get_icon()       { return 'eicon-testimonial-carousel'; }
	public function get_categories() { return [ 'charity-content' ]; }
	public function get_keywords()   { return [ 'testimonial', 'review', 'quote', 'slider', 'carousel', 'charity' ]; }

	public function get_style_depends()  { return [ 'charity-swiper', 'charity-slider', 'charity-testimonials' ]; }
	public function get_script_depends() { return [ 'charity-swiper', 'charity-slider', 'iconify-icon' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT: Items ═══════════════ */
		$this->start_controls_section( 'section_items', [
			'label' => __( 'Testimonials', 'charity' ),
		] );

		$repeater = new Repeater();

		$repeater->add_control( 'image', [
			'label'   => __( 'Photo', 'charity' ),
			'type'    => Controls_Manager::MEDIA,
			'default' => [ 'url' => Utils::get_placeholder_image_src() ],
		] );

		$repeater->add_control( 'text', [
			'label'   => __( 'Review Text', 'charity' ),
			'type'    => Controls_Manager::TEXTAREA,
			'rows'    => 5,
			'default' => __( 'The experience felt smooth from the very first step. The team handled every detail along the way.', 'charity' ),
		] );

		$repeater->add_control( 'name', [
			'label'   => __( 'Name', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'John Doe', 'charity' ),
		] );

		$repeater->add_control( 'title', [
			'label'       => __( 'Sub Title', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => __( 'Customer', 'charity' ),
			'description' => __( 'e.g. their role, company, or designation.', 'charity' ),
		] );

		$repeater->add_control( 'rating', [
			'label'       => __( 'Rating', 'charity' ),
			'type'        => Controls_Manager::SELECT,
			'options'     => [
				'0' => __( 'No Rating', 'charity' ),
				'1' => __( '1 Star', 'charity' ),
				'2' => __( '2 Stars', 'charity' ),
				'3' => __( '3 Stars', 'charity' ),
				'4' => __( '4 Stars', 'charity' ),
				'5' => __( '5 Stars', 'charity' ),
			],
			'default'     => '0',
		] );

		$this->add_control( 'items', [
			'label'       => __( 'Items', 'charity' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'default'     => [
				[ 'name' => __( 'Jaxson Dokidis', 'charity' ), 'title' => __( 'Customer', 'charity' ), 'text' => __( 'I was nervous about getting started, but the team made everything simple, clear, and easy to follow from day one.', 'charity' ), 'rating' => '5' ],
				[ 'name' => __( 'Jocelyn Rosser', 'charity' ), 'title' => __( 'Customer', 'charity' ), 'text' => __( 'The experience felt smooth from the very first step. Every detail was handled, and support was there whenever we needed it.', 'charity' ), 'rating' => '5' ],
				[ 'name' => __( 'Adam Smith', 'charity' ), 'title' => __( 'Customer', 'charity' ), 'text' => __( 'Great value and great service. Highly recommended.', 'charity' ), 'rating' => '4' ],
			],
			'title_field' => '{{{ name }}}',
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Card Layout ═══════════════ */
		$this->start_controls_section( 'section_card', [
			'label' => __( 'Card', 'charity' ),
		] );

		$this->add_control( 'author_position', [
			'label'   => __( 'Author Position', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'bottom' => __( 'Bottom (like the design)', 'charity' ),
				'top'    => __( 'Top (photo & name first)', 'charity' ),
			],
			'default' => 'bottom',
		] );

		$this->add_control( 'show_quote', [
			'label'        => __( 'Show Quote Icon', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->add_control( 'quote_icon', [
			'label'     => __( 'Quote Icon', 'charity' ),
			'type'      => Controls_Manager::ICONS,
			'default'   => [
				'value'   => 'fas fa-quote-left',
				'library' => 'fa-solid',
			],
			'condition' => [ 'show_quote' => 'yes' ],
		] );

		$this->add_control( 'show_image', [
			'label'        => __( 'Show Photo', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->add_control( 'show_title', [
			'label'        => __( 'Show Sub Title', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->add_control( 'show_rating', [
			'label'        => __( 'Show Rating Badge', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'description'  => __( 'Only shows on items that actually have a rating.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Slider Settings ═══════════════ */
		$this->start_controls_section( 'section_slider', [
			'label' => __( 'Slider Settings', 'charity' ),
		] );

		$this->add_responsive_control( 'slides_per_view', [
			'label'          => __( 'Slides Per View', 'charity' ),
			'type'           => Controls_Manager::NUMBER,
			'min'            => 1,
			'max'            => 4,
			'default'        => 2,
			'tablet_default' => 2,
			'mobile_default' => 1,
		] );

		$this->add_responsive_control( 'space_between', [
			'label'   => __( 'Space Between (px)', 'charity' ),
			'type'    => Controls_Manager::SLIDER,
			'range'   => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'        => [ 'size' => 24 ],
			'tablet_default' => [ 'size' => 16 ],
			'mobile_default' => [ 'size' => 12 ],
		] );

		$this->add_control( 'autoplay', [
			'label'        => __( 'Autoplay', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->add_control( 'autoplay_delay', [
			'label'     => __( 'Autoplay Delay (ms)', 'charity' ),
			'type'      => Controls_Manager::NUMBER,
			'min'       => 1000,
			'max'       => 15000,
			'step'      => 100,
			'default'   => 5000,
			'condition' => [ 'autoplay' => 'yes' ],
		] );

		$this->add_control( 'pause_on_hover', [
			'label'        => __( 'Pause on Hover', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'condition'    => [ 'autoplay' => 'yes' ],
		] );

		$this->add_control( 'loop', [
			'label'        => __( 'Infinite Loop', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->add_control( 'speed', [
			'label'   => __( 'Transition Speed (ms)', 'charity' ),
			'type'    => Controls_Manager::NUMBER,
			'min'     => 100,
			'max'     => 3000,
			'step'    => 50,
			'default' => 600,
		] );

		$this->add_control( 'show_navigation', [
			'label'        => __( 'Navigation Arrows', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'separator'    => 'before',
		] );

		$this->add_control( 'nav_prev_icon', [
			'label'     => __( 'Previous Icon', 'charity' ),
			'type'      => Controls_Manager::ICONS,
			'condition' => [ 'show_navigation' => 'yes' ],
		] );

		$this->add_control( 'nav_next_icon', [
			'label'     => __( 'Next Icon', 'charity' ),
			'type'      => Controls_Manager::ICONS,
			'condition' => [ 'show_navigation' => 'yes' ],
		] );

		$this->add_control( 'show_pagination', [
			'label'        => __( 'Pagination Dots', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->add_control( 'per_group', [
			'label'        => __( 'Group Sliding & Dots', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'description'  => __( 'On: the slider moves multiple slides at a time and dots group accordingly. Off: one slide / one dot at a time.', 'charity' ),
		] );

		$this->add_responsive_control( 'slides_per_group', [
			'label'       => __( 'Slides Per Move', 'charity' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 1,
			'max'         => 6,
			'description' => __( 'How many slides advance per move (dots follow this). Leave empty = same as "Slides Per View" (one dot per page).', 'charity' ),
			'condition'   => [ 'per_group' => 'yes' ],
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
			'selectors' => [ '{{WRAPPER}} .charity-tsm-card' => 'background: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'card_radius', [
			'label'      => __( 'Border Radius', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => [ 'unit' => 'px', 'size' => 16 ],
			'selectors'  => [ '{{WRAPPER}} .charity-tsm-card' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'card_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => [ 'top' => 28, 'right' => 28, 'bottom' => 24, 'left' => 28, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-tsm-card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'card_gap', [
			'label'     => __( 'Gap Between Elements', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 14 ],
			'selectors' => [ '{{WRAPPER}} .charity-tsm-card' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'card_border',
			'selector' => '{{WRAPPER}} .charity-tsm-card',
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'card_shadow',
			'selector' => '{{WRAPPER}} .charity-tsm-card',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Quote Icon ═══════════════ */
		$this->start_controls_section( 'section_style_quote', [
			'label'     => __( 'Quote Icon', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_quote' => 'yes' ],
		] );

		$this->add_responsive_control( 'quote_size', [
			'label'      => __( 'Size', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 14, 'max' => 80 ] ],
			'default'    => [ 'unit' => 'px', 'size' => 34 ],
			'selectors'  => [
				'{{WRAPPER}} .charity-tsm-card__quote svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-tsm-card__quote i'   => 'font-size: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_control( 'quote_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [
				'{{WRAPPER}} .charity-tsm-card__quote'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-tsm-card__quote svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
				'{{WRAPPER}} .charity-tsm-card__quote i'   => 'color: {{VALUE}};',
			],
		] );

		$this->add_responsive_control( 'quote_margin', [
			'label'      => __( 'Margin', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-tsm-card__quote' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Rating Badge ═══════════════ */
		$this->start_controls_section( 'section_style_rating', [
			'label'     => __( 'Rating Badge', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_rating' => 'yes' ],
		] );

		$this->add_control( 'rating_number_color', [
			'label'     => __( 'Number Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112b23',
			'selectors' => [ '{{WRAPPER}} .charity-tsm-card__rating' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'rating_star_color', [
			'label'     => __( 'Star Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#f5a623',
			'selectors' => [ '{{WRAPPER}} .charity-tsm-card__rating iconify-icon' => 'color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'rating_star_size', [
			'label'     => __( 'Star Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 10, 'max' => 32 ] ],
			'default'   => [ 'size' => 16 ],
			'selectors' => [ '{{WRAPPER}} .charity-tsm-card__rating iconify-icon' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'rating_number_typo',
			'selector' => '{{WRAPPER}} .charity-tsm-card__rating',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Text ═══════════════ */
		$this->start_controls_section( 'section_style_text', [
			'label' => __( 'Review Text', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'text_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#4b5563',
			'selectors' => [ '{{WRAPPER}} .charity-tsm-card__text' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'text_typo',
			'selector' => '{{WRAPPER}} .charity-tsm-card__text',
		] );

		$this->add_responsive_control( 'text_margin', [
			'label'      => __( 'Margin', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-tsm-card__text' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Author ═══════════════ */
		$this->start_controls_section( 'section_style_author', [
			'label' => __( 'Author', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'avatar_size', [
			'label'      => __( 'Photo Size', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 24, 'max' => 120 ] ],
			'default'    => [ 'unit' => 'px', 'size' => 44 ],
			'selectors'  => [ '{{WRAPPER}} .charity-tsm-card__avatar' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'show_image' => 'yes' ],
		] );

		$this->add_responsive_control( 'avatar_radius', [
			'label'      => __( 'Photo Radius', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%', 'custom' ],
			'range'      => [
				'px' => [ 'min' => 0, 'max' => 60 ],
				'%'  => [ 'min' => 0, 'max' => 50 ],
			],
			'default'    => [ 'unit' => '%', 'size' => 50 ],
			'selectors'  => [ '{{WRAPPER}} .charity-tsm-card__avatar' => 'border-radius: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'show_image' => 'yes' ],
		] );

		$this->add_responsive_control( 'author_gap', [
			'label'     => __( 'Gap: Photo ↔ Name', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 12 ],
			'selectors' => [ '{{WRAPPER}} .charity-tsm-card__author' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'name_color', [
			'label'     => __( 'Name Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-tsm-card__name' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'name_typo',
			'label'    => __( 'Name Typography', 'charity' ),
			'selector' => '{{WRAPPER}} .charity-tsm-card__name',
		] );

		$this->add_responsive_control( 'name_stitle_gap', [
			'label'     => __( 'Gap: Name ↔ Sub Title', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'   => [ 'size' => 2 ],
			'selectors' => [ '{{WRAPPER}} .charity-tsm-card__author-meta' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'stitle_color', [
			'label'     => __( 'Sub Title Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#6b7280',
			'selectors' => [ '{{WRAPPER}} .charity-tsm-card__stitle' => 'color: {{VALUE}};' ],
			'condition' => [ 'show_title' => 'yes' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'      => 'stitle_typo',
			'label'     => __( 'Sub Title Typography', 'charity' ),
			'selector'  => '{{WRAPPER}} .charity-tsm-card__stitle',
			'condition' => [ 'show_title' => 'yes' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Navigation Arrows ═══════════════ */
		$this->start_controls_section( 'section_style_nav', [
			'label'     => __( 'Navigation Arrows', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_navigation' => 'yes' ],
		] );

		$this->add_responsive_control( 'nav_size', [
			'label'     => __( 'Button Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 28, 'max' => 72 ] ],
			'default'   => [ 'size' => 42 ],
			'selectors' => [ '{{WRAPPER}} .charity-slider__nav' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'nav_icon_size', [
			'label'     => __( 'Icon Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 10, 'max' => 48 ] ],
			'default'   => [ 'size' => 18 ],
			'selectors' => [
				'{{WRAPPER}} .charity-slider__nav svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-slider__nav i'   => 'font-size: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'nav_v_pos', [
			'label'     => __( 'Vertical Position (%)', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'   => [ 'size' => 50 ],
			'selectors' => [ '{{WRAPPER}} .charity-slider__nav' => 'top: {{SIZE}}%;' ],
		] );

		$this->add_responsive_control( 'nav_h_offset', [
			'label'     => __( 'Horizontal Offset', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => -80, 'max' => 80 ] ],
			'default'   => [ 'size' => -8 ],
			'selectors' => [
				'{{WRAPPER}} .charity-slider__prev' => 'left: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-slider__next' => 'right: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->start_controls_tabs( 'nav_tabs' );

		$this->start_controls_tab( 'nav_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );
		$this->add_control( 'nav_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-slider__nav' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'nav_color', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1e5c3a',
			'selectors' => [
				'{{WRAPPER}} .charity-slider__nav'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-slider__nav svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
				'{{WRAPPER}} .charity-slider__nav i'   => 'color: {{VALUE}};',
			],
		] );
		$this->end_controls_tab();

		$this->start_controls_tab( 'nav_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );
		$this->add_control( 'nav_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-slider__nav:hover' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'nav_color_hover', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [
				'{{WRAPPER}} .charity-slider__nav:hover'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-slider__nav:hover svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
				'{{WRAPPER}} .charity-slider__nav:hover i'   => 'color: {{VALUE}};',
			],
		] );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ═══════════════ STYLE: Pagination Dots ═══════════════ */
		$this->start_controls_section( 'section_style_dots', [
			'label'     => __( 'Pagination Dots', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_pagination' => 'yes' ],
		] );

		$this->add_control( 'dots_position', [
			'label'   => __( 'Position', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'outside' => __( 'Below Slider', 'charity' ),
				'inside'  => __( 'On Slider (overlay)', 'charity' ),
			],
			'default' => 'outside',
		] );

		$this->add_responsive_control( 'dots_align', [
			'label'   => __( 'Alignment', 'charity' ),
			'type'    => Controls_Manager::CHOOSE,
			'options' => [
				'flex-start' => [ 'title' => __( 'Left', 'charity' ),   'icon' => 'eicon-text-align-left' ],
				'center'     => [ 'title' => __( 'Center', 'charity' ), 'icon' => 'eicon-text-align-center' ],
				'flex-end'   => [ 'title' => __( 'Right', 'charity' ),  'icon' => 'eicon-text-align-right' ],
			],
			'default'   => 'flex-end',
			'selectors' => [ '{{WRAPPER}} .charity-slider__dots' => 'justify-content: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'dots_spacing_outside', [
			'label'     => __( 'Gap From Slider', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => -60, 'max' => 60 ] ],
			'default'   => [ 'size' => 16 ],
			'selectors' => [ '{{WRAPPER}} .charity-slider__dots--outside' => 'margin-top: {{SIZE}}{{UNIT}};' ],
			'condition' => [ 'dots_position' => 'outside' ],
		] );

		$this->add_responsive_control( 'dots_spacing_inside', [
			'label'     => __( 'Distance From Bottom', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 14 ],
			'selectors' => [ '{{WRAPPER}} .charity-slider__dots--inside' => 'bottom: {{SIZE}}{{UNIT}};' ],
			'condition' => [ 'dots_position' => 'inside' ],
		] );

		$this->add_responsive_control( 'dot_size', [
			'label'     => __( 'Dot Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 4, 'max' => 20 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-slider__dots .swiper-pagination-bullet' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'dot_active_width', [
			'label'     => __( 'Active Dot Width', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 4, 'max' => 60 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-slider__dots .swiper-pagination-bullet-active' => 'width: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'dots_gap', [
			'label'     => __( 'Gap Between Dots', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 5 ],
			'selectors' => [ '{{WRAPPER}} .charity-slider__dots' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'dot_radius', [
			'label'      => __( 'Dot Border Radius', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%', 'custom' ],
			'range'      => [
				'px' => [ 'min' => 0, 'max' => 30 ],
				'%'  => [ 'min' => 0, 'max' => 50 ],
			],
			'selectors'  => [ '{{WRAPPER}} .charity-slider__dots .swiper-pagination-bullet' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'dot_color', [
			'label'     => __( 'Dot Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#cbd5e1',
			'selectors' => [ '{{WRAPPER}} .charity-slider__dots .swiper-pagination-bullet' => 'background: {{VALUE}}; opacity: 1;' ],
		] );

		$this->add_control( 'dot_active_color', [
			'label'     => __( 'Active Dot Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-slider__dots .swiper-pagination-bullet-active' => 'background: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	private function render_icon_or_default( $icon_setting, $default_svg ) {
		if ( ! empty( $icon_setting['value'] ) ) {
			Icons_Manager::render_icon( $icon_setting, [ 'aria-hidden' => 'true' ] );
		} else {
			echo $default_svg; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG
		}
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = (array) ( $s['items'] ?? [] );

		if ( empty( $items ) ) {
			return;
		}

		$show_quote  = 'yes' === ( $s['show_quote'] ?? 'yes' );
		$show_image  = 'yes' === ( $s['show_image'] ?? 'yes' );
		$show_title  = 'yes' === ( $s['show_title'] ?? 'yes' );
		$show_rating = 'yes' === ( $s['show_rating'] ?? 'yes' );
		$author_pos  = ( 'top' === ( $s['author_position'] ?? 'bottom' ) ) ? 'top' : 'bottom';

		$default_quote = '<svg viewBox="0 0 24 24" width="34" height="34"><path d="M4 15a5 5 0 0 1 5-9v3a3 3 0 0 0-3 3h3v6H4zm10 0a5 5 0 0 1 5-9v3a3 3 0 0 0-3 3h3v6h-5z" fill="currentColor"/></svg>';
		$default_prev  = '<svg viewBox="0 0 24 24" width="18" height="18"><path d="M15 18l-6-6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		$default_next  = '<svg viewBox="0 0 24 24" width="18" height="18"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

		$config = [
			'desktop'    => max( 1, intval( ( $s['slides_per_view'] ?? 2 ) ?: 2 ) ),
			'tablet'     => max( 1, intval( ( $s['slides_per_view_tablet'] ?? 2 ) ?: 2 ) ),
			'mobile'     => max( 1, intval( ( $s['slides_per_view_mobile'] ?? 1 ) ?: 1 ) ),
			'gap'        => isset( $s['space_between']['size'] ) ? intval( $s['space_between']['size'] ) : 24,
			'gapTablet'  => isset( $s['space_between_tablet']['size'] ) ? intval( $s['space_between_tablet']['size'] ) : 16,
			'gapMobile'  => isset( $s['space_between_mobile']['size'] ) ? intval( $s['space_between_mobile']['size'] ) : 12,
			'autoplay'   => 'yes' === ( $s['autoplay'] ?? '' ),
			'delay'      => intval( $s['autoplay_delay'] ?: 5000 ),
			'pauseHover' => 'yes' === ( $s['pause_on_hover'] ?? '' ),
			'loop'       => 'yes' === ( $s['loop'] ?? '' ),
			'speed'      => intval( $s['speed'] ?: 600 ),
			'perGroup'   => 'yes' === ( $s['per_group'] ?? 'yes' ),
			'groupDesktop' => intval( ( $s['slides_per_group'] ?? 0 ) ?: 0 ),
			'groupTablet'  => intval( ( $s['slides_per_group_tablet'] ?? 0 ) ?: 0 ),
			'groupMobile'  => intval( ( $s['slides_per_group_mobile'] ?? 0 ) ?: 0 ),
			// All active Elementor breakpoints (incl. custom: Laptop, Mobile Extra, ...)
			'bps'        => function_exists( 'charity_slider_breakpoints_config' )
				? charity_slider_breakpoints_config( $s, 'slides_per_view', 'space_between', 2, 24, 'slides_per_group' )
				: [],
		];

		$dots_pos = ( 'inside' === ( $s['dots_position'] ?? 'outside' ) ) ? 'inside' : 'outside';
		?>
		<div class="charity-tsm charity-slider" data-charity-slider="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">

			<div class="swiper charity-slider__swiper">
				<div class="swiper-wrapper">
					<?php foreach ( $items as $item ) :
						$img_url = $item['image']['url'] ?? '';
						$rating  = max( 0, min( 5, intval( $item['rating'] ?? 0 ) ) );
						?>
						<div class="swiper-slide">
							<div class="charity-tsm-card charity-tsm-card--author-<?php echo esc_attr( $author_pos ); ?>">

								<?php if ( $show_quote || ( $show_rating && $rating > 0 ) ) : ?>
									<div class="charity-tsm-card__head">
										<?php if ( $show_quote ) : ?>
											<span class="charity-tsm-card__quote" aria-hidden="true">
												<?php $this->render_icon_or_default( $s['quote_icon'] ?? [], $default_quote ); ?>
											</span>
										<?php endif; ?>
										<?php if ( $show_rating && $rating > 0 ) : ?>
											<span class="charity-tsm-card__rating">
												<iconify-icon icon="mdi:star" aria-hidden="true"></iconify-icon>
												<?php echo esc_html( number_format_i18n( $rating, 1 ) ); ?>
											</span>
										<?php endif; ?>
									</div>
								<?php endif; ?>

								<?php if ( ! empty( $item['text'] ) ) : ?>
									<div class="charity-tsm-card__text"><?php echo esc_html( $item['text'] ); ?></div>
								<?php endif; ?>

								<div class="charity-tsm-card__author">
									<?php if ( $show_image && $img_url ) : ?>
										<img class="charity-tsm-card__avatar" src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $item['name'] ?? '' ); ?>" loading="lazy">
									<?php endif; ?>
									<div class="charity-tsm-card__author-meta">
										<?php if ( ! empty( $item['name'] ) ) : ?>
											<span class="charity-tsm-card__name"><?php echo esc_html( $item['name'] ); ?></span>
										<?php endif; ?>
										<?php if ( $show_title && ! empty( $item['title'] ) ) : ?>
											<span class="charity-tsm-card__stitle"><?php echo esc_html( $item['title'] ); ?></span>
										<?php endif; ?>
									</div>
								</div>

							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<?php if ( 'yes' === ( $s['show_pagination'] ?? 'yes' ) ) : ?>
				<div class="swiper-pagination charity-slider__dots charity-slider__dots--<?php echo esc_attr( $dots_pos ); ?>"></div>
			<?php endif; ?>

			<?php if ( 'yes' === ( $s['show_navigation'] ?? '' ) ) : ?>
				<button type="button" class="charity-slider__nav charity-slider__prev" aria-label="<?php esc_attr_e( 'Previous', 'charity' ); ?>">
					<?php $this->render_icon_or_default( $s['nav_prev_icon'] ?? [], $default_prev ); ?>
				</button>
				<button type="button" class="charity-slider__nav charity-slider__next" aria-label="<?php esc_attr_e( 'Next', 'charity' ); ?>">
					<?php $this->render_icon_or_default( $s['nav_next_icon'] ?? [], $default_next ); ?>
				</button>
			<?php endif; ?>

		</div>
		<?php
	}
}
