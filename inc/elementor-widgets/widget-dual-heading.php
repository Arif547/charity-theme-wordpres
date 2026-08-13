<?php
/**
 * Elementor Widget: Dual-Color Heading
 *
 * A single heading built from multiple text segments, each with its own
 * optional color/weight override — e.g. "Explore the [World] With Us"
 * where "World" is picked out in the brand color. Not tour-specific and
 * not something Elementor's free Heading widget can do (it's one solid
 * color for the whole string), so it stands on its own as a generic
 * page-building block.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Text_Shadow;

class Charity_Widget_Dual_Heading extends Widget_Base {

	public function get_name()       { return 'charity_dual_heading'; }
	public function get_title()      { return __( 'Dual-Color Heading', 'charity' ); }
	public function get_icon()       { return 'eicon-t-letter-bold'; }
	public function get_categories() { return [ 'charity-content' ]; }
	public function get_keywords()   { return [ 'heading', 'title', 'multicolor', 'color', 'highlight', 'text', 'charity' ]; }
	public function get_style_depends() { return [ 'charity-dual-heading' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT ═══════════════ */
		$this->start_controls_section( 'section_content', [
			'label' => __( 'Heading', 'charity' ),
		] );

		$this->add_control( 'heading_tag', [
			'label'   => __( 'HTML Tag', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [ 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'div' => 'div', 'span' => 'span' ],
			'default' => 'h2',
		] );

		$repeater = new Repeater();

		$repeater->add_control( 'text', [
			'label'       => __( 'Text', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => __( 'Text part', 'charity' ),
			'label_block' => true,
			'dynamic'     => [ 'active' => true ],
		] );

		$repeater->add_control( 'color', [
			'label'       => __( 'Color', 'charity' ),
			'type'        => Controls_Manager::COLOR,
			'description' => __( 'Leave empty to use the default heading color below.', 'charity' ),
		] );

		$repeater->add_control( 'bold', [
			'label'        => __( 'Bold', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
		] );

		$repeater->add_control( 'newline_before', [
			'label'        => __( 'Start On New Line', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'description'  => __( 'Break onto its own line before this part.', 'charity' ),
		] );

		$this->add_control( 'parts', [
			'label'       => __( 'Text Parts', 'charity' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'default'     => [
				[ 'text' => __( 'Built for ', 'charity' ), 'color' => '', 'bold' => '' ],
				[ 'text' => __( 'Everyone', 'charity' ), 'color' => '#1a1a1a', 'bold' => 'yes' ],
				[ 'text' => __( ' Like You', 'charity' ), 'color' => '', 'bold' => '' ],
			],
			'title_field' => '{{{ text }}}',
			'separator'   => 'before',
		] );

		$this->add_control( 'subheading', [
			'label'       => __( 'Subheading', 'charity' ),
			'type'        => Controls_Manager::TEXTAREA,
			'placeholder' => __( 'Optional line under the heading…', 'charity' ),
			'separator'   => 'before',
			'dynamic'     => [ 'active' => true ],
		] );

		$this->add_responsive_control( 'align', [
			'label'     => __( 'Alignment', 'charity' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'left'   => [ 'title' => __( 'Left', 'charity' ),   'icon' => 'eicon-text-align-left' ],
				'center' => [ 'title' => __( 'Center', 'charity' ), 'icon' => 'eicon-text-align-center' ],
				'right'  => [ 'title' => __( 'Right', 'charity' ),  'icon' => 'eicon-text-align-right' ],
			],
			'selectors' => [ '{{WRAPPER}} .charity-dual-heading' => 'text-align: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Heading ═══════════════ */
		$this->start_controls_section( 'section_style_heading', [
			'label' => __( 'Heading', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'default_color', [
			'label'     => __( 'Default Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-dual-heading__title' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'title_typo',
			'selector'       => '{{WRAPPER}} .charity-dual-heading__title',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 40 ] ],
				'font_weight' => [ 'default' => '700' ],
			],
		] );

		$this->add_group_control( Group_Control_Text_Shadow::get_type(), [
			'name'     => 'title_shadow',
			'selector' => '{{WRAPPER}} .charity-dual-heading__title',
		] );

		$this->add_responsive_control( 'title_margin', [
			'label'      => __( 'Margin', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', 'rem', '%' ],
			'selectors'  => [ '{{WRAPPER}} .charity-dual-heading__title' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Subheading ═══════════════ */
		$this->start_controls_section( 'section_style_sub', [
			'label'     => __( 'Subheading', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'subheading!' => '' ],
		] );

		$this->add_control( 'sub_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'selectors' => [ '{{WRAPPER}} .charity-dual-heading__sub' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'sub_typo',
			'selector' => '{{WRAPPER}} .charity-dual-heading__sub',
		] );

		$this->add_responsive_control( 'sub_gap', [
			'label'     => __( 'Gap From Heading', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 12 ],
			'selectors' => [ '{{WRAPPER}} .charity-dual-heading__sub' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$tag = in_array( $s['heading_tag'], [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span' ], true ) ? $s['heading_tag'] : 'h2';

		$parts_html = '';
		foreach ( (array) $s['parts'] as $part ) {
			$text = isset( $part['text'] ) ? $part['text'] : '';
			if ( '' === trim( wp_strip_all_tags( $text ) ) ) {
				continue;
			}
			$style = '';
			if ( ! empty( $part['color'] ) ) {
				$style .= 'color:' . esc_attr( $part['color'] ) . ';';
			}
			if ( 'yes' === ( $part['bold'] ?? '' ) ) {
				$style .= 'font-weight:700;';
			}
			$break = ( 'yes' === ( $part['newline_before'] ?? '' ) ) ? '<br>' : '';
			$parts_html .= $break . '<span class="charity-dual-heading__part"' . ( $style ? ' style="' . $style . '"' : '' ) . '>' . esc_html( $text ) . '</span>';
		}

		if ( '' === $parts_html ) {
			return;
		}
		?>
		<div class="charity-dual-heading">
			<<?php echo esc_attr( $tag ); ?> class="charity-dual-heading__title"><?php echo $parts_html; // phpcs:ignore WordPress.Security.EscapeOutput -- built from esc_html()/esc_attr() pieces above. ?></<?php echo esc_attr( $tag ); ?>>
			<?php if ( ! empty( $s['subheading'] ) ) : ?>
				<div class="charity-dual-heading__sub"><?php echo esc_html( $s['subheading'] ); ?></div>
			<?php endif; ?>
		</div>
		<?php
	}
}
