<?php
/**
 * Elementor Widget: Post Featured Image (Dynamic)
 *
 * Displays the CURRENT post/page's featured image — same "works on
 * whatever singular post/page it's on" pattern as Page Title (Dynamic)
 * and Post Content (Dynamic).
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

class Charity_Widget_Post_Featured_Image extends Widget_Base {

	public function get_name()       { return 'charity_post_featured_image'; }
	public function get_title()      { return __( 'Post Featured Image (Dynamic)', 'charity' ); }
	public function get_icon()       { return 'eicon-featured-image'; }
	public function get_categories() { return [ 'charity-content' ]; }
	public function get_keywords()   { return [ 'post', 'featured', 'image', 'thumbnail', 'photo', 'dynamic', 'current', 'charity' ]; }

	public function get_style_depends() { return [ 'charity-post-featured-image' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT ═══════════════ */
		$this->start_controls_section( 'section_content', [
			'label' => __( 'Image', 'charity' ),
		] );

		$this->add_control( 'image_size', [
			'label'   => __( 'Image Size', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'medium'       => __( 'Medium', 'charity' ),
				'medium_large' => __( 'Medium Large', 'charity' ),
				'large'        => __( 'Large', 'charity' ),
				'full'         => __( 'Full', 'charity' ),
			],
			'default' => 'large',
		] );

		$this->add_control( 'link_to', [
			'label'   => __( 'Link', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'none' => __( 'None', 'charity' ),
				'post' => __( 'The Post', 'charity' ),
			],
			'default' => 'none',
		] );

		$this->add_control( 'show_placeholder', [
			'label'        => __( 'Show Placeholder When Empty', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'description'  => __( 'Shown when the post has no featured image set.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE ═══════════════ */
		$this->start_controls_section( 'section_style', [
			'label' => __( 'Image', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'height', [
			'label'       => __( 'Height', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', 'vh', 'custom' ],
			'range'       => [ 'px' => [ 'min' => 100, 'max' => 800 ], 'vh' => [ 'min' => 10, 'max' => 100 ] ],
			'default'     => [ 'unit' => 'px', 'size' => 380 ],
			'description' => __( 'Leave empty (choose "custom" and clear the value) for the image\'s natural height.', 'charity' ),
			'selectors'   => [ '{{WRAPPER}} .charity-post-featured-image img' => 'height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'object_fit', [
			'label'     => __( 'Object Fit', 'charity' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [
				'cover'   => __( 'Cover', 'charity' ),
				'contain' => __( 'Contain', 'charity' ),
				'fill'    => __( 'Fill', 'charity' ),
			],
			'default'   => 'cover',
			'selectors' => [ '{{WRAPPER}} .charity-post-featured-image img' => 'object-fit: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 14 ],
			'selectors' => [ '{{WRAPPER}} .charity-post-featured-image img, {{WRAPPER}} .charity-post-featured-image__placeholder' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'border',
			'selector' => '{{WRAPPER}} .charity-post-featured-image img, {{WRAPPER}} .charity-post-featured-image__placeholder',
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'shadow',
			'selector' => '{{WRAPPER}} .charity-post-featured-image img, {{WRAPPER}} .charity-post-featured-image__placeholder',
		] );

		$this->add_control( 'placeholder_color', [
			'label'     => __( 'Placeholder Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#94a3b8',
			'separator' => 'before',
			'condition' => [ 'show_placeholder' => 'yes' ],
			'selectors' => [ '{{WRAPPER}} .charity-post-featured-image__placeholder' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'placeholder_bg', [
			'label'     => __( 'Placeholder Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#f1f5f9',
			'condition' => [ 'show_placeholder' => 'yes' ],
			'selectors' => [ '{{WRAPPER}} .charity-post-featured-image__placeholder' => 'background: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$is_editor = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode();
		$post_id   = get_the_ID();

		if ( ! $post_id || ! is_singular() ) {
			if ( $is_editor ) {
				echo '<div style="padding:24px;text-align:center;border:1px dashed #cbd5e1;border-radius:12px;color:#64748b;">' . esc_html__( 'Post Featured Image — shows the current post/page\'s featured image. Only renders on a singular post/page.', 'charity' ) . '</div>';
			}
			return;
		}

		// Editing a Theme Builder template directly (not a real post) has no
		// real featured image of its own — preview against a real post's
		// image instead so the widget isn't just blank while designing.
		if ( function_exists( 'charity_tb_is_editing_template' ) && charity_tb_is_editing_template() ) {
			$preview = charity_tb_preview_post_for_template( $post_id );
			if ( $preview ) {
				$post_id = $preview->ID;
			}
		}

		$size = $s['image_size'] ?: 'large';

		echo '<div class="charity-post-featured-image">';

		if ( has_post_thumbnail( $post_id ) ) {
			$img = get_the_post_thumbnail( $post_id, $size, [ 'loading' => 'lazy', 'alt' => esc_attr( get_the_title( $post_id ) ) ] );

			if ( 'post' === ( $s['link_to'] ?? 'none' ) ) {
				echo '<a href="' . esc_url( get_permalink( $post_id ) ) . '">' . $img . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput -- get_the_post_thumbnail() output is safe/escaped internally.
			} else {
				echo $img; // phpcs:ignore WordPress.Security.EscapeOutput -- get_the_post_thumbnail() output is safe/escaped internally.
			}
		} elseif ( 'yes' === ( $s['show_placeholder'] ?? 'yes' ) ) {
			echo '<span class="charity-post-featured-image__placeholder" aria-hidden="true">'
				. '<svg viewBox="0 0 24 24" width="42" height="42"><path d="M12 21c-4-4.5-6-7.5-6-10.5a6 6 0 1 1 12 0c0 3-2 6-6 10.5z" fill="none" stroke="currentColor" stroke-width="1.5"/><circle cx="12" cy="10" r="2.4" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>'
				. '</span>';
		}

		echo '</div><!-- .charity-post-featured-image -->';
	}
}
