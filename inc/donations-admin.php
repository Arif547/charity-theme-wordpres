<?php
/**
 * Donations — admin-facing consolidated view of every donation across ALL
 * donors: who gave, how much, to which campaign, and when. WooCommerce's
 * own Orders screen has no concept of "campaign", so without this page a
 * donation is just an anonymous order row — this is the one place staff
 * can actually see fundraising activity per campaign.
 *
 * Data comes straight from the order-item meta charity_donation_save_order_
 * item_meta() already persists (_charity_donation_amount, _charity_campaign_id)
 * — see inc/donations.php. Nothing here re-implements payment or campaign
 * crediting; this is a read-only report plus CSV export.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function charity_donations_can_manage() {
	return current_user_can( 'edit_theme_options' );
}

/* ==================================================================
 * 1. Admin menu
 * ================================================================== */

function charity_donations_admin_menu() {
	add_submenu_page(
		'charity-dashboard',
		__( 'Donations', 'charity' ),
		__( 'Donations', 'charity' ),
		'edit_theme_options',
		'charity-donations',
		'charity_donations_render_admin_page'
	);
}
add_action( 'admin_menu', 'charity_donations_admin_menu' );

function charity_donations_register_dashboard_tool() {
	if ( ! function_exists( 'charity_dashboard_register_tool' ) ) {
		return;
	}
	$count = count( charity_donations_get_all_rows() );
	charity_dashboard_register_tool( 'donations', array(
		'label' => __( 'Donations', 'charity' ),
		'desc'  => $count > 0
			/* translators: %d: number of donations */
			? sprintf( _n( '%d donation on record.', '%d donations on record.', $count, 'charity' ), $count )
			: __( 'No donations yet.', 'charity' ),
		'icon'  => 'dashicons-money-alt',
		'url'   => admin_url( 'admin.php?page=charity-donations' ),
		'cap'   => 'edit_theme_options',
	) );
}
add_action( 'charity_dashboard_register_tools', 'charity_donations_register_dashboard_tool' );

/* ==================================================================
 * 2. Admin assets
 * ================================================================== */

