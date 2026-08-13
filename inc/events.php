<?php
/**
 * Events — an "Event" post type so an admin can add an event the same way
 * they'd add a Post: title, featured image, description, then an "Event
 * Details" box for the date, time, location and register link. Publishing
 * it adds it to the /events/ archive (nearest-upcoming first) and gives it
 * its own page automatically; it can also be dropped into any page via the
 * Event Card, Events List and Event Calendar Elementor widgets.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ==================================================================
 * 1. Post type + taxonomy
 * ================================================================== */

function charity_event_register_cpt() {
	register_post_type( 'charity_event', array(
		'labels'       => array(
			'name'               => __( 'Events', 'charity' ),
			'singular_name'      => __( 'Event', 'charity' ),
			'add_new_item'       => __( 'Add New Event', 'charity' ),
			'edit_item'          => __( 'Edit Event', 'charity' ),
			'new_item'           => __( 'New Event', 'charity' ),
			'view_item'          => __( 'View Event', 'charity' ),
			'search_items'       => __( 'Search Events', 'charity' ),
			'not_found'          => __( 'No events found', 'charity' ),
			'not_found_in_trash' => __( 'No events found in Trash', 'charity' ),
			'all_items'          => __( 'All Events', 'charity' ),
			'archives'           => __( 'Event Archives', 'charity' ),
		),
		'public'        => true,
		'has_archive'   => true,
		'show_in_rest'  => true,
		'show_in_menu'  => true,
		'menu_icon'     => 'dashicons-calendar-alt',
		'menu_position' => 6,
		'rewrite'       => array( 'slug' => 'events' ),
		'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields' ),
	) );

	register_taxonomy( 'charity_event_cat', 'charity_event', array(
		'labels'       => array(
			'name'          => __( 'Event Categories', 'charity' ),
			'singular_name' => __( 'Event Category', 'charity' ),
		),
		'public'       => true,
		'hierarchical' => true,
		'show_in_rest' => true,
		'rewrite'      => array( 'slug' => 'event-category' ),
	) );
}
add_action( 'init', 'charity_event_register_cpt' );

/* ==================================================================
 * 2. Meta fields
 * ================================================================== */

function charity_event_meta_fields() {
	return array(
		'_charity_event_date'              => 'sanitize_text_field', // YYYY-MM-DD
		'_charity_event_end_date'          => 'sanitize_text_field', // YYYY-MM-DD, optional
		'_charity_event_time'              => 'sanitize_text_field', // free text, e.g. "10:00 AM – 2:00 PM"
		'_charity_event_location'          => 'sanitize_text_field',
		'_charity_event_register_url'      => 'esc_url_raw',
		'_charity_event_register_text'     => 'sanitize_text_field',
		'_charity_event_needs_volunteers'  => 'absint',
		'_charity_event_volunteers_needed' => 'absint',
		'_charity_event_volunteer_role'    => 'sanitize_text_field',
	);
}

function charity_event_register_meta() {
	foreach ( charity_event_meta_fields() as $key => $sanitize ) {
		register_post_meta( 'charity_event', $key, array(
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			// Wrapped so WordPress calling this with 4 args ($value, $meta_key,
			// $object_type, $object_subtype) can never fatal a strict-arity PHP
			// builtin — see the identical fix/comment in inc/campaigns.php,
			// where an unwrapped floatval() crashed page saves.
			'sanitize_callback' => function ( $value ) use ( $sanitize ) {
				return call_user_func( $sanitize, $value );
			},
			'auth_callback'     => function () {
				return current_user_can( 'edit_posts' );
			},
		) );
	}
}
add_action( 'init', 'charity_event_register_meta' );

/* ==================================================================
 * 3. Admin meta box
 * ================================================================== */

function charity_event_add_meta_box() {
	add_meta_box(
		'charity_event_details',
		__( 'Event Details', 'charity' ),
		'charity_event_render_meta_box',
		'charity_event',
		'side',
		'high'
	);
}
add_action( 'add_meta_boxes', 'charity_event_add_meta_box' );

