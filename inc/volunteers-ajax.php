<?php
/**
 * Volunteer Application Form — AJAX submit handler.
 *
 * Store-first, same rule as the Contact Form (inc/contact-ajax.php): the
 * application is always saved as a `charity_volunteer` post (status
 * "pending") BEFORE any notification mail is attempted, so a mail-delivery
 * failure never loses an applicant — staff can still see and act on it in
 * the Volunteers admin screen (inc/volunteers-admin.php), same "Mail:
 * Failed" fallback the Contact Form's admin list uses.
 *
 * Honeypot + time-trap + IP rate-limiting are copied from inc/contact-
 * ajax.php verbatim — this is the same "anonymous public form" threat
 * model, no reason to design new anti-spam here.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * @param string $ip
 * @return bool True if this IP has made too many attempts recently.
 */
function charity_volunteer_is_rate_limited( $ip ) {
	if ( ! $ip ) {
		return false;
	}
	$key   = 'charity_volunteer_rl_' . md5( $ip );
	$count = (int) get_transient( $key );
	if ( $count >= 5 ) {
		return true;
	}
	set_transient( $key, $count + 1, 60 );
	return false;
}

function charity_volunteer_ajax_submit() {
	if ( ! check_ajax_referer( 'charity_volunteer_nonce', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh the page and try again.', 'charity' ) ), 403 );
	}

	$success_message = isset( $_POST['success_message'] ) && '' !== trim( (string) wp_unslash( $_POST['success_message'] ) )
		? sanitize_text_field( wp_unslash( $_POST['success_message'] ) )
		: __( 'Thanks for applying! We\'ll be in touch soon.', 'charity' );

	// Honeypot + time-trap — see the identical, more-fully-commented version
	// in inc/contact-ajax.php's charity_contact_ajax_submit(). Logged-in
	// staff are exempt for the same reason: testing the form themselves
	// right after publishing it would otherwise always look like a bot.
	$is_privileged = is_user_logged_in() && current_user_can( 'edit_theme_options' );
	$honeypot = isset( $_POST['hp'] ) ? trim( (string) wp_unslash( $_POST['hp'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only checked for emptiness, never stored/output.
	$ts       = isset( $_POST['ts'] ) ? absint( $_POST['ts'] ) : 0;
	$elapsed  = $ts > 0 ? ( time() - $ts ) : -1;
	if ( ! $is_privileged && ( '' !== $honeypot || $elapsed < 1 ) ) {
		wp_send_json_success( array( 'message' => $success_message ) );
	}

	$ip = filter_var( $_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP ) ?: '';
	if ( charity_volunteer_is_rate_limited( $ip ) ) {
		wp_send_json_error( array( 'message' => __( 'Too many submissions — please wait a moment and try again.', 'charity' ) ), 429 );
	}

	$name    = isset( $_POST['name'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['name'] ) ), 0, 150 ) : '';
	$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$phone   = isset( $_POST['phone'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['phone'] ) ), 0, 40 ) : '';
	$team_id = isset( $_POST['team'] ) ? absint( $_POST['team'] ) : 0;
	$message = isset( $_POST['message'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['message'] ) ), 0, 2000 ) : '';
	$event_id = isset( $_POST['event_id'] ) ? absint( $_POST['event_id'] ) : 0;

	$errors = array();
	if ( '' === trim( $name ) ) {
		$errors['name'] = __( 'Please enter your name.', 'charity' );
	}
	if ( '' === $email || ! is_email( $email ) ) {
		$errors['email'] = __( 'Enter a valid email address.', 'charity' );
	}
	// A team_id/event_id that doesn't correspond to a real term/post is
	// dropped rather than rejected outright — someone tampering with those
	// two hidden-ish fields shouldn't be able to block a genuine
	// application over it, it just applies without that link.
	if ( $team_id && ! term_exists( $team_id, 'charity_volunteer_team' ) ) {
		$team_id = 0;
	}
	if ( $event_id && 'charity_event' !== get_post_type( $event_id ) ) {
		$event_id = 0;
	}

	if ( ! empty( $errors ) ) {
		wp_send_json_error( array(
			'message' => __( 'Please fix the highlighted fields.', 'charity' ),
			'fields'  => $errors,
		), 400 );
	}

	$post_id = wp_insert_post( array(
		'post_type'   => 'charity_volunteer',
		'post_status' => 'publish',
		'post_title'  => wp_strip_all_tags( $name ),
	), true );

	if ( is_wp_error( $post_id ) ) {
		wp_send_json_error( array( 'message' => __( 'Could not save your application. Please try again.', 'charity' ) ), 500 );
	}

	update_post_meta( $post_id, '_charity_volunteer_email', $email );
	update_post_meta( $post_id, '_charity_volunteer_phone', $phone );
	update_post_meta( $post_id, '_charity_volunteer_message', $message );
	update_post_meta( $post_id, '_charity_volunteer_status', 'pending' );
	update_post_meta( $post_id, '_charity_volunteer_hours', 0 );
	// 0 for a guest submission — charity_volunteer_get_for_user() (inc/
	// volunteers.php) falls back to matching by email in that case, so a
	// guest who later creates an account with the same address still sees
	// this application in their My Account "My Volunteering" tab.
	update_post_meta( $post_id, '_charity_volunteer_user_id', get_current_user_id() );
	if ( $event_id ) {
		update_post_meta( $post_id, '_charity_volunteer_event_id', $event_id );
	}
	if ( $team_id ) {
		wp_set_object_terms( $post_id, array( $team_id ), 'charity_volunteer_team' );
	}

	// ── Admin notification ──
	$event_title = $event_id ? get_the_title( $event_id ) : '';
	$subject     = $event_title
		? sprintf( __( 'New volunteer application for "%1$s" — %2$s', 'charity' ), $event_title, get_bloginfo( 'name' ) )
		: sprintf( __( 'New volunteer application — %s', 'charity' ), get_bloginfo( 'name' ) );

	$rows = array(
		array( 'label' => __( 'Name', 'charity' ), 'value' => $name ),
		array( 'label' => __( 'Email', 'charity' ), 'value' => $email ),
		array( 'label' => __( 'Phone', 'charity' ), 'value' => $phone ),
	);
	if ( $team_id ) {
		$term = get_term( $team_id, 'charity_volunteer_team' );
		if ( $term && ! is_wp_error( $term ) ) {
			$rows[] = array( 'label' => __( 'Team', 'charity' ), 'value' => $term->name );
		}
	}
	if ( $event_title ) {
		$rows[] = array( 'label' => __( 'Event', 'charity' ), 'value' => $event_title );
	}
	if ( $message ) {
		$rows[] = array( 'label' => __( 'Message', 'charity' ), 'value' => $message );
	}

	$body_rows = '';
	foreach ( $rows as $row ) {
		$body_rows .= '<tr>'
			. '<td style="padding:8px 12px;color:#64748b;font-size:13px;white-space:nowrap;vertical-align:top;">' . esc_html( $row['label'] ) . '</td>'
			. '<td style="padding:8px 12px;color:#1d2327;font-size:13px;">' . nl2br( esc_html( $row['value'] ) ) . '</td>'
			. '</tr>';
	}
	$body = '<div style="font-family:-apple-system,Segoe UI,Roboto,sans-serif;max-width:560px;">'
		. '<table style="border-collapse:collapse;width:100%;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;">' . $body_rows . '</table>'
		. '</div>';

	$sent = wp_mail( get_option( 'admin_email' ), $subject, $body, array( 'Content-Type: text/html; charset=UTF-8', 'Reply-To: ' . $email ) );
	update_post_meta( $post_id, '_charity_volunteer_mail_sent', $sent ? '1' : '0' );

	wp_send_json_success( array( 'message' => $success_message ) );
}
add_action( 'wp_ajax_charity_volunteer_submit', 'charity_volunteer_ajax_submit' );
add_action( 'wp_ajax_nopriv_charity_volunteer_submit', 'charity_volunteer_ajax_submit' );
