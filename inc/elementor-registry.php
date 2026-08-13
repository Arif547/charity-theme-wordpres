<?php
/**
 * Elementor Integration — widget registry/loader, category registration,
 * and shared widget-asset registration (Elementor Free version compatible).
 *
 * @package Charity
 */

if (!defined('ABSPATH'))
	exit;

/* ════════════════════════════════════════════════════════
   1. Widget control-options cache
   Several widgets query terms/posts/menus inside register_controls()
   to populate dropdown options — that method runs for EVERY registered
   widget on EVERY "Edit with Elementor" load, regardless of whether the
   widget is even used on the page, so those queries were firing 8-10x
   per editor open. Short-TTL transient cache keeps repeated editor
   opens fast without letting dropdown options go stale for long.
════════════════════════════════════════════════════════ */
function charity_widget_options_cache($key, $callback, $ttl = 300)
{
	$cache_key = 'charity_wc_' . $key;
	$cached = get_transient($cache_key);
	if (false !== $cached) {
		return $cached;
	}
	$value = call_user_func($callback);
	set_transient($cache_key, $value, $ttl);
	return $value;
}

/**
 * Clear the widget-options cache when the data it's built from changes,
 * so editors never see stale dropdowns for longer than a manual save.
 */
function charity_widget_options_cache_flush()
{
	global $wpdb;
	$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_charity_wc_%' OR option_name LIKE '_transient_timeout_charity_wc_%'");
}
add_action('created_term', 'charity_widget_options_cache_flush');
add_action('edited_term', 'charity_widget_options_cache_flush');
add_action('delete_term', 'charity_widget_options_cache_flush');
add_action('wp_update_nav_menu', 'charity_widget_options_cache_flush');


/**
 * Grid pagination prev/next button templates.
 *
 * The numbered pagination is built client-side (slider.js initGrid),
 * so the widget's picked icons / "Previous"/"Next" labels are passed to it as
 * hidden template spans inside the <nav> — the JS lifts their innerHTML into
 * the buttons it creates. Falls back to the built-in chevrons when no icon
 * is picked. Shared by any widget using the numbered grid pagination.
 *
 * @param array $s Widget settings (pag_prev_icon / pag_next_icon / pag_prev_text / pag_next_text).
 * @return string Template spans HTML, escaped and safe to echo inside the nav.
 */
function charity_grid_pagination_templates( $s )
{
	$default_prev = '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M15 18l-6-6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	$default_next = '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

	$icon_html = static function ( $icon, $default ) {
		if ( ! empty( $icon['value'] ) && class_exists( '\Elementor\Icons_Manager' ) ) {
			ob_start();
			\Elementor\Icons_Manager::render_icon( $icon, [ 'aria-hidden' => 'true' ] );
			$html = ob_get_clean();
			if ( '' !== trim( $html ) ) {
				return $html;
			}
		}
		return $default;
	};

	$prev_icon = $icon_html( $s['pag_prev_icon'] ?? [], $default_prev );
	$next_icon = $icon_html( $s['pag_next_icon'] ?? [], $default_next );
	$prev_text = trim( (string) ( $s['pag_prev_text'] ?? '' ) );
	$next_text = trim( (string) ( $s['pag_next_text'] ?? '' ) );

	$prev = $prev_icon . ( '' !== $prev_text ? '<span class="charity-grid-pagination__label">' . esc_html( $prev_text ) . '</span>' : '' );
	$next = ( '' !== $next_text ? '<span class="charity-grid-pagination__label">' . esc_html( $next_text ) . '</span>' : '' ) . $next_icon;

	return '<span class="charity-pg-tpl charity-pg-tpl--prev" hidden>' . $prev . '</span>'
		. '<span class="charity-pg-tpl charity-pg-tpl--next" hidden>' . $next . '</span>';
}


/* ════════════════════════════════════════════════════════
   4. Widget Registry — single source of truth for every custom
   widget file/class pair. Used both by the registration callback
   below AND by the Widget Manager admin page (inc/widget-manager-admin.php)
   so the management UI never drifts out of sync with what's actually
   registered.
════════════════════════════════════════════════════════ */
function charity_widget_registry()
{
	return [
		'widget-product.php' => 'Charity_Widget_Product',
		'widget-product-grid.php' => 'Charity_Widget_Product_Grid',
		'widget-cart.php' => 'Charity_Widget_Cart',
		'widget-checkout.php' => 'Charity_Widget_Checkout',
		'widget-order-received.php' => 'Charity_Widget_Order_Received',
		'widget-account-sidebar.php' => 'Charity_Widget_Account_Sidebar',
		'widget-account-content.php' => 'Charity_Widget_Account_Content',
		'widget-account-auth.php' => 'Charity_Widget_Account_Auth',
		'widget-header-account.php' => 'Charity_Widget_Header_Account',
		'widget-rotating-text.php' => 'Charity_Widget_Rotating_Text',
		'widget-accordion.php' => 'Charity_Widget_Accordion',
		'widget-testimonials.php' => 'Charity_Widget_Testimonials',
		'widget-blog.php' => 'Charity_Widget_Blog',
		'widget-nav-menu.php' => 'Charity_Widget_Nav_Menu',
		'widget-inline-icon-text.php' => 'Charity_Widget_Inline_Icon_Text',
		'widget-timeline.php' => 'Charity_Widget_Timeline',
		'widget-team.php' => 'Charity_Widget_Team',
		'widget-badge.php' => 'Charity_Widget_Badge',
		'widget-contact-form.php' => 'Charity_Widget_Contact_Form',
		'widget-post-comments.php' => 'Charity_Widget_Post_Comments',
		'widget-post-content.php' => 'Charity_Widget_Post_Content',
		'widget-post-featured-image.php' => 'Charity_Widget_Post_Featured_Image',
		'widget-post-terms.php' => 'Charity_Widget_Post_Terms',
		'widget-term-list.php' => 'Charity_Widget_Term_List',
		'widget-archive-title.php' => 'Charity_Widget_Archive_Title',
		'widget-dual-heading.php' => 'Charity_Widget_Dual_Heading',
		'widget-marquee.php' => 'Charity_Widget_Marquee',
		'widget-content-slider.php' => 'Charity_Widget_Content_Slider',
		'widget-search-results.php' => 'Charity_Widget_Search_Results',
		'charity-button.php' => 'Charity_Button',
		'widget-donate-button.php' => 'Charity_Widget_Donate_Button',
		'widget-impact-counter.php' => 'Charity_Widget_Impact_Counter',
		'widget-donation-progress.php' => 'Charity_Widget_Donation_Progress',
		'widget-donation-amount.php' => 'Charity_Widget_Donation_Amount',
		'widget-campaign-card.php' => 'Charity_Widget_Campaign_Card',
		'widget-campaign-grid.php' => 'Charity_Widget_Campaign_Grid',
		'widget-event-card.php' => 'Charity_Widget_Event_Card',
		'widget-events-list.php' => 'Charity_Widget_Events_List',
		'widget-event-calendar.php' => 'Charity_Widget_Event_Calendar',
		'widget-urgent-help.php' => 'Charity_Widget_Urgent_Help',
		'widget-volunteer-form.php' => 'Charity_Widget_Volunteer_Form',
	];
}

