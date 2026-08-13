<?php
/**
 * Elementor Widget: Impact Counter
 *
 * A single icon + animated number + label — counts up from 0 when it
 * scrolls into view (assets/js/impact-counter.js, IntersectionObserver).
 * A per-page counterpart to the site-wide Impact Stats bar in Customizer
 * → Fundraising, for dropping a stat anywhere (e.g. 3-4 side by side
 * using Elementor's own columns).
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Typography;

class Charity_Widget_Impact_Counter extends Widget_Base {

	public function get_name()       { return 'charity_impact_counter'; }
	public function get_title()      { return __( 'Impact Counter', 'charity' ); }
	public function get_icon()       { return 'eicon-counter'; }
	public function get_categories() { return [ 'charity-fundraising' ]; }
	public function get_keywords()   { return [ 'counter', 'stat', 'number', 'impact', 'animation', 'charity' ]; }

	public function get_style_depends()  { return [ 'charity-impact-counter' ]; }
	public function get_script_depends() { return [ 'charity-impact-counter' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT ═══════════════ */
		$this->start_controls_section( 'section_content', [
			'label' => __( 'Content', 'charity' ),
		] );

		$this->add_control( 'icon', [
			'label'   => __( 'Icon', 'charity' ),
			'type'    => Controls_Manager::ICONS,
			'default' => [ 'value' => 'fas fa-hand-holding-heart', 'library' => 'fa-solid' ],
		] );

		$this->add_control( 'number', [
			'label'       => __( 'Number', 'charity' ),
			'type'        => Controls_Manager::NUMBER,
			'default'     => 1000,
			'min'         => 0,
			'dynamic'     => [ 'active' => true ],
		] );

		$this->add_control( 'prefix', [
			'label'   => __( 'Prefix', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => '',
			'placeholder' => '$',
		] );

		$this->add_control( 'suffix', [
			'label'   => __( 'Suffix', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => '+',
		] );

		$this->add_control( 'label', [
			'label'   => __( 'Label', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Meals Served', 'charity' ),
			'dynamic' => [ 'active' => true ],
		] );

		$this->add_control( 'duration', [
			'label'       => __( 'Count-Up Duration (ms)', 'charity' ),
			'type'        => Controls_Manager::NUMBER,
			'default'     => 1600,
			'min'         => 200,
			'max'         => 5000,
			'step'        => 100,
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE ═══════════════ */
		$this->start_controls_section( 'section_style', [
			'label' => __( 'Style', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'align', [
			'label'     => __( 'Alignment', 'charity' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'flex-start' => [ 'title' => __( 'Left', 'charity' ), 'icon' => 'eicon-text-align-left' ],
				'center'     => [ 'title' => __( 'Center', 'charity' ), 'icon' => 'eicon-text-align-center' ],
				'flex-end'   => [ 'title' => __( 'Right', 'charity' ), 'icon' => 'eicon-text-align-right' ],
			],
			'default'   => 'center',
			'selectors' => [ '{{WRAPPER}} .charity-impact-counter' => 'align-items: {{VALUE}}; text-align: {{VALUE}};' ],
		] );

		$this->add_control( 'icon_color', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#e8722c',
			'selectors' => [
				'{{WRAPPER}} .charity-impact-counter__icon'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-impact-counter__icon svg' => 'fill: {{VALUE}};',
			],
		] );

		$this->add_responsive_control( 'icon_size', [
			'label'      => __( 'Icon Size', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 10, 'max' => 80 ] ],
			'default'    => [ 'size' => 32, 'unit' => 'px' ],
			'selectors'  => [
				'{{WRAPPER}} .charity-impact-counter__icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-impact-counter__icon i'   => 'font-size: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_control( 'number_color', [
			'label'     => __( 'Number Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d1d1f',
			'selectors' => [ '{{WRAPPER}} .charity-impact-counter__number' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'number_typography',
			'label'    => __( 'Number Typography', 'charity' ),
			'selector' => '{{WRAPPER}} .charity-impact-counter__number',
			'fields_options' => [
				'font_size' => [ 'default' => [ 'unit' => 'px', 'size' => 40 ] ],
				'font_weight' => [ 'default' => '700' ],
			],
		] );

		$this->add_control( 'label_color', [
			'label'     => __( 'Label Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#6e6e73',
			'selectors' => [ '{{WRAPPER}} .charity-impact-counter__label' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'label_typography',
			'label'    => __( 'Label Typography', 'charity' ),
			'selector' => '{{WRAPPER}} .charity-impact-counter__label',
		] );

		$this->add_responsive_control( 'gap', [
			'label'      => __( 'Gap', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => [ 'size' => 8, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-impact-counter' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$icon_html = '';
		if ( ! empty( $s['icon']['value'] ) ) {
			ob_start();
			Icons_Manager::render_icon( $s['icon'], [ 'aria-hidden' => 'true' ] );
			$icon_html = ob_get_clean();
		}

		$number   = is_numeric( $s['number'] ) ? (float) $s['number'] : 0;
		$duration = ! empty( $s['duration'] ) ? (int) $s['duration'] : 1600;
		?>
		<div class="charity-impact-counter"
			data-target="<?php echo esc_attr( $number ); ?>"
			data-duration="<?php echo esc_attr( $duration ); ?>"
			data-prefix="<?php echo esc_attr( $s['prefix'] ); ?>"
			data-suffix="<?php echo esc_attr( $s['suffix'] ); ?>">
			<?php if ( $icon_html ) : ?>
				<span class="charity-impact-counter__icon"><?php echo $icon_html; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered via Icons_Manager above. ?></span>
			<?php endif; ?>
			<span class="charity-impact-counter__number">
				<span class="charity-impact-counter__prefix"><?php echo esc_html( $s['prefix'] ); ?></span><span class="charity-impact-counter__value">0</span><span class="charity-impact-counter__suffix"><?php echo esc_html( $s['suffix'] ); ?></span>
			</span>
			<?php if ( ! empty( $s['label'] ) ) : ?>
				<span class="charity-impact-counter__label"><?php echo esc_html( $s['label'] ); ?></span>
			<?php endif; ?>
		</div>
		<?php
	}
}
