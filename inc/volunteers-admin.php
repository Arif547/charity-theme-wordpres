<?php
/**
 * Volunteers — admin screen for reviewing/managing every volunteer
 * application (inc/volunteers.php holds the CPT + shared helpers; inc/
 * volunteers-ajax.php is where the public-facing application form
 * actually creates one). Same private-CPT-plus-fully-custom-admin-UI
 * shape as Contact Submissions (inc/contact-submissions.php) — there's no
 * native post editor for `charity_volunteer` (show_ui => false), so both
 * the list AND the add/edit form here are hand-built rather than reusing
 * WordPress's own post editor.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function charity_volunteers_can_manage() {
	return current_user_can( 'edit_theme_options' );
}

/* ==================================================================
 * 1. Admin menu
 * ================================================================== */

function charity_volunteers_admin_menu() {
	add_submenu_page(
		'charity-dashboard',
		__( 'Volunteers', 'charity' ),
		__( 'Volunteers', 'charity' ),
		'edit_theme_options',
		'charity-volunteers',
		'charity_volunteers_render_admin_page'
	);
}
add_action( 'admin_menu', 'charity_volunteers_admin_menu' );

function charity_volunteers_register_dashboard_tool() {
	if ( ! function_exists( 'charity_dashboard_register_tool' ) ) {
		return;
	}
	$pending = count( charity_volunteers_get_all_raw( 'pending' ) );
	charity_dashboard_register_tool( 'volunteers', array(
		'label' => __( 'Volunteers', 'charity' ),
		'desc'  => $pending > 0
			/* translators: %d: number of pending applications */
			? sprintf( _n( '%d application awaiting review.', '%d applications awaiting review.', $pending, 'charity' ), $pending )
			: __( 'Volunteer applications and roster.', 'charity' ),
		'icon'  => 'dashicons-groups',
		'url'   => admin_url( 'admin.php?page=charity-volunteers' ),
		'cap'   => 'edit_theme_options',
	) );
}
add_action( 'charity_dashboard_register_tools', 'charity_volunteers_register_dashboard_tool' );

/**
 * Small red badge with the pending-application count — same pattern as
 * Contact Submissions' unread badge (inc/contact-submissions.php).
 */
function charity_volunteers_menu_bubble() {
	global $menu, $submenu;
	if ( ! charity_volunteers_can_manage() ) {
		return;
	}
	$pending = count( charity_volunteers_get_all_raw( 'pending' ) );
	if ( $pending < 1 ) {
		return;
	}
	$bubble = ' <span class="update-plugins count-' . (int) $pending . '"><span class="update-count">' . esc_html( number_format_i18n( $pending ) ) . '</span></span>';

	if ( isset( $submenu['charity-dashboard'] ) && is_array( $submenu['charity-dashboard'] ) ) {
		foreach ( $submenu['charity-dashboard'] as &$sub_item ) {
			if ( isset( $sub_item[2] ) && 'charity-volunteers' === $sub_item[2] ) {
				$sub_item[0] .= $bubble;
				break;
			}
		}
		unset( $sub_item );
	}
}
add_action( 'admin_menu', 'charity_volunteers_menu_bubble', 999 );

/* ==================================================================
 * 2. Admin assets
 * ================================================================== */

function charity_volunteers_admin_assets( $hook ) {
	if ( 'charity_page_charity-volunteers' !== $hook ) {
		return;
	}
	$css = get_template_directory() . '/assets/css/volunteers-admin.css';
	wp_enqueue_style(
		'charity-volunteers-admin',
		get_template_directory_uri() . '/assets/css/volunteers-admin.css',
		array(),
		file_exists( $css ) ? filemtime( $css ) : CHARITY_VERSION
	);

	// Shared AJAX search/filter behavior — see the matching comment in
	// inc/donations-admin.php's charity_donations_admin_assets().
	$filters_js = get_template_directory() . '/assets/js/admin-ajax-filters.js';
	wp_enqueue_script(
		'charity-admin-ajax-filters',
		get_template_directory_uri() . '/assets/js/admin-ajax-filters.js',
		array(),
		file_exists( $filters_js ) ? filemtime( $filters_js ) : CHARITY_VERSION,
		true
	);
	wp_localize_script( 'charity-admin-ajax-filters', 'charityAdminAjax', array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
	) );
}
add_action( 'admin_enqueue_scripts', 'charity_volunteers_admin_assets' );