/* ════════════════════════════════════════════════════════
   5. Widget Registration (loads inside hook so classes exist)
════════════════════════════════════════════════════════ */
function charity_register_widgets_cb($wm)
{
	$dir = get_template_directory() . '/inc/elementor-widgets/';
	$files = charity_widget_registry();
	$disabled = function_exists('charity_get_disabled_widgets') ? charity_get_disabled_widgets() : [];
	foreach ($files as $file => $class) {
		if (in_array($file, $disabled, true)) {
			continue;
		}
		if (file_exists($dir . $file))
			require_once $dir . $file;
		if (class_exists($class)) {
			method_exists($wm, 'register')
				? $wm->register(new $class())
				: $wm->register_widget_type(new $class());
		}
	}
}

/**
 * Every Charity widget category, in the order they should appear in the
 * widget panel. Split by purpose (rather than one giant bucket) so buyers
 * can actually find things: generic content/layout widgets usable on any
 * page, account-dashboard widgets, and the shop-flow widgets (product,
 * cart, checkout).
 */
function charity_elementor_category_slugs()
{
	return ['charity-fundraising', 'charity-events', 'charity-content', 'charity-account', 'charity-checkout'];
}

function charity_elementor_category_cb($mgr)
{
	$mgr->add_category('charity-fundraising', [
		'title' => __('Charity — Fundraising', 'charity'),
		'icon' => 'fa fa-hand-holding-heart',
	]);
	$mgr->add_category('charity-events', [
		'title' => __('Charity — Events', 'charity'),
		'icon' => 'fa fa-calendar-alt',
	]);
	$mgr->add_category('charity-content', [
		'title' => __('Charity — Content', 'charity'),
		'icon' => 'fa fa-th-large',
	]);
	$mgr->add_category('charity-account', [
		'title' => __('Charity — Account', 'charity'),
		'icon' => 'fa fa-user',
	]);
	$mgr->add_category('charity-checkout', [
		'title' => __('Charity — Shop', 'charity'),
		'icon' => 'fa fa-shopping-cart',
	]);
}

/**
 * Move all 4 Charity categories (in the order from charity_elementor_category_slugs())
 * right after "Basic" in the widget panel. Elementor has no public reorder
 * API — new categories are always appended at the end — so the category
 * list is reordered via reflection. Runs late (999) so every plugin/theme
 * category is already registered.
 */
function charity_elementor_category_reorder($mgr)
{
	try {
		$reflection = new \ReflectionProperty(get_class($mgr), 'categories');
		$reflection->setAccessible(true);
		$categories = $reflection->getValue($mgr);

		if (!is_array($categories)) {
			return;
		}

		$slugs = charity_elementor_category_slugs();
		$charity = [];
		foreach ($slugs as $slug) {
			if (isset($categories[$slug])) {
				$charity[$slug] = $categories[$slug];
				unset($categories[$slug]);
			}
		}
		if (empty($charity)) {
			return;
		}

		$reordered = [];
		$inserted = false;
		foreach ($categories as $key => $category) {
			$reordered[$key] = $category;
			if ('basic' === $key) {
				$reordered += $charity;
				$inserted = true;
			}
		}

		// Fallback: if no "basic" category exists, put Charity first
		if (!$inserted) {
			$reordered = $charity + $reordered;
		}

		$reflection->setValue($mgr, $reordered);
	} catch (\Throwable $e) {
		// Reflection failed (future Elementor internals change) — categories
		// simply stay at their default position, nothing breaks.
	}
}

// Direct hook registration — elementor/loaded already fired before theme loads.
// elementor/widgets/register and categories_registered fire on init, so this works correctly.
add_action('elementor/elements/categories_registered', 'charity_elementor_category_cb');
add_action('elementor/elements/categories_registered', 'charity_elementor_category_reorder', 999);
add_action('elementor/widgets/register', 'charity_register_widgets_cb');


/* ════════════════════════════════════════════════════════
   4a-1b. Shared title-length-limit helper
   Used by any widget's "Title Length Limit" control (Blog
   widget, ...) — By Characters / By Words truncation happens
   here in PHP. "By Lines" is intentionally NOT handled here:
   it's pure CSS (-webkit-line-clamp), since only the browser
   knows the rendered width/wrap — callers print the FULL
   title for that mode and let line-clamp do the visual
   cutting.
════════════════════════════════════════════════════════ */
/**
 * @return array{text:string, truncated:bool}
 */
