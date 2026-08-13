<?php
/**
 * Elementor Widget: Post Comments
 *
 * Full comment list (threaded replies, avatars) + comment form for the
 * current singular post/page, fully styleable from the Style tab. Reuses
 * WordPress's own comment machinery — comments_template() (pointed at a
 * blank file, see templates/charity-comments-noop.php) does the actual
 * fetch/threading/pagination/password-check work; this widget only owns
 * the markup (via Charity_Comment_Walker below) and the comment_form()
 * field templates, both styled through Elementor controls instead of
 * hardcoded CSS.
 *
 * Graceful everywhere it can't render for real: a friendly placeholder in
 * the Elementor editor when the current context has no comments to show
 * (e.g. editing a Theme Builder template, which isn't a real post), and
 * silent (nothing output) on the live frontend in that same situation so
 * it never leaves a broken-looking gap on a page it doesn't belong on.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

/**
 * Comment markup — same structure as WP core's own html5_comment(), just
 * with charity-prefixed classes so every part is independently styleable.
 */
class Charity_Comment_Walker extends Walker_Comment {

	public function start_lvl( &$output, $depth = 0, $args = array() ) {
		$output .= '<ul class="charity-comments__children">';
	}

	public function end_lvl( &$output, $depth = 0, $args = array() ) {
		$output .= '</ul>';
	}

	protected function html5_comment( $comment, $depth, $args ) {
		$show_avatar = ! empty( $args['avatar_size'] );
		?>
		<li id="comment-<?php comment_ID(); ?>" <?php comment_class( $this->has_children ? 'parent charity-comments__item' : 'charity-comments__item' ); ?>>
			<article id="div-comment-<?php comment_ID(); ?>" class="charity-comments__body">

				<div class="charity-comments__meta">
					<?php if ( $show_avatar ) : ?>
						<div class="charity-comments__avatar"><?php echo get_avatar( $comment, (int) $args['avatar_size'] ); ?></div>
					<?php endif; ?>
					<div class="charity-comments__meta-text">
						<div class="charity-comments__author"><?php echo get_comment_author_link( $comment ); // phpcs:ignore WordPress.Security.EscapeOutput -- core function, already escaped. ?></div>
						<div class="charity-comments__date">
							<a href="<?php echo esc_url( get_comment_link( $comment, $args ) ); ?>">
								<?php
								printf(
									/* translators: 1: comment date, 2: comment time */
									esc_html__( '%1$s at %2$s', 'charity' ),
									esc_html( get_comment_date( '', $comment ) ),
									esc_html( get_comment_time() )
								);
								?>
							</a>
							<?php edit_comment_link( esc_html__( '(Edit)', 'charity' ), ' ', '' ); ?>
						</div>
					</div>
				</div>

				<?php if ( '0' === $comment->comment_approved ) : ?>
					<p class="charity-comments__pending"><?php esc_html_e( 'Your comment is awaiting moderation.', 'charity' ); ?></p>
				<?php endif; ?>

				<div class="charity-comments__text">
					<?php comment_text( $comment, $args ); ?>
				</div>

				<?php
				comment_reply_link(
					array_merge(
						$args,
						array(
							'add_below' => 'div-comment',
							'depth'     => $depth,
							'max_depth' => $args['max_depth'],
							'before'    => '<div class="charity-comments__reply">',
							'after'     => '</div>',
						)
					)
				);
				?>
			</article>
		<?php
		// No closing </li> here on purpose — Walker_Comment::end_el()
		// (inherited, not overridden) prints it after this comment's
		// children have been walked, exactly like WP core's own
		// html5_comment(). Closing it here too would double up the tag.
	}
}

class Charity_Widget_Post_Comments extends Widget_Base {

	public function get_name()       { return 'charity_post_comments'; }
	public function get_title()      { return __( 'Post Comments', 'charity' ); }
	public function get_icon()       { return 'eicon-comments'; }
	public function get_categories() { return [ 'charity-content' ]; }
	public function get_keywords()   { return [ 'comment', 'comments', 'reply', 'discussion', 'post', 'charity' ]; }

