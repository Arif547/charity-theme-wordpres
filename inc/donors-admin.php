<?php
/**
 * Donors — every donor aggregated across their full gift history: who they
 * are, how much they've given in total, how often, and whether they've
 * gone quiet. There's no separate "Donor" entity anywhere else in the
 * theme (WooCommerce only stores billing info per order, not a persistent
 * donor record for guests) — this page is entirely computed by grouping
 * charity_donations_get_all_rows() (inc/donations-admin.php) by donor
 * email, live, on every load. No new database table.
 *
 * "Major"/"Lapsing" are threshold-based labels, not manually set — the
 * thresholds are Customizer settings (Fundraising → Donor Segmentation,
 * see inc/customizer.php) since what counts as a major gift or a stale
 * relationship varies enormously by the size of charity using this theme.
 *
 * There's no separate donor detail page — clicking a donor's row links to
 * the Donations admin page pre-filtered to their email, which already
 * shows a full per-gift table; a second, mostly-duplicate detail screen
 * isn't worth the added surface.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function charity_donors_can_manage() {
	return current_user_can( 'edit_posts' );
}

/* ==================================================================
 * 1. Admin menu
 * ================================================================== */

function charity_donors_admin_menu() {
	add_submenu_page(
		'charity-dashboard',
		__( 'Donors', 'charity' ),
		__( 'Donors', 'charity' ),
		'edit_posts',
		'charity-donors',
		'charity_donors_render_admin_page'
	);
}
add_action( 'admin_menu', 'charity_donors_admin_menu' );

function charity_donors_register_dashboard_tool() {
	if ( ! function_exists( 'charity_dashboard_register_tool' ) ) {
		return;
	}
	$count = count( charity_donors_get_all() );
	charity_dashboard_register_tool( 'donors', array(
		'label' => __( 'Donors', 'charity' ),
		'desc'  => $count > 0
			/* translators: %d: number of donors */
			? sprintf( _n( '%d donor on record.', '%d donors on record.', $count, 'charity' ), $count )
			: __( 'No donors yet.', 'charity' ),
		'icon'  => 'dashicons-groups',
		'url'   => admin_url( 'admin.php?page=charity-donors' ),
		'cap'   => 'edit_theme_options',
	) );
}
add_action( 'charity_dashboard_register_tools', 'charity_donors_register_dashboard_tool' );

/* ==================================================================
 * 2. Admin assets
 * ================================================================== */

