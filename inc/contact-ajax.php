<?php
/**
 * Contact Form — AJAX submit handler.
 *
 * Store-first: the submission is always saved to the `charity_contact` CPT
 * BEFORE any mail is attempted, so a failed/misconfigured mail server never
 * loses a visitor's message — it just shows up as "Mail: Failed" in
 * Contact Submissions (see inc/contact-submissions.php) for the admin to
 * follow up on manually.
 *
 * The widget embeds its own field schema + mail/message settings directly
 * in the rendered form (data-charity-fields / data-charity-settings), so
 * this file never needs to look up the Elementor widget instance at all.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * @param string $ip
 * @return bool True if this IP has made too many attempts recently.
 */
function charity_contact_is_rate_limited( $ip ) {
	if ( ! $ip ) {
		return false;
	}
	$key   = 'charity_contact_rl_' . md5( $ip );
	$count = (int) get_transient( $key );
	if ( $count >= 5 ) {
		return true;
	}
	set_transient( $key, $count + 1, 60 );
	return false;
}

/**
 * Replace {site_name} and {Field Label} tokens in a subject/message template.
 *
 * @param string $template
 * @param array  $data Ordered list of ['label'=>, 'value'=>].
 * @return string
 */
function charity_contact_replace_tokens( $template, $data ) {
	$out = str_replace( '{site_name}', get_bloginfo( 'name' ), $template );
	foreach ( (array) $data as $row ) {
		if ( empty( $row['label'] ) ) {
			continue;
		}
		$out = str_replace( '{' . $row['label'] . '}', $row['value'] ?? '', $out );
	}
	return $out;
}

function charity_contact_build_mail_body( $data, $intro = '' ) {
	$rows = '';
	foreach ( (array) $data as $row ) {
		if ( empty( $row['label'] ) ) {
			continue;
		}
		$rows .= '<tr>'
			. '<td style="padding:8px 12px;color:#64748b;font-size:13px;white-space:nowrap;vertical-align:top;">' . esc_html( $row['label'] ) . '</td>'
			. '<td style="padding:8px 12px;color:#1d2327;font-size:13px;">' . nl2br( esc_html( (string) ( $row['value'] ?? '' ) ) ) . '</td>'
			. '</tr>';
	}

	$html = '<div style="font-family:-apple-system,Segoe UI,Roboto,sans-serif;max-width:560px;">';
	if ( $intro ) {
		$html .= '<p style="font-size:14px;color:#1d2327;">' . nl2br( esc_html( $intro ) ) . '</p>';
	}
	$html .= '<table style="border-collapse:collapse;width:100%;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;">' . $rows . '</table>';
	$html .= '</div>';

	return $html;
}