function charity_event_render_meta_box( $post ) {
	wp_nonce_field( 'charity_event_save', 'charity_event_nonce' );

	$date          = get_post_meta( $post->ID, '_charity_event_date', true );
	$end_date      = get_post_meta( $post->ID, '_charity_event_end_date', true );
	$time          = get_post_meta( $post->ID, '_charity_event_time', true );
	$location      = get_post_meta( $post->ID, '_charity_event_location', true );
	$register_url  = get_post_meta( $post->ID, '_charity_event_register_url', true );
	$register_text = get_post_meta( $post->ID, '_charity_event_register_text', true );
	$needs_vol      = get_post_meta( $post->ID, '_charity_event_needs_volunteers', true );
	$vol_needed     = get_post_meta( $post->ID, '_charity_event_volunteers_needed', true );
	$vol_role       = get_post_meta( $post->ID, '_charity_event_volunteer_role', true );
	?>
	<p>
		<label for="charity_event_date"><strong><?php esc_html_e( 'Date', 'charity' ); ?></strong></label><br>
		<input type="date" id="charity_event_date" name="charity_event_date" value="<?php echo esc_attr( $date ); ?>" style="width:100%;">
	</p>
	<p>
		<label for="charity_event_end_date"><strong><?php esc_html_e( 'End Date', 'charity' ); ?></strong></label><br>
		<input type="date" id="charity_event_end_date" name="charity_event_end_date" value="<?php echo esc_attr( $end_date ); ?>" style="width:100%;">
		<span class="description"><?php esc_html_e( 'Leave empty for a single-day event.', 'charity' ); ?></span>
	</p>
	<p>
		<label for="charity_event_time"><strong><?php esc_html_e( 'Time', 'charity' ); ?></strong></label><br>
		<input type="text" id="charity_event_time" name="charity_event_time" value="<?php echo esc_attr( $time ); ?>" placeholder="<?php esc_attr_e( '10:00 AM – 2:00 PM', 'charity' ); ?>" style="width:100%;">
	</p>
	<p>
		<label for="charity_event_location"><strong><?php esc_html_e( 'Location', 'charity' ); ?></strong></label><br>
		<input type="text" id="charity_event_location" name="charity_event_location" value="<?php echo esc_attr( $location ); ?>" placeholder="<?php esc_attr_e( 'Community Hall, 123 Main St', 'charity' ); ?>" style="width:100%;">
	</p>
	<p>
		<label for="charity_event_register_url"><strong><?php esc_html_e( 'Register Link', 'charity' ); ?></strong></label><br>
		<input type="url" id="charity_event_register_url" name="charity_event_register_url" value="<?php echo esc_attr( $register_url ); ?>" placeholder="https://…" style="width:100%;">
		<span class="description"><?php esc_html_e( 'Leave empty to link to this event\'s own page.', 'charity' ); ?></span>
	</p>
	<p>
		<label for="charity_event_register_text"><strong><?php esc_html_e( 'Register Button Text', 'charity' ); ?></strong></label><br>
		<input type="text" id="charity_event_register_text" name="charity_event_register_text" value="<?php echo esc_attr( $register_text ); ?>" placeholder="<?php esc_attr_e( 'Register Now', 'charity' ); ?>" style="width:100%;">
	</p>
	<hr>
	<p>
		<label for="charity_event_needs_volunteers">
			<input type="checkbox" id="charity_event_needs_volunteers" name="charity_event_needs_volunteers" value="1" <?php checked( $needs_vol, 1 ); ?>>
			<strong>🙋 <?php esc_html_e( 'Needs Volunteers', 'charity' ); ?></strong>
		</label><br>
		<span class="description"><?php esc_html_e( 'Lets a Volunteer Application Form widget placed on this event link an application to it.', 'charity' ); ?></span>
	</p>
	<p>
		<label for="charity_event_volunteers_needed"><strong><?php esc_html_e( 'Volunteers Needed', 'charity' ); ?></strong></label><br>
		<input type="number" min="0" step="1" id="charity_event_volunteers_needed" name="charity_event_volunteers_needed" value="<?php echo esc_attr( $vol_needed ); ?>" style="width:100%;">
	</p>
	<p>
		<label for="charity_event_volunteer_role"><strong><?php esc_html_e( 'Role / What They\'ll Do', 'charity' ); ?></strong></label><br>
		<input type="text" id="charity_event_volunteer_role" name="charity_event_volunteer_role" value="<?php echo esc_attr( $vol_role ); ?>" placeholder="<?php esc_attr_e( 'e.g. Setup, registration desk, cleanup', 'charity' ); ?>" style="width:100%;">
	</p>
	<?php
}

