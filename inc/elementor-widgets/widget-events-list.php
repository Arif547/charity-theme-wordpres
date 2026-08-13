<?php
/**
 * Elementor Widget: Events List (a.k.a. "Upcoming Events")
 *
 * Queries charity_event posts — nearest-upcoming first by default
 * (charity_event_upcoming_query_args(), inc/events.php) — and renders each
 * through the same charity_event_card_html() helper the Event Card widget
 * and the archive template use, in either a grid or a stacked list layout.
 * Style controls here target the same classes Event Card does, since both
 * widgets render identical card markup.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

class Charity_Widget_Events_List extends Widget_Base {

	public function get_name()       { return 'charity_events_list'; }
	public function get_title()      { return __( 'Events List', 'charity' ); }
	public function get_icon()       { return 'eicon-posts-grid'; }
	public function get_categories() { return [ 'charity-events' ]; }
	public function get_keywords()   { return [ 'event', 'upcoming', 'calendar', 'list', 'grid', 'charity' ]; }

	public function get_style_depends() { return [ 'charity-events' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT: Query ═══════════════ */
		$this->start_controls_section( 'section_query', [
			'label' => __( 'Query', 'charity' ),
		] );

		$this->add_control( 'layout', [
			'label'   => __( 'Layout', 'charity' ),
			'type'    => Controls_Manager::CHOOSE,
			'options' => [
				'grid' => [ 'title' => __( 'Grid', 'charity' ), 'icon' => 'eicon-gallery-grid' ],
				'list' => [ 'title' => __( 'List', 'charity' ), 'icon' => 'eicon-editor-list-ul' ],
			],
			'default' => 'grid',
			'toggle'  => false,
		] );

		$this->add_control( 'count', [
			'label'       => __( 'Number of Events', 'charity' ),
			'type'        => Controls_Manager::NUMBER,
			'default'     => 6,
			'min'         => -1,
			'max'         => 24,
			'description' => __( '-1 shows all upcoming events.', 'charity' ),
		] );

		$this->add_control( 'only_upcoming', [
			'label'       => __( 'Nearest Upcoming First', 'charity' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'description' => __( 'On: hides past events and sorts soonest-first. Off: sorts newest-published first, including past events.', 'charity' ),
		] );

		$categories = get_terms( [ 'taxonomy' => 'charity_event_cat', 'hide_empty' => false ] );
		$cat_options = [];
		if ( ! is_wp_error( $categories ) ) {
			foreach ( $categories as $term ) {
				$cat_options[ $term->slug ] = $term->name;
			}
		}
		if ( ! empty( $cat_options ) ) {
			$this->add_control( 'category', [
				'label'       => __( 'Filter By Category', 'charity' ),
				'type'        => Controls_Manager::SELECT2,
				'options'     => $cat_options,
				'multiple'    => true,
				'label_block' => true,
			] );
		}

		$this->end_controls_section();

		/* ═══════════════ STYLE: Layout ═══════════════ */
		$this->start_controls_section( 'section_layout_style', [
			'label' => __( 'Layout', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'columns', [
			'label'     => __( 'Columns', 'charity' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => '3',
			'options'   => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4' ],
			'condition' => [ 'layout' => 'grid' ],
			'selectors' => [ '{{WRAPPER}} .charity-event-grid' => 'grid-template-columns: repeat({{VALUE}}, 1fr);' ],
		] );

		$this->add_responsive_control( 'gap', [
			'label'      => __( 'Gap', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => [ 'size' => 28, 'unit' => 'px' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-event-grid' => 'gap: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-event-list' => 'gap: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Card ═══════════════ */
		$this->start_controls_section( 'section_card_style', [
			'label' => __( 'Card', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'card_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-event-card' => 'background: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'card_border',
			'selector' => '{{WRAPPER}} .charity-event-card',
		] );

		$this->add_control( 'card_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 14, 'unit' => 'px' ],
			'selectors' => [ '{{WRAPPER}} .charity-event-card' => 'border-radius: {{SIZE}}{{UNIT}}; overflow: hidden;' ],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'card_shadow',
			'selector' => '{{WRAPPER}} .charity-event-card',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Date Badge ═══════════════ */
		$this->start_controls_section( 'section_badge_style', [
			'label' => __( 'Date Badge', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'badge_show', [
			'label'     => __( 'Show', 'charity' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'selectors_dictionary' => [ 'yes' => 'flex', 'no' => 'none' ],
			'selectors' => [ '{{WRAPPER}} .charity-event-card__date-badge' => 'display: {{VALUE}};' ],
		] );

		$this->add_control( 'badge_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-event-card__date-badge' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'badge_day_color', [
			'label'     => __( 'Day Number Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d1d1f',
			'selectors' => [ '{{WRAPPER}} .charity-event-card__date-day' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'badge_month_color', [
			'label'     => __( 'Month Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#e8722c',
			'selectors' => [ '{{WRAPPER}} .charity-event-card__date-month' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Title ═══════════════ */
		$this->start_controls_section( 'section_title_style', [
			'label' => __( 'Title', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'title_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d1d1f',
			'selectors' => [ '{{WRAPPER}} .charity-event-card__title a' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'title_color_hover', [
			'label'     => __( 'Hover Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-event-card__title a:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'title_typography',
			'selector' => '{{WRAPPER}} .charity-event-card__title',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Meta ═══════════════ */
		$this->start_controls_section( 'section_meta_style', [
			'label' => __( 'Meta (Date / Time / Location)', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'meta_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#6e6e73',
			'selectors' => [ '{{WRAPPER}} .charity-event-card__meta-item' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'meta_icon_color', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#2a6b56',
			'selectors' => [ '{{WRAPPER}} .charity-event-card__meta-icon' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'meta_typography',
			'selector' => '{{WRAPPER}} .charity-event-card__meta-item',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Register Button ═══════════════ */
		$this->start_controls_section( 'section_button_style', [
			'label' => __( 'Register Button', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab( 'button_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'button_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => get_theme_mod( 'charity_donate_bg', '#e8722c' ),
			'selectors' => [ '{{WRAPPER}} .charity-event-card__cta' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'button_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => get_theme_mod( 'charity_donate_color', '#ffffff' ),
			'selectors' => [ '{{WRAPPER}} .charity-event-card__cta' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'button_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'button_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-event-card__cta:hover' => 'background: {{VALUE}}; filter:none;' ],
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control( 'button_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 999, 'unit' => 'px' ],
			'selectors' => [ '{{WRAPPER}} .charity-event-card__cta' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$args = [
			'post_type'      => 'charity_event',
			'posts_per_page' => (int) $s['count'],
		];

		if ( 'yes' === $s['only_upcoming'] ) {
			$args = charity_event_upcoming_query_args( $args );
		} else {
			$args['orderby'] = 'date';
			$args['order']   = 'DESC';
		}

		if ( ! empty( $s['category'] ) ) {
			$args['tax_query'] = [ [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- editor-configured, low-traffic widget query.
				'taxonomy' => 'charity_event_cat',
				'field'    => 'slug',
				'terms'    => (array) $s['category'],
			] ];
		}

		$query = new WP_Query( $args );

		if ( ! $query->have_posts() ) {
			if ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'No events found. Add one under Events → Add New.', 'charity' ) . '</p>';
			}
			return;
		}

		$wrap_class = 'grid' === $s['layout'] ? 'charity-event-grid' : 'charity-event-list';
		?>
		<div class="<?php echo esc_attr( $wrap_class ); ?>">
			<?php
			while ( $query->have_posts() ) :
				$query->the_post();
				echo charity_event_card_html( get_the_ID() ); // phpcs:ignore WordPress.Security.EscapeOutput -- already escaped field-by-field inside charity_event_card_html().
			endwhile;
			wp_reset_postdata();
			?>
		</div>
		<?php
	}
}