function charity_widget_truncate_title( $title, $limit_type, $limit_count ) {
	$display   = $title;
	$truncated = false;

	if ( 'characters' === $limit_type && function_exists( 'mb_strlen' ) ) {
		$count = max( 1, intval( $limit_count ?: 30 ) );
		if ( mb_strlen( $title ) > $count ) {
			$display   = mb_substr( $title, 0, $count ) . '…';
			$truncated = true;
		}
	} elseif ( 'words' === $limit_type ) {
		$count = max( 1, intval( $limit_count ?: 10 ) );
		$words = preg_split( '/\s+/', trim( $title ) );
		if ( count( $words ) > $count ) {
			$display   = implode( ' ', array_slice( $words, 0, $count ) ) . '…';
			$truncated = true;
		}
	}

	return array( 'text' => $display, 'truncated' => $truncated );
}

/**
 * The Content-tab controls for a widget's "Title Length Limit" feature —
 * shared across any widget that needs it (currently the Blog widget) so
 * it's defined once here rather than per-widget. Callers add this right
 * after their existing title-related content controls.
 */
function charity_register_title_limit_controls( $widget ) {
	$widget->add_control( 'title_limit_type', array(
		'label'       => __( 'Title Length Limit', 'charity' ),
		'type'        => \Elementor\Controls_Manager::SELECT,
		'options'     => array(
			'none'       => __( 'No Limit', 'charity' ),
			'characters' => __( 'By Characters', 'charity' ),
			'words'      => __( 'By Words', 'charity' ),
			'lines'      => __( 'By Lines', 'charity' ),
		),
		'default'     => 'none',
		'separator'   => 'before',
		'description' => __( 'When a title is cut off, hovering it shows the full title in a tooltip.', 'charity' ),
	) );

	$widget->add_control( 'title_limit_count', array(
		'label'     => __( 'Max Length', 'charity' ),
		'type'      => \Elementor\Controls_Manager::NUMBER,
		'min'       => 1,
		'max'       => 200,
		'default'   => 30,
		'condition' => array( 'title_limit_type' => array( 'characters', 'words' ) ),
	) );

	$widget->add_responsive_control( 'title_limit_lines', array(
		'label'     => __( 'Max Lines', 'charity' ),
		'type'      => \Elementor\Controls_Manager::NUMBER,
		'min'       => 1,
		'max'       => 10,
		'default'   => 2,
		'selectors' => array( '{{WRAPPER}} .charity-title-line-clamp' => '-webkit-line-clamp: {{VALUE}};' ),
		'condition' => array( 'title_limit_type' => 'lines' ),
	) );
}

/**
 * The matching Style-tab controls (tooltip appearance) — same reuse reason
 * as charity_register_title_limit_controls(). Callers add this right after
 * their existing title Style controls, passing the exact selector their
 * title element uses (so the tooltip picks up that widget's own title
 * class rather than a generic one).
 */
function charity_register_title_limit_style_controls( $widget, $title_selector ) {
	$widget->add_control( 'title_tooltip_heading', array(
		'label'     => __( 'Title Tooltip', 'charity' ),
		'type'      => \Elementor\Controls_Manager::HEADING,
		'separator' => 'before',
		'condition' => array( 'title_limit_type!' => 'none' ),
	) );

	$widget->add_control( 'title_tooltip_bg', array(
		'label'     => __( 'Background', 'charity' ),
		'type'      => \Elementor\Controls_Manager::COLOR,
		'default'   => '#111827',
		'selectors' => array( $title_selector . ':hover::after' => 'background: {{VALUE}};' ),
		'condition' => array( 'title_limit_type!' => 'none' ),
	) );

	$widget->add_control( 'title_tooltip_color', array(
		'label'     => __( 'Text Color', 'charity' ),
		'type'      => \Elementor\Controls_Manager::COLOR,
		'default'   => '#ffffff',
		'selectors' => array( $title_selector . ':hover::after' => 'color: {{VALUE}};' ),
		'condition' => array( 'title_limit_type!' => 'none' ),
	) );

	$widget->add_responsive_control( 'title_tooltip_font_size', array(
		'label'     => __( 'Font Size', 'charity' ),
		'type'      => \Elementor\Controls_Manager::SLIDER,
		'range'     => array( 'px' => array( 'min' => 9, 'max' => 20 ) ),
		'default'   => array( 'size' => 12 ),
		'selectors' => array( $title_selector . ':hover::after' => 'font-size: {{SIZE}}{{UNIT}};' ),
		'condition' => array( 'title_limit_type!' => 'none' ),
	) );
}

/**
 * Resolve a widget's title_limit_* settings into everything render() needs:
 * the CSS class(es) to add to the title element, the data-tooltip attribute
 * HTML (empty string when not needed), and the text to actually print.
 * "Lines" mode always gets the clamp class + tooltip (PHP can't know
 * whether it will actually overflow — see the docblock above); Characters/
 * Words only get them when charity_widget_truncate_title() actually cut
 * something.
 *
 * @return array{class:string, attr:string, text:string}
 */
function charity_resolve_title_limit( $full_title, $limit_type, $limit_count ) {
	if ( 'lines' === $limit_type ) {
		return array(
			'class' => ' charity-title-line-clamp charity-title-clamp',
			'attr'  => ' data-tooltip="' . esc_attr( $full_title ) . '"',
			'text'  => $full_title,
		);
	}

	if ( in_array( $limit_type, array( 'characters', 'words' ), true ) ) {
		$result = charity_widget_truncate_title( $full_title, $limit_type, $limit_count );
		if ( $result['truncated'] ) {
			return array(
				'class' => ' charity-title-clamp',
				'attr'  => ' data-tooltip="' . esc_attr( $full_title ) . '"',
				'text'  => $result['text'],
			);
		}
		return array( 'class' => '', 'attr' => '', 'text' => $result['text'] );
	}

	return array( 'class' => '', 'attr' => '', 'text' => $full_title );
}