function charity_donors_admin_assets( $hook ) {
	if ( 'charity_page_charity-donors' !== $hook ) {
		return;
	}
	$css = get_template_directory() . '/assets/css/donors-admin.css';
	wp_enqueue_style(
		'charity-donors-admin',
		get_template_directory_uri() . '/assets/css/donors-admin.css',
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
add_action( 'admin_enqueue_scripts', 'charity_donors_admin_assets' );

/* ==================================================================
 * 3. Data
 * ================================================================== */

/**
 * Y-m-d string → DateTimeImmutable (site timezone), or the epoch on a
 * malformed value — every date here traces back to an order's own
 * date_created, never user input, so this stays defensive rather than
 * strict-validating.
 */
function charity_donors_parse_date( $y_m_d ) {
	$date = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $y_m_d, wp_timezone() );
	return $date ? $date : ( new DateTimeImmutable( '@0' ) )->setTimezone( wp_timezone() );
}

/**
 * One row per donor, aggregated from every credited (processing/completed)
 * donation row across their full history — see charity_donations_get_all_
 * rows() in inc/donations-admin.php. Guests are grouped by billing email;
 * a guest who never gave an email (shouldn't happen — WooCommerce requires
 * one at checkout) falls back to a per-order key so they still show up
 * rather than being silently dropped.
 */
function charity_donors_get_all() {
	static $donors = null;
	if ( null !== $donors ) {
		return $donors;
	}

	$donors = array();
	if ( ! function_exists( 'charity_donations_get_all_rows' ) ) {
		return $donors;
	}

	$credited = array( 'processing', 'completed' );
	$agg = array();

	foreach ( charity_donations_get_all_rows() as $row ) {
		if ( ! in_array( $row['order_status'], $credited, true ) ) {
			continue;
		}
		$key = $row['donor_email'] ? strtolower( $row['donor_email'] ) : 'guest-order-' . $row['order_id'];

		if ( ! isset( $agg[ $key ] ) ) {
			$agg[ $key ] = array(
				'key'        => $key,
				'name'       => $row['donor_name'],
				'email'      => $row['donor_email'],
				'company'    => $row['donor_company'],
				'user_id'    => $row['user_id'],
				'lifetime'   => 0.0,
				'gift_count' => 0,
				'first_date' => $row['order_date_raw'],
				'last_date'  => $row['order_date_raw'],
				'campaigns'  => array(),
			);
		}

		$agg[ $key ]['lifetime']   += $row['amount'];
		$agg[ $key ]['gift_count'] += 1;
		if ( $row['order_date_raw'] < $agg[ $key ]['first_date'] ) {
			$agg[ $key ]['first_date'] = $row['order_date_raw'];
		}
		if ( $row['order_date_raw'] > $agg[ $key ]['last_date'] ) {
			$agg[ $key ]['last_date'] = $row['order_date_raw'];
		}
		if ( $row['campaign_id'] ) {
			$agg[ $key ]['campaigns'][ $row['campaign_id'] ] = true;
		}
		if ( ! $agg[ $key ]['company'] && $row['donor_company'] ) {
			$agg[ $key ]['company'] = $row['donor_company'];
		}
	}

	$threshold    = (float) get_theme_mod( 'charity_major_donor_threshold', 1000 );
	$lapsing_days = (int) get_theme_mod( 'charity_lapsing_donor_days', 180 );
	$today        = current_datetime();
	$this_year    = $today->format( 'Y' );

	foreach ( $agg as $d ) {
		$last_date_obj  = charity_donors_parse_date( $d['last_date'] );
		$first_date_obj = charity_donors_parse_date( $d['first_date'] );
		$days_since_last = (int) $today->diff( $last_date_obj )->days;
		$days_since_first = (int) $today->diff( $first_date_obj )->days;

		if ( $d['company'] ) {
			$type = 'corporate';
		} elseif ( $d['lifetime'] >= $threshold ) {
			$type = 'major';
		} else {
			$type = 'individual';
		}

		$donors[] = array_merge( $d, array(
			'campaigns_count'  => count( $d['campaigns'] ),
			'avg_gift'         => $d['gift_count'] > 0 ? $d['lifetime'] / $d['gift_count'] : 0.0,
			'type'             => $type,
			'status'           => $days_since_last >= $lapsing_days ? 'lapsing' : 'active',
			'is_new'           => $days_since_first <= 30,
			'active_this_year' => substr( $d['last_date'], 0, 4 ) === $this_year,
			'days_since_last'  => $days_since_last,
		) );
	}

	usort( $donors, function ( $a, $b ) {
		return $b['lifetime'] <=> $a['lifetime'];
	} );

	return $donors;
}

function charity_donors_filter( $donors, $search, $type, $segment ) {
	$search = strtolower( trim( (string) $search ) );

	return array_values( array_filter( $donors, function ( $d ) use ( $search, $type, $segment ) {
		if ( $type && $type !== $d['type'] ) {
			return false;
		}
		if ( 'major' === $segment && 'major' !== $d['type'] && 'corporate' !== $d['type'] ) {
			return false;
		}
		if ( 'lapsing' === $segment && 'lapsing' !== $d['status'] ) {
			return false;
		}
		if ( 'new' === $segment && ! $d['is_new'] ) {
			return false;
		}
		if ( '' !== $search ) {
			$haystack = strtolower( $d['name'] . ' ' . $d['email'] . ' ' . $d['company'] );
			if ( false === strpos( $haystack, $search ) ) {
				return false;
			}
		}
		return true;
	} ) );
}

function charity_donors_sort( $donors, $orderby ) {
	switch ( $orderby ) {
		case 'name':
			usort( $donors, function ( $a, $b ) { return strcasecmp( $a['name'], $b['name'] ); } );
			break;
		case 'last_gift':
			usort( $donors, function ( $a, $b ) { return strcmp( $b['last_date'], $a['last_date'] ); } );
			break;
		case 'gifts':
			usort( $donors, function ( $a, $b ) { return $b['gift_count'] <=> $a['gift_count']; } );
			break;
		case 'lifetime':
		default:
			usort( $donors, function ( $a, $b ) { return $b['lifetime'] <=> $a['lifetime']; } );
			break;
	}
	return $donors;
}

/**
 * Portfolio-wide KPI row — off the FULL (unfiltered) set, same stable-
 * overview rule as the Donations/Campaigns admin pages.
 */
function charity_donors_get_stats( $donors ) {
	$active_this_year = count( array_filter( $donors, function ( $d ) { return $d['active_this_year']; } ) );
	$major_and_trusts = array_filter( $donors, function ( $d ) { return 'major' === $d['type'] || 'corporate' === $d['type']; } );
	$lapsing          = count( array_filter( $donors, function ( $d ) { return 'lapsing' === $d['status']; } ) );

	return array(
		'total'             => count( $donors ),
		'active_this_year'  => $active_this_year,
		'major_count'       => count( $major_and_trusts ),
		'major_lifetime'    => array_sum( array_column( $major_and_trusts, 'lifetime' ) ),
		'lapsing'           => $lapsing,
	);
}

/* ==================================================================
 * 4. CSV export
 * ================================================================== */

function charity_donors_csv_safe_cell( $value ) {
	$value = (string) $value;
	if ( '' !== $value && false !== strpos( "=+-@\t\r", $value[0] ) ) {
		return "'" . $value;
	}
	return $value;
}

function charity_donors_handle_export() {
	if ( ! isset( $_GET['page'] ) || 'charity-donors' !== $_GET['page']
		|| ! isset( $_GET['charity_action'] ) || 'export_csv' !== $_GET['charity_action'] ) {
		return;
	}
	if ( ! charity_donors_can_manage() ) {
		return;
	}
	check_admin_referer( 'charity_donors_export_csv' );

	$search  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$type    = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
	$segment = isset( $_GET['segment'] ) ? sanitize_key( wp_unslash( $_GET['segment'] ) ) : '';

	$donors = charity_donors_filter( charity_donors_get_all(), $search, $type, $segment );

	nocache_headers();
	header( 'Content-Type: text/csv; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="charity-donors-' . gmdate( 'Y-m-d' ) . '.csv"' );

	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );

	fputcsv( $out, array(
		__( 'Donor', 'charity' ), __( 'Email', 'charity' ), __( 'Company', 'charity' ), __( 'Type', 'charity' ),
		__( 'Status', 'charity' ), __( 'Lifetime', 'charity' ), __( 'Gifts', 'charity' ), __( 'Avg Gift', 'charity' ),
		__( 'Campaigns Supported', 'charity' ), __( 'First Gift', 'charity' ), __( 'Last Gift', 'charity' ),
	) );

	foreach ( $donors as $d ) {
		fputcsv( $out, array_map( 'charity_donors_csv_safe_cell', array(
			$d['name'],
			$d['email'],
			$d['company'],
			ucfirst( $d['type'] ),
			ucfirst( $d['status'] ),
			wc_format_decimal( $d['lifetime'], 2 ),
			$d['gift_count'],
			wc_format_decimal( $d['avg_gift'], 2 ),
			$d['campaigns_count'],
			$d['first_date'],
			$d['last_date'],
		) ) );
	}

	fclose( $out );
	exit;
}
add_action( 'admin_init', 'charity_donors_handle_export' );

