<?php
/**
 * Elementor Widget: Account Content
 *
 * The main dashboard panel for the My Account area. A single widget covers
 * both pages (Profile Settings / Security Settings) — which one renders is
 * decided server-side from the current WooCommerce account endpoint (see
 * charity_account_active_endpoint() in inc/my-account.php), not by anything
 * Elementor controls, so both pages stay visible for styling in one place
 * while only ever showing one at a time on the front end. All markup is
 * delegated to inc/my-account-render.php, same split used by
 * widget-order-received.php / inc/checkout-render.php.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

class Charity_Widget_Account_Content extends Widget_Base {

	public function get_name()       { return 'charity_account_content'; }
	public function get_title()      { return __( 'Account Content', 'charity' ); }
	public function get_icon()       { return 'eicon-post-content'; }
	public function get_categories() { return [ 'charity-account' ]; }
	public function get_keywords()   { return [ 'account', 'profile', 'security', 'dashboard', 'charity' ]; }

	public function get_style_depends() { return [ 'charity-my-account' ]; }
	public function get_script_depends() { return [ 'iconify-icon', 'charity-qrcode', 'charity-my-account' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT: Editor Preview ═══════════════ */
		$this->start_controls_section( 'section_editor_preview', [
			'label' => __( 'Editor Preview', 'charity' ),
		] );

		$this->add_control( 'editor_preview_page', [
			'label'       => __( 'Page to Preview Here', 'charity' ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'profile-settings',
			'options'     => [
				'profile-settings'  => __( 'Profile Settings', 'charity' ),
				'my-volunteering'   => __( 'My Volunteering', 'charity' ),
				'my-donations'      => __( 'My Donations', 'charity' ),
				'security-settings' => __( 'Security Settings', 'charity' ),
			],
			'description' => __( 'The live site always shows the page matching the visitor\'s actual URL — this only controls which one you see and can style here in the editor.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Profile Settings ═══════════════ */
		$this->start_controls_section( 'section_content_profile', [
			'label' => __( 'Text — Profile Settings', 'charity' ),
		] );

		$this->add_control( 'profile_heading', [ 'label' => __( 'Heading', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Profile Settings', 'charity' ) ] );
		$this->add_control( 'profile_subheading', [ 'label' => __( 'Subheading', 'charity' ), 'type' => Controls_Manager::TEXTAREA, 'default' => __( 'Manage your personal information and preferences.', 'charity' ) ] );
		$this->add_control( 'personal_info_title', [ 'label' => __( '"Personal Information" Card Title', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Personal Information', 'charity' ) ] );
		$this->add_control( 'personal_info_icon', [ 'label' => __( '"Personal Information" Icon (Iconify name, optional)', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => '' ] );
		$this->add_control( 'change_photo_text', [ 'label' => __( '"Change Photo" Button', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Change Photo', 'charity' ) ] );
		$this->add_control( 'address_info_title', [ 'label' => __( '"Address Information" Card Title', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Address Information', 'charity' ) ] );
		$this->add_control( 'address_info_icon', [ 'label' => __( '"Address Information" Icon (Iconify name, optional)', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => '' ] );
		$this->add_control( 'save_changes_text', [ 'label' => __( '"Save Changes" Button', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Save Changes', 'charity' ) ] );
		$this->add_control( 'emergency_title', [ 'label' => __( '"Emergency Contact" Card Title', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Emergency Contact', 'charity' ) ] );
		$this->add_control( 'emergency_icon', [ 'label' => __( '"Emergency Contact" Icon (Iconify name, optional)', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => 'lucide:phone' ] );
		$this->add_control( 'emergency_subtitle', [ 'label' => __( '"Emergency Contact" Subtitle', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'We\'re here to help you 24/7', 'charity' ) ] );
		$this->add_control( 'update_info_text', [ 'label' => __( '"Update Info" Button', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Update Info', 'charity' ) ] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Security Settings ═══════════════ */
		$this->start_controls_section( 'section_content_security', [
			'label' => __( 'Text — Security Settings', 'charity' ),
		] );

		$this->add_control( 'security_heading', [ 'label' => __( 'Heading', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Password & Security', 'charity' ) ] );
		$this->add_control( 'security_subheading', [ 'label' => __( 'Subheading', 'charity' ), 'type' => Controls_Manager::TEXTAREA, 'default' => __( 'Keep your account safe and up to date.', 'charity' ) ] );
		$this->add_control( 'password_title', [ 'label' => __( '"Change Password" Card Title', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Change Password', 'charity' ) ] );
		$this->add_control( 'password_icon', [ 'label' => __( '"Change Password" Icon (Iconify name, optional)', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => '' ] );
		$this->add_control( 'update_password_text', [ 'label' => __( '"Update Password" Button', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Update Password', 'charity' ) ] );
		$this->add_control( 'twofa_title', [ 'label' => __( '"Two-Factor Authentication" Card Title', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Two-Factor Authentication', 'charity' ) ] );
		$this->add_control( 'twofa_icon', [ 'label' => __( '"Two-Factor Authentication" Icon (Iconify name, optional)', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => '' ] );
		$this->add_control( 'twofa_off_note', [ 'label' => __( '2FA Off — Description', 'charity' ), 'type' => Controls_Manager::TEXTAREA, 'default' => __( 'Add an extra layer of security using an authenticator app like Google Authenticator or Authy.', 'charity' ) ] );
		$this->add_control( 'twofa_enable_text', [ 'label' => __( '"Enable 2FA" Button', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Enable Two-Factor Authentication', 'charity' ) ] );
		$this->add_control( 'twofa_setup_note', [ 'label' => __( '2FA Setup — Scan Instructions', 'charity' ), 'type' => Controls_Manager::TEXTAREA, 'default' => __( 'Scan or manually enter this key into your authenticator app:', 'charity' ) ] );
		$this->add_control( 'twofa_backup_note', [ 'label' => __( '2FA Setup — Backup Codes Note', 'charity' ), 'type' => Controls_Manager::TEXTAREA, 'default' => __( 'Save these backup codes — each one works once if you ever lose your device.', 'charity' ) ] );
		$this->add_control( 'twofa_confirm_text', [ 'label' => __( '"Confirm & Enable" Button', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Confirm & Enable', 'charity' ) ] );
		$this->add_control( 'twofa_on_note', [ 'label' => __( '2FA On — Description', 'charity' ), 'type' => Controls_Manager::TEXTAREA, 'default' => __( 'Two-factor authentication is currently ON for your account.', 'charity' ) ] );
		$this->add_control( 'twofa_disable_text', [ 'label' => __( '"Disable 2FA" Button', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Disable Two-Factor Authentication', 'charity' ) ] );
		$this->add_control( 'login_activity_title', [ 'label' => __( '"Login Activity" Card Title', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Login Activity', 'charity' ) ] );
		$this->add_control( 'login_activity_icon', [ 'label' => __( '"Login Activity" Icon (Iconify name, optional)', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => '' ] );
		$this->add_control( 'login_alert_title', [ 'label' => __( '"Get Login Alert" Toggle Title', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Get login alert', 'charity' ) ] );
		$this->add_control( 'login_alert_subtitle', [ 'label' => __( '"Get Login Alert" Toggle Subtitle', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Get alert when you login.', 'charity' ) ] );
		$this->add_control( 'recent_activity_title', [ 'label' => __( '"Recent Login Activity" Card Title', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Recent login activity', 'charity' ) ] );
		$this->add_control( 'recent_activity_icon', [ 'label' => __( '"Recent Login Activity" Icon (Iconify name, optional)', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => 'fluent:shifts-activity-20-filled' ] );
		$this->add_control( 'recent_activity_subtitle', [ 'label' => __( '"Recent Login Activity" Subtitle', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'We\'re here to help you 24/7', 'charity' ) ] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Need Help card (shared) ═══════════════ */
		$this->start_controls_section( 'section_content_help', [
			'label' => __( 'Text — Need Help Card', 'charity' ),
		] );

		$this->add_control( 'help_title', [ 'label' => __( 'Card Title', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Need help?', 'charity' ) ] );
		$this->add_control( 'help_icon', [ 'label' => __( 'Icon (Iconify name, optional)', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => 'hugeicons:customer-support' ] );
		$this->add_control( 'help_subtitle', [ 'label' => __( 'Subtitle', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'We\'re here to help you 24/7', 'charity' ) ] );
		$this->add_control( 'help_chat_icon', [ 'label' => __( '"Live Chat" Icon (Iconify name)', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => 'ant-design:message-outlined' ] );
		$this->add_control( 'help_chat_text', [ 'label' => __( '"Live Chat" Title', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Live Chat', 'charity' ) ] );
		$this->add_control( 'help_chat_desc', [ 'label' => __( '"Live Chat" Description', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Chat with our support team', 'charity' ) ] );
		$this->add_control( 'help_chat_link', [ 'label' => __( '"Live Chat" Link', 'charity' ), 'type' => Controls_Manager::URL, 'default' => [ 'url' => '' ], 'placeholder' => 'https://…' ] );
		$this->add_control( 'help_support_icon', [ 'label' => __( '"Contact Support" Icon (Iconify name)', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => 'lucide:phone', 'separator' => 'before' ] );
		$this->add_control( 'help_support_text', [ 'label' => __( '"Contact Support" Title', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Contact Support', 'charity' ) ] );
		$this->add_control( 'help_support_desc', [ 'label' => __( '"Contact Support" Description (e.g. phone number)', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( '+321 4545 8989', 'charity' ) ] );
		$this->add_control( 'help_support_link', [ 'label' => __( '"Contact Support" Link', 'charity' ), 'type' => Controls_Manager::URL, 'default' => [ 'url' => 'tel:+3214545 8989' ] ] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Page Heading ═══════════════ */
		/* ═══════════════ STYLE: Content Area ═══════════════ */
		$this->start_controls_section( 'section_style_content_area', [
			'label' => __( 'Content Area', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'content_padding_top', [
			'label'       => __( 'Content Top Padding', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 160 ] ],
			'default'     => [ 'size' => 0 ],
			'tablet_default' => [ 'size' => 0 ],
			'mobile_default'  => [ 'size' => 72 ],
			'selectors'   => [ '{{WRAPPER}} .charity-account-content' => 'padding-top: {{SIZE}}{{UNIT}};' ],
			'description' => __( 'On Mobile (and Tablet if "Also Use on Tablet" is on for the sidebar), this is the clearance below the fixed top bar the sidebar turns into — set too low and page content will sit behind it.', 'charity' ),
		] );
		$this->add_responsive_control( 'content_padding_bottom', [
			'label'       => __( 'Content Bottom Padding', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 160 ] ],
			'default'     => [ 'size' => 0 ],
			'tablet_default' => [ 'size' => 0 ],
			'mobile_default'  => [ 'size' => 88 ],
			'selectors'   => [ '{{WRAPPER}} .charity-account-content' => 'padding-bottom: {{SIZE}}{{UNIT}};' ],
			'description' => __( 'Same idea, for the fixed bottom navigation bar the sidebar turns into on Mobile/Tablet.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Page Heading ═══════════════ */
		$this->start_controls_section( 'section_style_heading', [
			'label' => __( 'Page Heading', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'heading_color', [
			'label'     => __( 'Heading Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-account-page__title' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'heading_typography',
			'selector'       => '{{WRAPPER}} .charity-account-page__title',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 32 ] ],
				'font_weight' => [ 'default' => '600' ],
				'line_height' => [ 'default' => [ 'unit' => 'px', 'size' => 40 ] ],
			],
		] );
		$this->add_control( 'subheading_color', [
			'label'     => __( 'Subheading Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-account-page__subtitle' => 'color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'heading_gap', [
			'label'     => __( 'Gap Below Subheading', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 24 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-page__subtitle' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Cards ═══════════════ */
		$this->start_controls_section( 'section_style_cards', [
			'label' => __( 'Cards', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'card_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-account-card' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'           => 'card_border',
			'selector'       => '{{WRAPPER}} .charity-account-card',
			'fields_options' => [
				'color' => [ 'default' => '#EBEBEB' ],
				'width' => [ 'default' => [ 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1', 'unit' => 'px' ] ],
			],
		] );
		$this->add_responsive_control( 'card_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 16 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-card' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '24', 'right' => '24', 'bottom' => '24', 'left' => '24', 'unit' => 'px', 'isLinked' => true ],
			'selectors'  => [ '{{WRAPPER}} .charity-account-card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_gap', [
			'label'     => __( 'Gap Between Cards', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 20 ],
			'selectors' => [
				'{{WRAPPER}} .charity-account-profile__main, {{WRAPPER}} .charity-account-profile__side' => 'gap: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-account-security__main, {{WRAPPER}} .charity-account-security__side' => 'gap: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_responsive_control( 'page_grid_stack', [
			'label'          => __( 'Stack Cards (1 Column)', 'charity' ),
			'type'           => Controls_Manager::SWITCHER,
			'label_on'       => __( 'Yes', 'charity' ),
			'label_off'      => __( 'No', 'charity' ),
			'return_value'   => 'yes',
			'default'        => '',
			'tablet_default' => '',
			'mobile_default' => 'yes',
			'description'    => __( 'Applies to the Address Information/Emergency Contact/Need Help column layout on both pages (Profile Settings, Security Settings). Defaults to stacked on Mobile, side-by-side on Desktop/Tablet — override per device here.', 'charity' ),
			'selectors'      => [
				'{{WRAPPER}} .charity-account-profile__grid, {{WRAPPER}} .charity-account-security__grid' => 'grid-template-columns: 1fr;',
			],
		] );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'card_shadow',
			'selector' => '{{WRAPPER}} .charity-account-card',
		] );
		$this->add_control( 'card_title_color', [
			'label'     => __( 'Card Title Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-account-card__title' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'card_title_typography',
			'selector'       => '{{WRAPPER}} .charity-account-card__title',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 18 ] ],
				'font_weight' => [ 'default' => '600' ],
				'line_height' => [ 'default' => [ 'unit' => 'px', 'size' => 26 ] ],
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Form Fields ═══════════════ */
		$this->start_controls_section( 'section_style_fields', [
			'label' => __( 'Form Fields', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'field_label_color', [
			'label'     => __( 'Label Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-account-field label' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'field_label_typography',
			'selector'       => '{{WRAPPER}} .charity-account-field label',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 16 ] ],
				'font_weight' => [ 'default' => '600' ],
				'line_height' => [ 'default' => [ 'unit' => 'px', 'size' => 24 ] ],
			],
		] );
		$this->add_control( 'field_bg', [
			'label'     => __( 'Field Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#F3F7F7',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-account-field input, {{WRAPPER}} .charity-account-field select' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'field_text_color', [
			'label'     => __( 'Field Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-account-field input, {{WRAPPER}} .charity-account-field select' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'field_value_typography',
			'selector'       => '{{WRAPPER}} .charity-account-field input, {{WRAPPER}} .charity-account-field select',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 14 ] ],
				'font_weight' => [ 'default' => '400' ],
				'line_height' => [ 'default' => [ 'unit' => 'px', 'size' => 18 ] ],
			],
		] );
		$this->add_responsive_control( 'field_padding', [
			'label'      => __( 'Field Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '13', 'right' => '12', 'bottom' => '13', 'left' => '12', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-account-field input, {{WRAPPER}} .charity-account-field select' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'field_radius', [
			'label'     => __( 'Field Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-field input, {{WRAPPER}} .charity-account-field select' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'field_row_columns', [
			'label'     => __( 'Columns (Full Name/Email, Phone/DOB, etc.)', 'charity' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [
				'2' => __( '2 Columns', 'charity' ),
				'1' => __( '1 Column (stacked)', 'charity' ),
			],
			'default'   => '2',
			'selectors' => [ '{{WRAPPER}} .charity-account-field-row' => 'grid-template-columns: repeat({{VALUE}}, 1fr);' ],
		] );
		$this->add_responsive_control( 'field_row_gap', [
			'label'     => __( 'Gap Between Fields (Row/Column)', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 16 ],
			'selectors' => [
				'{{WRAPPER}} .charity-account-field-row' => 'gap: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-profile-card__fields' => 'gap: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-account-form__fields' => 'gap: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_responsive_control( 'field_gap', [
			'label'     => __( 'Gap Above Save Button', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 24 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-form' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'profile_avatar_gap', [
			'label'     => __( 'Gap Between Avatar and Fields', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 32 ],
			'selectors' => [ '{{WRAPPER}} .charity-profile-card__body' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'divider_line_color', [
			'label'     => __( 'Card Title Divider Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(17, 43, 35, 0.12)',
			'separator' => 'before',
			'selectors' => [
				'{{WRAPPER}} .charity-account-card__title--divided' => 'border-bottom-color: {{VALUE}};',
				'{{WRAPPER}} .charity-account-card__hr' => 'background-color: {{VALUE}};',
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Card Title Icon & Subtitle ═══════════════ */
		$this->start_controls_section( 'section_style_title_icon', [
			'label' => __( 'Card Title Icon & Subtitle', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'title_icon_color', [
			'label'     => __( 'Title Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-account-card__title-icon' => 'color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'title_icon_size', [
			'label'     => __( 'Title Icon Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 10, 'max' => 48 ] ],
			'default'   => [ 'size' => 22 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-card__title-icon' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'title_icon_gap', [
			'label'     => __( 'Gap Between Icon and Title', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 24 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-card__title' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'card_subtitle_color', [
			'label'     => __( 'Card Subtitle Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-account-card__subtitle' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'card_subtitle_typography',
			'selector'       => '{{WRAPPER}} .charity-account-card__subtitle',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 14 ] ],
				'font_weight' => [ 'default' => '400' ],
				'line_height' => [ 'default' => [ 'unit' => 'px', 'size' => 18 ] ],
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Info Rows (Emergency Contact) ═══════════════ */
		$this->start_controls_section( 'section_style_info_rows', [
			'label' => __( 'Info Rows (Emergency Contact)', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'info_row_label_color', [
			'label'     => __( 'Label Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-account-info-row label' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'info_row_label_typography',
			'selector'       => '{{WRAPPER}} .charity-account-info-row label',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 14 ] ],
				'font_weight' => [ 'default' => '600' ],
				'line_height' => [ 'default' => [ 'unit' => 'px', 'size' => 22 ] ],
			],
		] );
		$this->add_control( 'info_row_value_color', [
			'label'     => __( 'Value Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-account-info-row input' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'info_row_value_typography',
			'selector'       => '{{WRAPPER}} .charity-account-info-row input',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 14 ] ],
				'font_weight' => [ 'default' => '400' ],
				'line_height' => [ 'default' => [ 'unit' => 'px', 'size' => 18 ] ],
			],
		] );
		$this->add_control( 'info_row_value_border', [
			'label'     => __( 'Value Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(17, 43, 35, 0.12)',
			'selectors' => [ '{{WRAPPER}} .charity-account-info-row input' => 'border-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'info_row_value_padding', [
			'label'      => __( 'Value Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '8', 'right' => '16', 'bottom' => '8', 'left' => '16', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-account-info-row input' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'info_row_value_radius', [
			'label'     => __( 'Value Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-info-row input' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'info_row_gap', [
			'label'     => __( 'Gap Between Rows', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 16 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-emergency-card .charity-account-form__fields' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Buttons ═══════════════ */
		$this->start_controls_section( 'section_style_buttons', [
			'label' => __( 'Buttons', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'heading_btn_primary', [
			'label' => __( 'Primary Button (Save / Update / Enable)', 'charity' ),
			'type'  => Controls_Manager::HEADING,
		] );

		$this->start_controls_tabs( 'btn_primary_tabs' );

		$this->start_controls_tab( 'btn_primary_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );
		$this->add_control( 'btn_primary_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#064E3B',
			'selectors' => [ '{{WRAPPER}} .charity-account-btn--primary' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_primary_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-account-btn--primary' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_primary_border_color', [
			'label'     => __( 'Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#E0EDE5',
			'selectors' => [ '{{WRAPPER}} .charity-account-btn--primary' => 'border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->start_controls_tab( 'btn_primary_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );
		$this->add_control( 'btn_primary_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#053F2F',
			'selectors' => [ '{{WRAPPER}} .charity-account-btn--primary:hover' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_primary_color_hover', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-account-btn--primary:hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_primary_border_color_hover', [
			'label'     => __( 'Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#064E3B',
			'selectors' => [ '{{WRAPPER}} .charity-account-btn--primary:hover' => 'border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control( 'heading_btn_outline', [
			'label'     => __( 'Outline Button (Change Photo)', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->start_controls_tabs( 'btn_outline_tabs' );

		$this->start_controls_tab( 'btn_outline_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );
		$this->add_control( 'btn_outline_color', [
			'label'     => __( 'Text/Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-account-btn--outline' => 'color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_outline_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'transparent',
			'selectors' => [ '{{WRAPPER}} .charity-account-btn--outline' => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->start_controls_tab( 'btn_outline_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );
		$this->add_control( 'btn_outline_color_hover', [
			'label'     => __( 'Text/Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-account-btn--outline:hover' => 'color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_outline_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#F3F7F7',
			'selectors' => [ '{{WRAPPER}} .charity-account-btn--outline:hover' => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'btn_typography',
			'selector'       => '{{WRAPPER}} .charity-account-btn',
			'separator'      => 'before',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 14 ] ],
				'font_weight' => [ 'default' => '600' ],
				'line_height' => [ 'default' => [ 'unit' => 'px', 'size' => 22 ] ],
			],
		] );
		$this->add_responsive_control( 'btn_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '10', 'right' => '18', 'bottom' => '10', 'left' => '18', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-account-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'btn_border_width', [
			'label'     => __( 'Border Width', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'default'   => [ 'size' => 1 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-btn' => 'border-width: {{SIZE}}{{UNIT}}; border-style: solid;' ],
		] );
		$this->add_responsive_control( 'btn_radius', [
			'label'     => __( 'Button Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-btn' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Badges & Toggles ═══════════════ */
		$this->start_controls_section( 'section_style_badges', [
			'label' => __( 'Badges & Toggles', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'toggle_on_color', [
			'label'     => __( 'Toggle Track "On" Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#DFEED8',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-account-switch input:checked + span' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'toggle_thumb_on_color', [
			'label'     => __( 'Toggle Thumb "On" Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#007B08',
			'selectors' => [ '{{WRAPPER}} .charity-account-switch input:checked + span::before' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'toggle_off_color', [
			'label'     => __( 'Toggle Track "Off" Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#d5dbd8',
			'selectors' => [ '{{WRAPPER}} .charity-account-switch span' => 'background-color: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Notes & Empty States ═══════════════ */
		$this->start_controls_section( 'section_style_notes', [
			'label' => __( 'Notes & Empty States', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'note_color', [
			'label'     => __( 'Note Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'selectors' => [ '{{WRAPPER}} .charity-account-note' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'empty_state_color', [
			'label'     => __( 'Empty State Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'selectors' => [ '{{WRAPPER}} .charity-account-empty' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'hint_color', [
			'label'     => __( 'Hint Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'selectors' => [ '{{WRAPPER}} .charity-account-hint' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Avatar ═══════════════ */
		$this->start_controls_section( 'section_style_avatar', [
			'label' => __( 'Avatar', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'avatar_size', [
			'label'     => __( 'Avatar Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 30, 'max' => 200 ] ],
			'default'   => [ 'size' => 160 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-avatar img' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'avatar_radius', [
			'label'     => __( 'Avatar Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'   => [ 'size' => 12 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-avatar img' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'           => 'avatar_border',
			'selector'       => '{{WRAPPER}} .charity-account-avatar img',
			'fields_options' => [
				'color' => [ 'default' => '#EBEBEB' ],
				'width' => [ 'default' => [ 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'unit' => 'px' ] ],
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Need Help Card ═══════════════ */
		$this->start_controls_section( 'section_style_help', [
			'label' => __( 'Need Help Card', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'help_icon_color', [
			'label'     => __( 'Row Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-account-help-row__icon' => 'color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'help_icon_size', [
			'label'     => __( 'Row Icon Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 10, 'max' => 48 ] ],
			'default'   => [ 'size' => 24 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-help-row__icon' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'help_link_color', [
			'label'     => __( 'Row Title Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-account-help-row__text strong' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'help_row_title_typography',
			'selector'       => '{{WRAPPER}} .charity-account-help-row__text strong',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 14 ] ],
				'font_weight' => [ 'default' => '600' ],
				'line_height' => [ 'default' => [ 'unit' => 'px', 'size' => 22 ] ],
			],
		] );
		$this->add_control( 'help_desc_color', [
			'label'     => __( 'Row Description Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-account-help-row__text span' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'help_row_desc_typography',
			'selector'       => '{{WRAPPER}} .charity-account-help-row__text span',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 14 ] ],
				'font_weight' => [ 'default' => '400' ],
				'line_height' => [ 'default' => [ 'unit' => 'px', 'size' => 18 ] ],
			],
		] );
		$this->add_control( 'help_row_border_color', [
			'label'     => __( 'Row Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#F0F3EF',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-account-help-row' => 'border-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'help_row_radius', [
			'label'     => __( 'Row Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-help-row' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'help_row_padding', [
			'label'      => __( 'Row Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '12', 'right' => '12', 'bottom' => '12', 'left' => '12', 'unit' => 'px', 'isLinked' => true ],
			'selectors'  => [ '{{WRAPPER}} .charity-account-help-row' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'help_row_gap', [
			'label'     => __( 'Gap Between Rows', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 12 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-help-list' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Two-Factor Authentication ═══════════════ */
		$this->start_controls_section( 'section_style_2fa', [
			'label' => __( 'Two-Factor Authentication', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'twofa_secret_bg', [
			'label'     => __( 'Secret Key Box Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#F3F7F7',
			'selectors' => [ '{{WRAPPER}} .charity-2fa__secret-box' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'twofa_secret_color', [
			'label'     => __( 'Secret Key Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-2fa__secret-box code' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'twofa_qr_border_color', [
			'label'     => __( 'QR Box Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#EBEBEB',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-2fa__qr' => 'border-color: {{VALUE}};' ],
		] );
		$this->add_control( 'twofa_backup_bg', [
			'label'     => __( 'Backup Code Chip Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#F3F7F7',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-2fa__backup-codes-list span' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'twofa_backup_color', [
			'label'     => __( 'Backup Code Chip Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-2fa__backup-codes-list span' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Login Activity ═══════════════ */
		$this->start_controls_section( 'section_style_login_activity', [
			'label' => __( 'Login Activity Rows', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'login_row_icon_color', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'selectors' => [ '{{WRAPPER}} .charity-account-login-row iconify-icon' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'login_row_device_color', [
			'label'     => __( 'Device Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-account-login-row__device' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'login_row_time_color', [
			'label'     => __( 'Time Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'selectors' => [ '{{WRAPPER}} .charity-account-login-row__time' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	protected function render() {
		if ( ! function_exists( 'charity_account_render_content' ) ) {
			return;
		}
		// This widget only ever legitimately appears on the real WooCommerce
		// account page. Anywhere else it's being viewed IS the editor —
		// the editor canvas, Elementor's "Preview Changes" tab, or a direct
		// visit to this template's own (obscure, non-public) permalink.
		// Elementor's own is_edit_mode()/is_preview_mode() checks turned out
		// unreliable for the "Preview Changes" tab specifically (Elementor's
		// the_content filter deliberately skips building widget content in
		// preview mode, so those flags can't be trusted to gate our own
		// simulated-content fallback) — inferring from "not the real page"
		// instead sidesteps that entirely.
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
		charity_account_render_content( $this->get_settings_for_display(), $is_editor );
	}
}