	public function get_style_depends()  { return [ 'charity-post-comments' ]; }
	public function get_script_depends() { return [ 'comment-reply' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT: Comments List ═══════════════ */
		$this->start_controls_section( 'section_list', [
			'label' => __( 'Comments List', 'charity' ),
		] );

		$this->add_control( 'show_title', [
			'label'        => __( 'Show Count Heading', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->add_control( 'show_avatar', [
			'label'        => __( 'Show Avatar', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->add_control( 'reverse_top_level', [
			'label'        => __( 'Newest First', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'description'  => __( 'Top-level comments only — replies always stay under their parent.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Comment Form ═══════════════ */
		$this->start_controls_section( 'section_form', [
			'label' => __( 'Comment Form', 'charity' ),
		] );

		$this->add_control( 'show_form', [
			'label'        => __( 'Show Comment Form', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->add_control( 'form_title', [
			'label'     => __( 'Form Title', 'charity' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'Leave a Comment', 'charity' ),
			'condition' => [ 'show_form' => 'yes' ],
		] );

		$this->add_control( 'submit_text', [
			'label'     => __( 'Submit Button Text', 'charity' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'Post Comment', 'charity' ),
			'condition' => [ 'show_form' => 'yes' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Messages ═══════════════ */
		$this->start_controls_section( 'section_messages', [
			'label' => __( 'Messages', 'charity' ),
		] );

		$this->add_control( 'no_comments_text', [
			'label'   => __( 'No Comments Yet', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Be the first to comment!', 'charity' ),
		] );

		$this->add_control( 'closed_text', [
			'label'   => __( 'Comments Closed', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Comments are closed.', 'charity' ),
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Layout ═══════════════ */
		$this->start_controls_section( 'section_style_layout', [
			'label' => __( 'Layout', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'title_color', [
			'label'     => __( 'Count Heading Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d2327',
			'condition' => [ 'show_title' => 'yes' ],
			'selectors' => [ '{{WRAPPER}} .charity-comments__title' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'      => 'title_typography',
			'selector'  => '{{WRAPPER}} .charity-comments__title',
			'condition' => [ 'show_title' => 'yes' ],
		] );

		$this->add_responsive_control( 'comments_gap', [
			'label'     => __( 'Gap Between Comments', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 22 ],
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-comments__item' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'nested_indent', [
			'label'     => __( 'Reply Indent', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'   => [ 'size' => 40 ],
			'selectors' => [ '{{WRAPPER}} .charity-comments__children' => 'padding-inline-start: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'divider_color', [
			'label'     => __( 'Divider Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#e5e7eb',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-comments__item' => 'border-top-color: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'divider_width', [
			'label'     => __( 'Divider Width', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 6 ] ],
			'default'   => [ 'size' => 1 ],
			'selectors' => [ '{{WRAPPER}} .charity-comments__item' => 'border-top-width: {{SIZE}}{{UNIT}}; border-top-style: solid;' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Avatar ═══════════════ */
		$this->start_controls_section( 'section_style_avatar', [
			'label'     => __( 'Avatar', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_avatar' => 'yes' ],
		] );

		$this->add_responsive_control( 'avatar_size', [
			'label'     => __( 'Size', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 20, 'max' => 100 ] ],
			'default'   => [ 'size' => 48 ],
			'selectors' => [ '{{WRAPPER}} .charity-comments__avatar img' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'avatar_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'size_units'=> [ 'px', '%' ],
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 50 ], '%' => [ 'min' => 0, 'max' => 50 ] ],
			'default'   => [ 'unit' => '%', 'size' => 50 ],
			'selectors' => [ '{{WRAPPER}} .charity-comments__avatar img' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'avatar_border',
			'selector' => '{{WRAPPER}} .charity-comments__avatar img',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Author & Date ═══════════════ */
		$this->start_controls_section( 'section_style_meta', [
			'label' => __( 'Author & Date', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'author_color', [
			'label'     => __( 'Author Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d2327',
			'selectors' => [
				'{{WRAPPER}} .charity-comments__author'   => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-comments__author a' => 'color: {{VALUE}};',
			],
		] );

		$this->add_control( 'author_color_hover', [
			'label'     => __( 'Author Hover Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-comments__author a:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'      => 'author_typography',
			'selector'  => '{{WRAPPER}} .charity-comments__author',
			'separator' => 'before',
		] );

		$this->add_control( 'date_color', [
			'label'     => __( 'Date Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#6b7280',
			'separator' => 'before',
			'selectors' => [
				'{{WRAPPER}} .charity-comments__date'   => 'color: {{VALUE}};',
				'{{WRAPPER}} .charity-comments__date a' => 'color: {{VALUE}};',
			],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'date_typography',
			'selector' => '{{WRAPPER}} .charity-comments__date',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Comment Text ═══════════════ */
		$this->start_controls_section( 'section_style_text', [
			'label' => __( 'Comment Text', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'text_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#374151',
			'selectors' => [ '{{WRAPPER}} .charity-comments__text' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'text_link_color', [
			'label'     => __( 'Link Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-comments__text a' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'text_typography',
			'selector' => '{{WRAPPER}} .charity-comments__text',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Reply Link ═══════════════ */
		$this->start_controls_section( 'section_style_reply', [
			'label' => __( 'Reply Link', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'reply_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-comments__reply a' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'reply_color_hover', [
			'label'     => __( 'Hover Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#000000',
			'selectors' => [ '{{WRAPPER}} .charity-comments__reply a:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'      => 'reply_typography',
			'selector'  => '{{WRAPPER}} .charity-comments__reply a',
			'separator' => 'before',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Info Messages ═══════════════ */
		$this->start_controls_section( 'section_style_messages', [
			'label' => __( 'Messages', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'message_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#6b7280',
			'selectors' => [ '{{WRAPPER}} .charity-comments__none, {{WRAPPER}} .charity-comments__closed' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'message_typography',
			'selector' => '{{WRAPPER}} .charity-comments__none, {{WRAPPER}} .charity-comments__closed',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Comment Form ═══════════════ */
		$this->start_controls_section( 'section_style_form', [
			'label'     => __( 'Comment Form', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_form' => 'yes' ],
		] );

		$this->add_control( 'form_title_color', [
			'label'     => __( 'Form Title Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d2327',
			'selectors' => [ '{{WRAPPER}} .charity-comments__form-title' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'form_title_typography',
			'selector' => '{{WRAPPER}} .charity-comments__form-title',
		] );

		$this->add_control( 'label_color', [
			'label'     => __( 'Field Label Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d2327',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-comments__field label' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'label_typography',
			'selector' => '{{WRAPPER}} .charity-comments__field label',
		] );

		$this->add_responsive_control( 'field_gap', [
			'label'     => __( 'Field Gap', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'default'   => [ 'size' => 16 ],
			'separator' => 'before',
			// The form is a flex row-wrap container (Name/Email share a row,
			// Website + Comment span full width) — a single `gap` handles
			// both the row and column spacing.
			'selectors' => [ '{{WRAPPER}} .charity-comments__form' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'field_padding', [
			'label'      => __( 'Field Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '11', 'right' => '16', 'bottom' => '11', 'left' => '16', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-comments__input, {{WRAPPER}} .charity-comments__textarea' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'field_radius', [
			'label'     => __( 'Field Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 8 ],
			'selectors' => [ '{{WRAPPER}} .charity-comments__input, {{WRAPPER}} .charity-comments__textarea' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'field_typography',
			'selector' => '{{WRAPPER}} .charity-comments__input, {{WRAPPER}} .charity-comments__textarea',
		] );

		$this->start_controls_tabs( 'field_tabs' );

		$this->start_controls_tab( 'field_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'field_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-comments__input, {{WRAPPER}} .charity-comments__textarea' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'field_text_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d2327',
			'selectors' => [ '{{WRAPPER}} .charity-comments__input, {{WRAPPER}} .charity-comments__textarea' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'           => 'field_border',
			'selector'       => '{{WRAPPER}} .charity-comments__input, {{WRAPPER}} .charity-comments__textarea',
			'fields_options' => [
				'color' => [ 'default' => '#d5dbe0' ],
				'width' => [ 'default' => [ 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1', 'unit' => 'px' ] ],
			],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'field_tab_focus', [ 'label' => __( 'Focus', 'charity' ) ] );

		$this->add_control( 'field_border_color_focus', [
			'label'     => __( 'Border Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-comments__input:focus, {{WRAPPER}} .charity-comments__textarea:focus' => 'border-color: {{VALUE}};' ],
		] );

		$this->add_control( 'field_shadow_focus', [
			'label'     => __( 'Focus Ring', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(26,26,26,0.15)',
			'selectors' => [ '{{WRAPPER}} .charity-comments__input:focus, {{WRAPPER}} .charity-comments__textarea:focus' => 'box-shadow: 0 0 0 3px {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control( 'textarea_height', [
			'label'     => __( 'Textarea Height', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 60, 'max' => 400 ] ],
			'default'   => [ 'size' => 140 ],
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-comments__textarea' => 'height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Submit Button ═══════════════ */
		/*
		 * Same control IDs + .etb-button selector as Button and the
		 * Contact Form's submit button — one shared visual language for
		 * every button-like element in the theme.
		 */
		$this->start_controls_section( 'section_style_button', [
			'label'     => __( 'Submit Button', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_form' => 'yes' ],
		] );

		$this->start_controls_tabs( 'button_style_tabs' );

		$this->start_controls_tab( 'button_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'bg_color', [
			'label'     => __( 'Background Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .etb-button' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'text_color_btn', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .etb-button' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'button_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'bg_color_hover', [
			'label'     => __( 'Background Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .etb-button:hover' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_control( 'text_color_hover', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .etb-button:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'button_shadow_hover',
			'label'    => __( 'Box Shadow', 'charity' ),
			'selector' => '{{WRAPPER}} .etb-button:hover',
		] );

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'            => 'typography',
			'selector'        => '{{WRAPPER}} .etb-button',
			'separator'       => 'before',
			'fields_options'  => [
				'font_size'      => [ 'default' => [ 'unit' => 'px', 'size' => 14 ] ],
				'font_weight'    => [ 'default' => 'bold' ],
				'letter_spacing' => [ 'default' => [ 'unit' => 'px', 'size' => 0.5 ] ],
			],
		] );

		$this->add_responsive_control( 'button_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%' ],
			'default'    => [ 'top' => 12, 'right' => 26, 'bottom' => 12, 'left' => 26, 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .etb-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'button_radius', [
			'label'      => __( 'Border Radius', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', '%', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ], '%' => [ 'min' => 0, 'max' => 50 ] ],
			'default'    => [ 'unit' => 'px', 'size' => 8 ],
			'selectors'  => [ '{{WRAPPER}} .etb-button' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'button_border',
			'selector' => '{{WRAPPER}} .etb-button',
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'button_shadow',
			'selector' => '{{WRAPPER}} .etb-button',
		] );

		$this->end_controls_section();
	}

	/**
	 * Custom comment_form() field templates, styled to match the rest of
	 * the widget (same .charity-comments__field/__input/__textarea classes
	 * the Style tab controls above target).
	 */
	private function comment_form_args( $s ) {
		$commenter = wp_get_current_commenter();
		$req       = get_option( 'require_name_email' );
		$html_req  = $req ? ' required' : '';
		$html_star = $req ? ' <span class="charity-comments__req">*</span>' : '';

		$fields = array(
			'author' => '<div class="charity-comments__field"><label for="author">' . esc_html__( 'Name', 'charity' ) . $html_star . '</label>'
				. '<input id="author" name="author" type="text" class="charity-comments__input" value="' . esc_attr( $commenter['comment_author'] ) . '"' . $html_req . '></div>',
			'email'  => '<div class="charity-comments__field"><label for="email">' . esc_html__( 'Email', 'charity' ) . $html_star . '</label>'
				. '<input id="email" name="email" type="email" class="charity-comments__input" value="' . esc_attr( $commenter['comment_author_email'] ) . '"' . $html_req . '></div>',
			'url'    => '<div class="charity-comments__field"><label for="url">' . esc_html__( 'Website', 'charity' ) . '</label>'
				. '<input id="url" name="url" type="url" class="charity-comments__input" value="' . esc_attr( $commenter['comment_author_url'] ) . '"></div>',
		);

		return array(
			'title_reply'         => esc_html( $s['form_title'] ?: __( 'Leave a Comment', 'charity' ) ),
			'title_reply_before'  => '<h3 class="charity-comments__form-title" id="reply-title">',
			'title_reply_after'   => '</h3>',
			'class_form'          => 'charity-comments__form',
			'comment_notes_before' => '',
			'comment_notes_after'  => '',
			'fields'              => $fields,
			'comment_field'       => '<div class="charity-comments__field charity-comments__field--message"><label for="comment">' . esc_html__( 'Comment', 'charity' ) . ' <span class="charity-comments__req">*</span></label>'
				. '<textarea id="comment" name="comment" class="charity-comments__textarea" rows="6" required></textarea></div>',
			'submit_button'       => '<button name="%1$s" type="submit" id="%2$s" class="%3$s etb-button">%4$s</button>',
			'label_submit'        => esc_html( $s['submit_text'] ?: __( 'Post Comment', 'charity' ) ),
			'class_submit'        => 'charity-comments__submit',
		);
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$is_editor = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode();
		$post_id   = get_the_ID();

		$unavailable_reason = '';
		if ( ! $post_id || ! is_singular() ) {
			$unavailable_reason = __( 'Post Comments only renders on a singular post/page — not here.', 'charity' );
		} elseif ( ! post_type_supports( get_post_type( $post_id ), 'comments' ) ) {
			$unavailable_reason = __( 'This post type does not support comments.', 'charity' );
		} elseif ( post_password_required( $post_id ) ) {
			$unavailable_reason = __( 'This post is password-protected — comments are hidden until it is unlocked.', 'charity' );
		}

		if ( '' !== $unavailable_reason ) {
			if ( $is_editor ) {
				echo '<div class="charity-comments-placeholder" style="padding:24px;text-align:center;border:1px dashed #cbd5e1;border-radius:12px;color:#64748b;">' . esc_html( $unavailable_reason ) . '</div>';
			}
			return;
		}

		// Reuse WP core's own comment fetch/threading/pagination logic —
		// see templates/charity-comments-noop.php for why.
		ob_start();
		comments_template( '/templates/charity-comments-noop.php', true );
		ob_get_clean();

		$show_avatar = 'yes' === ( $s['show_avatar'] ?? 'yes' );
		$avatar_size = $show_avatar ? max( 1, intval( $s['avatar_size']['size'] ?? 48 ) ) : 0;

		echo '<div class="charity-comments">';

		if ( have_comments() ) {
			if ( 'yes' === ( $s['show_title'] ?? 'yes' ) ) {
				$count = get_comments_number();
				echo '<h2 class="charity-comments__title">';
				if ( 1 === (int) $count ) {
					esc_html_e( 'One Comment', 'charity' );
				} else {
					printf(
						/* translators: %s: comment count */
						esc_html( _n( '%s Comment', '%s Comments', $count, 'charity' ) ),
						esc_html( number_format_i18n( $count ) )
					);
				}
				echo '</h2>';
			}

			echo '<ul class="charity-comments__list">';
			wp_list_comments( array(
				'walker'            => new Charity_Comment_Walker(),
				'avatar_size'       => $avatar_size,
				'reverse_top_level' => 'yes' === ( $s['reverse_top_level'] ?? '' ),
				'short_ping'        => true,
			) );
			echo '</ul>';

			the_comments_pagination( array(
				'prev_text' => __( '&laquo; Older Comments', 'charity' ),
				'next_text' => __( 'Newer Comments &raquo;', 'charity' ),
			) );
		} elseif ( comments_open() ) {
			echo '<p class="charity-comments__none">' . esc_html( $s['no_comments_text'] ?: __( 'Be the first to comment!', 'charity' ) ) . '</p>';
		}

		if ( ! comments_open() ) {
			echo '<p class="charity-comments__closed">' . esc_html( $s['closed_text'] ?: __( 'Comments are closed.', 'charity' ) ) . '</p>';
		} elseif ( 'yes' === ( $s['show_form'] ?? 'yes' ) ) {
			echo '<div class="charity-comments__form-wrap">';
			comment_form( $this->comment_form_args( $s ) );
			echo '</div>';
		}

		echo '</div><!-- .charity-comments -->';
	}
}
