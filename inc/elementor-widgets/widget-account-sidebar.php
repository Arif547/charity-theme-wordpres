<?php
/**
 * Elementor Widget: Account Sidebar
 *
 * The persistent left-hand navigation for the My Account dashboard (logo,
 * Profile Settings / Security Settings nav items, user avatar+email+logout
 * footer). Placed once in the 'my_account' Theme
 * Builder template alongside the Account Content widget — see
 * inc/my-account.php for the endpoint routing both widgets read from.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;

class Charity_Widget_Account_Sidebar extends Widget_Base {

	public function get_name()       { return 'charity_account_sidebar'; }
	public function get_title()      { return __( 'Account Sidebar', 'charity' ); }
	public function get_icon()       { return 'eicon-nav-menu'; }
	public function get_categories() { return [ 'charity-account' ]; }
	public function get_keywords()   { return [ 'account', 'sidebar', 'dashboard', 'nav', 'charity' ]; }

	public function get_style_depends() { return [ 'charity-my-account' ]; }
	public function get_script_depends() { return [ 'iconify-icon' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT ═══════════════ */
		$this->start_controls_section( 'section_content', [
			'label' => __( 'Content', 'charity' ),
		] );

		$this->add_control( 'logo_image', [
			'label'       => __( 'Logo Image Override (optional)', 'charity' ),
			'type'        => Controls_Manager::MEDIA,
			'default'     => [ 'url' => '' ],
			'description' => __( 'Leave empty to automatically use the site logo set under Appearance → Customize → Site Identity.', 'charity' ),
		] );

		$this->add_control( 'logo_text', [
			'label'       => __( 'Logo Text (fallback)', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => get_bloginfo( 'name' ),
			'description' => __( 'Only shown if there is no image override above AND no site logo set in Customizer. Defaults to the site title.', 'charity' ),
		] );

		$this->add_control( 'collapse_icon', [
			'label'   => __( '"Collapse Sidebar" Icon (Iconify name)', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => 'mingcute:layout-left-line',
		] );

		$this->add_control( 'heading_nav', [
			'label'     => __( 'Navigation Items', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'nav_profile_label', [
			'label'   => __( '"Profile Settings" Label', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Profile Settings', 'charity' ),
		] );
		$this->add_control( 'nav_profile_icon', [
			'label'   => __( '"Profile Settings" Icon (Iconify name)', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => 'mingcute:user-3-line',
		] );

		$this->add_control( 'nav_security_label', [
			'label'   => __( '"Security Settings" Label', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Security Settings', 'charity' ),
		] );
		$this->add_control( 'nav_security_icon', [
			'label'   => __( '"Security Settings" Icon (Iconify name)', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => 'mingcute:shield-line',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Container ═══════════════ */
		$this->start_controls_section( 'section_style_container', [
			'label' => __( 'Container', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'sidebar_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'           => 'sidebar_border',
			'selector'       => '{{WRAPPER}} .charity-account-sidebar',
			'fields_options' => [
				'color' => [ 'default' => '#EBEBEB' ],
				'width' => [ 'default' => [ 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1', 'unit' => 'px' ] ],
			],
		] );

		$this->add_responsive_control( 'sidebar_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 16 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'sidebar_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '24', 'right' => '20', 'bottom' => '24', 'left' => '20', 'unit' => 'px', 'isLinked' => true ],
			'selectors'  => [ '{{WRAPPER}} .charity-account-sidebar' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'sidebar_width', [
			'label'     => __( 'Expanded Width', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 160, 'max' => 400 ] ],
			'default'   => [ 'size' => 260 ],
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar' => 'width: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'sidebar_collapsed_width', [
			'label'       => __( 'Collapsed Width', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => [ 'px' => [ 'min' => 56, 'max' => 160 ] ],
			'default'     => [ 'size' => 96 ],
			'description' => __( 'Desktop/tablet only — on mobile (900px and narrower) navigation moves to a fixed bottom tab bar instead, and this setting no longer applies.', 'charity' ),
			'selectors'   => [ '{{WRAPPER}} .charity-account-sidebar.is-collapsed' => 'width: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'sidebar_sticky', [
			'label'        => __( 'Sticky Full-Height Sidebar', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'label_on'     => __( 'On', 'charity' ),
			'label_off'    => __( 'Off', 'charity' ),
			'return_value' => 'yes',
			'default'      => 'yes',
			'separator'    => 'before',
			'description'  => __( 'Pins the sidebar to the viewport height (logo/nav on top, user footer always visible at the bottom) while the main content column scrolls independently. Uses position:sticky — do NOT set position:absolute on this widget\'s Elementor container yourself, that takes it out of the page layout and pushes the user footer off-screen.', 'charity' ),
			'selectors'    => [
				'{{WRAPPER}} .charity-account-sidebar' => 'position: sticky; height: 100vh; overflow-y: auto; box-sizing: border-box;',
			],
		] );

		$this->add_responsive_control( 'sidebar_sticky_top', [
			'label'     => __( 'Sticky Top Offset', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 200 ] ],
			'default'   => [ 'size' => 0 ],
			'condition' => [ 'sidebar_sticky' => 'yes' ],
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar' => 'top: {{SIZE}}{{UNIT}}; height: calc(100vh - {{SIZE}}{{UNIT}});' ],
		] );

		$this->add_control( 'mobile_layout_tablet', [
			'label'        => __( 'Also Use Bottom Bar on Tablet', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'label_on'     => __( 'Yes', 'charity' ),
			'label_off'    => __( 'No', 'charity' ),
			'return_value' => 'yes',
			'default'      => '',
			'separator'    => 'before',
			'description'  => __( 'Off by default — the fixed top bar / bottom tab bar layout only applies at Elementor\'s "Mobile" breakpoint, and the side-by-side sidebar shows on Tablet too. Turn this on to extend that mobile layout up through Elementor\'s "Tablet" breakpoint as well (Site Settings → Layout → Breakpoints).', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Collapse Button ═══════════════ */
		$this->start_controls_section( 'section_style_collapse', [
			'label' => __( 'Collapse Button', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'collapse_btn_size', [
			'label'     => __( 'Button Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 24, 'max' => 60 ] ],
			'default'   => [ 'size' => 36 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__collapse' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'collapse_btn_radius', [
			'label'     => __( 'Button Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__collapse' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'collapse_btn_hover_bg', [
			'label'     => __( 'Button Hover Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#F3F7F7',
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__collapse:hover' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'collapse_btn_icon_size', [
			'label'     => __( 'Icon Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 12, 'max' => 32 ] ],
			'default'   => [ 'size' => 20 ],
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__collapse iconify-icon' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'collapse_btn_icon_color', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5B5B5B',
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__collapse' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Logo ═══════════════ */
		$this->start_controls_section( 'section_style_logo', [
			'label' => __( 'Logo', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'logo_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__logo' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'logo_typography',
			'selector'       => '{{WRAPPER}} .charity-account-sidebar__logo',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 32 ] ],
				'font_weight' => [ 'default' => '400' ],
			],
		] );

		$this->add_responsive_control( 'logo_img_width', [
			'label'     => __( 'Logo Image Width', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 40, 'max' => 240 ] ],
			'default'   => [ 'size' => 120 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__logo img' => 'width: {{SIZE}}{{UNIT}}; height: auto;' ],
		] );

		$this->add_control( 'divider_heading', [
			'label'     => __( 'Divider', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'divider_color', [
			'label'     => __( 'Divider Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(17, 43, 35, 0.12)',
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__divider' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'divider_spacing', [
			'label'     => __( 'Spacing Around Divider', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 16 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__divider' => 'margin-top: {{SIZE}}{{UNIT}}; margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Nav Items ═══════════════ */
		$this->start_controls_section( 'section_style_nav', [
			'label' => __( 'Navigation Items', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'nav_gap', [
			'label'     => __( 'Gap Between Items', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 2 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__nav' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'nav_item_height', [
			'label'     => __( 'Item Height', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 32, 'max' => 72 ] ],
			'default'   => [ 'size' => 48 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__nav-item' => 'min-height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'nav_padding', [
			'label'      => __( 'Item Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '0', 'right' => '12', 'bottom' => '0', 'left' => '12', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-account-sidebar__nav-item' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'nav_radius', [
			'label'     => __( 'Item Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 10 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__nav-item' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'nav_icon_size', [
			'label'     => __( 'Icon Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 10, 'max' => 32 ] ],
			'default'   => [ 'size' => 18 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__nav-item iconify-icon' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'nav_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__nav-item' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'nav_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'transparent',
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__nav-item' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'nav_active_color', [
			'label'     => __( 'Active Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__nav-item.is-active' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'nav_active_bg', [
			'label'     => __( 'Active Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__nav-item.is-active' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'nav_typography',
			'selector'       => '{{WRAPPER}} .charity-account-sidebar__nav-item',
			'fields_options' => [
				'typography' => [ 'default' => 'custom' ],
				'font_size'  => [ 'default' => [ 'unit' => 'px', 'size' => 15 ] ],
				'font_weight' => [ 'default' => '500' ],
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Footer ═══════════════ */
		$this->start_controls_section( 'section_style_footer', [
			'label' => __( 'User Footer', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'footer_gap_top', [
			'label'     => __( 'Gap Above Footer', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'   => [ 'size' => 24 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__footer' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'footer_card_bg', [
			'label'     => __( 'Card Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'transparent',
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__footer-card' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'           => 'footer_card_border',
			'selector'       => '{{WRAPPER}} .charity-account-sidebar__footer-card',
			'fields_options' => [
				'color' => [ 'default' => '#EBEBEB' ],
				'width' => [ 'default' => [ 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1', 'unit' => 'px' ] ],
			],
		] );

		$this->add_responsive_control( 'footer_card_radius', [
			'label'     => __( 'Card Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__footer-card' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'footer_card_padding', [
			'label'      => __( 'Card Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '8', 'right' => '8', 'bottom' => '8', 'left' => '8', 'unit' => 'px', 'isLinked' => true ],
			'selectors'  => [ '{{WRAPPER}} .charity-account-sidebar__footer-card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_control( 'avatar_size', [
			'label'     => __( 'Avatar Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 20, 'max' => 80 ] ],
			'default'   => [ 'size' => 32 ],
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__avatar' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'avatar_radius', [
			'label'     => __( 'Avatar Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 50 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__avatar' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'name_color', [
			'label'     => __( 'Name Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__name' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'name_typography',
			'selector'       => '{{WRAPPER}} .charity-account-sidebar__name',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 14 ] ],
				'font_weight' => [ 'default' => '600' ],
			],
		] );

		$this->add_control( 'email_color', [
			'label'     => __( 'Email Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__email' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'email_typography',
			'selector'       => '{{WRAPPER}} .charity-account-sidebar__email',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 12 ] ],
				'font_weight' => [ 'default' => '400' ],
			],
		] );

		$this->add_control( 'logout_color', [
			'label'     => __( 'Logout Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-account-sidebar__logout' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	protected function render() {
		if ( ! function_exists( 'charity_account_render_sidebar' ) ) {
			return;
		}
		// This widget only ever legitimately appears on the real WooCommerce
		// account page — see the matching (longer) comment in
		// widget-account-content.php for why we infer editor/preview from
		// "not the real page" instead of trusting Elementor's own
		// is_edit_mode()/is_preview_mode() detection.
		$on_real_page = function_exists( 'is_account_page' ) && is_account_page();
		$is_editor    = ! $on_real_page;

		// Nothing to show for a logged-out visitor on the REAL page — see
		// widget-account-auth.php. Elementor always wraps widget output in
		// its own element div regardless of whether anything was echoed, so
		// without this the empty wrapper still reserves its column's layout
		// space — hide that wrapper directly via its unique element ID.
		if ( $on_real_page && ! is_user_logged_in() ) {
			if ( function_exists( 'charity_account_hide_widget_wrapper' ) ) {
				charity_account_hide_widget_wrapper( $this );
			}
			return;
		}
		charity_account_render_sidebar( $this->get_settings_for_display(), $is_editor );
	}
}
