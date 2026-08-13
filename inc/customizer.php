<?php
/**
 * Charity Customizer — typography, header and footer options.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Available font choices.
 *
 * key => array( label, css stack, Google family string ).
 * An empty 'google' value means the font is a system font (no load needed).
 */
function charity_font_choices() {
	return array(
		'system' => array(
			'label'  => __( 'System Default', 'charity' ),
			'stack'  => '-apple-system, BlinkMacSystemFont, "Segoe UI", Helvetica, Arial, sans-serif',
			'google' => '',
		),
		'poppins' => array(
			'label'  => 'Poppins',
			'stack'  => '"Poppins", sans-serif',
			'google' => 'Poppins:wght@400;500;600;700',
		),
		'roboto' => array(
			'label'  => 'Roboto',
			'stack'  => '"Roboto", sans-serif',
			'google' => 'Roboto:wght@400;500;700',
		),
		'montserrat' => array(
			'label'  => 'Montserrat',
			'stack'  => '"Montserrat", sans-serif',
			'google' => 'Montserrat:wght@400;500;600;700',
		),
		'open-sans' => array(
			'label'  => 'Open Sans',
			'stack'  => '"Open Sans", sans-serif',
			'google' => 'Open+Sans:wght@400;500;600;700',
		),
		'lora' => array(
			'label'  => 'Lora',
			'stack'  => '"Lora", Georgia, serif',
			'google' => 'Lora:ital,wght@0,400;0,500;0,600;1,400',
		),
		'merriweather' => array(
			'label'  => 'Merriweather',
			'stack'  => '"Merriweather", Georgia, serif',
			'google' => 'Merriweather:wght@400;700',
		),
		'playfair' => array(
			'label'  => 'Playfair Display',
			'stack'  => '"Playfair Display", Georgia, serif',
			'google' => 'Playfair+Display:wght@400;500;600;700',
		),
	);
}

/**
 * Sanitize a font choice — only allow keys that exist in the list.
 */
function charity_sanitize_font( $value ) {
	$choices = charity_font_choices();
	return array_key_exists( $value, $choices ) ? $value : 'system';
}

/**
 * Font choices for a per-element override select, with an 'inherit' option
 * prepended so a section can default to the global Body Font. Used by every
 * "Font Family" control added after the original Header/Footer sections.
 */
function charity_font_choices_with_inherit() {
	$choices = array( 'inherit' => __( 'Default (Body Font)', 'charity' ) );
	foreach ( charity_font_choices() as $key => $data ) {
		$choices[ $key ] = $data['label'];
	}
	return $choices;
}

/**
 * Sanitize a checkbox value to a strict boolean.
 */
function charity_sanitize_checkbox( $value ) {
	return ( isset( $value ) && true === (bool) $value );
}

/**
 * Available header CTA icons as full inline SVG markup (stroke-based,
 * currentColor so the Customizer color settings apply).
 *
 * @return array slug => array( 'label' => ..., 'svg' => ... ).
 */
