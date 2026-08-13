<?php
/**
 * Elementor Widget: Campaign Grid
 *
 * Queries charity_campaign posts and renders each through the same
 * charity_campaign_card_html() helper the Campaign Card widget and the
 * archive template use, in either a grid or stacked list layout — query
 * depth (offset, exclude, Prev/Next pagination) matches the Blog widget's
 * Query section.
 *
 * Pagination uses its own ?campaign_page= query arg rather than WP's
 * 'paged', so it can't collide with the main query's own pagination if
 * this widget sits on an archive/search page — same reasoning as the
 * Event Calendar's ?charity_cal_m=/?charity_cal_y= month navigation.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

class Charity_Widget_Campaign_Grid extends Widget_Base {

	public function get_name()       { return 'charity_campaign_grid'; }
	public function get_title()      { return __( 'Campaign Grid', 'charity' ); }
	public function get_icon()       { return 'eicon-posts-grid'; }
	public function get_categories() { return [ 'charity-fundraising' ]; }
	public function get_keywords()   { return [ 'campaign', 'cause', 'grid', 'fundraising', 'list', 'charity' ]; }

	public function get_style_depends()  { return [ 'charity-campaigns', 'charity-donate-modal' ]; }
	public function get_script_depends() { return [ 'charity-donate-modal' ]; }

	private function campaign_exclude_options() {
		$options = [];
		$posts   = get_posts( [
			'post_type'      => 'charity_campaign',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		] );
		foreach ( $posts as $post ) {
			$options[ $post->ID ] = $post->post_title;
		}
		return $options;
	}

	protected function register_controls() {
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
			'label'   => __( 'Number of Campaigns', 'charity' ),
			'type'    => Controls_Manager::NUMBER,
			'default' => 6,
			'min'     => -1,
			'max'     => 24,
			'description' => __( '-1 shows all campaigns. Acts as "per page" when Pagination is on — -1 falls back to 6 in that case.', 'charity' ),
		] );

		$this->add_control( 'offset', [
			'label'       => __( 'Offset', 'charity' ),
			'type'        => Controls_Manager::NUMBER,
			'default'     => 0,
			'min'         => 0,
			'description' => __( 'Skip this many campaigns before showing the rest — applied before Pagination.', 'charity' ),
		] );

		$this->add_control( 'order_by', [
			'label'   => __( 'Order By', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'date',
			'options' => [
				'date'  => __( 'Date', 'charity' ),
				'title' => __( 'Title', 'charity' ),
				'menu_order' => __( 'Menu Order', 'charity' ),
			],
		] );

		$this->add_control( 'order', [
			'label'   => __( 'Order', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'DESC',
			'options' => [
				'DESC' => __( 'Descending', 'charity' ),
				'ASC'  => __( 'Ascending', 'charity' ),
			],
		] );

		$categories = get_terms( [ 'taxonomy' => 'charity_campaign_cat', 'hide_empty' => false ] );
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

		$locations      = get_terms( [ 'taxonomy' => 'charity_campaign_location', 'hide_empty' => false ] );
		$location_options = [];
		if ( ! is_wp_error( $locations ) ) {
			foreach ( $locations as $term ) {
				$location_options[ $term->slug ] = $term->name;
			}
		}
		if ( ! empty( $location_options ) ) {
			$this->add_control( 'location', [
				'label'       => __( 'Filter By Location', 'charity' ),
				'type'        => Controls_Manager::SELECT2,
				'options'     => $location_options,
				'multiple'    => true,
				'label_block' => true,
			] );
		}

		$this->add_control( 'featured_only', [
			'label'   => __( 'Featured Only', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => '',
		] );

		$this->add_control( 'exclude', [
			'label'       => __( 'Exclude Campaigns', 'charity' ),
			'type'        => Controls_Manager::SELECT2,
			'options'     => $this->campaign_exclude_options(),
			'multiple'    => true,
			'label_block' => true,
		] );

		$this->add_control( 'pagination', [
			'label'     => __( 'Pagination', 'charity' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => '',
			'separator' => 'before',
		] );

		$this->add_control( 'pag_prev_text', [
			'label'     => __( 'Previous Text', 'charity' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( '← Previous', 'charity' ),
			'condition' => [ 'pagination' => 'yes' ],
		] );

		$this->add_control( 'pag_next_text', [
			'label'     => __( 'Next Text', 'charity' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'Next →', 'charity' ),
			'condition' => [ 'pagination' => 'yes' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Donate Button ═══════════════ */
		$this->start_controls_section( 'section_button_content', [
			'label' => __( 'Donate Button', 'charity' ),
		] );

		$this->add_control( 'button_icon', [
			'label'        => __( 'Icon', 'charity' ),
			'type'         => Controls_Manager::ICONS,
			'default'      => [],
			'skin'         => 'inline',
			'label_block'  => false,
			'description'  => __( 'From Elementor\'s icon library, or upload your own SVG — same as the Donate Button widget.', 'charity' ),
		] );

		$this->add_control( 'button_icon_position', [
			'label'     => __( 'Icon Position', 'charity' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'before' => [ 'title' => __( 'Before Text', 'charity' ), 'icon' => 'eicon-h-align-left' ],
				'after'  => [ 'title' => __( 'After Text', 'charity' ), 'icon' => 'eicon-h-align-right' ],
			],
			'default'   => 'before',
			'toggle'    => false,
			'condition' => [ 'button_icon[value]!' => '' ],
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_layout_style', [
			'label' => __( 'Layout', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'columns', [
			'label'   => __( 'Columns', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'default' => '3',
			'tablet_default' => '2',
			'mobile_default' => '1',
			'options' => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4' ],
			'condition' => [ 'layout' => 'grid' ],
			'selectors' => [
				'{{WRAPPER}} .charity-campaign-grid' => 'grid-template-columns: repeat({{VALUE}}, 1fr);',
			],
		] );

		$this->add_responsive_control( 'gap', [
			'label'      => __( 'Gap', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => [ 'size' => 28, 'unit' => 'px' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-campaign-grid' => 'gap: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-campaign-list' => 'gap: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Pagination ═══════════════ */
		$this->start_controls_section( 'section_pagination_style', [
			'label'     => __( 'Pagination', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'pagination' => 'yes' ],
		] );

		$this->add_control( 'pag_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#2a6b56',
			'selectors' => [ '{{WRAPPER}} .charity-campaign-pagination a' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'pag_color_disabled', [
			'label'     => __( 'Disabled Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#cdc9bd',
			'selectors' => [ '{{WRAPPER}} .charity-campaign-pagination span' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'pag_typography',
			'selector' => '{{WRAPPER}} .charity-campaign-pagination',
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
			'selectors' => [ '{{WRAPPER}} .charity-campaign-card' => 'background: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'card_border',
			'selector' => '{{WRAPPER}} .charity-campaign-card',
		] );

		$this->add_control( 'card_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 14, 'unit' => 'px' ],
			'selectors' => [ '{{WRAPPER}} .charity-campaign-card' => 'border-radius: {{SIZE}}{{UNIT}}; overflow: hidden;' ],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'card_shadow',
			'selector' => '{{WRAPPER}} .charity-campaign-card',
		] );

		$this->add_responsive_control( 'body_padding', [
			'label'      => __( 'Body Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%', 'custom' ],
			'default'    => [ 'top' => '18', 'right' => '20', 'bottom' => '22', 'left' => '20', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-campaign-card__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Image ═══════════════ */
		$this->start_controls_section( 'section_image_style', [
			'label' => __( 'Image', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'image_ratio', [
			'label'   => __( 'Aspect Ratio', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'default' => '16/10',
			'options' => [
				'16/10' => '16:10',
				'16/9'  => '16:9',
				'4/3'   => '4:3',
				'1/1'   => '1:1 (Square)',
				'3/4'   => '3:4 (Portrait)',
				'auto'  => __( 'Auto (natural size)', 'charity' ),
			],
			'selectors' => [ '{{WRAPPER}} .charity-campaign-card__media' => 'aspect-ratio: {{VALUE}};' ],
		] );

		$this->add_control( 'image_fit', [
			'label'     => __( 'Object Fit', 'charity' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'cover',
			'options'   => [
				'cover'   => __( 'Cover', 'charity' ),
				'contain' => __( 'Contain', 'charity' ),
				'fill'    => __( 'Fill', 'charity' ),
			],
			'condition' => [ 'image_ratio!' => 'auto' ],
			'selectors' => [ '{{WRAPPER}} .charity-campaign-card__img' => 'object-fit: {{VALUE}};' ],
		] );

		$this->add_control( 'image_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 0, 'unit' => 'px' ],
			'description' => __( 'Only visible when the Card\'s own Border Radius (Card tab) doesn\'t already clip it.', 'charity' ),
			'selectors' => [ '{{WRAPPER}} .charity-campaign-card__media' => 'border-radius: {{SIZE}}{{UNIT}};' ],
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
			'selectors' => [ '{{WRAPPER}} .charity-campaign-card__title a' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'title_color_hover', [
			'label'     => __( 'Hover Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-campaign-card__title a:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'title_typography',
			'selector' => '{{WRAPPER}} .charity-campaign-card__title',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Excerpt ═══════════════ */
		$this->start_controls_section( 'section_excerpt_style', [
			'label' => __( 'Excerpt', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'excerpt_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#6e6e73',
			'selectors' => [ '{{WRAPPER}} .charity-campaign-card__excerpt' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'excerpt_typography',
			'selector' => '{{WRAPPER}} .charity-campaign-card__excerpt',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Progress Bar ═══════════════ */
		$this->start_controls_section( 'section_progress_style', [
			'label' => __( 'Progress Bar', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'bar_height', [
			'label'      => __( 'Height', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 4, 'max' => 30 ] ],
			'default'    => [ 'size' => 8, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-campaign-card__bar' => 'height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'bar_radius', [
			'label'     => __( 'Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 999, 'unit' => 'px' ],
			'selectors' => [
				'{{WRAPPER}} .charity-campaign-card__bar, {{WRAPPER}} .charity-campaign-card__bar-fill' => 'border-radius: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_control( 'track_color', [
			'label'     => __( 'Track Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#eceae4',
			'selectors' => [ '{{WRAPPER}} .charity-campaign-card__bar' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'fill_color', [
			'label'     => __( 'Fill Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#2a6b56',
			'selectors' => [
				'{{WRAPPER}} .charity-campaign-card__bar-fill' => 'background: {{VALUE}};',
				'{{WRAPPER}} .charity-campaign-card__percent'  => 'color: {{VALUE}};',
			],
		] );

		$this->add_control( 'stats_color', [
			'label'     => __( 'Stats Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d1d1f',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-campaign-card__raised' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'stats_typography',
			'selector' => '{{WRAPPER}} .charity-campaign-card__stats',
		] );

		$this->add_control( 'meta_color', [
			'label'     => __( 'Goal / Donors Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#8b8578',
			'selectors' => [
				'{{WRAPPER}} .charity-campaign-card__goal'   => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-campaign-card__donors' => 'color: {{VALUE}};',
			],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'meta_typography',
			'selector' => '{{WRAPPER}} .charity-campaign-card__goal, {{WRAPPER}} .charity-campaign-card__donors',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Donate Button ═══════════════ */
		$this->start_controls_section( 'section_button_style', [
			'label' => __( 'Donate Button', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab( 'button_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'button_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => get_theme_mod( 'charity_donate_bg', '#e8722c' ),
			'selectors' => [ '{{WRAPPER}} .charity-campaign-card__cta' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'button_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => get_theme_mod( 'charity_donate_color', '#ffffff' ),
			'selectors' => [ '{{WRAPPER}} .charity-campaign-card__cta' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'button_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'button_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-campaign-card__cta:hover' => 'background: {{VALUE}}; filter:none;' ],
		] );

		$this->add_control( 'button_color_hover', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-campaign-card__cta:hover' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'button_typography',
			'selector' => '{{WRAPPER}} .charity-campaign-card__cta',
		] );

		$this->add_responsive_control( 'button_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%', 'custom' ],
			'default'    => [ 'top' => '11', 'right' => '20', 'bottom' => '11', 'left' => '20', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-campaign-card__cta' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_control( 'button_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 999, 'unit' => 'px' ],
			'selectors' => [ '{{WRAPPER}} .charity-campaign-card__cta' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'button_icon_gap', [
			'label'      => __( 'Icon Gap', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => [ 'size' => 8, 'unit' => 'px' ],
			'condition'  => [ 'button_icon[value]!' => '' ],
			'selectors'  => [ '{{WRAPPER}} .charity-campaign-card__cta' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$pagination_on  = 'yes' === $s['pagination'];
		$per_page       = (int) $s['count'];
		$user_offset    = max( 0, (int) $s['offset'] );
		$current_page   = isset( $_GET['campaign_page'] ) ? max( 1, (int) $_GET['campaign_page'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only pagination, no state changed.

		if ( $pagination_on && $per_page < 1 ) {
			$per_page = 6; // -1 ("all") isn't a valid page size once pagination is on.
		}

		$args = [
			'post_type' => 'charity_campaign',
			'orderby'   => $s['order_by'],
			'order'     => $s['order'],
		];

		if ( $pagination_on ) {
			$args['posts_per_page'] = $per_page;
			$args['offset']         = $user_offset + $per_page * ( $current_page - 1 );
		} else {
			$args['posts_per_page'] = $per_page;
			$args['offset']         = $user_offset;
		}

		$tax_query = []; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- editor-configured, low-traffic widget query.
		if ( ! empty( $s['category'] ) ) {
			$tax_query[] = [
				'taxonomy' => 'charity_campaign_cat',
				'field'    => 'slug',
				'terms'    => (array) $s['category'],
			];
		}
		if ( ! empty( $s['location'] ) ) {
			$tax_query[] = [
				'taxonomy' => 'charity_campaign_location',
				'field'    => 'slug',
				'terms'    => (array) $s['location'],
			];
		}
		if ( $tax_query ) {
			if ( count( $tax_query ) > 1 ) {
				$tax_query['relation'] = 'AND';
			}
			$args['tax_query'] = $tax_query;
		}

		if ( 'yes' === $s['featured_only'] ) {
			$args['meta_query'] = [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- editor-configured, low-traffic widget query.
				[ 'key' => '_charity_campaign_featured', 'value' => 1 ],
			];
		}

		if ( ! empty( $s['exclude'] ) ) {
			$args['post__not_in'] = array_map( 'intval', (array) $s['exclude'] );
		}

		$query = new WP_Query( $args );

		if ( ! $query->have_posts() ) {
			if ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'No campaigns found. Add one under Campaigns → Add New.', 'charity' ) . '</p>';
			}
			return;
		}

		$card_args = [
			'icon_html'     => function_exists( 'charity_render_icon_inline' ) ? charity_render_icon_inline( $s['button_icon'] ) : '',
			'icon_position' => $s['button_icon_position'] ?? 'before',
		];

		$wrap_class = 'grid' === $s['layout'] ? 'charity-campaign-grid' : 'charity-campaign-list';
		?>
		<div class="<?php echo esc_attr( $wrap_class ); ?>">
			<?php
			while ( $query->have_posts() ) :
				$query->the_post();
				echo charity_campaign_card_html( get_the_ID(), $card_args ); // phpcs:ignore WordPress.Security.EscapeOutput -- already escaped field-by-field inside charity_campaign_card_html().
			endwhile;
			wp_reset_postdata();
			?>
		</div>
		<?php
		if ( $pagination_on ) {
			// Total available AFTER the user's own Offset — found_posts is
			// unaffected by the offset/limit WordPress applies (it's computed
			// from the WHERE clause alone), so the offset has to be subtracted
			// here to get an accurate remaining count for the last page.
			$remaining  = max( 0, $query->found_posts - $user_offset );
			$total_pages = $per_page > 0 ? (int) ceil( $remaining / $per_page ) : 1;
			$has_prev   = $current_page > 1;
			$has_next   = $current_page < $total_pages;

			if ( $total_pages > 1 ) :
				?>
				<div class="charity-campaign-pagination">
					<?php if ( $has_prev ) : ?>
						<a href="<?php echo esc_url( add_query_arg( 'campaign_page', $current_page - 1 ) ); ?>#<?php echo esc_attr( $this->get_id() ); ?>"><?php echo esc_html( $s['pag_prev_text'] ); ?></a>
					<?php else : ?>
						<span><?php echo esc_html( $s['pag_prev_text'] ); ?></span>
					<?php endif; ?>

					<?php if ( $has_next ) : ?>
						<a href="<?php echo esc_url( add_query_arg( 'campaign_page', $current_page + 1 ) ); ?>#<?php echo esc_attr( $this->get_id() ); ?>"><?php echo esc_html( $s['pag_next_text'] ); ?></a>
					<?php else : ?>
						<span><?php echo esc_html( $s['pag_next_text'] ); ?></span>
					<?php endif; ?>
				</div>
				<?php
			endif;
		}
	}
}