/* ==================================================================
 * 5. Render
 * ================================================================== */

/**
 * A stable, deterministic-per-donor background color for the initials
 * avatar (same donor always gets the same color across page loads,
 * without storing anything) — picked from a small fixed palette so it
 * always stays legible with white text.
 */
function charity_donors_avatar_color( $key ) {
	$palette = array( '#0b6e54', '#064e3b', '#b45309', '#395c8f', '#8b5cf6', '#c0392b', '#0f766e' );
	$index   = crc32( $key ) % count( $palette );
	return $palette[ $index ];
}

/**
 * A Gravatar URL keyed to the donor's email — works for guests too
 * (Gravatar is purely an email hash lookup, not tied to being a
 * registered WP user). 'default' => '404' means the URL itself 404s when
 * no real Gravatar is set, rather than resolving to WP's generic mystery-
 * person icon — that 404 is what the <img>'s onerror in the render
 * function below detects to fall back to the initials avatar, entirely
 * client-side (no server-side HTTP round-trip to check "does this exist"
 * before rendering the row).
 */
function charity_donors_avatar_url( $email ) {
	if ( ! $email ) {
		return '';
	}
	return get_avatar_url( $email, array( 'size' => 72, 'default' => '404' ) );
}

function charity_donors_initials( $name ) {
	$name  = trim( (string) $name );
	if ( '' === $name ) {
		return '?';
	}
	$parts = preg_split( '/\s+/', $name );
	$first = mb_substr( $parts[0], 0, 1 );
	$last  = count( $parts ) > 1 ? mb_substr( end( $parts ), 0, 1 ) : '';
	return mb_strtoupper( $first . $last );
}

