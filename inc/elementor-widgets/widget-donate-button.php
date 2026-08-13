<?php
/**
 * Elementor Widget: Donate Button
 *
 * Same idea as the generic Button widget, but pre-branded — its default
 * text, colors and radius come from Customizer → Fundraising → Donate
 * Button, so dropping it on a page immediately matches the rest of the
 * site's donate styling instead of Elementor's own defaults.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;

class Charity_Widget_Donate_Button extends Widget_Base {

	public function get_name()       { return 'charity_donate_button'; }
	public function get_title()      { return __( 'Donate Button', 'charity' ); }
	public function get_icon()       { return 'eicon-button'; }
	public function get_categories() { return [ 'charity-fundraising' ]; }
	public function get_keywords()   { return [ 'donate', 'button', 'cta', 'fundraising', 'charity' ]; }

	public function get_style_depends()  { return [ 'charity-donate-button', 'charity-donate-modal' ]; }
	public function get_script_depends() { return [ 'charity-donate-modal' ]; }

	private function campaign_options() {
		$options = [ '' => __( '— None (general donation) —', 'charity' ) ];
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

		/* ═══════════════ CONTENT ═══════════════ */
		$this->start_controls_section( 'section_content', [
			'label' => __( 'Content', 'charity' ),
		] );

		$this->add_control( 'text', [
			'label'   => __( 'Button Text', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => get_theme_mod( 'charity_donate_text', __( 'Donate Now', 'charity' ) ),
			'dynamic' => [ 'active' => true ],
		] );

		$this->add_control( 'action', [
			'label'   => __( 'Action', 'charity' ),
			'type'    => Controls_Manager::CHOOSE,
			'options' => [
				'link'  => [ 'title' => __( 'Direct Link', 'charity' ), 'icon' => 'eicon-link' ],
				'popup' => [ 'title' => __( 'Open Donation Popup', 'charity' ), 'icon' => 'eicon-lightbox-expand' ],
			],
			'default' => 'link',
			'toggle'  => false,
		] );

		$this->add_control( 'link', [
			'label'       => __( 'Link', 'charity' ),
			'type'        => Controls_Manager::URL,
			'placeholder' => 'https://…',
			'default'     => [ 'url' => get_theme_mod( 'charity_donate_url', '' ) ],
			'description' => __( 'Defaults to Customizer → Fundraising → Donate Button URL.', 'charity' ),
			'dynamic'     => [ 'active' => true ],
			'condition'   => [ 'action' => 'link' ],
		] );

		$this->add_control( 'campaign_id', [
			'label'       => __( 'Link to Campaign', 'charity' ),
			'type'        => Controls_Manager::SELECT2,
			'options'     => $this->campaign_options(),
			'condition'   => [ 'action' => 'popup' ],
			'description' => __( 'Optional — when set, this campaign\'s raised total/donor count updates automatically once the donation is paid.', 'charity' ),
		] );

		$this->add_control( 'amounts', [
			'label'       => __( 'Popup Amounts', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => '',
			'placeholder' => '25,50,100,250',
			'condition'   => [ 'action' => 'popup' ],
			'description' => __( 'Comma-separated preset amounts. Leave empty to use the selected campaign\'s own Suggested Donation Amounts (Campaign Details meta box), or 25/50/100/250 if it doesn\'t have any set.', 'charity' ),
		] );

		$this->add_control( 'icon', [
			'label'   => __( 'Icon', 'charity' ),
			'type'    => Controls_Manager::ICONS,
			'default' => [ 'value' => 'fas fa-heart', 'library' => 'fa-solid' ],
		] );

		$this->add_control( 'icon_position', [
			'label'   => __( 'Icon Position', 'charity' ),
			'type'    => Controls_Manager::CHOOSE,
			'options' => [
				'before' => [ 'title' => __( 'Before Text', 'charity' ), 'icon' => 'eicon-h-align-left' ],
				'after'  => [ 'title' => __( 'After Text', 'charity' ), 'icon' => 'eicon-h-align-right' ],
			],
			'default' => 'before',
			'toggle'  => false,
		] );

		$this->add_responsive_control( 'align', [
			'label'     => __( 'Alignment', 'charity' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start' => [ 'title' => __( 'Left', 'charity' ), 'icon' => 'eicon-text-align-left' ],
				'center'     => [ 'title' => __( 'Center', 'charity' ), 'icon' => 'eicon-text-align-center' ],
				'flex-end'   => [ 'title' => __( 'Right', 'charity' ), 'icon' => 'eicon-text-align-right' ],
			],
			'default'   => 'flex-start',
			'selectors' => [ '{{WRAPPER}} .charity-donate-btn-wrap' => 'justify-content: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE ═══════════════ */
		$this->start_controls_section( 'section_style', [
			'label' => __( 'Button', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'typography',
			'selector' => '{{WRAPPER}} .charity-donate-btn',
		] );

		$this->add_responsive_control( 'padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%', 'custom' ],
			'default'    => [ 'top' => '13', 'right' => '26', 'bottom' => '13', 'left' => '26', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-donate-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'radius', [
			'label'      => __( 'Border Radius', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'    => [ 'size' => 999, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-donate-btn' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'icon_gap', [
			'label'      => __( 'Icon Gap', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'    => [ 'size' => 8, 'unit' => 'px' ],
			'condition'  => [ 'icon[value]!' => '' ],
			'selectors'  => [ '{{WRAPPER}} .charity-donate-btn' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'shadow',
			'selector' => '{{WRAPPER}} .charity-donate-btn',
		] );

		$this->start_controls_tabs( 'style_tabs' );

		$this->start_controls_tab( 'style_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'bg_color', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => get_theme_mod( 'charity_donate_bg', '#e8722c' ),
			'selectors' => [ '{{WRAPPER}} .charity-donate-btn' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'text_color', [
			'label'     => __( 'Text / Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => get_theme_mod( 'charity_donate_color', '#ffffff' ),
			'selectors' => [ '{{WRAPPER}} .charity-donate-btn' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'style_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'bg_color_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-donate-btn:hover' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'text_color_hover', [
			'label'     => __( 'Text / Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-donate-btn:hover' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$use_popup = 'popup' === $s['action']
			&& function_exists( 'charity_donation_get_product_id' )
			&& charity_donation_get_product_id();

		$icon_html = '';
		if ( ! empty( $s['icon']['value'] ) ) {
			ob_start();
			Icons_Manager::render_icon( $s['icon'], [ 'aria-hidden' => 'true' ] );
			$icon_html = ob_get_clean();
		}

		if ( $use_popup ) {
			$tag         = 'button';
			$attrs       = ' type="button" data-charity-donate-trigger';
			$campaign_id = ! empty( $s['campaign_id'] ) ? (int) $s['campaign_id'] : 0;

			if ( $campaign_id ) {
				$attrs .= ' data-campaign-id="' . esc_attr( $campaign_id ) . '" data-campaign-title="' . esc_attr( get_the_title( $campaign_id ) ) . '"';
			}

			// Explicit "Popup Amounts" wins if the admin typed one; otherwise
			// fall back to the selected campaign's own Suggested Donation
			// Amounts (if it has any) before letting the modal's own JS
			// default (25/50/100/250) apply.
			$amounts = $s['amounts'];
			if ( empty( $amounts ) && $campaign_id && function_exists( 'charity_campaign_get_suggested_amounts' ) ) {
				$campaign_amounts = charity_campaign_get_suggested_amounts( $campaign_id );
				if ( $campaign_amounts ) {
					$amounts = implode( ',', $campaign_amounts );
				}
			}
			if ( ! empty( $amounts ) ) {
				$attrs .= ' data-amounts="' . esc_attr( $amounts ) . '"';
			}

			if ( function_exists( 'charity_donation_min_amount' ) ) {
				$min_amount = charity_donation_min_amount( $campaign_id );
				if ( $min_amount > 0 ) {
					$attrs .= ' data-min-amount="' . esc_attr( $min_amount ) . '"';
				}
			}

			$attrs .= ' data-donate-label="' . esc_attr( $s['text'] ) . '"';
		} else {
			$tag = 'a';
			$url = ! empty( $s['link']['url'] ) ? $s['link']['url'] : get_theme_mod( 'charity_donate_url', '' );
			if ( empty( $url ) ) {
				$url = '#';
			}
			$attrs = ' href="' . esc_url( $url ) . '"';
			if ( ! empty( $s['link']['is_external'] ) ) {
				$attrs .= ' target="_blank"';
			}
			if ( ! empty( $s['link']['nofollow'] ) ) {
				$attrs .= ' rel="nofollow"';
			}
		}

		echo '<div class="charity-donate-btn-wrap">';
		echo '<' . esc_attr( $tag ) . ' class="charity-donate-btn"' . $attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- $attrs built from esc_url/esc_attr/static strings above.
		if ( 'after' === ( $s['icon_position'] ?? 'before' ) ) {
			echo esc_html( $s['text'] ) . $icon_html; // phpcs:ignore WordPress.Security.EscapeOutput -- icon rendered via Icons_Manager above.
		} else {
			echo $icon_html . esc_html( $s['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- icon rendered via Icons_Manager above.
		}
		echo '</' . esc_attr( $tag ) . '>';
		echo '</div>';
	}
}