/* ════════════════════════════════════════════════════════
   4a-2. Slider breakpoints helper
   Builds a min-width breakpoint list for Swiper from ALL of
   Elementor's active breakpoints (including custom ones like
   Laptop / Mobile Extra / Widescreen), resolving the
   desktop-first inheritance the same way Elementor does.
════════════════════════════════════════════════════════ */
function charity_slider_breakpoints_config( $s, $spv_key, $gap_key, $default_spv, $default_gap, $group_key = '' )
{
	$desktop_spv = max( 1, intval( ( $s[ $spv_key ] ?? $default_spv ) ?: $default_spv ) );
	$desktop_gap = ( isset( $s[ $gap_key ]['size'] ) && '' !== $s[ $gap_key ]['size'] && null !== $s[ $gap_key ]['size'] )
		? intval( $s[ $gap_key ]['size'] )
		: intval( $default_gap );
	$desktop_grp = $group_key ? intval( ( $s[ $group_key ] ?? 0 ) ?: 0 ) : 0;

	// Collect active breakpoints: name => max-width (plus optional min-width widescreen)
	$max_bps = array();
	$ws      = null;
	if ( class_exists( '\Elementor\Plugin' )
		&& isset( \Elementor\Plugin::$instance->breakpoints )
		&& \Elementor\Plugin::$instance->breakpoints ) {
		foreach ( \Elementor\Plugin::$instance->breakpoints->get_active_breakpoints() as $name => $bp ) {
			if ( 'min' === $bp->get_direction() ) {
				$ws = array( 'name' => $name, 'min' => intval( $bp->get_value() ) );
			} else {
				$max_bps[ $name ] = intval( $bp->get_value() );
			}
		}
	}
	if ( empty( $max_bps ) ) {
		$max_bps = array( 'mobile' => 767, 'tablet' => 1024 );
	}
	asort( $max_bps );

	// Desktop-first inheritance: walk largest → smallest, carrying values down
	$resolved = array();
	$carry    = array( 'spv' => $desktop_spv, 'gap' => $desktop_gap, 'grp' => $desktop_grp );
	foreach ( array_reverse( array_keys( $max_bps ) ) as $name ) {
		$v = $s[ $spv_key . '_' . $name ] ?? null;
		if ( '' !== $v && null !== $v && intval( $v ) > 0 ) {
			$carry['spv'] = intval( $v );
		}
		$g = $s[ $gap_key . '_' . $name ]['size'] ?? null;
		if ( '' !== $g && null !== $g ) {
			$carry['gap'] = intval( $g );
		}
		if ( $group_key ) {
			$gr = $s[ $group_key . '_' . $name ] ?? null;
			if ( '' !== $gr && null !== $gr && intval( $gr ) > 0 ) {
				$carry['grp'] = intval( $gr );
			}
		}
		$resolved[ $name ] = $carry;
	}

	// Convert to ascending min-width bands for Swiper
	$out      = array();
	$prev_max = -1;
	foreach ( array_keys( $max_bps ) as $name ) {
		$out[] = array(
			'min' => $prev_max + 1,
			'spv' => $resolved[ $name ]['spv'],
			'gap' => $resolved[ $name ]['gap'],
			'grp' => $resolved[ $name ]['grp'],
		);
		$prev_max = $max_bps[ $name ];
	}
	// Desktop band starts right above the largest max-width breakpoint
	$out[] = array( 'min' => $prev_max + 1, 'spv' => $desktop_spv, 'gap' => $desktop_gap, 'grp' => $desktop_grp );

	// Widescreen (min-width based) — only when the user actually set something for it
	if ( $ws ) {
		$wv  = $s[ $spv_key . '_' . $ws['name'] ] ?? null;
		$wg  = $s[ $gap_key . '_' . $ws['name'] ]['size'] ?? null;
		$wgr = $group_key ? ( $s[ $group_key . '_' . $ws['name'] ] ?? null ) : null;
		$has = ( '' !== $wv && null !== $wv ) || ( '' !== $wg && null !== $wg ) || ( '' !== $wgr && null !== $wgr );
		if ( $has ) {
			$out[] = array(
				'min' => $ws['min'],
				'spv' => ( '' !== $wv && null !== $wv && intval( $wv ) > 0 ) ? intval( $wv ) : $desktop_spv,
				'gap' => ( '' !== $wg && null !== $wg ) ? intval( $wg ) : $desktop_gap,
				'grp' => ( '' !== $wgr && null !== $wgr ) ? intval( $wgr ) : $desktop_grp,
			);
		}
	}

	return $out;
}


/**
 * Resolve one responsive NUMBER control into ascending min-width bands
 * across ALL active Elementor breakpoints (desktop-first inheritance).
 * Returns [ [ 'min' => 0, 'val' => n ], ... ].
 */
