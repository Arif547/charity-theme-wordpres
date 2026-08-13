<?php
/**
 * Elementor Widget: Timeline
 *
 * Vertical company/history timeline — Year | connecting line & dot | Card
 * (image + title + description) per item, with a per-item "Active /
 * Featured" state that highlights the year pill, dot ring and card.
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
use Elementor\Group_Control_Image_Size;

class Charity_Widget_Timeline extends Widget_Base {

	public function get_name()       { return 'charity_timeline'; }
	public function get_title()      { return __( 'Timeline', 'charity' ); }
	public function get_icon()       { return 'eicon-time-line'; }
	public function get_categories() { return [ 'charity-content' ]; }
	public function get_keywords()   { return [ 'timeline', 'history', 'story', 'milestone', 'charity' ]; }

	public function get_style_depends()  { return [ 'charity-timeline' ]; }
	public function get_script_depends() { return [ 'charity-timeline' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT: Items ═══════════════ */
		$this->start_controls_section( 'section_items', [
			'label' => __( 'Timeline Items', 'charity' ),
		] );

		$repeater = new Repeater();

		$repeater->add_control( 'year', [
			'label'   => __( 'Year / Label', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( '2024', 'charity' ),
		] );

		$repeater->add_control( 'title', [
			'label'   => __( 'Title', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Milestone Title', 'charity' ),
		] );

		$repeater->add_control( 'description', [
			'label'   => __( 'Description', 'charity' ),
			'type'    => Controls_Manager::TEXTAREA,
			'rows'    => 3,
			'default' => __( 'A short description of what happened at this point in the story.', 'charity' ),
		] );

		$repeater->add_control( 'show_image', [
			'label'   => __( 'Show Image', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$repeater->add_control( 'image', [
			'label'     => __( 'Image', 'charity' ),
			'type'      => Controls_Manager::MEDIA,
			'default'   => [ 'url' => Utils::get_placeholder_image_src() ],
			'condition' => [ 'show_image' => 'yes' ],
		] );

		$repeater->add_control( 'active', [
			'label'        => __( 'Mark As Active / Featured', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => '',
			'description'  => __( 'Highlights the year, dot and card for this item. Ignored when Active Mode is "On Scroll".', 'charity' ),
		] );

		$repeater->add_control( 'dot_icon', [
			'label'       => __( 'Dot Icon (optional)', 'charity' ),
			'type'        => Controls_Manager::ICONS,
			'description' => __( 'Shown inside the dot/ring. Leave empty for a plain dot.', 'charity' ),
		] );

		$this->add_control( 'items', [
			'label'       => __( 'Items', 'charity' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'title_field' => '{{{ year }}} — {{{ title }}}',
			'default'     => [
				[
					'year'        => '2010',
					'title'       => __( 'Company Started', 'charity' ),
					'description' => __( 'We started with a simple goal: make things easier, clearer, and more personal for every customer.', 'charity' ),
					'active'      => 'yes',
				],
				[
					'year'        => '2015',
					'title'       => __( 'First Product Launched', 'charity' ),
					'description' => __( 'We launched our first product with a small, trusted team, flexible support, and carefully chosen partners.', 'charity' ),
					'active'      => '',
				],
				[
					'year'        => '2020',
					'title'       => __( 'Service Improved', 'charity' ),
					'description' => __( 'We expanded our reach across new markets, added more products, and improved support for different customer needs.', 'charity' ),
					'active'      => '',
				],
				[
					'year'        => '2025',
					'title'       => __( 'Trusted by Thousands', 'charity' ),
					'description' => __( 'We grew into a trusted partner, known for reliable service and a great customer experience.', 'charity' ),
					'active'      => '',
				],
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Layout ═══════════════ */
		$this->start_controls_section( 'section_layout', [
			'label' => __( 'Layout', 'charity' ),
		] );

		$this->add_control( 'show_year', [
			'label'   => __( 'Show Year Column', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'show_connector', [
			'label'   => __( 'Show Line & Dot', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'active_mode', [
			'label'       => __( 'Active Mode', 'charity' ),
			'type'        => Controls_Manager::SELECT,
			'options'     => [
				'manual' => __( 'Manual (per item toggle)', 'charity' ),
				'scroll' => __( 'On Scroll (auto highlight)', 'charity' ),
			],
			'default'     => 'manual',
			'description' => __( 'On Scroll: while scrolling, the item closest to the middle of the screen becomes active automatically — colors change as you scroll.', 'charity' ),
			'separator'   => 'before',
		] );

		$charity_tl_size_options = [];
		foreach ( get_intermediate_image_sizes() as $charity_tl_size ) {
			$charity_tl_size_options[ $charity_tl_size ] = ucwords( str_replace( [ '-', '_' ], ' ', $charity_tl_size ) );
		}
		$charity_tl_size_options['full'] = __( 'Full Size (original)', 'charity' );

		$this->add_control( 'image_size', [
			'label'       => __( 'Image Resolution', 'charity' ),
			'type'        => Controls_Manager::SELECT,
			'options'     => $charity_tl_size_options,
			'default'     => 'medium',
			'description' => __( 'Pick a size close to the actual thumbnail size (Image → Width/Height in Style) for the sharpest, fastest-loading result. "Full Size" loads the original uploaded file.', 'charity' ),
			'separator'   => 'before',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Layout Spacing ═══════════════ */
		$this->start_controls_section( 'section_spacing_style', [
			'label' => __( 'Layout Spacing', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'year_col_width', [
			'label'          => __( 'Year Column Width', 'charity' ),
			'type'           => Controls_Manager::SLIDER,
			'size_units'     => [ 'px', '%', 'custom' ],
			'range'          => [ 'px' => [ 'min' => 40, 'max' => 220 ] ],
			'default'        => [ 'size' => 100, 'unit' => 'px' ],
			'tablet_default' => [ 'size' => 90, 'unit' => 'px' ],
			'mobile_default' => [ 'size' => 64, 'unit' => 'px' ],
			'description'    => __( 'On narrow screens, a smaller value (e.g. 60–70px) keeps room for the card text. Use the responsive icon above to set it per device.', 'charity' ),
			'selectors'      => [
				'{{WRAPPER}} .charity-tl' => '--tl-year-w: {{SIZE}}{{UNIT}};',
			],
			'condition'      => [ 'show_year' => 'yes' ],
		] );

		$this->add_responsive_control( 'line_col_width', [
			'label'      => __( 'Line Column Width', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 100 ] ],
			'default'    => [ 'size' => 40, 'unit' => 'px' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-tl' => '--tl-line-w: {{SIZE}}{{UNIT}};',
			],
			'condition'  => [ 'show_connector' => 'yes' ],
		] );

		$this->add_responsive_control( 'column_gap', [
			'label'      => __( 'Gap Between Columns', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => [ 'size' => 24, 'unit' => 'px' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-tl__item' => 'column-gap: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'row_gap', [
			'label'      => __( 'Gap Between Items', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'    => [ 'size' => 32, 'unit' => 'px' ],
			'description' => __( 'The connecting line automatically stretches through this gap so it never breaks.', 'charity' ),
			'selectors'  => [
				'{{WRAPPER}} .charity-tl' => '--tl-row-gap: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Year ═══════════════ */
		$this->start_controls_section( 'section_year_style', [
			'label'     => __( 'Year', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_year' => 'yes' ],
		] );

		$this->add_responsive_control( 'year_align', [
			'label'     => __( 'Alignment', 'charity' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start' => [ 'title' => __( 'Left', 'charity' ), 'icon' => 'eicon-text-align-left' ],
				'center'     => [ 'title' => __( 'Center', 'charity' ), 'icon' => 'eicon-text-align-center' ],
				'flex-end'   => [ 'title' => __( 'Right', 'charity' ), 'icon' => 'eicon-text-align-right' ],
			],
			'default'   => 'flex-start',
			'selectors' => [
				'{{WRAPPER}} .charity-tl__year' => 'justify-content: {{VALUE}};',
			],
		] );

		$this->start_controls_tabs( 'year_tabs' );

		$this->start_controls_tab( 'year_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'year_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d2327',
			'selectors' => [ '{{WRAPPER}} .charity-tl__year' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'year_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-tl__year' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'year_border',
			'selector' => '{{WRAPPER}} .charity-tl__year',
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'year_shadow',
			'selector' => '{{WRAPPER}} .charity-tl__year',
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'year_tab_active', [ 'label' => __( 'Active', 'charity' ) ] );

		$this->add_control( 'year_color_active', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-tl__item--active .charity-tl__year' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'year_bg_active', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#f2f2f2',
			'selectors' => [ '{{WRAPPER}} .charity-tl__item--active .charity-tl__year' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'year_border_active',
			'selector' => '{{WRAPPER}} .charity-tl__item--active .charity-tl__year',
			'fields_options' => [
				'color' => [ 'default' => '#d9d9d9' ],
				'width' => [ 'default' => [ 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1', 'unit' => 'px' ] ],
			],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'year_shadow_active',
			'selector' => '{{WRAPPER}} .charity-tl__item--active .charity-tl__year',
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'year_typography',
			'selector' => '{{WRAPPER}} .charity-tl__year',
			'separator' => 'before',
		] );

		$this->add_responsive_control( 'year_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%', 'custom' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-tl__year' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'year_radius', [
			'label'      => __( 'Border Radius', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%', 'custom' ],
			'default'    => [ 'top' => '999', 'right' => '999', 'bottom' => '999', 'left' => '999', 'unit' => 'px', 'isLinked' => true ],
			'selectors'  => [
				'{{WRAPPER}} .charity-tl__year' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Line & Dot ═══════════════ */
		$this->start_controls_section( 'section_line_style', [
			'label'     => __( 'Connecting Line', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_connector' => 'yes' ],
		] );

		$this->add_control( 'line_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#e0e5e2',
			'selectors' => [ '{{WRAPPER}} .charity-tl__line::before' => 'border-color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'line_width', [
			'label'      => __( 'Thickness', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 8 ] ],
			'default'    => [ 'size' => 1, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-tl__line::before' => 'border-left-width: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'line_dash', [
			'label'     => __( 'Style', 'charity' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [
				'solid'  => __( 'Solid', 'charity' ),
				'dashed' => __( 'Dashed', 'charity' ),
				'dotted' => __( 'Dotted', 'charity' ),
			],
			'default'   => 'solid',
			'selectors' => [ '{{WRAPPER}} .charity-tl__line::before' => 'border-left-style: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'dot_offset', [
			'label'       => __( 'Dot / Line Vertical Position', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', 'custom' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'     => [ 'size' => 10, 'unit' => 'px' ],
			'description' => __( 'How far from the top of each item the dot sits (the line start/end follows it).', 'charity' ),
			'selectors'   => [ '{{WRAPPER}} .charity-tl' => '--tl-dot-top: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'line_extend_top', [
			'label'       => __( 'Line Extend Above (first item)', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', 'custom' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'     => [ 'size' => 0, 'unit' => 'px' ],
			'description' => __( 'Stretches the line upward past the first dot.', 'charity' ),
			'selectors'   => [ '{{WRAPPER}} .charity-tl' => '--tl-ext-top: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'line_extend_bottom', [
			'label'       => __( 'Line Extend Below (last item)', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', 'custom' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'     => [ 'size' => 0, 'unit' => 'px' ],
			'description' => __( 'Stretches the line downward past the last dot.', 'charity' ),
			'selectors'   => [ '{{WRAPPER}} .charity-tl' => '--tl-ext-bottom: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Dot ═══════════════ */
		$this->start_controls_section( 'section_dot_style', [
			'label'     => __( 'Dot', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_connector' => 'yes' ],
		] );

		$this->add_responsive_control( 'dot_size', [
			'label'      => __( 'Size', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 4, 'max' => 30 ] ],
			'default'    => [ 'size' => 10, 'unit' => 'px' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-tl__dot' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'dot_radius', [
			'label'      => __( 'Border Radius', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 50 ], '%' => [ 'min' => 0, 'max' => 50 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ '{{WRAPPER}} .charity-tl__dot' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'dot_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#a9b3ae',
			'selectors' => [ '{{WRAPPER}} .charity-tl__dot' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'dot_color_active', [
			'label'     => __( 'Active Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-tl__item--active .charity-tl__dot' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'dot_size_active', [
			'label'      => __( 'Active Size', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 4, 'max' => 34 ] ],
			'default'    => [ 'size' => 14, 'unit' => 'px' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-tl__item--active .charity-tl__dot' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Active Ring ═══════════════ */
		$this->start_controls_section( 'section_ring_style', [
			'label'     => __( 'Active Ring', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_connector' => 'yes' ],
		] );

		$this->add_control( 'dot_ring_show', [
			'label'     => __( 'Show Ring On Active Dot', 'charity' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
		] );

		$this->add_responsive_control( 'dot_ring_gap', [
			'label'       => __( 'Ring Gap (space between dot and ring)', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', 'custom' ],
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 24 ] ],
			'default'     => [ 'size' => 4, 'unit' => 'px' ],
			'condition'   => [ 'dot_ring_show' => 'yes' ],
			'selectors'   => [ '{{WRAPPER}} .charity-tl__item--active .charity-tl__dot' => '--tl-ring-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'dot_ring_gap_color', [
			'label'       => __( 'Ring Gap Color', 'charity' ),
			'type'        => Controls_Manager::COLOR,
			'default'     => '#ffffff',
			'description' => __( 'Usually the section background color — creates the "detached ring" look.', 'charity' ),
			'condition'   => [ 'dot_ring_show' => 'yes' ],
			'selectors'   => [ '{{WRAPPER}} .charity-tl__item--active .charity-tl__dot' => '--tl-ring-gap-color: {{VALUE}};' ],
		] );

		$this->add_control( 'dot_ring_color', [
			'label'     => __( 'Ring Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(11,110,84,0.25)',
			'condition' => [ 'dot_ring_show' => 'yes' ],
			'selectors' => [ '{{WRAPPER}} .charity-tl__item--active .charity-tl__dot' => '--tl-ring-color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'dot_ring_size', [
			'label'      => __( 'Ring Thickness', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 2, 'max' => 20 ] ],
			'default'    => [ 'size' => 6, 'unit' => 'px' ],
			'condition'  => [ 'dot_ring_show' => 'yes' ],
			'selectors'  => [ '{{WRAPPER}} .charity-tl__item--active .charity-tl__dot' => '--tl-ring-size: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Dot Icon ═══════════════ */
		$this->start_controls_section( 'section_dot_icon_style', [
			'label'     => __( 'Dot Icon', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_connector' => 'yes' ],
		] );

		$this->add_control( 'dot_icon_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => __( 'Tip: the icon is clipped to the dot circle, so keep Icon Size a little smaller than the dot\'s own Size above.', 'charity' ),
			'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
		] );

		$this->add_control( 'dot_icon_color', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [
				'{{WRAPPER}} .charity-tl__dot'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-tl__dot svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
			],
		] );

		$this->add_control( 'dot_icon_color_active', [
			'label'     => __( 'Icon Color (Active)', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [
				'{{WRAPPER}} .charity-tl__item--active .charity-tl__dot'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-tl__item--active .charity-tl__dot svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
			],
		] );

		$this->add_responsive_control( 'dot_icon_size', [
			'label'      => __( 'Icon Size', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 4, 'max' => 30 ] ],
			'default'    => [ 'size' => 6, 'unit' => 'px' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-tl__dot svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-tl__dot i'   => 'font-size: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'dot_icon_size_active', [
			'label'       => __( 'Icon Size (Active)', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', 'custom' ],
			'range'       => [ 'px' => [ 'min' => 4, 'max' => 34 ] ],
			'default'     => [ 'size' => 9, 'unit' => 'px' ],
			'description' => __( 'Grows with the bigger active dot so the icon stays in proportion.', 'charity' ),
			'selectors'   => [
				'{{WRAPPER}} .charity-tl__item--active .charity-tl__dot svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-tl__item--active .charity-tl__dot i'   => 'font-size: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Active Dot Shadow ═══════════════ */
		$this->start_controls_section( 'section_dot_shadow_style', [
			'label'     => __( 'Active Dot Shadow', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_connector' => 'yes' ],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'        => 'dot_shadow_active',
			'selector'    => '{{WRAPPER}} .charity-tl__item--active .charity-tl__dot::after',
			'description' => __( 'A separate glow layer — works independently of the Active Ring, so both can be used together.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Card ═══════════════ */
		$this->start_controls_section( 'section_card_style', [
			'label' => __( 'Card', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->start_controls_tabs( 'card_tabs' );

		$this->start_controls_tab( 'card_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'card_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-tl__card' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'card_border',
			'selector' => '{{WRAPPER}} .charity-tl__card',
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'card_shadow',
			'selector' => '{{WRAPPER}} .charity-tl__card',
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'card_tab_active', [ 'label' => __( 'Active', 'charity' ) ] );

		$this->add_control( 'card_bg_active', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#f2f2f2',
			'selectors' => [ '{{WRAPPER}} .charity-tl__item--active .charity-tl__card' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'card_border_active',
			'selector' => '{{WRAPPER}} .charity-tl__item--active .charity-tl__card',
			'fields_options' => [
				'color' => [ 'default' => '#d9d9d9' ],
				'width' => [ 'default' => [ 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1', 'unit' => 'px' ] ],
			],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'card_shadow_active',
			'selector' => '{{WRAPPER}} .charity-tl__item--active .charity-tl__card',
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control( 'card_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%', 'custom' ],
			'default'    => [ 'top' => '16', 'right' => '16', 'bottom' => '16', 'left' => '16', 'unit' => 'px', 'isLinked' => true ],
			'separator'  => 'before',
			'selectors'  => [
				'{{WRAPPER}} .charity-tl__card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'card_radius', [
			'label'      => __( 'Border Radius', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%', 'custom' ],
			'default'    => [ 'top' => '14', 'right' => '14', 'bottom' => '14', 'left' => '14', 'unit' => 'px', 'isLinked' => true ],
			'selectors'  => [
				'{{WRAPPER}} .charity-tl__card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'card_content_gap', [
			'label'      => __( 'Gap Between Image And Text', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 50 ] ],
			'default'    => [ 'size' => 16, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-tl__card' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'card_margin', [
			'label'      => __( 'Margin', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%', 'custom' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-tl__card' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Image ═══════════════ */
		$this->start_controls_section( 'section_image_style', [
			'label' => __( 'Image', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'image_width', [
			'label'      => __( 'Width', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 40, 'max' => 260 ] ],
			'default'    => [ 'size' => 100, 'unit' => 'px' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-tl__image' => 'width: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'image_height', [
			'label'      => __( 'Height', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 40, 'max' => 260 ] ],
			'default'    => [ 'size' => 80, 'unit' => 'px' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-tl__image' => 'height: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'image_radius', [
			'label'      => __( 'Border Radius', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%', 'custom' ],
			'default'    => [ 'top' => '10', 'right' => '10', 'bottom' => '10', 'left' => '10', 'unit' => 'px', 'isLinked' => true ],
			'selectors'  => [
				'{{WRAPPER}} .charity-tl__image' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; overflow: hidden;',
			],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'image_border',
			'selector' => '{{WRAPPER}} .charity-tl__image',
		] );

		$this->add_control( 'image_fit', [
			'label'     => __( 'Object Fit', 'charity' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [
				'cover'   => __( 'Cover', 'charity' ),
				'contain' => __( 'Contain', 'charity' ),
				'fill'    => __( 'Fill', 'charity' ),
			],
			'default'   => 'cover',
			'separator' => 'before',
			'selectors' => [
				'{{WRAPPER}} .charity-tl__image img' => 'object-fit: {{VALUE}};',
			],
		] );

		$this->add_control( 'image_position', [
			'label'     => __( 'Object Position', 'charity' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [
				'center center' => __( 'Center Center', 'charity' ),
				'top center'    => __( 'Top Center', 'charity' ),
				'bottom center' => __( 'Bottom Center', 'charity' ),
				'center left'   => __( 'Center Left', 'charity' ),
				'center right'  => __( 'Center Right', 'charity' ),
				'top left'      => __( 'Top Left', 'charity' ),
				'top right'     => __( 'Top Right', 'charity' ),
				'bottom left'   => __( 'Bottom Left', 'charity' ),
				'bottom right'  => __( 'Bottom Right', 'charity' ),
			],
			'default'   => 'center center',
			'condition' => [ 'image_fit!' => 'fill' ],
			'selectors' => [
				'{{WRAPPER}} .charity-tl__image img' => 'object-position: {{VALUE}};',
			],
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
			'default'   => '#1d2327',
			'selectors' => [ '{{WRAPPER}} .charity-tl__title' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'title_typography',
			'selector' => '{{WRAPPER}} .charity-tl__title',
		] );

		$this->add_responsive_control( 'title_gap', [
			'label'      => __( 'Gap Below Title', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => [ 'size' => 8, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-tl__title' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Description ═══════════════ */
		$this->start_controls_section( 'section_desc_style', [
			'label' => __( 'Description', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'desc_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#6e7781',
			'selectors' => [ '{{WRAPPER}} .charity-tl__desc' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'desc_typography',
			'selector' => '{{WRAPPER}} .charity-tl__desc',
		] );

		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = ! empty( $s['items'] ) && is_array( $s['items'] ) ? $s['items'] : [];

		$show_year = ! empty( $s['show_year'] ) && 'yes' === $s['show_year'];
		$show_conn = ! empty( $s['show_connector'] ) && 'yes' === $s['show_connector'];

		$wrap_class = 'charity-tl';
		if ( ! $show_year ) {
			$wrap_class .= ' charity-tl--no-year';
		}
		if ( ! $show_conn ) {
			$wrap_class .= ' charity-tl--no-line';
		}
		if ( ! isset( $s['dot_ring_show'] ) || 'yes' === $s['dot_ring_show'] ) {
			$wrap_class .= ' charity-tl--ring';
		}

		$scroll_mode = isset( $s['active_mode'] ) && 'scroll' === $s['active_mode'];

		echo '<div class="' . esc_attr( $wrap_class ) . '" data-active-mode="' . ( $scroll_mode ? 'scroll' : 'manual' ) . '">';

		foreach ( $items as $item ) {
			// In scroll mode the JS decides the active item, not the toggles.
			$active     = ! $scroll_mode && ! empty( $item['active'] ) && 'yes' === $item['active'];
			$item_class = 'charity-tl__item' . ( $active ? ' charity-tl__item--active' : '' );

			echo '<div class="' . esc_attr( $item_class ) . '">';

			if ( $show_year ) {
				echo '<div class="charity-tl__year">' . esc_html( isset( $item['year'] ) ? $item['year'] : '' ) . '</div>';
			}

			if ( $show_conn ) {
				echo '<div class="charity-tl__line"><span class="charity-tl__dot"><span class="charity-tl__dot-inner">';
				if ( ! empty( $item['dot_icon']['value'] ) ) {
					Icons_Manager::render_icon( $item['dot_icon'], [ 'aria-hidden' => 'true' ] );
				}
				echo '</span></span></div>';
			}

			echo '<div class="charity-tl__card">';

			$show_image = ! isset( $item['show_image'] ) || 'yes' === $item['show_image'];
			if ( $show_image && ! empty( $item['image']['url'] ) ) {
				$img_url = $item['image']['url'];
				$img_alt = '';

				if ( ! empty( $item['image']['id'] ) ) {
					// Use the chosen registered size instead of the (often huge)
					// original upload — fixes low-quality/oversized thumbnails.
					$requested_size = isset( $s['image_size'] ) ? $s['image_size'] : 'medium';
					$sized_url      = wp_get_attachment_image_url( $item['image']['id'], $requested_size );
					if ( $sized_url ) {
						$img_url = $sized_url;
					}
					$img_alt = get_post_meta( $item['image']['id'], '_wp_attachment_image_alt', true );
				}

				if ( '' === $img_alt ) {
					$img_alt = isset( $item['title'] ) ? $item['title'] : '';
				}

				echo '<div class="charity-tl__image"><img src="' . esc_url( $img_url ) . '" alt="' . esc_attr( $img_alt ) . '" loading="lazy"></div>';
			}

			echo '<div class="charity-tl__body">';
			if ( ! empty( $item['title'] ) ) {
				echo '<h3 class="charity-tl__title">' . esc_html( $item['title'] ) . '</h3>';
			}
			if ( ! empty( $item['description'] ) ) {
				echo '<p class="charity-tl__desc">' . esc_html( $item['description'] ) . '</p>';
			}
			echo '</div>'; // .charity-tl__body

			echo '</div>'; // .charity-tl__card
			echo '</div>'; // .charity-tl__item
		}

		echo '</div>'; // .charity-tl
	}
}
