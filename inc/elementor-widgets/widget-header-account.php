<?php
/**
 * Elementor Widget: Header Account Button
 *
 * A single header link that shows one of two states automatically:
 * logged out → "Log In" text + a user-chosen icon-in-a-circle (defaults
 * to a person/user icon — clearer for a first-time visitor than the
 * diagonal-arrow language used elsewhere in the theme, though that's
 * still available by changing the icon control); logged in →
 * the visitor's display name + their avatar (get_avatar_url(), which
 * already returns their uploaded Charity avatar if set — see
 * charity_account_avatar_url() in inc/my-account.php — or WordPress's
 * own Gravatar/default fallback otherwise, so no extra fallback logic
 * is needed here).
 *
 * Links to the My Account page by default; a Content-tab URL control
 * can override that per placement if ever needed.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

class Charity_Widget_Header_Account extends Widget_Base {

	public function get_name()       { return 'charity_header_account'; }
	public function get_title()      { return __( 'Header Account Button', 'charity' ); }
	public function get_icon()       { return 'eicon-lock-user'; }
	public function get_categories() { return [ 'charity-account' ]; }
	public function get_keywords()   { return [ 'account', 'login', 'header', 'avatar', 'user', 'charity' ]; }

	public function get_style_depends() { return [ 'charity-header-account' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT: Text & Link ═══════════════ */
		$this->start_controls_section( 'section_content', [
			'label' => __( 'Content', 'charity' ),
		] );

		$this->add_control( 'login_text', [
			'label'   => __( '"Log In" Text', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Log In', 'charity' ),
		] );

		$this->add_control( 'custom_link', [
			'label'       => __( 'Custom Link', 'charity' ),
			'type'        => Controls_Manager::URL,
			'default'     => [ 'url' => '' ],
			'placeholder' => __( 'https://your-link.com', 'charity' ),
			'description' => __( 'Leave empty to always link to the My Account page automatically — in both the logged-out and logged-in state.', 'charity' ),
		] );

		$this->add_control( 'logged_out_icon', [
			'label'       => __( '"Log In" Icon', 'charity' ),
			'type'        => Controls_Manager::ICONS,
			'default'     => [ 'value' => 'fas fa-user', 'library' => 'fa-solid' ],
			'description' => __( 'Shown in the circle when logged out. A person icon reads as "account/login" more clearly than an arrow — but pick whatever fits your header.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Editor Preview ═══════════════ */
		$this->start_controls_section( 'section_preview', [
			'label' => __( 'Editor Preview', 'charity' ),
		] );

		$this->add_control( 'preview_as', [
			'label'       => __( 'Preview State', 'charity' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'auto',
			'options'     => [
				'auto'        => __( 'Auto (your real login state)', 'charity' ),
				'logged_in'   => __( 'Force: Logged In', 'charity' ),
				'logged_out'  => __( 'Force: Logged Out', 'charity' ),
			],
			'description' => __( 'Editor-only — lets you see and style both states while you\'re logged in. Real visitors always see their own actual login state regardless of this setting.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Button ═══════════════ */
		$this->start_controls_section( 'section_style_button', [
			'label' => __( 'Button', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->start_controls_tabs( 'btn_tabs' );

		$this->start_controls_tab( 'btn_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );
		$this->add_control( 'btn_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-header-account' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-header-account' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_border_color', [
			'label'     => __( 'Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'transparent',
			'selectors' => [ '{{WRAPPER}} .charity-header-account' => 'border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->start_controls_tab( 'btn_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );
		$this->add_control( 'btn_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#000000',
			'selectors' => [ '{{WRAPPER}} .charity-header-account:hover' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_color_hover', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-header-account:hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_border_color_hover', [
			'label'     => __( 'Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-header-account:hover' => 'border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control( 'btn_border_width', [
			'label'     => __( 'Border Width', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 8 ] ],
			'default'   => [ 'size' => 0 ],
			'selectors' => [ '{{WRAPPER}} .charity-header-account' => 'border-width: {{SIZE}}{{UNIT}}; border-style: solid;' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'btn_typography',
			'selector'       => '{{WRAPPER}} .charity-header-account',
			'separator'      => 'before',
			'fields_options' => [
				'typography'    => [ 'default' => 'custom' ],
				'font_size'     => [ 'default' => [ 'unit' => 'px', 'size' => 13 ] ],
				'font_weight'   => [ 'default' => '600' ],
				'text_transform' => [ 'default' => 'uppercase' ],
			],
		] );
		$this->add_responsive_control( 'btn_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '4', 'right' => '4', 'bottom' => '4', 'left' => '20', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-header-account' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'btn_gap', [
			'label'     => __( 'Gap Between Text and Icon', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 10 ],
			'selectors' => [ '{{WRAPPER}} .charity-header-account' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'btn_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 999 ] ],
			'default'   => [ 'size' => 999 ],
			'selectors' => [ '{{WRAPPER}} .charity-header-account' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'btn_full_width', [
			'label'        => __( 'Full Width', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'selectors'    => [ '{{WRAPPER}} .charity-header-account' => 'width: 100%;' ],
		] );
		$this->add_responsive_control( 'btn_align', [
			'label'     => __( 'Alignment', 'charity' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start' => [ 'title' => __( 'Left', 'charity' ), 'icon' => 'eicon-text-align-left' ],
				'center'     => [ 'title' => __( 'Center', 'charity' ), 'icon' => 'eicon-text-align-center' ],
				'flex-end'   => [ 'title' => __( 'Right', 'charity' ), 'icon' => 'eicon-text-align-right' ],
			],
			'default'   => 'flex-start',
			'condition' => [ 'btn_full_width!' => 'yes' ],
			'selectors' => [ '{{WRAPPER}}' => 'display: flex; justify-content: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Icon / Avatar ═══════════════ */
		$this->start_controls_section( 'section_style_icon', [
			'label' => __( 'Icon / Avatar', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'icon_circle_size', [
			'label'     => __( 'Circle Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 20, 'max' => 70 ] ],
			'default'   => [ 'size' => 36 ],
			'selectors' => [ '{{WRAPPER}} .charity-header-account__icon' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'heading_icon_logged_out', [
			'label'     => __( 'Logged-Out Icon', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->start_controls_tabs( 'icon_tabs' );

		$this->start_controls_tab( 'icon_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );
		$this->add_control( 'icon_bg', [
			'label'     => __( 'Circle Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-header-account__icon--arrow' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_color', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [
				'{{WRAPPER}} .charity-header-account__icon--arrow' => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-header-account__icon--arrow svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
			],
		] );
		$this->end_controls_tab();

		$this->start_controls_tab( 'icon_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );
		$this->add_control( 'icon_bg_hover', [
			'label'     => __( 'Circle Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-header-account:hover .charity-header-account__icon--arrow' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_color_hover', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [
				'{{WRAPPER}} .charity-header-account:hover .charity-header-account__icon--arrow' => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-header-account:hover .charity-header-account__icon--arrow svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
			],
		] );
		$this->add_control( 'icon_rotate_hover', [
			'label'     => __( 'Icon Rotate (deg)', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'deg' => [ 'min' => -180, 'max' => 180 ] ],
			'default'   => [ 'unit' => 'deg', 'size' => 0 ],
			'selectors' => [ '{{WRAPPER}} .charity-header-account:hover .charity-header-account__icon--arrow' => 'transform: rotate({{SIZE}}{{UNIT}});' ],
		] );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control( 'icon_size', [
			'label'     => __( 'Icon Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 8, 'max' => 30 ] ],
			'default'   => [ 'size' => 15 ],
			'selectors' => [
				'{{WRAPPER}} .charity-header-account__icon--arrow svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-header-account__icon--arrow i' => 'font-size: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_control( 'heading_avatar', [
			'label'     => __( 'Logged-In Avatar', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );
		$this->add_control( 'avatar_border_color', [
			'label'     => __( 'Ring Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-header-account__icon--avatar' => 'border-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'avatar_border_width', [
			'label'     => __( 'Ring Width', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'default'   => [ 'size' => 2 ],
			'selectors' => [ '{{WRAPPER}} .charity-header-account__icon--avatar' => 'border-width: {{SIZE}}{{UNIT}}; border-style: solid;' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Name / Login Text ═══════════════ */
		$this->start_controls_section( 'section_style_name', [
			'label' => __( 'Name / Login Text', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'heading_name_logged_in', [
			'label' => __( 'Logged-In (display name)', 'charity' ),
			'type'  => Controls_Manager::HEADING,
		] );
		$this->add_responsive_control( 'name_max_width', [
			'label'     => __( 'Max Width (truncates with …)', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 40, 'max' => 300 ] ],
			'default'   => [ 'size' => 140 ],
			'selectors' => [ '{{WRAPPER}} .charity-header-account.is-logged-in .charity-header-account__name' => 'max-width: {{SIZE}}{{UNIT}}; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;' ],
		] );
		$this->add_responsive_control( 'hide_name_logged_in', [
			'label'           => __( 'Hide Name (avatar only)', 'charity' ),
			'type'            => Controls_Manager::SWITCHER,
			'return_value'    => 'yes',
			'desktop_default' => '',
			'tablet_default'  => '',
			'mobile_default'  => 'yes',
			'selectors'       => [ '{{WRAPPER}} .charity-header-account.is-logged-in .charity-header-account__name' => 'display: none;' ],
			'description'     => __( 'On by default for Mobile — once a real photo is showing, the name is redundant, so dropping it on small screens is safe and saves space.', 'charity' ),
		] );

		$this->add_control( 'heading_name_logged_out', [
			'label'     => __( 'Logged-Out ("Log In" text)', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );
		$this->add_responsive_control( 'hide_name_logged_out', [
			'label'           => __( 'Hide "Log In" Text (icon only)', 'charity' ),
			'type'            => Controls_Manager::SWITCHER,
			'return_value'    => 'yes',
			'desktop_default' => '',
			'tablet_default'  => '',
			'mobile_default'  => '',
			'selectors'       => [ '{{WRAPPER}} .charity-header-account.is-logged-out .charity-header-account__name' => 'display: none;' ],
			'description'     => __( 'Off by default even on Mobile — unlike the avatar, a bare icon doesn\'t always obviously mean "log in" to a first-time visitor, so the recommended default keeps this short label visible. Turn on only if header space is genuinely tight.', 'charity' ),
		] );

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		$editor_active = false;
		if ( class_exists( '\Elementor\Plugin' ) ) {
			$editor = \Elementor\Plugin::$instance;
			$editor_active = ( isset( $editor->editor ) && $editor->editor->is_edit_mode() )
				|| ( isset( $editor->preview ) && $editor->preview->is_preview_mode() );
		}

		$preview_as = isset( $settings['preview_as'] ) ? $settings['preview_as'] : 'auto';
		if ( $editor_active && 'auto' !== $preview_as ) {
			$is_logged_in = ( 'logged_in' === $preview_as );
		} else {
			$is_logged_in = is_user_logged_in();
		}

		$link = ! empty( $settings['custom_link']['url'] )
			? $settings['custom_link']['url']
			: ( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' ) );

		$icon_html = '';
		if ( ! empty( $settings['logged_out_icon']['value'] ) && class_exists( '\Elementor\Icons_Manager' ) ) {
			ob_start();
			\Elementor\Icons_Manager::render_icon( $settings['logged_out_icon'], [ 'aria-hidden' => 'true' ] );
			$icon_html = ob_get_clean();
		}

		if ( function_exists( 'charity_render_header_account_button' ) ) {
			charity_render_header_account_button( [
				'login_text'   => $settings['login_text'] ? $settings['login_text'] : __( 'Log In', 'charity' ),
				'link'         => $link,
				'link_target'  => ! empty( $settings['custom_link']['is_external'] ) ? '_blank' : '',
				'nofollow'     => ! empty( $settings['custom_link']['nofollow'] ),
				'icon_html'    => $icon_html,
				'is_logged_in' => $is_logged_in,
			] );
		}
	}
}
