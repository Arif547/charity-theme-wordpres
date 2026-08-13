<?php
/**
 * Elementor Widget: Archive Title
 *
 * A single generic widget for any archive-type Theme Builder template
 * (Archive, Blog Archive, Category, Tag, Author, Date, and any other
 * taxonomy archive) — it just wraps
 * WordPress's own get_the_archive_title()/get_the_archive_description(),
 * which already resolves the correct text for whichever archive the
 * visitor is actually on. No per-taxonomy widget needed.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

class Charity_Widget_Archive_Title extends Widget_Base {

	public function get_name()       { return 'charity_archive_title'; }
	public function get_title()      { return __( 'Archive Title', 'charity' ); }
	public function get_icon()       { return 'eicon-archive-title'; }
	public function get_categories() { return [ 'charity-content' ]; }
	public function get_keywords()   { return [ 'archive', 'title', 'category', 'tag', 'taxonomy', 'author', 'date', 'heading', 'charity' ]; }
	public function get_style_depends() { return [ 'charity-archive-title' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT ═══════════════ */
		$this->start_controls_section( 'section_content', [
			'label' => __( 'Title', 'charity' ),
		] );

		$this->add_control( 'html_tag', [
			'label'   => __( 'HTML Tag', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [ 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => 'p', 'div' => 'div' ],
			'default' => 'h1',
		] );

		$this->add_control( 'remove_prefix', [
			'label'        => __( 'Remove Prefix', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'description'  => __( 'WordPress normally prefixes the title, e.g. "Category: Adventure". Turn this on to show just "Adventure".', 'charity' ),
		] );

		$this->add_control( 'show_description', [
			'label'        => __( 'Show Description', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'description'  => __( 'The term/author description, when one is set (each taxonomy term or Blog Category has its own description field).', 'charity' ),
			'separator'    => 'before',
		] );

		$this->add_responsive_control( 'align', [
			'label'     => __( 'Alignment', 'charity' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => [
				'left'   => [ 'title' => __( 'Left', 'charity' ),   'icon' => 'eicon-text-align-left' ],
				'center' => [ 'title' => __( 'Center', 'charity' ), 'icon' => 'eicon-text-align-center' ],
				'right'  => [ 'title' => __( 'Right', 'charity' ),  'icon' => 'eicon-text-align-right' ],
			],
			'selectors' => [ '{{WRAPPER}} .charity-archive-title-wrap' => 'text-align: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Title ═══════════════ */
		$this->start_controls_section( 'section_style_title', [
			'label' => __( 'Title', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'title_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-archive-title' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'title_typo',
			'selector'       => '{{WRAPPER}} .charity-archive-title',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 32 ] ],
				'font_weight' => [ 'default' => '800' ],
			],
		] );

		$this->add_responsive_control( 'title_margin', [
			'label'      => __( 'Margin', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', 'rem', '%' ],
			'selectors'  => [ '{{WRAPPER}} .charity-archive-title' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Description ═══════════════ */
		$this->start_controls_section( 'section_style_desc', [
			'label'     => __( 'Description', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_description' => 'yes' ],
		] );

		$this->add_control( 'desc_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'selectors' => [ '{{WRAPPER}} .charity-archive-title__desc' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'desc_typo',
			'selector' => '{{WRAPPER}} .charity-archive-title__desc',
		] );

		$this->add_responsive_control( 'desc_gap', [
			'label'     => __( 'Gap From Title', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 10 ],
			'selectors' => [ '{{WRAPPER}} .charity-archive-title__desc' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$tag = in_array( $s['html_tag'], [ 'h1', 'h2', 'h3', 'h4', 'p', 'div' ], true ) ? $s['html_tag'] : 'h1';

		$remove_prefix = 'yes' === ( $s['remove_prefix'] ?? '' );
		$show_desc     = 'yes' === ( $s['show_description'] ?? '' );

		$is_edit = class_exists( '\Elementor\Plugin' )
			&& ( \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode() );

		// WordPress's own get_the_archive_title_prefix filter (5.5+) is the
		// robust, locale-safe way to drop the "Category: " style prefix —
		// far safer than regex-stripping known prefix strings ourselves.
		if ( $remove_prefix ) {
			add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );
		}
		$title = get_the_archive_title();
		if ( $remove_prefix ) {
			remove_filter( 'get_the_archive_title_prefix', '__return_empty_string' );
		}

		$description = $show_desc ? get_the_archive_description() : '';

		// Editing/previewing the raw Theme Builder template is not a real
		// archive request (no real category/tag/date/author in the URL),
		// so WordPress's own functions return nothing here — show a
		// realistic sample instead, purely so the admin can style it.
		// Never shown to a real front-end visitor.
		if ( $is_edit && '' === trim( wp_strip_all_tags( (string) $title ) ) ) {
			$title = $remove_prefix
				? __( 'Sample Archive Title', 'charity' )
				: __( 'Category: Sample Archive Title', 'charity' );
			if ( $show_desc && '' === trim( wp_strip_all_tags( (string) $description ) ) ) {
				$description = '<p>' . esc_html__( 'This is where the category, location, or author description appears, when one is set.', 'charity' ) . '</p>';
			}
		}

		if ( ! $is_edit && '' === trim( wp_strip_all_tags( (string) $title ) ) ) {
			return; // Real front end, genuinely no archive title available — render nothing rather than an empty heading.
		}
		?>
		<div class="charity-archive-title-wrap">
			<<?php echo esc_attr( $tag ); ?> class="charity-archive-title"><?php echo $title; // phpcs:ignore WordPress.Security.EscapeOutput -- WP core archive-title string, same trust level as the_archive_title(). ?></<?php echo esc_attr( $tag ); ?>>
			<?php if ( $show_desc && $description ) : ?>
				<div class="charity-archive-title__desc"><?php echo wp_kses_post( $description ); ?></div>
			<?php endif; ?>
		</div>
		<?php
	}
}