/* ==================================================================
 * 3. Data
 * ================================================================== */

/**
 * Raw charity_volunteer posts, optionally filtered to one status —
 * function-static cached per (status) value since the dashboard badge,
 * the KPI row, and the table itself all ask for the same queries
 * repeatedly in one request.
 *
 * @param string $status '' for all statuses.
 * @return WP_Post[]
 */
function charity_volunteers_get_all_raw( $status = '' ) {
	static $cache = array();
	$key = $status ?: '__all__';
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}

	$args = array(
		'post_type'      => 'charity_volunteer',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'date',
		'order'          => 'DESC',
	);
	if ( $status ) {
		$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- small admin-only list.
			array( 'key' => '_charity_volunteer_status', 'value' => $status ),
		);
	}

	$cache[ $key ] = get_posts( $args );
	return $cache[ $key ];
}

/**
 * Full display-ready data for one volunteer row/detail view.
 */
function charity_volunteers_build_row( $post ) {
	$id          = $post->ID;
	$event_id    = charity_volunteer_get_event_id( $id );
	$terms       = get_the_terms( $id, 'charity_volunteer_team' );
	$team_id     = ( $terms && ! is_wp_error( $terms ) && ! empty( $terms ) ) ? $terms[0]->term_id : 0;

	return array(
		'id'          => $id,
		'name'        => get_the_title( $id ),
		'email'       => charity_volunteer_get_email( $id ),
		'phone'       => charity_volunteer_get_phone( $id ),
		'message'     => charity_volunteer_get_message( $id ),
		'notes'       => charity_volunteer_get_notes( $id ),
		'status'      => charity_volunteer_get_status( $id ),
		'hours'       => charity_volunteer_get_hours( $id ),
		'user_id'     => charity_volunteer_get_user_id( $id ),
		'team_id'     => $team_id,
		'team_name'   => $team_id ? get_term( $team_id, 'charity_volunteer_team' )->name : '',
		'event_id'    => $event_id,
		'event_title' => $event_id ? get_the_title( $event_id ) : '',
		'event_url'   => $event_id ? get_edit_post_link( $event_id, 'raw' ) : '',
		'applied'     => get_the_date( 'Y-m-d', $id ),
		'mail_sent'   => charity_volunteer_mail_was_sent( $id ),
	);
}

function charity_volunteers_filter( $rows, $search, $status, $team_id ) {
	$search = strtolower( trim( (string) $search ) );

	return array_values( array_filter( $rows, function ( $row ) use ( $search, $status, $team_id ) {
		if ( $status && $status !== $row['status'] ) {
			return false;
		}
		if ( $team_id && $team_id !== $row['team_id'] ) {
			return false;
		}
		if ( '' !== $search ) {
			$haystack = strtolower( $row['name'] . ' ' . $row['email'] . ' ' . $row['team_name'] );
			if ( false === strpos( $haystack, $search ) ) {
				return false;
			}
		}
		return true;
	} ) );
}

function charity_volunteers_sort( $rows, $orderby ) {
	switch ( $orderby ) {
		case 'name':
			usort( $rows, function ( $a, $b ) { return strcasecmp( $a['name'], $b['name'] ); } );
			break;
		case 'hours':
			usort( $rows, function ( $a, $b ) { return $b['hours'] <=> $a['hours']; } );
			break;
		case 'applied':
		default:
			usort( $rows, function ( $a, $b ) { return strcmp( $b['applied'], $a['applied'] ); } );
			break;
	}
	return $rows;
}

/**
 * Portfolio-wide KPI row — off the FULL (unfiltered) set, same stable-
 * overview rule as the other three admin pages this mirrors.
 */
function charity_volunteers_get_stats( $rows ) {
	$active  = array_filter( $rows, function ( $r ) { return 'active' === $r['status']; } );
	$pending = array_filter( $rows, function ( $r ) { return 'pending' === $r['status']; } );
	$hours   = array_sum( array_map( function ( $r ) { return $r['hours']; }, array_filter( $rows, function ( $r ) { return 'declined' !== $r['status']; } ) ) );

	$events = array();
	foreach ( $rows as $r ) {
		if ( $r['event_id'] && 'declined' !== $r['status'] ) {
			$events[ $r['event_id'] ] = true;
		}
	}

	return array(
		'active_count'  => count( $active ),
		'pending_count' => count( $pending ),
		'total_hours'   => $hours,
		'events_count'  => count( $events ),
	);
}

