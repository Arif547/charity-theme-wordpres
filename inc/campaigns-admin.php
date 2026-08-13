<?php
/**
 * Campaigns — custom admin overview replacing the default "All Campaigns"
 * post list table with a card grid: goal/raised progress, this-week
 * momentum, an 8-week donation sparkline, and donor stats per campaign,
 * plus a KPI row across the whole portfolio. The Campaign post type is
 * registered with show_in_menu => false (see inc/campaigns.php) so this
 * page — not the native list table — is what "Campaigns" in the sidebar
 * actually opens; Add New / Categories still go straight to WordPress's
 * own native screens for those, only the list itself is custom.
 *
 * Per-card stats (donors, avg gift, this-week, sparkline) come from the
 * same donation order-item data charity_donations_get_all_rows() already
 * builds for the Donations admin page (inc/donations-admin.php) — grouped
 * here by campaign instead of flattened per-donor, but the same
 * processing/completed "does this count as raised" rule throughout, so
 * this page and the Donations page can never disagree with each other.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function charity_campaigns_can_manage() {
	return current_user_can( 'edit_posts' );
}

/* ==================================================================
 * 1. Admin menu
 * ================================================================== */

function charity_campaigns_admin_menu() {
	add_menu_page(
		__( 'Campaigns', 'charity' ),
		__( 'Campaigns', 'charity' ),
		'edit_posts',
		'charity-campaigns',
		'charity_campaigns_render_admin_page',
		'dashicons-heart',
		5
	);

	add_submenu_page(
		'charity-campaigns',
		__( 'All Campaigns', 'charity' ),
		__( 'All Campaigns', 'charity' ),
		'edit_posts',
		'charity-campaigns',
		'charity_campaigns_render_admin_page'
	);

	add_submenu_page(
		'charity-campaigns',
		__( 'Add New Campaign', 'charity' ),
		__( 'Add New', 'charity' ),
		'edit_posts',
		'post-new.php?post_type=charity_campaign'
	);

	add_submenu_page(
		'charity-campaigns',
		__( 'Campaign Categories', 'charity' ),
		__( 'Categories', 'charity' ),
		'manage_categories',
		'edit-tags.php?taxonomy=charity_campaign_cat&post_type=charity_campaign'
	);

	add_submenu_page(
		'charity-campaigns',
		__( 'Campaign Locations', 'charity' ),
		__( 'Locations', 'charity' ),
		'manage_categories',
		'edit-tags.php?taxonomy=charity_campaign_location&post_type=charity_campaign'
	);
}
add_action( 'admin_menu', 'charity_campaigns_admin_menu' );

/**
 * WordPress can't automatically associate the taxonomy screen or the
 * native post-new.php/post.php edit screens with a custom top-level menu
 * (there's no default "Campaigns" menu for it to match against anymore —
 * see show_in_menu => false in inc/campaigns.php) — without this, editing
 * or adding a campaign leaves the whole admin sidebar showing nothing
 * highlighted, which reads as "you've navigated away" even though you
 * haven't.
 */
function charity_campaigns_menu_highlight( $parent_file ) {
	global $submenu_file, $current_screen, $pagenow;

	if ( $current_screen && 'charity_campaign_cat' === $current_screen->taxonomy ) {
		$submenu_file = 'edit-tags.php?taxonomy=charity_campaign_cat&post_type=charity_campaign';
		return 'charity-campaigns';
	}

	if ( $current_screen && 'charity_campaign_location' === $current_screen->taxonomy ) {
		$submenu_file = 'edit-tags.php?taxonomy=charity_campaign_location&post_type=charity_campaign';
		return 'charity-campaigns';
	}

	if ( $current_screen && 'charity_campaign' === $current_screen->post_type
		&& in_array( $pagenow, array( 'post.php', 'post-new.php' ), true ) ) {
		if ( 'post-new.php' === $pagenow ) {
			$submenu_file = 'post-new.php?post_type=charity_campaign';
		}
		return 'charity-campaigns';
	}

	return $parent_file;
}
add_filter( 'parent_file', 'charity_campaigns_menu_highlight' );

/* ==================================================================
 * 2. Admin assets
 * ================================================================== */

