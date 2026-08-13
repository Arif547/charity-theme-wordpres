<?php
/**
 * Elementor Widget: Contact Form
 *
 * Fully custom field builder (Repeater) — add/remove/reorder Text, Email,
 * Phone, Textarea, Select or Checkbox fields, mark one Email field as the
 * "Reply-To" address, style every part from the Style tab. Submits over
 * AJAX; the field schema + mail/message settings travel with the rendered
 * form (data-charity-fields / data-charity-settings) so the AJAX handler
 * (inc/contact-ajax.php) never needs to look up this widget instance.
 *
 * Submissions are stored first (Contact Submissions admin screen — see
 * inc/contact-submissions.php), then mailed, so a mail failure never loses
 * a visitor's message.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

class Charity_Widget_Contact_Form extends Widget_Base {

	public function get_name()       { return 'charity_contact_form'; }
	public function get_title()      { return __( 'Contact Form', 'charity' ); }
	public function get_icon()       { return 'eicon-form-horizontal'; }
	public function get_categories() { return [ 'charity-content' ]; }
	public function get_keywords()   { return [ 'contact', 'form', 'email', 'mail', 'message', 'charity' ]; }

	public function get_style_depends()  { return [ 'charity-contact-form' ]; }
	public function get_script_depends() { return [ 'charity-contact-form' ]; }

	const ALLOWED_TYPES = [ 'text', 'email', 'tel', 'date', 'textarea', 'select', 'checkbox' ];

	protected function register_controls() {

		/* ═══════════════ CONTENT: Form Fields ═══════════════ */
		$this->start_controls_section( 'section_fields', [
			'label' => __( 'Form Fields', 'charity' ),
		] );

		$repeater = new Repeater();

		$repeater->add_control( 'field_type', [
			'label'   => __( 'Type', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'text'     => __( 'Text', 'charity' ),
				'email'    => __( 'Email', 'charity' ),
				'tel'      => __( 'Phone', 'charity' ),
				'date'     => __( 'Date', 'charity' ),
				'textarea' => __( 'Textarea', 'charity' ),
				'select'   => __( 'Dropdown', 'charity' ),
				'checkbox' => __( 'Checkbox', 'charity' ),
			],
			'default' => 'text',
		] );

		$repeater->add_control( 'field_label', [
			'label'       => __( 'Label', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => __( 'Field', 'charity' ),
			'label_block' => true,
		] );

		$repeater->add_control( 'field_placeholder', [
			'label'     => __( 'Placeholder', 'charity' ),
			'type'      => Controls_Manager::TEXT,
			'condition' => [ 'field_type' => [ 'text', 'email', 'tel', 'textarea', 'select' ] ],
		] );

		$repeater->add_control( 'field_options', [
			'label'       => __( 'Options', 'charity' ),
			'type'        => Controls_Manager::TEXTAREA,
			'description' => __( 'One option per line.', 'charity' ),
			'condition'   => [ 'field_type' => 'select' ],
		] );

		$repeater->add_control( 'field_required', [
			'label'        => __( 'Required', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
		] );

		$repeater->add_control( 'field_width', [
			'label'   => __( 'Width', 'charity' ),
			'type'    => Controls_Manager::SLIDER,
			'size_units' => [ '%' ],
			'range'   => [ '%' => [ 'min' => 10, 'max' => 100, 'step' => 5 ] ],
			'default' => [ 'unit' => '%', 'size' => 100 ],
		] );

		$repeater->add_control( 'is_reply_email', [
			'label'        => __( 'Use as Reply-To Email', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'description'  => __( 'When you reply to the notification email, it goes to whatever the visitor typed here.', 'charity' ),
			'condition'    => [ 'field_type' => 'email' ],
		] );

		$this->add_control( 'form_fields', [
			'label'       => __( 'Fields', 'charity' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'title_field' => '{{{ field_label }}}',
			'default'     => [
				[ 'field_type' => 'text', 'field_label' => __( 'Name', 'charity' ), 'field_placeholder' => __( 'Your name', 'charity' ), 'field_required' => 'yes', 'field_width' => [ 'unit' => '%', 'size' => 50 ] ],
				[ 'field_type' => 'email', 'field_label' => __( 'Email', 'charity' ), 'field_placeholder' => __( 'you@example.com', 'charity' ), 'field_required' => 'yes', 'field_width' => [ 'unit' => '%', 'size' => 50 ], 'is_reply_email' => 'yes' ],
				[ 'field_type' => 'text', 'field_label' => __( 'Subject', 'charity' ), 'field_placeholder' => __( 'How can we help?', 'charity' ), 'field_required' => '', 'field_width' => [ 'unit' => '%', 'size' => 100 ] ],
				[ 'field_type' => 'textarea', 'field_label' => __( 'Message', 'charity' ), 'field_placeholder' => __( 'Write your message…', 'charity' ), 'field_required' => 'yes', 'field_width' => [ 'unit' => '%', 'size' => 100 ] ],
			],
		] );

		$this->add_control( 'show_labels', [
			'label'        => __( 'Show Field Labels', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'separator'    => 'before',
			'description'  => __( 'Off hides the visible label (relies on Placeholder instead) — the label stays readable to screen readers.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Submit Button ═══════════════ */
		$this->start_controls_section( 'section_button', [
			'label' => __( 'Submit Button', 'charity' ),
		] );

		$this->add_control( 'button_text', [
			'label'   => __( 'Text', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Send Message', 'charity' ),
		] );

		$this->add_control( 'sending_text', [
			'label'   => __( 'Text While Sending', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Sending…', 'charity' ),
		] );

		$this->add_control( 'button_icon', [
			'label'   => __( 'Icon', 'charity' ),
			'type'    => Controls_Manager::ICONS,
			'default' => [ 'value' => 'fas fa-arrow-right', 'library' => 'fa-solid' ],
		] );

		$this->add_control( 'icon_position', [
			'label'     => __( 'Icon Position', 'charity' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'right',
			'options'   => [
				'left'  => __( 'Before Text', 'charity' ),
				'right' => __( 'After Text', 'charity' ),
			],
			'condition' => [ 'button_icon[value]!' => '' ],
		] );

		$this->add_control( 'button_full_width', [
			'label'        => __( 'Full Width', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'selectors'    => [ '{{WRAPPER}} .charity-contact-btn' => 'width: 100%;' ],
		] );

		$this->add_responsive_control( 'button_align', [
			'label'     => __( 'Alignment', 'charity' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start' => [ 'title' => __( 'Left', 'charity' ),  'icon' => 'eicon-text-align-left' ],
				'center'     => [ 'title' => __( 'Center', 'charity' ), 'icon' => 'eicon-text-align-center' ],
				'flex-end'   => [ 'title' => __( 'Right', 'charity' ), 'icon' => 'eicon-text-align-right' ],
			],
			'default'   => 'flex-start',
			'condition' => [ 'button_full_width!' => 'yes' ],
			'selectors' => [ '{{WRAPPER}} .charity-contact-form__foot' => 'justify-content: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Messages ═══════════════ */
		$this->start_controls_section( 'section_messages', [
			'label' => __( 'Messages', 'charity' ),
		] );

		$this->add_control( 'success_message', [
			'label'   => __( 'Success Message', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Thanks! Your message has been sent.', 'charity' ),
		] );

		$this->add_control( 'error_message', [
			'label'   => __( 'Error Message', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Please fix the highlighted fields.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Email Notifications ═══════════════ */
		$this->start_controls_section( 'section_mail', [
			'label' => __( 'Email Notifications', 'charity' ),
		] );

		$this->add_control( 'mail_to', [
			'label'       => __( 'Send To', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => get_option( 'admin_email' ),
			'description' => __( 'Comma-separated for multiple addresses. Leave empty to use the site admin email.', 'charity' ),
		] );

		$this->add_control( 'mail_subject', [
			'label'       => __( 'Subject', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => __( 'New message from {site_name}', 'charity' ),
			'description' => __( 'Use {site_name} or any field label in curly braces, e.g. {Name}, as a placeholder.', 'charity' ),
		] );

		$this->add_control( 'auto_reply', [
			'label'        => __( 'Send Auto-Reply to Visitor', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'separator'    => 'before',
			'description'  => __( 'Sent to whichever field is marked "Use as Reply-To Email".', 'charity' ),
		] );

		$this->add_control( 'auto_reply_subject', [
			'label'     => __( 'Auto-Reply Subject', 'charity' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'We received your message — {site_name}', 'charity' ),
			'condition' => [ 'auto_reply' => 'yes' ],
		] );

		$this->add_control( 'auto_reply_message', [
			'label'     => __( 'Auto-Reply Message', 'charity' ),
			'type'      => Controls_Manager::TEXTAREA,
			'default'   => __( "Thanks for reaching out — we'll get back to you soon.", 'charity' ),
			'condition' => [ 'auto_reply' => 'yes' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Layout ═══════════════ */
		$this->start_controls_section( 'section_style_layout', [
			'label' => __( 'Layout', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'row_gap', [
			'label'     => __( 'Row Gap', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 18 ],
			'selectors' => [ '{{WRAPPER}} .charity-contact-field' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'col_gap', [
			'label'       => __( 'Column Gap', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'     => [ 'size' => 16 ],
			'description' => __( 'The gap between fields that share a row — e.g. two fields both set to 50% width.', 'charity' ),
			// Classic "gutter" pair: the container pulls in by half the gap
			// on each side, each field pushes back out by the same half —
			// this keeps arbitrary widths (25%, 33%, 70% …) exact, since a
			// plain flex `gap` would eat into percentage widths and wrap
			// fields that were meant to share a row.
			'selectors'   => [
				'{{WRAPPER}} .charity-contact-fields' => 'margin-left: calc({{SIZE}}{{UNIT}} / -2); margin-right: calc({{SIZE}}{{UNIT}} / -2);',
				'{{WRAPPER}} .charity-contact-field'  => 'padding-left: calc({{SIZE}}{{UNIT}} / 2); padding-right: calc({{SIZE}}{{UNIT}} / 2);',
			],
		] );

		$this->add_responsive_control( 'label_gap', [
			'label'     => __( 'Label ↔ Field Gap', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'   => [ 'size' => 7 ],
			'selectors' => [ '{{WRAPPER}} .charity-contact-field' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'button_top_gap', [
			'label'     => __( 'Gap Above Button', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 18 ],
			'selectors' => [ '{{WRAPPER}} .charity-contact-form__foot' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Label ═══════════════ */
		$this->start_controls_section( 'section_style_label', [
			'label' => __( 'Label', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'label_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d2327',
			'selectors' => [ '{{WRAPPER}} .charity-contact-field__label' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'required_color', [
			'label'     => __( 'Required Mark Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#dc2626',
			'selectors' => [ '{{WRAPPER}} .charity-contact-field__req' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'label_typography',
			'selector' => '{{WRAPPER}} .charity-contact-field__label',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Fields ═══════════════ */
		$this->start_controls_section( 'section_style_fields', [
			'label' => __( 'Fields (Input / Textarea / Select)', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'field_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '11', 'right' => '16', 'bottom' => '11', 'left' => '16', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-contact-input, {{WRAPPER}} .charity-contact-textarea, {{WRAPPER}} .charity-contact-select' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'field_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-contact-input, {{WRAPPER}} .charity-contact-textarea, {{WRAPPER}} .charity-contact-select' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'field_typography',
			'selector' => '{{WRAPPER}} .charity-contact-input, {{WRAPPER}} .charity-contact-textarea, {{WRAPPER}} .charity-contact-select',
		] );

		$this->start_controls_tabs( 'field_tabs' );

		$this->start_controls_tab( 'field_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'field_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-contact-input, {{WRAPPER}} .charity-contact-textarea, {{WRAPPER}} .charity-contact-select' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'field_text_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d2327',
			'selectors' => [ '{{WRAPPER}} .charity-contact-input, {{WRAPPER}} .charity-contact-textarea, {{WRAPPER}} .charity-contact-select' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'field_placeholder_color', [
			'label'     => __( 'Placeholder Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#94a3b8',
			'selectors' => [ '{{WRAPPER}} .charity-contact-input::placeholder, {{WRAPPER}} .charity-contact-textarea::placeholder' => 'color: {{VALUE}}; opacity: 1;' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'           => 'field_border',
			'selector'       => '{{WRAPPER}} .charity-contact-input, {{WRAPPER}} .charity-contact-textarea, {{WRAPPER}} .charity-contact-select',
			'fields_options' => [
				'color' => [ 'default' => '#d5dbe0' ],
				'width' => [ 'default' => [ 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1', 'unit' => 'px' ] ],
			],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'field_tab_focus', [ 'label' => __( 'Focus', 'charity' ) ] );

		$this->add_control( 'field_border_color_focus', [
			'label'     => __( 'Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-contact-input:focus, {{WRAPPER}} .charity-contact-textarea:focus, {{WRAPPER}} .charity-contact-select:focus' => 'border-color: {{VALUE}};' ],
		] );

		$this->add_control( 'field_shadow_focus', [
			'label'     => __( 'Focus Ring', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(26,26,26,0.15)',
			'selectors' => [ '{{WRAPPER}} .charity-contact-input:focus, {{WRAPPER}} .charity-contact-textarea:focus, {{WRAPPER}} .charity-contact-select:focus' => 'box-shadow: 0 0 0 3px {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control( 'textarea_height', [
			'label'     => __( 'Textarea Height', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 60, 'max' => 400 ] ],
			'default'   => [ 'size' => 120 ],
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-contact-textarea' => 'height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Checkbox ═══════════════ */
		$this->start_controls_section( 'section_style_checkbox', [
			'label' => __( 'Checkbox', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'checkbox_accent', [
			'label'     => __( 'Accent Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-contact-checkbox input' => 'accent-color: {{VALUE}};' ],
		] );

		$this->add_control( 'checkbox_text_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d2327',
			'selectors' => [ '{{WRAPPER}} .charity-contact-checkbox span' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'checkbox_typography',
			'selector' => '{{WRAPPER}} .charity-contact-checkbox span',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Button ═══════════════ */
		/*
		 * Same control IDs + the same .etb-button / .etb-arrow-circle
		 * selectors as Button (charity-button.php) on purpose — the
		 * submit button IS a Button under the hood (see render()),
		 * so both widgets share one visual style and one place to tweak it.
		 */
		$this->start_controls_section( 'section_style_button', [
			'label' => __( 'Button', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->start_controls_tabs( 'button_style_tabs' );

		$this->start_controls_tab( 'button_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'bg_color', [
			'label'     => __( 'Background Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .etb-button' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'text_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .etb-button' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'button_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'bg_color_hover', [
			'label'     => __( 'Background Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .etb-button:hover' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'text_color_hover', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .etb-button:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'button_border_color_hover', [
			'label'     => __( 'Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .etb-button:hover' => 'border-color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'button_shadow_hover',
			'label'    => __( 'Box Shadow', 'charity' ),
			'selector' => '{{WRAPPER}} .etb-button:hover',
		] );

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'            => 'typography',
			'selector'        => '{{WRAPPER}} .etb-button',
			'fields_options'  => [
				'font_size'      => [ 'default' => [ 'unit' => 'px', 'size' => 14 ] ],
				'font_weight'    => [ 'default' => 'bold' ],
				'letter_spacing' => [ 'default' => [ 'unit' => 'px', 'size' => 0.5 ] ],
			],
		] );

		$this->add_responsive_control( 'button_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%' ],
			'default'    => [ 'top' => 8, 'right' => 8, 'bottom' => 8, 'left' => 22, 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .etb-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'button_radius', [
			'label'      => __( 'Border Radius', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ], '%' => [ 'min' => 0, 'max' => 50 ] ],
			'default'    => [ 'unit' => 'px', 'size' => 30 ],
			'selectors'  => [ '{{WRAPPER}} .etb-button' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'button_gap', [
			'label'      => __( 'Gap Between Text & Icon', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => [ 'unit' => 'px', 'size' => 14 ],
			'selectors'  => [ '{{WRAPPER}} .etb-button' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'button_border',
			'selector' => '{{WRAPPER}} .etb-button',
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'button_shadow',
			'selector' => '{{WRAPPER}} .etb-button',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Button Icon ═══════════════ */
		$this->start_controls_section( 'section_style_icon', [
			'label'     => __( 'Button Icon', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'button_icon[value]!' => '' ],
		] );

		$this->add_responsive_control( 'icon_size', [
			'label'      => __( 'Icon Size', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 60 ] ],
			'default'    => [ 'unit' => 'px', 'size' => 14 ],
			'selectors'  => [
				'{{WRAPPER}} .etb-arrow-circle svg, {{WRAPPER}} .etb-arrow-circle i' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; font-size: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'icon_box_size', [
			'label'      => __( 'Icon Box Size', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 16, 'max' => 120 ] ],
			'default'    => [ 'unit' => 'px', 'size' => 32 ],
			'selectors'  => [
				'{{WRAPPER}} .etb-arrow-circle' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .etb-button'       => 'min-height: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'icon_radius', [
			'label'      => __( 'Border Radius', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ], '%' => [ 'min' => 0, 'max' => 50 ] ],
			'default'    => [ 'unit' => '%', 'size' => 50 ],
			'selectors'  => [ '{{WRAPPER}} .etb-arrow-circle' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'icon_transition', [
			'label'     => __( 'Transition Duration (s)', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 2, 'step' => 0.05 ] ],
			'default'   => [ 'unit' => 'px', 'size' => 0.3 ],
			'selectors' => [ '{{WRAPPER}} .etb-arrow-circle' => 'transition: all {{SIZE}}s ease;' ],
		] );

		$this->add_control( 'icon_style_divider', [ 'type' => Controls_Manager::DIVIDER ] );

		$this->start_controls_tabs( 'icon_style_tabs' );

		$this->start_controls_tab( 'icon_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'icon_color', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [
				'{{WRAPPER}} .etb-arrow-circle'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .etb-arrow-circle svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
				'{{WRAPPER}} .etb-arrow-circle i'   => 'color: {{VALUE}};',
			],
		] );

		$this->add_control( 'icon_bg_color', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .etb-arrow-circle' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'icon_border',
			'selector' => '{{WRAPPER}} .etb-arrow-circle',
		] );

		$this->add_control( 'icon_rotate', [
			'label'     => __( 'Rotate (deg)', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => -360, 'max' => 360 ] ],
			'default'   => [ 'unit' => 'px', 'size' => 0 ],
			'selectors' => [ '{{WRAPPER}} .etb-arrow-circle' => 'transform: rotate({{SIZE}}deg);' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'icon_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'icon_color_hover', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [
				'{{WRAPPER}} .etb-button:hover .etb-arrow-circle'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .etb-button:hover .etb-arrow-circle svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
				'{{WRAPPER}} .etb-button:hover .etb-arrow-circle i'   => 'color: {{VALUE}};',
			],
		] );

		$this->add_control( 'icon_bg_color_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .etb-button:hover .etb-arrow-circle' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'icon_border_color_hover', [
			'label'     => __( 'Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .etb-button:hover .etb-arrow-circle' => 'border-color: {{VALUE}};' ],
		] );

		$this->add_control( 'icon_rotate_hover', [
			'label'     => __( 'Rotate (deg)', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => -360, 'max' => 360 ] ],
			'default'   => [ 'unit' => 'px', 'size' => 45 ],
			'selectors' => [ '{{WRAPPER}} .etb-button:hover .etb-arrow-circle' => 'transform: rotate({{SIZE}}deg);' ],
		] );

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ═══════════════ STYLE: Messages ═══════════════ */
		$this->start_controls_section( 'section_style_messages', [
			'label' => __( 'Messages', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'success_heading', [
			'label' => __( 'Success', 'charity' ),
			'type'  => Controls_Manager::HEADING,
		] );

		$this->add_control( 'success_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#e6f4ea',
			'selectors' => [ '{{WRAPPER}} .charity-contact-msg--success' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'success_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-contact-msg--success' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'error_heading', [
			'label'     => __( 'Error', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'error_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#fde8e8',
			'selectors' => [ '{{WRAPPER}} .charity-contact-msg--error' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'error_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#b42318',
			'selectors' => [ '{{WRAPPER}} .charity-contact-msg--error' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$show_labels = 'yes' === ( $s['show_labels'] ?? 'yes' );
		$rows        = is_array( $s['form_fields'] ?? null ) ? $s['form_fields'] : [];

		$schema = [];
		$built  = [];

		foreach ( $rows as $i => $row ) {
			$type = in_array( $row['field_type'] ?? 'text', self::ALLOWED_TYPES, true ) ? $row['field_type'] : 'text';
			$name = 'field_' . $i;

			// SLIDER control value is normally ['unit'=>'%','size'=>N]; also
			// accept a bare number/numeric string for safety.
			$width_raw = $row['field_width'] ?? 100;
			$width_pct = is_array( $width_raw ) ? floatval( $width_raw['size'] ?? 100 ) : floatval( $width_raw );
			$width_pct = max( 10, min( 100, $width_pct ?: 100 ) );

			$built[] = [
				'name'        => $name,
				'type'        => $type,
				'label'       => $row['field_label'] ?? '',
				'placeholder' => $row['field_placeholder'] ?? '',
				'required'    => 'yes' === ( $row['field_required'] ?? '' ),
				'width'       => $width_pct,
				'options'     => 'select' === $type ? array_values( array_filter( array_map( 'trim', explode( "\n", (string) ( $row['field_options'] ?? '' ) ) ) ) ) : [],
				'is_reply'    => 'email' === $type && 'yes' === ( $row['is_reply_email'] ?? '' ),
			];

			$schema[] = [
				'name'     => $name,
				'label'    => $row['field_label'] ?? '',
				'type'     => $type,
				'required' => 'yes' === ( $row['field_required'] ?? '' ),
				'is_reply' => 'email' === $type && 'yes' === ( $row['is_reply_email'] ?? '' ),
			];
		}

		$mail_settings = [
			'mail_to'             => $s['mail_to'] ?? '',
			'mail_subject'        => $s['mail_subject'] ?? '',
			'auto_reply'          => $s['auto_reply'] ?? '',
			'auto_reply_subject'  => $s['auto_reply_subject'] ?? '',
			'auto_reply_message'  => $s['auto_reply_message'] ?? '',
			'success_message'     => $s['success_message'] ?? '',
			'error_message'       => $s['error_message'] ?? '',
		];
		?>
		<form class="charity-contact-form"
			data-nonce="<?php echo esc_attr( wp_create_nonce( 'charity_contact_nonce' ) ); ?>"
			data-fields="<?php echo esc_attr( wp_json_encode( $schema ) ); ?>"
			data-settings="<?php echo esc_attr( wp_json_encode( $mail_settings ) ); ?>"
			novalidate>

			<div class="charity-contact-fields">
				<?php foreach ( $built as $field ) : ?>
					<div class="charity-contact-field" style="width:<?php echo esc_attr( $field['width'] ); ?>%;" data-name="<?php echo esc_attr( $field['name'] ); ?>" data-type="<?php echo esc_attr( $field['type'] ); ?>">

						<?php if ( 'checkbox' === $field['type'] ) : ?>
							<label class="charity-contact-checkbox">
								<input type="checkbox" name="<?php echo esc_attr( $field['name'] ); ?>" <?php echo $field['required'] ? 'aria-required="true"' : ''; ?>>
								<span><?php echo esc_html( $field['label'] ); ?><?php if ( $field['required'] ) : ?><span class="charity-contact-field__req"> *</span><?php endif; ?></span>
							</label>

						<?php else : ?>
							<?php if ( '' !== $field['label'] ) : ?>
								<label class="charity-contact-field__label<?php echo $show_labels ? '' : ' screen-reader-text'; ?>" for="<?php echo esc_attr( $this->get_id() . '-' . $field['name'] ); ?>">
									<?php echo esc_html( $field['label'] ); ?><?php if ( $field['required'] ) : ?><span class="charity-contact-field__req"> *</span><?php endif; ?>
								</label>
							<?php endif; ?>

							<?php if ( 'textarea' === $field['type'] ) : ?>
								<textarea class="charity-contact-textarea" id="<?php echo esc_attr( $this->get_id() . '-' . $field['name'] ); ?>" name="<?php echo esc_attr( $field['name'] ); ?>" placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>" <?php echo $field['required'] ? 'aria-required="true"' : ''; ?>></textarea>

							<?php elseif ( 'select' === $field['type'] ) : ?>
								<select class="charity-contact-select" id="<?php echo esc_attr( $this->get_id() . '-' . $field['name'] ); ?>" name="<?php echo esc_attr( $field['name'] ); ?>" <?php echo $field['required'] ? 'aria-required="true"' : ''; ?>>
									<option value=""><?php echo esc_html( $field['placeholder'] ?: __( 'Select…', 'charity' ) ); ?></option>
									<?php foreach ( $field['options'] as $opt ) : ?>
										<option value="<?php echo esc_attr( $opt ); ?>"><?php echo esc_html( $opt ); ?></option>
									<?php endforeach; ?>
								</select>

							<?php else : ?>
								<input class="charity-contact-input" type="<?php echo esc_attr( $field['type'] ); ?>" id="<?php echo esc_attr( $this->get_id() . '-' . $field['name'] ); ?>" name="<?php echo esc_attr( $field['name'] ); ?>" placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>" <?php echo $field['required'] ? 'aria-required="true"' : ''; ?>>
							<?php endif; ?>
						<?php endif; ?>

						<span class="charity-contact-field__error" aria-live="polite"></span>
					</div>
				<?php endforeach; ?>
			</div>

			<!-- Anti-spam: invisible to humans (aria-hidden, off-screen), still
			     a plain visible text input to a simple bot's DOM scan. No
			     "Website"-style label — that specific wording is a known
			     trigger for Chrome's autofill, which was filling this field
			     for real visitors and making genuine submissions look like spam. -->
			<div class="charity-contact-hp" aria-hidden="true">
				<input type="text" name="hp" tabindex="-1" autocomplete="off">
			</div>
			<input type="hidden" name="ts" value="<?php echo esc_attr( time() ); ?>">

			<div class="charity-contact-msg" role="alert" aria-live="polite" hidden></div>

			<?php
			$has_icon      = ! empty( $s['button_icon']['value'] );
			$icon_position = $s['icon_position'] ?? 'right';
			?>
			<div class="charity-contact-form__foot">
				<!-- Same markup as the Button widget (.etb-button / .etb-arrow-circle)
				     so both share one visual style — see "Button" / "Button Icon" in Style tab. -->
				<button type="submit" class="etb-button charity-contact-btn" data-sending-text="<?php echo esc_attr( $s['sending_text'] ?: __( 'Sending…', 'charity' ) ); ?>" data-default-text="<?php echo esc_attr( $s['button_text'] ?: __( 'Send Message', 'charity' ) ); ?>">
					<?php if ( $has_icon && 'left' === $icon_position ) : ?>
						<span class="etb-arrow-circle">
							<?php Icons_Manager::render_icon( $s['button_icon'], [ 'aria-hidden' => 'true' ] ); ?>
						</span>
					<?php endif; ?>

					<span class="charity-contact-btn-text"><?php echo esc_html( $s['button_text'] ?: __( 'Send Message', 'charity' ) ); ?></span>

					<?php if ( $has_icon && 'right' === $icon_position ) : ?>
						<span class="etb-arrow-circle">
							<?php Icons_Manager::render_icon( $s['button_icon'], [ 'aria-hidden' => 'true' ] ); ?>
						</span>
					<?php endif; ?>
				</button>
			</div>
		</form>
		<?php
	}
}