function charity_responsive_number_bands( $s, $key, $default )
{
	$desktop = max( 1, intval( ( $s[ $key ] ?? $default ) ?: $default ) );

	$max_bps = array();
	$ws      = null;
	if ( class_exists( '\Elementor\Plugin' )
		&& isset( \Elementor\Plugin::$instance->breakpoints )
		&& \Elementor\Plugin::$instance->breakpoints ) {
		foreach ( \Elementor\Plugin::$instance->breakpoints->get_active_breakpoints() as $name => $bp ) {
			if ( 'min' === $bp->get_direction() ) {
				$ws = array( 'name' => $name, 'min' => intval( $bp->get_value() ) );
			} else {
				$max_bps[ $name ] = intval( $bp->get_value() );
			}
		}
	}
	if ( empty( $max_bps ) ) {
		$max_bps = array( 'mobile' => 767, 'tablet' => 1024 );
	}
	asort( $max_bps );

	$resolved = array();
	$carry    = $desktop;
	foreach ( array_reverse( array_keys( $max_bps ) ) as $name ) {
		$v = $s[ $key . '_' . $name ] ?? null;
		if ( '' !== $v && null !== $v && intval( $v ) > 0 ) {
			$carry = intval( $v );
		}
		$resolved[ $name ] = $carry;
	}

	$out      = array();
	$prev_max = -1;
	foreach ( array_keys( $max_bps ) as $name ) {
		$out[]    = array( 'min' => $prev_max + 1, 'val' => $resolved[ $name ] );
		$prev_max = $max_bps[ $name ];
	}
	$out[] = array( 'min' => $prev_max + 1, 'val' => $desktop );

	if ( $ws ) {
		$wv = $s[ $key . '_' . $ws['name'] ] ?? null;
		if ( '' !== $wv && null !== $wv && intval( $wv ) > 0 ) {
			$out[] = array( 'min' => $ws['min'], 'val' => intval( $wv ) );
		}
	}

	return $out;
}


