<?php
/**
 * Elementor Widget: Volunteer Application Form
 *
 * A fixed-field application form (Name/Email/Phone/Team/Message) — unlike
 * the Contact Form widget's dynamic field builder, this schema is fixed
 * on purpose, since the AJAX handler (inc/volunteers-ajax.php) always
 * needs the same shape to create a `charity_volunteer` post (inc/
 * volunteers.php). Submitting creates one with status "pending" for
 * review on the Volunteers admin screen (inc/volunteers-admin.php).
 *
 * Can link an application to a specific Event two ways: "Auto (current
 * Event page)" resolves the linked event from whatever Event this widget
 * happens to be placed on (so one widget design works for every event
 * without per-page configuration), or "Manual" picks one explicitly for
 * placement anywhere else (e.g. a dedicated "Volunteer with us" page).
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

class Charity_Widget_Volunteer_Form extends Widget_Base {

	public function get_name()       { return 'charity_volunteer_form'; }
	public function get_title()      { return __( 'Volunteer Application Form', 'charity' ); }
	public function get_icon()       { return 'eicon-form-horizontal'; }
	public function get_categories() { return [ 'charity-events' ]; }
	public function get_keywords()   { return [ 'volunteer', 'apply', 'application', 'form', 'signup', 'charity' ]; }

	public function get_style_depends()  { return [ 'charity-volunteer-form' ]; }
	public function get_script_depends() { return [ 'charity-volunteer-form' ]; }

	private function event_options() {
		$options = [ '' => __( '— Select an event —', 'charity' ) ];
		$posts   = get_posts( [
			'post_type'      => 'charity_event',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		] );
		foreach ( $posts as $post ) {
			$options[ $post->ID ] = $post->post_title;
		}
		return $options;
	}

	protected function register_controls() {

		/* ═══════════════ CONTENT: Fields ═══════════════ */
		$this->start_controls_section( 'section_fields', [
			'label' => __( 'Fields', 'charity' ),
		] );

		$this->add_control( 'show_phone', [
			'label'   => __( 'Show Phone Field', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'show_team', [
			'label'       => __( 'Show Team Field', 'charity' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => __( 'Populated from Volunteer Teams — manage the list from the Volunteers admin screen.', 'charity' ),
		] );

		$this->add_control( 'show_message', [
			'label'   => __( 'Show Message Field', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'message_label', [
			'label'     => __( 'Message Field Label', 'charity' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'Availability / Message', 'charity' ),
			'condition' => [ 'show_message' => 'yes' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Event Link ═══════════════ */
		$this->start_controls_section( 'section_event', [
			'label' => __( 'Event Link', 'charity' ),
		] );

		$this->add_control( 'event_mode', [
			'label'   => __( 'Link Application To', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'auto',
			'options' => [
				'none'   => __( 'Nothing (general volunteer signup)', 'charity' ),
				'auto'   => __( 'Auto — the Event this widget is placed on', 'charity' ),
				'manual' => __( 'Manual — a specific event', 'charity' ),
			],
		] );

		$this->add_control( 'event_id', [
			'label'     => __( 'Event', 'charity' ),
			'type'      => Controls_Manager::SELECT2,
			'options'   => $this->event_options(),
			'condition' => [ 'event_mode' => 'manual' ],
		] );

		$this->add_control( 'show_event_note', [
			'label'       => __( 'Show "Applying to help with…" Note', 'charity' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'condition'   => [ 'event_mode!' => 'none' ],
			'description' => __( 'Only shown when an event was actually resolved.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Messages ═══════════════ */
		$this->start_controls_section( 'section_messages', [
			'label' => __( 'Text & Messages', 'charity' ),
		] );

		$this->add_control( 'button_text', [
			'label'   => __( 'Button Text', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Apply to Volunteer', 'charity' ),
		] );

		$this->add_control( 'button_sending_text', [
			'label'   => __( 'Button Text (Sending)', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Sending…', 'charity' ),
		] );

		$this->add_control( 'success_message', [
			'label'   => __( 'Success Message', 'charity' ),
			'type'    => Controls_Manager::TEXTAREA,
			'default' => __( 'Thanks for applying! We\'ll be in touch soon.', 'charity' ),
		] );

		$this->add_control( 'error_message', [
			'label'   => __( 'Error Message', 'charity' ),
			'type'    => Controls_Manager::TEXTAREA,
			'default' => __( 'Something went wrong. Please try again.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Fields ═══════════════ */
		$this->start_controls_section( 'section_style_fields', [
			'label' => __( 'Fields', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'field_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '11', 'right' => '16', 'bottom' => '11', 'left' => '16', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-vf__input, {{WRAPPER}} .charity-vf__textarea, {{WRAPPER}} .charity-vf__select' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'field_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-vf__input, {{WRAPPER}} .charity-vf__textarea, {{WRAPPER}} .charity-vf__select' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'field_typography',
			'selector' => '{{WRAPPER}} .charity-vf__input, {{WRAPPER}} .charity-vf__textarea, {{WRAPPER}} .charity-vf__select',
		] );

		$this->start_controls_tabs( 'field_tabs' );

		$this->start_controls_tab( 'field_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'field_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-vf__input, {{WRAPPER}} .charity-vf__textarea, {{WRAPPER}} .charity-vf__select' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'field_text_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d2327',
			'selectors' => [ '{{WRAPPER}} .charity-vf__input, {{WRAPPER}} .charity-vf__textarea, {{WRAPPER}} .charity-vf__select' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'field_placeholder_color', [
			'label'     => __( 'Placeholder Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#94a3b8',
			'selectors' => [ '{{WRAPPER}} .charity-vf__input::placeholder, {{WRAPPER}} .charity-vf__textarea::placeholder' => 'color: {{VALUE}}; opacity: 1;' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'           => 'field_border',
			'selector'       => '{{WRAPPER}} .charity-vf__input, {{WRAPPER}} .charity-vf__textarea, {{WRAPPER}} .charity-vf__select',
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
			'default'   => 'var(--charity-accent-light, #0b6e54)',
			'selectors' => [ '{{WRAPPER}} .charity-vf__input:focus, {{WRAPPER}} .charity-vf__textarea:focus, {{WRAPPER}} .charity-vf__select:focus' => 'border-color: {{VALUE}};' ],
		] );

		$this->add_control( 'field_shadow_focus', [
			'label'     => __( 'Focus Ring', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(11,110,84,0.15)',
			'selectors' => [ '{{WRAPPER}} .charity-vf__input:focus, {{WRAPPER}} .charity-vf__textarea:focus, {{WRAPPER}} .charity-vf__select:focus' => 'box-shadow: 0 0 0 3px {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control( 'textarea_height', [
			'label'     => __( 'Textarea Height', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 60, 'max' => 400 ] ],
			'default'   => [ 'size' => 110 ],
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-vf__textarea' => 'height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Labels ═══════════════ */
		$this->start_controls_section( 'section_style_labels', [
			'label' => __( 'Labels', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'label_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d2327',
			'selectors' => [ '{{WRAPPER}} .charity-vf__label' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'label_typography',
			'selector' => '{{WRAPPER}} .charity-vf__label',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Button ═══════════════ */
		$this->start_controls_section( 'section_style_button', [
			'label' => __( 'Button', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'button_typography',
			'selector' => '{{WRAPPER}} .charity-vf__submit',
		] );

		$this->add_responsive_control( 'button_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '13', 'right' => '28', 'bottom' => '13', 'left' => '28', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-vf__submit' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'button_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 999 ],
			'selectors' => [ '{{WRAPPER}} .charity-vf__submit' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab( 'button_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'button_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => get_theme_mod( 'charity_donate_bg', '#e8722c' ),
			'selectors' => [ '{{WRAPPER}} .charity-vf__submit' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );

		$this->add_control( 'button_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => get_theme_mod( 'charity_donate_color', '#ffffff' ),
			'selectors' => [ '{{WRAPPER}} .charity-vf__submit' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'button_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'button_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-vf__submit:hover' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );

		$this->add_control( 'button_color_hover', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-vf__submit:hover' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ═══════════════ STYLE: Messages ═══════════════ */
		$this->start_controls_section( 'section_style_messages', [
			'label' => __( 'Success / Error Messages', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'success_bg', [
			'label'     => __( 'Success Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#e6f4ea',
			'selectors' => [ '{{WRAPPER}} .charity-vf__msg--success' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'success_color', [
			'label'     => __( 'Success Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1e7e34',
			'selectors' => [ '{{WRAPPER}} .charity-vf__msg--success' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'error_bg', [
			'label'     => __( 'Error Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#fbe9e7',
			'selectors' => [ '{{WRAPPER}} .charity-vf__msg--error' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'error_color', [
			'label'     => __( 'Error Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#c0392b',
			'selectors' => [ '{{WRAPPER}} .charity-vf__msg--error' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	/**
	 * Resolves which Event (if any) this application should link to,
	 * per the "Link Application To" content control.
	 */
	private function resolve_event_id( $settings ) {
		if ( 'manual' === $settings['event_mode'] ) {
			return absint( $settings['event_id'] );
		}
		if ( 'auto' === $settings['event_mode'] && is_singular( 'charity_event' ) ) {
			return get_the_ID();
		}
		return 0;
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$event_id    = $this->resolve_event_id( $s );
		$event_title = $event_id ? get_the_title( $event_id ) : '';
		$teams       = function_exists( 'charity_volunteer_get_all_teams' ) ? charity_volunteer_get_all_teams() : [];
		$widget_id   = $this->get_id();
		?>
		<form class="charity-vf"
			data-nonce="<?php echo esc_attr( wp_create_nonce( 'charity_volunteer_nonce' ) ); ?>"
			data-event-id="<?php echo esc_attr( $event_id ); ?>"
			data-success-message="<?php echo esc_attr( $s['success_message'] ); ?>"
			data-error-message="<?php echo esc_attr( $s['error_message'] ); ?>"
			novalidate>

			<?php if ( $event_title && 'yes' === $s['show_event_note'] ) : ?>
				<p class="charity-vf__event-note">
					<?php
					printf(
						/* translators: %s: event title */
						esc_html__( 'Applying to help with: %s', 'charity' ),
						'<strong>' . esc_html( $event_title ) . '</strong>'
					);
					?>
				</p>
			<?php endif; ?>

			<div class="charity-vf__field" data-name="name">
				<label class="charity-vf__label" for="charity-vf-name-<?php echo esc_attr( $widget_id ); ?>"><?php esc_html_e( 'Name', 'charity' ); ?></label>
				<input class="charity-vf__input" type="text" id="charity-vf-name-<?php echo esc_attr( $widget_id ); ?>" name="name" required>
				<span class="charity-vf__error"></span>
			</div>

			<div class="charity-vf__field" data-name="email">
				<label class="charity-vf__label" for="charity-vf-email-<?php echo esc_attr( $widget_id ); ?>"><?php esc_html_e( 'Email', 'charity' ); ?></label>
				<input class="charity-vf__input" type="email" id="charity-vf-email-<?php echo esc_attr( $widget_id ); ?>" name="email" required>
				<span class="charity-vf__error"></span>
			</div>

			<?php if ( 'yes' === $s['show_phone'] ) : ?>
				<div class="charity-vf__field" data-name="phone">
					<label class="charity-vf__label" for="charity-vf-phone-<?php echo esc_attr( $widget_id ); ?>"><?php esc_html_e( 'Phone', 'charity' ); ?></label>
					<input class="charity-vf__input" type="tel" id="charity-vf-phone-<?php echo esc_attr( $widget_id ); ?>" name="phone">
				</div>
			<?php endif; ?>

			<?php if ( 'yes' === $s['show_team'] && ! empty( $teams ) ) : ?>
				<div class="charity-vf__field" data-name="team">
					<label class="charity-vf__label" for="charity-vf-team-<?php echo esc_attr( $widget_id ); ?>"><?php esc_html_e( 'Team', 'charity' ); ?></label>
					<select class="charity-vf__select" id="charity-vf-team-<?php echo esc_attr( $widget_id ); ?>" name="team">
						<option value=""><?php esc_html_e( '— Select a team —', 'charity' ); ?></option>
						<?php foreach ( $teams as $term ) : ?>
							<option value="<?php echo esc_attr( $term->term_id ); ?>"><?php echo esc_html( $term->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endif; ?>

			<?php if ( 'yes' === $s['show_message'] ) : ?>
				<div class="charity-vf__field" data-name="message">
					<label class="charity-vf__label" for="charity-vf-message-<?php echo esc_attr( $widget_id ); ?>"><?php echo esc_html( $s['message_label'] ); ?></label>
					<textarea class="charity-vf__textarea" id="charity-vf-message-<?php echo esc_attr( $widget_id ); ?>" name="message"></textarea>
				</div>
			<?php endif; ?>

			<!-- Honeypot — visually hidden (not display:none, which is too
			     obvious a tell and can trigger autofill) rather than a real
			     field a genuine visitor would ever fill in. -->
			<div class="charity-vf__hp" aria-hidden="true">
				<input type="text" name="hp" tabindex="-1" autocomplete="off">
			</div>
			<input type="hidden" name="ts" value="<?php echo esc_attr( time() ); ?>">

			<div class="charity-vf__msg" role="alert" aria-live="polite" hidden></div>

			<button type="submit" class="charity-vf__submit" data-default-text="<?php echo esc_attr( $s['button_text'] ); ?>" data-sending-text="<?php echo esc_attr( $s['button_sending_text'] ); ?>">
				<?php echo esc_html( $s['button_text'] ); ?>
			</button>
		</form>
		<?php
	}
}
