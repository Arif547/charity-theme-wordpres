<?php
/**
 * Elementor Widget: Content Slider
 *
 * A generic manual-slide carousel — image + eyebrow + title + text +
 * button, in 3 layout presets (Card / Hero / Split). Reuses the same
 * Swiper init system and nav/dots chrome as the Location Slider widget
 * (assets/js/slider.js, .charity-slider__* classes), so it
 * automatically inherits the existing dots-position fix and nav styling
 * conventions instead of re-implementing slider plumbing.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Border;

class Charity_Widget_Content_Slider extends Widget_Base {

	public function get_name()       { return 'charity_content_slider'; }
	public function get_title()      { return __( 'Content Slider', 'charity' ); }
	public function get_icon()       { return 'eicon-slider-push'; }
	public function get_categories() { return [ 'charity-content' ]; }
	public function get_keywords()   { return [ 'slider', 'carousel', 'hero', 'banner', 'slides', 'swiper', 'charity' ]; }

	public function get_style_depends()  { return [ 'charity-swiper', 'charity-slider', 'charity-content-slider' ]; }
	public function get_script_depends() { return [ 'charity-swiper', 'charity-slider' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT: Slides ═══════════════ */
		$this->start_controls_section( 'section_slides', [
			'label' => __( 'Slides', 'charity' ),
		] );

		$this->add_control( 'layout', [
			'label'   => __( 'Layout', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'card'  => __( 'Card (multi-up carousel)', 'charity' ),
				'hero'  => __( 'Hero (full-width banner)', 'charity' ),
				'split' => __( 'Split (image + text side by side)', 'charity' ),
			],
			'default'     => 'hero',
			'description' => __( 'Split uses a light content background by default — adjust the Text Content colors below if your text looks invisible.', 'charity' ),
		] );

		$this->add_control( 'image_position', [
			'label'     => __( 'Image Position', 'charity' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'left'  => [ 'title' => __( 'Left', 'charity' ),  'icon' => 'eicon-h-align-left' ],
				'right' => [ 'title' => __( 'Right', 'charity' ), 'icon' => 'eicon-h-align-right' ],
			],
			'default'   => 'left',
			'toggle'    => false,
			'condition' => [ 'layout' => 'split' ],
		] );

		$repeater = new Repeater();

		$repeater->add_control( 'image', [
			'label'   => __( 'Image', 'charity' ),
			'type'    => Controls_Manager::MEDIA,
			'default' => [ 'url' => \Elementor\Utils::get_placeholder_image_src() ],
		] );

		$repeater->add_control( 'eyebrow', [
			'label'       => __( 'Eyebrow (small label)', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'label_block' => true,
			'placeholder' => __( 'e.g. Featured', 'charity' ),
			'dynamic'     => [ 'active' => true ],
		] );

		$repeater->add_control( 'title', [
			'label'       => __( 'Title', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'label_block' => true,
			'default'     => __( 'Slide Title', 'charity' ),
			'dynamic'     => [ 'active' => true ],
		] );

		$repeater->add_control( 'description', [
			'label'   => __( 'Description', 'charity' ),
			'type'    => Controls_Manager::TEXTAREA,
			'rows'    => 3,
			'dynamic' => [ 'active' => true ],
		] );

		$repeater->add_control( 'button_text', [
			'label'       => __( 'Button Text', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'label_block' => true,
			'placeholder' => __( 'e.g. Learn More', 'charity' ),
		] );

		$repeater->add_control( 'button_link', [
			'label'       => __( 'Button Link', 'charity' ),
			'type'        => Controls_Manager::URL,
			'label_block' => true,
			'default'     => [ 'url' => '' ],
			'condition'   => [ 'button_text!' => '' ],
		] );

		$this->add_control( 'slides', [
			'label'       => __( 'Slides', 'charity' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'default'     => [
				[
					'title'       => __( 'Discover Something New', 'charity' ),
					'eyebrow'     => __( 'Featured', 'charity' ),
					'description' => __( 'Hand-picked products and stories, curated for every kind of visitor.', 'charity' ),
					'button_text' => __( 'Shop Now', 'charity' ),
				],
				[
					'title'       => __( 'Quality You Can Trust', 'charity' ),
					'eyebrow'     => __( 'Best Sellers', 'charity' ),
					'description' => __( 'Explore our most popular picks, backed by real customer reviews.', 'charity' ),
					'button_text' => __( 'Learn More', 'charity' ),
				],
			],
			'title_field' => '{{{ title }}}',
			'separator'   => 'before',
		] );

		$this->add_control( 'content_align', [
			'label'     => __( 'Text Alignment', 'charity' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'left'   => [ 'title' => __( 'Left', 'charity' ),   'icon' => 'eicon-text-align-left' ],
				'center' => [ 'title' => __( 'Center', 'charity' ), 'icon' => 'eicon-text-align-center' ],
				'right'  => [ 'title' => __( 'Right', 'charity' ),  'icon' => 'eicon-text-align-right' ],
			],
			'default'      => 'left',
			'separator'    => 'before',
			'prefix_class' => 'charity-cs-align-',
			'selectors'    => [ '{{WRAPPER}} .charity-content-slide__content' => 'text-align: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Slider Settings ═══════════════ */
		$this->start_controls_section( 'section_slider', [
			'label' => __( 'Slider Settings', 'charity' ),
		] );

		$this->add_responsive_control( 'slides_per_view', [
			'label'          => __( 'Slides Per View', 'charity' ),
			'type'           => Controls_Manager::SELECT,
			'options'        => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4' ],
			'default'        => '3',
			'tablet_default' => '2',
			'mobile_default' => '1',
			'condition'      => [ 'layout' => 'card' ],
		] );

		$this->add_responsive_control( 'space_between', [
			'label'          => __( 'Space Between (px)', 'charity' ),
			'type'           => Controls_Manager::SLIDER,
			'range'          => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'        => [ 'size' => 24 ],
			'tablet_default' => [ 'size' => 18 ],
			'mobile_default' => [ 'size' => 12 ],
			'condition'      => [ 'layout' => 'card' ],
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
			'default' => 700,
		] );

		$this->add_control( 'show_navigation', [
			'label'        => __( 'Navigation Arrows', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'separator'    => 'before',
		] );

		$this->add_control( 'nav_prev_icon', [
			'label'       => __( 'Previous Icon', 'charity' ),
			'type'        => Controls_Manager::ICONS,
			'description' => __( 'Leave empty to use the default chevron.', 'charity' ),
			'condition'   => [ 'show_navigation' => 'yes' ],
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

		$this->end_controls_section();

		/* ═══════════════ STYLE: Slide ═══════════════ */
		$this->start_controls_section( 'section_style_slide', [
			'label' => __( 'Slide', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'slide_height', [
			'label'      => __( 'Height', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'vh' ],
			'range'      => [ 'px' => [ 'min' => 200, 'max' => 800 ] ],
			'default'    => [ 'unit' => 'px', 'size' => 480 ],
			'selectors'  => [ '{{WRAPPER}} .charity-content-slide' => 'min-height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'slide_radius', [
			'label'      => __( 'Border Radius', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'default'    => [ 'top' => 18, 'right' => 18, 'bottom' => 18, 'left' => 18, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-content-slide' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'slide_border',
			'selector' => '{{WRAPPER}} .charity-content-slide',
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'slide_shadow',
			'selector' => '{{WRAPPER}} .charity-content-slide',
		] );

		$this->add_control( 'overlay_color', [
			'label'       => __( 'Image Overlay', 'charity' ),
			'type'        => Controls_Manager::COLOR,
			'default'     => 'rgba(0,0,0,0.45)',
			'selectors'   => [ '{{WRAPPER}} .charity-content-slide__overlay' => 'background: {{VALUE}};' ],
			'description' => __( 'Darkens the image so overlaid text stays readable (Hero/Card layouts).', 'charity' ),
			'condition'   => [ 'layout!' => 'split' ],
		] );

		$this->add_control( 'split_content_bg', [
			'label'     => __( 'Content Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#f5f5f5',
			'selectors' => [ '{{WRAPPER}} .charity-content-slide--split .charity-content-slide__content' => 'background: {{VALUE}};' ],
			'condition' => [ 'layout' => 'split' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Content ═══════════════ */
		$this->start_controls_section( 'section_style_content', [
			'label' => __( 'Text Content', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'eyebrow_color', [
			'label'     => __( 'Eyebrow Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#d9d9d9',
			'selectors' => [ '{{WRAPPER}} .charity-content-slide__eyebrow' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'eyebrow_typo',
			'selector' => '{{WRAPPER}} .charity-content-slide__eyebrow',
		] );

		$this->add_control( 'title_color', [
			'label'     => __( 'Title Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-content-slide__title' => 'color: {{VALUE}};' ],
			'separator' => 'before',
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'title_typo',
			'selector'       => '{{WRAPPER}} .charity-content-slide__title',
			'fields_options' => [
				'typography' => [ 'default' => 'custom' ],
				'font_size'  => [ 'default' => [ 'unit' => 'px', 'size' => 40 ] ],
				'font_weight'=> [ 'default' => '700' ],
			],
		] );

		$this->add_control( 'desc_color', [
			'label'     => __( 'Description Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(255,255,255,0.85)',
			'selectors' => [ '{{WRAPPER}} .charity-content-slide__desc' => 'color: {{VALUE}};' ],
			'separator' => 'before',
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'desc_typo',
			'selector' => '{{WRAPPER}} .charity-content-slide__desc',
		] );

		$this->add_responsive_control( 'content_max_width', [
			'label'     => __( 'Content Max Width', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 200, 'max' => 900 ], '%' => [ 'min' => 10, 'max' => 100 ] ],
			'size_units'=> [ 'px', '%' ],
			'default'   => [ 'unit' => '%', 'size' => 60 ],
			'selectors' => [ '{{WRAPPER}} .charity-content-slide__content' => 'max-width: {{SIZE}}{{UNIT}};' ],
			'separator' => 'before',
		] );

		$this->add_responsive_control( 'content_padding', [
			'label'      => __( 'Content Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%' ],
			'default'    => [ 'top' => 48, 'right' => 48, 'bottom' => 48, 'left' => 48, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-content-slide__content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'content_gap', [
			'label'     => __( 'Gap Between Elements', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 12 ],
			'selectors' => [ '{{WRAPPER}} .charity-content-slide__content' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Button ═══════════════ */
		$this->start_controls_section( 'section_style_button', [
			'label' => __( 'Button', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'button_typo',
			'selector' => '{{WRAPPER}} .charity-content-slide__btn',
		] );

		$this->add_responsive_control( 'button_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => 14, 'right' => 30, 'bottom' => 14, 'left' => 30, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-content-slide__btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_control( 'button_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-content-slide__btn' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab( 'button_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'button_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-content-slide__btn' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'button_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-content-slide__btn' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'button_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'button_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#000000',
			'selectors' => [ '{{WRAPPER}} .charity-content-slide__btn:hover' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'button_color_hover', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-content-slide__btn:hover' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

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
			'default'   => [ 'size' => 44 ],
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

		$this->add_responsive_control( 'nav_h_offset', [
			'label'       => __( 'Horizontal Offset', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => [ 'px' => [ 'min' => -80, 'max' => 80 ] ],
			'default'     => [ 'size' => 16 ],
			'description' => __( 'Positive pulls the buttons inward, onto the slide.', 'charity' ),
			'selectors'   => [
				'{{WRAPPER}} .charity-slider__prev' => 'left: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-slider__next' => 'right: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->start_controls_tabs( 'nav_tabs' );

		$this->start_controls_tab( 'nav_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'nav_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(255,255,255,0.9)',
			'selectors' => [ '{{WRAPPER}} .charity-slider__nav' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'nav_color', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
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
			'default'   => '#ffffff',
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
			'default' => 'inside',
		] );

		$this->add_responsive_control( 'dots_align', [
			'label'   => __( 'Alignment', 'charity' ),
			'type'    => Controls_Manager::CHOOSE,
			'options' => [
				'flex-start' => [ 'title' => __( 'Left', 'charity' ),   'icon' => 'eicon-text-align-left' ],
				'center'     => [ 'title' => __( 'Center', 'charity' ), 'icon' => 'eicon-text-align-center' ],
				'flex-end'   => [ 'title' => __( 'Right', 'charity' ),  'icon' => 'eicon-text-align-right' ],
			],
			'default'   => 'center',
			'selectors' => [ '{{WRAPPER}} .charity-slider__dots' => 'justify-content: {{VALUE}};' ],
		] );

		$this->add_control( 'dot_color', [
			'label'     => __( 'Dot Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(255,255,255,0.5)',
			'selectors' => [ '{{WRAPPER}} .charity-slider__dots .swiper-pagination-bullet' => 'background: {{VALUE}}; opacity: 1;' ],
		] );

		$this->add_control( 'dot_active_color', [
			'label'     => __( 'Active Dot Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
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
		$s = $this->get_settings_for_display();

		$slides = (array) ( $s['slides'] ?? [] );
		$slides = array_filter( $slides, function( $slide ) {
			return '' !== trim( wp_strip_all_tags( (string) ( $slide['title'] ?? '' ) ) )
				|| ! empty( $slide['image']['url'] )
				|| '' !== trim( wp_strip_all_tags( (string) ( $slide['description'] ?? '' ) ) );
		} );

		if ( empty( $slides ) ) {
			if ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div style="padding:24px;text-align:center;border:1px dashed #cbd5e1;border-radius:12px;color:#64748b;">'
					. esc_html__( 'Add at least one slide from the Content tab to see the slider.', 'charity' )
					. '</div>';
			}
			return;
		}

		$layout = in_array( $s['layout'] ?? 'hero', [ 'card', 'hero', 'split' ], true ) ? $s['layout'] : 'hero';
		$img_pos = 'right' === ( $s['image_position'] ?? 'left' ) ? 'right' : 'left';

		$default_prev = '<svg viewBox="0 0 24 24" width="18" height="18"><path d="M15 18l-6-6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		$default_next = '<svg viewBox="0 0 24 24" width="18" height="18"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

		$is_multi = ( 'card' === $layout );
		$config = [
			'desktop'    => $is_multi ? intval( ( $s['slides_per_view'] ?? 3 ) ?: 3 ) : 1,
			'tablet'     => $is_multi ? intval( ( $s['slides_per_view_tablet'] ?? 2 ) ?: 2 ) : 1,
			'mobile'     => $is_multi ? intval( ( $s['slides_per_view_mobile'] ?? 1 ) ?: 1 ) : 1,
			'gap'        => $is_multi && isset( $s['space_between']['size'] ) ? intval( $s['space_between']['size'] ) : 0,
			'gapTablet'  => $is_multi && isset( $s['space_between_tablet']['size'] ) ? intval( $s['space_between_tablet']['size'] ) : 0,
			'gapMobile'  => $is_multi && isset( $s['space_between_mobile']['size'] ) ? intval( $s['space_between_mobile']['size'] ) : 0,
			'autoplay'   => 'yes' === ( $s['autoplay'] ?? '' ),
			'delay'      => intval( $s['autoplay_delay'] ?: 5000 ),
			'pauseHover' => 'yes' === ( $s['pause_on_hover'] ?? '' ),
			'loop'       => 'yes' === ( $s['loop'] ?? '' ),
			'speed'      => intval( $s['speed'] ?: 700 ),
			'bps'        => ( $is_multi && function_exists( 'charity_slider_breakpoints_config' ) )
				? charity_slider_breakpoints_config( $s, 'slides_per_view', 'space_between', 3, 24 )
				: [],
		];

		$dots_pos = ( 'outside' === ( $s['dots_position'] ?? 'inside' ) ) ? 'outside' : 'inside';
		$wrap_classes = 'charity-slider charity-content-slider charity-content-slider--' . $layout;
		?>
		<div class="<?php echo esc_attr( $wrap_classes ); ?>" data-charity-slider="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">

			<div class="swiper charity-slider__swiper">
				<div class="swiper-wrapper">
					<?php foreach ( $slides as $slide ) :
						$img_url = $slide['image']['url'] ?? '';
						$title   = $slide['title'] ?? '';
						$eyebrow = $slide['eyebrow'] ?? '';
						$desc    = $slide['description'] ?? '';
						$btn_txt = trim( (string) ( $slide['button_text'] ?? '' ) );
						$btn_url = $slide['button_link']['url'] ?? '';
						$btn_ext = ! empty( $slide['button_link']['is_external'] ) ? ' target="_blank"' : '';
						$btn_nf  = ! empty( $slide['button_link']['nofollow'] ) ? ' rel="nofollow"' : '';

						$slide_classes = 'charity-content-slide charity-content-slide--' . $layout;
						if ( 'split' === $layout ) {
							$slide_classes .= ' charity-content-slide--img-' . $img_pos;
						}
						?>
						<div class="swiper-slide">
							<div class="<?php echo esc_attr( $slide_classes ); ?>">
								<div class="charity-content-slide__media">
									<?php if ( $img_url ) : ?>
										<img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy">
									<?php endif; ?>
									<?php if ( 'split' !== $layout ) : ?>
										<div class="charity-content-slide__overlay"></div>
									<?php endif; ?>
								</div>
								<div class="charity-content-slide__content">
									<?php if ( $eyebrow ) : ?>
										<span class="charity-content-slide__eyebrow"><?php echo esc_html( $eyebrow ); ?></span>
									<?php endif; ?>
									<?php if ( $title ) : ?>
										<h3 class="charity-content-slide__title"><?php echo esc_html( $title ); ?></h3>
									<?php endif; ?>
									<?php if ( $desc ) : ?>
										<p class="charity-content-slide__desc"><?php echo esc_html( $desc ); ?></p>
									<?php endif; ?>
									<?php if ( $btn_txt ) : ?>
										<?php if ( $btn_url ) : ?>
											<a class="charity-content-slide__btn" href="<?php echo esc_url( $btn_url ); ?>"<?php echo $btn_ext . $btn_nf; ?>><?php echo esc_html( $btn_txt ); ?></a>
										<?php else : ?>
											<span class="charity-content-slide__btn"><?php echo esc_html( $btn_txt ); ?></span>
										<?php endif; ?>
									<?php endif; ?>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<?php if ( 'yes' === ( $s['show_navigation'] ?? 'yes' ) ) : ?>
				<button type="button" class="charity-slider__nav charity-slider__prev" aria-label="<?php esc_attr_e( 'Previous', 'charity' ); ?>">
					<?php $this->render_icon_or_default( $s['nav_prev_icon'] ?? [], $default_prev ); ?>
				</button>
				<button type="button" class="charity-slider__nav charity-slider__next" aria-label="<?php esc_attr_e( 'Next', 'charity' ); ?>">
					<?php $this->render_icon_or_default( $s['nav_next_icon'] ?? [], $default_next ); ?>
				</button>
			<?php endif; ?>

			<?php if ( 'yes' === ( $s['show_pagination'] ?? 'yes' ) ) : ?>
				<div class="swiper-pagination charity-slider__dots charity-slider__dots--<?php echo esc_attr( $dots_pos ); ?>"></div>
			<?php endif; ?>

		</div>
		<?php
	}
}