/**
 * Everything the table needs, resolved from an arbitrary params array —
 * $_GET for the normal page load, $_POST for the AJAX filter handler.
 */
function charity_donors_resolve_query( $params ) {
	$search  = isset( $params['s'] ) ? sanitize_text_field( wp_unslash( $params['s'] ) ) : '';
	$type    = isset( $params['type'] ) ? sanitize_key( wp_unslash( $params['type'] ) ) : '';
	$segment = isset( $params['segment'] ) ? sanitize_key( wp_unslash( $params['segment'] ) ) : '';
	$orderby = isset( $params['orderby'] ) ? sanitize_key( wp_unslash( $params['orderby'] ) ) : 'lifetime';
	$paged   = isset( $params['paged'] ) ? max( 1, absint( $params['paged'] ) ) : 1;
	$per_page = 20;

	$all_donors = charity_donors_get_all();

	$filtered = charity_donors_filter( $all_donors, $search, $type, $segment );
	$filtered = charity_donors_sort( $filtered, $orderby );
	$total       = count( $filtered );
	$total_pages = (int) ceil( $total / $per_page );
	$page_donors = array_slice( $filtered, ( $paged - 1 ) * $per_page, $per_page );

	return compact( 'all_donors', 'page_donors', 'paged', 'per_page', 'total', 'total_pages', 'search', 'type', 'segment', 'orderby' );
}

/**
 * The table + footer/pagination only — everything inside [data-ajax-
 * filter-results] — shared by the normal page render and the AJAX filter
 * handler below.
 */
function charity_donors_render_results( $q ) {
	extract( $q ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- fixed, known key set from charity_donors_resolve_query(), not user input.
	?>
	<?php if ( empty( $page_donors ) ) : ?>
		<div class="charity-donors-empty">
			<span class="dashicons dashicons-groups"></span>
			<p><?php echo empty( $all_donors ) ? esc_html__( 'No donors yet.', 'charity' ) : esc_html__( 'No donors match this filter.', 'charity' ); ?></p>
		</div>
	<?php else : ?>
		<table class="widefat striped charity-donors-table">
			<thead>
				<tr>
					<th class="charity-donors-col-donor"><?php esc_html_e( 'Donor', 'charity' ); ?></th>
					<th><?php esc_html_e( 'Type', 'charity' ); ?></th>
					<th><?php esc_html_e( 'Status', 'charity' ); ?></th>
					<th><?php esc_html_e( 'Lifetime', 'charity' ); ?></th>
					<th><?php esc_html_e( 'Gifts', 'charity' ); ?></th>
					<th><?php esc_html_e( 'Last Gift', 'charity' ); ?></th>
					<th class="charity-donors-col-view"></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $page_donors as $d ) :
					$history_url = add_query_arg( array( 'page' => 'charity-donations', 's' => rawurlencode( $d['email'] ? $d['email'] : $d['name'] ) ), admin_url( 'admin.php' ) );
					?>
					<tr>
						<td class="charity-donors-col-donor">
							<div class="charity-donors-donor-cell">
								<span class="charity-donors-avatar-wrap">
									<span class="charity-donors-avatar" style="background:<?php echo esc_attr( charity_donors_avatar_color( $d['key'] ) ); ?>"><?php echo esc_html( charity_donors_initials( $d['name'] ) ); ?></span>
									<?php $avatar_url = charity_donors_avatar_url( $d['email'] ); ?>
									<?php if ( $avatar_url ) : ?>
										<img class="charity-donors-avatar-img" src="<?php echo esc_url( $avatar_url ); ?>" width="36" height="36" alt="" loading="lazy" onerror="this.remove()" />
									<?php endif; ?>
								</span>
								<span class="charity-donors-donor-cell__text">
									<?php if ( $d['user_id'] ) : ?>
										<a href="<?php echo esc_url( get_edit_user_link( $d['user_id'] ) ); ?>"><?php echo esc_html( $d['name'] ); ?></a>
									<?php else : ?>
										<?php echo esc_html( $d['name'] ); ?>
									<?php endif; ?>
									<?php if ( $d['email'] ) : ?>
										<span class="charity-donors-table__sub"><?php echo esc_html( $d['email'] ); ?></span>
									<?php endif; ?>
								</span>
							</div>
						</td>
						<td>
							<span class="charity-donors-badge charity-donors-badge--<?php echo esc_attr( $d['type'] ); ?>">
								<?php
								if ( 'corporate' === $d['type'] ) {
									esc_html_e( 'Corporate', 'charity' );
								} elseif ( 'major' === $d['type'] ) {
									esc_html_e( 'Major', 'charity' );
								} else {
									esc_html_e( 'Individual', 'charity' );
								}
								?>
							</span>
						</td>
						<td>
							<span class="charity-donors-status charity-donors-status--<?php echo esc_attr( $d['status'] ); ?>">
								<?php echo 'lapsing' === $d['status'] ? esc_html__( 'Lapsing', 'charity' ) : esc_html__( 'Active', 'charity' ); ?>
							</span>
						</td>
						<td class="charity-donors-col-lifetime"><?php echo wp_kses_post( wc_price( $d['lifetime'] ) ); ?></td>
						<td><?php echo esc_html( number_format_i18n( $d['gift_count'] ) ); ?></td>
						<td>
							<?php echo esc_html( mysql2date( 'M j, Y', $d['last_date'] ) ); ?>
							<div class="charity-donors-table__sub"><?php echo esc_html( sprintf( _n( '%d day ago', '%d days ago', $d['days_since_last'], 'charity' ), $d['days_since_last'] ) ); ?></div>
						</td>
						<td class="charity-donors-col-view">
							<a href="<?php echo esc_url( $history_url ); ?>" aria-label="<?php esc_attr_e( 'View gift history', 'charity' ); ?>">
								<span class="dashicons dashicons-visibility"></span>
							</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<div class="charity-donors-footer">
			<p class="charity-donors-count">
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
				<div class="charity-donors-pagination">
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

/**
 * AJAX refresh for search/type/segment/sort — swaps just [data-ajax-
 * filter-results] instead of a full page reload.
 */
function charity_donors_ajax_filter() {
	if ( ! charity_donors_can_manage() ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'charity' ) ), 403 );
	}
	check_ajax_referer( 'charity_donors_filter', 'nonce' );

	$q = charity_donors_resolve_query( wp_unslash( $_POST ) );

	ob_start();
	charity_donors_render_results( $q );
	$html = ob_get_clean();

	wp_send_json_success( array( 'html' => $html ) );
}
add_action( 'wp_ajax_charity_donors_filter', 'charity_donors_ajax_filter' );