/**
 * Everything the table needs, resolved from an arbitrary params array —
 * $_GET for the normal page load, $_POST for the AJAX filter handler.
 */
function charity_volunteers_resolve_query( $params ) {
	$search  = isset( $params['s'] ) ? sanitize_text_field( wp_unslash( $params['s'] ) ) : '';
	$status  = isset( $params['status'] ) ? sanitize_key( wp_unslash( $params['status'] ) ) : '';
	$team_id = isset( $params['team'] ) ? absint( $params['team'] ) : 0;
	$orderby = isset( $params['orderby'] ) ? sanitize_key( wp_unslash( $params['orderby'] ) ) : 'applied';
	$paged   = isset( $params['paged'] ) ? max( 1, absint( $params['paged'] ) ) : 1;
	$per_page = 20;

	$all_rows = array_map( 'charity_volunteers_build_row', charity_volunteers_get_all_raw() );

	$filtered = charity_volunteers_filter( $all_rows, $search, $status, $team_id );
	$filtered = charity_volunteers_sort( $filtered, $orderby );
	$total       = count( $filtered );
	$total_pages = (int) ceil( $total / $per_page );
	$page_rows   = array_slice( $filtered, ( $paged - 1 ) * $per_page, $per_page );

	return compact( 'all_rows', 'page_rows', 'paged', 'per_page', 'total', 'total_pages', 'search', 'status', 'team_id', 'orderby' );
}

/* ==================================================================
 * 4. Row actions — approve / decline / delete (GET + nonce, matching
 *    Contact Submissions' pattern — low-frequency admin actions, no AJAX
 *    needed) and Add/Edit save (POST + nonce).
 * ================================================================== */

function charity_volunteers_handle_row_actions() {
	if ( ! isset( $_GET['page'] ) || 'charity-volunteers' !== $_GET['page'] || ! isset( $_GET['charity_action'] ) ) {
		return;
	}
	if ( ! charity_volunteers_can_manage() ) {
		return;
	}

	$id     = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	$action = sanitize_key( wp_unslash( $_GET['charity_action'] ) );

	if ( ! $id || 'charity_volunteer' !== get_post_type( $id ) ) {
		return;
	}
	check_admin_referer( 'charity_volunteer_row_' . $action . '_' . $id );

	if ( 'delete' === $action ) {
		wp_delete_post( $id, true );
		wp_safe_redirect( admin_url( 'admin.php?page=charity-volunteers' ) );
		exit;
	}

	if ( in_array( $action, array( 'approve', 'decline', 'deactivate' ), true ) ) {
		$status_map = array( 'approve' => 'active', 'decline' => 'declined', 'deactivate' => 'inactive' );
		update_post_meta( $id, '_charity_volunteer_status', $status_map[ $action ] );
		wp_safe_redirect( remove_query_arg( array( 'charity_action', 'id', '_wpnonce' ) ) );
		exit;
	}
}
add_action( 'admin_init', 'charity_volunteers_handle_row_actions' );

/**
 * Add New / Edit save — one handler for both (an empty/zero `id` field
 * means "create new"), since the form markup and validation are identical
 * either way.
 */
