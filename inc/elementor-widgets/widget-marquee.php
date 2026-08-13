<?php
/**
 * Elementor Widget: Marquee
 *
 * A continuous horizontal scroller for short text items ("Best Prices •
 * 24/7 Support • ...") or a strip of partner/brand images. Pure CSS
 * animation (content duplicated once, animated from 0 to -50% on an
 * infinite loop) — no JS animation library needed for a seamless scroll.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;

class Charity_Widget_Marquee extends Widget_Base {

	public function get_name()       { return 'charity_marquee'; }
	public function get_title()      { return __( 'Marquee', 'charity' ); }
	public function get_icon()       { return 'eicon-carousel-loop'; }
	public function get_categories() { return [ 'charity-content' ]; }
	public function get_keywords()   { return [ 'marquee', 'scroll', 'ticker', 'slider', 'brands', 'logos', 'charity' ]; }
	public function get_style_depends() { return [ 'charity-marquee' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT ═══════════════ */
		$this->start_controls_section( 'section_content', [
			'label' => __( 'Marquee', 'charity' ),
		] );

		$this->add_control( 'marquee_type', [
			'label'   => __( 'Content Type', 'charity' ),
			'type'    => Controls_Manager::CHOOSE,
			'options' => [
				'text'  => [ 'title' => __( 'Text', 'charity' ),  'icon' => 'eicon-text' ],
				'image' => [ 'title' => __( 'Image', 'charity' ), 'icon' => 'eicon-image' ],
			],
			'default'   => 'text',
			'toggle'    => false,
			'label_block' => false,
		] );

		// -- Text items --
		$text_repeater = new Repeater();
		$text_repeater->add_control( 'text', [
			'label'       => __( 'Text', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => __( 'Marquee Text', 'charity' ),
			'label_block' => true,
			'dynamic'     => [ 'active' => true ],
		] );
		$text_repeater->add_control( 'link', [
			'label'       => __( 'Link', 'charity' ),
			'type'        => Controls_Manager::URL,
			'label_block' => true,
			'default'     => [ 'url' => '' ],
		] );

		$this->add_control( 'text_items', [
			'label'       => __( 'Items', 'charity' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $text_repeater->get_controls(),
			'default'     => [
				[ 'text' => __( 'Best Price Guarantee', 'charity' ) ],
				[ 'text' => __( '24/7 Customer Support', 'charity' ) ],
				[ 'text' => __( 'Free Returns', 'charity' ) ],
				[ 'text' => __( 'Trusted by Thousands', 'charity' ) ],
				[ 'text' => __( 'Secure Online Checkout', 'charity' ) ],
			],
			'title_field' => '{{{ text }}}',
			'condition'   => [ 'marquee_type' => 'text' ],
		] );

		$this->add_control( 'show_separator', [
			'label'        => __( 'Show Separator', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'condition'    => [ 'marquee_type' => 'text' ],
		] );

		$this->add_control( 'separator_char', [
			'label'     => __( 'Separator', 'charity' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => '•',
			'condition' => [ 'marquee_type' => 'text', 'show_separator' => 'yes' ],
		] );

		// -- Image items --
		$image_repeater = new Repeater();
		$image_repeater->add_control( 'image', [
			'label'   => __( 'Image', 'charity' ),
			'type'    => Controls_Manager::MEDIA,
			'default' => [ 'url' => \Elementor\Utils::get_placeholder_image_src() ],
		] );
		$image_repeater->add_control( 'link', [
			'label'       => __( 'Link', 'charity' ),
			'type'        => Controls_Manager::URL,
			'label_block' => true,
			'default'     => [ 'url' => '' ],
		] );

		$this->add_control( 'image_items', [
			'label'       => __( 'Images', 'charity' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $image_repeater->get_controls(),
			'default'     => [
				[ 'image' => [ 'url' => \Elementor\Utils::get_placeholder_image_src() ] ],
				[ 'image' => [ 'url' => \Elementor\Utils::get_placeholder_image_src() ] ],
				[ 'image' => [ 'url' => \Elementor\Utils::get_placeholder_image_src() ] ],
				[ 'image' => [ 'url' => \Elementor\Utils::get_placeholder_image_src() ] ],
			],
			'title_field' => '{{{ image.alt }}}',
			'condition'   => [ 'marquee_type' => 'image' ],
		] );

		$this->add_control( 'grayscale', [
			'label'        => __( 'Grayscale (Color On Hover)', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'prefix_class' => 'charity-marquee-grayscale-',
			'condition'    => [ 'marquee_type' => 'image' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Motion ═══════════════ */
		$this->start_controls_section( 'section_motion', [
			'label' => __( 'Motion', 'charity' ),
		] );

		$this->add_control( 'direction', [
			'label'   => __( 'Direction', 'charity' ),
			'type'    => Controls_Manager::CHOOSE,
			'options' => [
				'left'  => [ 'title' => __( 'Left', 'charity' ),  'icon' => 'eicon-arrow-left' ],
				'right' => [ 'title' => __( 'Right', 'charity' ), 'icon' => 'eicon-arrow-right' ],
			],
			'default' => 'left',
			'toggle'  => false,
		] );

		$this->add_control( 'speed', [
			'label'       => __( 'Speed (Seconds Per Loop)', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => [ 'px' => [ 'min' => 5, 'max' => 100 ] ],
			'default'     => [ 'size' => 25 ],
			'description' => __( 'Lower = faster.', 'charity' ),
		] );

		$this->add_control( 'pause_on_hover', [
			'label'        => __( 'Pause On Hover', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->add_control( 'edge_fade', [
			'label'        => __( 'Fade Edges', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Text ═══════════════ */
		$this->start_controls_section( 'section_style_text', [
			'label'     => __( 'Text', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'marquee_type' => 'text' ],
		] );

		$this->add_control( 'text_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-marquee__item' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'text_hover_color', [
			'label'     => __( 'Hover Color (Linked Items)', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} a.charity-marquee__item:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'text_typo',
			'selector' => '{{WRAPPER}} .charity-marquee__item',
		] );

		$this->add_control( 'separator_color', [
			'label'     => __( 'Separator Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#93A9A0',
			'selectors' => [ '{{WRAPPER}} .charity-marquee__sep' => 'color: {{VALUE}};' ],
			'condition' => [ 'show_separator' => 'yes' ],
		] );

		$this->add_control( 'item_gap', [
			'label'     => __( 'Gap Between Items', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 120 ] ],
			'default'   => [ 'size' => 32 ],
			'selectors' => [ '{{WRAPPER}} .charity-marquee__track, {{WRAPPER}} .charity-marquee__set' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Images ═══════════════ */
		$this->start_controls_section( 'section_style_image', [
			'label'     => __( 'Images', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'marquee_type' => 'image' ],
		] );

		$this->add_responsive_control( 'image_height', [
			'label'     => __( 'Height', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 16, 'max' => 200 ] ],
			'default'   => [ 'size' => 40 ],
			'selectors' => [ '{{WRAPPER}} .charity-marquee__img' => 'height: {{SIZE}}{{UNIT}}; width: auto;' ],
		] );

		$this->add_control( 'image_gap', [
			'label'     => __( 'Gap Between Images', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 160 ] ],
			'default'   => [ 'size' => 56 ],
			'selectors' => [ '{{WRAPPER}} .charity-marquee__track, {{WRAPPER}} .charity-marquee__set' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'image_opacity', [
			'label'     => __( 'Opacity', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.05 ] ],
			'default'   => [ 'size' => 1 ],
			'selectors' => [ '{{WRAPPER}} .charity-marquee__img' => 'opacity: {{SIZE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Wrapper ═══════════════ */
		$this->start_controls_section( 'section_style_wrap', [
			'label' => __( 'Wrapper', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'wrap_bg', [
			'label'     => __( 'Background Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-marquee' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'wrap_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', 'rem', '%' ],
			'selectors'  => [ '{{WRAPPER}} .charity-marquee' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'wrap_border',
			'selector' => '{{WRAPPER}} .charity-marquee',
		] );

		$this->end_controls_section();
	}

	protected function render() {
		$s        = $this->get_settings_for_display();
		$is_image = 'image' === ( $s['marquee_type'] ?? 'text' );

		$one_set = '';

		if ( $is_image ) {
			$images = (array) ( $s['image_items'] ?? [] );
			foreach ( $images as $item ) {
				$url = $item['image']['url'] ?? '';
				if ( '' === $url ) {
					continue;
				}
				$img = '<img class="charity-marquee__img" src="' . esc_url( $url ) . '" alt="" loading="lazy">';
				if ( ! empty( $item['link']['url'] ) ) {
					$target = ! empty( $item['link']['is_external'] ) ? ' target="_blank"' : '';
					$nofollow = ! empty( $item['link']['nofollow'] ) ? ' rel="nofollow"' : '';
					$one_set .= '<a class="charity-marquee__item charity-marquee__item--image" href="' . esc_url( $item['link']['url'] ) . '"' . $target . $nofollow . '>' . $img . '</a>';
				} else {
					$one_set .= '<span class="charity-marquee__item charity-marquee__item--image">' . $img . '</span>';
				}
			}
		} else {
			$items     = (array) ( $s['text_items'] ?? [] );
			$show_sep  = 'yes' === ( $s['show_separator'] ?? '' );
			$sep_char  = $s['separator_char'] ?? '•';
			$count     = count( $items );
			foreach ( $items as $i => $item ) {
				$text = $item['text'] ?? '';
				if ( '' === trim( wp_strip_all_tags( $text ) ) ) {
					continue;
				}
				if ( ! empty( $item['link']['url'] ) ) {
					$target = ! empty( $item['link']['is_external'] ) ? ' target="_blank"' : '';
					$nofollow = ! empty( $item['link']['nofollow'] ) ? ' rel="nofollow"' : '';
					$one_set .= '<a class="charity-marquee__item" href="' . esc_url( $item['link']['url'] ) . '"' . $target . $nofollow . '>' . esc_html( $text ) . '</a>';
				} else {
					$one_set .= '<span class="charity-marquee__item">' . esc_html( $text ) . '</span>';
				}
				if ( $show_sep && '' !== $sep_char && $i < $count - 1 ) {
					$one_set .= '<span class="charity-marquee__sep" aria-hidden="true">' . esc_html( $sep_char ) . '</span>';
				}
			}
		}

		if ( '' === $one_set ) {
			return;
		}

		$duration       = isset( $s['speed']['size'] ) && $s['speed']['size'] ? (float) $s['speed']['size'] : 25;
		$direction      = 'right' === ( $s['direction'] ?? 'left' ) ? 'right' : 'left';
		$pause_class    = 'yes' === ( $s['pause_on_hover'] ?? '' ) ? ' charity-marquee--pause' : '';
		$fade_class     = 'yes' === ( $s['edge_fade'] ?? '' ) ? ' charity-marquee--fade' : '';
		$wrapper_style  = 'style="--charity-marquee-duration:' . esc_attr( $duration ) . 's;"';
		?>
		<div class="charity-marquee charity-marquee--<?php echo esc_attr( $direction ); ?><?php echo esc_attr( $pause_class . $fade_class ); ?>" <?php echo $wrapper_style; // phpcs:ignore WordPress.Security.EscapeOutput -- esc_attr()'d above. ?>>
			<div class="charity-marquee__track">
				<div class="charity-marquee__set"><?php echo $one_set; // phpcs:ignore WordPress.Security.EscapeOutput -- built from esc_html()/esc_url() pieces above. ?></div>
				<div class="charity-marquee__set" aria-hidden="true"><?php echo $one_set; // phpcs:ignore WordPress.Security.EscapeOutput -- built from esc_html()/esc_url() pieces above. ?></div>
			</div>
		</div>
		<?php
	}
}