function charity_header_cta_icons() {
	return array(
		'arrow-top-right' => array(
			'label' => __( 'Arrow Top-Right (Default)', 'charity' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 22 22" fill="none"><path d="M4.94952 16.2635L16.2632 4.94975C15.9716 4.65829 15.5796 4.49122 15.1731 4.48524L6.94659 4.36688M16.8461 14.2664L16.7277 6.03983C16.7214 5.63354 16.5541 5.24175 16.2625 4.95046" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
		),
		'arrow-right' => array(
			'label' => __( 'Arrow (Right)', 'charity' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>',
		),
		'chevron-right' => array(
			'label' => __( 'Chevron', 'charity' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>',
		),
		'plane' => array(
			'label' => __( 'Paper Plane', 'charity' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"><path d="M22 2 11 13M22 2l-7 20-4-9-9-4 22-7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>',
		),
	);
}

/**
 * Sanitize a float (line-height etc.).
 */
function charity_sanitize_float( $value ) {
	return (float) $value;
}

/**
 * Sanitize a font-family choice against the theme font list ('inherit' allowed).
 */
function charity_sanitize_font_choice( $value ) {
	return ( 'inherit' === $value || array_key_exists( $value, charity_font_choices() ) ) ? $value : 'inherit';
}

/**
 * Sanitize a font weight.
 */
function charity_sanitize_font_weight( $value ) {
	$allowed = array( '300', '400', '500', '600', '700', '800' );
	return in_array( (string) $value, $allowed, true ) ? (string) $value : '500';
}

/**
 * Sanitize a text-transform value.
 */
function charity_sanitize_text_transform( $value ) {
	$allowed = array( 'none', 'capitalize', 'uppercase', 'lowercase' );
	return in_array( $value, $allowed, true ) ? $value : 'none';
}

/**
 * Sanitize a letter-spacing value (px) — clamped to a sane range, negative
 * values allowed (tight/negative tracking on large display headings).
 */
function charity_sanitize_letter_spacing( $value ) {
	$value = (float) $value;
	return max( -2, min( 5, $value ) );
}

/**
 * Sanitize the Blog Archive layout choice.
 */
function charity_sanitize_blog_layout( $value ) {
	$allowed = array( 'grid', 'list' );
	return in_array( $value, $allowed, true ) ? $value : 'grid';
}

function charity_sanitize_fee_type( $value ) {
	return in_array( $value, array( 'percent', 'fixed' ), true ) ? $value : 'percent';
}

/**
 * Sanitize a sidebar position choice (Blog Archive / Single Post).
 */
function charity_sanitize_sidebar_position( $value ) {
	$allowed = array( 'right', 'left', 'none' );
	return in_array( $value, $allowed, true ) ? $value : 'right';
}

/**
 * Sanitize an Elementor-style dimensions value (JSON: top/right/bottom/left/linked).
 */
function charity_sanitize_dimensions( $value ) {
	$dims = json_decode( is_string( $value ) ? $value : '', true );
	if ( ! is_array( $dims ) ) {
		$dims = array();
	}
	$out = array();
	foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
		$n            = isset( $dims[ $side ] ) ? (int) $dims[ $side ] : 0;
		$out[ $side ] = max( -100, min( 120, $n ) );
	}
	$out['linked'] = ! empty( $dims['linked'] );
	return wp_json_encode( $out );
}

/**
 * Read a dimensions theme mod as a clamped top/right/bottom/left array.
 *
 * @param string $mod      Theme mod name.
 * @param array  $defaults array( 'top' => n, 'right' => n, 'bottom' => n, 'left' => n ).
 * @return array
 */
function charity_get_dimensions( $mod, $defaults ) {
	$dims = json_decode( (string) get_theme_mod( $mod, '' ), true );
	$out  = array();
	foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
		$out[ $side ] = isset( $dims[ $side ] )
			? max( -100, min( 120, (int) $dims[ $side ] ) )
			: (int) $defaults[ $side ];
	}
	return $out;
}

/**
 * Sanitize the header CTA icon choice.
 */
function charity_sanitize_cta_icon( $value ) {
	$allowed = array_merge( array_keys( charity_header_cta_icons() ), array( 'custom', 'none' ) );
	return in_array( $value, $allowed, true ) ? $value : 'arrow-top-right';
}

/**
 * Icon choices for the Header Account Button's logged-out state. A person
 * icon is the default — clearer than an arrow for "log in" to a first-time
 * visitor (see widget-header-account.php's own icon control, which offers
 * the same reasoning for the Elementor version of this button).
 */
function charity_header_account_icons() {
	return array(
		'user' => array(
			'label' => __( 'Person (Default)', 'charity' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="7" r="4" stroke="currentColor" stroke-width="2"/></svg>',
		),
		'lock' => array(
			'label' => __( 'Lock', 'charity' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"><rect x="3" y="11" width="18" height="11" rx="2" ry="2" stroke="currentColor" stroke-width="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
		),
		'key' => array(
			'label' => __( 'Key', 'charity' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
		),
		'arrow' => array(
			'label' => __( 'Arrow', 'charity' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 14 14" fill="none"><path d="M0.749809 12.6465L12.0635 1.3328C11.7719 1.04134 11.3799 0.874273 10.9734 0.868295L2.74689 0.749939M12.6464 10.6494L12.528 2.42288C12.5217 2.0166 12.3543 1.6248 12.0628 1.33352" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
		),
	);
}

/**
 * Sanitize the Header Account Button's icon choice.
 */
function charity_sanitize_account_icon( $value ) {
	$allowed = array_merge( array_keys( charity_header_account_icons() ), array( 'custom', 'none' ) );
	return in_array( $value, $allowed, true ) ? $value : 'user';
}

/**
 * Sanitize the body font size — integer clamped to 12-24 px.
 */
function charity_sanitize_body_size( $value ) {
	$value = absint( $value );
	return max( 12, min( 24, $value ) );
}

/**
 * Sanitize the heading scale — integer clamped to 70-150 (%).
 */
function charity_sanitize_heading_scale( $value ) {
	$value = absint( $value );
	return max( 70, min( 150, $value ) );
}

/**
 * Register all Customizer sections, settings and controls.
 */
function charity_customize_register( $wp_customize ) {

	/**
	 * Elementor-style dimensions control: Top / Right / Bottom / Left in one
	 * row with a link toggle. Value is stored as a JSON string.
	 */
	if ( ! class_exists( 'Charity_Dimensions_Control' ) ) {
		class Charity_Dimensions_Control extends WP_Customize_Control {
			public $type = 'charity_dimensions';

			public function render_content() {
				$dims = json_decode( (string) $this->value(), true );
				if ( ! is_array( $dims ) ) {
					$dims = array();
				}
				$sides  = array(
					'top'    => __( 'Top', 'charity' ),
					'right'  => __( 'Right', 'charity' ),
					'bottom' => __( 'Bottom', 'charity' ),
					'left'   => __( 'Left', 'charity' ),
				);
				$linked = ! empty( $dims['linked'] );
				?>
				<?php if ( $this->label ) : ?>
					<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
				<?php endif; ?>
				<?php if ( $this->description ) : ?>
					<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
				<?php endif; ?>
				<div class="charity-dim<?php echo $linked ? ' is-linked' : ''; ?>">
					<?php foreach ( $sides as $side => $side_label ) : ?>
						<label class="charity-dim__field">
							<input type="number" class="charity-dim__input" data-side="<?php echo esc_attr( $side ); ?>"
								value="<?php echo esc_attr( isset( $dims[ $side ] ) ? (int) $dims[ $side ] : 0 ); ?>" step="1">
							<span class="charity-dim__side"><?php echo esc_html( $side_label ); ?></span>
						</label>
					<?php endforeach; ?>
					<button type="button" class="charity-dim__link" aria-pressed="<?php echo $linked ? 'true' : 'false'; ?>"
						title="<?php esc_attr_e( 'Link values together', 'charity' ); ?>">
						<span class="dashicons dashicons-admin-links"></span>
					</button>
					<input type="hidden" class="charity-dim__value" <?php $this->link(); ?> value="<?php echo esc_attr( $this->value() ); ?>">
				</div>
				<?php
			}
		}
	}

	/* ==================================================================
	 * PANELS — the Customizer API has no true panel-within-panel nesting
	 * (a section can nest in a panel, but a panel can't nest in another
	 * panel), so "group the header settings" and "group the footer
	 * settings" means three sibling top-level panels instead of one
	 * mega panel: Charity (general/typography/blog/single), Header,
	 * Footer. Every section below nests under exactly one of these three.
	 * ================================================================== */
	/* Every theme panel below is prefixed "Charity — " so it's unmistakable
	   at a glance in the Customizer's flat panel list (mixed in alongside
	   WordPress core panels like Site Identity/Menus/Widgets and plugin
	   panels like WooCommerce, with no native visual grouping between
	   them) which panels actually belong to this theme. */
	$wp_customize->add_panel(
		'charity',
		array(
			'title'       => __( 'Charity — Blog & Single Post', 'charity' ),
			'description' => __( 'The blog post list page and individual post pages — layout, meta, and related-posts settings. (Global fonts and colors live in their own "Typography" panel.)', 'charity' ),
			'priority'    => 25,
		)
	);

	$wp_customize->add_panel(
		'charity_header',
		array(
			'title'       => __( 'Charity — Header', 'charity' ),
			'description' => __( 'Everything in the site header — logo, navigation menu, CTA button and account button.', 'charity' ),
			'priority'    => 26,
		)
	);

	$wp_customize->add_panel(
		'charity_footer',
		array(
			'title'       => __( 'Charity — Footer', 'charity' ),
			'description' => __( 'Everything in the site footer — background, logo/tagline, payment badges, menu columns and bottom bar.', 'charity' ),
			'priority'    => 27,
		)
	);

	$wp_customize->add_panel(
		'charity_typography_panel',
		array(
			'title'       => __( 'Charity — Typography', 'charity' ),
			'description' => __( 'Global font choices, plus a dedicated style — font, weight, size, line height, letter spacing, transform, color — for every heading level (H1-H6), the way Elementor\'s Global Fonts / a premium theme\'s typography kit works.', 'charity' ),
			'priority'    => 23,
		)
	);

	/* ==================================================================
	 * TYPOGRAPHY: GENERAL — base font family, size and colors
	 * ================================================================== */
	$font_choices = array();
	foreach ( charity_font_choices() as $key => $data ) {
		$font_choices[ $key ] = $data['label'];
	}

	$wp_customize->add_section(
		'charity_typography',
		array(
			'title'       => __( 'General', 'charity' ),
			'description' => __( 'Base body/heading font and color. Each heading level (H1-H6) below can override these individually.', 'charity' ),
			'panel'       => 'charity_typography_panel',
			'priority'    => 10,
		)
	);

	// --- Body font family ---
	$wp_customize->add_setting(
		'charity_body_font',
		array(
			'default'           => 'lora',
			'sanitize_callback' => 'charity_sanitize_font',
		)
	);
	$wp_customize->add_control(
		'charity_body_font',
		array(
			'label'       => __( 'Body Font', 'charity' ),
			'description' => __( 'Font used for paragraph and body text.', 'charity' ),
			'section'     => 'charity_typography',
			'type'        => 'select',
			'choices'     => $font_choices,
		)
	);

	// --- Heading font family ---
	$wp_customize->add_setting(
		'charity_heading_font',
		array(
			'default'           => 'poppins',
			'sanitize_callback' => 'charity_sanitize_font',
		)
	);
	$wp_customize->add_control(
		'charity_heading_font',
		array(
			'label'       => __( 'Heading Font', 'charity' ),
			'description' => __( 'Font used for headings, menus and meta text.', 'charity' ),
			'section'     => 'charity_typography',
			'type'        => 'select',
			'choices'     => $font_choices,
		)
	);

	// --- Body font size (px) ---
	$wp_customize->add_setting(
		'charity_body_font_size',
		array(
			'default'           => 17,
			'sanitize_callback' => 'charity_sanitize_body_size',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_body_font_size',
		array(
			'label'       => __( 'Body Font Size (px)', 'charity' ),
			'description' => __( 'Base text size, between 12 and 24.', 'charity' ),
			'section'     => 'charity_typography',
			'type'        => 'number',
			'input_attrs' => array(
				'min'  => 12,
				'max'  => 24,
				'step' => 1,
			),
		)
	);

	// --- Heading size scale (%) ---
	$wp_customize->add_setting(
		'charity_heading_scale',
		array(
			'default'           => 100,
			'sanitize_callback' => 'charity_sanitize_heading_scale',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_heading_scale',
		array(
			'label'       => __( 'Heading Size Scale (%)', 'charity' ),
			'description' => __( 'Scales all headings. 100 = default, range 70-150.', 'charity' ),
			'section'     => 'charity_typography',
			'type'        => 'number',
			'input_attrs' => array(
				'min'  => 70,
				'max'  => 150,
				'step' => 5,
			),
		)
	);

	// --- Body text color ---
	$wp_customize->add_setting(
		'charity_body_color',
		array(
			'default'           => '#1d1d1f',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_body_color',
			array(
				'label'   => __( 'Body Text Color', 'charity' ),
				'section' => 'charity_typography',
			)
		)
	);

	// --- Heading text color ---
	$wp_customize->add_setting(
		'charity_heading_color',
		array(
			'default'           => '#1d1d1f',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_heading_color',
			array(
				'label'   => __( 'Heading Text Color', 'charity' ),
				'section' => 'charity_typography',
			)
		)
	);

	// --- Link color ---
	$wp_customize->add_setting(
		'charity_link_color',
		array(
			'default'           => '#0b66c3',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_link_color',
			array(
				'label'   => __( 'Link Color', 'charity' ),
				'section' => 'charity_typography',
			)
		)
	);

	/* ==================================================================
	 * TYPOGRAPHY: H1-H6 — one section per heading level, each with its
	 * own font family, weight, size, line height, letter spacing, text
	 * transform and color. Font Family defaults to "inherit" (the
	 * General Heading Font above); Color defaults to empty (the General
	 * Heading Color above) — every other field has its own literal
	 * per-level default so the six levels read as a real type scale
	 * out of the box, not six identical headings.
	 * ================================================================== */
	$charity_heading_levels = array(
		'h1' => array(
			'label'    => __( 'Heading 1 (H1)', 'charity' ),
			'weight'   => '700',
			'size'     => 36,
			'lh'       => 1.15,
			'ls'       => -0.5,
			'transform' => 'none',
		),
		'h2' => array(
			'label'    => __( 'Heading 2 (H2)', 'charity' ),
			'weight'   => '700',
			'size'     => 30,
			'lh'       => 1.2,
			'ls'       => -0.3,
			'transform' => 'none',
		),
		'h3' => array(
			'label'    => __( 'Heading 3 (H3)', 'charity' ),
			'weight'   => '600',
			'size'     => 24,
			'lh'       => 1.25,
			'ls'       => 0,
			'transform' => 'none',
		),
		'h4' => array(
			'label'    => __( 'Heading 4 (H4)', 'charity' ),
			'weight'   => '600',
			'size'     => 20,
			'lh'       => 1.3,
			'ls'       => 0,
			'transform' => 'none',
		),
		'h5' => array(
			'label'    => __( 'Heading 5 (H5)', 'charity' ),
			'weight'   => '600',
			'size'     => 18,
			'lh'       => 1.35,
			'ls'       => 0,
			'transform' => 'none',
		),
		'h6' => array(
			'label'    => __( 'Heading 6 (H6)', 'charity' ),
			'weight'   => '600',
			'size'     => 16,
			'lh'       => 1.4,
			'ls'       => 0.3,
			'transform' => 'none',
		),
	);

	$charity_heading_font_choices = charity_font_choices_with_inherit();
	$charity_heading_weight_choices = array(
		'300' => __( 'Light (300)', 'charity' ),
		'400' => __( 'Normal (400)', 'charity' ),
		'500' => __( 'Medium (500)', 'charity' ),
		'600' => __( 'Semi Bold (600)', 'charity' ),
		'700' => __( 'Bold (700)', 'charity' ),
		'800' => __( 'Extra Bold (800)', 'charity' ),
	);
	$charity_heading_transform_choices = array(
		'none'       => __( 'None', 'charity' ),
		'capitalize' => __( 'Capitalize', 'charity' ),
		'uppercase'  => __( 'UPPERCASE', 'charity' ),
		'lowercase'  => __( 'lowercase', 'charity' ),
	);
	$charity_heading_priority = 20;

	foreach ( $charity_heading_levels as $charity_h_key => $charity_h ) {
		$charity_h_section = 'charity_' . $charity_h_key;

		$wp_customize->add_section(
			$charity_h_section,
			array(
				'title'    => $charity_h['label'],
				'panel'    => 'charity_typography_panel',
				'priority' => $charity_heading_priority,
			)
		);
		$charity_heading_priority += 10;

		$wp_customize->add_setting(
			'charity_' . $charity_h_key . '_font',
			array(
				'default'           => 'inherit',
				'sanitize_callback' => 'charity_sanitize_font_choice',
				'transport'         => 'postMessage',
			)
		);
		$wp_customize->add_control(
			'charity_' . $charity_h_key . '_font',
			array(
				'label'       => __( 'Font Family', 'charity' ),
				'description' => __( 'Default uses the General Heading Font above.', 'charity' ),
				'section'     => $charity_h_section,
				'priority'    => 10,
				'type'        => 'select',
				'choices'     => $charity_heading_font_choices,
			)
		);

		$wp_customize->add_setting(
			'charity_' . $charity_h_key . '_weight',
			array(
				'default'           => $charity_h['weight'],
				'sanitize_callback' => 'charity_sanitize_font_weight',
				'transport'         => 'postMessage',
			)
		);
		$wp_customize->add_control(
			'charity_' . $charity_h_key . '_weight',
			array(
				'label'    => __( 'Font Weight', 'charity' ),
				'section'  => $charity_h_section,
				'priority' => 20,
				'type'     => 'select',
				'choices'  => $charity_heading_weight_choices,
			)
		);

		$wp_customize->add_setting(
			'charity_' . $charity_h_key . '_size',
			array(
				'default'           => $charity_h['size'],
				'sanitize_callback' => 'absint',
				'transport'         => 'postMessage',
			)
		);
		$wp_customize->add_control(
			'charity_' . $charity_h_key . '_size',
			array(
				'label'       => __( 'Font Size (px)', 'charity' ),
				'section'     => $charity_h_section,
				'priority'    => 30,
				'type'        => 'number',
				'input_attrs' => array( 'min' => 10, 'max' => 96, 'step' => 1 ),
			)
		);

		$wp_customize->add_setting(
			'charity_' . $charity_h_key . '_lh',
			array(
				'default'           => $charity_h['lh'],
				'sanitize_callback' => 'charity_sanitize_float',
				'transport'         => 'postMessage',
			)
		);
		$wp_customize->add_control(
			'charity_' . $charity_h_key . '_lh',
			array(
				'label'       => __( 'Line Height', 'charity' ),
				'section'     => $charity_h_section,
				'priority'    => 40,
				'type'        => 'number',
				'input_attrs' => array( 'min' => 1, 'max' => 2, 'step' => 0.05 ),
			)
		);

		$wp_customize->add_setting(
			'charity_' . $charity_h_key . '_ls',
			array(
				'default'           => $charity_h['ls'],
				'sanitize_callback' => 'charity_sanitize_letter_spacing',
				'transport'         => 'postMessage',
			)
		);
		$wp_customize->add_control(
			'charity_' . $charity_h_key . '_ls',
			array(
				'label'       => __( 'Letter Spacing (px)', 'charity' ),
				'section'     => $charity_h_section,
				'priority'    => 50,
				'type'        => 'number',
				'input_attrs' => array( 'min' => -2, 'max' => 5, 'step' => 0.1 ),
			)
		);

		$wp_customize->add_setting(
			'charity_' . $charity_h_key . '_transform',
			array(
				'default'           => $charity_h['transform'],
				'sanitize_callback' => 'charity_sanitize_text_transform',
				'transport'         => 'postMessage',
			)
		);
		$wp_customize->add_control(
			'charity_' . $charity_h_key . '_transform',
			array(
				'label'    => __( 'Text Transform', 'charity' ),
				'section'  => $charity_h_section,
				'priority' => 60,
				'type'     => 'select',
				'choices'  => $charity_heading_transform_choices,
			)
		);

		$wp_customize->add_setting(
			'charity_' . $charity_h_key . '_color',
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_hex_color',
				'transport'         => 'postMessage',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				'charity_' . $charity_h_key . '_color',
				array(
					'label'       => __( 'Color', 'charity' ),
					'description' => __( 'Default uses the General Heading Color above.', 'charity' ),
					'section'     => $charity_h_section,
					'priority'    => 70,
				)
			)
		);
	}

	/* ==================================================================
	 * HEADER
	 * ================================================================== */
	$wp_customize->add_section(
		'charity_header_general',
		array(
			'title'    => __( 'General', 'charity' ),
			'panel'    => 'charity_header',
			'priority' => 20,
		)
	);

	$wp_customize->add_section(
		'charity_header_logo',
		array(
			'title'       => __( 'Logo', 'charity' ),
			'description' => __( 'Upload / change the logo image under Site Identity. Control its size here.', 'charity' ),
			'panel'       => 'charity_header',
			'priority'    => 21,
		)
	);

	$wp_customize->add_section(
		'charity_header_menu',
		array(
			'title'    => __( 'Menu / Navigation', 'charity' ),
			'panel'    => 'charity_header',
			'priority' => 22,
		)
	);

	$wp_customize->add_section(
		'charity_header_button',
		array(
			'title'    => __( 'CTA Button', 'charity' ),
			'panel'    => 'charity_header',
			'priority' => 23,
		)
	);

	$wp_customize->add_section(
		'charity_header_account',
		array(
			'title'       => __( 'Account Button', 'charity' ),
			'description' => __( 'A login/account button in the header — shows "Log In" + an icon to logged-out visitors, and their name + avatar once logged in. Also available as a standalone Elementor widget for custom header layouts.', 'charity' ),
			'panel'       => 'charity_header',
			'priority'    => 24,
		)
	);

	// ── Header inner container width ──
	$wp_customize->add_setting(
		'charity_header_width',
		array(
			'default'           => 1240,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_header_width',
		array(
			'label'       => __( 'Header Content Width (px)', 'charity' ),
			'description' => __( 'Max width of the inner header container.', 'charity' ),
			'section'     => 'charity_header_general',
			'priority'    => 5,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 960, 'max' => 1920, 'step' => 10 ),
		)
	);

	$wp_customize->add_setting(
		'charity_header_bg',
		array(
			'default'           => '#ffffff',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_header_bg',
			array(
				'label'   => __( 'Header Background Color', 'charity' ),
				'section' => 'charity_header_general',
			)
		)
	);

	$wp_customize->add_setting(
		'charity_show_tagline',
		array(
			'default'           => true,
			'sanitize_callback' => 'charity_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'charity_show_tagline',
		array(
			'label'   => __( 'Show site tagline in header', 'charity' ),
			'section' => 'charity_header_general',
			'type'    => 'checkbox',
		)
	);

	// ── Sticky header ──
	$wp_customize->add_setting(
		'charity_header_sticky',
		array(
			'default'           => false,
			'sanitize_callback' => 'charity_sanitize_checkbox',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_header_sticky',
		array(
			'label'   => __( 'Sticky header (stays on top while scrolling)', 'charity' ),
			'section' => 'charity_header_general',
			'type'    => 'checkbox',
		)
	);

	// ── Menu colors ──
	$wp_customize->add_setting(
		'charity_header_nav_color',
		array(
			'default'           => '#1f2937',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_header_nav_color',
			array(
				'label'    => __( 'Menu Link Color', 'charity' ),
				'section'  => 'charity_header_menu',
				'priority' => 30,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_header_nav_active',
		array(
			'default'           => '#1a1a1a',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_header_nav_active',
			array(
				'label'    => __( 'Menu Hover / Active Color', 'charity' ),
				'section'  => 'charity_header_menu',
				'priority' => 40,
			)
		)
	);

	// ── Header CTA button ──
	$wp_customize->add_setting(
		'charity_header_cta_show',
		array(
			'default'           => true,
			'sanitize_callback' => 'charity_sanitize_checkbox',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_header_cta_show',
		array(
			'label'    => __( 'Show CTA button', 'charity' ),
			'section'  => 'charity_header_button',
			'priority' => 10,
			'type'     => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'charity_header_cta_text',
		array(
			'default'           => __( 'Get Started', 'charity' ),
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_header_cta_text',
		array(
			'label'    => __( 'Button Text', 'charity' ),
			'section'  => 'charity_header_button',
			'priority' => 20,
			'type'     => 'text',
		)
	);

	$wp_customize->add_setting(
		'charity_header_cta_url',
		array(
			'default'           => '#',
			'sanitize_callback' => 'esc_url_raw',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_header_cta_url',
		array(
			'label'    => __( 'Button Link (URL)', 'charity' ),
			'section'  => 'charity_header_button',
			'priority' => 30,
			'type'     => 'url',
		)
	);

	$wp_customize->add_setting(
		'charity_header_cta_new_tab',
		array(
			'default'           => false,
			'sanitize_callback' => 'charity_sanitize_checkbox',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_header_cta_new_tab',
		array(
			'label'    => __( 'Open button link in a new tab', 'charity' ),
			'section'  => 'charity_header_button',
			'priority' => 40,
			'type'     => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'charity_header_cta_bg',
		array(
			'default'           => '#1a1a1a',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_header_cta_bg',
			array(
				'label'    => __( 'Button Background', 'charity' ),
				'section'  => 'charity_header_button',
				'priority' => 60,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_header_cta_color',
		array(
			'default'           => '#ffffff',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_header_cta_color',
			array(
				'label'    => __( 'Button Text Color', 'charity' ),
				'section'  => 'charity_header_button',
				'priority' => 80,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_header_cta_icon_color',
		array(
			'default'           => '#1a1a1a',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_header_cta_icon_color',
			array(
				'label'       => __( 'Button Icon Color', 'charity' ),
				'description' => __( 'Leave empty to match the text color.', 'charity' ),
				'section'     => 'charity_header_button',
				'priority'    => 82,
			)
		)
	);

	// ── Logo size ──
	$wp_customize->add_setting(
		'charity_logo_height',
		array(
			'default'           => 40,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_logo_height',
		array(
			'label'       => __( 'Logo Height (px)', 'charity' ),
			'description' => __( 'Upload the logo under Site Identity. Size it here.', 'charity' ),
			'section'     => 'charity_header_logo',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 20, 'max' => 120, 'step' => 1 ),
		)
	);

	// ── Nav typography & spacing ──
	$wp_customize->add_setting(
		'charity_nav_font_size',
		array(
			'default'           => 16,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_nav_font_size',
		array(
			'label'       => __( 'Menu Font Size (px)', 'charity' ),
			'section'     => 'charity_header_menu',
			'priority'    => 10,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 12, 'max' => 22, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_nav_gap',
		array(
			'default'           => 28,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_nav_gap',
		array(
			'label'       => __( 'Gap Between Menu Items (px)', 'charity' ),
			'section'     => 'charity_header_menu',
			'priority'    => 20,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 8, 'max' => 48, 'step' => 1 ),
		)
	);

	// ── Menu typography (Astra-style) ──
	$charity_nav_font_choices = array( 'inherit' => __( 'Default (Body Font)', 'charity' ) );
	foreach ( charity_font_choices() as $charity_font_key => $charity_font_data ) {
		$charity_nav_font_choices[ $charity_font_key ] = $charity_font_data['label'];
	}

	$wp_customize->add_setting(
		'charity_nav_font_family',
		array(
			'default'           => 'inherit',
			'sanitize_callback' => 'charity_sanitize_font_choice',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_nav_font_family',
		array(
			'label'    => __( 'Menu Font Family', 'charity' ),
			'section'  => 'charity_header_menu',
			'priority' => 5,
			'type'     => 'select',
			'choices'  => $charity_nav_font_choices,
		)
	);

	$wp_customize->add_setting(
		'charity_nav_font_weight',
		array(
			'default'           => '500',
			'sanitize_callback' => 'charity_sanitize_font_weight',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_nav_font_weight',
		array(
			'label'    => __( 'Menu Font Weight', 'charity' ),
			'section'  => 'charity_header_menu',
			'priority' => 12,
			'type'     => 'select',
			'choices'  => array(
				'300' => __( 'Light (300)', 'charity' ),
				'400' => __( 'Normal (400)', 'charity' ),
				'500' => __( 'Medium (500)', 'charity' ),
				'600' => __( 'Semi Bold (600)', 'charity' ),
				'700' => __( 'Bold (700)', 'charity' ),
				'800' => __( 'Extra Bold (800)', 'charity' ),
			),
		)
	);

	$wp_customize->add_setting(
		'charity_nav_line_height',
		array(
			'default'           => 1.5,
			'sanitize_callback' => 'charity_sanitize_float',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_nav_line_height',
		array(
			'label'       => __( 'Menu Line Height', 'charity' ),
			'section'     => 'charity_header_menu',
			'priority'    => 14,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 1, 'max' => 3, 'step' => 0.1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_nav_transform',
		array(
			'default'           => 'none',
			'sanitize_callback' => 'charity_sanitize_text_transform',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_nav_transform',
		array(
			'label'    => __( 'Menu Text Transform', 'charity' ),
			'section'  => 'charity_header_menu',
			'priority' => 16,
			'type'     => 'select',
			'choices'  => array(
				'none'       => __( 'None', 'charity' ),
				'capitalize' => __( 'Capitalize', 'charity' ),
				'uppercase'  => __( 'UPPERCASE', 'charity' ),
				'lowercase'  => __( 'lowercase', 'charity' ),
			),
		)
	);

	// ── CTA button styling (like the Button widget) ──
	$wp_customize->add_setting(
		'charity_header_cta_radius',
		array(
			'default'           => 30,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_header_cta_radius',
		array(
			'label'       => __( 'Button Border Radius (px)', 'charity' ),
			'section'     => 'charity_header_button',
			'priority'    => 100,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 0, 'max' => 100, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_header_cta_text_size',
		array(
			'default'           => 16,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_header_cta_text_size',
		array(
			'label'       => __( 'Button Text Size (px)', 'charity' ),
			'section'     => 'charity_header_button',
			'priority'    => 90,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 10, 'max' => 20, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_header_cta_circle_bg',
		array(
			'default'           => '#ffffff',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_header_cta_circle_bg',
			array(
				'label'       => __( 'Icon Circle Background', 'charity' ),
				'description' => __( 'Leave empty for transparent.', 'charity' ),
				'section'     => 'charity_header_button',
				'priority'    => 140,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_header_cta_circle_border',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_header_cta_circle_border',
			array(
				'label'       => __( 'Icon Circle Border Color', 'charity' ),
				'description' => __( 'Leave empty for the default soft white.', 'charity' ),
				'section'     => 'charity_header_button',
				'priority'    => 150,
			)
		)
	);

	// ── Button icon ──
	$charity_icon_choices = array();
	foreach ( charity_header_cta_icons() as $charity_icon_slug => $charity_icon_data ) {
		$charity_icon_choices[ $charity_icon_slug ] = $charity_icon_data['label'];
	}
	$charity_icon_choices['custom'] = __( 'Custom (upload below)', 'charity' );
	$charity_icon_choices['none']   = __( 'No Icon', 'charity' );

	$wp_customize->add_setting(
		'charity_header_cta_icon',
		array(
			'default'           => 'arrow-top-right',
			'sanitize_callback' => 'charity_sanitize_cta_icon',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_header_cta_icon',
		array(
			'label'    => __( 'Button Icon', 'charity' ),
			'section'  => 'charity_header_button',
			'priority' => 50,
			'type'     => 'select',
			'choices'  => $charity_icon_choices,
		)
	);

	$wp_customize->add_setting(
		'charity_header_cta_icon_custom',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Image_Control(
			$wp_customize,
			'charity_header_cta_icon_custom',
			array(
				'label'       => __( 'Custom Icon Image', 'charity' ),
				'description' => __( 'Used when Button Icon is set to "Custom". SVG/PNG. Note: uploaded images keep their own colors.', 'charity' ),
				'section'     => 'charity_header_button',
				'priority'    => 55,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_header_cta_hover_bg',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_header_cta_hover_bg',
			array(
				'label'       => __( 'Button Hover Background', 'charity' ),
				'description' => __( 'Leave empty for an automatic lighter shade.', 'charity' ),
				'section'     => 'charity_header_button',
				'priority'    => 70,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_header_cta_icon_size',
		array(
			'default'           => 20,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_header_cta_icon_size',
		array(
			'label'       => __( 'Icon Size (px)', 'charity' ),
			'section'     => 'charity_header_button',
			'priority'    => 110,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 10, 'max' => 24, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_header_cta_circle_size',
		array(
			'default'           => 40,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_header_cta_circle_size',
		array(
			'label'       => __( 'Icon Circle Size (px)', 'charity' ),
			'section'     => 'charity_header_button',
			'priority'    => 120,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 24, 'max' => 56, 'step' => 1 ),
		)
	);

	// ── Button typography & spacing (Astra-style) ──
	$charity_cta_font_choices = array( 'inherit' => __( 'Default (Body Font)', 'charity' ) );
	foreach ( charity_font_choices() as $charity_cta_fkey => $charity_cta_fdata ) {
		$charity_cta_font_choices[ $charity_cta_fkey ] = $charity_cta_fdata['label'];
	}
	$wp_customize->add_setting(
		'charity_header_cta_font_family',
		array(
			'default'           => 'open-sans',
			'sanitize_callback' => 'charity_sanitize_font_choice',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_header_cta_font_family',
		array(
			'label'    => __( 'Button Font Family', 'charity' ),
			'section'  => 'charity_header_button',
			'priority' => 91,
			'type'     => 'select',
			'choices'  => $charity_cta_font_choices,
		)
	);

	$wp_customize->add_setting(
		'charity_header_cta_font_weight',
		array(
			'default'           => '600',
			'sanitize_callback' => 'charity_sanitize_font_weight',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_header_cta_font_weight',
		array(
			'label'    => __( 'Button Font Weight', 'charity' ),
			'section'  => 'charity_header_button',
			'priority' => 92,
			'type'     => 'select',
			'choices'  => array(
				'400' => __( 'Normal (400)', 'charity' ),
				'500' => __( 'Medium (500)', 'charity' ),
				'600' => __( 'Semi Bold (600)', 'charity' ),
				'700' => __( 'Bold (700)', 'charity' ),
				'800' => __( 'Extra Bold (800)', 'charity' ),
			),
		)
	);

	$wp_customize->add_setting(
		'charity_header_cta_padding',
		array(
			'default'           => wp_json_encode( array( 'top' => 4, 'right' => 4, 'bottom' => 4, 'left' => 16, 'linked' => false ) ),
			'sanitize_callback' => 'charity_sanitize_dimensions',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new Charity_Dimensions_Control(
			$wp_customize,
			'charity_header_cta_padding',
			array(
				'label'    => __( 'Button Padding (px)', 'charity' ),
				'section'  => 'charity_header_button',
				'priority' => 94,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_header_cta_margin',
		array(
			'default'           => wp_json_encode( array( 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'linked' => false ) ),
			'sanitize_callback' => 'charity_sanitize_dimensions',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new Charity_Dimensions_Control(
			$wp_customize,
			'charity_header_cta_margin',
			array(
				'label'    => __( 'Button Margin (px)', 'charity' ),
				'section'  => 'charity_header_button',
				'priority' => 96,
			)
		)
	);

	// ── Account Button ──
	$wp_customize->add_setting(
		'charity_header_account_show',
		array(
			'default'           => true,
			'sanitize_callback' => 'charity_sanitize_checkbox',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_header_account_show',
		array(
			'label'    => __( 'Show account button', 'charity' ),
			'section'  => 'charity_header_account',
			'priority' => 10,
			'type'     => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'charity_header_account_text',
		array(
			'default'           => __( 'Log In', 'charity' ),
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_header_account_text',
		array(
			'label'       => __( '"Log In" Text', 'charity' ),
			'description' => __( 'Only shown to logged-out visitors — logged-in visitors see their own name instead.', 'charity' ),
			'section'     => 'charity_header_account',
			'priority'    => 20,
			'type'        => 'text',
		)
	);

	$wp_customize->add_setting(
		'charity_header_account_link',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_header_account_link',
		array(
			'label'       => __( 'Custom Link', 'charity' ),
			'description' => __( 'Leave empty to always link to the My Account page automatically.', 'charity' ),
			'section'     => 'charity_header_account',
			'priority'    => 30,
			'type'        => 'url',
		)
	);

	$wp_customize->add_setting(
		'charity_header_account_new_tab',
		array(
			'default'           => false,
			'sanitize_callback' => 'charity_sanitize_checkbox',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_header_account_new_tab',
		array(
			'label'    => __( 'Open custom link in a new tab', 'charity' ),
			'section'  => 'charity_header_account',
			'priority' => 32,
			'type'     => 'checkbox',
		)
	);

	// ── Account button icon ──
	$charity_account_icon_choices = array();
	foreach ( charity_header_account_icons() as $charity_ha_slug => $charity_ha_icon ) {
		$charity_account_icon_choices[ $charity_ha_slug ] = $charity_ha_icon['label'];
	}
	$charity_account_icon_choices['custom'] = __( 'Custom (upload below)', 'charity' );
	$charity_account_icon_choices['none']   = __( 'No Icon', 'charity' );

	$wp_customize->add_setting(
		'charity_header_account_icon',
		array(
			'default'           => 'user',
			'sanitize_callback' => 'charity_sanitize_account_icon',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_header_account_icon',
		array(
			'label'    => __( 'Icon (logged-out state)', 'charity' ),
			'section'  => 'charity_header_account',
			'priority' => 40,
			'type'     => 'select',
			'choices'  => $charity_account_icon_choices,
		)
	);

	$wp_customize->add_setting(
		'charity_header_account_icon_custom',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Image_Control(
			$wp_customize,
			'charity_header_account_icon_custom',
			array(
				'label'       => __( 'Custom Icon Image', 'charity' ),
				'description' => __( 'Used when Icon is set to "Custom". SVG/PNG.', 'charity' ),
				'section'     => 'charity_header_account',
				'priority'    => 42,
			)
		)
	);

	// ── Colors ──
	$wp_customize->add_setting(
		'charity_header_account_bg',
		array(
			'default'           => '#1a1a1a',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_header_account_bg',
			array(
				'label'    => __( 'Background Color', 'charity' ),
				'section'  => 'charity_header_account',
				'priority' => 50,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_header_account_bg_hover',
		array(
			'default'           => '#000000',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_header_account_bg_hover',
			array(
				'label'    => __( 'Background Color (Hover)', 'charity' ),
				'section'  => 'charity_header_account',
				'priority' => 52,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_header_account_color',
		array(
			'default'           => '#ffffff',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_header_account_color',
			array(
				'label'    => __( 'Text Color', 'charity' ),
				'section'  => 'charity_header_account',
				'priority' => 54,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_header_account_icon_bg',
		array(
			'default'           => '#ffffff',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_header_account_icon_bg',
			array(
				'label'    => __( 'Icon Circle Background', 'charity' ),
				'section'  => 'charity_header_account',
				'priority' => 60,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_header_account_icon_color',
		array(
			'default'           => '#112b23',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_header_account_icon_color',
			array(
				'label'    => __( 'Icon Circle Color', 'charity' ),
				'section'  => 'charity_header_account',
				'priority' => 62,
			)
		)
	);

	// ── Size ──
	$wp_customize->add_setting(
		'charity_header_account_circle_size',
		array(
			'default'           => 36,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_header_account_circle_size',
		array(
			'label'       => __( 'Icon/Avatar Circle Size (px)', 'charity' ),
			'section'     => 'charity_header_account',
			'priority'    => 70,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 20, 'max' => 70, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_header_account_radius',
		array(
			'default'           => 999,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_header_account_radius',
		array(
			'label'       => __( 'Border Radius (px)', 'charity' ),
			'description' => __( '999 = fully rounded pill.', 'charity' ),
			'section'     => 'charity_header_account',
			'priority'    => 80,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 0, 'max' => 999, 'step' => 1 ),
		)
	);

	/* ==================================================================
	 * FOOTER
	 * ================================================================== */
	$wp_customize->add_section(
		'charity_footer_general',
		array(
			'title'    => __( 'General', 'charity' ),
			'panel'    => 'charity_footer',
			'priority' => 30,
		)
	);
	$wp_customize->add_section(
		'charity_footer_brand',
		array(
			'title'    => __( 'Logo & Tagline', 'charity' ),
			'panel'    => 'charity_footer',
			'priority' => 31,
		)
	);
	$wp_customize->add_section(
		'charity_footer_payments',
		array(
			'title'    => __( 'Payment Badges', 'charity' ),
			'panel'    => 'charity_footer',
			'priority' => 32,
		)
	);
	$wp_customize->add_section(
		'charity_footer_menus',
		array(
			'title'       => __( 'Menu Columns', 'charity' ),
			'description' => __( 'Assign the actual menus under Appearance → Menus: "Footer Social Column", "Footer Pages Column" and "Footer Legal Links". A column is hidden until its menu is assigned.', 'charity' ),
			'panel'       => 'charity_footer',
			'priority'    => 33,
		)
	);
	$wp_customize->add_section(
		'charity_footer_bottom',
		array(
			'title'    => __( 'Bottom Bar', 'charity' ),
			'panel'    => 'charity_footer',
			'priority' => 34,
		)
	);

	/* ── General ── */
	$wp_customize->add_setting(
		'charity_footer_bg',
		array(
			'default'           => '#3b573d',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_footer_bg',
			array(
				'label'       => __( 'Background Color', 'charity' ),
				'description' => __( 'Shown behind / instead of the background image.', 'charity' ),
				'section'     => 'charity_footer_general',
			)
		)
	);

	$wp_customize->add_setting(
		'charity_footer_bg_image',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Image_Control(
			$wp_customize,
			'charity_footer_bg_image',
			array(
				'label'   => __( 'Background Image', 'charity' ),
				'section' => 'charity_footer_general',
			)
		)
	);

	$wp_customize->add_setting(
		'charity_footer_overlay',
		array(
			'default'           => 30,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_overlay',
		array(
			'label'       => __( 'Image Dark Overlay (%)', 'charity' ),
			'description' => __( 'Darkens the background image so the text stays readable.', 'charity' ),
			'section'     => 'charity_footer_general',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 0, 'max' => 80, 'step' => 5 ),
		)
	);

	$wp_customize->add_setting(
		'charity_footer_text',
		array(
			'default'           => '#ffffff',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_footer_text',
			array(
				'label'       => __( 'Base Text Color', 'charity' ),
				'description' => __( 'Default color for all footer text; individual parts can override below.', 'charity' ),
				'section'     => 'charity_footer_general',
			)
		)
	);

	/* ── Logo & Tagline ── */
	$wp_customize->add_setting(
		'charity_footer_logo_text',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_logo_text',
		array(
			'label'       => __( 'Logo Text', 'charity' ),
			'description' => __( 'Leave empty to use the site title.', 'charity' ),
			'section'     => 'charity_footer_brand',
			'type'        => 'text',
		)
	);

	$wp_customize->add_setting(
		'charity_footer_logo_size',
		array(
			'default'           => 44,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_logo_size',
		array(
			'label'       => __( 'Logo Font Size (px)', 'charity' ),
			'section'     => 'charity_footer_brand',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 24, 'max' => 72, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_footer_logo_color',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_footer_logo_color',
			array(
				'label'       => __( 'Logo Color', 'charity' ),
				'description' => __( 'Leave empty to use the base text color.', 'charity' ),
				'section'     => 'charity_footer_brand',
			)
		)
	);

	$wp_customize->add_setting(
		'charity_footer_tagline',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_textarea_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_tagline',
		array(
			'label'       => __( 'Tagline', 'charity' ),
			'description' => __( 'Leave empty to use the site tagline (Settings → General).', 'charity' ),
			'section'     => 'charity_footer_brand',
			'type'        => 'textarea',
		)
	);

	$wp_customize->add_setting(
		'charity_footer_tagline_size',
		array(
			'default'           => 22,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_tagline_size',
		array(
			'label'       => __( 'Tagline Font Size (px)', 'charity' ),
			'section'     => 'charity_footer_brand',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 12, 'max' => 32, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_footer_tagline_color',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_footer_tagline_color',
			array(
				'label'       => __( 'Tagline Color', 'charity' ),
				'description' => __( 'Leave empty to use the base text color.', 'charity' ),
				'section'     => 'charity_footer_brand',
			)
		)
	);

	/* ── Payment badges ── */
	$wp_customize->add_setting(
		'charity_footer_pay_show',
		array(
			'default'           => true,
			'sanitize_callback' => 'charity_sanitize_checkbox',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_pay_show',
		array(
			'label'   => __( 'Show payment badges', 'charity' ),
			'section' => 'charity_footer_payments',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'charity_footer_pay_title',
		array(
			'default'           => __( 'We accept', 'charity' ),
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_pay_title',
		array(
			'label'   => __( 'Title', 'charity' ),
			'section' => 'charity_footer_payments',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'charity_footer_pay_title_size',
		array(
			'default'           => 18,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_pay_title_size',
		array(
			'label'       => __( 'Title Font Size (px)', 'charity' ),
			'section'     => 'charity_footer_payments',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 10, 'max' => 28, 'step' => 1 ),
		)
	);

	foreach ( charity_footer_payment_cards() as $charity_card_slug => $charity_card ) {
		$wp_customize->add_setting(
			'charity_footer_pay_' . $charity_card_slug,
			array(
				'default'           => true,
				'sanitize_callback' => 'charity_sanitize_checkbox',
				'transport'         => 'postMessage',
			)
		);
		$wp_customize->add_control(
			'charity_footer_pay_' . $charity_card_slug,
			array(
				/* translators: %s: payment method name. */
				'label'   => sprintf( __( 'Show %s', 'charity' ), $charity_card['label'] ),
				'section' => 'charity_footer_payments',
				'type'    => 'checkbox',
			)
		);
	}

	/* ── Menu columns ── */
	$wp_customize->add_setting(
		'charity_footer_social_title',
		array(
			'default'           => __( 'Social', 'charity' ),
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_social_title',
		array(
			'label'   => __( 'Social Column Title', 'charity' ),
			'section' => 'charity_footer_menus',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'charity_footer_pages_title',
		array(
			'default'           => __( 'Pages', 'charity' ),
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_pages_title',
		array(
			'label'   => __( 'Pages Column Title', 'charity' ),
			'section' => 'charity_footer_menus',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'charity_footer_col_title_size',
		array(
			'default'           => 18,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_col_title_size',
		array(
			'label'       => __( 'Column Title Font Size (px)', 'charity' ),
			'section'     => 'charity_footer_menus',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 12, 'max' => 28, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_footer_col_title_color',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_footer_col_title_color',
			array(
				'label'       => __( 'Column Title Color', 'charity' ),
				'description' => __( 'Leave empty to use the base text color.', 'charity' ),
				'section'     => 'charity_footer_menus',
			)
		)
	);

	$wp_customize->add_setting(
		'charity_footer_link_size',
		array(
			'default'           => 28,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_link_size',
		array(
			'label'       => __( 'Menu Link Font Size (px)', 'charity' ),
			'section'     => 'charity_footer_menus',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 12, 'max' => 40, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_footer_link_color',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_footer_link_color',
			array(
				'label'       => __( 'Menu Link Color', 'charity' ),
				'description' => __( 'Leave empty to use the base text color.', 'charity' ),
				'section'     => 'charity_footer_menus',
			)
		)
	);

	$wp_customize->add_setting(
		'charity_footer_link_hover',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_footer_link_hover',
			array(
				'label'       => __( 'Menu Link Hover Color', 'charity' ),
				'description' => __( 'Leave empty for a soft fade on hover.', 'charity' ),
				'section'     => 'charity_footer_menus',
			)
		)
	);

	/* ── Bottom bar ── */
	$wp_customize->add_setting(
		'charity_footer_text_content',
		array(
			'default'           => '',
			'sanitize_callback' => 'wp_kses_post',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_text_content',
		array(
			'label'       => __( 'Copyright Text', 'charity' ),
			'description' => __( 'Leave empty to use the default copyright line.', 'charity' ),
			'section'     => 'charity_footer_bottom',
			'type'        => 'textarea',
		)
	);

	$wp_customize->add_setting(
		'charity_footer_bottom_size',
		array(
			'default'           => 16,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_bottom_size',
		array(
			'label'       => __( 'Bottom Bar Font Size (px)', 'charity' ),
			'section'     => 'charity_footer_bottom',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 10, 'max' => 24, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_footer_bottom_color',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_footer_bottom_color',
			array(
				'label'       => __( 'Bottom Bar Text Color', 'charity' ),
				'description' => __( 'Leave empty to use the base text color.', 'charity' ),
				'section'     => 'charity_footer_bottom',
			)
		)
	);

	/* ==================================================================
	 * BLOG ARCHIVE — the post-list page (Home/Category/Tag/Date/Author),
	 * only when no "Blog Archive" Theme Builder template is published
	 * (same fallback rule Header/Footer already follow — see
	 * template-parts/archive/blog-archive-tb.php and
	 * inc/archive-search-404.php::charity_blog_archive_template_include()).
	 * ================================================================== */
	$wp_customize->add_section(
		'charity_blog_archive',
		array(
			'title'       => __( 'Blog Archive', 'charity' ),
			'description' => __( 'The post list page (Home, Category, Tag, Date, Author) — only applies when no "Blog Archive" Theme Builder template is published; that always wins when it exists.', 'charity' ),
			'panel'       => 'charity',
			'priority'    => 40,
		)
	);

	$wp_customize->add_setting( 'charity_blog_layout', array(
		'default'           => 'grid',
		'sanitize_callback' => 'charity_sanitize_blog_layout',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'charity_blog_layout', array(
		'label'    => __( 'Layout', 'charity' ),
		'section'  => 'charity_blog_archive',
		'type'     => 'select',
		'choices'  => array(
			'grid' => __( 'Grid (cards)', 'charity' ),
			'list' => __( 'List', 'charity' ),
		),
		'priority' => 10,
	) );

	$wp_customize->add_setting( 'charity_blog_columns', array(
		'default'           => 2,
		'sanitize_callback' => 'absint',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'charity_blog_columns', array(
		'label'       => __( 'Grid Columns', 'charity' ),
		'description' => __( 'Only applies when Layout is Grid.', 'charity' ),
		'section'     => 'charity_blog_archive',
		'type'        => 'number',
		'input_attrs' => array( 'min' => 1, 'max' => 3, 'step' => 1 ),
		'priority'    => 11,
	) );

	$wp_customize->add_setting( 'charity_blog_show_image', array(
		'default'           => true,
		'sanitize_callback' => 'charity_sanitize_checkbox',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'charity_blog_show_image', array(
		'label'    => __( 'Show Featured Image', 'charity' ),
		'section'  => 'charity_blog_archive',
		'type'     => 'checkbox',
		'priority' => 20,
	) );

	$wp_customize->add_setting( 'charity_blog_image_height', array(
		'default'           => 220,
		'sanitize_callback' => 'absint',
		'transport'         => 'postMessage',
	) );
	$wp_customize->add_control( 'charity_blog_image_height', array(
		'label'       => __( 'Image Height (px)', 'charity' ),
		'section'     => 'charity_blog_archive',
		'type'        => 'number',
		'input_attrs' => array( 'min' => 100, 'max' => 400, 'step' => 10 ),
		'priority'    => 21,
	) );

	$wp_customize->add_setting( 'charity_blog_show_date', array(
		'default'           => true,
		'sanitize_callback' => 'charity_sanitize_checkbox',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'charity_blog_show_date', array(
		'label'    => __( 'Show Date', 'charity' ),
		'section'  => 'charity_blog_archive',
		'type'     => 'checkbox',
		'priority' => 30,
	) );

	$wp_customize->add_setting( 'charity_blog_show_author', array(
		'default'           => true,
		'sanitize_callback' => 'charity_sanitize_checkbox',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'charity_blog_show_author', array(
		'label'    => __( 'Show Author', 'charity' ),
		'section'  => 'charity_blog_archive',
		'type'     => 'checkbox',
		'priority' => 31,
	) );

	$wp_customize->add_setting( 'charity_blog_show_category', array(
		'default'           => true,
		'sanitize_callback' => 'charity_sanitize_checkbox',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'charity_blog_show_category', array(
		'label'    => __( 'Show Category Badge', 'charity' ),
		'section'  => 'charity_blog_archive',
		'type'     => 'checkbox',
		'priority' => 32,
	) );

	$wp_customize->add_setting( 'charity_blog_excerpt_length', array(
		'default'           => 20,
		'sanitize_callback' => 'absint',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'charity_blog_excerpt_length', array(
		'label'       => __( 'Excerpt Length (words)', 'charity' ),
		'section'     => 'charity_blog_archive',
		'type'        => 'number',
		'input_attrs' => array( 'min' => 5, 'max' => 80, 'step' => 1 ),
		'priority'    => 40,
	) );

	$wp_customize->add_setting( 'charity_blog_read_more_text', array(
		'default'           => __( 'Read More', 'charity' ),
		'sanitize_callback' => 'sanitize_text_field',
		'transport'         => 'postMessage',
	) );
	$wp_customize->add_control( 'charity_blog_read_more_text', array(
		'label'    => __( 'Read More Text', 'charity' ),
		'section'  => 'charity_blog_archive',
		'type'     => 'text',
		'priority' => 41,
	) );

	$wp_customize->add_setting( 'charity_blog_card_bg', array(
		'default'           => '#ffffff',
		'sanitize_callback' => 'sanitize_hex_color',
		'transport'         => 'postMessage',
	) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'charity_blog_card_bg', array(
		'label'    => __( 'Card Background', 'charity' ),
		'section'  => 'charity_blog_archive',
		'priority' => 50,
	) ) );

	$wp_customize->add_setting( 'charity_blog_card_radius', array(
		'default'           => 16,
		'sanitize_callback' => 'absint',
		'transport'         => 'postMessage',
	) );
	$wp_customize->add_control( 'charity_blog_card_radius', array(
		'label'       => __( 'Card Corner Radius (px)', 'charity' ),
		'section'     => 'charity_blog_archive',
		'type'        => 'number',
		'input_attrs' => array( 'min' => 0, 'max' => 32, 'step' => 1 ),
		'priority'    => 51,
	) );

	$wp_customize->add_setting( 'charity_blog_title_color', array(
		'default'           => '',
		'sanitize_callback' => 'sanitize_hex_color',
		'transport'         => 'postMessage',
	) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'charity_blog_title_color', array(
		'label'       => __( 'Title Color', 'charity' ),
		'description' => __( 'Leave empty to use the base heading color.', 'charity' ),
		'section'     => 'charity_blog_archive',
		'priority'    => 52,
	) ) );

	$wp_customize->add_setting( 'charity_blog_meta_color', array(
		'default'           => '',
		'sanitize_callback' => 'sanitize_hex_color',
		'transport'         => 'postMessage',
	) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'charity_blog_meta_color', array(
		'label'    => __( 'Date / Author / Category Color', 'charity' ),
		'section'  => 'charity_blog_archive',
		'priority' => 53,
	) ) );

	$wp_customize->add_setting( 'charity_blog_accent_color', array(
		'default'           => '#1a1a1a',
		'sanitize_callback' => 'sanitize_hex_color',
		'transport'         => 'postMessage',
	) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'charity_blog_accent_color', array(
		'label'       => __( 'Accent Color', 'charity' ),
		'description' => __( 'Category badge and Read More link/button.', 'charity' ),
		'section'     => 'charity_blog_archive',
		'priority'    => 54,
	) ) );

	$wp_customize->add_setting( 'charity_blog_sidebar', array(
		'default'           => 'right',
		'sanitize_callback' => 'charity_sanitize_sidebar_position',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'charity_blog_sidebar', array(
		'label'    => __( 'Sidebar', 'charity' ),
		'section'  => 'charity_blog_archive',
		'type'     => 'select',
		'choices'  => array(
			'right' => __( 'Right', 'charity' ),
			'left'  => __( 'Left', 'charity' ),
			'none'  => __( 'No Sidebar (Full Width)', 'charity' ),
		),
		'priority' => 60,
	) );

	/* ==================================================================
	 * SINGLE POST — same Theme Builder fallback rule as Blog Archive
	 * above (see template-parts single_post lookup in single.php).
	 * ================================================================== */
	$wp_customize->add_section(
		'charity_single_post',
		array(
			'title'       => __( 'Single Post', 'charity' ),
			'description' => __( 'An individual blog post page — only applies when no "Single Post" Theme Builder template is published.', 'charity' ),
			'panel'       => 'charity',
			'priority'    => 50,
		)
	);

	$wp_customize->add_setting( 'charity_single_show_image', array(
		'default'           => true,
		'sanitize_callback' => 'charity_sanitize_checkbox',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'charity_single_show_image', array(
		'label'    => __( 'Show Featured Image', 'charity' ),
		'section'  => 'charity_single_post',
		'type'     => 'checkbox',
		'priority' => 10,
	) );

	$wp_customize->add_setting( 'charity_single_show_date', array(
		'default'           => true,
		'sanitize_callback' => 'charity_sanitize_checkbox',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'charity_single_show_date', array(
		'label'    => __( 'Show Date', 'charity' ),
		'section'  => 'charity_single_post',
		'type'     => 'checkbox',
		'priority' => 20,
	) );

	$wp_customize->add_setting( 'charity_single_show_author', array(
		'default'           => true,
		'sanitize_callback' => 'charity_sanitize_checkbox',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'charity_single_show_author', array(
		'label'    => __( 'Show Author', 'charity' ),
		'section'  => 'charity_single_post',
		'type'     => 'checkbox',
		'priority' => 21,
	) );

	$wp_customize->add_setting( 'charity_single_show_categories', array(
		'default'           => true,
		'sanitize_callback' => 'charity_sanitize_checkbox',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'charity_single_show_categories', array(
		'label'    => __( 'Show Categories', 'charity' ),
		'section'  => 'charity_single_post',
		'type'     => 'checkbox',
		'priority' => 22,
	) );

	$wp_customize->add_setting( 'charity_single_show_tags', array(
		'default'           => true,
		'sanitize_callback' => 'charity_sanitize_checkbox',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'charity_single_show_tags', array(
		'label'    => __( 'Show Tags', 'charity' ),
		'section'  => 'charity_single_post',
		'type'     => 'checkbox',
		'priority' => 23,
	) );

	$wp_customize->add_setting( 'charity_single_show_author_box', array(
		'default'           => true,
		'sanitize_callback' => 'charity_sanitize_checkbox',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'charity_single_show_author_box', array(
		'label'       => __( 'Show Author Bio Box', 'charity' ),
		'description' => __( 'A card with the author\'s avatar and bio (Users → Profile → Biographical Info) at the end of the post.', 'charity' ),
		'section'     => 'charity_single_post',
		'type'        => 'checkbox',
		'priority'    => 30,
	) );

	$wp_customize->add_setting( 'charity_single_show_nav', array(
		'default'           => true,
		'sanitize_callback' => 'charity_sanitize_checkbox',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'charity_single_show_nav', array(
		'label'    => __( 'Show Previous / Next Post Links', 'charity' ),
		'section'  => 'charity_single_post',
		'type'     => 'checkbox',
		'priority' => 31,
	) );

	$wp_customize->add_setting( 'charity_single_show_comments', array(
		'default'           => true,
		'sanitize_callback' => 'charity_sanitize_checkbox',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'charity_single_show_comments', array(
		'label'       => __( 'Show Comments', 'charity' ),
		'description' => __( 'Also respects each post\'s own comment setting — turning this off hides comments everywhere regardless.', 'charity' ),
		'section'     => 'charity_single_post',
		'type'        => 'checkbox',
		'priority'    => 32,
	) );

	$wp_customize->add_setting( 'charity_single_accent_color', array(
		'default'           => '#1a1a1a',
		'sanitize_callback' => 'sanitize_hex_color',
		'transport'         => 'postMessage',
	) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'charity_single_accent_color', array(
		'label'       => __( 'Accent Color', 'charity' ),
		'description' => __( 'Category/tag badges and links.', 'charity' ),
		'section'     => 'charity_single_post',
		'priority'    => 40,
	) ) );

	$wp_customize->add_setting( 'charity_single_sidebar', array(
		'default'           => 'right',
		'sanitize_callback' => 'charity_sanitize_sidebar_position',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'charity_single_sidebar', array(
		'label'    => __( 'Sidebar', 'charity' ),
		'section'  => 'charity_single_post',
		'type'     => 'select',
		'choices'  => array(
			'right' => __( 'Right', 'charity' ),
			'left'  => __( 'Left', 'charity' ),
			'none'  => __( 'No Sidebar (Full Width)', 'charity' ),
		),
		'priority' => 50,
	) );

	// Live update the copyright text in the preview.
	if ( isset( $wp_customize->selective_refresh ) ) {
		$wp_customize->selective_refresh->add_partial(
			'charity_footer_text_content',
			array(
				'selector'        => '.charity-ft__copy',
				'render_callback' => 'charity_get_footer_text',
			)
		);
	}

	/* ==================================================================
	 * FUNDRAISING — donate button color/link, an optional impact-stats
	 * bar below the header, and an optional urgent-campaign banner above
	 * it. All three are opt-in (off by default) except the donate accent
	 * color, which just needs a value since it's used the moment anyone
	 * adds the "charity-donate-btn" class to a button.
	 * ================================================================== */
	$wp_customize->add_panel(
		'charity_fundraising',
		array(
			'title'       => __( 'Charity — Fundraising', 'charity' ),
			'description' => __( 'Donate button color, an optional impact-stats bar, and an optional urgent-campaign banner.', 'charity' ),
			'priority'    => 28,
		)
	);

	/* ── Donate Button ── */
	$wp_customize->add_section(
		'charity_donate',
		array(
			'title'       => __( 'Donate Button', 'charity' ),
			'description' => __( 'A reusable donate style. Add the "charity-donate-btn" CSS class to any Elementor Button widget (or use the [charity_donate_button] shortcode) to pick up these colors automatically.', 'charity' ),
			'panel'       => 'charity_fundraising',
			'priority'    => 10,
		)
	);

	$wp_customize->add_setting(
		'charity_donate_bg',
		array(
			'default'           => '#e8722c',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_donate_bg',
			array(
				'label'    => __( 'Accent Color', 'charity' ),
				'section'  => 'charity_donate',
				'priority' => 10,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_donate_color',
		array(
			'default'           => '#ffffff',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_donate_color',
			array(
				'label'    => __( 'Text Color', 'charity' ),
				'section'  => 'charity_donate',
				'priority' => 20,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_donate_text',
		array(
			'default'           => __( 'Donate Now', 'charity' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'charity_donate_text',
		array(
			'label'       => __( 'Default Button Text', 'charity' ),
			'description' => __( 'Used by the [charity_donate_button] shortcode when no text attribute is given.', 'charity' ),
			'section'     => 'charity_donate',
			'priority'    => 30,
			'type'        => 'text',
		)
	);

	$wp_customize->add_setting(
		'charity_donate_url',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		'charity_donate_url',
		array(
			'label'       => __( 'Default Link (URL)', 'charity' ),
			'description' => __( 'Where the [charity_donate_button] shortcode links by default — e.g. your WooCommerce donation product or checkout page.', 'charity' ),
			'section'     => 'charity_donate',
			'priority'    => 40,
			'type'        => 'url',
		)
	);

	$wp_customize->add_setting(
		'charity_donate_hover_bg',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_donate_hover_bg',
			array(
				'label'       => __( 'Hover Background', 'charity' ),
				'description' => __( 'Leave empty for an automatic lighter shade.', 'charity' ),
				'section'     => 'charity_donate',
				'priority'    => 45,
			)
		)
	);

	$charity_donate_font_choices = charity_font_choices_with_inherit();
	$wp_customize->add_setting(
		'charity_donate_font_family',
		array(
			'default'           => 'inherit',
			'sanitize_callback' => 'charity_sanitize_font_choice',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_donate_font_family',
		array(
			'label'    => __( 'Font Family', 'charity' ),
			'section'  => 'charity_donate',
			'priority' => 50,
			'type'     => 'select',
			'choices'  => $charity_donate_font_choices,
		)
	);

	$wp_customize->add_setting(
		'charity_donate_font_weight',
		array(
			'default'           => '600',
			'sanitize_callback' => 'charity_sanitize_font_weight',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_donate_font_weight',
		array(
			'label'    => __( 'Font Weight', 'charity' ),
			'section'  => 'charity_donate',
			'priority' => 52,
			'type'     => 'select',
			'choices'  => array(
				'400' => __( 'Normal (400)', 'charity' ),
				'500' => __( 'Medium (500)', 'charity' ),
				'600' => __( 'Semi Bold (600)', 'charity' ),
				'700' => __( 'Bold (700)', 'charity' ),
				'800' => __( 'Extra Bold (800)', 'charity' ),
			),
		)
	);

	$wp_customize->add_setting(
		'charity_donate_font_size',
		array(
			'default'           => 15,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_donate_font_size',
		array(
			'label'       => __( 'Font Size (px)', 'charity' ),
			'section'     => 'charity_donate',
			'priority'    => 54,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 10, 'max' => 20, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_donate_radius',
		array(
			'default'           => 999,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_donate_radius',
		array(
			'label'       => __( 'Border Radius (px)', 'charity' ),
			'description' => __( '999 = fully rounded pill.', 'charity' ),
			'section'     => 'charity_donate',
			'priority'    => 56,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 0, 'max' => 999, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_donate_padding',
		array(
			'default'           => wp_json_encode( array( 'top' => 12, 'right' => 24, 'bottom' => 12, 'left' => 24, 'linked' => false ) ),
			'sanitize_callback' => 'charity_sanitize_dimensions',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new Charity_Dimensions_Control(
			$wp_customize,
			'charity_donate_padding',
			array(
				'label'    => __( 'Padding (px)', 'charity' ),
				'section'  => 'charity_donate',
				'priority' => 60,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_donate_margin',
		array(
			'default'           => wp_json_encode( array( 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'linked' => false ) ),
			'sanitize_callback' => 'charity_sanitize_dimensions',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new Charity_Dimensions_Control(
			$wp_customize,
			'charity_donate_margin',
			array(
				'label'    => __( 'Margin (px)', 'charity' ),
				'section'  => 'charity_donate',
				'priority' => 62,
			)
		)
	);

	/* ── Donation Settings — rules the donate flow itself enforces
	 * (inc/donations.php), not appearance. Minimum amount can also be
	 * overridden per-campaign (Campaign Details meta box → Fundraising);
	 * these are just the site-wide defaults. ── */
	$wp_customize->add_section(
		'charity_donation_settings',
		array(
			'title'       => __( 'Donation Settings', 'charity' ),
			'description' => __( 'Minimum donation amount, "Donate Anonymously", and "Cover the Transaction Fee" — rules for the donate flow, not its appearance.', 'charity' ),
			'panel'       => 'charity_fundraising',
			'priority'    => 11,
		)
	);

	$wp_customize->add_setting( 'charity_donation_min_enabled', array(
		'default' => false, 'sanitize_callback' => 'rest_sanitize_boolean',
	) );
	$wp_customize->add_control( 'charity_donation_min_enabled', array(
		'label' => __( 'Enforce a Minimum Donation Amount', 'charity' ), 'section' => 'charity_donation_settings',
		'priority' => 10, 'type' => 'checkbox',
	) );

	$wp_customize->add_setting( 'charity_donation_min_amount', array(
		'default' => 5, 'sanitize_callback' => 'absint',
	) );
	$wp_customize->add_control( 'charity_donation_min_amount', array(
		'label' => __( 'Minimum Amount', 'charity' ), 'section' => 'charity_donation_settings',
		'priority' => 12, 'type' => 'number', 'input_attrs' => array( 'min' => 1, 'step' => 1 ),
		'condition' => array( 'charity_donation_min_enabled' => true ),
	) );

	$wp_customize->add_setting( 'charity_donation_min_message', array(
		'default' => __( 'Please enter at least %s to donate.', 'charity' ), 'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'charity_donation_min_message', array(
		'label' => __( 'Below-Minimum Message', 'charity' ), 'section' => 'charity_donation_settings',
		'priority' => 14, 'type' => 'text',
		'description' => __( 'Use %s where the minimum amount (formatted as money) should appear.', 'charity' ),
		'condition' => array( 'charity_donation_min_enabled' => true ),
	) );

	$wp_customize->add_setting( 'charity_donation_anonymous_enabled', array(
		'default' => true, 'sanitize_callback' => 'rest_sanitize_boolean',
	) );
	$wp_customize->add_control( 'charity_donation_anonymous_enabled', array(
		'label' => __( 'Show "Donate Anonymously" Option', 'charity' ), 'section' => 'charity_donation_settings',
		'priority' => 20, 'type' => 'checkbox', 'separator' => 'before',
	) );

	$wp_customize->add_setting( 'charity_donation_anonymous_label', array(
		'default' => __( 'Donate anonymously', 'charity' ), 'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'charity_donation_anonymous_label', array(
		'label' => __( 'Checkbox Label', 'charity' ), 'section' => 'charity_donation_settings',
		'priority' => 22, 'type' => 'text',
		'condition' => array( 'charity_donation_anonymous_enabled' => true ),
	) );

	$wp_customize->add_setting( 'charity_donation_fee_enabled', array(
		'default' => false, 'sanitize_callback' => 'rest_sanitize_boolean',
	) );
	$wp_customize->add_control( 'charity_donation_fee_enabled', array(
		'label' => __( 'Show "Cover the Transaction Fee" Option', 'charity' ), 'section' => 'charity_donation_settings',
		'priority' => 30, 'type' => 'checkbox', 'separator' => 'before',
	) );

	$wp_customize->add_setting( 'charity_donation_fee_label', array(
		'default' => __( "I'll cover the transaction fee so 100% of my donation goes to the cause", 'charity' ),
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'charity_donation_fee_label', array(
		'label' => __( 'Checkbox Label', 'charity' ), 'section' => 'charity_donation_settings',
		'priority' => 32, 'type' => 'text',
		'condition' => array( 'charity_donation_fee_enabled' => true ),
	) );

	$wp_customize->add_setting( 'charity_donation_fee_type', array(
		'default' => 'percent', 'sanitize_callback' => 'charity_sanitize_fee_type',
	) );
	$wp_customize->add_control( 'charity_donation_fee_type', array(
		'label' => __( 'Fee Type', 'charity' ), 'section' => 'charity_donation_settings',
		'priority' => 34, 'type' => 'select',
		'choices' => array( 'percent' => __( 'Percentage of donation', 'charity' ), 'fixed' => __( 'Fixed amount', 'charity' ) ),
		'condition' => array( 'charity_donation_fee_enabled' => true ),
	) );

	$wp_customize->add_setting( 'charity_donation_fee_amount', array(
		'default' => 3, 'sanitize_callback' => 'absint',
	) );
	$wp_customize->add_control( 'charity_donation_fee_amount', array(
		'label' => __( 'Fee Amount', 'charity' ), 'section' => 'charity_donation_settings',
		'priority' => 36, 'type' => 'number', 'input_attrs' => array( 'min' => 0, 'step' => 1 ),
		'description' => __( 'A percentage (e.g. 3 for 3%) or a fixed currency amount, depending on Fee Type above.', 'charity' ),
		'condition' => array( 'charity_donation_fee_enabled' => true ),
	) );

	/* ── Donate Popup — the shared "Make a Donation" modal (inc/donations.php,
	 * charity_donation_render_modal()). Injected once site-wide via
	 * wp_footer, not an Elementor widget, so it has no per-instance Style
	 * tab — these are its only style controls, same CSS-custom-property
	 * mechanism as the rest of this panel (see functions.php). Grouped in
	 * priority bands (Dialog 10s, Title 20s, Subtitle 30s, Amount Tiles
	 * 40s, Custom Input 50s) so related controls stay adjacent regardless
	 * of insertion order. The submit button reuses the Donate Button
	 * section's own font/weight/size/radius/accent controls above rather
	 * than duplicating them — it IS a donate button, just inside a modal. ── */
	$wp_customize->add_section(
		'charity_donate_modal',
		array(
			'title'       => __( 'Donate Popup', 'charity' ),
			'description' => __( 'The "Make a Donation" popup opened by any Donate button. Its Donate button (bottom) follows Donate Button → Accent/Text/Font/Radius above.', 'charity' ),
			'panel'       => 'charity_fundraising',
			'priority'    => 12,
		)
	);

	$charity_donate_modal_font_choices = charity_font_choices_with_inherit();

	/* Dialog */
	$wp_customize->add_setting( 'charity_donate_modal_width', array(
		'default' => 420, 'sanitize_callback' => 'absint', 'transport' => 'postMessage',
	) );
	$wp_customize->add_control( 'charity_donate_modal_width', array(
		'label' => __( 'Dialog Width (px)', 'charity' ), 'section' => 'charity_donate_modal',
		'priority' => 10, 'type' => 'number', 'input_attrs' => array( 'min' => 280, 'max' => 720, 'step' => 1 ),
	) );

	$wp_customize->add_setting( 'charity_donate_modal_bg', array(
		'default' => '#ffffff', 'sanitize_callback' => 'sanitize_hex_color', 'transport' => 'postMessage',
	) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'charity_donate_modal_bg', array(
		'label' => __( 'Dialog Background', 'charity' ), 'section' => 'charity_donate_modal', 'priority' => 12,
	) ) );

	$wp_customize->add_setting( 'charity_donate_modal_radius', array(
		'default' => 16, 'sanitize_callback' => 'absint', 'transport' => 'postMessage',
	) );
	$wp_customize->add_control( 'charity_donate_modal_radius', array(
		'label' => __( 'Dialog Corner Radius (px)', 'charity' ), 'section' => 'charity_donate_modal',
		'priority' => 14, 'type' => 'number', 'input_attrs' => array( 'min' => 0, 'max' => 40, 'step' => 1 ),
	) );

	$wp_customize->add_setting( 'charity_donate_modal_padding', array(
		'default'           => wp_json_encode( array( 'top' => 28, 'right' => 24, 'bottom' => 24, 'left' => 24, 'linked' => false ) ),
		'sanitize_callback' => 'charity_sanitize_dimensions',
		'transport'         => 'postMessage',
	) );
	$wp_customize->add_control( new Charity_Dimensions_Control( $wp_customize, 'charity_donate_modal_padding', array(
		'label' => __( 'Dialog Padding (px)', 'charity' ), 'section' => 'charity_donate_modal', 'priority' => 16,
	) ) );

	$wp_customize->add_setting( 'charity_donate_modal_overlay', array(
		'default' => '#0f3327', 'sanitize_callback' => 'sanitize_hex_color', 'transport' => 'postMessage',
	) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'charity_donate_modal_overlay', array(
		'label' => __( 'Overlay Color', 'charity' ), 'description' => __( 'Applied at fixed 55% opacity behind the dialog.', 'charity' ),
		'section' => 'charity_donate_modal', 'priority' => 18,
	) ) );

	/* Title */
	$wp_customize->add_setting( 'charity_donate_modal_title_color', array(
		'default' => '#1d1d1f', 'sanitize_callback' => 'sanitize_hex_color', 'transport' => 'postMessage',
	) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'charity_donate_modal_title_color', array(
		'label' => __( 'Title Color', 'charity' ), 'section' => 'charity_donate_modal', 'priority' => 20,
	) ) );

	$wp_customize->add_setting( 'charity_donate_modal_title_font_family', array(
		'default' => 'inherit', 'sanitize_callback' => 'charity_sanitize_font_choice', 'transport' => 'postMessage',
	) );
	$wp_customize->add_control( 'charity_donate_modal_title_font_family', array(
		'label' => __( 'Title Font Family', 'charity' ), 'section' => 'charity_donate_modal',
		'priority' => 22, 'type' => 'select', 'choices' => $charity_donate_modal_font_choices,
	) );

	$wp_customize->add_setting( 'charity_donate_modal_title_weight', array(
		'default' => '700', 'sanitize_callback' => 'charity_sanitize_font_weight', 'transport' => 'postMessage',
	) );
	$wp_customize->add_control( 'charity_donate_modal_title_weight', array(
		'label' => __( 'Title Font Weight', 'charity' ), 'section' => 'charity_donate_modal',
		'priority' => 24, 'type' => 'select', 'choices' => array(
			'400' => __( 'Normal (400)', 'charity' ), '500' => __( 'Medium (500)', 'charity' ),
			'600' => __( 'Semi Bold (600)', 'charity' ), '700' => __( 'Bold (700)', 'charity' ),
			'800' => __( 'Extra Bold (800)', 'charity' ),
		),
	) );

	$wp_customize->add_setting( 'charity_donate_modal_title_size', array(
		'default' => 20, 'sanitize_callback' => 'absint', 'transport' => 'postMessage',
	) );
	$wp_customize->add_control( 'charity_donate_modal_title_size', array(
		'label' => __( 'Title Font Size (px)', 'charity' ), 'section' => 'charity_donate_modal',
		'priority' => 26, 'type' => 'number', 'input_attrs' => array( 'min' => 14, 'max' => 40, 'step' => 1 ),
	) );

	/* Subtitle — the campaign name line under the title. */
	$wp_customize->add_setting( 'charity_donate_modal_subtitle_color', array(
		'default' => '#6e6e73', 'sanitize_callback' => 'sanitize_hex_color', 'transport' => 'postMessage',
	) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'charity_donate_modal_subtitle_color', array(
		'label' => __( 'Subtitle Color', 'charity' ), 'description' => __( 'The campaign name shown under the title.', 'charity' ),
		'section' => 'charity_donate_modal', 'priority' => 30,
	) ) );

	$wp_customize->add_setting( 'charity_donate_modal_subtitle_size', array(
		'default' => 14, 'sanitize_callback' => 'absint', 'transport' => 'postMessage',
	) );
	$wp_customize->add_control( 'charity_donate_modal_subtitle_size', array(
		'label' => __( 'Subtitle Font Size (px)', 'charity' ), 'section' => 'charity_donate_modal',
		'priority' => 32, 'type' => 'number', 'input_attrs' => array( 'min' => 10, 'max' => 20, 'step' => 1 ),
	) );

	/* Amount tiles — $25/$50/etc.; the active-state color already follows
	 * Donate Button → Accent/Text Color, so only the inactive state and
	 * shape are controlled here. */
	$wp_customize->add_setting( 'charity_donate_modal_tile_bg', array(
		'default' => '#f5f4f0', 'sanitize_callback' => 'sanitize_hex_color', 'transport' => 'postMessage',
	) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'charity_donate_modal_tile_bg', array(
		'label' => __( 'Amount Tile Background', 'charity' ), 'section' => 'charity_donate_modal', 'priority' => 40,
	) ) );

	$wp_customize->add_setting( 'charity_donate_modal_tile_color', array(
		'default' => '#1d1d1f', 'sanitize_callback' => 'sanitize_hex_color', 'transport' => 'postMessage',
	) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'charity_donate_modal_tile_color', array(
		'label' => __( 'Amount Tile Text', 'charity' ), 'section' => 'charity_donate_modal', 'priority' => 42,
	) ) );

	$wp_customize->add_setting( 'charity_donate_modal_tile_border', array(
		'default' => '#e5e7eb', 'sanitize_callback' => 'sanitize_hex_color', 'transport' => 'postMessage',
	) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'charity_donate_modal_tile_border', array(
		'label' => __( 'Amount Tile Border', 'charity' ), 'section' => 'charity_donate_modal', 'priority' => 44,
	) ) );

	$wp_customize->add_setting( 'charity_donate_modal_tile_size', array(
		'default' => 15, 'sanitize_callback' => 'absint', 'transport' => 'postMessage',
	) );
	$wp_customize->add_control( 'charity_donate_modal_tile_size', array(
		'label' => __( 'Amount Tile Font Size (px)', 'charity' ), 'section' => 'charity_donate_modal',
		'priority' => 46, 'type' => 'number', 'input_attrs' => array( 'min' => 10, 'max' => 24, 'step' => 1 ),
	) );

	$wp_customize->add_setting( 'charity_donate_modal_tile_radius', array(
		'default' => 10, 'sanitize_callback' => 'absint', 'transport' => 'postMessage',
	) );
	$wp_customize->add_control( 'charity_donate_modal_tile_radius', array(
		'label' => __( 'Amount Tile Corner Radius (px)', 'charity' ), 'section' => 'charity_donate_modal',
		'priority' => 48, 'type' => 'number', 'input_attrs' => array( 'min' => 0, 'max' => 999, 'step' => 1 ),
	) );

	/* Custom amount input */
	$wp_customize->add_setting( 'charity_donate_modal_input_border', array(
		'default' => '#e5e7eb', 'sanitize_callback' => 'sanitize_hex_color', 'transport' => 'postMessage',
	) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'charity_donate_modal_input_border', array(
		'label' => __( 'Custom Amount Field Border', 'charity' ), 'section' => 'charity_donate_modal', 'priority' => 50,
	) ) );

	$wp_customize->add_setting( 'charity_donate_modal_input_radius', array(
		'default' => 10, 'sanitize_callback' => 'absint', 'transport' => 'postMessage',
	) );
	$wp_customize->add_control( 'charity_donate_modal_input_radius', array(
		'label' => __( 'Custom Amount Field Corner Radius (px)', 'charity' ), 'section' => 'charity_donate_modal',
		'priority' => 52, 'type' => 'number', 'input_attrs' => array( 'min' => 0, 'max' => 999, 'step' => 1 ),
	) );

	/* Close (×) button, top-right corner */
	$wp_customize->add_setting( 'charity_donate_modal_close_bg', array(
		'default' => '#f5f4f0', 'sanitize_callback' => 'sanitize_hex_color', 'transport' => 'postMessage',
	) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'charity_donate_modal_close_bg', array(
		'label' => __( 'Close Button Background', 'charity' ), 'section' => 'charity_donate_modal', 'priority' => 60,
	) ) );

	$wp_customize->add_setting( 'charity_donate_modal_close_color', array(
		'default' => '#1d1d1f', 'sanitize_callback' => 'sanitize_hex_color', 'transport' => 'postMessage',
	) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'charity_donate_modal_close_color', array(
		'label' => __( 'Close Button Icon Color', 'charity' ), 'section' => 'charity_donate_modal', 'priority' => 62,
	) ) );

	$wp_customize->add_setting( 'charity_donate_modal_close_size', array(
		'default' => 32, 'sanitize_callback' => 'absint', 'transport' => 'postMessage',
	) );
	$wp_customize->add_control( 'charity_donate_modal_close_size', array(
		'label' => __( 'Close Button Size (px)', 'charity' ), 'section' => 'charity_donate_modal',
		'priority' => 64, 'type' => 'number', 'input_attrs' => array( 'min' => 24, 'max' => 48, 'step' => 1 ),
	) );

	/* ── Donor Segmentation — thresholds the Donors admin page (inc/
	 * donors-admin.php) uses to label a donor "Major" or "Lapsing". Every
	 * charity operates at a different scale, so these can't be sensible
	 * hardcoded constants — a $1,000 lifetime total is "major" for a small
	 * local charity and routine for a large one. ── */
	$wp_customize->add_section(
		'charity_donor_segmentation',
		array(
			'title'       => __( 'Donor Segmentation', 'charity' ),
			'description' => __( 'Thresholds used to label donors on the Donors admin screen (Charity → Donors).', 'charity' ),
			'panel'       => 'charity_fundraising',
			'priority'    => 15,
		)
	);

	$wp_customize->add_setting(
		'charity_major_donor_threshold',
		array(
			'default'           => 1000,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'charity_major_donor_threshold',
		array(
			'label'       => __( 'Major Donor Threshold', 'charity' ),
			'description' => __( 'A donor whose lifetime total (across all their gifts) reaches this amount is labeled "Major".', 'charity' ),
			'section'     => 'charity_donor_segmentation',
			'priority'    => 10,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 0, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_lapsing_donor_days',
		array(
			'default'           => 180,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'charity_lapsing_donor_days',
		array(
			'label'       => __( 'Lapsing After (days)', 'charity' ),
			'description' => __( 'A donor is labeled "Lapsing" once this many days have passed since their last gift.', 'charity' ),
			'section'     => 'charity_donor_segmentation',
			'priority'    => 20,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 1, 'step' => 1 ),
		)
	);

	/* ── Impact Stats ── */
	$wp_customize->add_section(
		'charity_impact',
		array(
			'title'       => __( 'Impact Stats', 'charity' ),
			'description' => __( 'A stat bar shown just below the header. Leave a number empty to hide that slot.', 'charity' ),
			'panel'       => 'charity_fundraising',
			'priority'    => 20,
		)
	);

	$wp_customize->add_setting(
		'charity_impact_show',
		array(
			'default'           => false,
			'sanitize_callback' => 'charity_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'charity_impact_show',
		array(
			'label'    => __( 'Show impact stats bar', 'charity' ),
			'section'  => 'charity_impact',
			'priority' => 10,
			'type'     => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'charity_impact_display',
		array(
			'default'           => 'front_page',
			'sanitize_callback' => 'charity_sanitize_impact_display',
		)
	);
	$wp_customize->add_control(
		'charity_impact_display',
		array(
			'label'    => __( 'Display On', 'charity' ),
			'section'  => 'charity_impact',
			'priority' => 12,
			'type'     => 'select',
			'choices'  => array(
				'front_page' => __( 'Homepage Only', 'charity' ),
				'site'       => __( 'Entire Site', 'charity' ),
			),
		)
	);

	$wp_customize->add_setting(
		'charity_impact_bg',
		array(
			'default'           => '#0f3327',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_impact_bg',
			array(
				'label'    => __( 'Background Color', 'charity' ),
				'section'  => 'charity_impact',
				'priority' => 14,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_impact_text',
		array(
			'default'           => '#ffffff',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_impact_text',
			array(
				'label'    => __( 'Text Color', 'charity' ),
				'section'  => 'charity_impact',
				'priority' => 16,
			)
		)
	);

	$charity_impact_font_choices = charity_font_choices_with_inherit();

	$wp_customize->add_setting(
		'charity_impact_number_font',
		array(
			'default'           => 'inherit',
			'sanitize_callback' => 'charity_sanitize_font_choice',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_impact_number_font',
		array(
			'label'    => __( 'Number Font Family', 'charity' ),
			'section'  => 'charity_impact',
			'priority' => 17,
			'type'     => 'select',
			'choices'  => $charity_impact_font_choices,
		)
	);

	$wp_customize->add_setting(
		'charity_impact_number_weight',
		array(
			'default'           => '700',
			'sanitize_callback' => 'charity_sanitize_font_weight',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_impact_number_weight',
		array(
			'label'    => __( 'Number Font Weight', 'charity' ),
			'section'  => 'charity_impact',
			'priority' => 18,
			'type'     => 'select',
			'choices'  => array(
				'400' => __( 'Normal (400)', 'charity' ),
				'500' => __( 'Medium (500)', 'charity' ),
				'600' => __( 'Semi Bold (600)', 'charity' ),
				'700' => __( 'Bold (700)', 'charity' ),
				'800' => __( 'Extra Bold (800)', 'charity' ),
			),
		)
	);

	$wp_customize->add_setting(
		'charity_impact_number_size',
		array(
			'default'           => 32,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_impact_number_size',
		array(
			'label'       => __( 'Number Font Size (px)', 'charity' ),
			'section'     => 'charity_impact',
			'priority'    => 19,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 18, 'max' => 56, 'step' => 1 ),
		)
	);

	for ( $charity_stat_i = 1; $charity_stat_i <= 4; $charity_stat_i++ ) {
		$wp_customize->add_setting(
			'charity_impact_stat_' . $charity_stat_i . '_number',
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			'charity_impact_stat_' . $charity_stat_i . '_number',
			array(
				/* translators: %d: stat slot number (1-4). */
				'label'    => sprintf( __( 'Stat %d — Number', 'charity' ), $charity_stat_i ),
				'section'  => 'charity_impact',
				'priority' => 20 + ( $charity_stat_i * 2 ),
				'type'     => 'text',
			)
		);

		$wp_customize->add_setting(
			'charity_impact_stat_' . $charity_stat_i . '_label',
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			'charity_impact_stat_' . $charity_stat_i . '_label',
			array(
				/* translators: %d: stat slot number (1-4). */
				'label'    => sprintf( __( 'Stat %d — Label', 'charity' ), $charity_stat_i ),
				'section'  => 'charity_impact',
				'priority' => 21 + ( $charity_stat_i * 2 ),
				'type'     => 'text',
			)
		);
	}

	$wp_customize->add_setting(
		'charity_impact_label_font',
		array(
			'default'           => 'inherit',
			'sanitize_callback' => 'charity_sanitize_font_choice',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_impact_label_font',
		array(
			'label'    => __( 'Label Font Family', 'charity' ),
			'section'  => 'charity_impact',
			'priority' => 32,
			'type'     => 'select',
			'choices'  => $charity_impact_font_choices,
		)
	);

	$wp_customize->add_setting(
		'charity_impact_label_size',
		array(
			'default'           => 13,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_impact_label_size',
		array(
			'label'       => __( 'Label Font Size (px)', 'charity' ),
			'section'     => 'charity_impact',
			'priority'    => 34,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 10, 'max' => 20, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_impact_label_color',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_impact_label_color',
			array(
				'label'       => __( 'Label Color', 'charity' ),
				'description' => __( 'Leave empty to use the text color at reduced opacity.', 'charity' ),
				'section'     => 'charity_impact',
				'priority'    => 36,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_impact_gap',
		array(
			'default'           => 40,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_impact_gap',
		array(
			'label'       => __( 'Gap Between Stats (px)', 'charity' ),
			'section'     => 'charity_impact',
			'priority'    => 40,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 12, 'max' => 80, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_impact_padding',
		array(
			'default'           => wp_json_encode( array( 'top' => 28, 'right' => 20, 'bottom' => 28, 'left' => 20, 'linked' => false ) ),
			'sanitize_callback' => 'charity_sanitize_dimensions',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new Charity_Dimensions_Control(
			$wp_customize,
			'charity_impact_padding',
			array(
				'label'    => __( 'Bar Padding (px)', 'charity' ),
				'section'  => 'charity_impact',
				'priority' => 42,
			)
		)
	);

	/* ── Urgent Banner ── */
	$wp_customize->add_section(
		'charity_urgent',
		array(
			'title'       => __( 'Urgent Banner', 'charity' ),
			'description' => __( 'A dismissible announcement bar above the header, site-wide.', 'charity' ),
			'panel'       => 'charity_fundraising',
			'priority'    => 30,
		)
	);

	$wp_customize->add_setting(
		'charity_urgent_show',
		array(
			'default'           => false,
			'sanitize_callback' => 'charity_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'charity_urgent_show',
		array(
			'label'    => __( 'Show urgent banner', 'charity' ),
			'section'  => 'charity_urgent',
			'priority' => 10,
			'type'     => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'charity_urgent_text',
		array(
			'default'           => __( 'Emergency Appeal — help us respond faster.', 'charity' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'charity_urgent_text',
		array(
			'label'    => __( 'Message', 'charity' ),
			'section'  => 'charity_urgent',
			'priority' => 20,
			'type'     => 'text',
		)
	);

	$wp_customize->add_setting(
		'charity_urgent_link_text',
		array(
			'default'           => __( 'Donate Now', 'charity' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'charity_urgent_link_text',
		array(
			'label'    => __( 'Link Text', 'charity' ),
			'section'  => 'charity_urgent',
			'priority' => 30,
			'type'     => 'text',
		)
	);

	$wp_customize->add_setting(
		'charity_urgent_link_url',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		'charity_urgent_link_url',
		array(
			'label'       => __( 'Link URL', 'charity' ),
			'description' => __( 'Leave empty to hide the link and show the message only.', 'charity' ),
			'section'     => 'charity_urgent',
			'priority'    => 40,
			'type'        => 'url',
		)
	);

	$wp_customize->add_setting(
		'charity_urgent_bg',
		array(
			'default'           => '#b8501a',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_urgent_bg',
			array(
				'label'    => __( 'Background Color', 'charity' ),
				'section'  => 'charity_urgent',
				'priority' => 50,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_urgent_text_color',
		array(
			'default'           => '#ffffff',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_urgent_text_color',
			array(
				'label'    => __( 'Text Color', 'charity' ),
				'section'  => 'charity_urgent',
				'priority' => 60,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_urgent_dismissible',
		array(
			'default'           => true,
			'sanitize_callback' => 'charity_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'charity_urgent_dismissible',
		array(
			'label'       => __( 'Visitors can dismiss it', 'charity' ),
			'description' => __( 'Reappears the next day even if dismissed.', 'charity' ),
			'section'     => 'charity_urgent',
			'priority'    => 70,
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'charity_urgent_link_underline',
		array(
			'default'           => true,
			'sanitize_callback' => 'charity_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'charity_urgent_link_underline',
		array(
			'label'    => __( 'Underline the link', 'charity' ),
			'section'  => 'charity_urgent',
			'priority' => 75,
			'type'     => 'checkbox',
		)
	);

	$charity_urgent_font_choices = charity_font_choices_with_inherit();
	$wp_customize->add_setting(
		'charity_urgent_font_family',
		array(
			'default'           => 'inherit',
			'sanitize_callback' => 'charity_sanitize_font_choice',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_urgent_font_family',
		array(
			'label'    => __( 'Font Family', 'charity' ),
			'section'  => 'charity_urgent',
			'priority' => 80,
			'type'     => 'select',
			'choices'  => $charity_urgent_font_choices,
		)
	);

	$wp_customize->add_setting(
		'charity_urgent_font_weight',
		array(
			'default'           => '500',
			'sanitize_callback' => 'charity_sanitize_font_weight',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_urgent_font_weight',
		array(
			'label'    => __( 'Font Weight', 'charity' ),
			'section'  => 'charity_urgent',
			'priority' => 82,
			'type'     => 'select',
			'choices'  => array(
				'400' => __( 'Normal (400)', 'charity' ),
				'500' => __( 'Medium (500)', 'charity' ),
				'600' => __( 'Semi Bold (600)', 'charity' ),
				'700' => __( 'Bold (700)', 'charity' ),
			),
		)
	);

	$wp_customize->add_setting(
		'charity_urgent_font_size',
		array(
			'default'           => 15,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_urgent_font_size',
		array(
			'label'       => __( 'Font Size (px)', 'charity' ),
			'section'     => 'charity_urgent',
			'priority'    => 84,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 12, 'max' => 20, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_urgent_padding',
		array(
			'default'           => wp_json_encode( array( 'top' => 10, 'right' => 20, 'bottom' => 10, 'left' => 20, 'linked' => false ) ),
			'sanitize_callback' => 'charity_sanitize_dimensions',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new Charity_Dimensions_Control(
			$wp_customize,
			'charity_urgent_padding',
			array(
				'label'    => __( 'Padding (px)', 'charity' ),
				'section'  => 'charity_urgent',
				'priority' => 90,
			)
		)
	);

	/* ==================================================================
	 * FOOTER: TRUST & CREDIBILITY
	 * ================================================================== */
	$wp_customize->add_section(
		'charity_footer_trust',
		array(
			'title'    => __( 'Trust & Credibility', 'charity' ),
			'panel'    => 'charity_footer',
			'priority' => 35,
		)
	);

	$wp_customize->add_setting(
		'charity_footer_trust_show',
		array(
			'default'           => false,
			'sanitize_callback' => 'charity_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'charity_footer_trust_show',
		array(
			'label'    => __( 'Show trust & credibility block', 'charity' ),
			'section'  => 'charity_footer_trust',
			'priority' => 10,
			'type'     => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'charity_footer_trust_reg',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'charity_footer_trust_reg',
		array(
			'label'       => __( 'Registration / EIN Number', 'charity' ),
			'description' => __( 'E.g. "Registered Charity No. 123456" or an EIN.', 'charity' ),
			'section'     => 'charity_footer_trust',
			'priority'    => 20,
			'type'        => 'text',
		)
	);

	$wp_customize->add_setting(
		'charity_footer_trust_disclaimer',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_textarea_field',
		)
	);
	$wp_customize->add_control(
		'charity_footer_trust_disclaimer',
		array(
			'label'       => __( 'Tax-Deductible Disclaimer', 'charity' ),
			'description' => __( 'E.g. "Donations are tax-deductible to the extent allowed by law."', 'charity' ),
			'section'     => 'charity_footer_trust',
			'priority'    => 30,
			'type'        => 'textarea',
		)
	);

	$wp_customize->add_setting(
		'charity_footer_trust_seal',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Image_Control(
			$wp_customize,
			'charity_footer_trust_seal',
			array(
				'label'       => __( 'Certification Seal Image', 'charity' ),
				'description' => __( 'E.g. a Charity Navigator, GuideStar/Candid, or GreatNonprofits badge.', 'charity' ),
				'section'     => 'charity_footer_trust',
				'priority'    => 40,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_footer_trust_bg',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_footer_trust_bg',
			array(
				'label'       => __( 'Block Background', 'charity' ),
				'description' => __( 'Leave empty to use the footer background.', 'charity' ),
				'section'     => 'charity_footer_trust',
				'priority'    => 45,
			)
		)
	);

	$charity_ft_trust_font_choices = charity_font_choices_with_inherit();
	$wp_customize->add_setting(
		'charity_footer_trust_font',
		array(
			'default'           => 'inherit',
			'sanitize_callback' => 'charity_sanitize_font_choice',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_trust_font',
		array(
			'label'    => __( 'Font Family', 'charity' ),
			'section'  => 'charity_footer_trust',
			'priority' => 50,
			'type'     => 'select',
			'choices'  => $charity_ft_trust_font_choices,
		)
	);

	$wp_customize->add_setting(
		'charity_footer_trust_reg_weight',
		array(
			'default'           => '600',
			'sanitize_callback' => 'charity_sanitize_font_weight',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_trust_reg_weight',
		array(
			'label'    => __( 'Registration Number Weight', 'charity' ),
			'section'  => 'charity_footer_trust',
			'priority' => 52,
			'type'     => 'select',
			'choices'  => array(
				'400' => __( 'Normal (400)', 'charity' ),
				'500' => __( 'Medium (500)', 'charity' ),
				'600' => __( 'Semi Bold (600)', 'charity' ),
				'700' => __( 'Bold (700)', 'charity' ),
			),
		)
	);

	$wp_customize->add_setting(
		'charity_footer_trust_reg_size',
		array(
			'default'           => 14,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_trust_reg_size',
		array(
			'label'       => __( 'Registration Number Size (px)', 'charity' ),
			'section'     => 'charity_footer_trust',
			'priority'    => 54,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 10, 'max' => 24, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_footer_trust_reg_color',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_footer_trust_reg_color',
			array(
				'label'       => __( 'Registration Number Color', 'charity' ),
				'description' => __( 'Leave empty to use the footer text color.', 'charity' ),
				'section'     => 'charity_footer_trust',
				'priority'    => 56,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_footer_trust_disclaimer_size',
		array(
			'default'           => 13,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_trust_disclaimer_size',
		array(
			'label'       => __( 'Disclaimer Size (px)', 'charity' ),
			'section'     => 'charity_footer_trust',
			'priority'    => 58,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 10, 'max' => 20, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_footer_trust_disclaimer_color',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_footer_trust_disclaimer_color',
			array(
				'label'       => __( 'Disclaimer Color', 'charity' ),
				'description' => __( 'Leave empty to use the footer text color at reduced opacity.', 'charity' ),
				'section'     => 'charity_footer_trust',
				'priority'    => 60,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_footer_trust_seal_size',
		array(
			'default'           => 56,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_trust_seal_size',
		array(
			'label'       => __( 'Seal Image Size (px)', 'charity' ),
			'section'     => 'charity_footer_trust',
			'priority'    => 62,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 32, 'max' => 120, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_footer_trust_gap',
		array(
			'default'           => 16,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_trust_gap',
		array(
			'label'       => __( 'Gap Between Seal and Text (px)', 'charity' ),
			'section'     => 'charity_footer_trust',
			'priority'    => 64,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 4, 'max' => 40, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'charity_footer_trust_padding',
		array(
			'default'           => wp_json_encode( array( 'top' => 20, 'right' => 0, 'bottom' => 20, 'left' => 0, 'linked' => false ) ),
			'sanitize_callback' => 'charity_sanitize_dimensions',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new Charity_Dimensions_Control(
			$wp_customize,
			'charity_footer_trust_padding',
			array(
				'label'    => __( 'Block Padding (px)', 'charity' ),
				'section'  => 'charity_footer_trust',
				'priority' => 66,
			)
		)
	);

	$wp_customize->add_setting(
		'charity_footer_trust_divider',
		array(
			'default'           => true,
			'sanitize_callback' => 'charity_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'charity_footer_trust_divider',
		array(
			'label'    => __( 'Show divider lines', 'charity' ),
			'section'  => 'charity_footer_trust',
			'priority' => 70,
			'type'     => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'charity_footer_trust_divider_color',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'charity_footer_trust_divider_color',
			array(
				'label'       => __( 'Divider Color', 'charity' ),
				'description' => __( 'Leave empty for a soft translucent line.', 'charity' ),
				'section'     => 'charity_footer_trust',
				'priority'    => 72,
			)
		)
	);

	/* ==================================================================
	 * FOOTER: GENERAL / BRAND / MENUS / BOTTOM — font family + section
	 * spacing, added alongside the pre-existing size/color controls so
	 * the whole footer (not just Trust & Credibility) is fully stylable.
	 * ================================================================== */
	$charity_ft_font_choices = charity_font_choices_with_inherit();
	$charity_ft_weight_choices = array(
		'400' => __( 'Normal (400)', 'charity' ),
		'500' => __( 'Medium (500)', 'charity' ),
		'600' => __( 'Semi Bold (600)', 'charity' ),
		'700' => __( 'Bold (700)', 'charity' ),
		'800' => __( 'Extra Bold (800)', 'charity' ),
	);

	/* General: base font + outer section padding + top/bottom gap */
	$wp_customize->add_setting(
		'charity_footer_font',
		array(
			'default'           => 'inherit',
			'sanitize_callback' => 'charity_sanitize_font_choice',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_font',
		array(
			'label'       => __( 'Base Font Family', 'charity' ),
			'description' => __( 'Applies to tagline, menu columns and bottom bar. The logo uses the Heading Font unless overridden below.', 'charity' ),
			'section'     => 'charity_footer_general',
			'priority'    => 20,
			'type'        => 'select',
			'choices'     => $charity_ft_font_choices,
		)
	);

	$wp_customize->add_setting(
		'charity_footer_pad_top',
		array(
			'default'           => 88,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_pad_top',
		array(
			'label'       => __( 'Top Padding (px)', 'charity' ),
			'section'     => 'charity_footer_general',
			'priority'    => 22,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 0, 'max' => 200, 'step' => 4 ),
		)
	);

	$wp_customize->add_setting(
		'charity_footer_pad_bottom',
		array(
			'default'           => 20,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_pad_bottom',
		array(
			'label'       => __( 'Bottom Padding (px)', 'charity' ),
			'section'     => 'charity_footer_general',
			'priority'    => 24,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 0, 'max' => 100, 'step' => 4 ),
		)
	);

	$wp_customize->add_setting(
		'charity_footer_gap',
		array(
			'default'           => 40,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_gap',
		array(
			'label'       => __( 'Gap Above Bottom Bar (px)', 'charity' ),
			'section'     => 'charity_footer_general',
			'priority'    => 26,
			'type'        => 'number',
			'input_attrs' => array( 'min' => 0, 'max' => 100, 'step' => 4 ),
		)
	);

	/* Brand: logo + tagline font family/weight */
	$wp_customize->add_setting(
		'charity_footer_logo_font',
		array(
			'default'           => 'inherit',
			'sanitize_callback' => 'charity_sanitize_font_choice',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_logo_font',
		array(
			'label'       => __( 'Logo Font Family', 'charity' ),
			'description' => __( 'Default uses the global Heading Font.', 'charity' ),
			'section'     => 'charity_footer_brand',
			'priority'    => 5,
			'type'        => 'select',
			'choices'     => $charity_ft_font_choices,
		)
	);

	$wp_customize->add_setting(
		'charity_footer_logo_weight',
		array(
			'default'           => '500',
			'sanitize_callback' => 'charity_sanitize_font_weight',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_logo_weight',
		array(
			'label'    => __( 'Logo Font Weight', 'charity' ),
			'section'  => 'charity_footer_brand',
			'priority' => 6,
			'type'     => 'select',
			'choices'  => $charity_ft_weight_choices,
		)
	);

	$wp_customize->add_setting(
		'charity_footer_tagline_font',
		array(
			'default'           => 'inherit',
			'sanitize_callback' => 'charity_sanitize_font_choice',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_tagline_font',
		array(
			'label'    => __( 'Tagline Font Family', 'charity' ),
			'section'  => 'charity_footer_brand',
			'priority' => 25,
			'type'     => 'select',
			'choices'  => $charity_ft_font_choices,
		)
	);

	$wp_customize->add_setting(
		'charity_footer_tagline_weight',
		array(
			'default'           => '400',
			'sanitize_callback' => 'charity_sanitize_font_weight',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_tagline_weight',
		array(
			'label'    => __( 'Tagline Font Weight', 'charity' ),
			'section'  => 'charity_footer_brand',
			'priority' => 26,
			'type'     => 'select',
			'choices'  => $charity_ft_weight_choices,
		)
	);

	/* Menus: column title + link font family/weight */
	$wp_customize->add_setting(
		'charity_footer_col_title_font',
		array(
			'default'           => 'inherit',
			'sanitize_callback' => 'charity_sanitize_font_choice',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_col_title_font',
		array(
			'label'    => __( 'Column Title Font Family', 'charity' ),
			'section'  => 'charity_footer_menus',
			'priority' => 33,
			'type'     => 'select',
			'choices'  => $charity_ft_font_choices,
		)
	);

	$wp_customize->add_setting(
		'charity_footer_col_title_weight',
		array(
			'default'           => '600',
			'sanitize_callback' => 'charity_sanitize_font_weight',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_col_title_weight',
		array(
			'label'    => __( 'Column Title Font Weight', 'charity' ),
			'section'  => 'charity_footer_menus',
			'priority' => 34,
			'type'     => 'select',
			'choices'  => $charity_ft_weight_choices,
		)
	);

	$wp_customize->add_setting(
		'charity_footer_menu_font',
		array(
			'default'           => 'inherit',
			'sanitize_callback' => 'charity_sanitize_font_choice',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_menu_font',
		array(
			'label'    => __( 'Menu Link Font Family', 'charity' ),
			'section'  => 'charity_footer_menus',
			'priority' => 71,
			'type'     => 'select',
			'choices'  => $charity_ft_font_choices,
		)
	);

	$wp_customize->add_setting(
		'charity_footer_menu_weight',
		array(
			'default'           => '600',
			'sanitize_callback' => 'charity_sanitize_font_weight',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_menu_weight',
		array(
			'label'    => __( 'Menu Link Font Weight', 'charity' ),
			'section'  => 'charity_footer_menus',
			'priority' => 72,
			'type'     => 'select',
			'choices'  => $charity_ft_weight_choices,
		)
	);

	/* Bottom: copyright + legal link font family */
	$wp_customize->add_setting(
		'charity_footer_bottom_font',
		array(
			'default'           => 'inherit',
			'sanitize_callback' => 'charity_sanitize_font_choice',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'charity_footer_bottom_font',
		array(
			'label'    => __( 'Font Family', 'charity' ),
			'section'  => 'charity_footer_bottom',
			'priority' => 5,
			'type'     => 'select',
			'choices'  => $charity_ft_font_choices,
		)
	);
}
add_action( 'customize_register', 'charity_customize_register' );

/**
 * Sanitize the Impact Stats "Display On" choice.
 */
function charity_sanitize_impact_display( $value ) {
	return in_array( $value, array( 'front_page', 'site' ), true ) ? $value : 'front_page';
}

/**
 * Footer payment badges as inline SVG (drawn on a 40×26 viewBox, shown
 * inside a white 40×32 card).
 *
 * @return array slug => array( 'label' => ..., 'svg' => ... ).
 */
function charity_footer_payment_cards() {
	return array(
		'visa'       => array(
			'label' => 'Visa',
			'svg'   => '<svg viewBox="0 0 40 26" xmlns="http://www.w3.org/2000/svg"><text x="20" y="17.5" text-anchor="middle" font-family="Arial, sans-serif" font-size="11" font-style="italic" font-weight="700" fill="#1A1F71">VISA</text></svg>',
		),
		'amex'       => array(
			'label' => 'American Express',
			'svg'   => '<svg viewBox="0 0 40 26" xmlns="http://www.w3.org/2000/svg"><rect x="1" y="1" width="38" height="24" rx="3" fill="#2E77BC"/><text x="20" y="16.5" text-anchor="middle" font-family="Arial, sans-serif" font-size="8" font-weight="700" fill="#FFFFFF">AMEX</text></svg>',
		),
		'mastercard' => array(
			'label' => 'Mastercard',
			'svg'   => '<svg viewBox="0 0 40 26" xmlns="http://www.w3.org/2000/svg"><circle cx="16" cy="13" r="8.5" fill="#EB001B"/><circle cx="24" cy="13" r="8.5" fill="#F79E1B" fill-opacity="0.85"/></svg>',
		),
		'paypal'     => array(
			'label' => 'PayPal',
			'svg'   => '<svg viewBox="0 0 40 26" xmlns="http://www.w3.org/2000/svg"><text x="12" y="18" font-family="Arial, sans-serif" font-size="15" font-weight="700" font-style="italic" fill="#003087">P</text><text x="18" y="20" font-family="Arial, sans-serif" font-size="15" font-weight="700" font-style="italic" fill="#009CDE">P</text></svg>',
		),
		'payoneer'   => array(
			'label' => 'Payoneer',
			'svg'   => '<svg viewBox="0 0 40 26" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="19" r="3.2" fill="#FF4800"/><path d="M10 22C15 11 22 6 30 4.5" stroke="#FF4800" stroke-width="2.6" fill="none" stroke-linecap="round"/></svg>',
		),
		'gpay'       => array(
			'label' => 'Google Pay',
			'svg'   => '<svg viewBox="0 0 40 26" xmlns="http://www.w3.org/2000/svg"><text x="7" y="18" font-family="Arial, sans-serif" font-size="13" font-weight="700" fill="#4285F4">G</text><text x="17" y="18" font-family="Arial, sans-serif" font-size="12" fill="#5F6368">Pay</text></svg>',
		),
	);
}

/**
 * Every "Blog Archive" Customizer choice, read once — used by archive.php
 * and template-parts/content.php so both stay in sync on what "the
 * settings" means.
 *
 * @return array
 */
function charity_get_blog_archive_settings() {
	return array(
		'layout'         => charity_sanitize_blog_layout( get_theme_mod( 'charity_blog_layout', 'grid' ) ),
		'columns'        => max( 1, min( 3, (int) get_theme_mod( 'charity_blog_columns', 2 ) ) ),
		'show_image'     => (bool) get_theme_mod( 'charity_blog_show_image', true ),
		'show_date'      => (bool) get_theme_mod( 'charity_blog_show_date', true ),
		'show_author'    => (bool) get_theme_mod( 'charity_blog_show_author', true ),
		'show_category'  => (bool) get_theme_mod( 'charity_blog_show_category', true ),
		'excerpt_length' => max( 5, min( 80, (int) get_theme_mod( 'charity_blog_excerpt_length', 20 ) ) ),
		'read_more_text' => get_theme_mod( 'charity_blog_read_more_text', __( 'Read More', 'charity' ) ),
		'sidebar'        => charity_sanitize_sidebar_position( get_theme_mod( 'charity_blog_sidebar', 'right' ) ),
	);
}

/**
 * Every "Single Post" Customizer choice, read once — used by single.php.
 *
 * @return array
 */
function charity_get_single_post_settings() {
	return array(
		'show_image'      => (bool) get_theme_mod( 'charity_single_show_image', true ),
		'show_date'       => (bool) get_theme_mod( 'charity_single_show_date', true ),
		'show_author'     => (bool) get_theme_mod( 'charity_single_show_author', true ),
		'show_categories' => (bool) get_theme_mod( 'charity_single_show_categories', true ),
		'show_tags'       => (bool) get_theme_mod( 'charity_single_show_tags', true ),
		'show_author_box' => (bool) get_theme_mod( 'charity_single_show_author_box', true ),
		'show_nav'        => (bool) get_theme_mod( 'charity_single_show_nav', true ),
		'show_comments'   => (bool) get_theme_mod( 'charity_single_show_comments', true ),
		'sidebar'         => charity_sanitize_sidebar_position( get_theme_mod( 'charity_single_sidebar', 'right' ) ),
	);
}

/**
 * Return the footer copyright text — custom if set, default otherwise.
 */
function charity_get_footer_text() {
	$custom = get_theme_mod( 'charity_footer_text_content', '' );

	if ( '' !== trim( (string) $custom ) ) {
		return wp_kses_post( $custom );
	}

	return sprintf(
		/* translators: 1: year, 2: site name. */
		esc_html__( '© %1$s %2$s. All rights reserved.', 'charity' ),
		esc_html( gmdate( 'Y' ) ),
		esc_html( get_bloginfo( 'name' ) )
	);
}

/**
 * Load the Customizer live-preview script.
 */
function charity_customize_preview_js() {
	$charity_preview_js = get_template_directory() . '/assets/js/customizer-preview.js';
	wp_enqueue_script(
		'charity-customizer-preview',
		get_template_directory_uri() . '/assets/js/customizer-preview.js',
		array( 'customize-preview', 'jquery' ),
		file_exists( $charity_preview_js ) ? filemtime( $charity_preview_js ) : CHARITY_VERSION,
		true
	);

	// Icon markup for instant icon switching in the preview.
	$charity_icon_svgs = array();
	foreach ( charity_header_cta_icons() as $charity_slug => $charity_icon ) {
		$charity_icon_svgs[ $charity_slug ] = $charity_icon['svg'];
	}

	$charity_ha_icon_svgs = array();
	foreach ( charity_header_account_icons() as $charity_ha_slug => $charity_ha_icon ) {
		$charity_ha_icon_svgs[ $charity_ha_slug ] = $charity_ha_icon['svg'];
	}

	// Font stacks + Google names so family changes apply live in the preview.
	$charity_fonts_data = array();
	foreach ( charity_font_choices() as $charity_fkey => $charity_fdata ) {
		$charity_fonts_data[ $charity_fkey ] = array(
			'stack'  => $charity_fdata['stack'],
			'google' => ! empty( $charity_fdata['google'] ) ? $charity_fdata['google'] : '',
		);
	}

	wp_localize_script(
		'charity-customizer-preview',
		'charityPreviewData',
		array(
			'ctaIcons'     => $charity_icon_svgs,
			'accountIcons' => $charity_ha_icon_svgs,
			'fonts'        => $charity_fonts_data,
			'siteName'     => get_bloginfo( 'name' ),
			'siteTagline'  => get_bloginfo( 'description' ),
		)
	);
}
add_action( 'customize_preview_init', 'charity_customize_preview_js' );

/**
 * Assets for the Customizer controls pane (dimensions control UI).
 */
function charity_customize_controls_assets() {
	$css = get_template_directory() . '/assets/css/customizer-controls.css';
	$js  = get_template_directory() . '/assets/js/customizer-controls.js';
	wp_enqueue_style(
		'charity-customizer-controls',
		get_template_directory_uri() . '/assets/css/customizer-controls.css',
		array( 'dashicons' ),
		file_exists( $css ) ? filemtime( $css ) : CHARITY_VERSION
	);
	wp_enqueue_script(
		'charity-customizer-controls',
		get_template_directory_uri() . '/assets/js/customizer-controls.js',
		array( 'jquery', 'customize-controls' ),
		file_exists( $js ) ? filemtime( $js ) : CHARITY_VERSION,
		true
	);
}
add_action( 'customize_controls_enqueue_scripts', 'charity_customize_controls_assets' );