/* ════════════════════════════════════════════════════════
   4b. Widget assets (registered only — Elementor enqueues
	   them on pages where the widget is actually used via
	   get_style_depends() / get_script_depends())
════════════════════════════════════════════════════════ */
function charity_register_widget_assets()
{
	// Swiper (slider engine) — vendored locally, not loaded from a CDN
	$swiper_css = get_template_directory() . '/assets/js/vendor/swiper/swiper-bundle.min.css';
	$swiper_js  = get_template_directory() . '/assets/js/vendor/swiper/swiper-bundle.min.js';
	wp_register_style(
		'charity-swiper',
		CHARITY_ASSETS_URI . '/js/vendor/swiper/swiper-bundle.min.css',
		[],
		file_exists($swiper_css) ? filemtime($swiper_css) : CHARITY_VERSION
	);
	wp_register_script(
		'charity-swiper',
		CHARITY_ASSETS_URI . '/js/vendor/swiper/swiper-bundle.min.js',
		[],
		file_exists($swiper_js) ? filemtime($swiper_js) : CHARITY_VERSION,
		true
	);

	// Location slider styles + init
	$css = get_template_directory() . '/assets/css/slider.css';
	$js = get_template_directory() . '/assets/js/slider.js';

	wp_register_style(
		'charity-slider',
		CHARITY_ASSETS_URI . '/css/slider.css',
		['charity-swiper'],
		file_exists($css) ? filemtime($css) : CHARITY_VERSION
	);
	wp_register_script(
		'charity-slider',
		CHARITY_ASSETS_URI . '/js/slider.js',
		// jquery: the Elementor-readiness event is jQuery-triggered, so the
		// slider JS must be able to bind through jQuery (see the
		// registerElementorHooks comment in slider.js).
		['charity-swiper', 'jquery'],
		file_exists($js) ? filemtime($js) : CHARITY_VERSION,
		true
	);

	// Grid pagination card styles (slider chrome + init JS are shared with the base slider)
	$grid_pagination_css = get_template_directory() . '/assets/css/grid-pagination.css';
	wp_register_style(
		'charity-grid-pagination',
		CHARITY_ASSETS_URI . '/css/grid-pagination.css',
		['charity-slider'],
		file_exists($grid_pagination_css) ? filemtime($grid_pagination_css) : CHARITY_VERSION
	);

	$rot_css = get_template_directory() . '/assets/css/rotating-text.css';
	wp_register_style(
		'charity-rotating-text',
		CHARITY_ASSETS_URI . '/css/rotating-text.css',
		[],
		file_exists($rot_css) ? filemtime($rot_css) : CHARITY_VERSION
	);

	// Accordion (custom icons)
	$acc_css = get_template_directory() . '/assets/css/accordion.css';
	$acc_js  = get_template_directory() . '/assets/js/accordion.js';
	wp_register_style(
		'charity-accordion',
		CHARITY_ASSETS_URI . '/css/accordion.css',
		[],
		file_exists($acc_css) ? filemtime($acc_css) : CHARITY_VERSION
	);
	wp_register_script(
		'charity-accordion',
		CHARITY_ASSETS_URI . '/js/accordion.js',
		[],
		file_exists($acc_js) ? filemtime($acc_js) : CHARITY_VERSION,
		true
	);

	// Testimonials slider (shares slider chrome + init JS with location slider)
	$tsm_css = get_template_directory() . '/assets/css/testimonials.css';
	wp_register_style(
		'charity-testimonials',
		CHARITY_ASSETS_URI . '/css/testimonials.css',
		['charity-slider'],
		file_exists($tsm_css) ? filemtime($tsm_css) : CHARITY_VERSION
	);

	// Blog posts grid/slider
	$blog_css = get_template_directory() . '/assets/css/blog.css';
	wp_register_style(
		'charity-blog',
		CHARITY_ASSETS_URI . '/css/blog.css',
		['charity-slider'],
		file_exists($blog_css) ? filemtime($blog_css) : CHARITY_VERSION
	);

	// Archive Grid / Post Archive Loop / Search Results Loop — shared
	// card system for the Archive, Blog Archive, and Search Results
	// Theme Builder templates.
	$archive_css = get_template_directory() . '/assets/css/archive-widgets.css';
	wp_register_style(
		'charity-archive-widgets',
		CHARITY_ASSETS_URI . '/css/archive-widgets.css',
		[],
		file_exists($archive_css) ? filemtime($archive_css) : CHARITY_VERSION
	);

	// Archive Title (generic — any taxonomy term, Blog Category, Tag, Author, Date, ...)
	$archtitle_css = get_template_directory() . '/assets/css/archive-title.css';
	wp_register_style(
		'charity-archive-title',
		CHARITY_ASSETS_URI . '/css/archive-title.css',
		[],
		file_exists($archtitle_css) ? filemtime($archtitle_css) : CHARITY_VERSION
	);

	$dualheading_css = get_template_directory() . '/assets/css/dual-heading.css';
	wp_register_style(
		'charity-dual-heading',
		CHARITY_ASSETS_URI . '/css/dual-heading.css',
		[],
		file_exists($dualheading_css) ? filemtime($dualheading_css) : CHARITY_VERSION
	);

	$marquee_css = get_template_directory() . '/assets/css/marquee.css';
	wp_register_style(
		'charity-marquee',
		CHARITY_ASSETS_URI . '/css/marquee.css',
		[],
		file_exists($marquee_css) ? filemtime($marquee_css) : CHARITY_VERSION
	);

	// Content Slider (reuses charity-slider's Swiper chrome)
	$contentslider_css = get_template_directory() . '/assets/css/content-slider.css';
	wp_register_style(
		'charity-content-slider',
		CHARITY_ASSETS_URI . '/css/content-slider.css',
		[],
		file_exists($contentslider_css) ? filemtime($contentslider_css) : CHARITY_VERSION
	);

	// Nav Menu (dropdowns + hamburger collapse)
	$nav_css = get_template_directory() . '/assets/css/nav-menu.css';
	$nav_js  = get_template_directory() . '/assets/js/nav-menu.js';
	wp_register_style(
		'charity-nav-menu',
		CHARITY_ASSETS_URI . '/css/nav-menu.css',
		[],
		file_exists($nav_css) ? filemtime($nav_css) : CHARITY_VERSION
	);
	wp_register_script(
		'charity-nav-menu',
		CHARITY_ASSETS_URI . '/js/nav-menu.js',
		[],
		file_exists($nav_js) ? filemtime($nav_js) : CHARITY_VERSION,
		true
	);

	$iit_css = get_template_directory() . '/assets/css/inline-icon-text.css';
	wp_register_style(
		'charity-inline-icon-text',
		CHARITY_ASSETS_URI . '/css/inline-icon-text.css',
		[],
		file_exists($iit_css) ? filemtime($iit_css) : CHARITY_VERSION
	);

	// Iconify web component — same icon system the admin already uses,
	// needed on the frontend so per-amenity custom icons can render.
	// Vendored locally, not loaded from a CDN.
	$iconify_js = get_template_directory() . '/assets/js/vendor/iconify-icon.min.js';
	wp_register_script(
		'iconify-icon',
		CHARITY_ASSETS_URI . '/js/vendor/iconify-icon.min.js',
		[],
		file_exists($iconify_js) ? filemtime($iconify_js) : CHARITY_VERSION,
		true
	);

	// QR code generator (vendored locally, not loaded from a CDN) — used
	// only to render the 2FA setup QR code client-side from the otpauth://
	// URI, entirely in the visitor's browser. The TOTP secret never leaves
	// the page, let alone gets sent to a third party, which rules out any
	// of the "QR via external image API" approaches some tutorials use.
	$qrcode_js = get_template_directory() . '/assets/js/vendor/qrcode.js';
	wp_register_script(
		'charity-qrcode',
		CHARITY_ASSETS_URI . '/js/vendor/qrcode.js',
		[],
		file_exists($qrcode_js) ? filemtime($qrcode_js) : CHARITY_VERSION,
		true
	);

	$tl_css = get_template_directory() . '/assets/css/timeline.css';
	$tl_js  = get_template_directory() . '/assets/js/timeline.js';
	wp_register_style(
		'charity-timeline',
		CHARITY_ASSETS_URI . '/css/timeline.css',
		[],
		file_exists($tl_css) ? filemtime($tl_css) : CHARITY_VERSION
	);
	wp_register_script(
		'charity-timeline',
		CHARITY_ASSETS_URI . '/js/timeline.js',
		[],
		file_exists($tl_js) ? filemtime($tl_js) : CHARITY_VERSION,
		true
	);

	$team_css = get_template_directory() . '/assets/css/team.css';
	wp_register_style(
		'charity-team',
		CHARITY_ASSETS_URI . '/css/team.css',
		[],
		file_exists($team_css) ? filemtime($team_css) : CHARITY_VERSION
	);

	$badge_css = get_template_directory() . '/assets/css/badge.css';
	wp_register_style(
		'charity-badge',
		CHARITY_ASSETS_URI . '/css/badge.css',
		[],
		file_exists($badge_css) ? filemtime($badge_css) : CHARITY_VERSION
	);

	$contact_css = get_template_directory() . '/assets/css/contact-form.css';
	$contact_js  = get_template_directory() . '/assets/js/contact-form.js';
	wp_register_style(
		'charity-contact-form',
		CHARITY_ASSETS_URI . '/css/contact-form.css',
		[],
		file_exists($contact_css) ? filemtime($contact_css) : CHARITY_VERSION
	);
	wp_register_script(
		'charity-contact-form',
		CHARITY_ASSETS_URI . '/js/contact-form.js',
		[],
		file_exists($contact_js) ? filemtime($contact_js) : CHARITY_VERSION,
		true
	);
	wp_localize_script('charity-contact-form', 'charityContactData', [
		'ajaxUrl' => admin_url('admin-ajax.php'),
	]);

	// Single Product — no localize/AJAX pair: every interactive behavior
	// (gallery zoom, variation switching, AJAX add-to-cart) is WooCommerce's
	// own wc-single-product / wc-add-to-cart-variation scripts, already
	// auto-enqueued by WooCommerce itself whenever is_product() is true.
	$product_css = get_template_directory() . '/assets/css/product.css';
	wp_register_style(
		'charity-product',
		CHARITY_ASSETS_URI . '/css/product.css',
		[],
		file_exists($product_css) ? filemtime($product_css) : CHARITY_VERSION
	);

	// Product Grid — same reasoning: add-to-cart button behavior on loop
	// cards, the ordering dropdown, and pagination links are all native
	// WooCommerce; no theme JS needed.
	$product_grid_css = get_template_directory() . '/assets/css/product-grid.css';
	wp_register_style(
		'charity-product-grid',
		CHARITY_ASSETS_URI . '/css/product-grid.css',
		[],
		file_exists($product_grid_css) ? filemtime($product_grid_css) : CHARITY_VERSION
	);

	// Cart — no localize/AJAX pair: the Cart widget's JS only ever submits
	// WooCommerce's own native cart form (see assets/js/cart.js), so there
	// is no theme endpoint or nonce for it to carry.
	$cart_css = get_template_directory() . '/assets/css/cart.css';
	$cart_js  = get_template_directory() . '/assets/js/cart.js';
	wp_register_style(
		'charity-cart',
		CHARITY_ASSETS_URI . '/css/cart.css',
		[],
		file_exists($cart_css) ? filemtime($cart_css) : CHARITY_VERSION
	);
	wp_register_script(
		'charity-cart',
		CHARITY_ASSETS_URI . '/js/cart.js',
		[],
		file_exists($cart_js) ? filemtime($cart_js) : CHARITY_VERSION,
		true
	);

	$checkout_css = get_template_directory() . '/assets/css/checkout.css';
	wp_register_style(
		'charity-checkout',
		CHARITY_ASSETS_URI . '/css/checkout.css',
		[],
		file_exists($checkout_css) ? filemtime($checkout_css) : CHARITY_VERSION
	);

	$checkout_js = get_template_directory() . '/assets/js/checkout-builder.js';
	wp_register_script(
		'charity-checkout',
		CHARITY_ASSETS_URI . '/js/checkout-builder.js',
		['jquery'],
		file_exists($checkout_js) ? filemtime($checkout_js) : CHARITY_VERSION,
		true
	);
	wp_localize_script('charity-checkout', 'charityCheckoutData', [
		'ajaxUrl'        => admin_url('admin-ajax.php'),
		'nonce'          => wp_create_nonce('charity_checkout_coupon'),
		'applyingText'   => __('Applying…', 'charity'),
		'errorText'      => __('Something went wrong — please try again.', 'charity'),
		'enterCodeText'  => __('Enter a coupon code first.', 'charity'),
	]);

	$my_account_css = get_template_directory() . '/assets/css/my-account.css';
	$my_account_js  = get_template_directory() . '/assets/js/my-account.js';
	wp_register_style(
		'charity-my-account',
		CHARITY_ASSETS_URI . '/css/my-account.css',
		[],
		file_exists($my_account_css) ? filemtime($my_account_css) : CHARITY_VERSION
	);
	wp_register_script(
		'charity-my-account',
		CHARITY_ASSETS_URI . '/js/my-account.js',
		['jquery'],
		file_exists($my_account_js) ? filemtime($my_account_js) : CHARITY_VERSION,
		true
	);
	wp_localize_script('charity-my-account', 'charityAccountData', [
		'ajaxUrl'    => admin_url('admin-ajax.php'),
		'nonce'      => wp_create_nonce('charity_account_nonce'),
		'savedText'  => __('Saved.', 'charity'),
		'errorText'  => __('Something went wrong — please try again.', 'charity'),
		'weakText'   => __('Weak', 'charity'),
		'mediumText' => __('Medium', 'charity'),
		'strongText' => __('Strong', 'charity'),
		'cancelReasonRequiredText' => __('Please tell us why you\'re cancelling.', 'charity'),
		'reviewRatingRequiredText' => __('Please select a star rating.', 'charity'),
		'reviewTextRequiredText'   => __('Please write a review.', 'charity'),
	]);

	$header_account_css = get_template_directory() . '/assets/css/header-account.css';
	wp_register_style(
		'charity-header-account',
		CHARITY_ASSETS_URI . '/css/header-account.css',
		[],
		file_exists($header_account_css) ? filemtime($header_account_css) : CHARITY_VERSION
	);

	$comments_css = get_template_directory() . '/assets/css/post-comments.css';
	wp_register_style(
		'charity-post-comments',
		CHARITY_ASSETS_URI . '/css/post-comments.css',
		[],
		file_exists($comments_css) ? filemtime($comments_css) : CHARITY_VERSION
	);

	$post_content_css = get_template_directory() . '/assets/css/post-content.css';
	wp_register_style(
		'charity-post-content',
		CHARITY_ASSETS_URI . '/css/post-content.css',
		[],
		file_exists($post_content_css) ? filemtime($post_content_css) : CHARITY_VERSION
	);

	$post_thumb_css = get_template_directory() . '/assets/css/post-featured-image.css';
	wp_register_style(
		'charity-post-featured-image',
		CHARITY_ASSETS_URI . '/css/post-featured-image.css',
		[],
		file_exists($post_thumb_css) ? filemtime($post_thumb_css) : CHARITY_VERSION
	);

	$post_terms_css = get_template_directory() . '/assets/css/post-terms.css';
	wp_register_style(
		'charity-post-terms',
		CHARITY_ASSETS_URI . '/css/post-terms.css',
		[],
		file_exists($post_terms_css) ? filemtime($post_terms_css) : CHARITY_VERSION
	);

	// Term List (Category / Tag)
	$term_list_css = get_template_directory() . '/assets/css/term-list.css';
	wp_register_style(
		'charity-term-list',
		CHARITY_ASSETS_URI . '/css/term-list.css',
		[],
		file_exists($term_list_css) ? filemtime($term_list_css) : CHARITY_VERSION
	);

	// Fundraising widgets: Donate Button, Impact Counter, Donation Progress
	// Bar, Donation Amount Selector, Campaign Card/Grid.
	$donate_btn_css = get_template_directory() . '/assets/css/donate-button.css';
	wp_register_style(
		'charity-donate-button',
		CHARITY_ASSETS_URI . '/css/donate-button.css',
		[],
		file_exists($donate_btn_css) ? filemtime($donate_btn_css) : CHARITY_VERSION
	);

	$impact_counter_css = get_template_directory() . '/assets/css/impact-counter.css';
	$impact_counter_js = get_template_directory() . '/assets/js/impact-counter.js';
	wp_register_style(
		'charity-impact-counter',
		CHARITY_ASSETS_URI . '/css/impact-counter.css',
		[],
		file_exists($impact_counter_css) ? filemtime($impact_counter_css) : CHARITY_VERSION
	);
	wp_register_script(
		'charity-impact-counter',
		CHARITY_ASSETS_URI . '/js/impact-counter.js',
		[],
		file_exists($impact_counter_js) ? filemtime($impact_counter_js) : CHARITY_VERSION,
		true
	);

	$donation_progress_css = get_template_directory() . '/assets/css/donation-progress.css';
	wp_register_style(
		'charity-donation-progress',
		CHARITY_ASSETS_URI . '/css/donation-progress.css',
		[],
		file_exists($donation_progress_css) ? filemtime($donation_progress_css) : CHARITY_VERSION
	);

	$donation_amount_css = get_template_directory() . '/assets/css/donation-amount.css';
	$donation_amount_js = get_template_directory() . '/assets/js/donation-amount.js';
	wp_register_style(
		'charity-donation-amount',
		CHARITY_ASSETS_URI . '/css/donation-amount.css',
		[],
		file_exists($donation_amount_css) ? filemtime($donation_amount_css) : CHARITY_VERSION
	);
	wp_register_script(
		'charity-donation-amount',
		CHARITY_ASSETS_URI . '/js/donation-amount.js',
		[],
		file_exists($donation_amount_js) ? filemtime($donation_amount_js) : CHARITY_VERSION,
		true
	);

	$campaigns_widget_css = get_template_directory() . '/assets/css/campaigns.css';
	wp_register_style(
		'charity-campaigns',
		CHARITY_ASSETS_URI . '/css/campaigns.css',
		[],
		file_exists($campaigns_widget_css) ? filemtime($campaigns_widget_css) : CHARITY_VERSION
	);

	// Events: Event Card, Events List, Event Calendar.
	$events_widget_css = get_template_directory() . '/assets/css/events.css';
	wp_register_style(
		'charity-events',
		CHARITY_ASSETS_URI . '/css/events.css',
		[],
		file_exists($events_widget_css) ? filemtime($events_widget_css) : CHARITY_VERSION
	);

	$event_cal_css = get_template_directory() . '/assets/css/event-calendar.css';
	$event_cal_js = get_template_directory() . '/assets/js/event-calendar.js';
	wp_register_style(
		'charity-event-calendar',
		CHARITY_ASSETS_URI . '/css/event-calendar.css',
		[],
		file_exists($event_cal_css) ? filemtime($event_cal_css) : CHARITY_VERSION
	);
	wp_register_script(
		'charity-event-calendar',
		CHARITY_ASSETS_URI . '/js/event-calendar.js',
		[],
		file_exists($event_cal_js) ? filemtime($event_cal_js) : CHARITY_VERSION,
		true
	);

	// Donate popup — registered here like every other charity-* asset, but
	// actually enqueued from charity_donation_enqueue_assets() (inc/donations.php)
	// since it's injected site-wide via wp_footer, not tied to one widget's
	// get_script_depends().
	$donate_modal_css = get_template_directory() . '/assets/css/donate-modal.css';
	$donate_modal_js = get_template_directory() . '/assets/js/donate-modal.js';
	wp_register_style(
		'charity-donate-modal',
		CHARITY_ASSETS_URI . '/css/donate-modal.css',
		[],
		file_exists($donate_modal_css) ? filemtime($donate_modal_css) : CHARITY_VERSION
	);
	wp_register_script(
		'charity-donate-modal',
		CHARITY_ASSETS_URI . '/js/donate-modal.js',
		[],
		file_exists($donate_modal_js) ? filemtime($donate_modal_js) : CHARITY_VERSION,
		true
	);

	$urgent_help_css = get_template_directory() . '/assets/css/urgent-help.css';
	wp_register_style(
		'charity-urgent-help',
		CHARITY_ASSETS_URI . '/css/urgent-help.css',
		[],
		file_exists($urgent_help_css) ? filemtime($urgent_help_css) : CHARITY_VERSION
	);

	$volunteer_css = get_template_directory() . '/assets/css/volunteer-form.css';
	$volunteer_js  = get_template_directory() . '/assets/js/volunteer-form.js';
	wp_register_style(
		'charity-volunteer-form',
		CHARITY_ASSETS_URI . '/css/volunteer-form.css',
		[],
		file_exists($volunteer_css) ? filemtime($volunteer_css) : CHARITY_VERSION
	);
	wp_register_script(
		'charity-volunteer-form',
		CHARITY_ASSETS_URI . '/js/volunteer-form.js',
		[],
		file_exists($volunteer_js) ? filemtime($volunteer_js) : CHARITY_VERSION,
		true
	);
	wp_localize_script('charity-volunteer-form', 'charityVolunteerData', [
		'ajaxUrl' => admin_url('admin-ajax.php'),
	]);
}
add_action('wp_enqueue_scripts', 'charity_register_widget_assets', 5);
// The Elementor editor preview iframe also runs wp_enqueue_scripts,
// so the handles are available there too.



/* ════════════════════════════════════════════════════════
   5. Dynamic Tags
════════════════════════════════════════════════════════ */
