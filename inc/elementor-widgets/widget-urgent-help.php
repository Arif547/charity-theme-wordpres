<?php
/**
 * Elementor Widget: Urgent Help / Emergency Donation
 *
 * A flexible emergency-appeal card. Source is either a real Campaign
 * (inc/campaigns.php) marked "Urgent" from its own edit screen — pick a
 * specific one or auto-show whichever was most recently marked urgent —
 * or fully Manual content with no campaign at all. Badge, progress bar
 * and stats are each independently toggleable, so this can render as a
 * bare emergency alert (title + message + button) or a full urgent
 * campaign card; every visible piece has its own Style-tab controls so
 * the whole thing can be restyled into more or less any look.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

class Charity_Widget_Urgent_Help extends Widget_Base {

	public function get_name()       { return 'charity_urgent_help'; }
	public function get_title()      { return __( 'Urgent Help / Emergency Donation', 'charity' ); }
	public function get_icon()       { return 'eicon-warning'; }
	public function get_categories() { return [ 'charity-fundraising' ]; }
	public function get_keywords()   { return [ 'urgent', 'emergency', 'help', 'campaign', 'donate', 'charity' ]; }

	public function get_style_depends()  { return [ 'charity-urgent-help', 'charity-donate-modal' ]; }
	public function get_script_depends() { return [ 'charity-donate-modal' ]; }

	private function urgent_campaign_options() {
		$options = [ 'latest' => __( 'Latest Urgent Campaign (auto)', 'charity' ) ];
		$ids     = function_exists( 'charity_campaign_get_all_urgent' ) ? charity_campaign_get_all_urgent() : [];
		foreach ( $ids as $id ) {
			$options[ $id ] = get_the_title( $id );
		}
		return $options;
	}

	protected function register_controls() {

		/* ═══════════════ CONTENT: Source ═══════════════ */
		$this->start_controls_section( 'section_source', [
			'label' => __( 'Source', 'charity' ),
		] );

		$this->add_control( 'source', [
			'label'   => __( 'Source', 'charity' ),
			'type'    => Controls_Manager::CHOOSE,
			'options' => [
				'campaign'    => [ 'title' => __( 'One Campaign', 'charity' ), 'icon' => 'eicon-heart-o' ],
				'all_urgent'  => [ 'title' => __( 'All Urgent', 'charity' ), 'icon' => 'eicon-gallery-grid' ],
				'manual'      => [ 'title' => __( 'Manual', 'charity' ), 'icon' => 'eicon-edit' ],
			],
			'default' => 'campaign',
			'toggle'  => false,
			'description' => __( '"All Urgent" shows every campaign currently marked Urgent, side by side.', 'charity' ),
		] );

		$this->add_control( 'urgent_campaign', [
			'label'       => __( 'Urgent Campaign', 'charity' ),
			'type'        => Controls_Manager::SELECT2,
			'options'     => $this->urgent_campaign_options(),
			'default'     => 'latest',
			'condition'   => [ 'source' => 'campaign' ],
			'description' => __( 'Only campaigns marked "Urgent" on their own edit screen appear here.', 'charity' ),
		] );

		$this->add_control( 'message_override', [
			'label'       => __( 'Emergency Message (override)', 'charity' ),
			'type'        => Controls_Manager::TEXTAREA,
			'condition'   => [ 'source' => 'campaign' ],
			'placeholder' => __( 'Leave empty to use the campaign\'s own Emergency Message.', 'charity' ),
		] );

		$this->add_control( 'manual_title', [
			'label'     => __( 'Title', 'charity' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'Emergency Appeal', 'charity' ),
			'condition' => [ 'source' => 'manual' ],
		] );

		$this->add_control( 'manual_message', [
			'label'     => __( 'Message', 'charity' ),
			'type'      => Controls_Manager::TEXTAREA,
			'default'   => __( 'Your help is needed right now.', 'charity' ),
			'condition' => [ 'source' => 'manual' ],
		] );

		$this->add_control( 'manual_goal', [
			'label'     => __( 'Goal Amount', 'charity' ),
			'type'      => Controls_Manager::NUMBER,
			'default'   => 0,
			'min'       => 0,
			'condition' => [ 'source' => 'manual' ],
			'description' => __( 'Leave 0 to hide the progress bar and stats regardless of the toggles below.', 'charity' ),
		] );

		$this->add_control( 'manual_raised', [
			'label'     => __( 'Amount Raised', 'charity' ),
			'type'      => Controls_Manager::NUMBER,
			'default'   => 0,
			'min'       => 0,
			'condition' => [ 'source' => 'manual' ],
		] );

		$this->add_control( 'manual_currency', [
			'label'     => __( 'Currency Symbol', 'charity' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => '$',
			'condition' => [ 'source' => 'manual' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Grid (Source = All Urgent) ═══════════════ */
		$this->start_controls_section( 'section_grid', [
			'label'     => __( 'Grid', 'charity' ),
			'condition' => [ 'source' => 'all_urgent' ],
		] );

		$this->add_responsive_control( 'grid_columns', [
			'label'   => __( 'Columns', 'charity' ),
			'type'    => Controls_Manager::SELECT,
			'default' => '2',
			'tablet_default' => '2',
			'mobile_default' => '1',
			'options' => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4' ],
			'selectors' => [
				'{{WRAPPER}} .charity-urgent-help-grid' => 'grid-template-columns: repeat({{VALUE}}, 1fr);',
			],
		] );

		$this->add_responsive_control( 'grid_gap', [
			'label'      => __( 'Gap', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => [ 'size' => 24, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-urgent-help-grid' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Display ═══════════════ */
		$this->start_controls_section( 'section_display', [
			'label' => __( 'Display', 'charity' ),
		] );

		$this->add_control( 'show_badge', [
			'label'   => __( 'Show Badge', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'badge_text', [
			'label'     => __( 'Badge Text', 'charity' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'URGENT', 'charity' ),
			'condition' => [ 'show_badge' => 'yes' ],
		] );

		$this->add_control( 'show_progress', [
			'label'     => __( 'Show Progress Bar', 'charity' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );

		$this->add_control( 'show_stats', [
			'label'   => __( 'Show Raised / Goal Stats', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->end_controls_section();

		/* ═══════════════ CONTENT: Button ═══════════════ */
		$this->start_controls_section( 'section_button', [
			'label' => __( 'Button', 'charity' ),
		] );

		$this->add_control( 'button_text', [
			'label'   => __( 'Button Text', 'charity' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Help Now', 'charity' ),
		] );

		$this->add_control( 'action', [
			'label'   => __( 'Action', 'charity' ),
			'type'    => Controls_Manager::CHOOSE,
			'options' => [
				'popup' => [ 'title' => __( 'Open Donation Popup', 'charity' ), 'icon' => 'eicon-lightbox-expand' ],
				'link'  => [ 'title' => __( 'Direct Link', 'charity' ), 'icon' => 'eicon-link' ],
			],
			'default' => 'popup',
			'toggle'  => false,
		] );

		$this->add_control( 'link', [
			'label'       => __( 'Link', 'charity' ),
			'type'        => Controls_Manager::URL,
			'placeholder' => 'https://…',
			'default'     => [ 'url' => get_theme_mod( 'charity_donate_url', '' ) ],
			'condition'   => [ 'action' => 'link' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Container ═══════════════ */
		$this->start_controls_section( 'section_container_style', [
			'label' => __( 'Container', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'container_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#fff5f2',
			'selectors' => [ '{{WRAPPER}} .charity-urgent-help' => 'background: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'container_border',
			'selector' => '{{WRAPPER}} .charity-urgent-help',
		] );

		$this->add_control( 'container_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 16, 'unit' => 'px' ],
			'selectors' => [ '{{WRAPPER}} .charity-urgent-help' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'container_shadow',
			'selector' => '{{WRAPPER}} .charity-urgent-help',
		] );

		$this->add_responsive_control( 'container_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%', 'custom' ],
			'default'    => [ 'top' => '28', 'right' => '28', 'bottom' => '28', 'left' => '28', 'unit' => 'px', 'isLinked' => true ],
			'selectors'  => [ '{{WRAPPER}} .charity-urgent-help' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Badge ═══════════════ */
		$this->start_controls_section( 'section_badge_style', [
			'label'     => __( 'Badge', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_badge' => 'yes' ],
		] );

		$this->add_control( 'badge_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#dc2626',
			'selectors' => [ '{{WRAPPER}} .charity-urgent-help__badge' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'badge_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-urgent-help__badge' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'badge_typography',
			'selector' => '{{WRAPPER}} .charity-urgent-help__badge',
		] );

		$this->add_control( 'badge_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 999, 'unit' => 'px' ],
			'selectors' => [ '{{WRAPPER}} .charity-urgent-help__badge' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Title & Message ═══════════════ */
		$this->start_controls_section( 'section_text_style', [
			'label' => __( 'Title & Message', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'title_color', [
			'label'     => __( 'Title Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#7f1d1d',
			'selectors' => [ '{{WRAPPER}} .charity-urgent-help__title' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'title_typography',
			'selector' => '{{WRAPPER}} .charity-urgent-help__title',
		] );

		$this->add_control( 'message_color', [
			'label'     => __( 'Message Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#57534e',
			'separator' => 'before',
			'selectors' => [ '{{WRAPPER}} .charity-urgent-help__message' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'message_typography',
			'selector' => '{{WRAPPER}} .charity-urgent-help__message',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Progress Bar ═══════════════ */
		$this->start_controls_section( 'section_progress_style', [
			'label'     => __( 'Progress Bar', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_progress' => 'yes' ],
		] );

		$this->add_responsive_control( 'bar_height', [
			'label'      => __( 'Height', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 4, 'max' => 30 ] ],
			'default'    => [ 'size' => 10, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-urgent-help__bar' => 'height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'bar_radius', [
			'label'     => __( 'Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 999, 'unit' => 'px' ],
			'selectors' => [
				'{{WRAPPER}} .charity-urgent-help__bar, {{WRAPPER}} .charity-urgent-help__bar-fill' => 'border-radius: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_control( 'track_color', [
			'label'     => __( 'Track Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#fecaca',
			'selectors' => [ '{{WRAPPER}} .charity-urgent-help__bar' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'fill_color', [
			'label'     => __( 'Fill Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#dc2626',
			'selectors' => [ '{{WRAPPER}} .charity-urgent-help__bar-fill' => 'background: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Stats ═══════════════ */
		$this->start_controls_section( 'section_stats_style', [
			'label'     => __( 'Stats', 'charity' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_stats' => 'yes' ],
		] );

		$this->add_control( 'stats_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d1d1f',
			'selectors' => [ '{{WRAPPER}} .charity-urgent-help__stats' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'stats_typography',
			'selector' => '{{WRAPPER}} .charity-urgent-help__stats',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE: Button ═══════════════ */
		$this->start_controls_section( 'section_button_style', [
			'label' => __( 'Button', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab( 'button_tab_normal', [ 'label' => __( 'Normal', 'charity' ) ] );

		$this->add_control( 'button_bg', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#dc2626',
			'selectors' => [ '{{WRAPPER}} .charity-urgent-help__cta' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'button_color', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .charity-urgent-help__cta' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'button_tab_hover', [ 'label' => __( 'Hover', 'charity' ) ] );

		$this->add_control( 'button_bg_hover', [
			'label'     => __( 'Background', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-urgent-help__cta:hover' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'button_color_hover', [
			'label'     => __( 'Text Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .charity-urgent-help__cta:hover' => 'color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'button_typography',
			'selector' => '{{WRAPPER}} .charity-urgent-help__cta',
		] );

		$this->add_responsive_control( 'button_padding', [
			'label'      => __( 'Padding', 'charity' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%', 'custom' ],
			'default'    => [ 'top' => '13', 'right' => '26', 'bottom' => '13', 'left' => '26', 'unit' => 'px', 'isLinked' => false ],
			'selectors'  => [ '{{WRAPPER}} .charity-urgent-help__cta' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_control( 'button_radius', [
			'label'     => __( 'Border Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'default'   => [ 'size' => 999, 'unit' => 'px' ],
			'selectors' => [ '{{WRAPPER}} .charity-urgent-help__cta' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	/**
	 * One urgent card's data, resolved from either a real campaign or the
	 * Manual fields — same shape either way so render_card() never needs
	 * to know which source it came from.
	 */
	private function resolve_card_data( $s, $campaign_id ) {
		if ( $campaign_id ) {
			return [
				'campaign_id' => $campaign_id,
				'title'       => get_the_title( $campaign_id ),
				'message'     => ! empty( $s['message_override'] ) ? $s['message_override'] : charity_campaign_get_urgent_message( $campaign_id ),
				'goal'        => charity_campaign_get_goal( $campaign_id ),
				'raised'      => charity_campaign_get_raised( $campaign_id ),
				'percent'     => charity_campaign_get_percent( $campaign_id ),
				'donors'      => charity_campaign_get_donor_count( $campaign_id ),
				'format'      => function ( $n ) { return charity_campaign_format_money( $n ); },
			];
		}

		$goal   = max( 0, (float) $s['manual_goal'] );
		$raised = max( 0, (float) $s['manual_raised'] );
		$prefix = ! empty( $s['manual_currency'] ) ? $s['manual_currency'] : '$';

		return [
			'campaign_id' => 0,
			'title'       => $s['manual_title'],
			'message'     => $s['manual_message'],
			'goal'        => $goal,
			'raised'      => $raised,
			'percent'     => $goal > 0 ? (int) max( 0, min( 100, round( ( $raised / $goal ) * 100 ) ) ) : 0,
			'donors'      => 0,
			'format'      => function ( $n ) use ( $prefix ) { return $prefix . number_format_i18n( $n ); },
		];
	}

	/**
	 * Renders one urgent card's markup — used for the single-campaign,
	 * Manual, and (once per campaign) All Urgent grid modes alike, so
	 * there's exactly one place that generates this HTML.
	 */
	private function render_card( $s, $data ) {
		$campaign_id = $data['campaign_id'];
		$title       = $data['title'];
		$message     = $data['message'];
		$goal        = $data['goal'];
		$raised      = $data['raised'];
		$percent     = $data['percent'];
		$donors      = $data['donors'];
		$format      = $data['format'];

		$use_popup = 'popup' === $s['action']
			&& function_exists( 'charity_donation_get_product_id' )
			&& charity_donation_get_product_id();

		if ( $use_popup ) {
			$btn_tag   = 'button';
			$btn_attrs = ' type="button" data-charity-donate-trigger data-donate-label="' . esc_attr( $s['button_text'] ) . '"';
			if ( $campaign_id ) {
				$btn_attrs .= ' data-campaign-id="' . esc_attr( $campaign_id ) . '" data-campaign-title="' . esc_attr( $title ) . '"';
			}
		} else {
			$btn_tag = 'a';
			$url     = $campaign_id ? charity_campaign_get_donate_url( $campaign_id ) : ( ! empty( $s['link']['url'] ) ? $s['link']['url'] : '#' );
			$btn_attrs = ' href="' . esc_url( $url ) . '"';
			if ( ! $campaign_id && ! empty( $s['link']['is_external'] ) ) {
				$btn_attrs .= ' target="_blank"';
			}
		}
		?>
		<div class="charity-urgent-help">
			<?php if ( 'yes' === $s['show_badge'] && ! empty( $s['badge_text'] ) ) : ?>
				<span class="charity-urgent-help__badge"><?php echo esc_html( $s['badge_text'] ); ?></span>
			<?php endif; ?>

			<?php if ( $title ) : ?>
				<h3 class="charity-urgent-help__title"><?php echo esc_html( $title ); ?></h3>
			<?php endif; ?>

			<?php if ( $message ) : ?>
				<p class="charity-urgent-help__message"><?php echo esc_html( $message ); ?></p>
			<?php endif; ?>

			<?php if ( 'yes' === $s['show_progress'] && $goal > 0 ) : ?>
				<div class="charity-urgent-help__bar">
					<div class="charity-urgent-help__bar-fill" style="width:<?php echo esc_attr( $percent ); ?>%"></div>
				</div>
			<?php endif; ?>

			<?php if ( 'yes' === $s['show_stats'] && $goal > 0 ) : ?>
				<div class="charity-urgent-help__stats">
					<span class="charity-urgent-help__raised"><?php echo esc_html( $format( $raised ) ); ?> <?php esc_html_e( 'raised', 'charity' ); ?></span>
					<span class="charity-urgent-help__percent"><?php echo esc_html( $percent ); ?>%</span>
					<?php if ( $goal > 0 ) : ?>
						<span class="charity-urgent-help__goal"><?php
							/* translators: %s: formatted goal amount. */
							echo esc_html( sprintf( __( 'of %s goal', 'charity' ), $format( $goal ) ) );
						?></span>
					<?php endif; ?>
					<?php if ( $donors > 0 ) : ?>
						<span class="charity-urgent-help__donors"><?php
							/* translators: %d: donor count. */
							echo esc_html( sprintf( _n( '%d donor', '%d donors', $donors, 'charity' ), $donors ) );
						?></span>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<<?php echo esc_attr( $btn_tag ); ?> class="charity-urgent-help__cta"<?php echo $btn_attrs; // phpcs:ignore WordPress.Security.EscapeOutput -- $btn_attrs built from esc_url/esc_attr/static strings above. ?>><?php echo esc_html( $s['button_text'] ); ?></<?php echo esc_attr( $btn_tag ); ?>>
		</div>
		<?php
	}

	protected function render() {
		$s         = $this->get_settings_for_display();
		$is_editor = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode();

		if ( 'all_urgent' === $s['source'] ) {
			$ids = function_exists( 'charity_campaign_get_all_urgent' ) ? charity_campaign_get_all_urgent() : [];

			if ( empty( $ids ) ) {
				if ( $is_editor ) {
					echo '<p>' . esc_html__( 'No campaigns are marked Urgent yet — mark some from their own edit screens.', 'charity' ) . '</p>';
				}
				return;
			}
			?>
			<div class="charity-urgent-help-grid">
				<?php foreach ( $ids as $campaign_id ) : ?>
					<?php $this->render_card( $s, $this->resolve_card_data( $s, $campaign_id ) ); ?>
				<?php endforeach; ?>
			</div>
			<?php
			return;
		}

		$campaign_id = 0;
		if ( 'campaign' === $s['source'] ) {
			if ( empty( $s['urgent_campaign'] ) || 'latest' === $s['urgent_campaign'] ) {
				$campaign_id = function_exists( 'charity_campaign_get_latest_urgent' ) ? charity_campaign_get_latest_urgent() : 0;
			} else {
				$campaign_id = (int) $s['urgent_campaign'];
			}

			if ( ! $campaign_id || 'charity_campaign' !== get_post_type( $campaign_id ) ) {
				if ( $is_editor ) {
					echo '<p>' . esc_html__( 'No campaign is marked Urgent yet — mark one from its own edit screen, or switch this widget to Manual.', 'charity' ) . '</p>';
				}
				return;
			}
		}

		$this->render_card( $s, $this->resolve_card_data( $s, $campaign_id ) );
	}
}
