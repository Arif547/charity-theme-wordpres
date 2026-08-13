<?php
/**
 * Elementor Widget: Post Terms (Dynamic)
 *
 * Shows the CURRENT post's terms from a chosen taxonomy — Blog Category
 * or Tags by default, plus any other taxonomy registered for the 'post'
 * post type (see taxonomy_options() below, which discovers these
 * dynamically). One generic widget instead of a separate one per
 * taxonomy — pick whichever fits on each instance.
 *
 * Same "works on whatever singular post/page it's on" + Theme Builder
 * preview-post substitution pattern as Page Title / Post Content / Post
 * Featured Image (Dynamic).
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;

class Charity_Widget_Post_Terms extends Widget_Base {

	public function get_name()       { return 'charity_post_terms'; }
	public function get_title()      { return __( 'Post Terms (Dynamic)', 'charity' ); }
	public function get_icon()       { return 'eicon-tags'; }
	public function get_categories() { return [ 'charity-content' ]; }
	public function get_keywords()   { return [ 'post', 'terms', 'category', 'tag', 'location', 'taxonomy', 'dynamic', 'current', 'charity' ]; }

	public function get_style_depends() { return [ 'charity-post-terms' ]; }

	/**
	 * Only taxonomies that actually exist and are attached to 'post' —
	 * built dynamically so this keeps working if a taxonomy is ever
	 * renamed/removed instead of silently showing a dead option.
	 */
	private function taxonomy_options() {
		$candidates = [
			'category' => __( 'Blog Category', 'charity' ),
			'post_tag' => __( 'Tags', 'charity' ),
		];
		$options = [];
		foreach ( $candidates as $tax => $label ) {
			if ( taxonomy_exists( $tax ) && is_object_in_taxonomy( 'post', $tax ) ) {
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

		$this->add_control( 'display_style', [
			'label'   => __( 'Style', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'pills'  => __( 'Pills (each term boxed)', 'charity' ),
				'inline' => __( 'Inline Text (comma-separated)', 'charity' ),
			],
			'default' => 'pills',
		] );

		$this->add_control( 'icon', [
			'label'       => __( 'Icon', 'charity' ),
			'type'        => Controls_Manager::ICONS,
			'description' => __( 'Optional — shows once, before the term(s).', 'charity' ),
		] );

		$this->add_control( 'link_terms', [
			'label'        => __( 'Link to Archive', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->add_control( 'label_text', [
			'label'       => __( 'Prefix Label', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => __( 'e.g. Location:', 'charity' ),
			'description' => __( 'Optional — shown before the terms.', 'charity' ),
			'separator'   => 'before',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Layout ═══════════════ */
		$this->start_controls_section( 'section_style_layout', [
			'label' => __( 'Layout', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'gap', [
			'label'     => __( 'Gap', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-post-terms' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'icon_size', [
			'label'     => __( 'Icon Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 8, 'max' => 40 ] ],
			'default'   => [ 'size' => 16 ],
			'condition' => [ 'icon[value]!' => '' ],
			'selectors' => [
				'{{WRAPPER}} .charity-post-terms__icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-post-terms__icon i'   => 'font-size: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'icon_gap', [
			'label'     => __( 'Icon ↔ Text Gap', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'   => [ 'size' => 6 ],
			'condition' => [ 'icon[value]!' => '' ],
			'description' => __( 'The icon repeats inside every term (e.g. every location pill gets its own pin icon).', 'charity' ),
			'selectors' => [ '{{WRAPPER}} .charity-post-terms__term' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Label ═══════════════ */
		$this->start_controls_section( 'section_style_label', [
			'label'     => __( 'Prefix Label', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'label_text!' => '' ],
		] );

		$this->add_control( 'label_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d2327',
			'selectors' => [ '{{WRAPPER}} .charity-post-terms__label' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'label_typography',
			'selector' => '{{WRAPPER}} .charity-post-terms__label',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Terms ═══════════════ */
		$this->start_controls_section( 'section_style_terms', [
			'label' => __( 'Terms', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'term_typography',
			'selector' => '{{WRAPPER}} .charity-post-terms__term',
		] );

		$this->start_controls_tabs( 'term_tabs' );

		$this->start_controls_tab( 'term_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'term_color', [
			'label'     => __( 'Text & Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#334155',
			'selectors' => [ '{{WRAPPER}} .charity-post-terms__term' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'term_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#f1f5f9',
			'condition' => [ 'display_style' => 'pills' ],
			'selectors' => [ '{{WRAPPER}} .charity-post-terms__term' => 'background-color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'term_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'term_color_hover', [
			'label'     => __( 'Text & Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-post-terms__term:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'term_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'condition' => [ 'display_style' => 'pills' ],
			'selectors' => [ '{{WRAPPER}} .charity-post-terms__term:hover' => 'background-color: {{VALUE}};' ],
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
			'selectors'  => [ '{{WRAPPER}} .charity-post-terms__term' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'term_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 50 ] ],
			'default'   => [ 'size' => 999 ],
			'condition' => [ 'display_style' => 'pills' ],
			'selectors' => [ '{{WRAPPER}} .charity-post-terms__term' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'      => 'term_border',
			'selector'  => '{{WRAPPER}} .charity-post-terms__term',
			'condition' => [ 'display_style' => 'pills' ],
		] );

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$is_editor = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode();
		$post_id   = get_the_ID();

		if ( ! $post_id || ! is_singular() ) {
			if ( $is_editor ) {
				echo '<div style="padding:24px;text-align:center;border:1px dashed #cbd5e1;border-radius:12px;color:#64748b;">' . esc_html__( 'Post Terms — shows the current post\'s category/tag/location terms. Only renders on a singular post/page.', 'charity' ) . '</div>';
			}
			return;
		}

		// Editing a Theme Builder template directly has no real terms of its
		// own — preview against a real post's terms instead.
		if ( function_exists( 'charity_tb_is_editing_template' ) && charity_tb_is_editing_template() ) {
			$preview = charity_tb_preview_post_for_template( $post_id );
			if ( $preview ) {
				$post_id = $preview->ID;
			}
		}

		$taxonomy = $s['taxonomy'] ?? 'category';
		if ( ! taxonomy_exists( $taxonomy ) ) {
			if ( $is_editor ) {
				echo '<div style="padding:24px;text-align:center;border:1px dashed #cbd5e1;border-radius:12px;color:#64748b;">' . esc_html__( 'The selected taxonomy no longer exists.', 'charity' ) . '</div>';
			}
			return;
		}

		$terms = get_the_terms( $post_id, $taxonomy );
		if ( ! $terms || is_wp_error( $terms ) ) {
			if ( $is_editor ) {
				echo '<div style="padding:24px;text-align:center;border:1px dashed #cbd5e1;border-radius:12px;color:#64748b;">' . esc_html__( 'This post has no terms in the selected taxonomy yet.', 'charity' ) . '</div>';
			}
			return;
		}

		$link_terms = 'yes' === ( $s['link_terms'] ?? 'yes' );
		$style      = 'inline' === ( $s['display_style'] ?? 'pills' ) ? 'inline' : 'pills';
		$has_icon   = ! empty( $s['icon']['value'] );
		$label      = trim( (string) ( $s['label_text'] ?? '' ) );

		// The icon repeats INSIDE every term (each pill gets its own pin,
		// e.g.) rather than once globally — this is what makes "Switzerland",
		// "France" etc. each read as a self-contained badge when there's
		// more than one term, instead of one icon floating in front of a
		// whole list.
		$render_term = function ( $term ) use ( $has_icon, $s ) {
			$name = esc_html( $term->name );
			if ( $has_icon ) {
				ob_start();
				echo '<span class="charity-post-terms__icon" aria-hidden="true">';
				Icons_Manager::render_icon( $s['icon'], [ 'aria-hidden' => 'true' ] );
				echo '</span>';
				$name = ob_get_clean() . '<span class="charity-post-terms__text">' . $name . '</span>';
			}
			return $name;
		};

		echo '<div class="charity-post-terms charity-post-terms--' . esc_attr( $style ) . '">';

		if ( '' !== $label ) {
			echo '<span class="charity-post-terms__label">' . esc_html( $label ) . '</span>';
		}

		$is_first = true;
		foreach ( $terms as $term ) {
			if ( 'inline' === $style && ! $is_first ) {
				echo '<span class="charity-post-terms__sep">, </span>';
			}
			$is_first = false;

			$inner = $render_term( $term ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from esc_html()/Icons_Manager (self-escaping) above.
			if ( $link_terms ) {
				echo '<a class="charity-post-terms__term" href="' . esc_url( get_term_link( $term ) ) . '">' . $inner . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput -- $inner built/escaped above.
			} else {
				echo '<span class="charity-post-terms__term">' . $inner . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- $inner built/escaped above.
			}
		}

		echo '</div><!-- .charity-post-terms -->';
	}
}
