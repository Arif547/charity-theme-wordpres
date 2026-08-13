<?php
/**
 * Elementor Widget: Campaign Card
 *
 * Renders one campaign — pick a specific one, or leave it on "Current
 * Campaign" to auto-show whichever charity_campaign post the page
 * actually is (for building a custom single-campaign layout). Shares its
 * markup with the archive/single templates via charity_campaign_card_html()
 * (inc/campaigns.php) so there's exactly one card design to maintain —
 * every piece of that markup (card, title, excerpt, progress bar, donate
 * button) has its own Style-tab controls here, same depth as the Event
 * Card widget.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

class Charity_Widget_Campaign_Card extends Widget_Base {

	public function get_name()       { return 'charity_campaign_card'; }
	public function get_title()      { return __( 'Campaign Card', 'charity' ); }
	public function get_icon()       { return 'eicon-post'; }
	public function get_categories() { return [ 'charity-fundraising' ]; }
	public function get_keywords()   { return [ 'campaign', 'cause', 'card', 'fundraising', 'charity' ]; }

	public function get_style_depends()  { return [ 'charity-campaigns', 'charity-donate-modal' ]; }
	public function get_script_depends() { return [ 'charity-donate-modal' ]; }

	private function campaign_options() {
		$options = [ 'current' => __( 'Current Campaign (dynamic)', 'charity' ) ];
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
		$this->start_controls_section( 'section_content', [
			'label' => __( 'Content', 'charity' ),
		] );

		$this->add_control( 'campaign_id', [
			'label'       => __( 'Campaign', 'charity' ),
			'type'        => Controls_Manager::SELECT2,
			'options'     => $this->campaign_options(),
			'default'     => 'current',
			'description' => __( '"Current Campaign" reads whichever campaign post the page is — use that when this widget is placed on a single Campaign template.', 'charity' ),
		] );

		$this->add_control( 'button_icon', [
			'label'       => __( 'Donate Button Icon', 'charity' ),
			'type'        => Controls_Manager::ICONS,
			'default'     => [],
			'skin'        => 'inline',
			'label_block' => false,
			'description' => __( 'From Elementor\'s icon library, or upload your own SVG — same as the Donate Button widget.', 'charity' ),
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

		$this->register_campaign_card_style_controls();
	}

	/**
	 * Every Style-tab section for the shared campaign card markup — split
	 * into its own method so Charity_Widget_Campaign_Grid (which renders
	 * the identical card markup, just N times) can call it too instead of
	 * duplicating all of this.
	 */
	protected function register_campaign_card_style_controls() {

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
			'label'       => __( 'Border Radius', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'     => [ 'size' => 0, 'unit' => 'px' ],
			'description' => __( 'Only visible when the Card\'s own Border Radius (Card tab) doesn\'t already clip it.', 'charity' ),
			'selectors'   => [ '{{WRAPPER}} .charity-campaign-card__media' => 'border-radius: {{SIZE}}{{UNIT}};' ],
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

		$campaign_id = ( 'current' === $s['campaign_id'] || empty( $s['campaign_id'] ) )
			? get_the_ID()
			: (int) $s['campaign_id'];

		if ( ! $campaign_id || 'charity_campaign' !== get_post_type( $campaign_id ) ) {
			if ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'Select a campaign, or place this widget on a single Campaign page.', 'charity' ) . '</p>';
			}
			return;
		}

		$card_args = [
			'icon_html'     => function_exists( 'charity_render_icon_inline' ) ? charity_render_icon_inline( $s['button_icon'] ) : '',
			'icon_position' => $s['button_icon_position'] ?? 'before',
		];

		echo charity_campaign_card_html( $campaign_id, $card_args ); // phpcs:ignore WordPress.Security.EscapeOutput -- already escaped field-by-field inside charity_campaign_card_html().
	}
}
