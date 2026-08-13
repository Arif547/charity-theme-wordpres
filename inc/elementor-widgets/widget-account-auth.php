<?php
/**
 * Elementor Widget: Account Auth
 *
 * The logged-out state of the My Account page: a single card that toggles
 * between Login / Register / Forgot Password panels (client-side, no page
 * reload). All processing is WooCommerce's own native WC_Form_Handler
 * (hooked on wp_loaded — fires regardless of which template renders the
 * form), reusing its exact field names/nonces. Placed in the same
 * 'my_account' Theme Builder template as the Account Sidebar and Account
 * Content widgets; renders only when the visitor is NOT logged in (those
 * two widgets do the opposite — see their own render() guards).
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

class Charity_Widget_Account_Auth extends Widget_Base {

	public function get_name()       { return 'charity_account_auth'; }
	public function get_title()      { return __( 'Account Auth (Login/Register)', 'charity' ); }
	public function get_icon()       { return 'eicon-lock-user'; }
	public function get_categories() { return [ 'charity-account' ]; }
	public function get_keywords()   { return [ 'account', 'login', 'register', 'signup', 'auth', 'charity' ]; }

	public function get_style_depends() { return [ 'charity-my-account' ]; }
	public function get_script_depends() { return [ 'iconify-icon', 'charity-my-account' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT: Login ═══════════════ */
		$this->start_controls_section( 'section_content_login', [
			'label' => __( 'Text — Login', 'charity' ),
		] );

		$this->add_control( 'login_heading', [ 'label' => __( 'Heading', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Welcome Back!', 'charity' ) ] );
		$this->add_control( 'login_subheading', [ 'label' => __( 'Subheading', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Login your account to get your access.', 'charity' ) ] );
		$this->add_control( 'login_button_text', [ 'label' => __( '"Login" Button', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Log in', 'charity' ) ] );
		$this->add_control( 'forgot_password_text', [ 'label' => __( '"Forgot password?" Link', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Forgot password?', 'charity' ) ] );
		$this->add_control( 'remember_text', [ 'label' => __( '"Save Login" Checkbox', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Save Login', 'charity' ) ] );
		$this->add_control( 'switch_to_register_text', [ 'label' => __( '"No account?" Text', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Don\'t have an account?', 'charity' ) ] );
		$this->add_control( 'switch_to_register_link', [ 'label' => __( '"Sign Up" Link', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Sign Up', 'charity' ) ] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Register ═══════════════ */
		$this->start_controls_section( 'section_content_register', [
			'label' => __( 'Text — Register', 'charity' ),
		] );

		$this->add_control( 'register_heading', [ 'label' => __( 'Heading', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Create Account!', 'charity' ) ] );
		$this->add_control( 'register_subheading', [ 'label' => __( 'Subheading', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Sign up to start planning your next adventure.', 'charity' ) ] );
		$this->add_control( 'register_button_text', [ 'label' => __( '"Sign Up" Button', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Sign up', 'charity' ) ] );
		$this->add_control( 'terms_text', [ 'label' => __( '"Agree to Terms" Text', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'I agree to the', 'charity' ) ] );
		$this->add_control( 'switch_to_login_text', [ 'label' => __( '"Already have an account?" Text', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Already have an account?', 'charity' ) ] );
		$this->add_control( 'switch_to_login_link', [ 'label' => __( '"Log In" Link', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Log In', 'charity' ) ] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Forgot Password ═══════════════ */
		$this->start_controls_section( 'section_content_forgot', [
			'label' => __( 'Text — Forgot Password', 'charity' ),
		] );

		$this->add_control( 'forgot_heading', [ 'label' => __( 'Heading', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Reset Password', 'charity' ) ] );
		$this->add_control( 'forgot_button_text', [ 'label' => __( '"Send Reset Link" Button', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Send Reset Link', 'charity' ) ] );
		$this->add_control( 'back_to_login_text', [ 'label' => __( '"Remembered?" Text', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Remembered your password?', 'charity' ) ] );
		$this->add_control( 'back_to_login_link', [ 'label' => __( '"Log In" Link', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Log In', 'charity' ) ] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: 2FA Verification ═══════════════ */
		$this->start_controls_section( 'section_content_2fa', [
			'label' => __( 'Text — 2FA Verification', 'charity' ),
		] );

		$this->add_control( 'twofa_verify_heading', [ 'label' => __( 'Heading', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Two-Factor Verification', 'charity' ) ] );
		$this->add_control( 'twofa_verify_note', [ 'label' => __( 'Description', 'charity' ), 'type' => Controls_Manager::TEXTAREA, 'default' => __( 'Enter the 6-digit code from your authenticator app, or one of your backup codes.', 'charity' ) ] );
		$this->add_control( 'twofa_verify_button_text', [ 'label' => __( '"Verify" Button', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Verify & Continue', 'charity' ) ] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Shared ═══════════════ */
		$this->start_controls_section( 'section_content_shared', [
			'label' => __( 'Text — Shared', 'charity' ),
		] );

		$this->add_control( 'divider_text', [ 'label' => __( 'Divider Text', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Or', 'charity' ) ] );
		$this->add_control( 'google_button_text', [ 'label' => __( '"Continue with Google" Button', 'charity' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Continue with Google', 'charity' ) ] );
		$this->add_control( 'google_note', [
			'label' => __( 'Note', 'charity' ),
			'type'  => Controls_Manager::RAW_HTML,
			'raw'   => __( 'The Google button is UI-only for now — real Google Sign-In needs a Google Cloud OAuth app (Client ID/Secret) set up first.', 'charity' ),
			'content_classes' => 'elementor-descriptor',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Card ═══════════════ */
		$this->start_controls_section( 'section_style_card', [
			'label' => __( 'Card', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'card_width', [
			'label'     => __( 'Max Width', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 300, 'max' => 700 ] ],
			'default'   => [ 'size' => 420 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__card' => 'max-width: {{SIZE}}{{UNIT}}; margin-left: auto; margin-right: auto;' ],
		] );

		$this->add_control( 'card_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__card' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'           => 'card_border',
			'selector'       => '{{WRAPPER}} .charity-account-auth__card',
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
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__card' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '32', 'right' => '32', 'bottom' => '32', 'left' => '32', 'unit' => 'px', 'isLinked' => true ],
			'selectors'  => [ '{{WRAPPER}} .charity-account-auth__card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'card_shadow',
			'selector' => '{{WRAPPER}} .charity-account-auth__card',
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
			'selectors' => [
				'{{WRAPPER}} .charity-account-field input, {{WRAPPER}} .charity-account-field select' => 'background-color: {{VALUE}};',
			],
		] );
		$this->add_control( 'field_text_color', [
			'label'     => __( 'Field Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [
				'{{WRAPPER}} .charity-account-field input, {{WRAPPER}} .charity-account-field select' => 'color: {{VALUE}};',
			],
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
			'selectors' => [
				'{{WRAPPER}} .charity-account-field input, {{WRAPPER}} .charity-account-field select' => 'border-radius: {{SIZE}}{{UNIT}};',
			],
		] );
		$this->add_responsive_control( 'field_gap', [
			'label'     => __( 'Gap Between Fields', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 16 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__form' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'password_toggle_color', [
			'label'     => __( 'Password Show/Hide Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-account-password-toggle' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Buttons & Links ═══════════════ */
		$this->start_controls_section( 'section_style_buttons', [
			'label' => __( 'Buttons & Links', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'heading_btn_submit', [
			'label' => __( 'Submit Button (Login/Signup/Send)', 'charity' ),
			'type'  => Controls_Manager::HEADING,
		] );

		$this->start_controls_tabs( 'btn_submit_tabs' );

		$this->start_controls_tab( 'btn_submit_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );
		$this->add_control( 'btn_submit_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__submit' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_submit_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__submit' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_submit_border_color', [
			'label'     => __( 'Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#e5e5e5',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__submit' => 'border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->start_controls_tab( 'btn_submit_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );
		$this->add_control( 'btn_submit_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#000000',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__submit:hover' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_submit_color_hover', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__submit:hover' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'btn_submit_typography',
			'selector'       => '{{WRAPPER}} .charity-account-auth__submit',
			'separator'      => 'before',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 16 ] ],
				'font_weight' => [ 'default' => '600' ],
			],
		] );
		$this->add_responsive_control( 'btn_submit_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 999 ] ],
			'default'   => [ 'size' => 999 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__submit' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'btn_submit_gap', [
			'label'     => __( 'Gap Between Text and Icon', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 12 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__submit' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'btn_submit_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '4', 'right' => '4', 'bottom' => '4', 'left' => '22', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-account-auth__submit' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_control( 'btn_submit_full_width', [
			'label'        => __( 'Full Width', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'selectors'    => [ '{{WRAPPER}} .charity-account-auth__submit' => 'width: 100%;' ],
		] );
		$this->add_responsive_control( 'btn_submit_align', [
			'label'     => __( 'Alignment', 'charity' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start' => [ 'title' => __( 'Left', 'charity' ), 'icon' => 'eicon-text-align-left' ],
				'center'     => [ 'title' => __( 'Center', 'charity' ), 'icon' => 'eicon-text-align-center' ],
				'flex-end'   => [ 'title' => __( 'Right', 'charity' ), 'icon' => 'eicon-text-align-right' ],
			],
			'default'   => 'flex-start',
			'condition' => [ 'btn_submit_full_width!' => 'yes' ],
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__submit' => 'align-self: {{VALUE}};' ],
		] );

		$this->add_control( 'heading_btn_icon', [
			'label'     => __( 'Submit Button Icon', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->start_controls_tabs( 'btn_icon_style_tabs' );

		$this->start_controls_tab( 'btn_icon_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );
		$this->add_control( 'btn_icon_bg', [
			'label'     => __( 'Icon Circle Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__submit-icon' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_icon_color', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__submit-icon' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->start_controls_tab( 'btn_icon_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );
		$this->add_control( 'btn_icon_bg_hover', [
			'label'     => __( 'Icon Circle Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__submit:hover .charity-account-auth__submit-icon' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_icon_color_hover', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__submit:hover .charity-account-auth__submit-icon' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_icon_rotate_hover', [
			'label'     => __( 'Icon Rotate (deg)', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'deg' => [ 'min' => -180, 'max' => 180 ] ],
			'default'   => [ 'unit' => 'deg', 'size' => 45 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__submit:hover .charity-account-auth__submit-icon' => 'transform: rotate({{SIZE}}{{UNIT}});' ],
		] );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control( 'btn_icon_circle_size', [
			'label'     => __( 'Icon Circle Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 20, 'max' => 60 ] ],
			'default'   => [ 'size' => 40 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__submit-icon' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'btn_icon_size', [
			'label'     => __( 'Icon Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 8, 'max' => 26 ] ],
			'default'   => [ 'size' => 14 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__submit-icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'heading_links', [
			'label'     => __( 'Links & Remember Me', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );
		$this->add_control( 'remember_color', [
			'label'     => __( '"Remember Me" Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__remember' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'link_color', [
			'label'     => __( 'Link Color ("Forgot password?", "Sign Up", "Terms & Conditions", etc.)', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [
				'{{WRAPPER}} .charity-account-auth__forgot' => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-account-auth__switch button' => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-account-auth__terms a' => 'color: {{VALUE}};',
			],
		] );
		$this->add_control( 'switch_text_color', [
			'label'     => __( '"Do not have an account?" Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__switch' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'terms_text_color', [
			'label'     => __( '"I agree to the..." Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__terms' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Heading ═══════════════ */
		$this->start_controls_section( 'section_style_heading', [
			'label' => __( 'Heading', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'heading_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__heading' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'heading_typography',
			'selector'       => '{{WRAPPER}} .charity-account-auth__heading',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 34 ] ],
				'font_weight' => [ 'default' => '700' ],
			],
		] );
		$this->add_responsive_control( 'heading_gap', [
			'label'     => __( 'Gap Below Heading', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 10 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__heading' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'subheading_color', [
			'label'     => __( 'Subheading Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__subheading' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'subheading_typography',
			'selector'       => '{{WRAPPER}} .charity-account-auth__subheading',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 15 ] ],
				'font_weight' => [ 'default' => '400' ],
				'line_height' => [ 'default' => [ 'unit' => 'px', 'size' => 22 ] ],
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Divider & Google ═══════════════ */
		$this->start_controls_section( 'section_style_divider', [
			'label' => __( 'Divider & Google Button', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'divider_color', [
			'label'     => __( 'Divider Line/Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'selectors' => [
				'{{WRAPPER}} .charity-account-auth__divider' => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-account-auth__divider::before, {{WRAPPER}} .charity-account-auth__divider::after' => 'background-color: {{VALUE}};',
			],
		] );
		$this->add_control( 'heading_google_btn', [
			'label'     => __( 'Google Button', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->start_controls_tabs( 'google_btn_tabs' );

		$this->start_controls_tab( 'google_btn_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );
		$this->add_control( 'google_btn_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__google' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'google_btn_color', [
			'label'     => __( 'Text/Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__google' => 'color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->start_controls_tab( 'google_btn_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );
		$this->add_control( 'google_btn_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#F3F7F7',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__google:hover:not([disabled])' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'google_btn_color_hover', [
			'label'     => __( 'Text/Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__google:hover:not([disabled])' => 'color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'google_btn_typography',
			'selector'       => '{{WRAPPER}} .charity-account-auth__google',
			'separator'      => 'before',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 14 ] ],
				'font_weight' => [ 'default' => '600' ],
			],
		] );
		$this->add_responsive_control( 'google_btn_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '10', 'right' => '18', 'bottom' => '10', 'left' => '18', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-account-auth__google' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'google_btn_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 999 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__google' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'google_btn_border_width', [
			'label'     => __( 'Border Width', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'default'   => [ 'size' => 1 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__google' => 'border-width: {{SIZE}}{{UNIT}}; border-style: solid;' ],
		] );
		$this->add_responsive_control( 'google_btn_gap', [
			'label'     => __( 'Gap Between Icon and Text', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 10 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__google' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'google_btn_icon_size', [
			'label'     => __( 'Icon Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 10, 'max' => 32 ] ],
			'default'   => [ 'size' => 18 ],
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__google iconify-icon' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Notices ═══════════════ */
		$this->start_controls_section( 'section_style_notices', [
			'label' => __( 'Notices', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'notice_error_bg', [
			'label'     => __( 'Error Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#FBEAEA',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__notice--error' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'notice_error_color', [
			'label'     => __( 'Error Text', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#B3261E',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__notice--error' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'notice_success_bg', [
			'label'     => __( 'Success Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#EEF4F0',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__notice--success' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'notice_success_color', [
			'label'     => __( 'Success Text', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#0b6e54',
			'selectors' => [ '{{WRAPPER}} .charity-account-auth__notice--success' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	protected function render() {
		if ( ! function_exists( 'charity_account_render_auth' ) ) {
			return;
		}
		// This widget only ever legitimately appears on the real WooCommerce
		// account page — see the matching (longer) comment in
		// widget-account-content.php for why we infer editor/preview from
		// "not the real page" instead of trusting Elementor's own
		// is_edit_mode()/is_preview_mode() detection.
		$on_real_page = function_exists( 'is_account_page' ) && is_account_page();

		// On the REAL page: only ever show this to a logged-out visitor (the
		// admin editing/previewing the template IS logged in, but still
		// needs to see/style this widget, so that case falls through below).
		// Elementor always wraps widget output in its own element div
		// regardless of whether anything was echoed, so without this the
		// empty wrapper still reserves its column's layout space — hide
		// that wrapper directly via its unique element ID (see
		// widget-account-content.php for the same pattern, mirrored).
		if ( $on_real_page && is_user_logged_in() ) {
			if ( function_exists( 'charity_account_hide_widget_wrapper' ) ) {
				charity_account_hide_widget_wrapper( $this );
			}
			return;
		}

		charity_account_render_auth( $this->get_settings_for_display() );
	}
}