function charity_donations_admin_assets( $hook ) {
	// Every Charity submenu hook suffix is prefixed "charity_page_" (see
	// the matching comment in inc/contact-submissions.php).
	if ( 'charity_page_charity-donations' !== $hook ) {
		return;
	}
	$css = get_template_directory() . '/assets/css/donations-admin.css';
	wp_enqueue_style(
		'charity-donations-admin',
		get_template_directory_uri() . '/assets/css/donations-admin.css',
		array(),
		file_exists( $css ) ? filemtime( $css ) : CHARITY_VERSION
	);

	$js = get_template_directory() . '/assets/js/donations-admin.js';
	wp_enqueue_script(
		'charity-donations-admin',
		get_template_directory_uri() . '/assets/js/donations-admin.js',
		array(),
		file_exists( $js ) ? filemtime( $js ) : CHARITY_VERSION,
		true
	);
	wp_localize_script( 'charity-donations-admin', 'charityDonationsAdmin', array(
		'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
		'nonce'      => wp_create_nonce( 'charity_donations_chart' ),
		'addNonce'   => wp_create_nonce( 'charity_donations_add_manual' ),
		'today'      => current_datetime()->format( 'Y-m-d' ),
	) );

	// Shared AJAX search/filter behavior (assets/js/admin-ajax-filters.js) —
	// same script on Donations/Campaigns/Donors, registered once per handle
	// so enqueuing it from all three admin_assets callbacks is harmless.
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
add_action( 'admin_enqueue_scripts', 'charity_donations_admin_assets' );

/* ==================================================================
 * 3. Data — flatten every donation order-item across ALL donors into a
 *    simple row array, newest order first. Cached per-request (function-
 *    static) since the dashboard card, the campaign filter dropdown, and
 *    the table itself each need the full set.
 * ================================================================== */

/**
 * wc_get_orders() can silently return zero rows on some HPOS setups even
 * with matching data present — falls back to a direct read of the orders
 * table, hydrated through wc_get_order(), same defensive pattern used
 * elsewhere in this theme's order-querying code.
 */
function charity_donations_get_orders() {
	if ( ! function_exists( 'wc_get_orders' ) ) {
		return array();
	}

	$orders = wc_get_orders( array(
		'limit'   => -1,
		'orderby' => 'date',
		'order'   => 'DESC',
	) );

	if ( ! empty( $orders ) ) {
		return $orders;
	}

	if ( ! class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' )
		|| ! \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
		return array();
	}

	global $wpdb;
	$table = $wpdb->prefix . 'wc_orders';
	$ids   = $wpdb->get_col( "SELECT id FROM {$table} WHERE type = 'shop_order' ORDER BY date_created_gmt DESC" );

	return array_filter( array_map( 'wc_get_order', $ids ) );
}

function charity_donations_get_all_rows() {
	static $rows = null;
	if ( null !== $rows ) {
		return $rows;
	}
	$rows = array();

	foreach ( charity_donations_get_orders() as $order ) {
		foreach ( $order->get_items() as $item ) {
			$amount = $item->get_meta( '_charity_donation_amount', true );
			if ( '' === $amount ) {
				continue; // not a donation line item
			}

			$campaign_id = (int) $item->get_meta( '_charity_campaign_id', true );
			$user_id     = $order->get_customer_id();

			$donor_name = trim( $order->get_formatted_billing_full_name() );
			if ( ! $donor_name && $user_id ) {
				$donor_name = get_the_author_meta( 'display_name', $user_id );
			}
			if ( ! $donor_name ) {
				$donor_name = __( 'Guest', 'charity' );
			}

			$rows[] = array(
				'order_id'        => $order->get_id(),
				'item_id'         => $item->get_id(),
				'order_number'    => $order->get_order_number(),
				'order_edit_url'  => $order->get_edit_order_url(),
				'order_date'      => $order->get_date_created() ? $order->get_date_created()->date_i18n( 'M j, Y' ) : '',
				// Site-timezone Y-m-d (not UTC format()) so it lines up with
				// the calendar-day buckets charity_donations_get_daily_totals()
				// builds via current_datetime(), which is also site-timezone.
				'order_date_raw'  => $order->get_date_created() ? $order->get_date_created()->date_i18n( 'Y-m-d' ) : '',
				'order_status'    => $order->get_status(),
				'status_label'    => wc_get_order_status_name( $order->get_status() ),
				'donor_name'      => $donor_name,
				'donor_email'     => $order->get_billing_email(),
				'donor_company'   => $order->get_billing_company(),
				'user_id'         => $user_id,
				'campaign_id'     => $campaign_id,
				'campaign_title'  => $campaign_id ? get_the_title( $campaign_id ) : __( 'General Donation', 'charity' ),
				'campaign_edit'   => $campaign_id ? get_edit_post_link( $campaign_id, 'raw' ) : '',
				'campaign_view'   => $campaign_id ? get_permalink( $campaign_id ) : '',
				'campaign_image'  => $campaign_id ? get_the_post_thumbnail( $campaign_id, array( 48, 48 ) ) : '',
				'amount'          => (float) $amount,
				'payment_method'  => $order->get_payment_method_title() ? $order->get_payment_method_title() : __( '—', 'charity' ),
				'is_manual'       => 'charity_manual' === $order->get_payment_method(),
			);
		}
	}

	return $rows;
}

/**
 * Every distinct campaign that has at least one donation — used for the
 * filter dropdown, built off the rows already fetched rather than a fresh
 * CPT query, so the list only ever shows campaigns people actually gave to.
 */
function charity_donations_get_campaign_options( $rows ) {
	$options = array();
	foreach ( $rows as $row ) {
		if ( $row['campaign_id'] && ! isset( $options[ $row['campaign_id'] ] ) ) {
			$options[ $row['campaign_id'] ] = $row['campaign_title'];
		}
	}
	asort( $options );
	return $options;
}

function charity_donations_filter_rows( $rows, $search, $status, $campaign_id ) {
	$search = strtolower( trim( (string) $search ) );

	return array_values( array_filter( $rows, function ( $row ) use ( $search, $status, $campaign_id ) {
		if ( $status && $status !== $row['order_status'] ) {
			return false;
		}
		if ( $campaign_id && $campaign_id !== $row['campaign_id'] ) {
			return false;
		}
		if ( '' !== $search ) {
			$haystack = strtolower( $row['donor_name'] . ' ' . $row['donor_email'] . ' ' . $row['order_number'] . ' ' . $row['campaign_title'] );
			if ( false === strpos( $haystack, $search ) ) {
				return false;
			}
		}
		return true;
	} ) );
}

/**
 * Every credited donation belonging to one account — for the My Account
 * "My Donations" tab (inc/my-account-render.php). Matched by user_id
 * first, falling back to billing email so a donation made as a guest
 * *before* creating an account still shows up once they do — same
 * "user_id first, email fallback" rule as charity_volunteer_get_for_user()
 * in inc/volunteers.php.
 */
function charity_donations_get_rows_for_user( $user_id, $email = '' ) {
	$user_id = (int) $user_id;
	$email   = strtolower( sanitize_email( $email ) );

	return array_values( array_filter( charity_donations_get_all_rows(), function ( $row ) use ( $user_id, $email ) {
		if ( ! in_array( $row['order_status'], array( 'processing', 'completed' ), true ) ) {
			return false;
		}
		if ( $user_id && (int) $row['user_id'] === $user_id ) {
			return true;
		}
		return $email && strtolower( $row['donor_email'] ) === $email;
	} ) );
}

/**
 * KPI snapshot shown at the top of the page — always computed off the FULL
 * dataset (not the current filter), so it reads as a stable overview
 * rather than jumping around as staff search/filter.
 *
 * "Raised"/"Donors"/"Campaigns Supported" only count orders in a status
 * that actually credits a campaign (processing/completed) — the same two
 * statuses charity_donation_credit_campaign() itself hooks, in inc/
 * donations.php — so this always agrees with what campaign progress bars
 * show. Everything else (pending/failed/cancelled/refunded/on-hold) still
 * counts toward "Pending / Other" so staff can see stuck payments.
 */
function charity_donations_get_stats( $rows ) {
	$credited_statuses = array( 'processing', 'completed' );
	$stats = array(
		'total'      => count( $rows ),
		'raised'     => 0.0,
		'donations'  => 0,
		'donors'     => array(),
		'campaigns'  => array(),
		'pending'    => 0,
	);
	foreach ( $rows as $row ) {
		if ( in_array( $row['order_status'], $credited_statuses, true ) ) {
			$stats['raised'] += $row['amount'];
			$stats['donations']++;
			$donor_key = $row['donor_email'] ? $row['donor_email'] : 'guest-' . $row['order_id'];
			$stats['donors'][ $donor_key ] = true;
			if ( $row['campaign_id'] ) {
				$stats['campaigns'][ $row['campaign_id'] ] = true;
			}
		} else {
			$stats['pending']++;
		}
	}
	$stats['donors']    = count( $stats['donors'] );
	$stats['campaigns'] = count( $stats['campaigns'] );
	return $stats;
}

/**
 * Preset windows for the Donation Analytics period toggle — key is the
 * value carried in ?period=, value is the button label. 'custom' is
 * handled separately (see charity_donations_resolve_chart_range()) since
 * it needs a from/to pair instead of a single number.
 */
function charity_donations_period_presets() {
	return array(
		7   => __( '7 Days', 'charity' ),
		30  => __( '30 Days', 'charity' ),
		90  => __( '90 Days', 'charity' ),
		365 => __( '1 Year', 'charity' ),
	);
}

/**
 * Daily raised totals between $from and $to (both inclusive, site-timezone
 * DateTimeImmutable) — same processing/completed rule as charity_donations_
 * get_stats() so the chart's total agrees with the KPI card above it.
 *
 * @return array { 'labels' => string[], 'values' => float[] }
 */
function charity_donations_get_range_totals( $rows, $from, $to ) {
	$totals = array();
	$labels = array();
	$cursor = $from;
	while ( $cursor <= $to ) {
		$key = $cursor->format( 'Y-m-d' );
		$totals[ $key ] = 0.0;
		$labels[ $key ] = $cursor->format( 'M j' );
		$cursor = $cursor->modify( '+1 day' );
	}

	foreach ( $rows as $row ) {
		if ( ! in_array( $row['order_status'], array( 'processing', 'completed' ), true ) ) {
			continue;
		}
		if ( isset( $totals[ $row['order_date_raw'] ] ) ) {
			$totals[ $row['order_date_raw'] ] += $row['amount'];
		}
	}

	return array(
		'labels' => array_values( $labels ),
		'values' => array_values( $totals ),
	);
}

/**
 * Turns the page's period/from/to request params into a concrete
 * from/to DateTimeImmutable range (site timezone), used by both the
 * server-rendered page load and the AJAX chart-refresh handler so the two
 * can never disagree on what a given period actually means.
 *
 * A custom range is clamped to max 366 days and can't extend past today —
 * a raw, unclamped custom range is how someone fat-fingering a date field
 * ends up requesting a 40-year chart and locking up the request.
 *
 * @return array { 'from' => DateTimeImmutable, 'to' => DateTimeImmutable, 'period' => string }
 */
function charity_donations_resolve_chart_range( $period, $from_raw = '', $to_raw = '' ) {
	$today  = current_datetime();
	$presets = charity_donations_period_presets();

	if ( 'custom' === $period ) {
		$from = charity_donations_parse_date( $from_raw );
		$to   = charity_donations_parse_date( $to_raw );

		if ( ! $from || ! $to || $from > $to ) {
			// Bad/missing input — fall back to a sane default instead of
			// erroring, same "never show a broken page" rule as elsewhere.
			$from = false;
		}
		if ( $from && $to > $today ) {
			$to = $today;
		}
		// The future-date clamp above can itself push $to before $from
		// (e.g. from/to both entirely in the future) — re-check rather than
		// trust the earlier $from > $to guard, which ran before clamping.
		if ( ! $from || $from > $to ) {
			$to   = $today;
			$from = $today->modify( '-29 days' );
		}
		if ( (int) $from->diff( $to )->days > 365 ) {
			$from = $to->modify( '-365 days' );
		}
		return array( 'from' => $from, 'to' => $to, 'period' => 'custom' );
	}

	$days = isset( $presets[ (int) $period ] ) ? (int) $period : 7;
	return array(
		'from'   => $today->modify( '-' . ( $days - 1 ) . ' days' ),
		'to'     => $today,
		'period' => (string) $days,
	);
}

/**
 * Strict Y-m-d parse — DateTimeImmutable::createFromFormat() alone still
 * accepts trailing garbage/overflowed dates (e.g. "2026-13-40" silently
 * rolls forward), so the round-trip format check is what actually rejects
 * anything malformed.
 *
 * @return DateTimeImmutable|false
 */
function charity_donations_parse_date( $value ) {
	$value = (string) $value;
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
		return false;
	}
	$tz   = wp_timezone();
	$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $value, $tz );
	return ( $date && $date->format( 'Y-m-d' ) === $value ) ? $date : false;
}

