<?php
/**
 * Elementor Widget: Term List (Category / Tag)
 *
 * Lists ALL terms actually in use across the site for a chosen taxonomy —
 * Blog Category or Tags — each linking to its archive. Unlike "Post Terms
 * (Dynamic)" (which shows the CURRENT post's own terms), this widget is
 * not tied to any post — it's a browse-by-category list, e.g. for a blog
 * sidebar or the top of the blog index.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;

class Charity_Widget_Term_List extends Widget_Base {

	public function get_name()       { return 'charity_term_list'; }
	public function get_title()      { return __( 'Term List (Category / Tag)', 'charity' ); }
	public function get_icon()       { return 'eicon-bullet-list'; }
	public function get_categories() { return [ 'charity-content' ]; }
	public function get_keywords()   { return [ 'category', 'tag', 'taxonomy', 'terms', 'list', 'cloud', 'browse', 'charity' ]; }

	public function get_style_depends() { return [ 'charity-term-list' ]; }

	private function taxonomy_options() {
		$candidates = [
			'category' => __( 'Blog Category', 'charity' ),
			'post_tag' => __( 'Tags', 'charity' ),
		];
		$options = [];
		foreach ( $candidates as $tax => $label ) {
			if ( taxonomy_exists( $tax ) ) {
				$options[ $tax ] = $label;
			}
		}
		return $options ?: [ 'category' => __( 'Blog Category', 'charity' ) ];
	}

	protected function register_controls() {

		/* ═══════════════ CONTENT ═══════════════ */
		$this->start_controls_section( 'section_content', [
			'label' => __( 'Terms', 'charity' ),
		] );

		$this->add_control( 'taxonomy', [
			'label'   => __( 'Show', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => $this->taxonomy_options(),
			'default' => 'category',
		] );

		$this->add_control( 'hide_empty', [
			'label'        => __( 'Only Show Used Terms', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'description'  => __( 'Hides any category/tag with zero posts.', 'charity' ),
		] );

		$this->add_control( 'display_style', [
			'label'     => __( 'Style', 'charity' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [
				'pills' => __( 'Pills (wrap horizontally)', 'charity' ),
				'list'  => __( 'List (stacked vertically)', 'charity' ),
			],
			'default'   => 'pills',
			'separator' => 'before',
		] );

		$this->add_control( 'icon', [
			'label'       => __( 'Icon', 'charity' ),
			'type'        => Controls_Manager::ICONS,
			'description' => __( 'Optional — repeats before every term.', 'charity' ),
		] );

		$this->add_control( 'show_count', [
			'label'        => __( 'Show Post Count', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
		] );

		$this->add_control( 'link_terms', [
			'label'        => __( 'Link to Archive', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Query ═══════════════ */
		$this->start_controls_section( 'section_query', [
			'label' => __( 'Order & Limit', 'charity' ),
		] );

		$this->add_control( 'order_by', [
			'label'   => __( 'Order By', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'name'  => __( 'Name (A–Z)', 'charity' ),
				'count' => __( 'Post Count', 'charity' ),
			],
			'default' => 'name',
		] );

		$this->add_control( 'order', [
			'label'   => __( 'Order', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'ASC'  => __( 'Ascending', 'charity' ),
				'DESC' => __( 'Descending', 'charity' ),
			],
			'default' => 'ASC',
		] );

		$this->add_control( 'limit', [
			'label'       => __( 'Max Terms', 'charity' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 0,
			'max'         => 100,
			'default'     => 0,
			'description' => __( '0 = show all.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Layout ═══════════════ */
		$this->start_controls_section( 'section_style_layout', [
			'label' => __( 'Layout', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'gap', [
			'label'     => __( 'Gap Between Terms', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-term-list' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'icon_size', [
			'label'     => __( 'Icon Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 8, 'max' => 40 ] ],
			'default'   => [ 'size' => 16 ],
			'condition' => [ 'icon[value]!' => '' ],
			'selectors' => [
				'{{WRAPPER}} .charity-term-list__icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-term-list__icon i'   => 'font-size: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'icon_gap', [
			'label'     => __( 'Icon ↔ Text Gap', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'   => [ 'size' => 6 ],
			'condition' => [ 'icon[value]!' => '' ],
			'selectors' => [ '{{WRAPPER}} .charity-term-list__term' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Terms ═══════════════ */
		$this->start_controls_section( 'section_style_terms', [
			'label' => __( 'Terms', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'term_typography',
			'selector' => '{{WRAPPER}} .charity-term-list__term',
		] );

		$this->start_controls_tabs( 'term_tabs' );

		$this->start_controls_tab( 'term_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'term_color', [
			'label'     => __( 'Text & Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#334155',
			'selectors' => [ '{{WRAPPER}} .charity-term-list__term' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'term_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#f1f5f9',
			'condition' => [ 'display_style' => 'pills' ],
			'selectors' => [ '{{WRAPPER}} .charity-term-list__term' => 'background-color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'term_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'term_color_hover', [
			'label'     => __( 'Text & Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-term-list__term:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'term_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'condition' => [ 'display_style' => 'pills' ],
			'selectors' => [ '{{WRAPPER}} .charity-term-list__term:hover' => 'background-color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control( 'term_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '5', 'right' => '14', 'bottom' => '5', 'left' => '14', 'unit' => 'px', 'isLinked' => false ],
			'condition'  => [ 'display_style' => 'pills' ],
			'separator'  => 'before',
			'selectors'  => [ '{{WRAPPER}} .charity-term-list__term' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'term_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 50 ] ],
			'default'   => [ 'size' => 999 ],
			'condition' => [ 'display_style' => 'pills' ],
			'selectors' => [ '{{WRAPPER}} .charity-term-list__term' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'      => 'term_border',
			'selector'  => '{{WRAPPER}} .charity-term-list__term',
			'condition' => [ 'display_style' => 'pills' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Post Count ═══════════════ */
		$this->start_controls_section( 'section_style_count', [
			'label'     => __( 'Post Count', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_count' => 'yes' ],
		] );

		$this->add_control( 'count_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#94a3b8',
			'selectors' => [ '{{WRAPPER}} .charity-term-list__count' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'count_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(51,65,85,0.08)',
			'selectors' => [ '{{WRAPPER}} .charity-term-list__count' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'count_typography',
			'selector' => '{{WRAPPER}} .charity-term-list__count',
		] );

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$is_editor = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode();
		$taxonomy  = $s['taxonomy'] ?? 'category';

		if ( ! taxonomy_exists( $taxonomy ) ) {
			if ( $is_editor ) {
				echo '<div style="padding:24px;text-align:center;border:1px dashed #cbd5e1;border-radius:12px;color:#64748b;">' . esc_html__( 'The selected taxonomy no longer exists.', 'charity' ) . '</div>';
			}
			return;
		}

		$order_by = 'count' === ( $s['order_by'] ?? 'name' ) ? 'count' : 'name';
		$order    = 'DESC' === ( $s['order'] ?? 'ASC' ) ? 'DESC' : 'ASC';
		$limit    = max( 0, intval( $s['limit'] ?? 0 ) );

		$terms = get_terms( [
			'taxonomy'   => $taxonomy,
			'hide_empty' => 'yes' === ( $s['hide_empty'] ?? 'yes' ),
			'orderby'    => $order_by,
			'order'      => $order,
			'number'     => $limit,
		] );

		if ( ! $terms || is_wp_error( $terms ) ) {
			if ( $is_editor ) {
				echo '<div style="padding:24px;text-align:center;border:1px dashed #cbd5e1;border-radius:12px;color:#64748b;">' . esc_html__( 'No terms found for the selected taxonomy.', 'charity' ) . '</div>';
			}
			return;
		}

		$style      = 'list' === ( $s['display_style'] ?? 'pills' ) ? 'list' : 'pills';
		$has_icon   = ! empty( $s['icon']['value'] );
		$link_terms = 'yes' === ( $s['link_terms'] ?? 'yes' );
		$show_count = 'yes' === ( $s['show_count'] ?? '' );

		echo '<div class="charity-term-list charity-term-list--' . esc_attr( $style ) . '">';

		foreach ( $terms as $term ) {
			$inner = '';
			if ( $has_icon ) {
				ob_start();
				echo '<span class="charity-term-list__icon" aria-hidden="true">';
				Icons_Manager::render_icon( $s['icon'], [ 'aria-hidden' => 'true' ] );
				echo '</span>';
				$inner .= ob_get_clean();
			}
			$inner .= '<span class="charity-term-list__text">' . esc_html( $term->name ) . '</span>';
			if ( $show_count ) {
				$inner .= '<span class="charity-term-list__count">' . esc_html( number_format_i18n( $term->count ) ) . '</span>';
			}

			if ( $link_terms ) {
				echo '<a class="charity-term-list__term" href="' . esc_url( get_term_link( $term ) ) . '">' . $inner . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput -- $inner built/escaped above.
			} else {
				echo '<span class="charity-term-list__term">' . $inner . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- $inner built/escaped above.
			}
		}

		echo '</div><!-- .charity-term-list -->';
	}
}
