<?php
/**
 * Elementor Widget: Accordion (Custom Icons)
 *
 * Works like Elementor's Accordion, plus each item can have its own
 * custom icon before the title. Smooth CSS-grid open/close animation.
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

class Charity_Widget_Accordion extends Widget_Base {

	public function get_name()       { return 'charity_accordion'; }
	public function get_title()      { return __( 'Accordion (Custom Icons)', 'charity' ); }
	public function get_icon()       { return 'eicon-accordion'; }
	public function get_categories() { return [ 'charity-content' ]; }
	public function get_keywords()   { return [ 'accordion', 'toggle', 'faq', 'collapse', 'icon', 'charity' ]; }

	public function get_style_depends()  { return [ 'charity-accordion' ]; }
	public function get_script_depends() { return [ 'charity-accordion' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT: Items ═══════════════ */
		$this->start_controls_section( 'section_items', [
			'label' => __( 'Items', 'charity' ),
		] );

		$repeater = new Repeater();

		$repeater->add_control( 'item_icon', [
			'label'       => __( 'Title Icon', 'charity' ),
			'type'        => Controls_Manager::ICONS,
			'description' => __( 'Custom icon for this item — leave empty for no icon.', 'charity' ),
		] );

		$repeater->add_control( 'item_title', [
			'label'       => __( 'Title', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => __( 'Accordion Title', 'charity' ),
			'label_block' => true,
		] );

		$repeater->add_control( 'item_content', [
			'label'   => __( 'Content', 'charity' ),
			'type'    => Controls_Manager::WYSIWYG,
			'default' => __( 'Accordion content goes here. You can use rich text, images and links.', 'charity' ),
		] );

		$repeater->add_control( 'item_default_open', [
			'label'        => __( 'Open by Default', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'description'  => __( 'Turn on "Allow Multiple Open" below to have more than one item start open at once and stay independent.', 'charity' ),
		] );

		$this->add_control( 'items', [
			'label'       => __( 'Accordion Items', 'charity' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'default'     => [
				[ 'item_title' => __( 'What is included?', 'charity' ) ],
				[ 'item_title' => __( 'How do I place an order?', 'charity' ) ],
				[ 'item_title' => __( 'Can I cancel my order?', 'charity' ) ],
			],
			'title_field' => '{{{ item_title }}}',
		] );

		$this->add_control( 'title_tag', [
			'label'   => __( 'Title HTML Tag', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'h2'  => 'H2', 'h3' => 'H3', 'h4' => 'H4',
				'h5'  => 'H5', 'h6' => 'H6', 'div' => 'div',
			],
			'default' => 'h4',
		] );

		$this->add_control( 'first_open', [
			'label'        => __( 'First Item Open by Default', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'description'  => __( 'To open more than just the first item by default, use each item\'s own "Open by Default" switch above instead.', 'charity' ),
		] );

		$this->add_control( 'multiple', [
			'label'        => __( 'Allow Multiple Open', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'description'  => __( 'Off = opening one item closes the others (classic accordion).', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Indicator ═══════════════ */
		$this->start_controls_section( 'section_indicator', [
			'label' => __( 'Indicator Icon', 'charity' ),
		] );

		$this->add_control( 'ind_icon', [
			'label'       => __( 'Closed Icon', 'charity' ),
			'type'        => Controls_Manager::ICONS,
			'description' => __( 'Leave empty to use the default chevron / minus pair.', 'charity' ),
		] );

		$this->add_control( 'ind_icon_active', [
			'label' => __( 'Open Icon', 'charity' ),
			'type'  => Controls_Manager::ICONS,
		] );

		$this->add_control( 'ind_position', [
			'label'   => __( 'Position', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'right' => __( 'Right', 'charity' ),
				'left'  => __( 'Left', 'charity' ),
			],
			'default' => 'right',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Accordion ═══════════════ */
		$this->start_controls_section( 'section_style_acc', [
			'label' => __( 'Accordion', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'items_gap', [
			'label'     => __( 'Gap Between Items', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 12 ],
			'selectors' => [ '{{WRAPPER}} .charity-acc' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'           => 'item_border',
			'selector'       => '{{WRAPPER}} .charity-acc__item',
			'fields_options' => [
				'border' => [ 'default' => 'solid' ],
				'width'  => [ 'default' => [ 'top' => 1, 'right' => 1, 'bottom' => 1, 'left' => 1, 'unit' => 'px', 'isLinked' => true ] ],
				'color'  => [ 'default' => '#e5e7eb' ],
			],
		] );

		$this->add_responsive_control( 'item_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'size_units'=> [ 'px', '%', 'custom' ],
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'unit' => 'px', 'size' => 12 ],
			'selectors' => [ '{{WRAPPER}} .charity-acc__item' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'item_border_active', [
			'label'     => __( 'Border Color (Open)', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1e5c3a',
			'selectors' => [ '{{WRAPPER}} .charity-acc__item.is-open' => 'border-color: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Title ═══════════════ */
		$this->start_controls_section( 'section_style_title', [
			'label' => __( 'Title', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->start_controls_tabs( 'title_tabs' );

		$this->start_controls_tab( 'title_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );
		$this->add_control( 'title_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-acc__title' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'title_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-acc__title-text' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'item_icon_color', [
			'label'     => __( 'Title Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1e5c3a',
			'selectors' => [
				'{{WRAPPER}} .charity-acc__item-icon'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-acc__item-icon svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
				'{{WRAPPER}} .charity-acc__item-icon i'   => 'color: {{VALUE}};',
			],
		] );
		$this->add_control( 'ind_color', [
			'label'     => __( 'Indicator Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#64748b',
			'selectors' => [
				'{{WRAPPER}} .charity-acc__indicator'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-acc__indicator svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
				'{{WRAPPER}} .charity-acc__indicator i'   => 'color: {{VALUE}};',
			],
		] );
		$this->end_controls_tab();

		$this->start_controls_tab( 'title_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );
		$this->add_control( 'title_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-acc__title:hover' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'title_color_hover', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-acc__title:hover .charity-acc__title-text' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->start_controls_tab( 'title_tab_active', [ 'label' => __( 'Open', 'charity' ) ] );
		$this->add_control( 'title_bg_active', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#f0faf4',
			'selectors' => [ '{{WRAPPER}} .charity-acc__item.is-open .charity-acc__title' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'title_color_active', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-acc__item.is-open .charity-acc__title-text' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'item_icon_color_active', [
			'label'     => __( 'Title Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [
				'{{WRAPPER}} .charity-acc__item.is-open .charity-acc__item-icon'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-acc__item.is-open .charity-acc__item-icon svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
				'{{WRAPPER}} .charity-acc__item.is-open .charity-acc__item-icon i'   => 'color: {{VALUE}};',
			],
		] );
		$this->add_control( 'ind_color_active', [
			'label'     => __( 'Indicator Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1e5c3a',
			'selectors' => [
				'{{WRAPPER}} .charity-acc__item.is-open .charity-acc__indicator'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-acc__item.is-open .charity-acc__indicator svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
				'{{WRAPPER}} .charity-acc__item.is-open .charity-acc__indicator i'   => 'color: {{VALUE}};',
			],
		] );
		$this->add_responsive_control( 'title_padding_active', [
			'label'       => __( 'Padding', 'charity' ),
			'type'        => Controls_Manager::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'description' => __( 'Optional — e.g. 16px normally but 12px bottom when open. Transitions smoothly.', 'charity' ),
			'selectors'   => [ '{{WRAPPER}} .charity-acc__item.is-open .charity-acc__title' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'      => 'title_typo',
			'label'     => __( 'Typography', 'charity' ),
			'selector'  => '{{WRAPPER}} .charity-acc__title-text',
			'separator' => 'before',
		] );

		$this->add_responsive_control( 'title_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => [ 'top' => 16, 'right' => 20, 'bottom' => 16, 'left' => 20, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-acc__title' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'item_icon_size', [
			'label'     => __( 'Title Icon Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'size_units'=> [ 'px', 'custom' ],
			'range'     => [ 'px' => [ 'min' => 10, 'max' => 48 ] ],
			'default'   => [ 'unit' => 'px', 'size' => 20 ],
			'selectors' => [
				'{{WRAPPER}} .charity-acc__item-icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-acc__item-icon i'   => 'font-size: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'item_icon_gap', [
			'label'     => __( 'Title Icon Gap', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 12 ],
			'selectors' => [ '{{WRAPPER}} .charity-acc__title' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'ind_size', [
			'label'     => __( 'Indicator Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'size_units'=> [ 'px', 'custom' ],
			'range'     => [ 'px' => [ 'min' => 10, 'max' => 40 ] ],
			'default'   => [ 'unit' => 'px', 'size' => 18 ],
			'selectors' => [
				'{{WRAPPER}} .charity-acc__indicator svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-acc__indicator i'   => 'font-size: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Content ═══════════════ */
		$this->start_controls_section( 'section_style_content', [
			'label' => __( 'Content', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'content_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-acc__content' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'content_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#4b5563',
			'selectors' => [ '{{WRAPPER}} .charity-acc__content-inner' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'content_typo',
			'selector' => '{{WRAPPER}} .charity-acc__content-inner',
		] );

		$this->add_responsive_control( 'content_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => [ 'top' => 4, 'right' => 20, 'bottom' => 18, 'left' => 20, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-acc__content-inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'content_margin', [
			'label'      => __( 'Margin', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-acc__content-inner' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Divider ═══════════════ */
		$this->start_controls_section( 'section_style_divider', [
			'label' => __( 'Divider', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'divider_show', [
			'label'        => __( 'Show Divider', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'description'  => __( 'A line between the title and the content — independent of the content padding.', 'charity' ),
		] );

		$this->add_control( 'content_divider', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#e5e7eb',
			'selectors' => [ '{{WRAPPER}} .charity-acc__content-clip::before' => 'background: {{VALUE}};' ],
			'condition' => [ 'divider_show' => 'yes' ],
		] );

		$this->add_responsive_control( 'divider_height', [
			'label'     => __( 'Thickness', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 1, 'max' => 10 ] ],
			'default'   => [ 'size' => 1 ],
			'selectors' => [ '{{WRAPPER}} .charity-acc__content-clip::before' => 'height: {{SIZE}}{{UNIT}};' ],
			'condition' => [ 'divider_show' => 'yes' ],
		] );

		$this->add_responsive_control( 'divider_width', [
			'label'      => __( 'Width', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ '%', 'px', 'custom' ],
			'range'      => [
				'%'  => [ 'min' => 5, 'max' => 100 ],
				'px' => [ 'min' => 10, 'max' => 600 ],
			],
			'default'    => [ 'unit' => '%', 'size' => 100 ],
			'selectors'  => [ '{{WRAPPER}} .charity-acc__content-clip::before' => 'width: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'divider_show' => 'yes' ],
		] );

		$this->add_responsive_control( 'divider_align', [
			'label'   => __( 'Alignment', 'charity' ),
			'type'    => Controls_Manager::CHOOSE,
			'options' => [
				'left'   => [ 'title' => __( 'Left', 'charity' ),   'icon' => 'eicon-h-align-left' ],
				'center' => [ 'title' => __( 'Center', 'charity' ), 'icon' => 'eicon-h-align-center' ],
				'right'  => [ 'title' => __( 'Right', 'charity' ),  'icon' => 'eicon-h-align-right' ],
			],
			'default' => 'left',
			'selectors_dictionary' => [
				'left'   => 'margin-left: 0; margin-right: auto;',
				'center' => 'margin-left: auto; margin-right: auto;',
				'right'  => 'margin-left: auto; margin-right: 0;',
			],
			'selectors' => [ '{{WRAPPER}} .charity-acc__content-clip::before' => '{{VALUE}}' ],
			'condition' => [ 'divider_show' => 'yes' ],
		] );

		$this->add_responsive_control( 'divider_side_offset', [
			'label'       => __( 'Side Offset', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px', '%', 'custom' ],
			'range'       => [
				'px' => [ 'min' => 0, 'max' => 60 ],
				'%'  => [ 'min' => 0, 'max' => 40 ],
			],
			'description' => __( 'Indent from the left/right edges (e.g. match the content padding).', 'charity' ),
			'selectors'   => [ '{{WRAPPER}} .charity-acc__content-clip' => 'padding-left: {{SIZE}}{{UNIT}}; padding-right: {{SIZE}}{{UNIT}};' ],
			'condition'   => [ 'divider_show' => 'yes' ],
		] );

		$this->add_responsive_control( 'divider_gap_bottom', [
			'label'       => __( 'Gap Below Divider', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'description' => __( 'Space between the divider and the content below it.', 'charity' ),
			'selectors'   => [ '{{WRAPPER}} .charity-acc__content-clip::before' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
			'condition'   => [ 'divider_show' => 'yes' ],
		] );

		$this->add_responsive_control( 'divider_gap_top', [
			'label'     => __( 'Gap Above Divider', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'selectors' => [ '{{WRAPPER}} .charity-acc__content-clip::before' => 'margin-top: {{SIZE}}{{UNIT}};' ],
			'condition' => [ 'divider_show' => 'yes' ],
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
		$s     = $this->get_settings_for_display();
		$items = (array) ( $s['items'] ?? [] );
		if ( empty( $items ) ) {
			return;
		}

		$tag = $s['title_tag'] ?? 'h4';
		if ( ! in_array( $tag, [ 'h2', 'h3', 'h4', 'h5', 'h6', 'div' ], true ) ) {
			$tag = 'h4';
		}

		$first_open = 'yes' === ( $s['first_open'] ?? 'yes' );
		$multiple   = 'yes' === ( $s['multiple'] ?? '' );
		$ind_pos    = ( 'left' === ( $s['ind_position'] ?? 'right' ) ) ? 'left' : 'right';

		$default_closed = '<svg viewBox="0 0 24 24" width="18" height="18"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		$default_open   = '<svg viewBox="0 0 24 24" width="18" height="18"><path d="M5 12h14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>';
		?>
		<div class="charity-acc charity-acc--ind-<?php echo esc_attr( $ind_pos ); ?><?php echo ( 'yes' === ( $s['divider_show'] ?? '' ) ) ? ' charity-acc--divider' : ''; ?>" data-multiple="<?php echo $multiple ? 'yes' : 'no'; ?>">
			<?php foreach ( $items as $index => $item ) :
				$is_open = ( 0 === $index && $first_open ) || ( 'yes' === ( $item['item_default_open'] ?? '' ) );
				$item_id = 'charity-acc-' . $this->get_id() . '-' . $index;
				?>
				<div class="charity-acc__item<?php echo $is_open ? ' is-open' : ''; ?>">
					<<?php echo $tag; ?> class="charity-acc__title-wrap">
						<div class="charity-acc__title" role="button" tabindex="0"
						     aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>"
						     aria-controls="<?php echo esc_attr( $item_id ); ?>">

							<?php if ( ! empty( $item['item_icon']['value'] ) ) : ?>
								<span class="charity-acc__item-icon" aria-hidden="true">
									<?php Icons_Manager::render_icon( $item['item_icon'], [ 'aria-hidden' => 'true' ] ); ?>
								</span>
							<?php endif; ?>

							<span class="charity-acc__title-text"><?php echo esc_html( $item['item_title'] ?? '' ); ?></span>

							<span class="charity-acc__indicator" aria-hidden="true">
								<span class="charity-acc__ind-closed"><?php $this->render_icon_or_default( $s['ind_icon'] ?? [], $default_closed ); ?></span>
								<span class="charity-acc__ind-open"><?php $this->render_icon_or_default( $s['ind_icon_active'] ?? [], $default_open ); ?></span>
							</span>
						</div>
					</<?php echo $tag; ?>>

					<div class="charity-acc__content" id="<?php echo esc_attr( $item_id ); ?>">
						<div class="charity-acc__content-clip">
							<div class="charity-acc__content-inner">
								<?php echo wp_kses_post( $item['item_content'] ?? '' ); ?>
							</div>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}
}