function charity_volunteers_handle_save() {
	if ( ! isset( $_POST['charity_volunteer_save'] ) ) {
		return;
	}
	if ( ! charity_volunteers_can_manage() ) {
		return;
	}
	check_admin_referer( 'charity_volunteer_save' );

	$id   = isset( $_POST['volunteer_id'] ) ? absint( $_POST['volunteer_id'] ) : 0;
	$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';

	if ( '' === trim( $name ) ) {
		wp_safe_redirect( add_query_arg( 'charity_error', 'name_required', wp_get_referer() ?: admin_url( 'admin.php?page=charity-volunteers' ) ) );
		exit;
	}

	$post_args = array(
		'post_type'   => 'charity_volunteer',
		'post_status' => 'publish',
		'post_title'  => $name,
	);

	if ( $id && 'charity_volunteer' === get_post_type( $id ) ) {
		$post_args['ID'] = $id;
		wp_update_post( $post_args );
	} else {
		$id = wp_insert_post( $post_args, true );
		if ( is_wp_error( $id ) ) {
			wp_safe_redirect( add_query_arg( 'charity_error', 'save_failed', admin_url( 'admin.php?page=charity-volunteers' ) ) );
			exit;
		}
		update_post_meta( $id, '_charity_volunteer_status', 'active' ); // manually-added volunteers start Active, not Pending — an admin adding one has already vetted them.
	}

	update_post_meta( $id, '_charity_volunteer_email', isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '' );
	update_post_meta( $id, '_charity_volunteer_phone', isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '' );
	update_post_meta( $id, '_charity_volunteer_message', isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '' );
	update_post_meta( $id, '_charity_volunteer_notes', isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '' );
	update_post_meta( $id, '_charity_volunteer_hours', isset( $_POST['hours'] ) ? max( 0, (float) wp_unslash( $_POST['hours'] ) ) : 0 );

	if ( isset( $_POST['status'] ) ) {
		update_post_meta( $id, '_charity_volunteer_status', charity_volunteer_sanitize_status( sanitize_key( wp_unslash( $_POST['status'] ) ) ) );
	}

	$event_id = isset( $_POST['event_id'] ) ? absint( $_POST['event_id'] ) : 0;
	if ( $event_id && 'charity_event' === get_post_type( $event_id ) ) {
		update_post_meta( $id, '_charity_volunteer_event_id', $event_id );
	} else {
		delete_post_meta( $id, '_charity_volunteer_event_id' );
	}

	$team_id = isset( $_POST['team'] ) ? absint( $_POST['team'] ) : 0;
	if ( $team_id && term_exists( $team_id, 'charity_volunteer_team' ) ) {
		wp_set_object_terms( $id, array( $team_id ), 'charity_volunteer_team' );
	} else {
		wp_set_object_terms( $id, array(), 'charity_volunteer_team' );
	}

	wp_safe_redirect( add_query_arg( 'charity_saved', '1', admin_url( 'admin.php?page=charity-volunteers&view=' . $id ) ) );
	exit;
}
add_action( 'admin_init', 'charity_volunteers_handle_save' );

/* ==================================================================
 * 5. CSV export
 * ================================================================== */

function charity_volunteers_csv_safe_cell( $value ) {
	$value = (string) $value;
	if ( '' !== $value && false !== strpos( "=+-@\t\r", $value[0] ) ) {
		return "'" . $value;
	}
	return $value;
}

function charity_volunteers_handle_export() {
	if ( ! isset( $_GET['page'] ) || 'charity-volunteers' !== $_GET['page']
		|| ! isset( $_GET['charity_action'] ) || 'export_csv' !== $_GET['charity_action'] ) {
		return;
	}
	if ( ! charity_volunteers_can_manage() ) {
		return;
	}
	check_admin_referer( 'charity_volunteers_export_csv' );

	$search  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$status  = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
	$team_id = isset( $_GET['team'] ) ? absint( $_GET['team'] ) : 0;

	$rows = charity_volunteers_filter( array_map( 'charity_volunteers_build_row', charity_volunteers_get_all_raw() ), $search, $status, $team_id );

	nocache_headers();
	header( 'Content-Type: text/csv; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="charity-volunteers-' . gmdate( 'Y-m-d' ) . '.csv"' );

	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );

	fputcsv( $out, array(
		__( 'Name', 'charity' ), __( 'Email', 'charity' ), __( 'Phone', 'charity' ), __( 'Team', 'charity' ),
		__( 'Status', 'charity' ), __( 'Hours', 'charity' ), __( 'Event', 'charity' ), __( 'Applied', 'charity' ), __( 'Message', 'charity' ),
	) );

	foreach ( $rows as $row ) {
		fputcsv( $out, array_map( 'charity_volunteers_csv_safe_cell', array(
			$row['name'],
			$row['email'],
			$row['phone'],
			$row['team_name'],
			charity_volunteer_status_label( $row['status'] ),
			wc_format_decimal( $row['hours'], 2 ),
			$row['event_title'],
			$row['applied'],
			$row['message'],
		) ) );
	}

	fclose( $out );
	exit;
}
add_action( 'admin_init', 'charity_volunteers_handle_export' );

/**
 * A stable, deterministic-per-volunteer avatar color/initials pair — same
 * small helper duplicated (not reused) from inc/donors-admin.php's
 * charity_donors_avatar_color()/charity_donors_initials(): those are named
 * for donors specifically and reaching across files for two five-line
 * generic string helpers isn't worth the cross-domain naming confusion.
 */
