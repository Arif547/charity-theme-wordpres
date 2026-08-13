<?php
/**
 * Elementor Widget: Rotating Text Badge
 *
 * Circular text ("SHOP NOW · ...") spinning around a center icon —
 * pure CSS animation on an SVG textPath. Text can be one string repeated
 * N times or a list of different strings.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

class Charity_Widget_Rotating_Text extends Widget_Base {

	public function get_name()       { return 'charity_rotating_text'; }
	public function get_title()      { return __( 'Rotating Text Badge', 'charity' ); }
	public function get_icon()       { return 'eicon-circle'; }
	public function get_categories() { return [ 'charity-content' ]; }
	public function get_keywords()   { return [ 'rotating', 'circular', 'text', 'badge', 'spin', 'marquee', 'charity' ]; }

	public function get_style_depends() { return [ 'charity-rotating-text' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT ═══════════════ */
		$this->start_controls_section( 'section_content', [
			'label' => __( 'Content', 'charity' ),
		] );

		$this->add_control( 'text_mode', [
			'label'   => __( 'Text Mode', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'repeat' => __( 'One Text — Repeated', 'charity' ),
				'list'   => __( 'Multiple Texts', 'charity' ),
			],
			'default' => 'repeat',
		] );

		$this->add_control( 'text', [
			'label'     => __( 'Text', 'charity' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'Shop Now', 'charity' ),
			'condition' => [ 'text_mode' => 'repeat' ],
		] );

		$this->add_control( 'repeat_count', [
			'label'     => __( 'Repeat Times', 'charity' ),
			'type'      => Controls_Manager::NUMBER,
			'min'       => 1,
			'max'       => 10,
			'default'   => 3,
			'condition' => [ 'text_mode' => 'repeat' ],
		] );

		$repeater = new Repeater();
		$repeater->add_control( 'item_text', [
			'label'   => __( 'Text', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Shop Now', 'charity' ),
		] );

		$this->add_control( 'texts', [
			'label'       => __( 'Texts', 'charity' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'default'     => [
				[ 'item_text' => __( 'Shop Now', 'charity' ) ],
				[ 'item_text' => __( 'Get Started', 'charity' ) ],
			],
			'title_field' => '{{{ item_text }}}',
			'condition'   => [ 'text_mode' => 'list' ],
		] );

		$this->add_control( 'separator', [
			'label'       => __( 'Separator', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => '',
			'placeholder' => __( 'e.g. • or ✦ (optional)', 'charity' ),
			'description' => __( 'Placed between the texts on the circle.', 'charity' ),
		] );

		$this->add_control( 'text_gap', [
			'label'       => __( 'Gap Between Texts', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => [ 'px' => [ 'min' => 1, 'max' => 20 ] ],
			'default'     => [ 'size' => 3 ],
			'description' => __( 'Spacing between the texts on the circle (space characters).', 'charity' ),
		] );

		$this->add_control( 'center_icon', [
			'label'       => __( 'Center Icon', 'charity' ),
			'type'        => Controls_Manager::ICONS,
			'description' => __( 'Leave empty to use the default star icon.', 'charity' ),
		] );

		$this->add_control( 'link', [
			'label'       => __( 'Link', 'charity' ),
			'type'        => Controls_Manager::URL,
			'placeholder' => 'https://…',
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Animation ═══════════════ */
		$this->start_controls_section( 'section_animation', [
			'label' => __( 'Animation', 'charity' ),
		] );

		$this->add_control( 'speed', [
			'label'       => __( 'Rotation Speed (seconds)', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => [ 'px' => [ 'min' => 3, 'max' => 60 ] ],
			'default'     => [ 'size' => 15 ],
			'description' => __( 'Seconds per full rotation — higher is slower.', 'charity' ),
			'selectors'   => [ '{{WRAPPER}} .charity-rotext__ring' => 'animation-duration: {{SIZE}}s;' ],
		] );

		$this->add_control( 'direction', [
			'label'   => __( 'Direction', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'normal'  => __( 'Clockwise', 'charity' ),
				'reverse' => __( 'Counter-clockwise', 'charity' ),
			],
			'default'   => 'normal',
			'selectors' => [ '{{WRAPPER}} .charity-rotext__ring' => 'animation-direction: {{VALUE}};' ],
		] );

		$this->add_control( 'pause_on_hover', [
			'label'        => __( 'Pause on Hover', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->add_control( 'spin_icon', [
			'label'        => __( 'Icon Rotates Too', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'description'  => __( 'Off = only the text ring spins, center icon stays still.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Badge ═══════════════ */
		$this->start_controls_section( 'section_style_badge', [
			'label' => __( 'Badge', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'align', [
			'label'     => __( 'Alignment', 'charity' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start' => [ 'title' => __( 'Left', 'charity' ),   'icon' => 'eicon-h-align-left' ],
				'center'     => [ 'title' => __( 'Center', 'charity' ), 'icon' => 'eicon-h-align-center' ],
				'flex-end'   => [ 'title' => __( 'Right', 'charity' ),  'icon' => 'eicon-h-align-right' ],
			],
			'default'   => 'center',
			'selectors' => [ '{{WRAPPER}} .charity-rotext-wrap' => 'justify-content: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'size', [
			'label'       => __( 'Badge Size', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', '%', 'custom' ],
			'range'       => [
				'px' => [ 'min' => 80, 'max' => 500 ],
				'%'  => [ 'min' => 10, 'max' => 100 ],
			],
			'default'     => [ 'unit' => 'px', 'size' => 180 ],
			'description' => __( '% is relative to the column width. Custom accepts values like clamp(120px, 20vw, 260px).', 'charity' ),
			'selectors'   => [ '{{WRAPPER}} .charity-rotext' => 'width: {{SIZE}}{{UNIT}}; height: auto; aspect-ratio: 1 / 1;' ],
		] );

		$this->add_control( 'bg_color', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#f2f2f2',
			'selectors' => [ '{{WRAPPER}} .charity-rotext' => 'background: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'badge_border',
			'selector' => '{{WRAPPER}} .charity-rotext',
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'badge_shadow',
			'selector' => '{{WRAPPER}} .charity-rotext',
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
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-rotext__ring text' => 'fill: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'text_typo',
			'selector' => '{{WRAPPER}} .charity-rotext__ring text',
		] );

		$this->add_responsive_control( 'text_radius', [
			'label'       => __( 'Text Distance From Center (%)', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => [ 'px' => [ 'min' => 55, 'max' => 95 ] ],
			'default'     => [ 'size' => 76 ],
			'description' => __( 'How close the text sits to the badge edge.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Center Icon ═══════════════ */
		$this->start_controls_section( 'section_style_icon', [
			'label' => __( 'Center Icon', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'icon_size', [
			'label'      => __( 'Icon Size', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%', 'custom' ],
			'range'      => [
				'px' => [ 'min' => 12, 'max' => 120 ],
				'%'  => [ 'min' => 10, 'max' => 100 ],
			],
			'default'    => [ 'unit' => 'px', 'size' => 34 ],
			'selectors'  => [
				'{{WRAPPER}} .charity-rotext__icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-rotext__icon i'   => 'font-size: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_control( 'icon_color', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [
				// Color on the wrapper so fill/stroke="currentColor" SVGs inherit it
				'{{WRAPPER}} .charity-rotext__icon'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-rotext__icon svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
				'{{WRAPPER}} .charity-rotext__icon i'   => 'color: {{VALUE}};',
			],
		] );

		$this->add_control( 'icon_bg', [
			'label'     => __( 'Icon Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(255,255,255,0)',
			'selectors' => [ '{{WRAPPER}} .charity-rotext__icon' => 'background: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'icon_box', [
			'label'       => __( 'Icon Box Size', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', '%', 'custom' ],
			'range'       => [
				'px' => [ 'min' => 20, 'max' => 200 ],
				'%'  => [ 'min' => 10, 'max' => 90 ],
			],
			'description' => __( 'The circle behind the icon (visible when a background is set). % is relative to the badge.', 'charity' ),
			'selectors'   => [ '{{WRAPPER}} .charity-rotext__icon' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'icon_radius', [
			'label'      => __( 'Icon Box Radius', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%', 'custom' ],
			'range'      => [
				'px' => [ 'min' => 0, 'max' => 100 ],
				'%'  => [ 'min' => 0, 'max' => 50 ],
			],
			'default'    => [ 'unit' => 'px', 'size' => 100 ],
			'selectors'  => [ '{{WRAPPER}} .charity-rotext__icon' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	private function render_icon_or_default( $icon_setting, $default_svg ) {
		if ( ! empty( $icon_setting['value'] ) ) {
			Icons_Manager::render_icon( $icon_setting, [ 'aria-hidden' => 'true' ] );
		} else {
			echo $default_svg; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG
		}
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		// Build the circular string
		$parts = [];
		if ( 'list' === ( $s['text_mode'] ?? 'repeat' ) ) {
			foreach ( (array) ( $s['texts'] ?? [] ) as $row ) {
				$t = trim( (string) ( $row['item_text'] ?? '' ) );
				if ( '' !== $t ) {
					$parts[] = $t;
				}
			}
		} else {
			$t = trim( (string) ( $s['text'] ?? '' ) );
			$count = max( 1, intval( $s['repeat_count'] ?: 3 ) );
			if ( '' !== $t ) {
				$parts = array_fill( 0, $count, $t );
			}
		}

		if ( empty( $parts ) ) {
			if ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div style="padding:24px;text-align:center;border:1px dashed #cbd5e1;border-radius:12px;color:#64748b;">'
					. esc_html__( 'Add some text for the rotating badge.', 'charity' ) . '</div>';
			}
			return;
		}

		$sep   = trim( (string) ( $s['separator'] ?? '' ) );
		$gap_n = max( 1, intval( $s['text_gap']['size'] ?? 3 ) );
		$sp    = str_repeat( ' ', $gap_n );
		$glue  = $sep ? $sp . $sep . $sp : $sp;
		// Trailing glue keeps the spacing even where the circle closes
		$circle_text = implode( $glue, $parts ) . $glue;

		// Text path radius (viewBox is 200×200, center 100,100)
		$radius_pct = intval( ( $s['text_radius']['size'] ?? 76 ) ?: 76 );
		$radius_pct = min( 95, max( 55, $radius_pct ) );
		$r = round( $radius_pct * 0.01 * 100 ); // percent of the 100-unit half-size

		$uid = 'charity-rotext-path-' . $this->get_id();

		$default_icon = '<svg viewBox="0 0 24 24" width="34" height="34"><path d="M12 2.5l2.6 6.2 6.7.5-5.1 4.4 1.6 6.6L12 16.8 6.2 20.2l1.6-6.6-5.1-4.4 6.7-.5z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>';

		$classes = 'charity-rotext'
			. ( 'yes' === ( $s['pause_on_hover'] ?? 'yes' ) ? ' charity-rotext--pause' : '' )
			. ( 'yes' === ( $s['spin_icon'] ?? '' ) ? ' charity-rotext--spin-icon' : '' );

		$link_url = $s['link']['url'] ?? '';
		if ( $link_url ) {
			$this->add_link_attributes( 'badge_link', $s['link'] );
		}
		?>
		<div class="charity-rotext-wrap">
			<?php if ( $link_url ) : ?>
				<a class="<?php echo esc_attr( $classes ); ?>" <?php echo $this->get_render_attribute_string( 'badge_link' ); // phpcs:ignore ?>>
			<?php else : ?>
				<div class="<?php echo esc_attr( $classes ); ?>">
			<?php endif; ?>

				<svg class="charity-rotext__ring" viewBox="0 0 200 200" aria-hidden="true">
					<defs>
						<path id="<?php echo esc_attr( $uid ); ?>"
						      d="M 100,100 m -<?php echo esc_attr( $r ); ?>,0 a <?php echo esc_attr( $r ); ?>,<?php echo esc_attr( $r ); ?> 0 1,1 <?php echo esc_attr( $r * 2 ); ?>,0 a <?php echo esc_attr( $r ); ?>,<?php echo esc_attr( $r ); ?> 0 1,1 -<?php echo esc_attr( $r * 2 ); ?>,0"/>
					</defs>
					<text xml:space="preserve"><textPath href="#<?php echo esc_attr( $uid ); ?>" xlink:href="#<?php echo esc_attr( $uid ); ?>"><?php echo esc_html( $circle_text ); ?></textPath></text>
				</svg>

				<span class="charity-rotext__icon" aria-hidden="true">
					<?php $this->render_icon_or_default( $s['center_icon'] ?? [], $default_icon ); ?>
				</span>

			<?php echo $link_url ? '</a>' : '</div>'; ?>
		</div>
		<?php
	}
}
