<?php
/**
 * Charity Nav Menu widget — WordPress menu with dropdown submenus,
 * a fully stylable hamburger mobile/tablet mode and Normal|Hover|Active
 * styling tabs. Built for Theme Builder header templates.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Charity_Widget_Nav_Menu extends \Elementor\Widget_Base {

	public function get_name() {
		return 'charity_nav_menu';
	}

	public function get_title() {
		return __( 'Nav Menu', 'charity' );
	}

	public function get_icon() {
		return 'eicon-nav-menu';
	}

	public function get_categories() {
		return array( 'charity-content' );
	}

	public function get_keywords() {
		return array( 'menu', 'nav', 'navigation', 'header', 'charity' );
	}

	public function get_style_depends() {
		return array( 'charity-nav-menu' );
	}

	public function get_script_depends() {
		return array( 'charity-nav-menu' );
	}

	/**
	 * Registered WP menus as id => name.
	 */
	private function get_menus() {
		return charity_widget_options_cache( 'nav_menus', function() {
			$options = array();
			foreach ( wp_get_nav_menus() as $menu ) {
				$options[ $menu->term_id ] = $menu->name;
			}
			return $options;
		} );
	}

	protected function register_controls() {

		/* ══════════ CONTENT — Menu ══════════ */
		$this->start_controls_section(
			'section_menu',
			array( 'label' => __( 'Menu', 'charity' ) )
		);

		$menus = $this->get_menus();

		if ( empty( $menus ) ) {
			$this->add_control(
				'no_menu_note',
				array(
					'type'            => \Elementor\Controls_Manager::RAW_HTML,
					'raw'             => sprintf(
						/* translators: %s: menus admin URL. */
						__( 'No menus found. <a href="%s" target="_blank">Create a menu</a> first.', 'charity' ),
						esc_url( admin_url( 'nav-menus.php' ) )
					),
					'content_classes' => 'elementor-panel-alert elementor-panel-alert-warning',
				)
			);
		} else {
			$this->add_control(
				'nav_menu',
				array(
					'label'   => __( 'Select Menu', 'charity' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => $menus,
					'default' => (string) array_key_first( $menus ),
				)
			);
		}

		$this->add_control(
			'layout',
			array(
				'label'        => __( 'Layout', 'charity' ),
				'type'         => \Elementor\Controls_Manager::SELECT,
				'options'      => array(
					'horizontal' => __( 'Horizontal', 'charity' ),
					'vertical'   => __( 'Vertical', 'charity' ),
				),
				'default'      => 'horizontal',
				'prefix_class' => 'charity-nav-layout-',
			)
		);

		$this->add_responsive_control(
			'nav_align',
			array(
				'label'                => __( 'Alignment', 'charity' ),
				'type'                 => \Elementor\Controls_Manager::CHOOSE,
				'options'              => array(
					'flex-start'    => array( 'title' => __( 'Start', 'charity' ), 'icon' => 'eicon-h-align-left' ),
					'center'        => array( 'title' => __( 'Center', 'charity' ), 'icon' => 'eicon-h-align-center' ),
					'flex-end'      => array( 'title' => __( 'End', 'charity' ), 'icon' => 'eicon-h-align-right' ),
					'space-between' => array( 'title' => __( 'Stretch', 'charity' ), 'icon' => 'eicon-h-align-stretch' ),
				),
				'default'              => 'flex-start',
				'selectors'            => array(
					'{{WRAPPER}} .charity-nav__menu' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'show_submenu_icon',
			array(
				'label'     => __( 'Submenu Indicator Icon', 'charity' ),
				'type'      => \Elementor\Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'submenu_icon',
			array(
				'label'       => __( 'Indicator Icon', 'charity' ),
				'type'        => \Elementor\Controls_Manager::ICONS,
				'description' => __( 'Leave empty for the default chevron.', 'charity' ),
				'condition'   => array( 'show_submenu_icon' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ══════════ CONTENT — Mobile Menu ══════════ */
		$this->start_controls_section(
			'section_mobile',
			array( 'label' => __( 'Mobile Menu', 'charity' ) )
		);

		$this->add_control(
			'collapse_bp',
			array(
				'label'       => __( 'Switch To Hamburger On', 'charity' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'options'     => array(
					'1024' => __( 'Tablet & below (≤ 1024px)', 'charity' ),
					'767'  => __( 'Mobile only (≤ 767px)', 'charity' ),
					'0'    => __( 'Never (always inline)', 'charity' ),
				),
				'default'     => '1024',
				'description' => __( 'Below this width the menu collapses behind a hamburger button.', 'charity' ),
			)
		);

		$this->add_control(
			'toggle_icon',
			array(
				'label'       => __( 'Hamburger Icon', 'charity' ),
				'type'        => \Elementor\Controls_Manager::ICONS,
				'description' => __( 'Leave empty for the default bars.', 'charity' ),
				'condition'   => array( 'collapse_bp!' => '0' ),
			)
		);

		$this->add_control(
			'toggle_close_icon',
			array(
				'label'       => __( 'Close Icon', 'charity' ),
				'type'        => \Elementor\Controls_Manager::ICONS,
				'description' => __( 'Leave empty for the default cross.', 'charity' ),
				'condition'   => array( 'collapse_bp!' => '0' ),
			)
		);

		$this->add_control(
			'toggle_align',
			array(
				'label'                => __( 'Toggle Alignment', 'charity' ),
				'type'                 => \Elementor\Controls_Manager::CHOOSE,
				'options'              => array(
					'flex-start' => array( 'title' => __( 'Left', 'charity' ), 'icon' => 'eicon-h-align-left' ),
					'flex-end'   => array( 'title' => __( 'Right', 'charity' ), 'icon' => 'eicon-h-align-right' ),
				),
				'default'              => 'flex-end',
				'selectors'            => array(
					'{{WRAPPER}} .charity-nav.is-collapsed' => 'justify-content: {{VALUE}};',
				),
				'condition'            => array( 'collapse_bp!' => '0' ),
			)
		);

		$this->end_controls_section();

		/* ══════════ STYLE — Menu Items ══════════ */
		$this->start_controls_section(
			'section_items_style',
			array(
				'label' => __( 'Menu Items', 'charity' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'item_typography',
				'selector' => '{{WRAPPER}} .charity-nav__menu > li > a',
			)
		);

		$this->add_responsive_control(
			'item_gap',
			array(
				'label'      => __( 'Gap Between Items', 'charity' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'custom' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav__menu' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'item_padding',
			array(
				'label'      => __( 'Item Padding', 'charity' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%', 'custom' ),
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav__menu > li > a' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'item_radius',
			array(
				'label'      => __( 'Item Border Radius', 'charity' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'custom' ),
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav__menu > li > a' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		// Every way WP marks the current item — including the static front
		// page, where a custom-link "Home" item may only get menu-item-home.
		$active_sel = '{{WRAPPER}} .charity-nav__menu > li.current-menu-item > a, '
			. '{{WRAPPER}} .charity-nav__menu > li.current-menu-ancestor > a, '
			. '{{WRAPPER}} .charity-nav__menu > li.current_page_item > a, '
			. 'body.home {{WRAPPER}} .charity-nav__menu > li.menu-item-home > a';

		$this->start_controls_tabs( 'item_tabs' );

		$this->start_controls_tab( 'item_tab_normal', array( 'label' => __( 'Normal', 'charity' ) ) );

		$this->add_control(
			'item_color',
			array(
				'label'     => __( 'Text Color', 'charity' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#1f2937',
				'selectors' => array(
					'{{WRAPPER}} .charity-nav__menu > li > a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'item_bg',
			array(
				'label'     => __( 'Background', 'charity' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .charity-nav__menu > li > a' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'item_underline',
			array(
				'label'     => __( 'Underline', 'charity' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'options'   => array(
					''          => __( 'Default (none)', 'charity' ),
					'underline' => __( 'Underline', 'charity' ),
				),
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .charity-nav__menu > li > a' => 'text-decoration: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'item_tab_hover', array( 'label' => __( 'Hover', 'charity' ) ) );

		$this->add_control(
			'item_color_hover',
			array(
				'label'     => __( 'Text Color', 'charity' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#1a1a1a',
				'selectors' => array(
					'{{WRAPPER}} .charity-nav__menu > li > a:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'item_bg_hover',
			array(
				'label'     => __( 'Background', 'charity' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .charity-nav__menu > li > a:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'item_underline_hover',
			array(
				'label'     => __( 'Underline', 'charity' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'options'   => array(
					''          => __( 'Default (none)', 'charity' ),
					'underline' => __( 'Underline', 'charity' ),
					'none'      => __( 'Force none', 'charity' ),
				),
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .charity-nav__menu > li > a:hover' => 'text-decoration: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'item_weight_hover',
			array(
				'label'       => __( 'Font Weight', 'charity' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'options'     => array(
					''    => __( 'Default (no change)', 'charity' ),
					'300' => __( 'Light (300)', 'charity' ),
					'400' => __( 'Normal (400)', 'charity' ),
					'500' => __( 'Medium (500)', 'charity' ),
					'600' => __( 'Semi Bold (600)', 'charity' ),
					'700' => __( 'Bold (700)', 'charity' ),
					'800' => __( 'Extra Bold (800)', 'charity' ),
				),
				'default'     => '',
				'description' => __( 'Note: a different weight can make the text slightly wider on hover.', 'charity' ),
				'selectors'   => array(
					'{{WRAPPER}} .charity-nav__menu > li > a:hover' => 'font-weight: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'item_tab_active', array( 'label' => __( 'Active', 'charity' ) ) );

		$this->add_control(
			'item_color_active',
			array(
				'label'     => __( 'Text Color', 'charity' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#1a1a1a',
				'selectors' => array(
					$active_sel => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'item_bg_active',
			array(
				'label'     => __( 'Background', 'charity' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					$active_sel => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'item_underline_active',
			array(
				'label'     => __( 'Underline', 'charity' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'options'   => array(
					''          => __( 'Default (none)', 'charity' ),
					'underline' => __( 'Underline', 'charity' ),
					'none'      => __( 'Force none', 'charity' ),
				),
				'default'   => '',
				'selectors' => array(
					$active_sel => 'text-decoration: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'item_weight_active',
			array(
				'label'     => __( 'Font Weight', 'charity' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'options'   => array(
					''    => __( 'Default (no change)', 'charity' ),
					'300' => __( 'Light (300)', 'charity' ),
					'400' => __( 'Normal (400)', 'charity' ),
					'500' => __( 'Medium (500)', 'charity' ),
					'600' => __( 'Semi Bold (600)', 'charity' ),
					'700' => __( 'Bold (700)', 'charity' ),
					'800' => __( 'Extra Bold (800)', 'charity' ),
				),
				'default'   => '',
				'selectors' => array(
					$active_sel => 'font-weight: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'underline_offset',
			array(
				'label'      => __( 'Underline Distance From Text', 'charity' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'custom' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 20 ) ),
				'separator'  => 'before',
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav__menu > li > a' => 'text-underline-offset: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'underline_thickness',
			array(
				'label'      => __( 'Underline Thickness', 'charity' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'custom' ),
				'range'      => array( 'px' => array( 'min' => 1, 'max' => 6 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav__menu > li > a' => 'text-decoration-thickness: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ══════════ STYLE — Submenu (Dropdown) ══════════ */
		$this->start_controls_section(
			'section_submenu_style',
			array(
				'label' => __( 'Submenu (Dropdown)', 'charity' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'sub_panel_heading',
			array(
				'label' => __( 'Panel', 'charity' ),
				'type'  => \Elementor\Controls_Manager::HEADING,
			)
		);

		$this->add_control(
			'sub_bg',
			array(
				'label'     => __( 'Background', 'charity' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .charity-nav:not(.is-collapsed) .sub-menu' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'sub_border',
				'selector' => '{{WRAPPER}} .charity-nav:not(.is-collapsed) .sub-menu',
			)
		);

		$this->add_responsive_control(
			'sub_radius',
			array(
				'label'      => __( 'Border Radius', 'charity' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'custom' ),
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav:not(.is-collapsed) .sub-menu' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'sub_shadow',
				'selector' => '{{WRAPPER}} .charity-nav:not(.is-collapsed) .sub-menu',
			)
		);

		$this->add_responsive_control(
			'sub_padding',
			array(
				'label'      => __( 'Panel Padding', 'charity' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'custom' ),
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav:not(.is-collapsed) .sub-menu' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'sub_min_width',
			array(
				'label'      => __( 'Min Width', 'charity' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'custom' ),
				'range'      => array( 'px' => array( 'min' => 120, 'max' => 480 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav:not(.is-collapsed) .sub-menu' => 'min-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'sub_offset',
			array(
				'label'      => __( 'Gap From Item', 'charity' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'custom' ),
				'range'      => array( 'px' => array( 'min' => -10, 'max' => 60 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav:not(.is-collapsed) .charity-nav__menu > li > .sub-menu' => 'top: calc(100% + {{SIZE}}{{UNIT}});',
				),
			)
		);

		$this->add_control(
			'sub_items_heading',
			array(
				'label'     => __( 'Items', 'charity' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'sub_typography',
				'selector' => '{{WRAPPER}} .charity-nav .sub-menu a',
			)
		);

		$this->add_responsive_control(
			'sub_item_padding',
			array(
				'label'      => __( 'Item Padding', 'charity' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'custom' ),
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav .sub-menu a' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'sub_item_radius',
			array(
				'label'      => __( 'Item Border Radius', 'charity' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'custom' ),
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav .sub-menu a' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'sub_item_tabs' );

		$this->start_controls_tab( 'sub_tab_normal', array( 'label' => __( 'Normal', 'charity' ) ) );

		$this->add_control(
			'sub_color',
			array(
				'label'     => __( 'Text Color', 'charity' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#1f2937',
				'selectors' => array(
					'{{WRAPPER}} .charity-nav .sub-menu a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'sub_item_bg',
			array(
				'label'     => __( 'Background', 'charity' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .charity-nav .sub-menu a' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'sub_tab_hover', array( 'label' => __( 'Hover', 'charity' ) ) );

		$this->add_control(
			'sub_color_hover',
			array(
				'label'     => __( 'Text Color', 'charity' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#1a1a1a',
				'selectors' => array(
					'{{WRAPPER}} .charity-nav .sub-menu a:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'sub_bg_hover',
			array(
				'label'     => __( 'Background', 'charity' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#f0f5f2',
				'selectors' => array(
					'{{WRAPPER}} .charity-nav .sub-menu a:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'sub_divider',
			array(
				'label'     => __( 'Divider Between Items', 'charity' ),
				'type'      => \Elementor\Controls_Manager::SWITCHER,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'sub_divider_color',
			array(
				'label'     => __( 'Divider Color', 'charity' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#eef0f3',
				'condition' => array( 'sub_divider' => 'yes' ),
				'selectors' => array(
					'{{WRAPPER}} .charity-nav .sub-menu li + li' => 'border-top: 1px solid {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'arrow_heading',
			array(
				'label'     => __( 'Indicator Icon', 'charity' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'show_submenu_icon' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'arrow_size',
			array(
				'label'      => __( 'Icon Size', 'charity' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'custom' ),
				'range'      => array( 'px' => array( 'min' => 6, 'max' => 24 ) ),
				'condition'  => array( 'show_submenu_icon' => 'yes' ),
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav__arrow svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .charity-nav__arrow i'   => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'arrow_gap',
			array(
				'label'      => __( 'Gap From Text', 'charity' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'custom' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 24 ) ),
				'condition'  => array( 'show_submenu_icon' => 'yes' ),
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav__arrow' => 'margin-inline-start: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'arrow_color',
			array(
				'label'       => __( 'Icon Color', 'charity' ),
				'type'        => \Elementor\Controls_Manager::COLOR,
				'description' => __( 'Leave empty to match the link color.', 'charity' ),
				'condition'   => array( 'show_submenu_icon' => 'yes' ),
				'selectors'   => array(
					'{{WRAPPER}} .charity-nav__arrow'     => 'color: {{VALUE}};',
					'{{WRAPPER}} .charity-nav__arrow svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
					'{{WRAPPER}} .charity-nav__arrow i'   => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'arrow_rotate',
			array(
				'label'     => __( 'Rotate When Open', 'charity' ),
				'type'      => \Elementor\Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => array( 'show_submenu_icon' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ══════════ STYLE — Hamburger Toggle ══════════ */
		$this->start_controls_section(
			'section_toggle_style',
			array(
				'label'     => __( 'Hamburger Toggle', 'charity' ),
				'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
				'condition' => array( 'collapse_bp!' => '0' ),
			)
		);

		$this->add_responsive_control(
			'toggle_icon_size',
			array(
				'label'      => __( 'Icon Size', 'charity' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'custom' ),
				'range'      => array( 'px' => array( 'min' => 12, 'max' => 40 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav__toggle svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .charity-nav__toggle i'   => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'toggle_box_size',
			array(
				'label'      => __( 'Button Size', 'charity' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'custom' ),
				'range'      => array( 'px' => array( 'min' => 28, 'max' => 72 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav__toggle' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'toggle_radius',
			array(
				'label'      => __( 'Border Radius', 'charity' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'custom' ),
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav__toggle' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'toggle_border',
				'selector' => '{{WRAPPER}} .charity-nav__toggle',
			)
		);

		$this->start_controls_tabs( 'toggle_tabs' );

		$this->start_controls_tab( 'toggle_tab_normal', array( 'label' => __( 'Normal', 'charity' ) ) );

		$this->add_control(
			'toggle_color',
			array(
				'label'     => __( 'Icon Color', 'charity' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#1f2937',
				'selectors' => array(
					'{{WRAPPER}} .charity-nav__toggle'     => 'color: {{VALUE}};',
					'{{WRAPPER}} .charity-nav__toggle svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
					'{{WRAPPER}} .charity-nav__toggle i'   => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'toggle_bg',
			array(
				'label'     => __( 'Background', 'charity' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .charity-nav__toggle' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'toggle_tab_hover', array( 'label' => __( 'Hover', 'charity' ) ) );

		$this->add_control(
			'toggle_color_hover',
			array(
				'label'     => __( 'Icon Color', 'charity' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .charity-nav__toggle:hover'     => 'color: {{VALUE}};',
					'{{WRAPPER}} .charity-nav__toggle:hover svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
					'{{WRAPPER}} .charity-nav__toggle:hover i'   => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'toggle_bg_hover',
			array(
				'label'     => __( 'Background', 'charity' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .charity-nav__toggle:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'toggle_border_hover',
			array(
				'label'     => __( 'Border Color', 'charity' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .charity-nav__toggle:hover' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ══════════ STYLE — Mobile Panel ══════════ */
		$this->start_controls_section(
			'section_mobile_style',
			array(
				'label'     => __( 'Mobile Panel', 'charity' ),
				'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
				'condition' => array( 'collapse_bp!' => '0' ),
			)
		);

		$this->add_responsive_control(
			'panel_width',
			array(
				'label'       => __( 'Panel Width', 'charity' ),
				'type'        => \Elementor\Controls_Manager::SLIDER,
				'size_units'  => array( 'px', 'vw', '%', 'custom' ),
				'range'       => array(
					'px' => array( 'min' => 180, 'max' => 600 ),
					'vw' => array( 'min' => 30, 'max' => 100 ),
					'%'  => array( 'min' => 100, 'max' => 400 ),
				),
				'description' => __( 'Leave empty for automatic width. The panel is always kept inside the screen.', 'charity' ),
				'selectors'   => array(
					'{{WRAPPER}} .charity-nav.is-collapsed .charity-nav__wrap' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'panel_bg',
			array(
				'label'     => __( 'Background', 'charity' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .charity-nav.is-collapsed .charity-nav__wrap' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'panel_padding',
			array(
				'label'      => __( 'Padding', 'charity' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'custom' ),
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav.is-collapsed .charity-nav__wrap' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'panel_radius',
			array(
				'label'      => __( 'Border Radius', 'charity' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'custom' ),
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav.is-collapsed .charity-nav__wrap' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'panel_border',
				'selector' => '{{WRAPPER}} .charity-nav.is-collapsed .charity-nav__wrap',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'panel_shadow',
				'selector' => '{{WRAPPER}} .charity-nav.is-collapsed .charity-nav__wrap',
			)
		);

		$this->add_responsive_control(
			'panel_offset',
			array(
				'label'      => __( 'Gap From Toggle', 'charity' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'custom' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav.is-collapsed .charity-nav__wrap' => 'top: calc(100% + {{SIZE}}{{UNIT}});',
				),
			)
		);

		$this->add_responsive_control(
			'panel_item_gap',
			array(
				'label'      => __( 'Gap Between Items', 'charity' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'custom' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav.is-collapsed .charity-nav__menu' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'panel_sub_indent',
			array(
				'label'      => __( 'Submenu Indent', 'charity' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'custom' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 48 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .charity-nav.is-collapsed .sub-menu' => 'padding-inline-start: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'panel_text_align',
			array(
				'label'                => __( 'Text Align', 'charity' ),
				'type'                 => \Elementor\Controls_Manager::CHOOSE,
				'options'              => array(
					'flex-start' => array( 'title' => __( 'Left', 'charity' ), 'icon' => 'eicon-text-align-left' ),
					'center'     => array( 'title' => __( 'Center', 'charity' ), 'icon' => 'eicon-text-align-center' ),
					'flex-end'   => array( 'title' => __( 'Right', 'charity' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors'            => array(
					'{{WRAPPER}} .charity-nav.is-collapsed .charity-nav__menu a' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Render an ICONS control value, falling back to a default inline SVG.
	 */
	private function icon_html( $icon_setting, $fallback_svg ) {
		if ( ! empty( $icon_setting['value'] ) ) {
			ob_start();
			\Elementor\Icons_Manager::render_icon( $icon_setting, array( 'aria-hidden' => 'true' ) );
			$html = ob_get_clean();
			if ( '' !== trim( $html ) ) {
				return $html;
			}
		}
		return $fallback_svg;
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$menu_id = isset( $s['nav_menu'] ) ? (int) $s['nav_menu'] : 0;
		if ( ! $menu_id ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div style="padding:14px;background:#fdf4e3;border-radius:8px;font-size:13px;">'
					. esc_html__( 'Nav Menu: select a menu, or create one under Appearance → Menus.', 'charity' ) . '</div>';
			}
			return;
		}

		// Default inline SVGs keep fill="none" stroke="currentColor" at path
		// level so the color controls cannot corrupt them.
		$arrow_svg = '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		$bars_svg  = '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M4 6h16M4 12h16M4 18h16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>';
		$cross_svg = '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>';

		$show_arrow = ( isset( $s['show_submenu_icon'] ) && 'yes' === $s['show_submenu_icon'] );
		$arrow_html = $show_arrow
			? '<span class="charity-nav__arrow">' . $this->icon_html( isset( $s['submenu_icon'] ) ? $s['submenu_icon'] : array(), $arrow_svg ) . '</span>'
			: '';

		$bp = isset( $s['collapse_bp'] ) ? $s['collapse_bp'] : '1024';
		$bp = in_array( $bp, array( '1024', '767', '0' ), true ) ? $bp : '1024';

		// Layout class comes from the control's prefix_class on the wrapper
		// (updates live in the editor) — do not duplicate it here.
		$classes = 'charity-nav';
		if ( isset( $s['arrow_rotate'] ) && 'yes' === $s['arrow_rotate'] ) {
			$classes .= ' charity-nav--arrowrot';
		}

		// Append the indicator to items that have children.
		$title_filter = null;
		if ( $arrow_html ) {
			$title_filter = function ( $title, $item ) use ( $arrow_html ) {
				if ( in_array( 'menu-item-has-children', (array) $item->classes, true ) ) {
					return $title . $arrow_html;
				}
				return $title;
			};
			add_filter( 'nav_menu_item_title', $title_filter, 10, 2 );
		}

		// WP misses the active state on Custom Link items whose URL differs
		// slightly from the current URL (slash / scheme / www). Compare the
		// normalized URLs ourselves and add current-menu-item when they match.
		$normalize_url = function ( $url ) {
			if ( '' === $url || '#' === $url ) {
				return '';
			}
			if ( 0 === strpos( $url, '/' ) ) {
				$url = home_url( $url ); // Relative link → absolute.
			}
			$parts = wp_parse_url( $url );
			$host  = isset( $parts['host'] ) ? preg_replace( '/^www\./', '', strtolower( $parts['host'] ) ) : '';
			if ( '' === $host ) {
				$home_parts = wp_parse_url( home_url() );
				$host       = isset( $home_parts['host'] ) ? preg_replace( '/^www\./', '', strtolower( $home_parts['host'] ) ) : '';
			}
			$path = isset( $parts['path'] ) ? untrailingslashit( $parts['path'] ) : '';
			return $host . ( '' !== $path ? strtolower( $path ) : '' );
		};

		global $wp;
		$current_url  = home_url( isset( $wp->request ) ? $wp->request : '' );
		$current_norm = $normalize_url( $current_url );

		$class_filter = function ( $classes, $item ) use ( $normalize_url, $current_norm ) {
			if ( in_array( 'current-menu-item', $classes, true ) || empty( $item->url ) ) {
				return $classes;
			}
			$item_norm = $normalize_url( $item->url );
			if ( '' !== $item_norm && $item_norm === $current_norm ) {
				$classes[] = 'current-menu-item';
			}
			return $classes;
		};
		add_filter( 'nav_menu_css_class', $class_filter, 10, 2 );

		?>

		<?php
		/*
		 * Critical CSS for the very first paint, before the external
		 * nav-menu.css stylesheet or nav-menu.js have loaded. Without the
		 * layout rules below (display:flex on the container/menu, and the
		 * toggle button's default display:none — a <button> is
		 * inline-block by default in every browser, so it stays visible
		 * until CSS says otherwise), the raw markup briefly renders as
		 * plain stacked blocks: the hamburger button sitting above an
		 * unstyled vertical list of links, on ANY viewport width,
		 * including desktop. These rules mirror external nav-menu.css's
		 * base layout exactly, so first paint already matches the final
		 * layout and there's nothing left to visibly "snap into place."
		 */
		$is_vertical = isset( $s['layout'] ) && 'vertical' === $s['layout'];
		?>
		<style>
			.elementor-element-<?php echo esc_attr( $this->get_id() ); ?> .charity-nav { position: relative; display: flex; align-items: center; }
			.elementor-element-<?php echo esc_attr( $this->get_id() ); ?> .charity-nav__wrap { width: 100%; }
			.elementor-element-<?php echo esc_attr( $this->get_id() ); ?> .charity-nav__menu { list-style: none; margin: 0; padding: 0; display: flex; align-items: <?php echo $is_vertical ? 'stretch' : 'center'; ?>; flex-wrap: wrap; flex-direction: <?php echo $is_vertical ? 'column' : 'row'; ?>; }
			.elementor-element-<?php echo esc_attr( $this->get_id() ); ?> .charity-nav__toggle { display: none; }
			.elementor-element-<?php echo esc_attr( $this->get_id() ); ?> .charity-nav__toggle-close { display: none; }
			.elementor-element-<?php echo esc_attr( $this->get_id() ); ?> .charity-nav.is-open .charity-nav__toggle-open { display: none; }
			.elementor-element-<?php echo esc_attr( $this->get_id() ); ?> .charity-nav.is-open .charity-nav__toggle-close { display: inline-flex; }
			<?php if ( '0' !== $bp ) : ?>
			/*
			 * Collapse (hamburger vs. horizontal menu) is normally decided by
			 * JS adding an "is-collapsed" class after checking matchMedia —
			 * this mirrors the SAME breakpoint in pure CSS so the toggle
			 * button and collapsed panel are already correct on first paint,
			 * no JS wait needed. JS still owns the open/close click
			 * interaction once it loads — nothing here duplicates that.
			 */
			@media (max-width: <?php echo esc_attr( $bp ); ?>px) {
				.elementor-element-<?php echo esc_attr( $this->get_id() ); ?> .charity-nav__toggle { display: inline-flex; }
				.elementor-element-<?php echo esc_attr( $this->get_id() ); ?> .charity-nav:not(.is-open) .charity-nav__wrap { display: none; }
			}
			<?php endif; ?>
		</style>

		<div class="<?php echo esc_attr( $classes ); ?>" data-bp="<?php echo esc_attr( $bp ); ?>">

			<?php if ( '0' !== $bp ) : ?>
				<button type="button" class="charity-nav__toggle" aria-expanded="false" aria-label="<?php esc_attr_e( 'Menu', 'charity' ); ?>">
					<span class="charity-nav__toggle-open"><?php echo $this->icon_html( isset( $s['toggle_icon'] ) ? $s['toggle_icon'] : array(), $bars_svg ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<span class="charity-nav__toggle-close"><?php echo $this->icon_html( isset( $s['toggle_close_icon'] ) ? $s['toggle_close_icon'] : array(), $cross_svg ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				</button>
			<?php endif; ?>

			<nav class="charity-nav__wrap" aria-label="<?php esc_attr_e( 'Menu', 'charity' ); ?>">
				<?php
				wp_nav_menu(
					array(
						'menu'        => $menu_id,
						'container'   => false,
						'menu_class'  => 'charity-nav__menu',
						'fallback_cb' => false,
						'depth'       => 3,
					)
				);
				?>
			</nav>

		</div>
		<?php

		remove_filter( 'nav_menu_css_class', $class_filter, 10 );
		if ( $title_filter ) {
			remove_filter( 'nav_menu_item_title', $title_filter, 10 );
		}
	}
}
