<?php
/**
 * Elementor Widget: Donation Progress Bar
 *
 * Either enter a goal/raised amount manually (for a homepage hero, a
 * sidebar, anywhere), or switch the Source to "Campaign" and pick one of
 * the charity_campaign posts (inc/campaigns.php) to pull its goal/raised/
 * donor numbers live — so editing the campaign's numbers in wp-admin
 * updates every place this widget references it, with no re-editing
 * needed on the page itself.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

class Charity_Widget_Donation_Progress extends Widget_Base {

	public function get_name()       { return 'charity_donation_progress'; }
	public function get_title()      { return __( 'Donation Progress Bar', 'charity' ); }
	public function get_icon()       { return 'eicon-skill-bar'; }
	public function get_categories() { return [ 'charity-fundraising' ]; }
	public function get_keywords()   { return [ 'donation', 'progress', 'goal', 'fundraising', 'campaign', 'charity' ]; }

	public function get_style_depends() { return [ 'charity-donation-progress' ]; }

	private function campaign_options() {
		$options = [ '' => __( '— Select a campaign —', 'charity' ) ];
		$posts   = get_posts( [
			'post_type'      => 'charity_campaign',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		] );
		foreach ( $posts as $post ) {
			$options[ $post->ID ] = $post->post_title;
		}
		return $options;
	}

	protected function register_controls() {

		/* ═══════════════ CONTENT ═══════════════ */
		$this->start_controls_section( 'section_content', [
			'label' => __( 'Content', 'charity' ),
		] );

		$this->add_control( 'source', [
			'label'   => __( 'Source', 'charity' ),
			'type'    => Controls_Manager::CHOOSE,
			'options' => [
				'manual'   => [ 'title' => __( 'Manual', 'charity' ), 'icon' => 'eicon-edit' ],
				'campaign' => [ 'title' => __( 'Campaign', 'charity' ), 'icon' => 'eicon-heart-o' ],
			],
			'default' => 'manual',
			'toggle'  => false,
		] );

		$this->add_control( 'campaign_id', [
			'label'     => __( 'Campaign', 'charity' ),
			'type'      => Controls_Manager::SELECT2,
			'options'   => $this->campaign_options(),
			'condition' => [ 'source' => 'campaign' ],
		] );

		$this->add_control( 'goal', [
			'label'     => __( 'Goal Amount', 'charity' ),
			'type'      => Controls_Manager::NUMBER,
			'default'   => 10000,
			'min'       => 0,
			'condition' => [ 'source' => 'manual' ],
		] );

		$this->add_control( 'raised', [
			'label'     => __( 'Amount Raised', 'charity' ),
			'type'      => Controls_Manager::NUMBER,
			'default'   => 4200,
			'min'       => 0,
			'condition' => [ 'source' => 'manual' ],
		] );

		$this->add_control( 'donor_count', [
			'label'     => __( 'Donor Count', 'charity' ),
			'type'      => Controls_Manager::NUMBER,
			'default'   => 0,
			'min'       => 0,
			'condition' => [ 'source' => 'manual' ],
		] );

		$this->add_control( 'currency_prefix', [
			'label'     => __( 'Currency Symbol', 'charity' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => '$',
			'condition' => [ 'source' => 'manual' ],
		] );

		$this->add_control( 'show_percent', [
			'label'   => __( 'Show Percentage', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'show_goal', [
			'label'   => __( 'Show "of X goal" Line', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->add_control( 'show_donors', [
			'label'   => __( 'Show Donor Count', 'charity' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );

		$this->end_controls_section();

		/* ═══════════════ STYLE ═══════════════ */
		$this->start_controls_section( 'section_style', [
			'label' => __( 'Bar', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'bar_height', [
			'label'      => __( 'Height', 'charity' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'custom' ],
			'range'      => [ 'px' => [ 'min' => 4, 'max' => 40 ] ],
			'default'    => [ 'size' => 10, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .charity-dp__bar' => 'height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'bar_radius', [
			'label'     => __( 'Radius', 'charity' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'default'   => [ 'size' => 999, 'unit' => 'px' ],
			'selectors' => [
				'{{WRAPPER}} .charity-dp__bar, {{WRAPPER}} .charity-dp__bar-fill' => 'border-radius: {{SIZE}}{{UNIT}};',
			],
		] );

		$this->add_control( 'track_color', [
			'label'     => __( 'Track Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#eceae4',
			'selectors' => [ '{{WRAPPER}} .charity-dp__bar' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'fill_color', [
			'label'     => __( 'Fill Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#2a6b56',
			'selectors' => [
				'{{WRAPPER}} .charity-dp__bar-fill' => 'background: {{VALUE}};',
				'{{WRAPPER}} .charity-dp__percent'  => 'color: {{VALUE}};',
			],
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_text_style', [
			'label' => __( 'Text', 'charity' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_control( 'text_color', [
			'label'     => __( 'Color', 'charity' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#1d1d1f',
			'selectors' => [ '{{WRAPPER}} .charity-dp' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'stats_typography',
			'label'    => __( 'Stats Typography', 'charity' ),
			'selector' => '{{WRAPPER}} .charity-dp__stats',
		] );

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		if ( 'campaign' === $s['source'] && ! empty( $s['campaign_id'] ) ) {
			$campaign_id = (int) $s['campaign_id'];
			$goal        = charity_campaign_get_goal( $campaign_id );
			$raised      = charity_campaign_get_raised( $campaign_id );
			$donors      = charity_campaign_get_donor_count( $campaign_id );
			$format      = function ( $n ) { return charity_campaign_format_money( $n ); };
			$percent     = charity_campaign_get_percent( $campaign_id );
		} else {
			$goal    = max( 0, (float) $s['goal'] );
			$raised  = max( 0, (float) $s['raised'] );
			$donors  = max( 0, (int) $s['donor_count'] );
			$prefix  = ! empty( $s['currency_prefix'] ) ? $s['currency_prefix'] : '$';
			$format  = function ( $n ) use ( $prefix ) { return $prefix . number_format_i18n( $n ); };
			$percent = $goal > 0 ? (int) max( 0, min( 100, round( ( $raised / $goal ) * 100 ) ) ) : 100;
		}
		?>
		<div class="charity-dp">
			<div class="charity-dp__bar">
				<div class="charity-dp__bar-fill" style="width:<?php echo esc_attr( $percent ); ?>%"></div>
			</div>
			<div class="charity-dp__stats">
				<span class="charity-dp__raised"><?php echo esc_html( $format( $raised ) ); ?> <?php esc_html_e( 'raised', 'charity' ); ?></span>
				<?php if ( 'yes' === $s['show_percent'] ) : ?>
					<span class="charity-dp__percent"><?php echo esc_html( $percent ); ?>%</span>
				<?php endif; ?>
			</div>
			<?php if ( 'yes' === $s['show_goal'] && $goal > 0 ) : ?>
				<div class="charity-dp__goal"><?php
					/* translators: %s: formatted goal amount. */
					echo esc_html( sprintf( __( 'of %s goal', 'charity' ), $format( $goal ) ) );
				?></div>
			<?php endif; ?>
			<?php if ( 'yes' === $s['show_donors'] && $donors > 0 ) : ?>
				<div class="charity-dp__donors"><?php
					/* translators: %d: donor count. */
					echo esc_html( sprintf( _n( '%d donor', '%d donors', $donors, 'charity' ), $donors ) );
				?></div>
			<?php endif; ?>
		</div>
		<?php
	}
}
