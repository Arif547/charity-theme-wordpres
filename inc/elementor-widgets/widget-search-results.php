<?php
/**
 * Elementor Widget: Search Results Loop
 *
 * Meant for the "Search Results" Theme Builder template. Uses WordPress's
 * OWN main search query (`global $wp_query`, already built correctly by
 * WordPress for `is_search()` — spans every public, non-excluded-from-
 * search post type) rather than running an independent query. Result
 * cards adapt per post type: a WooCommerce product result shows its
 * price like a shop grid, everything else shows date + excerpt like a
 * blog result.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

class Charity_Widget_Search_Results extends Widget_Base {

	public function get_name()       { return 'charity_search_results'; }
	public function get_title()      { return __( 'Search Results Loop', 'charity' ); }
	public function get_icon()       { return 'eicon-search-results'; }
	public function get_categories() { return [ 'charity-content' ]; }
	public function get_keywords()   { return [ 'search', 'results', 'loop', 'charity' ]; }
	public function get_style_depends() { return [ 'charity-archive-widgets' ]; }

	protected function register_controls() {

		/* ═══════════════ CONTENT: Heading ═══════════════ */
		$this->start_controls_section( 'section_heading', [
			'label' => __( 'Results Heading', 'charity' ),
		] );

		$this->add_control( 'show_heading', [
			'label'        => __( 'Show Heading', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->add_control( 'heading_text', [
			'label'       => __( 'Heading Text', 'charity' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => __( '{count} results found for "{query}"', 'charity' ),
			'description' => __( 'Use {count} and {query} as placeholders.', 'charity' ),
			'condition'   => [ 'show_heading' => 'yes' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Card ═══════════════ */
		$this->start_controls_section( 'section_card', [
			'label' => __( 'Card', 'charity' ),
		] );

		$this->add_control( 'columns', [
			'label'   => __( 'Columns', 'charity' ),
			'type'    => Controls_Manager::NUMBER,
			'min'     => 1,
			'max'     => 4,
			'default' => 3,
		] );

		$this->add_control( 'show_type_badge', [
			'label'        => __( 'Show Content Type Badge', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'description'  => __( 'e.g. "Product", "Post", "Page" — helps visitors scan mixed results.', 'charity' ),
		] );

		$this->add_control( 'excerpt_words', [
			'label'   => __( 'Excerpt Word Limit', 'charity' ),
			'type'    => Controls_Manager::NUMBER,
			'min'     => 5,
			'max'     => 60,
			'default' => 18,
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: No Results ═══════════════ */
		$this->start_controls_section( 'section_empty', [
			'label' => __( 'No Results', 'charity' ),
		] );

		$this->add_control( 'empty_text', [
			'label'   => __( 'No Results Message', 'charity' ),
			'type'    => Controls_Manager::TEXTAREA,
			'default' => __( 'Nothing matched your search. Try different keywords.', 'charity' ),
		] );

		$this->add_control( 'show_search_form', [
			'label'        => __( 'Show Search Form Again', 'charity' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Heading ═══════════════ */
		$this->start_controls_section( 'section_style_heading', [
			'label'     => __( 'Results Heading', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_heading' => 'yes' ],
		] );

		$this->add_control( 'heading_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-search-heading' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'heading_typo',
			'selector'       => '{{WRAPPER}} .charity-search-heading',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 22 ] ],
				'font_weight' => [ 'default' => '700' ],
			],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Card ═══════════════ */
		$this->start_controls_section( 'section_style_card', [
			'label' => __( 'Card', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'grid_gap', [
			'label'     => __( 'Grid Gap', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 24 ],
			'selectors' => [ '{{WRAPPER}} .charity-archive-grid' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'card_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-archive-card' => 'background: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'card_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 14 ],
			'selectors' => [ '{{WRAPPER}} .charity-archive-card' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'           => 'card_border',
			'selector'       => '{{WRAPPER}} .charity-archive-card',
			'fields_options' => [
				'border' => [ 'default' => 'solid' ],
				'width'  => [ 'default' => [ 'top' => 1, 'right' => 1, 'bottom' => 1, 'left' => 1, 'unit' => 'px', 'isLinked' => true ] ],
				'color'  => [ 'default' => '#EBEBEB' ],
			],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'card_shadow',
			'selector' => '{{WRAPPER}} .charity-archive-card',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Type Badge ═══════════════ */
		$this->start_controls_section( 'section_style_badge', [
			'label'     => __( 'Type Badge', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_type_badge' => 'yes' ],
		] );

		$this->add_control( 'badge_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#EEF2F0',
			'selectors' => [ '{{WRAPPER}} .charity-archive-card__badge' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'badge_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-archive-card__badge' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Text ═══════════════ */
		$this->start_controls_section( 'section_style_text', [
			'label' => __( 'Text', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'title_color', [
			'label'     => __( 'Title Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-archive-card__title' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'title_typo',
			'selector'       => '{{WRAPPER}} .charity-archive-card__title',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 18 ] ],
				'font_weight' => [ 'default' => '700' ],
			],
		] );

		$this->add_control( 'excerpt_color', [
			'label'     => __( 'Excerpt Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'selectors' => [ '{{WRAPPER}} .charity-archive-card__excerpt' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: No Results ═══════════════ */
		$this->start_controls_section( 'section_style_empty', [
			'label' => __( 'No Results', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'empty_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#5F6F68',
			'selectors' => [ '{{WRAPPER}} .charity-archive-empty' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Pagination ═══════════════ */
		$this->start_controls_section( 'section_style_pagination', [
			'label' => __( 'Pagination', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'pag_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#112B23',
			'selectors' => [ '{{WRAPPER}} .charity-archive-pagination a, {{WRAPPER}} .charity-archive-pagination span' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'pag_active_bg', [
			'label'     => __( 'Active Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1a1a1a',
			'selectors' => [ '{{WRAPPER}} .charity-archive-pagination .current' => 'background: {{VALUE}}; color: #fff; border-color: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	private function type_label( $post_type ) {
		$labels = [ 'product' => __( 'Product', 'charity' ), 'post' => __( 'Blog', 'charity' ), 'page' => __( 'Page', 'charity' ) ];
		return $labels[ $post_type ] ?? ucfirst( $post_type );
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		$is_edit = \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode();

		global $wp_query;
		$search_term = get_search_query();

		$query = $is_edit
			? new WP_Query( [ 's' => '', 'post_type' => [ 'product', 'post' ], 'post_status' => 'publish', 'posts_per_page' => max( 1, intval( $s['columns'] ?: 3 ) ) ] )
			: $wp_query;

		if ( ! $query->have_posts() ) {
			?>
			<div class="charity-archive-empty">
				<p><?php echo esc_html( $s['empty_text'] ); ?></p>
				<?php if ( 'yes' === $s['show_search_form'] ) : ?>
					<div class="charity-search-again"><?php echo get_search_form( false ); // phpcs:ignore WordPress.Security.EscapeOutput -- WP core form markup. ?></div>
				<?php endif; ?>
			</div>
			<?php
			return;
		}

		if ( 'yes' === $s['show_heading'] ) {
			$count = $is_edit ? $query->post_count : (int) $query->found_posts;
			$text  = str_replace(
				[ '{count}', '{query}' ],
				[ number_format_i18n( $count ), esc_html( $search_term ) ],
				$s['heading_text']
			);
			echo '<h2 class="charity-search-heading">' . wp_kses_post( $text ) . '</h2>';
		}
		?>
		<div class="charity-archive-grid" style="--charity-w-archive-cols: <?php echo esc_attr( max( 1, intval( $s['columns'] ?: 3 ) ) ); ?>;">
			<?php while ( $query->have_posts() ) : $query->the_post();
				$post_type  = get_post_type();
				$is_product = ( 'product' === $post_type );
				$price      = '';
				if ( $is_product && function_exists( 'wc_get_product' ) ) {
					$product = wc_get_product( get_the_ID() );
					$price   = $product ? $product->get_price() : '';
				}
				?>
				<article class="charity-archive-card">
					<a class="charity-archive-card__img-link" href="<?php the_permalink(); ?>">
						<span class="charity-archive-card__img">
							<?php echo has_post_thumbnail() ? get_the_post_thumbnail( get_the_ID(), 'medium_large' ) : ''; ?>
						</span>
					</a>
					<div class="charity-archive-card__body">
						<?php if ( 'yes' === $s['show_type_badge'] ) : ?>
							<span class="charity-archive-card__badge"><?php echo esc_html( $this->type_label( $post_type ) ); ?></span>
						<?php endif; ?>
						<a class="charity-archive-card__title" href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
						<p class="charity-archive-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), max( 1, intval( $s['excerpt_words'] ?: 18 ) ) ) ); ?></p>
						<?php if ( $price ) : ?>
							<span class="charity-archive-card__price">
								<span class="charity-archive-card__price-value"><?php echo wp_kses_post( function_exists( 'wc_price' ) ? wc_price( $price ) : number_format_i18n( $price ) ); ?></span>
							</span>
						<?php endif; ?>
					</div>
				</article>
			<?php endwhile; ?>
		</div>

		<?php if ( ! $is_edit && $query->max_num_pages > 1 ) : ?>
			<div class="charity-archive-pagination">
				<?php
				echo wp_kses_post( paginate_links( [
					'total'     => $query->max_num_pages,
					'current'   => max( 1, get_query_var( 'paged' ) ? get_query_var( 'paged' ) : 1 ),
					'prev_text' => '‹',
					'next_text' => '›',
				] ) );
				?>
			</div>
		<?php endif; ?>
		<?php
		wp_reset_postdata();
	}
}
