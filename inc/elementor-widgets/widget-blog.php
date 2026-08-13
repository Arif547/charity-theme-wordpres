<?php
/**
 * Elementor Widget: Blog Posts (Grid / Slider)
 *
 * Blog cards — image, date + category meta line, title and a "Read Story"
 * pill button. Layout is chosen PER DEVICE: e.g. grid on desktop but a
 * slider on tablet/mobile. Shares the Swiper chrome with the other
 * Charity sliders.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Background;

class Charity_Widget_Blog extends Widget_Base {

	public function get_name()       { return 'charity_blog'; }
	public function get_title()      { return __( 'Blog Posts (Grid / Slider)', 'charity' ); }
	public function get_icon()       { return 'eicon-posts-grid'; }
	public function get_categories() { return [ 'charity-content' ]; }
	public function get_keywords()   { return [ 'blog', 'post', 'news', 'story', 'grid', 'slider', 'charity' ]; }

	// charity-grid-pagination is needed for the shared .charity-grid-pagination styles
	public function get_style_depends()  { return [ 'charity-swiper', 'charity-slider', 'charity-grid-pagination', 'charity-blog' ]; }
	public function get_script_depends() { return [ 'charity-swiper', 'charity-slider' ]; }

	private function get_category_options() {
		return charity_widget_options_cache( 'terms_category', function() {
			$options = [];
			$terms = get_terms( [ 'taxonomy' => 'category', 'hide_empty' => false ] );
			if ( ! is_wp_error( $terms ) ) {
				foreach ( $terms as $t ) $options[ $t->term_id ] = $t->name;
			}
			return $options;
		} );
	}

	protected function register_controls() {

		/* ═══════════════ CONTENT: Query ═══════════════ */
		$this->start_controls_section( 'section_query', [
			'label' => __( 'Posts Query', 'charity' ),
		] );

		$this->add_control( 'source', [
			'label'       => __( 'Source', 'charity' ),
			'type'        => Controls_Manager::SELECT,
			'options'     => [
				'manual'        => __( 'Manual Selection', 'charity' ),
				'current_query' => __( 'Current Archive (auto)', 'charity' ),
			],
			'default'     => 'manual',
			'description' => __( 'Current Archive automatically shows whichever blog listing the visitor is browsing — category, tag, date, author, or the plain blog home — drop this widget straight onto the Blog Archive Theme Builder template, no manual setup needed.', 'charity' ),
		] );

		$this->add_control( 'filter_categories', [
			'label'       => __( 'Filter by Category', 'charity' ),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'options'     => $this->get_category_options(),
			'label_block' => true,
			'description' => __( 'Leave empty for all posts.', 'charity' ),
			'condition'   => [ 'source' => 'manual' ],
		] );

		$this->add_control( 'orderby', [
			'label'   => __( 'Order By', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'date'  => __( 'Newest First', 'charity' ),
				'title' => __( 'Title', 'charity' ),
				'rand'  => __( 'Random', 'charity' ),
			],
			'default' => 'date',
		] );

		$this->add_control( 'limit', [
			'label'       => __( 'Max Posts', 'charity' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 1,
			'max'         => 24,
			'default'     => 3,
			'description' => __( 'Ignored whenever Grid Pagination is on — that always shows every matching post, properly paginated, instead of a fixed number.', 'charity' ),
			'condition'   => [ 'grid_pagination!' => 'yes' ],
		] );

		$this->add_control( 'post_offset', [
			'label'       => __( 'Skip Posts (Offset)', 'charity' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 0,
			'max'         => 50,
			'default'     => 0,
			'description' => __( 'Skip the first N posts — e.g. 1 skips the newest post, 3 skips the first three. Handy when another Blog widget above already shows them.', 'charity' ),
			'conditions'  => [
				'relation' => 'and',
				'terms'    => [
					[ 'name' => 'source', 'operator' => '==', 'value' => 'manual' ],
					[ 'name' => 'grid_pagination', 'operator' => '!=', 'value' => 'yes' ],
				],
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Card ═══════════════ */
		$this->start_controls_section( 'section_card', [
			'label' => __( 'Card', 'charity' ),
		] );

		$this->add_control( 'card_style', [
			'label'        => __( 'Card Design', 'charity' ),
			'type'         => Controls_Manager::SELECT,
			'options'      => [
				'classic' => __( 'Classic Card (image top)', 'charity' ),
				'overlay' => __( 'Image Overlay (text on photo)', 'charity' ),
				'framed'  => __( 'Editorial (meta footer at bottom)', 'charity' ),
				'minimal' => __( 'Minimal (no card box)', 'charity' ),
			],
			'default'      => 'classic',
			'description'  => __( 'Premade designs. Overlay puts the meta/title on the photo with the button beside them; Editorial moves date & category to a bordered footer row; Minimal drops the card box entirely.', 'charity' ),
			'prefix_class' => 'charity-blog--style-',
			'separator'    => 'after',
		] );

		$this->add_control( 'image_size', [
			'label'   => __( 'Image Size', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'medium'       => 'Medium',
				'medium_large' => 'Medium Large',
				'large'        => 'Large',
				'full'         => 'Full',
			],
			'default' => 'large',
		] );

		$this->add_control( 'show_date', [
			'label'        => __( 'Show Date', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->add_control( 'date_format', [
			'label'       => __( 'Date Format', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => 'd M, Y',
			'description' => __( 'PHP date format — d M, Y → 16 Mar, 2026.', 'charity' ),
			'condition'   => [ 'show_date' => 'yes' ],
		] );

		$this->add_control( 'date_icon', [
			'label'       => __( 'Date Icon', 'charity' ),
			'type'        => Controls_Manager::ICONS,
			'description' => __( 'Optional — shows before the date.', 'charity' ),
			'condition'   => [ 'show_date' => 'yes' ],
		] );

		$this->add_control( 'show_cat', [
			'label'        => __( 'Show Category', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'separator'    => 'before',
		] );

		$this->add_control( 'cat_icon', [
			'label'       => __( 'Category Icon', 'charity' ),
			'type'        => Controls_Manager::ICONS,
			'description' => __( 'Optional — shows before the category.', 'charity' ),
			'condition'   => [ 'show_cat' => 'yes' ],
		] );

		$this->add_control( 'title_tag', [
			'label'   => __( 'Title HTML Tag', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [ 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'div' => 'div' ],
			'default' => 'h3',
		] );

		charity_register_title_limit_controls( $this );

		$this->add_control( 'show_excerpt', [
			'label'        => __( 'Show Excerpt', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
		] );

		$this->add_control( 'excerpt_words', [
			'label'     => __( 'Excerpt Word Limit', 'charity' ),
			'type'      => Controls_Manager::NUMBER,
			'min'       => 5,
			'max'       => 60,
			'default'   => 15,
			'condition' => [ 'show_excerpt' => 'yes' ],
		] );

		$this->add_control( 'show_button', [
			'label'        => __( 'Show Button', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->add_control( 'button_text', [
			'label'     => __( 'Button Text', 'charity' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'Read Story', 'charity' ),
			'condition' => [ 'show_button' => 'yes' ],
		] );

		$this->add_control( 'button_icon', [
			'label'       => __( 'Button Icon', 'charity' ),
			'type'        => Controls_Manager::ICONS,
			'description' => __( 'Leave empty to use the default diagonal arrow.', 'charity' ),
			'condition'   => [ 'show_button' => 'yes' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Layout ═══════════════ */
		$this->start_controls_section( 'section_layout', [
			'label' => __( 'Layout (per device)', 'charity' ),
		] );

		$this->add_responsive_control( 'layout', [
			'label'          => __( 'Layout Type', 'charity' ),
			'type'           => Controls_Manager::SELECT,
			'options'        => [
				'grid'   => __( 'Grid', 'charity' ),
				'slider' => __( 'Slider', 'charity' ),
			],
			'default'        => 'grid',
			'tablet_default' => 'grid',
			'mobile_default' => 'slider',
			'description'    => __( 'Responsive — e.g. Grid on desktop, Slider on mobile.', 'charity' ),
		] );

		$this->add_responsive_control( 'grid_cols', [
			'label'          => __( 'Grid Columns (items per row)', 'charity' ),
			'type'           => Controls_Manager::NUMBER,
			'min'            => 1,
			'max'            => 4,
			'default'        => 3,
			'tablet_default' => 2,
			'mobile_default' => 1,
			'description'    => __( 'Used on devices where the layout is Grid.', 'charity' ),
			'selectors'      => [ '{{WRAPPER}} .charity-blog' => '--charity-w-blog-cols: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'grid_gap', [
			'label'     => __( 'Grid Gap', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 24 ],
			'selectors' => [ '{{WRAPPER}} .charity-blog' => '--charity-w-blog-gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'grid_pagination', [
			'label'        => __( 'Pagination (Grid mode)', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'description'  => __( 'Numbered pagination — shows only on devices where the layout is Grid.', 'charity' ),
			'separator'    => 'before',
		] );

		$this->add_responsive_control( 'items_per_page', [
			'label'          => __( 'Posts Per Page', 'charity' ),
			'type'           => Controls_Manager::NUMBER,
			'min'            => 1,
			'max'            => 24,
			'default'        => 6,
			'tablet_default' => 4,
			'mobile_default' => 3,
			'condition'      => [ 'grid_pagination' => 'yes' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Grid Pagination ═══════════════ */
		$this->start_controls_section( 'section_grid_pag', [
			'label'     => __( 'Pagination (Grid)', 'charity' ),
			'condition' => [ 'grid_pagination' => 'yes' ],
		] );

		$this->add_control( 'pag_prev_icon', [
			'label'       => __( 'Previous Icon', 'charity' ),
			'type'        => Controls_Manager::ICONS,
			'description' => __( 'Leave empty to use the default chevron.', 'charity' ),
		] );

		$this->add_control( 'pag_prev_text', [
			'label'       => __( 'Previous Text', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => __( 'Previous', 'charity' ),
			'description' => __( 'Optional — shows next to the icon.', 'charity' ),
		] );

		$this->add_control( 'pag_next_icon', [
			'label'     => __( 'Next Icon', 'charity' ),
			'type'      => Controls_Manager::ICONS,
			'separator' => 'before',
		] );

		$this->add_control( 'pag_next_text', [
			'label'       => __( 'Next Text', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => __( 'Next', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Slider Settings ═══════════════ */
		$this->start_controls_section( 'section_slider', [
			'label' => __( 'Slider Settings', 'charity' ),
		] );

		$this->add_responsive_control( 'slides_per_view', [
			'label'          => __( 'Slides Per View', 'charity' ),
			'type'           => Controls_Manager::NUMBER,
			'min'            => 1,
			'max'            => 4,
			'default'        => 3,
			'tablet_default' => 2,
			'mobile_default' => 1,
		] );

		$this->add_responsive_control( 'space_between', [
			'label'   => __( 'Space Between (px)', 'charity' ),
			'type'    => Controls_Manager::SLIDER,
			'range'   => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'        => [ 'size' => 24 ],
			'tablet_default' => [ 'size' => 16 ],
			'mobile_default' => [ 'size' => 12 ],
		] );

		$this->add_control( 'autoplay', [
			'label'        => __( 'Autoplay', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->add_control( 'autoplay_delay', [
			'label'     => __( 'Autoplay Delay (ms)', 'charity' ),
			'type'      => Controls_Manager::NUMBER,
			'min'       => 1000,
			'max'       => 15000,
			'step'      => 100,
			'default'   => 5000,
			'condition' => [ 'autoplay' => 'yes' ],
		] );

		$this->add_control( 'pause_on_hover', [
			'label'        => __( 'Pause on Hover', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'condition'    => [ 'autoplay' => 'yes' ],
		] );

		$this->add_control( 'loop', [
			'label'        => __( 'Infinite Loop', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->add_control( 'speed', [
			'label'   => __( 'Transition Speed (ms)', 'charity' ),
			'type'    => Controls_Manager::NUMBER,
			'min'     => 100,
			'max'     => 3000,
			'step'    => 50,
			'default' => 600,
		] );

		$this->add_control( 'show_navigation', [
			'label'        => __( 'Navigation Arrows', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'separator'    => 'before',
		] );

		$this->add_control( 'nav_prev_icon', [
			'label'     => __( 'Previous Icon', 'charity' ),
			'type'      => Controls_Manager::ICONS,
			'condition' => [ 'show_navigation' => 'yes' ],
		] );

		$this->add_control( 'nav_next_icon', [
			'label'     => __( 'Next Icon', 'charity' ),
			'type'      => Controls_Manager::ICONS,
			'condition' => [ 'show_navigation' => 'yes' ],
		] );

		$this->add_control( 'show_pagination', [
			'label'        => __( 'Pagination Dots', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Card ═══════════════ */
		$this->start_controls_section( 'section_style_card', [
			'label' => __( 'Card', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		// NOTE: card/text colors are set via CSS variables (not direct rules)
		// with NO control default — each Card Design preset supplies its own
		// fallback (e.g. Overlay defaults to white text), and a user-picked
		// value still wins in every preset.
		$this->add_control( 'card_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-blog' => '--charity-w-blog-card-bg: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'card_radius', [
			'label'      => __( 'Border Radius', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'    => [ 'unit' => 'px', 'size' => 16 ],
			'selectors'  => [ '{{WRAPPER}} .charity-blog-card' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'card_padding', [
			'label'       => __( 'Padding', 'charity' ),
			'type'        => Controls_Manager::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'default'     => [ 'top' => 12, 'right' => 12, 'bottom' => 16, 'left' => 12, 'unit' => 'px' ],
			'description' => __( 'No effect on the Overlay or Minimal Card Designs, which force the card padding to 0.', 'charity' ),
			'selectors'   => [ '{{WRAPPER}} .charity-blog-card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'body_padding', [
			'label'       => __( 'Content Padding', 'charity' ),
			'type'        => Controls_Manager::DIMENSIONS,
			'size_units'  => [ 'px' ],
			'description' => __( 'Padding around the text/button area only (image stays where it is). Overlay Card Design uses its own fixed padding instead.', 'charity' ),
			'selectors'   => [ '{{WRAPPER}} .charity-blog-card__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'content_gap', [
			'label'     => __( 'Gap Between Elements', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 10 ],
			'selectors' => [
				'{{WRAPPER}} .charity-blog-card'       => 'gap: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-blog-card__body' => 'gap: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'           => 'card_border',
			'selector'       => '{{WRAPPER}} .charity-blog-card',
			'fields_options' => [
				'border' => [ 'default' => 'solid' ],
				'width'  => [ 'default' => [ 'top' => 1, 'right' => 1, 'bottom' => 1, 'left' => 1, 'unit' => 'px', 'isLinked' => true ] ],
				'color'  => [ 'default' => '#eef0f3' ],
			],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'card_shadow',
			'selector' => '{{WRAPPER}} .charity-blog-card',
		] );

		$this->add_control( 'overlay_bg_heading', [
			'label'     => __( 'Overlay Scrim (covers the whole image)', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
			'condition' => [ 'card_style' => 'overlay' ],
		] );

		// The default bottom dark-fade gradient lives HERE (not hardcoded in
		// the CSS), so the whole scrim is editable/removable from this control.
		$this->add_group_control( Group_Control_Background::get_type(), [
			'name'           => 'overlay_bg',
			'label'          => __( 'Overlay Background', 'charity' ),
			'types'          => [ 'classic', 'gradient' ],
			'selector'       => '{{WRAPPER}} .charity-blog-card::before',
			'condition'      => [ 'card_style' => 'overlay' ],
			'fields_options' => [
				'background'     => [ 'default' => 'gradient' ],
				'color'          => [ 'default' => 'rgba(2, 6, 23, 0)' ],
				'color_stop'     => [ 'default' => [ 'unit' => '%', 'size' => 40 ] ],
				'color_b'        => [ 'default' => 'rgba(2, 6, 23, 0.6)' ],
				'color_b_stop'   => [ 'default' => [ 'unit' => '%', 'size' => 100 ] ],
				'gradient_angle' => [ 'default' => [ 'unit' => 'deg', 'size' => 180 ] ],
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Image ═══════════════ */
		$this->start_controls_section( 'section_style_image', [
			'label' => __( 'Image', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'image_height', [
			'label'     => __( 'Image Height', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'size_units'=> [ 'px', 'custom' ],
			'range'     => [ 'px' => [ 'min' => 100, 'max' => 500 ] ],
			'default'   => [ 'unit' => 'px', 'size' => 240 ],
			'selectors' => [
				'{{WRAPPER}} .charity-blog-card__media img' => 'height: {{SIZE}}{{UNIT}};',
				// Overlay preset: image is an absolute cover, so the card
				// itself takes this height instead (via the variable).
				'{{WRAPPER}} .charity-blog' => '--charity-w-blog-img-h: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'image_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'size_units'=> [ 'px', '%', 'custom' ],
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'unit' => 'px', 'size' => 10 ],
			'selectors' => [ '{{WRAPPER}} .charity-blog-card__media' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'image_margin', [
			'label'      => __( 'Margin', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-blog-card__media' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'image_border',
			'selector' => '{{WRAPPER}} .charity-blog-card__media',
		] );

		$this->add_control( 'hover_zoom', [
			'label'        => __( 'Zoom Image on Hover', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->add_control( 'show_image_overlay', [
			'label'        => __( 'Image Overlay', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'separator'    => 'before',
			'description'  => __( 'A color/gradient layer on top of the image. Off by default.', 'charity' ),
		] );

		$this->add_group_control( Group_Control_Background::get_type(), [
			'name'      => 'image_overlay_bg',
			'label'     => __( 'Overlay Background', 'charity' ),
			'types'     => [ 'classic', 'gradient' ],
			'selector'  => '{{WRAPPER}} .charity-blog-card__media-overlay',
			'condition' => [ 'show_image_overlay' => 'yes' ],
			'fields_options' => [
				'color' => [ 'default' => 'rgba(15, 23, 42, 0.35)' ],
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Meta (date & category) ═══════════════ */
		$this->start_controls_section( 'section_style_meta', [
			'label' => __( 'Meta (Date & Category)', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'date_color', [
			'label'     => __( 'Date Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-blog' => '--charity-w-blog-date-c: {{VALUE}};' ],
			'condition' => [ 'show_date' => 'yes' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'      => 'date_typo',
			'label'     => __( 'Date Typography', 'charity' ),
			'selector'  => '{{WRAPPER}} .charity-blog-card__date',
			'condition' => [ 'show_date' => 'yes' ],
		] );

		$this->add_responsive_control( 'date_icon_size', [
			'label'     => __( 'Icon Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 8, 'max' => 32 ] ],
			'default'   => [ 'size' => 14 ],
			'condition' => [ 'show_date' => 'yes', 'date_icon[value]!' => '' ],
			'selectors' => [
				'{{WRAPPER}} .charity-blog-card__date-icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-blog-card__date-icon i'   => 'font-size: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'date_icon_gap', [
			'label'     => __( 'Icon ↔ Text Gap', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'   => [ 'size' => 6 ],
			'condition' => [ 'show_date' => 'yes', 'date_icon[value]!' => '' ],
			'selectors' => [ '{{WRAPPER}} .charity-blog-card__date' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'cat_color', [
			'label'     => __( 'Category Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-blog' => '--charity-w-blog-cat-c: {{VALUE}};' ],
			'condition' => [ 'show_cat' => 'yes' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'      => 'cat_typo',
			'label'     => __( 'Category Typography', 'charity' ),
			'selector'  => '{{WRAPPER}} .charity-blog-card__cat',
			'condition' => [ 'show_cat' => 'yes' ],
		] );

		$this->add_responsive_control( 'cat_icon_size', [
			'label'     => __( 'Icon Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 8, 'max' => 32 ] ],
			'default'   => [ 'size' => 14 ],
			'condition' => [ 'show_cat' => 'yes', 'cat_icon[value]!' => '' ],
			'selectors' => [
				'{{WRAPPER}} .charity-blog-card__cat-icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-blog-card__cat-icon i'   => 'font-size: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_responsive_control( 'cat_icon_gap', [
			'label'     => __( 'Icon ↔ Text Gap', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
			'default'   => [ 'size' => 6 ],
			'condition' => [ 'show_cat' => 'yes', 'cat_icon[value]!' => '' ],
			'selectors' => [ '{{WRAPPER}} .charity-blog-card__cat' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'meta_gap', [
			'label'     => __( 'Gap: Date ↔ Category', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 24 ],
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-blog-card__meta' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'meta_margin', [
			'label'      => __( 'Margin', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-blog-card__meta' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Title & Excerpt ═══════════════ */
		$this->start_controls_section( 'section_style_title', [
			'label' => __( 'Title & Excerpt', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->start_controls_tabs( 'title_tabs' );

		$this->start_controls_tab( 'title_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );
		$this->add_control( 'title_color', [
			'label'     => __( 'Title Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-blog' => '--charity-w-blog-title-c: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->start_controls_tab( 'title_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );
		$this->add_control( 'title_color_hover', [
			'label'     => __( 'Title Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-blog-card:hover .charity-blog-card__title, {{WRAPPER}} .charity-blog-card:hover .charity-blog-card__title a' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'      => 'title_typo',
			'label'     => __( 'Title Typography', 'charity' ),
			'selector'  => '{{WRAPPER}} .charity-blog-card__title',
			'separator' => 'before',
		] );

		charity_register_title_limit_style_controls( $this, '{{WRAPPER}} .charity-blog-card__title' );

		$this->add_responsive_control( 'title_margin', [
			'label'      => __( 'Title Margin', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-blog-card__title' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_control( 'excerpt_color', [
			'label'     => __( 'Excerpt Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-blog' => '--charity-w-blog-excerpt-c: {{VALUE}};' ],
			'condition' => [ 'show_excerpt' => 'yes' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'      => 'excerpt_typo',
			'label'     => __( 'Excerpt Typography', 'charity' ),
			'selector'  => '{{WRAPPER}} .charity-blog-card__excerpt',
			'condition' => [ 'show_excerpt' => 'yes' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Button ═══════════════ */
		$this->start_controls_section( 'section_style_button', [
			'label'     => __( 'Button', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_button' => 'yes' ],
		] );

		$this->start_controls_tabs( 'btn_tabs' );

		$this->start_controls_tab( 'btn_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );
		$this->add_control( 'btn_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-blog-card__btn' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_text_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-blog-card__btn-text' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_icon_color', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [
				'{{WRAPPER}} .charity-blog-card__btn-circle'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-blog-card__btn-circle svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
				'{{WRAPPER}} .charity-blog-card__btn-circle i'   => 'color: {{VALUE}};',
			],
		] );
		$this->add_control( 'btn_circle_bg', [
			'label'     => __( 'Icon Circle Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-blog-card__btn-circle' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_circle_border', [
			'label'     => __( 'Icon Circle Border', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(255,255,255,0)',
			'selectors' => [ '{{WRAPPER}} .charity-blog-card__btn-circle' => 'border-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->start_controls_tab( 'btn_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );
		$this->add_control( 'btn_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#000000',
			'selectors' => [ '{{WRAPPER}} .charity-blog-card__btn:hover' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_text_color_hover', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-blog-card__btn:hover .charity-blog-card__btn-text' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_icon_color_hover', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [
				'{{WRAPPER}} .charity-blog-card__btn:hover .charity-blog-card__btn-circle'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-blog-card__btn:hover .charity-blog-card__btn-circle svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
				'{{WRAPPER}} .charity-blog-card__btn:hover .charity-blog-card__btn-circle i'   => 'color: {{VALUE}};',
			],
		] );
		$this->add_control( 'btn_circle_bg_hover', [
			'label'     => __( 'Icon Circle Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-blog-card__btn:hover .charity-blog-card__btn-circle' => 'background: {{VALUE}};' ],
		] );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'      => 'btn_typo',
			'label'     => __( 'Text Typography', 'charity' ),
			'selector'  => '{{WRAPPER}} .charity-blog-card__btn-text',
			'separator' => 'before',
		] );

		$this->add_responsive_control( 'btn_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px' ],
			'default'    => [ 'top' => 7, 'right' => 8, 'bottom' => 7, 'left' => 18, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-blog-card__btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'btn_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'   => [ 'size' => 100 ],
			'selectors' => [ '{{WRAPPER}} .charity-blog-card__btn' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'btn_gap', [
			'label'     => __( 'Gap: Text ↔ Icon', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 10 ],
			'selectors' => [ '{{WRAPPER}} .charity-blog-card__btn' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'btn_circle_size', [
			'label'      => __( 'Icon Circle Size', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 18, 'max' => 56 ] ],
			'default'    => [ 'unit' => 'px', 'size' => 28 ],
			'selectors'  => [ '{{WRAPPER}} .charity-blog-card__btn-circle' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'btn_circle_radius', [
			'label'      => __( 'Icon Circle Radius', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ '%', 'px', 'custom' ],
			'range'      => [
				'%'  => [ 'min' => 0, 'max' => 50 ],
				'px' => [ 'min' => 0, 'max' => 30 ],
			],
			'default'    => [ 'unit' => '%', 'size' => 50 ],
			'selectors'  => [ '{{WRAPPER}} .charity-blog-card__btn-circle' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'btn_icon_size', [
			'label'     => __( 'Icon Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 8, 'max' => 32 ] ],
			'default'   => [ 'size' => 12 ],
			'selectors' => [
				'{{WRAPPER}} .charity-blog-card__btn-circle svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-blog-card__btn-circle i'   => 'font-size: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_control( 'btn_icon_rotate', [
			'label'     => __( 'Icon Rotate (deg)', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => -360, 'max' => 360 ] ],
			'default'   => [ 'size' => 0 ],
			'selectors' => [ '{{WRAPPER}} .charity-blog-card__btn-circle' => 'transform: rotate({{SIZE}}deg);' ],
		] );

		$this->add_control( 'btn_icon_rotate_hover', [
			'label'       => __( 'Icon Rotate on Hover (deg)', 'charity' ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => [ 'px' => [ 'min' => -360, 'max' => 360 ] ],
			'description' => __( 'e.g. 45 — the circled icon spins when hovering the button, like the Button.', 'charity' ),
			'selectors'   => [ '{{WRAPPER}} .charity-blog-card__btn:hover .charity-blog-card__btn-circle' => 'transform: rotate({{SIZE}}deg);' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Navigation Arrows ═══════════════ */
		$this->start_controls_section( 'section_style_nav', [
			'label'     => __( 'Navigation Arrows', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_navigation' => 'yes' ],
		] );

		$this->add_responsive_control( 'nav_size', [
			'label'     => __( 'Button Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 28, 'max' => 72 ] ],
			'default'   => [ 'size' => 42 ],
			'selectors' => [ '{{WRAPPER}} .charity-slider__nav' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'nav_v_pos', [
			'label'     => __( 'Vertical Position (%)', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
			'default'   => [ 'size' => 50 ],
			'selectors' => [ '{{WRAPPER}} .charity-slider__nav' => 'top: {{SIZE}}%;' ],
		] );

		$this->add_responsive_control( 'nav_h_offset', [
			'label'     => __( 'Horizontal Offset', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => -80, 'max' => 80 ] ],
			'default'   => [ 'size' => -8 ],
			'selectors' => [
				'{{WRAPPER}} .charity-slider__prev' => 'left: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-slider__next' => 'right: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->start_controls_tabs( 'nav_tabs' );

		$this->start_controls_tab( 'nav_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );
		$this->add_control( 'nav_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-slider__nav' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'nav_color', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [
				'{{WRAPPER}} .charity-slider__nav'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-slider__nav svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
				'{{WRAPPER}} .charity-slider__nav i'   => 'color: {{VALUE}};',
			],
		] );
		$this->end_controls_tab();

		$this->start_controls_tab( 'nav_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );
		$this->add_control( 'nav_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-slider__nav:hover' => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'nav_color_hover', [
			'label'     => __( 'Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [
				'{{WRAPPER}} .charity-slider__nav:hover'     => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-slider__nav:hover svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
				'{{WRAPPER}} .charity-slider__nav:hover i'   => 'color: {{VALUE}};',
			],
		] );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ═══════════════ STYLE: Pagination Dots ═══════════════ */
		$this->start_controls_section( 'section_style_dots', [
			'label'     => __( 'Pagination Dots', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_pagination' => 'yes' ],
		] );

		$this->add_responsive_control( 'dots_align', [
			'label'   => __( 'Alignment', 'charity' ),
			'type'    => Controls_Manager::CHOOSE,
			'options' => [
				'flex-start' => [ 'title' => __( 'Left', 'charity' ),   'icon' => 'eicon-text-align-left' ],
				'center'     => [ 'title' => __( 'Center', 'charity' ), 'icon' => 'eicon-text-align-center' ],
				'flex-end'   => [ 'title' => __( 'Right', 'charity' ),  'icon' => 'eicon-text-align-right' ],
			],
			'default'   => 'center',
			'selectors' => [ '{{WRAPPER}} .charity-slider__dots' => 'justify-content: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'dots_spacing', [
			'label'     => __( 'Gap From Slider', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => -60, 'max' => 60 ] ],
			'default'   => [ 'size' => 16 ],
			'selectors' => [ '{{WRAPPER}} .charity-slider__dots--outside' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'dot_size', [
			'label'     => __( 'Dot Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 4, 'max' => 20 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-slider__dots .swiper-pagination-bullet' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'dot_active_width', [
			'label'     => __( 'Active Dot Width', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 4, 'max' => 60 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-slider__dots .swiper-pagination-bullet-active' => 'width: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'dot_radius', [
			'label'      => __( 'Dot Border Radius', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%', 'custom' ],
			'range'      => [
				'px' => [ 'min' => 0, 'max' => 30 ],
				'%'  => [ 'min' => 0, 'max' => 50 ],
			],
			'selectors'  => [ '{{WRAPPER}} .charity-slider__dots .swiper-pagination-bullet' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'dots_gap', [
			'label'     => __( 'Gap Between Dots', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 5 ],
			'selectors' => [ '{{WRAPPER}} .charity-slider__dots' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'dot_color', [
			'label'     => __( 'Dot Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#cbd5e1',
			'selectors' => [ '{{WRAPPER}} .charity-slider__dots .swiper-pagination-bullet' => 'background: {{VALUE}}; opacity: 1;' ],
		] );

		$this->add_control( 'dot_active_color', [
			'label'     => __( 'Active Dot Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-slider__dots .swiper-pagination-bullet-active' => 'background: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Grid Pagination ═══════════════ */
		$this->start_controls_section( 'section_style_grid_pag', [
			'label'     => __( 'Grid Pagination', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'grid_pagination' => 'yes' ],
		] );

		$this->add_responsive_control( 'pag_align', [
			'label'   => __( 'Alignment', 'charity' ),
			'type'    => Controls_Manager::CHOOSE,
			'options' => [
				'flex-start' => [ 'title' => __( 'Left', 'charity' ),   'icon' => 'eicon-text-align-left' ],
				'center'     => [ 'title' => __( 'Center', 'charity' ), 'icon' => 'eicon-text-align-center' ],
				'flex-end'   => [ 'title' => __( 'Right', 'charity' ),  'icon' => 'eicon-text-align-right' ],
			],
			'default'   => 'center',
			'selectors' => [ '{{WRAPPER}} .charity-grid-pagination' => 'justify-content: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'pag_gap_top', [
			'label'     => __( 'Gap From Grid', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'   => [ 'size' => 28 ],
			'selectors' => [ '{{WRAPPER}} .charity-grid-pagination' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'pag_btn_gap', [
			'label'     => __( 'Gap Between Buttons', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 6 ],
			'selectors' => [ '{{WRAPPER}} .charity-grid-pagination' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		/* ── Number buttons ── */
		$this->add_control( 'pag_num_heading', [
			'label'     => __( 'Number Buttons', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_responsive_control( 'pag_num_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'selectors'  => [ '{{WRAPPER}} .charity-grid-pagination__num' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'pag_btn_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 50 ] ],
			'default'   => [ 'size' => 10 ],
			'selectors' => [ '{{WRAPPER}} .charity-grid-pagination__num' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'pag_border_width', [
			'label'     => __( 'Border Width', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 6, 'step' => 0.5 ] ],
			'selectors' => [ '{{WRAPPER}} .charity-grid-pagination__num' => 'border-width: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'pag_typography',
			'label'    => __( 'Typography', 'charity' ),
			'selector' => '{{WRAPPER}} .charity-grid-pagination__num',
		] );

		$this->start_controls_tabs( 'pag_tabs' );

		$this->start_controls_tab( 'pag_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'pag_color', [
			'label'     => __( 'Number Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#475569',
			'selectors' => [ '{{WRAPPER}} .charity-grid-pagination__num' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'pag_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-grid-pagination__num' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'pag_border', [
			'label'     => __( 'Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#e2e8f0',
			'selectors' => [ '{{WRAPPER}} .charity-grid-pagination__num' => 'border-color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'pag_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'pag_hover_color', [
			'label'     => __( 'Number Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-grid-pagination__num:hover:not(.active)' => 'color: {{VALUE}}; border-color: {{VALUE}};' ],
		] );

		$this->add_control( 'pag_hover_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-grid-pagination__num:hover:not(.active)' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'pag_hover_border', [
			'label'     => __( 'Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-grid-pagination__num:hover:not(.active)' => 'border-color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'pag_tab_active', [ 'label' => __( 'Active', 'charity' ) ] );

		$this->add_control( 'pag_active_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-grid-pagination__num.active' => 'background: {{VALUE}}; border-color: {{VALUE}};' ],
		] );

		$this->add_control( 'pag_active_color', [
			'label'     => __( 'Number Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-grid-pagination__num.active' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		/* ── Prev / Next buttons ── */
		$this->add_control( 'pag_nav_heading', [
			'label'     => __( 'Prev / Next Buttons', 'charity' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_responsive_control( 'pag_nav_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'selectors'  => [ '{{WRAPPER}} .charity-grid-pagination__prev, {{WRAPPER}} .charity-grid-pagination__next' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'pag_nav_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 50 ] ],
			'selectors' => [ '{{WRAPPER}} .charity-grid-pagination__prev, {{WRAPPER}} .charity-grid-pagination__next' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'pag_nav_border_width', [
			'label'     => __( 'Border Width', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 6, 'step' => 0.5 ] ],
			'selectors' => [ '{{WRAPPER}} .charity-grid-pagination__prev, {{WRAPPER}} .charity-grid-pagination__next' => 'border-width: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'pag_nav_typography',
			'label'    => __( 'Text Typography', 'charity' ),
			'selector' => '{{WRAPPER}} .charity-grid-pagination__prev, {{WRAPPER}} .charity-grid-pagination__next',
		] );

		$this->add_responsive_control( 'pag_icon_size', [
			'label'     => __( 'Icon Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 8, 'max' => 32 ] ],
			'selectors' => [
				'{{WRAPPER}} .charity-grid-pagination__prev svg, {{WRAPPER}} .charity-grid-pagination__next svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .charity-grid-pagination__prev i, {{WRAPPER}} .charity-grid-pagination__next i'     => 'font-size: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->start_controls_tabs( 'pag_nav_tabs' );

		$this->start_controls_tab( 'pag_nav_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'pag_nav_color', [
			'label'     => __( 'Text & Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#475569',
			'selectors' => [
				'{{WRAPPER}} .charity-grid-pagination__prev, {{WRAPPER}} .charity-grid-pagination__next'         => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-grid-pagination__prev svg, {{WRAPPER}} .charity-grid-pagination__next svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
			],
		] );

		$this->add_control( 'pag_nav_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-grid-pagination__prev, {{WRAPPER}} .charity-grid-pagination__next' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'pag_nav_border', [
			'label'     => __( 'Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#e2e8f0',
			'selectors' => [ '{{WRAPPER}} .charity-grid-pagination__prev, {{WRAPPER}} .charity-grid-pagination__next' => 'border-color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'pag_nav_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'pag_nav_hover_color', [
			'label'     => __( 'Text & Icon Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [
				'{{WRAPPER}} .charity-grid-pagination__prev:hover:not(:disabled):not([aria-disabled="true"]), {{WRAPPER}} .charity-grid-pagination__next:hover:not(:disabled):not([aria-disabled="true"])'         => 'color: {{VALUE}}; border-color: {{VALUE}};',
				'{{WRAPPER}} .charity-grid-pagination__prev:hover:not(:disabled):not([aria-disabled="true"]) svg, {{WRAPPER}} .charity-grid-pagination__next:hover:not(:disabled):not([aria-disabled="true"]) svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
			],
		] );

		$this->add_control( 'pag_nav_hover_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-grid-pagination__prev:hover:not(:disabled):not([aria-disabled="true"]), {{WRAPPER}} .charity-grid-pagination__next:hover:not(:disabled):not([aria-disabled="true"])' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'pag_nav_hover_border', [
			'label'     => __( 'Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-grid-pagination__prev:hover:not(:disabled):not([aria-disabled="true"]), {{WRAPPER}} .charity-grid-pagination__next:hover:not(:disabled):not([aria-disabled="true"])' => 'border-color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control( 'pag_disabled_opacity', [
			'label'     => __( 'Disabled Arrow Opacity', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ] ],
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-grid-pagination button:disabled, {{WRAPPER}} .charity-grid-pagination span[aria-disabled="true"]' => 'opacity: {{SIZE}};' ],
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

	/**
	 * Build the query for "Manual Selection" source — the widget's own
	 * configured category filter/offset.
	 *
	 * With Grid Pagination OFF, "Max Posts" caps this to a small showcase,
	 * same as before. With Grid Pagination ON, "Max Posts" is ignored and
	 * EVERY matching post is fetched (posts_per_page => -1) — mirroring
	 * what build_current_query() already does for Current Archive — so the
	 * client-side band-pagination JS (assets/js/slider.js) has the
	 * full result set to actually slice into pages. Without this, a blog
	 * with e.g. 100 posts and "Max Posts" left at its default of 3 (or any
	 * value below the real total) would show pagination controls with
	 * nothing real to paginate through past the first page, and raising
	 * "Max Posts" only ever pushes the same problem further out as the
	 * blog grows — there is no number that's correct forever.
	 */
	private function build_manual_query( $s ) {
		$paginate = 'yes' === ( $s['grid_pagination'] ?? '' );

		$args = [
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => $paginate ? -1 : max( 1, intval( $s['limit'] ?: 3 ) ),
			'ignore_sticky_posts' => true,
			'orderby'             => in_array( ( $s['orderby'] ?? 'date' ), [ 'date', 'title', 'rand' ], true ) ? $s['orderby'] : 'date',
			'order'               => 'DESC',
		];
		if ( ! empty( $s['filter_categories'] ) ) {
			$args['category__in'] = array_map( 'absint', (array) $s['filter_categories'] );
		}

		// Offset only makes sense against a capped showcase — paginating
		// through "every post minus the first N" isn't a real use case, and
		// WP_Query's offset+posts_per_page=-1 combination is unreliable.
		if ( ! $paginate ) {
			$post_offset = max( 0, intval( $s['post_offset'] ?? 0 ) );
			if ( $post_offset > 0 ) {
				$args['offset'] = $post_offset;
			}
		}

		return new \WP_Query( $args );
	}

	/**
	 * Build the query for "Current Archive" source — auto-detects which
	 * real blog listing the visitor is on (category, tag, date, author
	 * archive, or the plain blog home) and queries accordingly. Falls
	 * back to "latest posts" in the Elementor editor and on any other
	 * page this gets dropped onto. Real pagination (server-paginated,
	 * $real_pagination true) only kicks in when Grid Pagination is on —
	 * otherwise this is a capped showcase, same as Manual Selection.
	 */
	private function build_current_query( $s, $real_pagination ) {
		$args = [
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'ignore_sticky_posts' => true,
			'orderby'             => in_array( ( $s['orderby'] ?? 'date' ), [ 'date', 'title', 'rand' ], true ) ? $s['orderby'] : 'date',
			'order'               => 'DESC',
		];

		if ( $real_pagination ) {
			$paged = max( 1, get_query_var( 'paged' ) ? get_query_var( 'paged' ) : ( get_query_var( 'page' ) ? get_query_var( 'page' ) : 1 ) );
			$args['posts_per_page'] = max( 1, intval( $s['items_per_page'] ?: 6 ) );
			$args['paged']          = $paged;
		} else {
			$args['posts_per_page'] = max( 1, intval( $s['limit'] ?: 3 ) );
		}

		if ( is_category() || is_tag() ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term ) {
				$args['tax_query'] = [ [ 'taxonomy' => $term->taxonomy, 'field' => 'term_id', 'terms' => $term->term_id ] ];
			}
		} elseif ( is_author() ) {
			$args['author'] = get_queried_object_id();
		} elseif ( is_date() ) {
			if ( is_day() ) {
				$args['year']  = get_query_var( 'year' );
				$args['monthnum'] = get_query_var( 'monthnum' );
				$args['day']   = get_query_var( 'day' );
			} elseif ( is_month() ) {
				$args['year']  = get_query_var( 'year' );
				$args['monthnum'] = get_query_var( 'monthnum' );
			} elseif ( is_year() ) {
				$args['year']  = get_query_var( 'year' );
			}
		}
		// is_home() and the editor fallback both need no extra filter —
		// "latest posts" is already correct.

		return new \WP_Query( $args );
	}

	/**
	 * Real, server-paginated nav for Current Archive + Grid Pagination —
	 * reuses the exact same CSS classes/active-state the client-side band
	 * pagination (assets/js/slider.js) builds for Manual
	 * Selection, so every existing Style tab control applies to both.
	 */
	private function render_real_pagination_nav( $query, $s ) {
		if ( $query->max_num_pages <= 1 ) {
			return;
		}
		$current      = max( 1, get_query_var( 'paged' ) ? get_query_var( 'paged' ) : 1 );
		$default_prev = '<svg viewBox="0 0 24 24" width="16" height="16"><path d="M15 18l-6-6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		$default_next = '<svg viewBox="0 0 24 24" width="16" height="16"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		$prev_text    = trim( (string) ( $s['pag_prev_text'] ?? '' ) );
		$next_text    = trim( (string) ( $s['pag_next_text'] ?? '' ) );
		?>
		<nav class="charity-grid-pagination" aria-label="<?php esc_attr_e( 'Posts pagination', 'charity' ); ?>">
			<?php if ( $current > 1 ) : ?>
				<a class="charity-grid-pagination__prev" href="<?php echo esc_url( get_pagenum_link( $current - 1 ) ); ?>" aria-label="<?php esc_attr_e( 'Previous page', 'charity' ); ?>">
					<?php $this->render_icon_or_default( $s['pag_prev_icon'] ?? [], $default_prev ); ?>
					<?php if ( '' !== $prev_text ) : ?><span class="charity-grid-pagination__label"><?php echo esc_html( $prev_text ); ?></span><?php endif; ?>
				</a>
			<?php else : ?>
				<span class="charity-grid-pagination__prev" aria-disabled="true">
					<?php $this->render_icon_or_default( $s['pag_prev_icon'] ?? [], $default_prev ); ?>
					<?php if ( '' !== $prev_text ) : ?><span class="charity-grid-pagination__label"><?php echo esc_html( $prev_text ); ?></span><?php endif; ?>
				</span>
			<?php endif; ?>

			<?php for ( $i = 1; $i <= $query->max_num_pages; $i++ ) : ?>
				<a class="charity-grid-pagination__num<?php echo $i === $current ? ' active' : ''; ?>"
				   href="<?php echo esc_url( get_pagenum_link( $i ) ); ?>"
				   aria-label="<?php echo esc_attr( sprintf( __( 'Page %d', 'charity' ), $i ) ); ?>"><?php echo esc_html( $i ); ?></a>
			<?php endfor; ?>

			<?php if ( $current < $query->max_num_pages ) : ?>
				<a class="charity-grid-pagination__next" href="<?php echo esc_url( get_pagenum_link( $current + 1 ) ); ?>" aria-label="<?php esc_attr_e( 'Next page', 'charity' ); ?>">
					<?php if ( '' !== $next_text ) : ?><span class="charity-grid-pagination__label"><?php echo esc_html( $next_text ); ?></span><?php endif; ?>
					<?php $this->render_icon_or_default( $s['pag_next_icon'] ?? [], $default_next ); ?>
				</a>
			<?php else : ?>
				<span class="charity-grid-pagination__next" aria-disabled="true">
					<?php if ( '' !== $next_text ) : ?><span class="charity-grid-pagination__label"><?php echo esc_html( $next_text ); ?></span><?php endif; ?>
					<?php $this->render_icon_or_default( $s['pag_next_icon'] ?? [], $default_next ); ?>
				</span>
			<?php endif; ?>
		</nav>
		<?php
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		$source = ( 'current_query' === ( $s['source'] ?? 'manual' ) ) ? 'current_query' : 'manual';

		// Real pagination only applies when Grid Pagination is explicitly
		// on — otherwise Current Archive is a capped showcase like Manual
		// Selection.
		$real_pagination = ( 'current_query' === $source && 'yes' === ( $s['grid_pagination'] ?? '' ) );

		$query = ( 'current_query' === $source )
			? $this->build_current_query( $s, $real_pagination )
			: $this->build_manual_query( $s );

		if ( ! $query->have_posts() ) {
			$is_editor = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode();
			if ( $is_editor || 'current_query' === $source ) {
				echo '<div style="padding:24px;text-align:center;border:1px dashed #cbd5e1;border-radius:12px;color:#64748b;">'
					. esc_html__( 'No posts found. Please check back soon.', 'charity' ) . '</div>';
			}
			return;
		}

		$title_limit_type  = $s['title_limit_type'] ?? 'none';
		$title_limit_count = $s['title_limit_count'] ?? 30;

		$show_date    = 'yes' === ( $s['show_date'] ?? 'yes' );
		$show_cat     = 'yes' === ( $s['show_cat'] ?? 'yes' );
		$show_excerpt = 'yes' === ( $s['show_excerpt'] ?? '' );
		$show_button  = 'yes' === ( $s['show_button'] ?? 'yes' );
		$hover_zoom   = 'yes' === ( $s['hover_zoom'] ?? 'yes' );
		$image_size   = $s['image_size'] ?: 'large';
		$date_format  = $s['date_format'] ?: 'd M, Y';
		$excerpt_len  = max( 5, intval( $s['excerpt_words'] ?: 15 ) );

		$tag = $s['title_tag'] ?? 'h3';
		if ( ! in_array( $tag, [ 'h2', 'h3', 'h4', 'h5', 'div' ], true ) ) {
			$tag = 'h3';
		}

		$default_btn_arrow = '<svg viewBox="0 0 24 24" width="12" height="12"><path d="M7 17 17 7M9 7h8v8" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		$default_prev      = '<svg viewBox="0 0 24 24" width="18" height="18"><path d="M15 18l-6-6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		$default_next      = '<svg viewBox="0 0 24 24" width="18" height="18"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

		$config = [
			'desktop'    => max( 1, intval( ( $s['slides_per_view'] ?? 3 ) ?: 3 ) ),
			'tablet'     => max( 1, intval( ( $s['slides_per_view_tablet'] ?? 2 ) ?: 2 ) ),
			'mobile'     => max( 1, intval( ( $s['slides_per_view_mobile'] ?? 1 ) ?: 1 ) ),
			'gap'        => isset( $s['space_between']['size'] ) ? intval( $s['space_between']['size'] ) : 24,
			'gapTablet'  => isset( $s['space_between_tablet']['size'] ) ? intval( $s['space_between_tablet']['size'] ) : 16,
			'gapMobile'  => isset( $s['space_between_mobile']['size'] ) ? intval( $s['space_between_mobile']['size'] ) : 12,
			'autoplay'   => 'yes' === ( $s['autoplay'] ?? '' ),
			'delay'      => intval( $s['autoplay_delay'] ?: 5000 ),
			'pauseHover' => 'yes' === ( $s['pause_on_hover'] ?? '' ),
			'loop'       => 'yes' === ( $s['loop'] ?? '' ),
			'speed'      => intval( $s['speed'] ?: 600 ),
			// All active Elementor breakpoints (incl. custom: Laptop, Mobile Extra, ...)
			'bps'        => function_exists( 'charity_slider_breakpoints_config' )
				? charity_slider_breakpoints_config( $s, 'slides_per_view', 'space_between', 3, 24 )
				: [],
		];

		$valid = static function( $v ) {
			return in_array( $v, [ 'grid', 'slider' ], true ) ? $v : '';
		};
		$modes = [
			'desktop' => $valid( $s['layout'] ?? 'grid' ) ?: 'grid',
			'tablet'  => $valid( $s['layout_tablet'] ?? '' ),
			'mobile'  => $valid( $s['layout_mobile'] ?? '' ),
		];
		$modes = array_filter( $modes );

		$wrap_classes = 'charity-blog charity-slider' . ( $hover_zoom ? ' charity-blog--zoom' : '' );

		// Numbered pagination in grid mode.
		// Current Archive uses the real, server-paginated nav instead of
		// the client-side band-slicer — no per-page/bands data for that
		// case, so assets/js/slider.js's pagBuild() leaves the
		// server-rendered <nav> alone (it early-returns when the
		// data-grid-per-page attribute is absent).
		$grid_pag  = 'yes' === ( $s['grid_pagination'] ?? '' );
		$page_size = max( 1, intval( ( $s['items_per_page'] ?? 6 ) ?: 6 ) );
		$per_bands = ( $grid_pag && ! $real_pagination && function_exists( 'charity_responsive_number_bands' ) )
			? charity_responsive_number_bands( $s, 'items_per_page', 6 )
			: [];
		?>
		<div class="<?php echo esc_attr( $wrap_classes ); ?>"
		     data-charity-slider="<?php echo esc_attr( wp_json_encode( $config ) ); ?>"
		     data-charity-modes="<?php echo esc_attr( wp_json_encode( $modes ) ); ?>"<?php
			if ( $grid_pag && ! $real_pagination ) {
				echo ' data-grid-per-page="' . esc_attr( $page_size ) . '"';
				if ( $per_bands ) {
					echo " data-grid-per-page-bps='" . esc_attr( wp_json_encode( $per_bands ) ) . "'";
				}
			}
		?>>

			<div class="swiper charity-slider__swiper">
				<div class="swiper-wrapper">
					<?php while ( $query->have_posts() ) : $query->the_post();
						$permalink = get_permalink();
						$img_url   = get_the_post_thumbnail_url( get_the_ID(), $image_size );
						$cats      = get_the_category();
						$cat_name  = ! empty( $cats ) ? $cats[0]->name : '';
						?>
						<div class="swiper-slide">
							<article class="charity-blog-card">

								<a class="charity-blog-card__media" href="<?php echo esc_url( $permalink ); ?>">
									<?php if ( $img_url ) : ?>
										<img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" loading="lazy">
									<?php else : ?>
										<span class="charity-blog-card__placeholder"></span>
									<?php endif; ?>
									<?php if ( 'yes' === ( $s['show_image_overlay'] ?? '' ) ) : ?>
										<span class="charity-blog-card__media-overlay" aria-hidden="true"></span>
									<?php endif; ?>
								</a>

								<div class="charity-blog-card__body">
								<?php // __content is display:contents in most designs (children flow
								      // straight into the body), but the Overlay design turns it into
								      // a column so meta+title stack left of the button. ?>
								<div class="charity-blog-card__content">
								<?php if ( ( $show_date ) || ( $show_cat && $cat_name ) ) : ?>
									<div class="charity-blog-card__meta">
										<?php if ( $show_date ) : ?>
											<span class="charity-blog-card__date">
												<?php if ( ! empty( $s['date_icon']['value'] ) ) : ?>
													<span class="charity-blog-card__date-icon" aria-hidden="true"><?php Icons_Manager::render_icon( $s['date_icon'], [ 'aria-hidden' => 'true' ] ); ?></span>
												<?php endif; ?>
												<?php echo esc_html( get_the_date( $date_format ) ); ?>
											</span>
										<?php endif; ?>
										<?php if ( $show_cat && $cat_name ) : ?>
											<span class="charity-blog-card__cat">
												<?php if ( ! empty( $s['cat_icon']['value'] ) ) : ?>
													<span class="charity-blog-card__cat-icon" aria-hidden="true"><?php Icons_Manager::render_icon( $s['cat_icon'], [ 'aria-hidden' => 'true' ] ); ?></span>
												<?php endif; ?>
												<?php echo esc_html( $cat_name ); ?>
											</span>
										<?php endif; ?>
									</div>
								<?php endif; ?>

								<?php $title_limit = charity_resolve_title_limit( get_the_title(), $title_limit_type, $title_limit_count ); ?>
								<<?php echo $tag; ?> class="charity-blog-card__title<?php echo esc_attr( $title_limit['class'] ); ?>"<?php echo $title_limit['attr']; /* phpcs:ignore WordPress.Security.EscapeOutput -- pre-escaped by charity_resolve_title_limit() */ ?>>
									<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title_limit['text'] ); ?></a>
								</<?php echo $tag; ?>>

								<?php if ( $show_excerpt ) : ?>
									<div class="charity-blog-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), $excerpt_len ) ); ?></div>
								<?php endif; ?>
								</div><!-- .charity-blog-card__content -->

								<?php if ( $show_button ) : ?>
									<a class="charity-blog-card__btn" href="<?php echo esc_url( $permalink ); ?>">
										<?php if ( ! empty( $s['button_text'] ) ) : ?>
											<span class="charity-blog-card__btn-text"><?php echo esc_html( $s['button_text'] ); ?></span>
										<?php endif; ?>
										<span class="charity-blog-card__btn-circle" aria-hidden="true">
											<?php $this->render_icon_or_default( $s['button_icon'] ?? [], $default_btn_arrow ); ?>
										</span>
									</a>
								<?php endif; ?>
								</div><!-- .charity-blog-card__body -->

							</article>
						</div>
					<?php endwhile; wp_reset_postdata(); ?>
				</div>
			</div>

			<?php if ( $real_pagination ) : ?>
				<?php $this->render_real_pagination_nav( $query, $s ); ?>
			<?php elseif ( $grid_pag ) : ?>
				<nav class="charity-grid-pagination" aria-label="<?php esc_attr_e( 'Posts pagination', 'charity' ); ?>"><?php echo charity_grid_pagination_templates( $s ); // phpcs:ignore WordPress.Security.EscapeOutput -- helper escapes internally. ?></nav>
			<?php endif; ?>

			<?php if ( 'yes' === ( $s['show_pagination'] ?? 'yes' ) ) : ?>
				<div class="swiper-pagination charity-slider__dots charity-slider__dots--outside"></div>
			<?php endif; ?>

			<?php if ( 'yes' === ( $s['show_navigation'] ?? '' ) ) : ?>
				<button type="button" class="charity-slider__nav charity-slider__prev" aria-label="<?php esc_attr_e( 'Previous', 'charity' ); ?>">
					<?php $this->render_icon_or_default( $s['nav_prev_icon'] ?? [], $default_prev ); ?>
				</button>
				<button type="button" class="charity-slider__nav charity-slider__next" aria-label="<?php esc_attr_e( 'Next', 'charity' ); ?>">
					<?php $this->render_icon_or_default( $s['nav_next_icon'] ?? [], $default_next ); ?>
				</button>
			<?php endif; ?>

		</div>
		<?php
	}
}