function charity_volunteers_avatar_color( $key ) {
	$palette = array( '#0b6e54', '#064e3b', '#b45309', '#395c8f', '#8b5cf6', '#c0392b', '#0f766e' );
	$index   = crc32( $key ) % count( $palette );
	return $palette[ $index ];
}

function charity_volunteers_initials( $name ) {
	$name = trim( (string) $name );
	if ( '' === $name ) {
		return '?';
	}
	$parts = preg_split( '/\s+/', $name );
	$first = mb_substr( $parts[0], 0, 1 );
	$last  = count( $parts ) > 1 ? mb_substr( end( $parts ), 0, 1 ) : '';
	return mb_strtoupper( $first . $last );
}

/* ==================================================================
 * 6. AJAX filter
 * ================================================================== */

function charity_volunteers_render_results( $q ) {
	extract( $q ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- fixed, known key set from charity_volunteers_resolve_query(), not user input.
	?>
	<?php if ( empty( $page_rows ) ) : ?>
		<div class="charity-volunteers-empty">
			<span class="dashicons dashicons-groups"></span>
			<p><?php echo empty( $all_rows ) ? esc_html__( 'No volunteers yet.', 'charity' ) : esc_html__( 'No volunteers match this filter.', 'charity' ); ?></p>
		</div>
	<?php else : ?>
		<table class="widefat striped charity-volunteers-table">
			<thead>
				<tr>
					<th class="charity-volunteers-col-name"><?php esc_html_e( 'Volunteer', 'charity' ); ?></th>
					<th><?php esc_html_e( 'Team', 'charity' ); ?></th>
					<th><?php esc_html_e( 'Status', 'charity' ); ?></th>
					<th><?php esc_html_e( 'Event', 'charity' ); ?></th>
					<th><?php esc_html_e( 'Hours', 'charity' ); ?></th>
					<th><?php esc_html_e( 'Applied', 'charity' ); ?></th>
					<th class="charity-volunteers-col-actions"></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $page_rows as $row ) :
					$edit_url = admin_url( 'admin.php?page=charity-volunteers&view=' . $row['id'] );
					?>
					<tr>
						<td class="charity-volunteers-col-name">
							<div class="charity-volunteers-cell">
								<span class="charity-volunteers-avatar" style="background:<?php echo esc_attr( charity_volunteers_avatar_color( 'v-' . $row['id'] ) ); ?>"><?php echo esc_html( charity_volunteers_initials( $row['name'] ) ); ?></span>
								<span class="charity-volunteers-cell__text">
									<a href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( $row['name'] ); ?></a>
									<?php if ( $row['email'] ) : ?>
										<span class="charity-volunteers-table__sub"><?php echo esc_html( $row['email'] ); ?></span>
									<?php endif; ?>
								</span>
							</div>
						</td>
						<td><?php echo $row['team_name'] ? esc_html( $row['team_name'] ) : '—'; ?></td>
						<td>
							<span class="charity-volunteers-status charity-volunteers-status--<?php echo esc_attr( $row['status'] ); ?>"><?php echo esc_html( charity_volunteer_status_label( $row['status'] ) ); ?></span>
						</td>
						<td>
							<?php if ( $row['event_title'] ) : ?>
								<a href="<?php echo esc_url( $row['event_url'] ); ?>"><?php echo esc_html( $row['event_title'] ); ?></a>
							<?php else : ?>
								—
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( number_format_i18n( $row['hours'], 1 ) ); ?></td>
						<td><?php echo esc_html( mysql2date( 'M j, Y', $row['applied'] ) ); ?></td>
						<td class="charity-volunteers-col-actions">
							<?php if ( 'pending' === $row['status'] ) : ?>
								<a class="charity-volunteers-action charity-volunteers-action--approve" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'charity_action' => 'approve', 'id' => $row['id'] ) ), 'charity_volunteer_row_approve_' . $row['id'] ) ); ?>" aria-label="<?php esc_attr_e( 'Approve', 'charity' ); ?>">
									<span class="dashicons dashicons-yes-alt"></span>
								</a>
								<a class="charity-volunteers-action charity-volunteers-action--decline" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'charity_action' => 'decline', 'id' => $row['id'] ) ), 'charity_volunteer_row_decline_' . $row['id'] ) ); ?>" aria-label="<?php esc_attr_e( 'Decline', 'charity' ); ?>">
									<span class="dashicons dashicons-dismiss"></span>
								</a>
							<?php endif; ?>
							<a class="charity-volunteers-action" href="<?php echo esc_url( $edit_url ); ?>" aria-label="<?php esc_attr_e( 'View / Edit', 'charity' ); ?>">
								<span class="dashicons dashicons-edit"></span>
							</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<div class="charity-volunteers-footer">
			<p class="charity-volunteers-count">
				<?php
				printf(
					/* translators: 1: first row number, 2: last row number, 3: total rows */
					esc_html__( 'Showing %1$d–%2$d of %3$d', 'charity' ),
					( $paged - 1 ) * $per_page + 1,
					min( $total, $paged * $per_page ),
					$total
				);
				?>
			</p>
			<?php if ( $total_pages > 1 ) : ?>
				<div class="charity-volunteers-pagination">
					<?php
					echo wp_kses_post( paginate_links( array(
						'base'      => add_query_arg( 'paged', '%#%' ),
						'format'    => '',
						'current'   => $paged,
						'total'     => $total_pages,
						'prev_text' => '‹',
						'next_text' => '›',
					) ) );
					?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif;
}

