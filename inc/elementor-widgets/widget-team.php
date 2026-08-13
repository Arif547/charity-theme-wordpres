<?php
/**
 * Elementor Widget: Team Members
 *
 * Grid of team member cards — photo with a name/role info card that can
 * overlap a corner of the image (like the reference design) or sit
 * fully below it, plus per-member social links that can show on hover
 * or always be visible.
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
use Elementor\Group_Control_Background;

class Charity_Widget_Team extends Widget_Base {

	public function get_name()       { return 'charity_team'; }
	public function get_title()      { return __( 'Team Members', 'charity' ); }
	public function get_icon()       { return 'eicon-person'; }
	public function get_categories() { return [ 'charity-content' ]; }
	public function get_keywords()   { return [ 'team', 'staff', 'guide', 'member', 'people', 'charity' ]; }

	public function get_style_depends() { return [ 'charity-team' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT: Members ═══════════════ */
		$this->start_controls_section( 'section_members', [
			'label' => __( 'Team Members', 'charity' ),
		] );

		$social_repeater = new Repeater();

		$social_repeater->add_control( 'icon', [
			'label'   => __( 'Icon', 'charity' ),
			'type'    => Controls_Manager::ICONS,
			'default' => [ 'value' => 'fab fa-facebook-f', 'library' => 'fa-brands' ],
		] );

		$social_repeater->add_control( 'url', [
			'label'       => __( 'Link', 'charity' ),
			'type'        => Controls_Manager::URL,
			'placeholder' => 'https://…',
			'default'     => [ 'url' => '#' ],
		] );

		$repeater = new Repeater();

		$repeater->add_control( 'image', [
			'label'   => __( 'Photo', 'charity' ),
			'type'    => Controls_Manager::MEDIA,
			'default' => [ 'url' => Utils::get_placeholder_image_src() ],
		] );

		$repeater->add_control( 'name', [
			'label'   => __( 'Name', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Team Member', 'charity' ),
		] );

		$repeater->add_control( 'role', [
			'label'   => __( 'Role / Position', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Position', 'charity' ),
		] );

		$repeater->add_control( 'socials', [
			'label'       => __( 'Social Links', 'charity' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $social_repeater->get_controls(),
			'title_field' => '{{{ icon.value }}}',
			'default'     => [
				[ 'icon' => [ 'value' => 'fab fa-facebook-f', 'library' => 'fa-brands' ] ],
				[ 'icon' => [ 'value' => 'fab fa-instagram', 'library' => 'fa-brands' ] ],
			],
		] );

		$this->add_control( 'members', [
			'label'       => __( 'Members', 'charity' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'title_field' => '{{{ name }}}',
			'default'     => [
				[ 'name' => __( 'Charlie Bator', 'charity' ), 'role' => __( 'CEO, Founder', 'charity' ) ],
				[ 'name' => __( 'Talan Franci', 'charity' ), 'role' => __( 'Team Member', 'charity' ) ],
				[ 'name' => __( 'Miracle Saris', 'charity' ), 'role' => __( 'Team Member', 'charity' ) ],
				[ 'name' => __( 'Jakob Baptista', 'charity' ), 'role' => __( 'Team Member', 'charity' ) ],
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Layout ═══════════════ */
		$this->start_controls_section( 'section_layout', [
			'label' => __( 'Layout', 'charity' ),
		] );

		$this->add_responsive_control( 'columns', [
			'label'   => __( 'Columns', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6',
			],
			'default'           => '4',
			'tablet_default'    => '2',
			'mobile_default'    => '1',
			'selectors' => [
				'{{WRAPPER}} .charity-team' => '--team-cols: {{VALUE}};',
			],
		] );

		$this->add_responsive_control( 'gap', [
			'label'      => __( 'Gap', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => [ 'size' => 24, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-team' => '--team-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$charity_team_size_options = [];
		foreach ( get_intermediate_image_sizes() as $charity_team_size ) {
			$charity_team_size_options[ $charity_team_size ] = ucwords( str_replace( [ '-', '_' ], ' ', $charity_team_size ) );
		}
		$charity_team_size_options['full'] = __( 'Full Size (original)', 'charity' );

		$this->add_control( 'image_size', [
			'label'       => __( 'Image Resolution', 'charity' ),
			'type'        => Controls_Manager::SELECT,
			'options'     => $charity_team_size_options,
			'default'     => 'medium',
			'description' => __( 'Pick a size close to the actual display size for the sharpest, fastest-loading photos. Width/Height/Object Fit are in the Style tab → Image.', 'charity' ),
		] );

		$this->add_control( 'info_position', [
			'label'        => __( 'Info Card Position', 'charity' ),
			'type'         => Controls_Manager::SELECT,
			'options'      => [
				'overlay-bottom-left'   => __( 'Overlap Image — Bottom Left', 'charity' ),
				'overlay-bottom-center' => __( 'Overlap Image — Bottom Center', 'charity' ),
				'overlay-bottom-right'  => __( 'Overlap Image — Bottom Right', 'charity' ),
				'below'                 => __( 'Below Image', 'charity' ),
			],
			'default'      => 'overlay-bottom-left',
			'prefix_class' => 'charity-team--pos-',
		] );

		$this->add_control( 'show_socials', [
			'label'     => __( 'Show Social Icons', 'charity' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );

		$this->add_control( 'social_display', [
			'label'        => __( 'Social Icons Display', 'charity' ),
			'type'         => Controls_Manager::SELECT,
			'options'      => [
				'hover'  => __( 'Show On Image Hover', 'charity' ),
				'always' => __( 'Always Visible (in card)', 'charity' ),
			],
			'default'      => 'hover',
			'condition'    => [ 'show_socials' => 'yes' ],
			'prefix_class' => 'charity-team--social-',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Image ═══════════════ */
		$this->start_controls_section( 'section_image_style', [
			'label' => __( 'Image', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'image_width', [
			'label'       => __( 'Width', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', '%', 'custom' ],
			'range'       => [ '%' => [ 'min' => 20, 'max' => 100 ], 'px' => [ 'min' => 80, 'max' => 600 ] ],
			'description' => __( 'Leave empty for full column width (100%). Larger values are automatically capped to the card\'s own width — the image can never overflow the grid.', 'charity' ),
			'selectors'   => [
				'{{WRAPPER}} .charity-team__media' => 'width: {{SIZE}}{{UNIT}}; margin-left: auto; margin-right: auto;',
			],
		] );

		$this->add_responsive_control( 'image_height', [
			'label'      => __( 'Height', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'vh', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 80, 'max' => 600 ] ],
			'default'    => [ 'size' => 320, 'unit' => 'px' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-team__media' => 'height: {{SIZE}}{{UNIT}};',
			],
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
			'selectors' => [
				'{{WRAPPER}} .charity-team__image' => 'object-fit: {{VALUE}};',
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
				'{{WRAPPER}} .charity-team__image' => 'object-position: {{VALUE}};',
			],
		] );

		$this->add_responsive_control( 'image_radius', [
			'label'      => __( 'Border Radius', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%', 'custom' ],
			'default'    => [ 'top' => '16', 'right' => '16', 'bottom' => '16', 'left' => '16', 'unit' => 'px', 'isLinked' => true ],
			'separator'  => 'before',
			'selectors'  => [
				'{{WRAPPER}} .charity-team__media' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );

		$this->add_control( 'hover_zoom', [
			'label'     => __( 'Zoom Image On Hover', 'charity' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );

		$this->add_responsive_control( 'hover_zoom_scale', [
			'label'     => __( 'Zoom Amount', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 100, 'max' => 140 ] ],
			'default'   => [ 'size' => 108 ],
			'condition' => [ 'hover_zoom' => 'yes' ],
			'selectors' => [
				'{{WRAPPER}} .charity-team__item:hover .charity-team__image' => 'transform: scale( calc( {{SIZE}} / 100 ) );',
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Info Card ═══════════════ */
		$this->start_controls_section( 'section_card_style', [
			'label' => __( 'Info Card', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'card_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-team__info' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'card_border',
			'selector' => '{{WRAPPER}} .charity-team__info',
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'card_shadow',
			'selector' => '{{WRAPPER}} .charity-team__info',
		] );

		$this->add_responsive_control( 'card_radius', [
			'label'      => __( 'Border Radius', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%', 'custom' ],
			'default'    => [ 'top' => '14', 'right' => '14', 'bottom' => '14', 'left' => '14', 'unit' => 'px', 'isLinked' => true ],
			'selectors'  => [
				'{{WRAPPER}} .charity-team__info' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'card_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%', 'custom' ],
			'default'    => [ 'top' => '16', 'right' => '20', 'bottom' => '16', 'left' => '20', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [
				'{{WRAPPER}} .charity-team__info' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );

		$this->add_control( 'card_inset_heading', [
			'label'     => __( 'Overlap Position', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_responsive_control( 'card_inset_x', [
			'label'       => __( 'Distance From Edge', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', '%', 'custom' ],
			'range'       => [ 'px' => [ 'min' => -40, 'max' => 60 ] ],
			'default'     => [ 'size' => 16, 'unit' => 'px' ],
			'description' => __( 'Negative values push the card further outside the image (past the edge). Only applies to "Overlap Image" positions.', 'charity' ),
			'selectors'   => [ '{{WRAPPER}} .charity-team' => '--team-card-x: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'card_inset_y', [
			'label'       => __( 'Distance From Bottom (gap)', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', '%', 'custom' ],
			'range'       => [ 'px' => [ 'min' => -40, 'max' => 60 ] ],
			'default'     => [ 'size' => 16, 'unit' => 'px' ],
			'description' => __( 'This is the small gap between the card and the image edge.', 'charity' ),
			'selectors'   => [ '{{WRAPPER}} .charity-team' => '--team-card-y: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'card_width', [
			'label'       => __( 'Card Width', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', '%', 'custom' ],
			'range'       => [ '%' => [ 'min' => 20, 'max' => 100 ], 'px' => [ 'min' => 80, 'max' => 600 ] ],
			'description' => __( 'Leave empty to fit the text. Set to 100% to match the image width (it will still respect "Distance From Edge" as a side gap).', 'charity' ),
			'selectors'   => [
				'{{WRAPPER}} .charity-team__info' => 'width: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'card_gap_below', [
			'label'     => __( 'Gap From Image', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'custom' ],
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 16, 'unit' => 'px' ],
			'description' => __( 'Only applies to "Below Image" position.', 'charity' ),
			'selectors' => [ '{{WRAPPER}} .charity-team' => '--team-card-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Name ═══════════════ */
		$this->start_controls_section( 'section_name_style', [
			'label' => __( 'Name', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'name_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d2327',
			'selectors' => [ '{{WRAPPER}} .charity-team__name' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'name_typography',
			'selector' => '{{WRAPPER}} .charity-team__name',
		] );

		$this->add_responsive_control( 'name_gap', [
			'label'      => __( 'Gap Below Name', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => [ 'size' => 4, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-team__name' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Role ═══════════════ */
		$this->start_controls_section( 'section_role_style', [
			'label' => __( 'Role', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'role_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#6e7781',
			'selectors' => [ '{{WRAPPER}} .charity-team__role' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'role_typography',
			'selector' => '{{WRAPPER}} .charity-team__role',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Social Icons ═══════════════ */
		$this->start_controls_section( 'section_social_style', [
			'label'     => __( 'Social Icons', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_socials' => 'yes' ],
		] );

		$this->add_control( 'social_overlay_heading', [
			'label'     => __( 'Hover Overlay', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'condition' => [ 'social_display' => 'hover' ],
		] );

		$this->add_control( 'social_overlay_bg', [
			'label'     => __( 'Overlay Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(26,26,26,0.75)',
			'condition' => [ 'social_display' => 'hover' ],
			'selectors' => [ '{{WRAPPER}} .charity-team__social--overlay' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'social_gap', [
			'label'      => __( 'Gap Between Icons', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => [ 'size' => 10, 'unit' => 'px' ],
			'separator'  => 'before',
			'selectors'  => [ '{{WRAPPER}} .charity-team__social' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'social_size', [
			'label'      => __( 'Icon Box Size', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 20, 'max' => 60 ] ],
			'default'    => [ 'size' => 34, 'unit' => 'px' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-team__social-link' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'social_icon_size', [
			'label'      => __( 'Icon Size', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 8, 'max' => 30 ] ],
			'default'    => [ 'size' => 14, 'unit' => 'px' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-team__social-link svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-team__social-link i'   => 'font-size: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'social_radius', [
			'label'      => __( 'Border Radius', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 50 ], '%' => [ 'min' => 0, 'max' => 50 ] ],
			'default'    => [ 'size' => 50, 'unit' => '%' ],
			'selectors'  => [ '{{WRAPPER}} .charity-team__social-link' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->start_controls_tabs( 'social_tabs' );

		$this->start_controls_tab( 'social_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'social_color', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [
				'{{WRAPPER}} .charity-team__social-link'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-team__social-link svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
			],
		] );

		$this->add_control( 'social_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-team__social-link' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'social_border',
			'selector' => '{{WRAPPER}} .charity-team__social-link',
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'social_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'social_color_hover', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [
				'{{WRAPPER}} .charity-team__social-link:hover'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-team__social-link:hover svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
			],
		] );

		$this->add_control( 'social_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-team__social-link:hover' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'social_border_color_hover', [
			'label'     => __( 'Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-team__social-link:hover' => 'border-color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	protected function render() {
		$s            = $this->get_settings_for_display();
		$members      = ! empty( $s['members'] ) && is_array( $s['members'] ) ? $s['members'] : [];
		$show_socials = ! isset( $s['show_socials'] ) || 'yes' === $s['show_socials'];
		$social_display = $show_socials
			? ( isset( $s['social_display'] ) ? $s['social_display'] : 'hover' )
			: 'none';

		echo '<div class="charity-team">';

		foreach ( $members as $member ) {
			echo '<div class="charity-team__item">';

			echo '<div class="charity-team__media">';

			if ( ! empty( $member['image']['url'] ) ) {
				$img_url = $member['image']['url'];
				$img_alt = '';

				if ( ! empty( $member['image']['id'] ) ) {
					// Use the chosen registered size instead of the (often huge)
					// original upload — sharper, faster-loading thumbnails.
					$requested_size = isset( $s['image_size'] ) ? $s['image_size'] : 'medium';
					$sized_url      = wp_get_attachment_image_url( $member['image']['id'], $requested_size );
					if ( $sized_url ) {
						$img_url = $sized_url;
					}
					$img_alt = get_post_meta( $member['image']['id'], '_wp_attachment_image_alt', true );
				}

				if ( '' === $img_alt ) {
					$img_alt = isset( $member['name'] ) ? $member['name'] : '';
				}

				echo '<img class="charity-team__image" src="' . esc_url( $img_url ) . '" alt="' . esc_attr( $img_alt ) . '" loading="lazy">';
			}

			if ( 'hover' === $social_display && ! empty( $member['socials'] ) ) {
				echo '<div class="charity-team__social charity-team__social--overlay">';
				$this->render_socials( $member['socials'] );
				echo '</div>';
			}

			echo '</div>'; // .charity-team__media

			echo '<div class="charity-team__info">';
			if ( ! empty( $member['name'] ) ) {
				echo '<h3 class="charity-team__name">' . esc_html( $member['name'] ) . '</h3>';
			}
			if ( ! empty( $member['role'] ) ) {
				echo '<p class="charity-team__role">' . esc_html( $member['role'] ) . '</p>';
			}
			if ( 'always' === $social_display && ! empty( $member['socials'] ) ) {
				echo '<div class="charity-team__social charity-team__social--inline">';
				$this->render_socials( $member['socials'] );
				echo '</div>';
			}
			echo '</div>'; // .charity-team__info

			echo '</div>'; // .charity-team__item
		}

		echo '</div>'; // .charity-team
	}

	private function render_socials( $socials ) {
		foreach ( $socials as $social ) {
			if ( empty( $social['icon']['value'] ) ) {
				continue;
			}
			$url    = ! empty( $social['url']['url'] ) ? $social['url']['url'] : '#';
			$target = ! empty( $social['url']['is_external'] ) ? ' target="_blank"' : '';
			$nofollow = ! empty( $social['url']['nofollow'] ) ? ' rel="nofollow"' : '';

			echo '<a class="charity-team__social-link" href="' . esc_url( $url ) . '"' . $target . $nofollow . '>';
			Icons_Manager::render_icon( $social['icon'], [ 'aria-hidden' => 'true' ] );
			echo '</a>';
		}
	}
}