function charity_contact_ajax_submit() {
	if ( ! check_ajax_referer( 'charity_contact_nonce', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh the page and try again.', 'charity' ) ), 403 );
	}

	// (string) casts guard against a crafted request sending these as arrays
	// (e.g. settings[]=x) — wp_unslash() would return an array, and passing
	// that straight to json_decode()/trim() throws an uncaught TypeError in
	// PHP 8 (fatal 500) instead of failing gracefully. Casting first turns
	// it into "Array", which json_decode() simply fails to parse (→ null).
	$settings_json = isset( $_POST['settings'] ) ? (string) wp_unslash( $_POST['settings'] ) : '';
	$settings      = json_decode( $settings_json, true );
	$settings      = is_array( $settings ) ? $settings : array();

	$success_message = ! empty( $settings['success_message'] )
		? sanitize_text_field( $settings['success_message'] )
		: __( 'Thanks! Your message has been sent.', 'charity' );

	// Honeypot + time-trap: pretend success so bots don't learn they were
	// caught and keep hammering with adjusted payloads. Logged-in users who
	// can manage the theme are exempt — this is exactly the "site owner
	// testing the form right after publishing it" case the 3s→1s change
	// below already tried to route around, and a fake-success response
	// with nothing actually stored is indistinguishable from a real bug
	// when you're the one testing it.
	$is_privileged = is_user_logged_in() && current_user_can( 'edit_theme_options' );
	$honeypot = isset( $_POST['hp'] ) ? trim( (string) wp_unslash( $_POST['hp'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only checked for emptiness, never stored/output.
	$ts       = isset( $_POST['ts'] ) ? absint( $_POST['ts'] ) : 0;
	$elapsed  = $ts > 0 ? ( time() - $ts ) : -1;
	// 1s, not the more common 3s — a genuine visitor filling in several
	// fields is never this fast, but 3s was fast enough to false-positive
	// on a person testing the form quickly right after publishing it.
	if ( ! $is_privileged && ( '' !== $honeypot || $elapsed < 1 ) ) {
		wp_send_json_success( array( 'message' => $success_message ) );
	}

	$ip = filter_var( $_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP ) ?: '';
	if ( charity_contact_is_rate_limited( $ip ) ) {
		wp_send_json_error( array( 'message' => __( 'Too many submissions — please wait a moment and try again.', 'charity' ) ), 429 );
	}

	$fields_json = isset( $_POST['fields'] ) ? (string) wp_unslash( $_POST['fields'] ) : '';
	$fields      = json_decode( $fields_json, true );
	if ( ! is_array( $fields ) || empty( $fields ) ) {
		wp_send_json_error( array( 'message' => __( 'Bad request.', 'charity' ) ), 400 );
	}

	$allowed_types = array( 'text', 'email', 'tel', 'date', 'textarea', 'select', 'checkbox' );
	$data          = array();
	$errors        = array();
	$reply_email   = '';

	foreach ( $fields as $field ) {
		if ( ! is_array( $field ) || empty( $field['name'] ) || empty( $field['type'] ) || ! in_array( $field['type'], $allowed_types, true ) ) {
			continue;
		}
		$name     = sanitize_key( $field['name'] );
		$label    = isset( $field['label'] ) ? sanitize_text_field( $field['label'] ) : $name;
		$type     = $field['type'];
		$required = ! empty( $field['required'] );
		$raw      = $field['value'] ?? '';

		switch ( $type ) {
			case 'email':
				$value = sanitize_email( trim( (string) $raw ) );
				if ( $required && '' === $value ) {
					$errors[ $name ] = __( 'This field is required.', 'charity' );
				} elseif ( '' !== $value && ! is_email( $value ) ) {
					$errors[ $name ] = __( 'Enter a valid email address.', 'charity' );
				}
				if ( '' !== $value && is_email( $value ) && ( empty( $reply_email ) || ! empty( $field['is_reply'] ) ) ) {
					$reply_email = $value;
				}
				break;

			case 'textarea':
				$value = mb_substr( sanitize_textarea_field( (string) $raw ), 0, 5000 );
				if ( $required && '' === trim( $value ) ) {
					$errors[ $name ] = __( 'This field is required.', 'charity' );
				}
				break;

			case 'date':
				$value = sanitize_text_field( trim( (string) $raw ) );
				if ( $required && '' === $value ) {
					$errors[ $name ] = __( 'This field is required.', 'charity' );
				} elseif ( '' !== $value && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
					$errors[ $name ] = __( 'Enter a valid date.', 'charity' );
				}
				break;

			case 'checkbox':
				$value = ! empty( $raw ) ? __( 'Yes', 'charity' ) : __( 'No', 'charity' );
				if ( $required && empty( $raw ) ) {
					$errors[ $name ] = __( 'This must be checked.', 'charity' );
				}
				break;

			default: // text, tel, select
				$value = mb_substr( sanitize_text_field( (string) $raw ), 0, 500 );
				if ( $required && '' === trim( $value ) ) {
					$errors[ $name ] = __( 'This field is required.', 'charity' );
				}
		}

		$data[] = array( 'label' => $label, 'value' => $value );
	}

	if ( ! empty( $errors ) ) {
		wp_send_json_error( array(
			'message' => ! empty( $settings['error_message'] ) ? sanitize_text_field( $settings['error_message'] ) : __( 'Please fix the highlighted fields.', 'charity' ),
			'fields'  => $errors,
		), 400 );
	}

	// post_title: first non-empty short text-ish value, else the reply email.
	$title = '';
	foreach ( $data as $row ) {
		if ( ! empty( $row['value'] ) && mb_strlen( (string) $row['value'] ) <= 80 ) {
			$title = $row['value'];
			break;
		}
	}
	if ( '' === $title ) {
		$title = $reply_email ?: __( 'Contact Submission', 'charity' );
	}

	$page_title = isset( $_POST['page_title'] ) ? sanitize_text_field( wp_unslash( $_POST['page_title'] ) ) : '';
	$page_url   = isset( $_POST['page_url'] ) ? esc_url_raw( wp_unslash( $_POST['page_url'] ) ) : '';

	$post_id = wp_insert_post( array(
		'post_type'   => 'charity_contact',
		'post_status' => 'publish',
		'post_title'  => wp_strip_all_tags( $title ),
	), true );

	if ( is_wp_error( $post_id ) ) {
		wp_send_json_error( array( 'message' => __( 'Could not save your message. Please try again.', 'charity' ) ), 500 );
	}

	update_post_meta( $post_id, '_charity_contact_data', wp_json_encode( $data ) );
	update_post_meta( $post_id, '_charity_contact_email', $reply_email );
	update_post_meta( $post_id, '_charity_contact_page', wp_json_encode( array( 'title' => $page_title, 'url' => $page_url ) ) );
	update_post_meta( $post_id, '_charity_contact_ip', $ip );
	update_post_meta( $post_id, '_charity_contact_read', '0' );
	update_post_meta( $post_id, '_charity_contact_mail_sent', '0' );

	// ── Admin notification ──
	$mail_to = array();
	if ( ! empty( $settings['mail_to'] ) ) {
		foreach ( explode( ',', $settings['mail_to'] ) as $addr ) {
			$addr = sanitize_email( trim( $addr ) );
			if ( $addr && is_email( $addr ) ) {
				$mail_to[] = $addr;
			}
		}
	}
	if ( empty( $mail_to ) ) {
		$mail_to[] = get_option( 'admin_email' );
	}

	$subject_tpl = ! empty( $settings['mail_subject'] ) ? $settings['mail_subject'] : __( 'New message from {site_name}', 'charity' );
	$subject     = wp_strip_all_tags( charity_contact_replace_tokens( sanitize_text_field( $subject_tpl ), $data ) );
	$body        = charity_contact_build_mail_body( $data );

	$headers = array( 'Content-Type: text/html; charset=UTF-8' );
	if ( $reply_email ) {
		$headers[] = 'Reply-To: ' . $reply_email;
	}

	$sent = wp_mail( $mail_to, $subject, $body, $headers );
	update_post_meta( $post_id, '_charity_contact_mail_sent', $sent ? '1' : '0' );

	// ── Optional auto-reply to the visitor ──
	if ( $sent && $reply_email && 'yes' === ( $settings['auto_reply'] ?? '' ) ) {
		$ar_subject = ! empty( $settings['auto_reply_subject'] )
			? charity_contact_replace_tokens( sanitize_text_field( $settings['auto_reply_subject'] ), $data )
			: sprintf( __( 'We received your message — %s', 'charity' ), get_bloginfo( 'name' ) );
		$ar_message = ! empty( $settings['auto_reply_message'] )
			? charity_contact_replace_tokens( sanitize_textarea_field( $settings['auto_reply_message'] ), $data )
			: __( 'Thanks for reaching out — we\'ll get back to you soon.', 'charity' );

		wp_mail(
			$reply_email,
			wp_strip_all_tags( $ar_subject ),
			'<div style="font-family:-apple-system,Segoe UI,Roboto,sans-serif;font-size:14px;color:#1d2327;">' . nl2br( esc_html( $ar_message ) ) . '</div>',
			array( 'Content-Type: text/html; charset=UTF-8' )
		);
	}

	wp_send_json_success( array( 'message' => $success_message ) );
}
add_action( 'wp_ajax_charity_contact_submit', 'charity_contact_ajax_submit' );
add_action( 'wp_ajax_nopriv_charity_contact_submit', 'charity_contact_ajax_submit' );
