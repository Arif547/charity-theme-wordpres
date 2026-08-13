<?php
/**
 * Fundraising — donate button shortcode, impact stats bar and urgent
 * campaign banner. Settings registered in inc/customizer.php (panel:
 * "Fundraising", plus the Footer "Trust & Credibility" section).
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * [charity_donate_button] — a donate-styled link using the Fundraising
 * Customizer colors. Attributes:
 *   text (string) — button label, defaults to the Customizer setting.
 *   url  (string) — link target, defaults to the Customizer setting.
 */
function charity_donate_button_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'text' => get_theme_mod( 'charity_donate_text', __( 'Donate Now', 'charity' ) ),
			'url'  => get_theme_mod( 'charity_donate_url', '' ),
		),
		$atts,
		'charity_donate_button'
	);

	if ( '' === trim( $atts['url'] ) ) {
		return '';
	}

	return sprintf(
		'<a class="charity-donate-btn" href="%1$s">%2$s</a>',
		esc_url( $atts['url'] ),
		esc_html( $atts['text'] )
	);
}
add_shortcode( 'charity_donate_button', 'charity_donate_button_shortcode' );

/**
 * Render the urgent campaign banner, site-wide, above the header. Called
 * directly from header.php so it always shows regardless of whether the
 * header itself comes from Elementor, the Charity Theme Builder, or the
 * theme's own default — those only replace charity_render_header().
 */
function charity_render_urgent_banner() {
	if ( ! get_theme_mod( 'charity_urgent_show', false ) ) {
		return;
	}

	$text        = get_theme_mod( 'charity_urgent_text', __( 'Emergency Appeal — help us respond faster.', 'charity' ) );
	$link_text   = get_theme_mod( 'charity_urgent_link_text', __( 'Donate Now', 'charity' ) );
	$link_url    = get_theme_mod( 'charity_urgent_link_url', '' );
	$dismissible = get_theme_mod( 'charity_urgent_dismissible', true );
	$underlined  = get_theme_mod( 'charity_urgent_link_underline', true );

	if ( '' === trim( $text ) ) {
		return;
	}

	$classes = array( 'charity-urgent-bar' );
	if ( $underlined ) {
		$classes[] = 'is-underlined';
	}
	?>
	<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" data-dismissible="<?php echo $dismissible ? '1' : '0'; ?>">
		<div class="charity-urgent-bar__inner">
			<p class="charity-urgent-bar__text"><?php echo esc_html( $text ); ?></p>
			<?php if ( '' !== trim( $link_url ) && '' !== trim( $link_text ) ) : ?>
				<a class="charity-urgent-bar__link" href="<?php echo esc_url( $link_url ); ?>"><?php echo esc_html( $link_text ); ?></a>
			<?php endif; ?>
			<?php if ( $dismissible ) : ?>
				<button type="button" class="charity-urgent-bar__dismiss" aria-label="<?php esc_attr_e( 'Dismiss', 'charity' ); ?>">&times;</button>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * Render the impact stats bar below the header, gated by the "Display On"
 * setting (homepage only, or the entire site). Skips entirely when every
 * stat slot is empty so it never shows an empty bar.
 */
function charity_render_impact_stats() {
	if ( ! get_theme_mod( 'charity_impact_show', false ) ) {
		return;
	}

	$display = get_theme_mod( 'charity_impact_display', 'front_page' );
	if ( 'front_page' === $display && ! is_front_page() ) {
		return;
	}

	$stats = array();
	for ( $i = 1; $i <= 4; $i++ ) {
		$number = get_theme_mod( 'charity_impact_stat_' . $i . '_number', '' );
		if ( '' === trim( $number ) ) {
			continue;
		}
		$stats[] = array(
			'number' => $number,
			'label'  => get_theme_mod( 'charity_impact_stat_' . $i . '_label', '' ),
		);
	}

	if ( empty( $stats ) ) {
		return;
	}
	?>
	<div class="charity-impact-stats">
		<div class="charity-impact-stats__inner">
			<?php foreach ( $stats as $stat ) : ?>
				<div class="charity-impact-stats__item">
					<span class="charity-impact-stats__number"><?php echo esc_html( $stat['number'] ); ?></span>
					<?php if ( '' !== trim( $stat['label'] ) ) : ?>
						<span class="charity-impact-stats__label"><?php echo esc_html( $stat['label'] ); ?></span>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}

/**
 * Render the footer Trust & Credibility block (registration number,
 * tax-deductible disclaimer, certification seal). Called from
 * template-parts/footer-default.php.
 */
function charity_render_footer_trust() {
	if ( ! get_theme_mod( 'charity_footer_trust_show', false ) ) {
		return;
	}

	$reg        = get_theme_mod( 'charity_footer_trust_reg', '' );
	$disclaimer = get_theme_mod( 'charity_footer_trust_disclaimer', '' );
	$seal       = get_theme_mod( 'charity_footer_trust_seal', '' );
	$divider    = get_theme_mod( 'charity_footer_trust_divider', true );

	if ( '' === trim( $reg ) && '' === trim( $disclaimer ) && '' === trim( $seal ) ) {
		return;
	}

	$classes = array( 'charity-ft__trust' );
	if ( $divider ) {
		$classes[] = 'has-divider';
	}
	?>
	<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>">
		<?php if ( '' !== trim( $seal ) ) : ?>
			<img class="charity-ft__trust-seal" src="<?php echo esc_url( $seal ); ?>" alt="<?php esc_attr_e( 'Certification seal', 'charity' ); ?>" loading="lazy">
		<?php endif; ?>
		<div class="charity-ft__trust-text">
			<?php if ( '' !== trim( $reg ) ) : ?>
				<p class="charity-ft__trust-reg"><?php echo esc_html( $reg ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== trim( $disclaimer ) ) : ?>
				<p class="charity-ft__trust-disclaimer"><?php echo esc_html( $disclaimer ); ?></p>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * Dismiss-for-a-day behavior for the urgent banner. Tiny enough to inline
 * rather than register a whole extra asset file for it.
 */
function charity_urgent_banner_inline_script() {
	if ( ! get_theme_mod( 'charity_urgent_show', false ) || ! get_theme_mod( 'charity_urgent_dismissible', true ) ) {
		return;
	}
	// On WP_DEBUG sites (local/staging), skip remembering the dismissal —
	// otherwise every reload during development shows a permanently hidden
	// banner. Real (non-debug) sites keep the normal remember-for-a-day UX.
	$is_dev = defined( 'WP_DEBUG' ) && WP_DEBUG;
	?>
	<script>
	( function () {
		var KEY = 'charityUrgentDismissedUntil';
		var isDev = <?php echo $is_dev ? 'true' : 'false'; ?>;
		var bar = document.querySelector( '.charity-urgent-bar[data-dismissible="1"]' );
		if ( ! bar ) return;
		var until = ! isDev && window.localStorage.getItem( KEY );
		if ( until && Date.now() < parseInt( until, 10 ) ) {
			bar.style.display = 'none';
			return;
		}
		var btn = bar.querySelector( '.charity-urgent-bar__dismiss' );
		if ( btn ) {
			btn.addEventListener( 'click', function () {
				bar.style.display = 'none';
				if ( ! isDev ) {
					window.localStorage.setItem( KEY, String( Date.now() + 24 * 60 * 60 * 1000 ) );
				}
			} );
		}
	} )();
	</script>
	<?php
}
add_action( 'wp_footer', 'charity_urgent_banner_inline_script' );
