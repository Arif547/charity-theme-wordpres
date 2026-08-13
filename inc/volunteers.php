<?php
/**
 * Volunteers — CPT storage + shared helpers for the volunteer engagement
 * feature: the "Volunteer Application Form" Elementor widget (inc/
 * elementor-widgets/widget-volunteer-form.php) creates one of these per
 * submission, the Volunteers admin screen (inc/volunteers-admin.php)
 * reviews/manages them, and an Event can optionally be marked as needing
 * volunteers (see the additions in inc/events.php) so an application can
 * link to a specific event.
 *
 * Same shape as Contact Submissions (inc/contact-submissions.php) —
 * `public => false` because this holds a real person's email/phone
 * submitted through a public form, not public site content, with a fully
 * custom admin UI instead of the native post editor. That's also why
 * there's no register_post_meta()/show_in_rest() here (unlike the
 * Campaign CPT): nothing ever edits this through Gutenberg or the REST
 * API, only the custom admin screen.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ==================================================================
 * 1. Post type + taxonomy
 * ================================================================== */

function charity_volunteer_register_cpt() {
	register_post_type( 'charity_volunteer', array(
		'label'           => __( 'Volunteers', 'charity' ),
		'public'          => false,
		'show_ui'         => false,
		'show_in_menu'    => false,
		'show_in_rest'    => false,
		'capability_type' => 'page',
		'supports'        => array( 'title' ),
	) );

	register_taxonomy( 'charity_volunteer_team', 'charity_volunteer', array(
		'labels'       => array(
			'name'          => __( 'Volunteer Teams', 'charity' ),
			'singular_name' => __( 'Team', 'charity' ),
		),
		'public'       => false,
		'show_ui'      => true,
		'show_in_menu' => false, // managed from the Volunteers admin screen's own filter dropdown, not a separate edit-tags.php link.
		'hierarchical' => false,
		'show_in_rest' => false,
	) );
}
add_action( 'init', 'charity_volunteer_register_cpt' );

/**
 * A handful of sensible starter teams so the "Team" field isn't empty on
 * a fresh install — created once, on theme activation, not re-created if
 * an admin later deletes one on purpose.
 */
function charity_volunteer_maybe_seed_teams() {
	if ( get_option( 'charity_volunteer_teams_seeded' ) ) {
		return;
	}
	foreach ( array( __( 'Events', 'charity' ), __( 'Fundraising', 'charity' ), __( 'Community', 'charity' ), __( 'Admin', 'charity' ) ) as $team ) {
		if ( ! term_exists( $team, 'charity_volunteer_team' ) ) {
			wp_insert_term( $team, 'charity_volunteer_team' );
		}
	}
	update_option( 'charity_volunteer_teams_seeded', 1 );
}
add_action( 'after_switch_theme', 'charity_volunteer_maybe_seed_teams' );
// Also on init (not just theme activation) — covers this feature being
// added to a theme that's already active, where after_switch_theme will
// never fire again.
add_action( 'init', 'charity_volunteer_maybe_seed_teams', 20 );

/* ==================================================================
 * 2. Status
 * ================================================================== */

function charity_volunteer_statuses() {
	return array(
		'pending'  => __( 'Pending', 'charity' ),
		'active'   => __( 'Active', 'charity' ),
		'inactive' => __( 'Inactive', 'charity' ),
		'declined' => __( 'Declined', 'charity' ),
	);
}

function charity_volunteer_status_label( $status ) {
	$statuses = charity_volunteer_statuses();
	return $statuses[ $status ] ?? $statuses['pending'];
}

function charity_volunteer_sanitize_status( $status ) {
	return array_key_exists( $status, charity_volunteer_statuses() ) ? $status : 'pending';
}

/* ==================================================================
 * 3. Meta helpers
 * ================================================================== */

function charity_volunteer_get_email( $id ) {
	return get_post_meta( $id, '_charity_volunteer_email', true );
}

function charity_volunteer_get_phone( $id ) {
	return get_post_meta( $id, '_charity_volunteer_phone', true );
}

function charity_volunteer_get_message( $id ) {
	return get_post_meta( $id, '_charity_volunteer_message', true );
}

function charity_volunteer_get_status( $id ) {
	return charity_volunteer_sanitize_status( get_post_meta( $id, '_charity_volunteer_status', true ) );
}

function charity_volunteer_get_hours( $id ) {
	return max( 0, (float) get_post_meta( $id, '_charity_volunteer_hours', true ) );
}

function charity_volunteer_get_event_id( $id ) {
	return (int) get_post_meta( $id, '_charity_volunteer_event_id', true );
}

/**
 * The WP user this application is tied to, or 0 for a guest application
 * (submitted while logged out — see charity_volunteer_ajax_submit() in
 * inc/volunteers-ajax.php).
 */
function charity_volunteer_get_user_id( $id ) {
	return (int) get_post_meta( $id, '_charity_volunteer_user_id', true );
}