/**
 * Renders the daily-totals trend as a self-contained inline SVG — no
 * charting library, no external request, so there's nothing that can fail
 * to load (same reasoning as self-hosting webfonts elsewhere in this
 * theme). Each point gets a native <title> tooltip, so hovering still
 * shows the exact amount without any JS.
 */
function charity_donations_render_chart_svg( $labels, $values ) {
	$width  = 640;
	$height = 220;
	$pad_l  = 54;
	$pad_r  = 16;
	$pad_t  = 16;
	$pad_b  = 30;
	$plot_w = $width - $pad_l - $pad_r;
	$plot_h = $height - $pad_t - $pad_b;

	$count = count( $values );
	$max   = max( $values );
	// A flat/empty dataset still gets a real scale so the chart doesn't
	// draw a single line pinned to the very top of the plot area.
	$max   = $max > 0 ? $max * 1.2 : 100;

	$points = array();
	for ( $i = 0; $i < $count; $i++ ) {
		$x = $count > 1 ? $pad_l + ( $i / ( $count - 1 ) ) * $plot_w : $pad_l + $plot_w / 2;
		$y = $pad_t + $plot_h - ( $values[ $i ] / $max ) * $plot_h;
		$points[] = array( 'x' => $x, 'y' => $y );
	}

	$line_path = '';
	foreach ( $points as $i => $p ) {
		$line_path .= ( 0 === $i ? 'M' : 'L' ) . round( $p['x'], 1 ) . ',' . round( $p['y'], 1 ) . ' ';
	}
	$area_path = $line_path;
	if ( $points ) {
		$last  = end( $points );
		$first = reset( $points );
		$area_path .= 'L' . round( $last['x'], 1 ) . ',' . ( $pad_t + $plot_h ) . ' ';
		$area_path .= 'L' . round( $first['x'], 1 ) . ',' . ( $pad_t + $plot_h ) . ' Z';
	}

	$grid_lines = 4;
	ob_start();
	?>
	<svg class="charity-donations-chart" viewBox="0 0 <?php echo esc_attr( $width ); ?> <?php echo esc_attr( $height ); ?>" role="img" aria-label="<?php esc_attr_e( 'Daily donation totals', 'charity' ); ?>">
		<defs>
			<linearGradient id="charityDonationsAreaFill" x1="0" y1="0" x2="0" y2="1">
				<stop offset="0%" stop-color="var(--charity-accent-light, #0b6e54)" stop-opacity="0.28" />
				<stop offset="100%" stop-color="var(--charity-accent-light, #0b6e54)" stop-opacity="0" />
			</linearGradient>
		</defs>

		<?php for ( $g = 0; $g <= $grid_lines; $g++ ) :
			$gy = $pad_t + ( $g / $grid_lines ) * $plot_h;
			$gv = $max - ( $g / $grid_lines ) * $max;
			?>
			<line x1="<?php echo esc_attr( $pad_l ); ?>" y1="<?php echo esc_attr( round( $gy, 1 ) ); ?>" x2="<?php echo esc_attr( $width - $pad_r ); ?>" y2="<?php echo esc_attr( round( $gy, 1 ) ); ?>" class="charity-donations-chart__grid" />
			<text x="<?php echo esc_attr( $pad_l - 8 ); ?>" y="<?php echo esc_attr( round( $gy, 1 ) + 4 ); ?>" class="charity-donations-chart__axis-label" text-anchor="end"><?php echo esc_html( wp_strip_all_tags( wc_price( $gv, array( 'decimals' => 0 ) ) ) ); ?></text>
		<?php endfor; ?>

		<path d="<?php echo esc_attr( trim( $area_path ) ); ?>" fill="url(#charityDonationsAreaFill)" stroke="none" />
		<path d="<?php echo esc_attr( trim( $line_path ) ); ?>" fill="none" class="charity-donations-chart__line" />

		<?php
		// A dot + hover title per point is fine up to a couple months of
		// daily data; beyond that (e.g. the 1-Year preset, ~365 points
		// crammed into 640px) they'd just overlap into a solid blob, so the
		// line/area alone carries the trend and dots are skipped entirely.
		$show_dots = $count <= 60;
		foreach ( $points as $i => $p ) :
			if ( $show_dots ) :
				?>
				<circle cx="<?php echo esc_attr( round( $p['x'], 1 ) ); ?>" cy="<?php echo esc_attr( round( $p['y'], 1 ) ); ?>" r="3.5" class="charity-donations-chart__dot">
					<title><?php echo esc_html( $labels[ $i ] . ': ' . wp_strip_all_tags( wc_price( $values[ $i ] ) ) ); ?></title>
				</circle>
				<?php
			endif;
			if ( $count <= 14 || 0 === $i % (int) ceil( $count / 7 ) ) :
				?>
				<text x="<?php echo esc_attr( round( $p['x'], 1 ) ); ?>" y="<?php echo esc_attr( $height - 8 ); ?>" class="charity-donations-chart__axis-label" text-anchor="middle"><?php echo esc_html( $labels[ $i ] ); ?></text>
				<?php
			endif;
		endforeach;
		?>
	</svg>
	<?php
	return ob_get_clean();
}