function charity_event_save_meta( $post_id ) {
	if ( ! isset( $_POST['charity_event_nonce'] ) || ! wp_verify_nonce( $_POST['charity_event_nonce'], 'charity_event_save' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$map = array(
		'charity_event_date'              => '_charity_event_date',
		'charity_event_end_date'          => '_charity_event_end_date',
		'charity_event_time'              => '_charity_event_time',
		'charity_event_location'          => '_charity_event_location',
		'charity_event_register_url'      => '_charity_event_register_url',
		'charity_event_register_text'     => '_charity_event_register_text',
		'charity_event_volunteers_needed' => '_charity_event_volunteers_needed',
		'charity_event_volunteer_role'    => '_charity_event_volunteer_role',
	);
	$sanitizers = charity_event_meta_fields();

	foreach ( $map as $field => $meta_key ) {
		if ( ! isset( $_POST[ $field ] ) ) {
			continue;
		}
		$sanitize = $sanitizers[ $meta_key ];
		update_post_meta( $post_id, $meta_key, call_user_func( $sanitize, wp_unslash( $_POST[ $field ] ) ) );
	}

	// A checkbox sends nothing at all in $_POST when unchecked, so — unlike
	// the fields above — its absence needs to be read as "set to 0" here
	// rather than skipped, or unchecking "Needs Volunteers" and saving
	// would silently leave the old value in place (same fix as Campaign's
	// "Mark as Urgent" checkbox in inc/campaigns.php).
	update_post_meta( $post_id, '_charity_event_needs_volunteers', isset( $_POST['charity_event_needs_volunteers'] ) ? 1 : 0 );
}
add_action( 'save_post_charity_event', 'charity_event_save_meta' );

/* ==================================================================
 * 4. Read helpers
 * ================================================================== */

function charity_event_get_date( $post_id ) {
	return get_post_meta( $post_id, '_charity_event_date', true );
}

function charity_event_get_end_date( $post_id ) {
	return get_post_meta( $post_id, '_charity_event_end_date', true );
}

function charity_event_get_time( $post_id ) {
	return get_post_meta( $post_id, '_charity_event_time', true );
}

function charity_event_get_location( $post_id ) {
	return get_post_meta( $post_id, '_charity_event_location', true );
}

function charity_event_get_register_text( $post_id ) {
	$text = get_post_meta( $post_id, '_charity_event_register_text', true );
	return '' !== trim( $text ) ? $text : __( 'Register Now', 'charity' );
}

function charity_event_get_register_url( $post_id ) {
	$own = get_post_meta( $post_id, '_charity_event_register_url', true );
	return '' !== trim( $own ) ? $own : get_permalink( $post_id );
}

function charity_event_needs_volunteers( $post_id ) {
	return (bool) get_post_meta( $post_id, '_charity_event_needs_volunteers', true );
}

function charity_event_volunteers_needed( $post_id ) {
	return max( 0, (int) get_post_meta( $post_id, '_charity_event_volunteers_needed', true ) );
}

function charity_event_volunteer_role( $post_id ) {
	return get_post_meta( $post_id, '_charity_event_volunteer_role', true );
}

/**
 * How many (non-declined) volunteers have applied for this event so far —
 * for a "12 of 20 filled" style progress display.
 */
function charity_event_volunteers_applied_count( $post_id ) {
	return function_exists( 'charity_volunteer_get_for_event' ) ? count( charity_volunteer_get_for_event( $post_id ) ) : 0;
}

/**
 * Human date, e.g. "Aug 24, 2026" — used everywhere a short date is shown.
 */
function charity_event_format_date( $date ) {
	if ( '' === trim( $date ) ) {
		return '';
	}
	$ts = strtotime( $date );
	return $ts ? date_i18n( get_option( 'date_format' ), $ts ) : '';
}

/**
 * True once the event's own last day (end date if set, else date) has
 * fully passed — used to sort/filter "upcoming" from "past".
 */
function charity_event_is_past( $post_id ) {
	$date = charity_event_get_end_date( $post_id );
	if ( '' === trim( $date ) ) {
		$date = charity_event_get_date( $post_id );
	}
	if ( '' === trim( $date ) ) {
		return false;
	}
	$ts = strtotime( $date . ' 23:59:59' );
	return $ts && $ts < current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- comparing against a stored local calendar date, not doing timezone-sensitive math.
}

/**
 * WP_Query args for "upcoming, nearest first" — every list-type Events
 * widget and the archive template use this so the ordering rule only
 * exists once. Events with no date at all sort after every dated event
 * (meta_value on a missing key sorts empty-string-first under DATE
 * comparison, which the 'ASC' + meta_key/meta_value combo already puts
 * last in practice for empty values on most collations, but the explicit
 * date compare below is what actually excludes past events).
 */
function charity_event_upcoming_query_args( $extra = array() ) {
	$today = current_time( 'Y-m-d' );

	$defaults = array(
		'post_type'      => 'charity_event',
		'posts_per_page' => 6,
		'meta_key'       => '_charity_event_date', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- editor-configured widget query, not a hot path.
		'orderby'        => 'meta_value',
		'order'          => 'ASC',
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- same as above.
			array(
				'key'     => '_charity_event_date',
				'value'   => $today,
				'compare' => '>=',
				'type'    => 'DATE',
			),
		),
	);

	return array_merge( $defaults, $extra );
}

/* ==================================================================
 * 5. Admin list table — Date / Location columns
 * ================================================================== */

function charity_event_admin_columns( $columns ) {
	$columns['charity_event_date']     = __( 'Date', 'charity' );
	$columns['charity_event_location'] = __( 'Location', 'charity' );
	return $columns;
}
add_filter( 'manage_charity_event_posts_columns', 'charity_event_admin_columns' );

function charity_event_admin_column_content( $column, $post_id ) {
	switch ( $column ) {
		case 'charity_event_date':
			echo esc_html( charity_event_format_date( charity_event_get_date( $post_id ) ) );
			break;
		case 'charity_event_location':
			echo esc_html( charity_event_get_location( $post_id ) );
			break;
	}
}
add_action( 'manage_charity_event_posts_custom_column', 'charity_event_admin_column_content', 10, 2 );

function charity_event_admin_sortable_columns( $columns ) {
	$columns['charity_event_date'] = 'charity_event_date';
	return $columns;
}
add_filter( 'manage_edit-charity_event_sortable_columns', 'charity_event_admin_sortable_columns' );

function charity_event_admin_sort_by_date( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() ) {
		return;
	}
	if ( 'charity_event_date' !== $query->get( 'orderby' ) ) {
		return;
	}
	$query->set( 'meta_key', '_charity_event_date' ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin list sort, editor-triggered.
	$query->set( 'orderby', 'meta_value' );
}
add_action( 'pre_get_posts', 'charity_event_admin_sort_by_date' );

/* ==================================================================
 * 6. Shared card renderer — used by the archive template AND the
 * Event Card / Events List Elementor widgets.
 * ================================================================== */

/**
 * Inline SVG meta icons — currentColor fill so a single CSS `color`
 * (exposed as a Style-tab control on every widget that uses this card)
 * tints them, unlike an emoji glyph which can't be recolored with CSS.
 */
function charity_event_meta_icon( $type ) {
	$icons = array(
		'date'     => '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="5" width="18" height="16" rx="2" stroke="currentColor" stroke-width="1.6"/><path d="M3 9h18M8 3v4M16 3v4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>',
		'time'     => '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.6"/><path d="M12 7v5l3.5 2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>',
		'location' => '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 21s7-6.1 7-11.5A7 7 0 1 0 5 9.5C5 14.9 12 21 12 21z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><circle cx="12" cy="9.5" r="2.4" stroke="currentColor" stroke-width="1.6"/></svg>',
	);
	return $icons[ $type ] ?? '';
}

function charity_event_card_html( $post_id ) {
	$date     = charity_event_get_date( $post_id );
	$time     = charity_event_get_time( $post_id );
	$location = charity_event_get_location( $post_id );
	$register_url  = charity_event_get_register_url( $post_id );
	$register_text = charity_event_get_register_text( $post_id );
	$has_img  = has_post_thumbnail( $post_id );

	$day   = $date ? date_i18n( 'j', strtotime( $date ) ) : '';
	$month = $date ? date_i18n( 'M', strtotime( $date ) ) : '';

	ob_start();
	?>
	<div class="charity-event-card">
		<a class="charity-event-card__media" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
			<?php if ( $has_img ) : ?>
				<?php echo get_the_post_thumbnail( $post_id, 'medium_large', array( 'class' => 'charity-event-card__img' ) ); ?>
			<?php else : ?>
				<span class="charity-event-card__img charity-event-card__img--placeholder" aria-hidden="true"></span>
			<?php endif; ?>
			<?php if ( $date ) : ?>
				<span class="charity-event-card__date-badge">
					<span class="charity-event-card__date-day"><?php echo esc_html( $day ); ?></span>
					<span class="charity-event-card__date-month"><?php echo esc_html( $month ); ?></span>
				</span>
			<?php endif; ?>
		</a>
		<div class="charity-event-card__body">
			<h3 class="charity-event-card__title">
				<a href="<?php echo esc_url( get_permalink( $post_id ) ); ?>"><?php echo esc_html( get_the_title( $post_id ) ); ?></a>
			</h3>

			<div class="charity-event-card__meta">
				<?php if ( $date ) : ?>
					<span class="charity-event-card__meta-item charity-event-card__date">
						<span class="charity-event-card__meta-icon" aria-hidden="true"><?php echo charity_event_meta_icon( 'date' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static trusted SVG. ?></span>
						<?php echo esc_html( charity_event_format_date( $date ) ); ?>
					</span>
				<?php endif; ?>
				<?php if ( $time ) : ?>
					<span class="charity-event-card__meta-item charity-event-card__time">
						<span class="charity-event-card__meta-icon" aria-hidden="true"><?php echo charity_event_meta_icon( 'time' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static trusted SVG. ?></span>
						<?php echo esc_html( $time ); ?>
					</span>
				<?php endif; ?>
				<?php if ( $location ) : ?>
					<span class="charity-event-card__meta-item charity-event-card__location">
						<span class="charity-event-card__meta-icon" aria-hidden="true"><?php echo charity_event_meta_icon( 'location' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static trusted SVG. ?></span>
						<?php echo esc_html( $location ); ?>
					</span>
				<?php endif; ?>
			</div>

			<a class="charity-event-card__cta" href="<?php echo esc_url( $register_url ); ?>"><?php echo esc_html( $register_text ); ?></a>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