function charity_campaigns_admin_assets( $hook ) {
	if ( 'toplevel_page_charity-campaigns' !== $hook ) {
		return;
	}
	$css = get_template_directory() . '/assets/css/campaigns-admin.css';
	wp_enqueue_style(
		'charity-campaigns-admin',
		get_template_directory_uri() . '/assets/css/campaigns-admin.css',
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
add_action( 'admin_enqueue_scripts', 'charity_campaigns_admin_assets' );

/* ==================================================================
 * 3. Data
 * ================================================================== */

/**
 * Every published campaign matching search/category, unpaginated — status
 * (Active/Completed) is derived from raised-vs-goal, not a stored field,
 * so it can't be filtered at the DB level; this page fetches the full
 * matching set and filters/paginates in PHP, same approach as the
 * Donations admin page.
 */
function charity_campaigns_get_all( $search, $category_id ) {
	$args = array(
		'post_type'      => 'charity_campaign',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'no_found_rows'  => true,
	);
	if ( '' !== $search ) {
		$args['s'] = $search;
	}
	if ( $category_id ) {
		$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small admin-only list.
			array(
				'taxonomy' => 'charity_campaign_cat',
				'field'    => 'term_id',
				'terms'    => $category_id,
			),
		);
	}
	return get_posts( $args );
}

/**
 * Every credited (processing/completed) donation row, grouped by the
 * campaign it went to — built off charity_donations_get_all_rows() from
 * inc/donations-admin.php, which is itself function-static cached, so
 * calling it here costs nothing extra when both admin pages load in the
 * same request lifecycle (they never do, but the pattern's cheap either way).
 */
function charity_campaigns_rows_by_campaign() {
	if ( ! function_exists( 'charity_donations_get_all_rows' ) ) {
		return array();
	}
	$map = array();
	foreach ( charity_donations_get_all_rows() as $row ) {
		if ( ! $row['campaign_id'] || ! in_array( $row['order_status'], array( 'processing', 'completed' ), true ) ) {
			continue;
		}
		$map[ $row['campaign_id'] ][] = $row;
	}
	return $map;
}

/**
 * Y-m-d start/end pairs for the last $weeks 7-day windows, most recent
 * (this week, today inclusive) last — index 7 is "this week" for the
 * default 8-week span the sparkline/trend badge use.
 */
function charity_campaigns_week_bounds( $weeks = 8 ) {
	$today  = current_datetime();
	$bounds = array();
	for ( $w = $weeks - 1; $w >= 0; $w-- ) {
		$bounds[] = array(
			'end'   => $today->modify( '-' . ( $w * 7 ) . ' days' )->format( 'Y-m-d' ),
			'start' => $today->modify( '-' . ( $w * 7 + 6 ) . ' days' )->format( 'Y-m-d' ),
		);
	}
	return $bounds;
}

/**
 * Donor count / avg gift / this-week total / 8-week series / trend for one
 * campaign's already-filtered (credited-only) donation rows.
 */
function charity_campaigns_card_stats( $campaign_rows ) {
	$bounds = charity_campaigns_week_bounds( 8 );
	$weekly = array_fill( 0, count( $bounds ), 0.0 );
	$donors = array();
	$raised_total = 0.0;

	foreach ( $campaign_rows as $row ) {
		$donor_key = $row['donor_email'] ? $row['donor_email'] : 'guest-' . $row['order_id'];
		$donors[ $donor_key ] = true;
		$raised_total += $row['amount'];

		foreach ( $bounds as $i => $b ) {
			if ( $row['order_date_raw'] >= $b['start'] && $row['order_date_raw'] <= $b['end'] ) {
				$weekly[ $i ] += $row['amount'];
				break;
			}
		}
	}

	$donor_count = count( $donors );
	$last_index  = count( $weekly ) - 1;
	$this_week   = $weekly[ $last_index ];
	$prev_week   = $last_index > 0 ? $weekly[ $last_index - 1 ] : 0.0;

	return array(
		'donors'    => $donor_count,
		'avg_gift'  => $donor_count > 0 ? $raised_total / $donor_count : 0.0,
		'this_week' => $this_week,
		'weekly'    => $weekly,
		'trend'     => $this_week > $prev_week ? 'up' : ( $this_week < $prev_week ? 'down' : 'flat' ),
	);
}

/**
 * Full display-ready data for one campaign card.
 */
function charity_campaigns_build_card( $post, $rows_by_campaign ) {
	$id      = $post->ID;
	$goal    = charity_campaign_get_goal( $id );
	$raised  = charity_campaign_get_raised( $id );
	$percent = charity_campaign_get_percent( $id );

	$deadline  = charity_campaign_get_deadline( $id );
	$days_left = null;
	$ended     = false;
	if ( $deadline ) {
		$today_str = current_datetime()->format( 'Y-m-d' );
		if ( $deadline < $today_str ) {
			$ended = true;
		} else {
			$deadline_date = DateTimeImmutable::createFromFormat( '!Y-m-d', $deadline, wp_timezone() );
			if ( $deadline_date ) {
				$days_left = (int) current_datetime()->diff( $deadline_date )->days;
			}
		}
	}

	$terms         = get_the_terms( $id, 'charity_campaign_cat' );
	$category_name = ( $terms && ! is_wp_error( $terms ) && ! empty( $terms ) ) ? $terms[0]->name : '';

	$campaign_rows = isset( $rows_by_campaign[ $id ] ) ? $rows_by_campaign[ $id ] : array();
	$stats         = charity_campaigns_card_stats( $campaign_rows );

	return array(
		'id'         => $id,
		'title'      => get_the_title( $id ),
		'edit_url'   => get_edit_post_link( $id, 'raw' ),
		'view_url'   => get_permalink( $id ),
		'category'   => $category_name,
		'is_urgent'  => charity_campaign_is_urgent( $id ),
		'status'     => $percent >= 100 ? 'completed' : 'active',
		'goal'       => $goal,
		'raised'     => $raised,
		'percent'    => $percent,
		'to_go'      => max( 0, $goal - $raised ),
		'days_left'  => $days_left,
		'ended'      => $ended,
		'donors'     => $stats['donors'],
		'avg_gift'   => $stats['avg_gift'],
		'this_week'  => $stats['this_week'],
		'weekly'     => $stats['weekly'],
		'trend'      => $stats['trend'],
	);
}

/**
 * 'urgent' isn't a real card status (a campaign is Active/Completed AND,
 * separately, optionally Urgent) — it's filtered on the is_urgent flag
 * instead, independent of the Active/Completed value.
 */
function charity_campaigns_filter_status( $cards, $status ) {
	if ( ! $status ) {
		return $cards;
	}
	if ( 'urgent' === $status ) {
		return array_values( array_filter( $cards, function ( $card ) {
			return $card['is_urgent'];
		} ) );
	}
	return array_values( array_filter( $cards, function ( $card ) use ( $status ) {
		return $status === $card['status'];
	} ) );
}

/**
 * Portfolio-wide KPI row — always off the FULL (unfiltered) set, same
 * "stays a stable overview while staff search/filter" rule as the
 * Donations admin page.
 */
function charity_campaigns_get_stats( $cards ) {
	$active = array_values( array_filter( $cards, function ( $c ) { return 'active' === $c['status']; } ) );

	$urgent_count   = count( array_filter( $active, function ( $c ) { return $c['is_urgent']; } ) );
	$expiring_count = count( array_filter( $active, function ( $c ) {
		return null !== $c['days_left'] && $c['days_left'] <= 14;
	} ) );

	$raised_active   = array_sum( array_column( $active, 'raised' ) );
	$shortfall       = array_sum( array_map( function ( $c ) { return $c['to_go']; }, $active ) );
	$avg_completion  = count( $active ) > 0 ? (int) round( array_sum( array_column( $active, 'percent' ) ) / count( $active ) ) : 0;

	// Re-derived from raw rows rather than summed from each card's own
	// donor count — a donor who gave to two active campaigns should count
	// once here, not twice. $online_raised_active (sum of actual donation
	// rows) is deliberately kept separate from $raised_active (each
	// campaign's own possibly-manually-set "raised" total, see inc/
	// campaigns.php) — avg_gift divides tracked donations by tracked
	// donors, never the manual total by the tracked count, or a campaign
	// funded mostly offline would show a wildly inflated "average gift".
	$donors = array();
	$online_raised_active = 0.0;
	$rows_by_campaign = charity_campaigns_rows_by_campaign();
	foreach ( $active as $c ) {
		foreach ( ( $rows_by_campaign[ $c['id'] ] ?? array() ) as $row ) {
			$key = $row['donor_email'] ? $row['donor_email'] : 'guest-' . $row['order_id'];
			$donors[ $key ] = true;
			$online_raised_active += $row['amount'];
		}
	}
	$donor_count = count( $donors );

	// 30-day vs prior-30-day growth, across every campaign-linked donation
	// (not just active campaigns) — a completed campaign's late gifts still
	// reflect real momentum on the account.
	$all_rows = function_exists( 'charity_donations_get_all_rows' ) ? charity_donations_get_all_rows() : array();
	$today    = current_datetime();
	$this_30  = charity_campaigns_sum_in_range( $all_rows, $today->modify( '-29 days' )->format( 'Y-m-d' ), $today->format( 'Y-m-d' ) );
	$prev_30  = charity_campaigns_sum_in_range( $all_rows, $today->modify( '-59 days' )->format( 'Y-m-d' ), $today->modify( '-30 days' )->format( 'Y-m-d' ) );
	if ( $prev_30 > 0 ) {
		$growth_pct = (int) round( ( ( $this_30 - $prev_30 ) / $prev_30 ) * 100 );
	} else {
		$growth_pct = $this_30 > 0 ? 100 : 0;
	}

	return array(
		'active_count'   => count( $active ),
		'urgent_count'   => $urgent_count,
		'expiring_count' => $expiring_count,
		'raised_active'  => $raised_active,
		'growth_pct'     => $growth_pct,
		'avg_completion' => $avg_completion,
		'shortfall'      => $shortfall,
		'donors'         => $donor_count,
		'avg_gift'       => $donor_count > 0 ? $online_raised_active / $donor_count : 0.0,
	);
}

function charity_campaigns_sum_in_range( $rows, $start, $end ) {
	$total = 0.0;
	foreach ( $rows as $row ) {
		if ( in_array( $row['order_status'], array( 'processing', 'completed' ), true )
			&& $row['order_date_raw'] >= $start && $row['order_date_raw'] <= $end ) {
			$total += $row['amount'];
		}
	}
	return $total;
}

/**
 * Compact inline sparkline SVG — no axes/labels, same self-hosted
 * approach as the Donations page's main chart (see charity_donations_
 * render_chart_svg() in inc/donations-admin.php): nothing external that
 * can fail to load.
 */
function charity_campaigns_render_sparkline( $values ) {
	$width  = 96;
	$height = 28;
	$count  = count( $values );
	$max    = max( $values );
	$max    = $max > 0 ? $max * 1.15 : 1;

	$points = array();
	for ( $i = 0; $i < $count; $i++ ) {
		$x = $count > 1 ? ( $i / ( $count - 1 ) ) * $width : $width / 2;
		$y = $height - ( $values[ $i ] / $max ) * $height;
		$points[] = round( $x, 1 ) . ',' . round( $y, 1 );
	}
	$path = $points ? 'M' . implode( ' L', $points ) : '';

	ob_start();
	?>
	<svg class="charity-campaigns-spark" viewBox="0 0 <?php echo esc_attr( $width ); ?> <?php echo esc_attr( $height ); ?>" preserveAspectRatio="none" role="img" aria-hidden="true">
		<path d="<?php echo esc_attr( $path ); ?>" fill="none" class="charity-campaigns-spark__line" />
	</svg>
	<?php
	return ob_get_clean();
}

/* ==================================================================
 * 4. CSV export
 * ================================================================== */

function charity_campaigns_csv_safe_cell( $value ) {
	$value = (string) $value;
	if ( '' !== $value && false !== strpos( "=+-@\t\r", $value[0] ) ) {
		return "'" . $value;
	}
	return $value;
}

function charity_campaigns_handle_export() {
	if ( ! isset( $_GET['page'] ) || 'charity-campaigns' !== $_GET['page']
		|| ! isset( $_GET['charity_action'] ) || 'export_csv' !== $_GET['charity_action'] ) {
		return;
	}
	if ( ! charity_campaigns_can_manage() ) {
		return;
	}
	check_admin_referer( 'charity_campaigns_export_csv' );

	$search      = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$category_id = isset( $_GET['category'] ) ? absint( $_GET['category'] ) : 0;
	$status      = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';

	$rows_by_campaign = charity_campaigns_rows_by_campaign();
	$posts = charity_campaigns_get_all( $search, $category_id );
	$cards = array_map( function ( $post ) use ( $rows_by_campaign ) {
		return charity_campaigns_build_card( $post, $rows_by_campaign );
	}, $posts );
	$cards = charity_campaigns_filter_status( $cards, $status );

	nocache_headers();
	header( 'Content-Type: text/csv; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="charity-campaigns-' . gmdate( 'Y-m-d' ) . '.csv"' );

	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );

	fputcsv( $out, array(
		__( 'Campaign', 'charity' ), __( 'Category', 'charity' ), __( 'Status', 'charity' ), __( 'Goal', 'charity' ),
		__( 'Raised', 'charity' ), __( 'Funded %', 'charity' ), __( 'Donors', 'charity' ), __( 'Avg Gift', 'charity' ),
		__( 'This Week', 'charity' ), __( 'Urgent', 'charity' ), __( 'Days Left', 'charity' ),
	) );

	foreach ( $cards as $c ) {
		fputcsv( $out, array_map( 'charity_campaigns_csv_safe_cell', array(
			$c['title'],
			$c['category'],
			'completed' === $c['status'] ? __( 'Completed', 'charity' ) : __( 'Active', 'charity' ),
			wc_format_decimal( $c['goal'], 2 ),
			wc_format_decimal( $c['raised'], 2 ),
			$c['percent'],
			$c['donors'],
			wc_format_decimal( $c['avg_gift'], 2 ),
			wc_format_decimal( $c['this_week'], 2 ),
			$c['is_urgent'] ? __( 'Yes', 'charity' ) : __( 'No', 'charity' ),
			$c['ended'] ? __( 'Ended', 'charity' ) : ( null !== $c['days_left'] ? $c['days_left'] : '' ),
		) ) );
	}

	fclose( $out );
	exit;
}
add_action( 'admin_init', 'charity_campaigns_handle_export' );

