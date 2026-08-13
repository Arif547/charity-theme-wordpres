<?php
/**
 * Elementor Widget: Post Content (Dynamic)
 *
 * Displays the CURRENT post/page's main content (the_content()) or a
 * trimmed excerpt — same "works on whatever singular post/page it's on"
 * pattern as Page Title (Dynamic). This is what makes a Theme Builder
 * "Single Post" template actually show the article body, not just its
 * title.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

class Charity_Widget_Post_Content extends Widget_Base {

	public function get_name()       { return 'charity_post_content'; }
	public function get_title()      { return __( 'Post Content (Dynamic)', 'charity' ); }
	public function get_icon()       { return 'eicon-post-content'; }
	public function get_categories() { return [ 'charity-content' ]; }
	public function get_keywords()   { return [ 'post', 'content', 'body', 'article', 'text', 'excerpt', 'dynamic', 'current', 'charity' ]; }

	public function get_style_depends() { return [ 'charity-post-content' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT ═══════════════ */
		$this->start_controls_section( 'section_content', [
			'label' => __( 'Content', 'charity' ),
		] );

		$this->add_control( 'display_mode', [
			'label'   => __( 'Show', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'content' => __( 'Full Content', 'charity' ),
				'excerpt' => __( 'Excerpt', 'charity' ),
			],
			'default' => 'content',
		] );

		$this->add_control( 'excerpt_length', [
			'label'     => __( 'Excerpt Length (words)', 'charity' ),
			'type'      => Controls_Manager::NUMBER,
			'min'       => 5,
			'max'       => 200,
			'default'   => 40,
			'condition' => [ 'display_mode' => 'excerpt' ],
			'description' => __( 'Only applies when the post has no manually-written excerpt.', 'charity' ),
		] );

		$this->add_control( 'excerpt_more', [
			'label'     => __( 'Read More Text', 'charity' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( '…', 'charity' ),
			'condition' => [ 'display_mode' => 'excerpt' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Text ═══════════════ */
		$this->start_controls_section( 'section_style_text', [
			'label' => __( 'Text', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'text_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#374151',
			'selectors' => [ '{{WRAPPER}} .charity-post-content' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'text_typography',
			'selector' => '{{WRAPPER}} .charity-post-content',
		] );

		$this->add_responsive_control( 'paragraph_spacing', [
			'label'     => __( 'Paragraph Spacing', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 18 ],
			'selectors' => [ '{{WRAPPER}} .charity-post-content p' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'link_color', [
			'label'     => __( 'Link Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#0b6e54',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-post-content a' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'link_color_hover', [
			'label'     => __( 'Link Hover Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#094f3d',
			'selectors' => [ '{{WRAPPER}} .charity-post-content a:hover' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Headings ═══════════════ */
		$this->start_controls_section( 'section_style_headings', [
			'label' => __( 'Headings', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'heading_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#14432f',
			'selectors' => [ '{{WRAPPER}} .charity-post-content :is(h1,h2,h3,h4,h5,h6)' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'heading_typography',
			'selector' => '{{WRAPPER}} .charity-post-content :is(h1,h2,h3,h4,h5,h6)',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Images ═══════════════ */
		$this->start_controls_section( 'section_style_images', [
			'label' => __( 'Images', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'image_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 10 ],
			'selectors' => [ '{{WRAPPER}} .charity-post-content img' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'image_spacing', [
			'label'     => __( 'Spacing Around', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 20 ],
			'selectors' => [ '{{WRAPPER}} .charity-post-content img' => 'margin: {{SIZE}}{{UNIT}} 0;' ],
		] );

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$is_editor = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode();
		$post_id   = get_the_ID();

		if ( ! $post_id || ! is_singular() ) {
			if ( $is_editor ) {
				echo '<div style="padding:24px;text-align:center;border:1px dashed #cbd5e1;border-radius:12px;color:#64748b;">' . esc_html__( 'Post Content — shows the current post/page\'s content. Only renders on a singular post/page.', 'charity' ) . '</div>';
			}
			return;
		}

		// Editing a Theme Builder template directly (not a real post) has no
		// real content of its own — preview against a real post's content
		// instead so the widget isn't just blank while designing.
		$swap_post = null;
		if ( function_exists( 'charity_tb_is_editing_template' ) && charity_tb_is_editing_template() ) {
			$swap_post = charity_tb_preview_post_for_template( $post_id );
			if ( $swap_post ) {
				$post_id = $swap_post->ID;
			}
		}

		echo '<div class="charity-post-content">';

		if ( 'excerpt' === ( $s['display_mode'] ?? 'content' ) ) {
			if ( has_excerpt( $post_id ) ) {
				echo wp_kses_post( wpautop( get_the_excerpt( $post_id ) ) );
			} else {
				$length = max( 5, intval( $s['excerpt_length'] ?? 40 ) );
				$more   = (string) ( $s['excerpt_more'] ?? '…' );
				echo wp_kses_post( wpautop( wp_trim_words( wp_strip_all_tags( get_the_content( '', false, $post_id ) ), $length, $more ) ) );
			}
		} elseif ( $swap_post ) {
			// the_content() only reads the global $post — swap it in
			// temporarily, same as any custom post loop would, then restore.
			global $post;
			$post = $swap_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restored via wp_reset_postdata() below.
			setup_postdata( $post );
			the_content();
			wp_reset_postdata();
		} else {
			the_content();
		}

		echo '</div><!-- .charity-post-content -->';
	}
}