function charity_volunteers_ajax_filter() {
	if ( ! charity_volunteers_can_manage() ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'charity' ) ), 403 );
	}
	check_ajax_referer( 'charity_volunteers_filter', 'nonce' );

	$q = charity_volunteers_resolve_query( wp_unslash( $_POST ) );

	ob_start();
	charity_volunteers_render_results( $q );
	$html = ob_get_clean();

	wp_send_json_success( array( 'html' => $html ) );
}
add_action( 'wp_ajax_charity_volunteers_filter', 'charity_volunteers_ajax_filter' );

/* ==================================================================
 * 7. Render — list + add/edit
 * ================================================================== */

function charity_volunteers_render_admin_page() {
	if ( ! charity_volunteers_can_manage() ) {
		return;
	}

	$view_id = isset( $_GET['view'] ) ? absint( $_GET['view'] ) : 0;
	if ( $view_id && 'charity_volunteer' !== get_post_type( $view_id ) ) {
		$view_id = 0;
	}
	if ( $view_id || isset( $_GET['new'] ) ) {
		charity_volunteers_render_edit( $view_id );
		return;
	}

	charity_volunteers_render_list();
}

function charity_volunteers_render_list() {
	$q = charity_volunteers_resolve_query( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter/display, no state change.
	extract( $q ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- fixed, known key set from charity_volunteers_resolve_query().

	$stats = charity_volunteers_get_stats( $all_rows );
	$teams = charity_volunteer_get_all_teams();

	$export_url = wp_nonce_url(
		add_query_arg( 'charity_action', 'export_csv' ),
		'charity_volunteers_export_csv'
	);
	?>
	<div class="wrap charity-volunteers" data-ajax-filter data-ajax-action="charity_volunteers_filter" data-ajax-nonce="<?php echo esc_attr( wp_create_nonce( 'charity_volunteers_filter' ) ); ?>">

		<div class="charity-volunteers-hero">
			<div>
				<h1><?php esc_html_e( 'Volunteers', 'charity' ); ?></h1>
				<p>
					<?php
					printf(
						/* translators: 1: active volunteer count, 2: pending application count */
						esc_html__( '%1$d active, %2$d pending review', 'charity' ),
						(int) $stats['active_count'],
						(int) $stats['pending_count']
					);
					?>
				</p>
			</div>
			<div class="charity-volunteers-hero__actions">
				<a class="button" href="<?php echo esc_url( $export_url ); ?>">
					<span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Export', 'charity' ); ?>
				</a>
				<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=charity-volunteers&new=1' ) ); ?>">
					<span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Add Volunteer', 'charity' ); ?>
				</a>
			</div>
		</div>

		<div class="charity-volunteers-stats">
			<div class="charity-volunteers-stat">
				<span class="charity-volunteers-stat__label"><?php esc_html_e( 'Active Volunteers', 'charity' ); ?></span>
				<span class="charity-volunteers-stat__value"><?php echo esc_html( number_format_i18n( $stats['active_count'] ) ); ?></span>
			</div>
			<div class="charity-volunteers-stat<?php echo $stats['pending_count'] > 0 ? ' charity-volunteers-stat--alert' : ''; ?>">
				<span class="charity-volunteers-stat__label"><?php esc_html_e( 'New Applications', 'charity' ); ?></span>
				<span class="charity-volunteers-stat__value"><?php echo esc_html( number_format_i18n( $stats['pending_count'] ) ); ?></span>
			</div>
			<div class="charity-volunteers-stat">
				<span class="charity-volunteers-stat__label"><?php esc_html_e( 'Hours Logged', 'charity' ); ?></span>
				<span class="charity-volunteers-stat__value"><?php echo esc_html( number_format_i18n( $stats['total_hours'], 1 ) ); ?></span>
			</div>
			<div class="charity-volunteers-stat">
				<span class="charity-volunteers-stat__label"><?php esc_html_e( 'Events Supported', 'charity' ); ?></span>
				<span class="charity-volunteers-stat__value"><?php echo esc_html( number_format_i18n( $stats['events_count'] ) ); ?></span>
			</div>
		</div>

		<form method="get" class="charity-volunteers-filters" data-ajax-filter-form>
			<input type="hidden" name="page" value="charity-volunteers" />

			<div class="charity-volunteers-search">
				<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search name, email, team…', 'charity' ); ?>" />
				<button type="submit" class="charity-volunteers-search__btn" aria-label="<?php esc_attr_e( 'Search', 'charity' ); ?>">
					<span class="dashicons dashicons-search"></span>
				</button>
			</div>

			<div class="charity-volunteers-tabs">
				<?php
				$tabs = array(
					''          => __( 'All', 'charity' ),
					'pending'   => __( 'Pending', 'charity' ),
					'active'    => __( 'Active', 'charity' ),
					'inactive'  => __( 'Inactive', 'charity' ),
					'declined'  => __( 'Declined', 'charity' ),
				);
				foreach ( $tabs as $key => $label ) :
					?>
					<a class="charity-volunteers-tabs__btn<?php echo $status === $key ? ' is-active' : ''; ?>" data-ajax-link data-ajax-tabgroup href="<?php echo esc_url( add_query_arg( 'status', $key ) ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</div>

			<?php if ( ! empty( $teams ) ) : ?>
				<select name="team" class="charity-volunteers-select" onchange="this.form.submit()">
					<option value=""><?php esc_html_e( 'All Teams', 'charity' ); ?></option>
					<?php foreach ( $teams as $term ) : ?>
						<option value="<?php echo esc_attr( $term->term_id ); ?>" <?php selected( $team_id, $term->term_id ); ?>><?php echo esc_html( $term->name ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?>

			<select name="orderby" class="charity-volunteers-select" onchange="this.form.submit()">
				<option value="applied" <?php selected( $orderby, 'applied' ); ?>><?php esc_html_e( 'Sort: Applied', 'charity' ); ?></option>
				<option value="hours" <?php selected( $orderby, 'hours' ); ?>><?php esc_html_e( 'Sort: Hours', 'charity' ); ?></option>
				<option value="name" <?php selected( $orderby, 'name' ); ?>><?php esc_html_e( 'Sort: Name', 'charity' ); ?></option>
			</select>

			<?php if ( $search || $status || $team_id ) : ?>
				<a class="charity-volunteers-clear" href="<?php echo esc_url( admin_url( 'admin.php?page=charity-volunteers' ) ); ?>">
					<span class="dashicons dashicons-no-alt"></span> <?php esc_html_e( 'Clear filters', 'charity' ); ?>
				</a>
			<?php endif; ?>
		</form>

		<div data-ajax-filter-results>
			<?php charity_volunteers_render_results( $q ); ?>
		</div>

	</div>
	<?php
}

function charity_volunteers_render_edit( $id ) {
	$is_new = ! $id;
	$row = $is_new ? array(
		'id' => 0, 'name' => '', 'email' => '', 'phone' => '', 'message' => '', 'notes' => '',
		'status' => 'active', 'hours' => 0, 'team_id' => 0, 'event_id' => 0, 'applied' => '', 'mail_sent' => false,
	) : charity_volunteers_build_row( get_post( $id ) );

	$teams  = charity_volunteer_get_all_teams();
	$events = get_posts( array( 'post_type' => 'charity_event', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
	$back_url = admin_url( 'admin.php?page=charity-volunteers' );
	$saved = isset( $_GET['charity_saved'] );
	?>
	<div class="wrap charity-volunteers">
		<a href="<?php echo esc_url( $back_url ); ?>" class="charity-volunteers-back">&larr; <?php esc_html_e( 'All Volunteers', 'charity' ); ?></a>

		<?php if ( $saved ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved.', 'charity' ); ?></p></div>
		<?php endif; ?>

		<div class="charity-volunteers-edit">
			<h1><?php echo $is_new ? esc_html__( 'Add Volunteer', 'charity' ) : esc_html( $row['name'] ); ?></h1>

			<form method="post" class="charity-volunteers-edit-form">
				<?php wp_nonce_field( 'charity_volunteer_save' ); ?>
				<input type="hidden" name="volunteer_id" value="<?php echo esc_attr( $row['id'] ); ?>" />

				<div class="charity-volunteers-edit-grid">
					<label>
						<?php esc_html_e( 'Name', 'charity' ); ?>
						<input type="text" name="name" value="<?php echo esc_attr( $row['name'] ); ?>" required>
					</label>
					<label>
						<?php esc_html_e( 'Email', 'charity' ); ?>
						<input type="email" name="email" value="<?php echo esc_attr( $row['email'] ); ?>">
					</label>
					<label>
						<?php esc_html_e( 'Phone', 'charity' ); ?>
						<input type="text" name="phone" value="<?php echo esc_attr( $row['phone'] ); ?>">
					</label>
					<label>
						<?php esc_html_e( 'Status', 'charity' ); ?>
						<select name="status">
							<?php foreach ( charity_volunteer_statuses() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $row['status'], $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label>
						<?php esc_html_e( 'Team', 'charity' ); ?>
						<select name="team">
							<option value=""><?php esc_html_e( '— None —', 'charity' ); ?></option>
							<?php foreach ( $teams as $term ) : ?>
								<option value="<?php echo esc_attr( $term->term_id ); ?>" <?php selected( $row['team_id'], $term->term_id ); ?>><?php echo esc_html( $term->name ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label>
						<?php esc_html_e( 'Linked Event', 'charity' ); ?>
						<select name="event_id">
							<option value=""><?php esc_html_e( '— None —', 'charity' ); ?></option>
							<?php foreach ( $events as $event ) : ?>
								<option value="<?php echo esc_attr( $event->ID ); ?>" <?php selected( $row['event_id'], $event->ID ); ?>><?php echo esc_html( $event->post_title ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label>
						<?php esc_html_e( 'Hours Logged', 'charity' ); ?>
						<input type="number" min="0" step="0.5" name="hours" value="<?php echo esc_attr( $row['hours'] ); ?>">
					</label>
				</div>

				<label class="charity-volunteers-edit-full">
					<?php esc_html_e( 'Application Message', 'charity' ); ?>
					<textarea name="message" rows="4"><?php echo esc_textarea( $row['message'] ); ?></textarea>
				</label>

				<label class="charity-volunteers-edit-full">
					<?php esc_html_e( 'Internal Notes', 'charity' ); ?>
					<textarea name="notes" rows="3" placeholder="<?php esc_attr_e( 'Only visible to staff.', 'charity' ); ?>"><?php echo esc_textarea( $row['notes'] ); ?></textarea>
				</label>

				<?php if ( ! $is_new ) : ?>
					<p class="charity-volunteers-edit-meta">
						<?php
						printf(
							/* translators: 1: applied date, 2: mail sent status */
							esc_html__( 'Applied %1$s — notification email %2$s', 'charity' ),
							esc_html( $row['applied'] ? mysql2date( 'M j, Y', $row['applied'] ) : '—' ),
							$row['mail_sent'] ? esc_html__( 'sent', 'charity' ) : esc_html__( 'not sent', 'charity' )
						);
						?>
					</p>
				<?php endif; ?>

				<div class="charity-volunteers-edit-actions">
					<button type="submit" name="charity_volunteer_save" value="1" class="button button-primary"><?php esc_html_e( 'Save', 'charity' ); ?></button>
					<?php if ( ! $is_new ) : ?>
						<a class="button charity-volunteers-delete-btn" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'charity_action' => 'delete', 'id' => $row['id'] ), $back_url ), 'charity_volunteer_row_delete_' . $row['id'] ) ); ?>"
							onclick="return confirm('<?php echo esc_js( __( 'Delete this volunteer permanently?', 'charity' ) ); ?>');">
							<?php esc_html_e( 'Delete', 'charity' ); ?>
						</a>
					<?php endif; ?>
				</div>
			</form>
		</div>
	</div>
	<?php
}