/**
 * Top campaigns by amount raised (WP_Query itself does the sort, off the
 * _charity_campaign_goal/raised meta charity_campaign_register_meta()
 * registers as numeric — see inc/campaigns.php) — for the "Your
 * Fundraising" list. A campaign that's never received a donation still
 * has '_charity_campaign_raised' => 0 from registration, so it's included
 * (at the bottom) rather than silently missing from the list.
 */
function charity_donations_get_top_campaigns( $limit = 4 ) {
	$query = new WP_Query( array(
		'post_type'      => 'charity_campaign',
		'post_status'    => 'publish',
		'posts_per_page' => $limit,
		'orderby'        => 'meta_value_num',
		'meta_key'       => '_charity_campaign_raised', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small admin-only list, not a public query.
		'order'          => 'DESC',
		'no_found_rows'  => true,
	) );

	$campaigns = array();
	foreach ( $query->posts as $post ) {
		$campaigns[] = array(
			'id'       => $post->ID,
			'title'    => get_the_title( $post ),
			'image'    => get_the_post_thumbnail( $post->ID, array( 40, 40 ) ),
			'raised'   => charity_campaign_get_raised( $post->ID ),
			'goal'     => charity_campaign_get_goal( $post->ID ),
			'percent'  => charity_campaign_get_percent( $post->ID ),
			'edit_url' => get_edit_post_link( $post->ID, 'raw' ),
		);
	}
	return $campaigns;
}

/**
 * The chart panel's inner content only (SVG or the "nothing yet" empty
 * state) — shared by the initial server render and the AJAX refresh below,
 * so the two can never drift out of sync.
 */
function charity_donations_render_chart_inner( $chart_data ) {
	if ( array_sum( $chart_data['values'] ) > 0 ) {
		return charity_donations_render_chart_svg( $chart_data['labels'], $chart_data['values'] );
	}
	return '<div class="charity-donations-chart-empty"><p>' . esc_html__( 'No donations in this period yet.', 'charity' ) . '</p></div>';
}

/**
 * AJAX refresh for the Donation Analytics chart — swaps just the chart
 * panel's inner HTML when the period toggle/custom range is used, instead
 * of a full admin page reload. The period toggle buttons and custom-range
 * form still carry real ?period=/from=/to= URLs too (see the render
 * function below), so this stays progressive enhancement: JS off, or this
 * request failing, still works via a normal page load.
 */
function charity_donations_ajax_get_chart() {
	if ( ! charity_donations_can_manage() ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'charity' ) ), 403 );
	}
	check_ajax_referer( 'charity_donations_chart', 'nonce' );

	$period = isset( $_POST['period'] ) ? sanitize_key( wp_unslash( $_POST['period'] ) ) : '7';
	$from   = isset( $_POST['from'] ) ? sanitize_text_field( wp_unslash( $_POST['from'] ) ) : '';
	$to     = isset( $_POST['to'] ) ? sanitize_text_field( wp_unslash( $_POST['to'] ) ) : '';

	$range      = charity_donations_resolve_chart_range( $period, $from, $to );
	$chart_data = charity_donations_get_range_totals( charity_donations_get_all_rows(), $range['from'], $range['to'] );

	wp_send_json_success( array(
		'html'   => charity_donations_render_chart_inner( $chart_data ),
		'period' => $range['period'],
		'from'   => $range['from']->format( 'Y-m-d' ),
		'to'     => $range['to']->format( 'Y-m-d' ),
	) );
}
add_action( 'wp_ajax_charity_donations_get_chart', 'charity_donations_ajax_get_chart' );

/* ==================================================================
 * 4. CSV export — respects the current search/status/campaign filter
 *    (via the same GET params the table itself reads), exports every
 *    matching row regardless of pagination.
 * ================================================================== */

/**
 * Neutralize CSV/formula injection: Excel/Google Sheets treat a cell
 * starting with =, +, -, @, tab, or CR as a formula to execute. The donor
 * name/email here ultimately trace back to what a customer typed at
 * checkout, so this needs to run before anything is written to the file.
 */
function charity_donations_csv_safe_cell( $value ) {
	$value = (string) $value;
	if ( '' !== $value && false !== strpos( "=+-@\t\r", $value[0] ) ) {
		return "'" . $value;
	}
	return $value;
}

function charity_donations_csv_safe_row( $row ) {
	return array_map( 'charity_donations_csv_safe_cell', $row );
}

function charity_donations_handle_export() {
	if ( ! isset( $_GET['page'] ) || 'charity-donations' !== $_GET['page']
		|| ! isset( $_GET['charity_action'] ) || 'export_csv' !== $_GET['charity_action'] ) {
		return;
	}
	if ( ! charity_donations_can_manage() ) {
		return;
	}
	check_admin_referer( 'charity_donations_export_csv' );

	$search      = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$status      = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
	$campaign_id = isset( $_GET['campaign'] ) ? absint( $_GET['campaign'] ) : 0;

	$rows = charity_donations_filter_rows( charity_donations_get_all_rows(), $search, $status, $campaign_id );

	nocache_headers();
	header( 'Content-Type: text/csv; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="charity-donations-' . gmdate( 'Y-m-d' ) . '.csv"' );

	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM so Excel doesn't mangle non-ASCII characters.

	fputcsv( $out, array(
		__( 'Order #', 'charity' ), __( 'Order Date', 'charity' ), __( 'Donor', 'charity' ), __( 'Email', 'charity' ),
		__( 'Campaign', 'charity' ), __( 'Amount', 'charity' ), __( 'Payment Method', 'charity' ), __( 'Status', 'charity' ),
	) );

	foreach ( $rows as $row ) {
		fputcsv( $out, charity_donations_csv_safe_row( array(
			$row['order_number'],
			$row['order_date'],
			$row['donor_name'],
			$row['donor_email'],
			$row['campaign_title'],
			wc_format_decimal( $row['amount'], 2 ),
			$row['payment_method'],
			$row['status_label'],
		) ) );
	}

	fclose( $out );
	exit;
}
add_action( 'admin_init', 'charity_donations_handle_export' );