function charity_volunteer_get_notes( $id ) {
	return get_post_meta( $id, '_charity_volunteer_notes', true );
}

function charity_volunteer_mail_was_sent( $id ) {
	return '1' === get_post_meta( $id, '_charity_volunteer_mail_sent', true );
}

/**
 * First team term name for a volunteer, or '' if none assigned.
 */
function charity_volunteer_get_team( $id ) {
	$terms = get_the_terms( $id, 'charity_volunteer_team' );
	return ( $terms && ! is_wp_error( $terms ) && ! empty( $terms ) ) ? $terms[0]->name : '';
}

/**
 * Every existing team term, alphabetical — for the widget's Team select
 * and the admin screen's filter dropdown.
 */
function charity_volunteer_get_all_teams() {
	$terms = get_terms( array(
		'taxonomy'   => 'charity_volunteer_team',
		'hide_empty' => false,
		'orderby'    => 'name',
		'order'      => 'ASC',
	) );
	return is_wp_error( $terms ) ? array() : $terms;
}

/**
 * The most recent volunteer application belonging to a given account — for
 * the My Account "My Volunteering" tab (inc/my-account-render.php), which
 * needs to know "does this logged-in person already have one" before
 * deciding whether to show their status or a "Become a Volunteer" form.
 *
 * Matched by user_id first (reliable, set on every application submitted
 * while logged in — see inc/volunteers-ajax.php), falling back to email
 * for someone who applied as a guest *before* creating an account with the
 * same address — otherwise that earlier application would be orphaned and
 * invisible to them once they do sign up.
 *
 * @return int 0 if none found.
 */
function charity_volunteer_get_for_user( $user_id, $email = '' ) {
	$user_id = (int) $user_id;
	if ( $user_id ) {
		$posts = get_posts( array(
			'post_type'      => 'charity_volunteer',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'fields'         => 'ids',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- single logged-in account lookup, not a public query.
				array( 'key' => '_charity_volunteer_user_id', 'value' => $user_id ),
			),
		) );
		if ( ! empty( $posts ) ) {
			return (int) $posts[0];
		}
	}

	$email = sanitize_email( $email );
	if ( ! $email ) {
		return 0;
	}
	$posts = get_posts( array(
		'post_type'      => 'charity_volunteer',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'fields'         => 'ids',
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- single logged-in account lookup, not a public query.
			array( 'key' => '_charity_volunteer_email', 'value' => $email ),
		),
	) );
	return ! empty( $posts ) ? (int) $posts[0] : 0;
}

/**
 * Creates a pending volunteer application for an existing WP user — shared
 * by the registration-time "I want to volunteer" checkbox and the My
 * Account "Become a Volunteer" mini-form (both in inc/my-account.php), so
 * the two entry points can never drift out of sync on what a fresh
 * application looks like.
 *
 * @return int New volunteer post ID, or 0 on failure.
 */
function charity_volunteer_create_for_user( $user_id, $team_id = 0, $message = '' ) {
	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return 0;
	}

	$name = trim( $user->first_name . ' ' . $user->last_name );
	if ( '' === $name ) {
		$name = $user->display_name ?: $user->user_login;
	}

	$team_id = absint( $team_id );
	if ( $team_id && ! term_exists( $team_id, 'charity_volunteer_team' ) ) {
		$team_id = 0;
	}

	$post_id = wp_insert_post( array(
		'post_type'   => 'charity_volunteer',
		'post_status' => 'publish',
		'post_title'  => wp_strip_all_tags( $name ),
	), true );
	if ( is_wp_error( $post_id ) ) {
		return 0;
	}

	update_post_meta( $post_id, '_charity_volunteer_email', $user->user_email );
	update_post_meta( $post_id, '_charity_volunteer_message', sanitize_textarea_field( $message ) );
	update_post_meta( $post_id, '_charity_volunteer_status', 'pending' );
	update_post_meta( $post_id, '_charity_volunteer_hours', 0 );
	update_post_meta( $post_id, '_charity_volunteer_user_id', $user_id );
	if ( $team_id ) {
		wp_set_object_terms( $post_id, array( $team_id ), 'charity_volunteer_team' );
	}

	return $post_id;
}

/* ==================================================================
 * 4. Event linkage
 * ================================================================== */

/**
 * Every volunteer application/profile currently linked to a given event,
 * excluding declined ones (a declined applicant doesn't count toward that
 * event's "filled" progress) — used by charity_event_volunteers_applied_
 * count() in inc/events.php and the Volunteers admin screen's Event
 * column.
 *
 * @return int[] Volunteer post IDs.
 */
function charity_volunteer_get_for_event( $event_id ) {
	if ( ! $event_id ) {
		return array();
	}
	return get_posts( array(
		'post_type'      => 'charity_volunteer',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- small admin-only lookup.
			'relation' => 'AND',
			array( 'key' => '_charity_volunteer_event_id', 'value' => $event_id ),
			array( 'key' => '_charity_volunteer_status', 'value' => 'declined', 'compare' => '!=' ),
		),
	) );
}