/* ==================================================================
 * 5. Render
 * ================================================================== */

/**
 * Everything the card grid needs, resolved from an arbitrary params array
 * — $_GET for the normal page load, $_POST for the AJAX filter handler.
 * $all_cards is still the full unfiltered set (needed for the "no
 * campaigns at all" vs "none match this filter" distinction in the empty
 * state) — the KPI row itself is computed separately by the caller, off
 * its own always-unfiltered charity_campaigns_get_all( '', 0 ) call, same
 * "stays a stable overview while staff filter" rule as the other two
 * admin pages.
 */
function charity_campaigns_resolve_query( $params ) {
	$search      = isset( $params['s'] ) ? sanitize_text_field( wp_unslash( $params['s'] ) ) : '';
	$status      = isset( $params['status'] ) ? sanitize_key( wp_unslash( $params['status'] ) ) : '';
	$category_id = isset( $params['category'] ) ? absint( $params['category'] ) : 0;
	$paged       = isset( $params['paged'] ) ? max( 1, absint( $params['paged'] ) ) : 1;
	$per_page    = 9;

	$rows_by_campaign = charity_campaigns_rows_by_campaign();

	$all_posts = charity_campaigns_get_all( '', 0 );
	$all_cards = array_map( function ( $post ) use ( $rows_by_campaign ) {
		return charity_campaigns_build_card( $post, $rows_by_campaign );
	}, $all_posts );

	$filtered_posts = charity_campaigns_get_all( $search, $category_id );
	$filtered_cards = array_map( function ( $post ) use ( $rows_by_campaign ) {
		return charity_campaigns_build_card( $post, $rows_by_campaign );
	}, $filtered_posts );
	$filtered_cards = charity_campaigns_filter_status( $filtered_cards, $status );

	$total       = count( $filtered_cards );
	$total_pages = (int) ceil( $total / $per_page );
	$page_cards  = array_slice( $filtered_cards, ( $paged - 1 ) * $per_page, $per_page );

	return compact( 'all_cards', 'page_cards', 'paged', 'per_page', 'total', 'total_pages', 'search', 'status', 'category_id' );
}