/* ==================================================================
 * 4b. Manual Donation Entry — for cash/bank-transfer/cheque/offline-event
 * gifts that never touched the site's own checkout. Creates a real
 * WooCommerce order (payment_method 'charity_manual', status 'completed'
 * immediately) rather than a separate parallel data structure, so it
 * automatically flows through every existing report/filter/export here,
 * the Donors admin page's per-donor aggregation, and campaign crediting
 * (charity_donation_credit_campaign() in inc/donations.php, hooked to the
 * same order-status-completed transition triggered below) — with zero
 * extra plumbing needed anywhere else.
 * ================================================================== */

function charity_donations_render_add_modal() {
	$campaigns = get_posts( array(
		'post_type'      => 'charity_campaign',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );
	?>
	<div id="charity-donations-add-modal" class="charity-donations-modal" hidden>
		<div class="charity-donations-modal__overlay" data-charity-add-donation-close></div>
		<div class="charity-donations-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="charity-donations-add-modal-title">
			<button type="button" class="charity-donations-modal__close" data-charity-add-donation-close aria-label="<?php esc_attr_e( 'Close', 'charity' ); ?>">&times;</button>
			<h2 id="charity-donations-add-modal-title"><?php esc_html_e( 'Add Donation', 'charity' ); ?></h2>
			<p class="charity-donations-modal__subtitle"><?php esc_html_e( 'For cash, bank transfer, cheque, or any gift that didn\'t go through the site\'s own checkout.', 'charity' ); ?></p>

			<form class="charity-donations-modal__form" data-charity-add-donation-form>
				<div class="charity-donations-modal__row">
					<div class="charity-donations-modal__field">
						<label for="charity-add-donation-name"><?php esc_html_e( 'Donor Name', 'charity' ); ?> <span class="charity-donations-modal__req">*</span></label>
						<input type="text" id="charity-add-donation-name" name="donor_name" required>
					</div>
					<div class="charity-donations-modal__field">
						<label for="charity-add-donation-email"><?php esc_html_e( 'Donor Email', 'charity' ); ?></label>
						<input type="email" id="charity-add-donation-email" name="donor_email" placeholder="<?php esc_attr_e( 'Optional, but needed to match this to an existing donor', 'charity' ); ?>">
					</div>
				</div>

				<div class="charity-donations-modal__row">
					<div class="charity-donations-modal__field">
						<label for="charity-add-donation-amount"><?php esc_html_e( 'Amount', 'charity' ); ?> <span class="charity-donations-modal__req">*</span></label>
						<input type="number" step="0.01" min="0.01" id="charity-add-donation-amount" name="amount" required>
					</div>
					<div class="charity-donations-modal__field">
						<label for="charity-add-donation-date"><?php esc_html_e( 'Date Received', 'charity' ); ?></label>
						<input type="date" id="charity-add-donation-date" name="date" max="<?php echo esc_attr( current_datetime()->format( 'Y-m-d' ) ); ?>">
					</div>
				</div>

				<div class="charity-donations-modal__row">
					<div class="charity-donations-modal__field">
						<label for="charity-add-donation-campaign"><?php esc_html_e( 'Campaign', 'charity' ); ?></label>
						<select id="charity-add-donation-campaign" name="campaign_id">
							<option value=""><?php esc_html_e( 'General Donation', 'charity' ); ?></option>
							<?php foreach ( $campaigns as $campaign ) : ?>
								<option value="<?php echo esc_attr( $campaign->ID ); ?>"><?php echo esc_html( $campaign->post_title ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="charity-donations-modal__field">
						<label for="charity-add-donation-method"><?php esc_html_e( 'Payment Method', 'charity' ); ?></label>
						<select id="charity-add-donation-method" name="payment_method">
							<option value="cash"><?php esc_html_e( 'Cash', 'charity' ); ?></option>
							<option value="bank_transfer"><?php esc_html_e( 'Bank Transfer', 'charity' ); ?></option>
							<option value="cheque"><?php esc_html_e( 'Cheque', 'charity' ); ?></option>
							<option value="other"><?php esc_html_e( 'Other', 'charity' ); ?></option>
						</select>
					</div>
				</div>

				<div class="charity-donations-modal__field">
					<label for="charity-add-donation-note"><?php esc_html_e( 'Note (admin-only)', 'charity' ); ?></label>
					<textarea id="charity-add-donation-note" name="note" rows="2" placeholder="<?php esc_attr_e( 'e.g. Cheque #1234, collected at Sunday market event', 'charity' ); ?>"></textarea>
				</div>

				<p class="charity-donations-modal__error" role="alert" hidden></p>

				<button type="submit" class="button button-primary charity-donations-modal__submit"><?php esc_html_e( 'Add Donation', 'charity' ); ?></button>
			</form>
		</div>
	</div>
	<?php
}

/**
 * The donor's name is submitted as one field (matching the modal's single
 * "Donor Name" input) but WooCommerce billing names are first/last —
 * split the same simple way charity_account_save_name_on_registration()
 * does in inc/my-account.php, for the exact same reason (one field is
 * simpler for whoever's typing this in after a fundraising event).
 */
function charity_donations_split_name( $full_name ) {
	$parts = preg_split( '/\s+/', trim( $full_name ), 2 );
	return array(
		'first' => isset( $parts[0] ) ? $parts[0] : '',
		'last'  => isset( $parts[1] ) ? $parts[1] : '',
	);
}

function charity_donations_ajax_add_manual() {
	if ( ! check_ajax_referer( 'charity_donations_add_manual', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh and try again.', 'charity' ) ), 403 );
	}
	if ( ! charity_donations_can_manage() ) {
		wp_send_json_error( array( 'message' => __( 'You don\'t have permission to do this.', 'charity' ) ), 403 );
	}
	if ( ! class_exists( 'WC_Order_Item_Product' ) || ! function_exists( 'charity_donation_get_product_id' ) ) {
		wp_send_json_error( array( 'message' => __( 'WooCommerce isn\'t active.', 'charity' ) ), 500 );
	}

	$donor_name = isset( $_POST['donor_name'] ) ? sanitize_text_field( wp_unslash( $_POST['donor_name'] ) ) : '';
	$amount     = isset( $_POST['amount'] ) ? (float) $_POST['amount'] : 0;
	if ( '' === $donor_name || $amount <= 0 ) {
		wp_send_json_error( array( 'message' => __( 'A donor name and an amount greater than zero are required.', 'charity' ) ), 400 );
	}

	$donor_email = isset( $_POST['donor_email'] ) ? sanitize_email( wp_unslash( $_POST['donor_email'] ) ) : '';
	$campaign_id = ! empty( $_POST['campaign_id'] ) ? absint( $_POST['campaign_id'] ) : 0;
	if ( $campaign_id && 'charity_campaign' !== get_post_type( $campaign_id ) ) {
		$campaign_id = 0;
	}
	$note = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';

	$method_labels = array(
		'cash'          => __( 'Cash', 'charity' ),
		'bank_transfer' => __( 'Bank Transfer', 'charity' ),
		'cheque'        => __( 'Cheque', 'charity' ),
		'other'         => __( 'Other', 'charity' ),
	);
	$method_key   = isset( $_POST['payment_method'] ) && isset( $method_labels[ $_POST['payment_method'] ] ) ? sanitize_key( wp_unslash( $_POST['payment_method'] ) ) : 'other';
	$method_label = $method_labels[ $method_key ];

	$date_raw = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';
	$date     = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_raw ) ? $date_raw : current_datetime()->format( 'Y-m-d' );

	$product_id = charity_donation_get_product_id();
	$product    = $product_id ? wc_get_product( $product_id ) : null;
	if ( ! $product ) {
		wp_send_json_error( array( 'message' => __( 'The donation product is missing — try reloading the page first.', 'charity' ) ), 500 );
	}

	$order = wc_create_order();
	if ( is_wp_error( $order ) ) {
		wp_send_json_error( array( 'message' => $order->get_error_message() ), 500 );
	}

	$name_parts = charity_donations_split_name( $donor_name );
	$order->set_billing_first_name( $name_parts['first'] );
	$order->set_billing_last_name( $name_parts['last'] );
	if ( $donor_email ) {
		$order->set_billing_email( $donor_email );
	}
	$order->set_created_via( 'charity_manual' );
	$order->set_payment_method( 'charity_manual' );
	$order->set_payment_method_title( $method_label );

	$item = new WC_Order_Item_Product();
	$item->set_product( $product );
	$item->set_quantity( 1 );
	$item->set_subtotal( $amount );
	$item->set_total( $amount );
	$item->add_meta_data( '_charity_donation_amount', $amount, true );
	if ( $campaign_id ) {
		$item->add_meta_data( '_charity_campaign_id', $campaign_id, true );
		$item->add_meta_data( __( 'Campaign', 'charity' ), get_the_title( $campaign_id ) );
	}
	$order->add_item( $item );
	$order->set_date_created( $date . ' 12:00:00' );
	$order->calculate_totals( false );
	$order->save();

	// update_status() (not just set_status()+save()) is what fires the
	// woocommerce_order_status_completed action — the same hook
	// charity_donation_credit_campaign() in inc/donations.php already
	// listens on for real online donations, so a manual entry credits the
	// campaign's raised total/donor count exactly the same way, with no
	// separate code path to keep in sync.
	$order->update_status( 'completed', __( 'Manually entered by admin.', 'charity' ) );
	if ( $note ) {
		$order->add_order_note( $note );
	}

	wp_send_json_success( array( 'message' => __( 'Donation added.', 'charity' ) ) );
}
add_action( 'wp_ajax_charity_donations_add_manual', 'charity_donations_ajax_add_manual' );

/* ==================================================================
 * 5. Render
 * ================================================================== */

/**
 * Everything the table needs, resolved from an arbitrary params array —
 * $_GET for the normal page load, $_POST for the AJAX filter handler, so
 * the two can never compute a different result for the same filters.
 */
function charity_donations_resolve_query( $params ) {
	$all_rows = charity_donations_get_all_rows();

	$search       = isset( $params['s'] ) ? sanitize_text_field( wp_unslash( $params['s'] ) ) : '';
	$status       = isset( $params['status'] ) ? sanitize_key( wp_unslash( $params['status'] ) ) : '';
	$campaign_id  = isset( $params['campaign'] ) ? absint( $params['campaign'] ) : 0;
	$pending_only = ! empty( $params['pending'] );
	$paged        = isset( $params['paged'] ) ? max( 1, absint( $params['paged'] ) ) : 1;
	$per_page     = 20;

	$filtered = charity_donations_filter_rows( $all_rows, $search, $status, $campaign_id );
	if ( $pending_only ) {
		$filtered = array_values( array_filter( $filtered, function ( $row ) {
			return ! in_array( $row['order_status'], array( 'processing', 'completed' ), true );
		} ) );
	}
	$total       = count( $filtered );
	$total_pages = (int) ceil( $total / $per_page );
	$page_rows   = array_slice( $filtered, ( $paged - 1 ) * $per_page, $per_page );

	return compact( 'all_rows', 'page_rows', 'paged', 'per_page', 'total', 'total_pages', 'search', 'status', 'campaign_id', 'pending_only' );
}

/**
 * The table + footer/pagination only — everything inside [data-ajax-
 * filter-results] — shared by the normal page render and the AJAX filter
 * handler below, so they can never drift out of sync with each other.
 */
function charity_donations_render_results( $q ) {
	extract( $q ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- fixed, known key set from charity_donations_resolve_query(), not user input.
	?>
	<?php if ( empty( $page_rows ) ) : ?>
		<div class="charity-donations-empty">
			<span class="dashicons dashicons-money-alt"></span>
			<p><?php echo empty( $all_rows ) ? esc_html__( 'No donations yet.', 'charity' ) : esc_html__( 'No donations match this filter.', 'charity' ); ?></p>
		</div>
	<?php else : ?>
		<table class="widefat striped charity-donations-table">
			<thead>
				<tr>
					<th class="charity-donations-col-campaign"><?php esc_html_e( 'Campaign', 'charity' ); ?></th>
					<th><?php esc_html_e( 'Donor', 'charity' ); ?></th>
					<th><?php esc_html_e( 'Order', 'charity' ); ?></th>
					<th><?php esc_html_e( 'Method', 'charity' ); ?></th>
					<th><?php esc_html_e( 'Amount', 'charity' ); ?></th>
					<th><?php esc_html_e( 'Status', 'charity' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $page_rows as $row ) : ?>
					<tr>
						<td class="charity-donations-col-campaign">
							<div class="charity-donations-campaign-cell">
								<span class="charity-donations-thumb">
									<?php if ( $row['campaign_image'] ) : ?>
										<?php echo wp_kses_post( $row['campaign_image'] ); ?>
									<?php else : ?>
										<span class="charity-donations-thumb__placeholder dashicons dashicons-heart"></span>
									<?php endif; ?>
								</span>
								<span class="charity-donations-campaign-cell__text">
									<?php if ( $row['campaign_edit'] ) : ?>
										<a href="<?php echo esc_url( $row['campaign_edit'] ); ?>"><?php echo esc_html( $row['campaign_title'] ); ?></a>
									<?php else : ?>
										<?php echo esc_html( $row['campaign_title'] ); ?>
									<?php endif; ?>
									<?php if ( $row['campaign_view'] ) : ?>
										<a class="charity-donations-table__sub" href="<?php echo esc_url( $row['campaign_view'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View campaign', 'charity' ); ?></a>
									<?php endif; ?>
								</span>
							</div>
						</td>
						<td>
							<?php if ( $row['user_id'] ) : ?>
								<a href="<?php echo esc_url( get_edit_user_link( $row['user_id'] ) ); ?>"><?php echo esc_html( $row['donor_name'] ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $row['donor_name'] ); ?>
							<?php endif; ?>
							<?php if ( $row['donor_email'] ) : ?>
								<div class="charity-donations-table__sub"><?php echo esc_html( $row['donor_email'] ); ?></div>
							<?php endif; ?>
						</td>
						<td>
							<a href="<?php echo esc_url( $row['order_edit_url'] ); ?>">#<?php echo esc_html( $row['order_number'] ); ?></a>
							<div class="charity-donations-table__sub"><?php echo esc_html( $row['order_date'] ); ?></div>
						</td>
						<td>
							<?php echo esc_html( $row['payment_method'] ); ?>
							<?php if ( ! empty( $row['is_manual'] ) ) : ?>
								<div class="charity-donations-table__sub charity-donations-table__sub--manual"><?php esc_html_e( 'Manual entry', 'charity' ); ?></div>
							<?php endif; ?>
						</td>
						<td class="charity-donations-col-amount"><?php echo wp_kses_post( wc_price( $row['amount'] ) ); ?></td>
						<td>
							<span class="charity-donations-status charity-donations-status--<?php echo esc_attr( $row['order_status'] ); ?>"><?php echo esc_html( $row['status_label'] ); ?></span>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<div class="charity-donations-footer">
			<p class="charity-donations-count">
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
				<div class="charity-donations-pagination">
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
 * AJAX refresh for the search/status/campaign/pending filters — swaps
 * just [data-ajax-filter-results] instead of a full page reload. The
 * filter form/tabs/pagination links all still carry real hrefs too (see
 * the render function below), so this stays progressive enhancement.
 */
function charity_donations_ajax_filter() {
	if ( ! charity_donations_can_manage() ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'charity' ) ), 403 );
	}
	check_ajax_referer( 'charity_donations_filter', 'nonce' );

	$q = charity_donations_resolve_query( wp_unslash( $_POST ) );

	ob_start();
	charity_donations_render_results( $q );
	$html = ob_get_clean();

	wp_send_json_success( array( 'html' => $html ) );
}
add_action( 'wp_ajax_charity_donations_filter', 'charity_donations_ajax_filter' );

function charity_donations_render_admin_page() {
	if ( ! charity_donations_can_manage() ) {
		return;
	}

	$q = charity_donations_resolve_query( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter/display, no state change.
	extract( $q ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- fixed, known key set from charity_donations_resolve_query().

	$campaign_options = charity_donations_get_campaign_options( $all_rows );
	$statuses         = function_exists( 'wc_get_order_statuses' ) ? wc_get_order_statuses() : array();
	$stats            = charity_donations_get_stats( $all_rows );

	$period_raw = isset( $_GET['period'] ) ? sanitize_key( wp_unslash( $_GET['period'] ) ) : '7';
	$from_raw   = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '';
	$to_raw     = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';

	$range      = charity_donations_resolve_chart_range( $period_raw, $from_raw, $to_raw );
	$period     = $range['period']; // '7' | '30' | '90' | '365' | 'custom'
	$chart_data = charity_donations_get_range_totals( $all_rows, $range['from'], $range['to'] );
	$top_campaigns = charity_donations_get_top_campaigns( 4 );

	$export_url = wp_nonce_url(
		add_query_arg( 'charity_action', 'export_csv' ),
		'charity_donations_export_csv'
	);
	?>
	<div class="wrap charity-donations" data-ajax-filter data-ajax-action="charity_donations_filter" data-ajax-nonce="<?php echo esc_attr( wp_create_nonce( 'charity_donations_filter' ) ); ?>">

		<div class="charity-donations-hero">
			<div>
				<h1><?php esc_html_e( 'Donations', 'charity' ); ?></h1>
				<p><?php esc_html_e( 'Every donation in one place — who gave, how much, and which campaign it went to.', 'charity' ); ?></p>
			</div>
			<span class="charity-donations-hero__badge dashicons dashicons-money-alt"></span>
		</div>

		<div class="charity-donations-stats">
			<div class="charity-donations-stat charity-donations-stat--accent">
				<span class="charity-donations-stat__value"><?php echo wp_kses_post( wc_price( $stats['raised'] ) ); ?></span>
				<span class="charity-donations-stat__label"><?php esc_html_e( 'Total Raised', 'charity' ); ?></span>
			</div>
			<div class="charity-donations-stat">
				<span class="charity-donations-stat__value"><?php echo esc_html( number_format_i18n( $stats['donations'] ) ); ?></span>
				<span class="charity-donations-stat__label"><?php esc_html_e( 'Donations', 'charity' ); ?></span>
			</div>
			<div class="charity-donations-stat">
				<span class="charity-donations-stat__value"><?php echo esc_html( number_format_i18n( $stats['donors'] ) ); ?></span>
				<span class="charity-donations-stat__label"><?php esc_html_e( 'Donors', 'charity' ); ?></span>
			</div>
			<div class="charity-donations-stat">
				<span class="charity-donations-stat__value"><?php echo esc_html( number_format_i18n( $stats['campaigns'] ) ); ?></span>
				<span class="charity-donations-stat__label"><?php esc_html_e( 'Campaigns Supported', 'charity' ); ?></span>
			</div>
			<a class="charity-donations-stat charity-donations-stat--link<?php echo $stats['pending'] > 0 ? ' charity-donations-stat--alert' : ''; ?>" data-ajax-link href="<?php echo esc_url( add_query_arg( 'pending', '1', admin_url( 'admin.php?page=charity-donations' ) ) ); ?>">
				<span class="charity-donations-stat__value"><?php echo esc_html( number_format_i18n( $stats['pending'] ) ); ?></span>
				<span class="charity-donations-stat__label"><?php esc_html_e( 'Pending / Other', 'charity' ); ?></span>
			</a>
		</div>

		<div class="charity-donations-panels">
			<div class="charity-donations-panel charity-donations-panel--chart" id="charity-donations-chart-panel">
				<div class="charity-donations-panel__head">
					<h2><?php esc_html_e( 'Donation Analytics', 'charity' ); ?></h2>
					<div class="charity-donations-period-toggle" role="group" aria-label="<?php esc_attr_e( 'Chart period', 'charity' ); ?>">
						<?php foreach ( charity_donations_period_presets() as $days => $label ) : ?>
							<a class="charity-donations-period-toggle__btn<?php echo (string) $days === $period ? ' is-active' : ''; ?>" data-period="<?php echo esc_attr( $days ); ?>" href="<?php echo esc_url( remove_query_arg( array( 'from', 'to' ), add_query_arg( 'period', $days ) ) ); ?>"><?php echo esc_html( $label ); ?></a>
						<?php endforeach; ?>
						<button type="button" class="charity-donations-period-toggle__btn<?php echo 'custom' === $period ? ' is-active' : ''; ?>" data-period-custom-toggle aria-haspopup="true" aria-expanded="<?php echo 'custom' === $period ? 'true' : 'false'; ?>"><?php esc_html_e( 'Custom', 'charity' ); ?> <span class="dashicons dashicons-arrow-down-alt2"></span></button>

						<form method="get" class="charity-donations-custom-range<?php echo 'custom' === $period ? ' is-open' : ''; ?>" data-custom-range-form>
							<div class="charity-donations-custom-range__row">
								<label>
									<?php esc_html_e( 'From', 'charity' ); ?>
									<input type="date" name="from" value="<?php echo esc_attr( $range['from']->format( 'Y-m-d' ) ); ?>" max="<?php echo esc_attr( current_datetime()->format( 'Y-m-d' ) ); ?>" />
								</label>
								<label>
									<?php esc_html_e( 'To', 'charity' ); ?>
									<input type="date" name="to" value="<?php echo esc_attr( $range['to']->format( 'Y-m-d' ) ); ?>" max="<?php echo esc_attr( current_datetime()->format( 'Y-m-d' ) ); ?>" />
								</label>
							</div>
							<input type="hidden" name="page" value="charity-donations" />
							<input type="hidden" name="period" value="custom" />
							<button type="submit" class="button button-primary button-small"><?php esc_html_e( 'Apply', 'charity' ); ?></button>
						</form>
					</div>
				</div>

				<div id="charity-donations-chart-container">
					<?php echo charity_donations_render_chart_inner( $chart_data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self-built SVG/markup, every dynamic value already escaped inside. ?>
				</div>
			</div>

			<div class="charity-donations-panel charity-donations-panel--fundraising">
				<div class="charity-donations-panel__head">
					<h2><?php esc_html_e( 'Your Fundraising', 'charity' ); ?></h2>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=charity-campaigns' ) ); ?>"><?php esc_html_e( 'View all', 'charity' ); ?></a>
				</div>
				<?php if ( empty( $top_campaigns ) ) : ?>
					<p class="charity-donations-table__sub"><?php esc_html_e( 'No published campaigns yet.', 'charity' ); ?></p>
				<?php else : ?>
					<ul class="charity-donations-fundraising-list">
						<?php foreach ( $top_campaigns as $c ) : ?>
							<li class="charity-donations-fundraising-item">
								<span class="charity-donations-thumb">
									<?php if ( $c['image'] ) : ?>
										<?php echo wp_kses_post( $c['image'] ); ?>
									<?php else : ?>
										<span class="charity-donations-thumb__placeholder dashicons dashicons-heart"></span>
									<?php endif; ?>
								</span>
								<div class="charity-donations-fundraising-item__body">
									<a class="charity-donations-fundraising-item__title" href="<?php echo esc_url( $c['edit_url'] ); ?>"><?php echo esc_html( $c['title'] ); ?></a>
									<div class="charity-donations-fundraising-item__bar">
										<div class="charity-donations-fundraising-item__bar-fill" style="width:<?php echo esc_attr( min( 100, $c['percent'] ) ); ?>%"></div>
									</div>
									<div class="charity-donations-fundraising-item__stats">
										<span><?php echo wp_kses_post( wc_price( $c['raised'] ) ); ?> / <?php echo wp_kses_post( wc_price( $c['goal'] ) ); ?></span>
										<span class="charity-donations-fundraising-item__percent"><?php echo esc_html( $c['percent'] ); ?>%</span>
									</div>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>

		<h2 class="charity-donations-section-title"><?php esc_html_e( 'Donation History', 'charity' ); ?></h2>

		<form method="get" class="charity-donations-filters" data-ajax-filter-form>
			<input type="hidden" name="page" value="charity-donations" />
			<?php if ( $pending_only ) : ?>
				<input type="hidden" name="pending" value="1" />
			<?php endif; ?>
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search donor, email, order #, campaign…', 'charity' ); ?>" />
			<select name="status">
				<option value=""><?php esc_html_e( 'All statuses', 'charity' ); ?></option>
				<?php foreach ( $statuses as $key => $label ) : $key = str_replace( 'wc-', '', $key ); ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $status, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="campaign">
				<option value=""><?php esc_html_e( 'All campaigns', 'charity' ); ?></option>
				<?php foreach ( $campaign_options as $id => $label ) : ?>
					<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $campaign_id, $id ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'charity' ); ?></button>
			<?php if ( $search || $status || $campaign_id || $pending_only ) : ?>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=charity-donations' ) ); ?>"><?php esc_html_e( 'Clear', 'charity' ); ?></a>
			<?php endif; ?>
			<a class="button charity-donations-export-btn" href="<?php echo esc_url( $export_url ); ?>">
				<span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Export CSV', 'charity' ); ?>
			</a>
			<button type="button" class="button button-primary" data-charity-add-donation-open>
				<span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Add Donation', 'charity' ); ?>
			</button>
		</form>

		<div data-ajax-filter-results>
			<?php charity_donations_render_results( $q ); ?>
		</div>

	</div>
	<?php
	charity_donations_render_add_modal();
}
