<?php
/**
 * Elementor Widget: Event Calendar
 *
 * A month grid with events plotted on their date. Month navigation
 * (Prev/Next) is a normal link with ?charity_cal_m=&charity_cal_y= query
 * args — a full page reload, since a different month needs a different
 * WP_Query — but clicking a date to see that day's events is instant,
 * client-side (assets/js/event-calendar.js): every event in the displayed
 * month is embedded once as a small JSON data island, and the click
 * handler just looks up that day's entry, no request needed.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

class Charity_Widget_Event_Calendar extends Widget_Base {

	public function get_name()       { return 'charity_event_calendar'; }
	public function get_title()      { return __( 'Event Calendar', 'charity' ); }
	public function get_icon()       { return 'eicon-calendar'; }
	public function get_categories() { return [ 'charity-events' ]; }
	public function get_keywords()   { return [ 'event', 'calendar', 'month', 'schedule', 'charity' ]; }

	public function get_style_depends()  { return [ 'charity-event-calendar' ]; }
	public function get_script_depends() { return [ 'charity-event-calendar' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT ═══════════════ */
		$this->start_controls_section( 'section_content', [
			'label' => __( 'Content', 'charity' ),
		] );

		$this->add_control( 'week_start', [
			'label'   => __( 'Week Starts On', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'sunday',
			'options' => [
				'sunday' => __( 'Sunday', 'charity' ),
				'monday' => __( 'Monday', 'charity' ),
			],
		] );

		$this->add_control( 'empty_text', [
			'label'   => __( '"No Events" Text', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'No events on this day.', 'charity' ),
		] );

		$this->add_control( 'hint_text', [
			'label'   => __( 'Before Any Date Is Clicked', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Click a date to see events.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Header ═══════════════ */
		$this->start_controls_section( 'section_header_style', [
			'label' => __( 'Header', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'header_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#0f3327',
			'selectors' => [ '{{WRAPPER}} .charity-cal__header' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'header_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-cal__header' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'header_typography',
			'selector' => '{{WRAPPER}} .charity-cal__month-label',
		] );

		$this->add_control( 'nav_color', [
			'label'     => __( 'Nav Arrow Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-cal__nav' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Grid ═══════════════ */
		$this->start_controls_section( 'section_grid_style', [
			'label' => __( 'Grid', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'weekday_bg', [
			'label'     => __( 'Weekday Row Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#f5f4f0',
			'selectors' => [ '{{WRAPPER}} .charity-cal__weekday' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'weekday_color', [
			'label'     => __( 'Weekday Row Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#6e6e73',
			'selectors' => [ '{{WRAPPER}} .charity-cal__weekday' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'day_color', [
			'label'     => __( 'Day Number Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d1d1f',
			'selectors' => [ '{{WRAPPER}} .charity-cal__day' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'day_border', [
			'label'     => __( 'Cell Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#e5e7eb',
			'selectors' => [ '{{WRAPPER}} .charity-cal__day' => 'border-color: {{VALUE}};' ],
		] );

		$this->add_control( 'dot_color', [
			'label'     => __( 'Has-Event Dot Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#e8722c',
			'selectors' => [ '{{WRAPPER}} .charity-cal__day-dot' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'today_bg', [
			'label'     => __( 'Today — Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#e4efe9',
			'selectors' => [ '{{WRAPPER}} .charity-cal__day.is-today' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'selected_bg', [
			'label'     => __( 'Selected — Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#2a6b56',
			'selectors' => [ '{{WRAPPER}} .charity-cal__day.is-selected' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'selected_color', [
			'label'     => __( 'Selected — Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [
				'{{WRAPPER}} .charity-cal__day.is-selected' => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-cal__day.is-selected .charity-cal__day-dot' => 'background: {{VALUE}};',
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Day Detail Panel ═══════════════ */
		$this->start_controls_section( 'section_detail_style', [
			'label' => __( 'Day Detail Panel', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'detail_heading_color', [
			'label'     => __( 'Heading Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d1d1f',
			'selectors' => [ '{{WRAPPER}} .charity-cal-detail__heading' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'detail_item_bg', [
			'label'     => __( 'Event Item Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#f5f4f0',
			'selectors' => [ '{{WRAPPER}} .charity-cal-detail__item' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'detail_title_color', [
			'label'     => __( 'Event Title Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d1d1f',
			'selectors' => [ '{{WRAPPER}} .charity-cal-detail__item-title' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'detail_time_color', [
			'label'     => __( 'Event Time Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#6e6e73',
			'selectors' => [ '{{WRAPPER}} .charity-cal-detail__item-time' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'detail_empty_color', [
			'label'     => __( 'Empty / Hint Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#8b8578',
			'selectors' => [ '{{WRAPPER}} .charity-cal-detail__empty' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	private function build_month_data( $month, $year, $week_start ) {
		$days_in_month = (int) date( 't', mktime( 0, 0, 0, $month, 1, $year ) );
		$first_weekday = (int) date( 'w', mktime( 0, 0, 0, $month, 1, $year ) ); // 0=Sun..6=Sat
		$offset        = 'monday' === $week_start ? ( $first_weekday + 6 ) % 7 : $first_weekday;

		$cells = array_fill( 0, $offset, null );
		for ( $d = 1; $d <= $days_in_month; $d++ ) {
			$cells[] = $d;
		}
		while ( count( $cells ) % 7 !== 0 ) {
			$cells[] = null;
		}

		return array(
			'cells'         => $cells,
			'days_in_month' => $days_in_month,
		);
	}

	private function weekday_labels( $week_start ) {
		$labels = array(
			__( 'Sun', 'charity' ), __( 'Mon', 'charity' ), __( 'Tue', 'charity' ), __( 'Wed', 'charity' ),
			__( 'Thu', 'charity' ), __( 'Fri', 'charity' ), __( 'Sat', 'charity' ),
		);
		if ( 'monday' === $week_start ) {
			$labels[] = array_shift( $labels );
		}
		return $labels;
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$today_y = (int) current_time( 'Y' );
		$today_m = (int) current_time( 'n' );
		$today_d = (int) current_time( 'j' );

		$month = isset( $_GET['charity_cal_m'] ) ? (int) $_GET['charity_cal_m'] : $today_m; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display navigation, no state changed.
		$year  = isset( $_GET['charity_cal_y'] ) ? (int) $_GET['charity_cal_y'] : $today_y; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display navigation, no state changed.
		$month = max( 1, min( 12, $month ) );
		$year  = max( 1970, min( 2100, $year ) );

		$prev_m = 1 === $month ? 12 : $month - 1;
		$prev_y = 1 === $month ? $year - 1 : $year;
		$next_m = 12 === $month ? 1 : $month + 1;
		$next_y = 12 === $month ? $year + 1 : $year;

		$prev_url = add_query_arg( array( 'charity_cal_m' => $prev_m, 'charity_cal_y' => $prev_y ) ) . '#' . $this->get_id();
		$next_url = add_query_arg( array( 'charity_cal_m' => $next_m, 'charity_cal_y' => $next_y ) ) . '#' . $this->get_id();

		$month_data = $this->build_month_data( $month, $year, $s['week_start'] );

		// Events in this month, keyed by day-of-month.
		$month_start = sprintf( '%04d-%02d-01', $year, $month );
		$month_end   = sprintf( '%04d-%02d-%02d', $year, $month, $month_data['days_in_month'] );

		$events_by_day = array();
		$query = new WP_Query( array(
			'post_type'      => 'charity_event',
			'posts_per_page' => -1,
			'meta_key'       => '_charity_event_date', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- editor-configured widget query.
			'orderby'        => 'meta_value',
			'order'          => 'ASC',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- same as above.
				array(
					'key'     => '_charity_event_date',
					'value'   => array( $month_start, $month_end ),
					'compare' => 'BETWEEN',
					'type'    => 'DATE',
				),
			),
		) );

		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$event_id = get_the_ID();
				$date     = charity_event_get_date( $event_id );
				$day_num  = (int) date( 'j', strtotime( $date ) );
				if ( ! isset( $events_by_day[ $day_num ] ) ) {
					$events_by_day[ $day_num ] = array();
				}
				$events_by_day[ $day_num ][] = array(
					'title' => get_the_title( $event_id ),
					'url'   => get_permalink( $event_id ),
					'time'  => charity_event_get_time( $event_id ),
				);
			}
			wp_reset_postdata();
		}

		$weekday_labels = $this->weekday_labels( $s['week_start'] );
		$is_current_month = ( $month === $today_m && $year === $today_y );
		?>
		<div class="charity-cal" id="<?php echo esc_attr( $this->get_id() ); ?>"
			data-empty-text="<?php echo esc_attr( $s['empty_text'] ); ?>"
			data-hint-text="<?php echo esc_attr( $s['hint_text'] ); ?>">

			<div class="charity-cal__header">
				<a class="charity-cal__nav charity-cal__nav--prev" href="<?php echo esc_url( $prev_url ); ?>" aria-label="<?php esc_attr_e( 'Previous month', 'charity' ); ?>">‹</a>
				<span class="charity-cal__month-label"><?php echo esc_html( date_i18n( 'F Y', mktime( 0, 0, 0, $month, 1, $year ) ) ); ?></span>
				<a class="charity-cal__nav charity-cal__nav--next" href="<?php echo esc_url( $next_url ); ?>" aria-label="<?php esc_attr_e( 'Next month', 'charity' ); ?>">›</a>
			</div>

			<div class="charity-cal__weekdays">
				<?php foreach ( $weekday_labels as $label ) : ?>
					<span class="charity-cal__weekday"><?php echo esc_html( $label ); ?></span>
				<?php endforeach; ?>
			</div>

			<div class="charity-cal__grid">
				<?php foreach ( $month_data['cells'] as $day ) : ?>
					<?php if ( null === $day ) : ?>
						<span class="charity-cal__day charity-cal__day--empty" aria-hidden="true"></span>
					<?php else : ?>
						<?php
						$has_events = ! empty( $events_by_day[ $day ] );
						$is_today   = $is_current_month && $day === $today_d;
						$classes    = array( 'charity-cal__day' );
						if ( $has_events ) $classes[] = 'has-events';
						if ( $is_today ) $classes[] = 'is-today';
						?>
						<button type="button" class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" data-day="<?php echo esc_attr( $day ); ?>">
							<span class="charity-cal__day-num"><?php echo esc_html( $day ); ?></span>
							<?php if ( $has_events ) : ?>
								<span class="charity-cal__day-dot" aria-hidden="true"></span>
							<?php endif; ?>
						</button>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>

			<div class="charity-cal-detail">
				<p class="charity-cal-detail__empty"><?php echo esc_html( $s['hint_text'] ); ?></p>
			</div>

			<script type="application/json" class="charity-cal__data"><?php echo wp_json_encode( $events_by_day ); ?></script>
		</div>
		<?php
	}
}