/**
 * The card grid + footer/pagination only — everything inside [data-ajax-
 * filter-results] — shared by the normal page render and the AJAX filter
 * handler below.
 */
function charity_campaigns_render_results( $q ) {
	extract( $q ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- fixed, known key set from charity_campaigns_resolve_query(), not user input.
	?>
	<?php if ( empty( $page_cards ) ) : ?>
		<div class="charity-campaigns-empty">
			<span class="dashicons dashicons-heart"></span>
			<p><?php echo empty( $all_cards ) ? esc_html__( 'No campaigns yet.', 'charity' ) : esc_html__( 'No campaigns match this filter.', 'charity' ); ?></p>
			<?php if ( empty( $all_cards ) ) : ?>
				<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=charity_campaign' ) ); ?>"><?php esc_html_e( 'Add your first campaign', 'charity' ); ?></a>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<div class="charity-campaigns-grid">
			<?php foreach ( $page_cards as $c ) : ?>
				<div class="charity-campaigns-card">
					<div class="charity-campaigns-card__top">
						<?php if ( $c['category'] ) : ?>
							<span class="charity-campaigns-badge charity-campaigns-badge--category"><?php echo esc_html( $c['category'] ); ?></span>
						<?php endif; ?>
						<span class="charity-campaigns-badge charity-campaigns-badge--<?php echo esc_attr( $c['status'] ); ?>"><?php echo 'completed' === $c['status'] ? esc_html__( 'Completed', 'charity' ) : esc_html__( 'Active', 'charity' ); ?></span>
					</div>

					<div class="charity-campaigns-card__title-row">
						<a class="charity-campaigns-card__title" href="<?php echo esc_url( $c['edit_url'] ); ?>"><?php echo esc_html( $c['title'] ); ?></a>
						<a class="charity-campaigns-card__edit" href="<?php echo esc_url( $c['edit_url'] ); ?>" aria-label="<?php esc_attr_e( 'Edit campaign', 'charity' ); ?>">
							<span class="dashicons dashicons-edit"></span>
						</a>
					</div>
					<?php if ( $c['is_urgent'] ) : ?>
						<span class="charity-campaigns-card__urgent"><span class="dashicons dashicons-warning"></span> <?php esc_html_e( 'Urgent appeal', 'charity' ); ?></span>
					<?php endif; ?>

					<div class="charity-campaigns-card__amounts">
						<span class="charity-campaigns-card__raised"><?php echo wp_kses_post( wc_price( $c['raised'] ) ); ?></span>
						<span class="charity-campaigns-card__goal">/ <?php echo wp_kses_post( wc_price( $c['goal'] ) ); ?></span>
						<span class="charity-campaigns-badge charity-campaigns-badge--percent"><?php echo esc_html( $c['percent'] ); ?>%</span>
					</div>
					<div class="charity-campaigns-card__bar">
						<div class="charity-campaigns-card__bar-fill" style="width:<?php echo esc_attr( min( 100, $c['percent'] ) ); ?>%"></div>
					</div>
					<div class="charity-campaigns-card__meta-row">
						<span><?php echo $c['to_go'] > 0 ? esc_html( wp_strip_all_tags( wc_price( $c['to_go'] ) ) . ' ' . __( 'to go', 'charity' ) ) : esc_html__( 'Goal reached', 'charity' ); ?></span>
						<span>
							<span class="dashicons dashicons-clock"></span>
							<?php
							if ( $c['ended'] ) {
								esc_html_e( 'Ended', 'charity' );
							} elseif ( null !== $c['days_left'] ) {
								echo esc_html( sprintf( _n( '%d day left', '%d days left', $c['days_left'], 'charity' ), $c['days_left'] ) );
							} else {
								esc_html_e( 'No deadline', 'charity' );
							}
							?>
						</span>
					</div>

					<div class="charity-campaigns-card__stats">
						<div class="charity-campaigns-card__stat">
							<span class="charity-campaigns-card__stat-label"><?php esc_html_e( 'Donors', 'charity' ); ?></span>
							<span class="charity-campaigns-card__stat-value"><?php echo esc_html( number_format_i18n( $c['donors'] ) ); ?></span>
						</div>
						<div class="charity-campaigns-card__stat">
							<span class="charity-campaigns-card__stat-label"><?php esc_html_e( 'Avg Gift', 'charity' ); ?></span>
							<span class="charity-campaigns-card__stat-value"><?php echo wp_kses_post( wc_price( $c['avg_gift'] ) ); ?></span>
						</div>
						<div class="charity-campaigns-card__stat">
							<span class="charity-campaigns-card__stat-label"><?php esc_html_e( 'This Week', 'charity' ); ?></span>
							<span class="charity-campaigns-card__stat-value"><?php echo wp_kses_post( wc_price( $c['this_week'] ) ); ?></span>
						</div>
					</div>

					<div class="charity-campaigns-card__spark-row">
						<?php echo charity_campaigns_render_sparkline( $c['weekly'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self-built SVG, values already escaped inside. ?>
						<span class="charity-campaigns-trend charity-campaigns-trend--<?php echo esc_attr( $c['trend'] ); ?>">
							<span class="dashicons dashicons-arrow-<?php echo 'down' === $c['trend'] ? 'down' : 'up'; ?>-alt2"></span>
							<?php
							if ( 'up' === $c['trend'] ) {
								esc_html_e( 'On track', 'charity' );
							} elseif ( 'down' === $c['trend'] ) {
								esc_html_e( 'Slowing', 'charity' );
							} else {
								esc_html_e( 'Steady', 'charity' );
							}
							?>
						</span>
					</div>

					<a class="charity-campaigns-card__view button" href="<?php echo esc_url( $c['view_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View Campaign', 'charity' ); ?></a>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="charity-campaigns-footer">
			<p class="charity-campaigns-count">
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
				<div class="charity-campaigns-pagination">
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
 * AJAX refresh for search/status/category — swaps just [data-ajax-filter-
 * results] instead of a full page reload.
 */
function charity_campaigns_ajax_filter() {
	if ( ! charity_campaigns_can_manage() ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'charity' ) ), 403 );
	}
	check_ajax_referer( 'charity_campaigns_filter', 'nonce' );

	$q = charity_campaigns_resolve_query( wp_unslash( $_POST ) );

	ob_start();
	charity_campaigns_render_results( $q );
	$html = ob_get_clean();

	wp_send_json_success( array( 'html' => $html ) );
}
add_action( 'wp_ajax_charity_campaigns_filter', 'charity_campaigns_ajax_filter' );

function charity_campaigns_render_admin_page() {
	if ( ! charity_campaigns_can_manage() ) {
		return;
	}

	$q = charity_campaigns_resolve_query( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter/display, no state change.
	extract( $q ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- fixed, known key set from charity_campaigns_resolve_query().

	$stats = charity_campaigns_get_stats( $all_cards );

	$categories = get_terms( array(
		'taxonomy'   => 'charity_campaign_cat',
		'hide_empty' => true,
	) );
	if ( is_wp_error( $categories ) ) {
		$categories = array();
	}

	$export_url = wp_nonce_url(
		add_query_arg( 'charity_action', 'export_csv' ),
		'charity_campaigns_export_csv'
	);
	?>
	<div class="wrap charity-campaigns" data-ajax-filter data-ajax-action="charity_campaigns_filter" data-ajax-nonce="<?php echo esc_attr( wp_create_nonce( 'charity_campaigns_filter' ) ); ?>">

		<div class="charity-campaigns-hero">
			<div>
				<h1><?php esc_html_e( 'Campaigns', 'charity' ); ?></h1>
				<p>
					<?php
					printf(
						/* translators: 1: active campaign count, 2: completed campaign count, 3: total raised (formatted money) across every campaign */
						esc_html__( '%1$d active, %2$d completed — %3$s raised in total across all campaigns', 'charity' ),
						(int) $stats['active_count'],
						count( $all_cards ) - (int) $stats['active_count'],
						wp_kses_post( wc_price( array_sum( array_column( $all_cards, 'raised' ) ) ) )
					);
					?>
				</p>
			</div>
			<div class="charity-campaigns-hero__actions">
				<a class="button" href="<?php echo esc_url( $export_url ); ?>">
					<span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Export', 'charity' ); ?>
				</a>
				<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=charity_campaign' ) ); ?>">
					<span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'New Campaign', 'charity' ); ?>
				</a>
			</div>
		</div>

		<div class="charity-campaigns-stats">
			<div class="charity-campaigns-stat">
				<span class="charity-campaigns-stat__label"><?php esc_html_e( 'Active Campaigns', 'charity' ); ?></span>
				<span class="charity-campaigns-stat__value"><?php echo esc_html( number_format_i18n( $stats['active_count'] ) ); ?></span>
				<div class="charity-campaigns-stat__chips">
					<?php if ( $stats['urgent_count'] > 0 ) : ?>
						<span class="charity-campaigns-chip charity-campaigns-chip--urgent"><?php echo esc_html( sprintf( _n( '%d Urgent', '%d Urgent', $stats['urgent_count'], 'charity' ), $stats['urgent_count'] ) ); ?></span>
					<?php endif; ?>
					<?php if ( $stats['expiring_count'] > 0 ) : ?>
						<span class="charity-campaigns-chip charity-campaigns-chip--expiring"><?php echo esc_html( sprintf( _n( '%d Expiring Soon', '%d Expiring Soon', $stats['expiring_count'], 'charity' ), $stats['expiring_count'] ) ); ?></span>
					<?php endif; ?>
				</div>
			</div>
			<div class="charity-campaigns-stat">
				<span class="charity-campaigns-stat__label"><?php esc_html_e( 'Raised (Active)', 'charity' ); ?></span>
				<span class="charity-campaigns-stat__value"><?php echo wp_kses_post( wc_price( $stats['raised_active'] ) ); ?></span>
				<span class="charity-campaigns-stat__sub charity-campaigns-stat__sub--<?php echo $stats['growth_pct'] >= 0 ? 'up' : 'down'; ?>">
					<span class="dashicons dashicons-arrow-<?php echo $stats['growth_pct'] >= 0 ? 'up' : 'down'; ?>-alt2"></span>
					<?php echo esc_html( abs( $stats['growth_pct'] ) . '% ' . __( 'vs previous 30 days', 'charity' ) ); ?>
				</span>
			</div>
			<div class="charity-campaigns-stat">
				<span class="charity-campaigns-stat__label"><?php esc_html_e( 'Avg Completion', 'charity' ); ?></span>
				<span class="charity-campaigns-stat__value"><?php echo esc_html( $stats['avg_completion'] . '%' ); ?></span>
				<span class="charity-campaigns-stat__sub"><?php echo wp_kses_post( wc_price( $stats['shortfall'] ) ); ?> <?php esc_html_e( 'shortfall', 'charity' ); ?></span>
			</div>
			<div class="charity-campaigns-stat">
				<span class="charity-campaigns-stat__label"><?php esc_html_e( 'Donors Reached', 'charity' ); ?></span>
				<span class="charity-campaigns-stat__value"><?php echo esc_html( number_format_i18n( $stats['donors'] ) ); ?></span>
				<span class="charity-campaigns-stat__sub"><?php esc_html_e( 'Avg gift', 'charity' ); ?> <?php echo wp_kses_post( wc_price( $stats['avg_gift'] ) ); ?></span>
			</div>
		</div>

		<form method="get" class="charity-campaigns-filters" data-ajax-filter-form>
			<input type="hidden" name="page" value="charity-campaigns" />

			<div class="charity-campaigns-search">
				<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search campaigns…', 'charity' ); ?>" />
				<button type="submit" class="charity-campaigns-search__btn" aria-label="<?php esc_attr_e( 'Search', 'charity' ); ?>">
					<span class="dashicons dashicons-search"></span>
				</button>
			</div>

			<div class="charity-campaigns-status-tabs">
				<?php
				$tabs = array(
					''          => __( 'All', 'charity' ),
					'active'    => __( 'Active', 'charity' ),
					'completed' => __( 'Completed', 'charity' ),
					'urgent'    => __( 'Urgent', 'charity' ),
				);
				foreach ( $tabs as $key => $label ) :
					?>
					<a class="charity-campaigns-status-tabs__btn<?php echo $status === $key ? ' is-active' : ''; ?><?php echo 'urgent' === $key ? ' charity-campaigns-status-tabs__btn--urgent' : ''; ?>" data-ajax-link data-ajax-tabgroup href="<?php echo esc_url( add_query_arg( 'status', $key ) ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</div>

			<?php if ( ! empty( $categories ) ) : ?>
				<select name="category" class="charity-campaigns-category-select" onchange="this.form.submit()">
					<option value=""><?php esc_html_e( 'All Categories', 'charity' ); ?></option>
					<?php foreach ( $categories as $term ) : ?>
						<option value="<?php echo esc_attr( $term->term_id ); ?>" <?php selected( $category_id, $term->term_id ); ?>><?php echo esc_html( $term->name ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?>

			<?php if ( $search || $status || $category_id ) : ?>
				<a class="charity-campaigns-clear" href="<?php echo esc_url( admin_url( 'admin.php?page=charity-campaigns' ) ); ?>">
					<span class="dashicons dashicons-no-alt"></span> <?php esc_html_e( 'Clear filters', 'charity' ); ?>
				</a>
			<?php endif; ?>
		</form>

		<div data-ajax-filter-results>
			<?php charity_campaigns_render_results( $q ); ?>
		</div>

	</div>
	<?php
}