function charity_donors_render_admin_page() {
	if ( ! charity_donors_can_manage() ) {
		return;
	}

	$q = charity_donors_resolve_query( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter/display, no state change.
	extract( $q ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- fixed, known key set from charity_donors_resolve_query().

	$stats = charity_donors_get_stats( $all_donors );

	// Counts per tab — always off the full set, so the badges next to each
	// tab don't shift as staff filter/search (same rule as the KPI row).
	$tab_counts = array(
		''        => count( $all_donors ),
		'major'   => count( array_filter( $all_donors, function ( $d ) { return 'major' === $d['type'] || 'corporate' === $d['type']; } ) ),
		'lapsing' => count( array_filter( $all_donors, function ( $d ) { return 'lapsing' === $d['status']; } ) ),
		'new'     => count( array_filter( $all_donors, function ( $d ) { return $d['is_new']; } ) ),
	);

	$export_url = wp_nonce_url(
		add_query_arg( 'charity_action', 'export_csv' ),
		'charity_donors_export_csv'
	);
	?>
	<div class="wrap charity-donors" data-ajax-filter data-ajax-action="charity_donors_filter" data-ajax-nonce="<?php echo esc_attr( wp_create_nonce( 'charity_donors_filter' ) ); ?>">

		<div class="charity-donors-hero">
			<div>
				<h1><?php esc_html_e( 'Donors', 'charity' ); ?></h1>
				<p>
					<?php
					printf(
						/* translators: 1: "1 donor"/"N donors" already pluralized, 2: active-this-year count */
						esc_html__( '%1$s in total, %2$d gave this year', 'charity' ),
						esc_html( sprintf( _n( '%d donor', '%d donors', $stats['total'], 'charity' ), $stats['total'] ) ),
						(int) $stats['active_this_year']
					);
					?>
				</p>
			</div>
			<div class="charity-donors-hero__actions">
				<a class="button" href="<?php echo esc_url( $export_url ); ?>">
					<span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Export', 'charity' ); ?>
				</a>
			</div>
		</div>

		<div class="charity-donors-stats">
			<div class="charity-donors-stat">
				<span class="charity-donors-stat__label"><?php esc_html_e( 'Total Donors', 'charity' ); ?></span>
				<span class="charity-donors-stat__value"><?php echo esc_html( number_format_i18n( $stats['total'] ) ); ?></span>
			</div>
			<div class="charity-donors-stat">
				<span class="charity-donors-stat__label"><?php esc_html_e( 'Active This Year', 'charity' ); ?></span>
				<span class="charity-donors-stat__value"><?php echo esc_html( number_format_i18n( $stats['active_this_year'] ) ); ?></span>
			</div>
			<div class="charity-donors-stat">
				<span class="charity-donors-stat__label"><?php esc_html_e( 'Major & Trusts', 'charity' ); ?></span>
				<span class="charity-donors-stat__value"><?php echo esc_html( number_format_i18n( $stats['major_count'] ) ); ?></span>
				<span class="charity-donors-stat__sub"><?php echo wp_kses_post( wc_price( $stats['major_lifetime'] ) ); ?> <?php esc_html_e( 'lifetime', 'charity' ); ?></span>
			</div>
			<div class="charity-donors-stat charity-donors-stat--alert">
				<span class="charity-donors-stat__label"><?php esc_html_e( 'At Risk / Lapsing', 'charity' ); ?></span>
				<span class="charity-donors-stat__value"><?php echo esc_html( number_format_i18n( $stats['lapsing'] ) ); ?></span>
				<span class="charity-donors-stat__sub"><?php esc_html_e( 'Needs outreach', 'charity' ); ?></span>
			</div>
		</div>

		<form method="get" class="charity-donors-filters" data-ajax-filter-form>
			<input type="hidden" name="page" value="charity-donors" />

			<div class="charity-donors-search">
				<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search name, email, company…', 'charity' ); ?>" />
				<button type="submit" class="charity-donors-search__btn" aria-label="<?php esc_attr_e( 'Search', 'charity' ); ?>">
					<span class="dashicons dashicons-search"></span>
				</button>
			</div>

			<div class="charity-donors-tabs">
				<?php
				$tabs = array(
					''        => __( 'All Donors', 'charity' ),
					'major'   => __( 'Major Gifts', 'charity' ),
					'lapsing' => __( 'Lapsing', 'charity' ),
					'new'     => __( 'New', 'charity' ),
				);
				foreach ( $tabs as $key => $label ) :
					?>
					<a class="charity-donors-tabs__btn<?php echo $segment === $key ? ' is-active' : ''; ?>" data-ajax-link data-ajax-tabgroup href="<?php echo esc_url( add_query_arg( 'segment', $key ) ); ?>">
						<?php echo esc_html( $label ); ?>
						<span class="charity-donors-tabs__count"><?php echo esc_html( number_format_i18n( $tab_counts[ $key ] ) ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>

			<select name="type" class="charity-donors-select" onchange="this.form.submit()">
				<option value=""><?php esc_html_e( 'All Types', 'charity' ); ?></option>
				<option value="individual" <?php selected( $type, 'individual' ); ?>><?php esc_html_e( 'Individual', 'charity' ); ?></option>
				<option value="major" <?php selected( $type, 'major' ); ?>><?php esc_html_e( 'Major', 'charity' ); ?></option>
				<option value="corporate" <?php selected( $type, 'corporate' ); ?>><?php esc_html_e( 'Corporate', 'charity' ); ?></option>
			</select>

			<select name="orderby" class="charity-donors-select" onchange="this.form.submit()">
				<option value="lifetime" <?php selected( $orderby, 'lifetime' ); ?>><?php esc_html_e( 'Sort: Lifetime', 'charity' ); ?></option>
				<option value="last_gift" <?php selected( $orderby, 'last_gift' ); ?>><?php esc_html_e( 'Sort: Last Gift', 'charity' ); ?></option>
				<option value="gifts" <?php selected( $orderby, 'gifts' ); ?>><?php esc_html_e( 'Sort: Gift Count', 'charity' ); ?></option>
				<option value="name" <?php selected( $orderby, 'name' ); ?>><?php esc_html_e( 'Sort: Name', 'charity' ); ?></option>
			</select>

			<?php if ( $search || $type || $segment ) : ?>
				<a class="charity-donors-clear" href="<?php echo esc_url( admin_url( 'admin.php?page=charity-donors' ) ); ?>">
					<span class="dashicons dashicons-no-alt"></span> <?php esc_html_e( 'Clear filters', 'charity' ); ?>
				</a>
			<?php endif; ?>
		</form>

		<div data-ajax-filter-results>
			<?php charity_donors_render_results( $q ); ?>
		</div>

	</div>
	<?php
}
