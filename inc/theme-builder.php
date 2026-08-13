<?php
/**
 * Charity Theme Builder — Elementor-powered header/footer templates
 * with display conditions (like Elementor Pro's Theme Builder, built in).
 *
 * - CPT `charity_template` (edited with Elementor, hidden from normal menus)
 * - Template type: header | footer (more types planned)
 * - Display conditions: include/exclude rules, specificity + priority
 * - Render engine: charity_tb_locate() consulted by charity_render_header/footer;
 *   falls back to the Customizer-driven default parts when nothing matches.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ==================================================================
 * 1. Post type + Elementor support
 * ================================================================== */

function charity_tb_register_cpt() {
	register_post_type(
		'charity_template',
		array(
			'label'               => __( 'Charity Templates', 'charity' ),
			'public'              => false,
			'publicly_queryable'  => true,  // Elementor needs a front-end preview URL.
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => false, // We provide our own Theme Builder screen.
			'show_in_nav_menus'   => false,
			'show_in_rest'        => true,
			'rewrite'             => false,
			'supports'            => array( 'title', 'editor', 'custom-fields' ),
			'capability_type'     => 'page',
		)
	);
}
add_action( 'init', 'charity_tb_register_cpt' );

/**
 * Let Elementor edit the template CPT.
 */
function charity_tb_elementor_cpt_support( $value ) {
	if ( ! is_array( $value ) ) {
		$value = array( 'page', 'post' );
	}
	if ( ! in_array( 'charity_template', $value, true ) ) {
		$value[] = 'charity_template';
	}
	return $value;
}
add_filter( 'option_elementor_cpt_support', 'charity_tb_elementor_cpt_support' );
add_filter( 'default_option_elementor_cpt_support', 'charity_tb_elementor_cpt_support' );

/**
 * Blank canvas for previewing/editing a template.
 */
function charity_tb_single_template( $template ) {
	if ( is_singular( 'charity_template' ) ) {
		$canvas = get_template_directory() . '/templates/charity-template-canvas.php';
		if ( file_exists( $canvas ) ) {
			return $canvas;
		}
	}
	return $template;
}
add_filter( 'single_template', 'charity_tb_single_template' );

/* ==================================================================
 * 2. Catalogs — template types + display conditions
 * ================================================================== */

/**
 * Template types shown in the "Add New" modal. Inactive ones appear
 * as "Coming Soon" cards.
 *
 * @return array
 */
function charity_tb_types() {
	return array(
		'header'  => array(
			'label'  => __( 'Header', 'charity' ),
			'label_plural' => __( 'Headers', 'charity' ),
			'desc'   => __( 'Top bar shown across the site', 'charity' ),
			'icon'   => 'dashicons-align-wide',
			'active' => true,
		),
		'footer'  => array(
			'label'  => __( 'Footer', 'charity' ),
			'label_plural' => __( 'Footers', 'charity' ),
			'desc'   => __( 'Bottom area shown across the site', 'charity' ),
			'icon'   => 'dashicons-align-full-width',
			'active' => true,
		),
		'single_post' => array(
			'label'  => __( 'Single Post', 'charity' ),
			'label_plural' => __( 'Single Posts', 'charity' ),
			'desc'   => __( 'Layout for one blog post', 'charity' ),
			'icon'   => 'dashicons-admin-post',
			'active' => true,
		),
		'product' => array(
			'label'  => __( 'Single Product', 'charity' ),
			'label_plural' => __( 'Single Products', 'charity' ),
			'desc'   => __( 'Layout for one WooCommerce product', 'charity' ),
			'icon'   => 'dashicons-tag',
			'active' => class_exists( 'WooCommerce' ),
		),
		'cart' => array(
			'label'  => __( 'Cart', 'charity' ),
			'label_plural' => __( 'Carts', 'charity' ),
			'desc'   => __( 'The WooCommerce cart page', 'charity' ),
			'icon'   => 'dashicons-cart',
			'active' => class_exists( 'WooCommerce' ),
		),
		'checkout' => array(
			'label'  => __( 'Checkout', 'charity' ),
			'label_plural' => __( 'Checkouts', 'charity' ),
			'desc'   => __( 'The WooCommerce checkout page', 'charity' ),
			'icon'   => 'dashicons-cart',
			'active' => class_exists( 'WooCommerce' ),
		),
		'order_received' => array(
			'label'  => __( 'Order Received', 'charity' ),
			'label_plural' => __( 'Order Received', 'charity' ),
			'desc'   => __( 'The "Thank you" page after checkout', 'charity' ),
			'icon'   => 'dashicons-yes-alt',
			'active' => class_exists( 'WooCommerce' ),
		),
		'my_account' => array(
			'label'  => __( 'My Account', 'charity' ),
			'label_plural' => __( 'My Accounts', 'charity' ),
			'desc'   => __( 'The customer account dashboard', 'charity' ),
			'icon'   => 'dashicons-admin-users',
			'active' => class_exists( 'WooCommerce' ),
		),
		'archive' => array(
			'label'  => __( 'Archive', 'charity' ),
			'label_plural' => __( 'Archives', 'charity' ),
			'desc'   => __( 'Post type & taxonomy archive pages (not the blog)', 'charity' ),
			'icon'   => 'dashicons-grid-view',
			'active' => true,
		),
		'campaign' => array(
			'label'  => __( 'Single Campaign', 'charity' ),
			'label_plural' => __( 'Single Campaigns', 'charity' ),
			'desc'   => __( 'Layout for one fundraising campaign', 'charity' ),
			'icon'   => 'dashicons-heart',
			'active' => post_type_exists( 'charity_campaign' ),
		),
		'campaign_archive' => array(
			'label'  => __( 'Campaign Archive', 'charity' ),
			'label_plural' => __( 'Campaign Archives', 'charity' ),
			'desc'   => __( 'The /campaigns/ listing page', 'charity' ),
			'icon'   => 'dashicons-heart',
			'active' => post_type_exists( 'charity_campaign' ),
		),
		'event' => array(
			'label'  => __( 'Single Event', 'charity' ),
			'label_plural' => __( 'Single Events', 'charity' ),
			'desc'   => __( 'Layout for one event', 'charity' ),
			'icon'   => 'dashicons-calendar-alt',
			'active' => post_type_exists( 'charity_event' ),
		),
		'event_archive' => array(
			'label'  => __( 'Event Archive', 'charity' ),
			'label_plural' => __( 'Event Archives', 'charity' ),
			'desc'   => __( 'The /events/ listing page', 'charity' ),
			'icon'   => 'dashicons-calendar-alt',
			'active' => post_type_exists( 'charity_event' ),
		),
		'blog_archive' => array(
			'label'  => __( 'Blog Archive', 'charity' ),
			'label_plural' => __( 'Blog Archives', 'charity' ),
			'desc'   => __( 'Blog index & category archives', 'charity' ),
			'icon'   => 'dashicons-admin-post',
			'active' => true,
		),
		'search'  => array(
			'label'  => __( 'Search Results', 'charity' ),
			'label_plural' => __( 'Search Results', 'charity' ),
			'desc'   => __( 'Search results layout', 'charity' ),
			'icon'   => 'dashicons-search',
			'active' => true,
		),
		'error'   => array(
			'label'  => __( '404 Page', 'charity' ),
			'label_plural' => __( '404 Pages', 'charity' ),
			'desc'   => __( 'Not-found page layout', 'charity' ),
			'icon'   => 'dashicons-warning',
			'active' => true,
		),
		'custom'  => array(
			'label'  => __( 'Custom', 'charity' ),
			'label_plural' => __( 'Custom', 'charity' ),
			'desc'   => __( 'Any condition — a flexible catch-all', 'charity' ),
			'icon'   => 'dashicons-admin-customizer',
			'active' => true,
		),
	);
}

/**
 * All available display conditions.
 *
 * 'score' = specificity (higher wins), 'terms' = taxonomy for a term picker,
 * 'posts' = post type for a specific-page/post picker.
 *
 * @return array
 */
function charity_tb_conditions() {
	$conditions = array(
		'entire'           => array( 'label' => __( 'Entire Site', 'charity' ), 'score' => 1 ),
		'front'            => array( 'label' => __( 'Front Page', 'charity' ), 'score' => 15 ),
		'blog'             => array( 'label' => __( 'Blog / Posts Page', 'charity' ), 'score' => 15 ),
		'singular_page'    => array( 'label' => __( 'All Pages', 'charity' ), 'score' => 10 ),
		'singular_post'    => array( 'label' => __( 'All Posts (single)', 'charity' ), 'score' => 10 ),
		'archive_post'     => array( 'label' => __( 'Blog Archives (index, category, tag, date, author)', 'charity' ), 'score' => 10 ),
		'campaign_single'  => array( 'label' => __( 'Single Campaign', 'charity' ), 'score' => 10 ),
		'campaign_archive' => array( 'label' => __( 'Campaign Archive', 'charity' ), 'score' => 10 ),
		'event_single'     => array( 'label' => __( 'Single Event', 'charity' ), 'score' => 10 ),
		'event_archive'    => array( 'label' => __( 'Event Archive', 'charity' ), 'score' => 10 ),
		'post_category'    => array( 'label' => __( 'Blog Category…', 'charity' ), 'score' => 20, 'terms' => 'category' ),
		// Higher score than a taxonomy term (20) — one exact page/post beats
		// an entire category. Picker list comes from get_posts( 'posts_data'
		// in charity_tb_admin_assets() ), same {id, name} shape as the term
		// picker so the JS can reuse one dropdown for both.
		'specific_page'    => array( 'label' => __( 'Specific Page…', 'charity' ), 'score' => 25, 'posts' => 'page' ),
		'specific_post'    => array( 'label' => __( 'Specific Post…', 'charity' ), 'score' => 25, 'posts' => 'post' ),
		'search'           => array( 'label' => __( 'Search Results', 'charity' ), 'score' => 15 ),
		's404'             => array( 'label' => __( '404 Page', 'charity' ), 'score' => 15 ),
	);

	// WooCommerce conditions — only when the plugin is active.
	if ( class_exists( 'WooCommerce' ) ) {
		$conditions['wc_shop']         = array( 'label' => __( 'Shop Page', 'charity' ), 'score' => 15 );
		$conditions['wc_product']      = array( 'label' => __( 'All Products (single)', 'charity' ), 'score' => 10 );
		$conditions['wc_archive']      = array( 'label' => __( 'Product Archives', 'charity' ), 'score' => 10 );
		$conditions['wc_product_cat']  = array( 'label' => __( 'Product Category…', 'charity' ), 'score' => 20, 'terms' => 'product_cat' );
		$conditions['wc_product_tag']  = array( 'label' => __( 'Product Tag…', 'charity' ), 'score' => 20, 'terms' => 'product_tag' );
		$conditions['wc_cart']         = array( 'label' => __( 'Cart Page', 'charity' ), 'score' => 15 );
		$conditions['wc_checkout']     = array( 'label' => __( 'Checkout Page', 'charity' ), 'score' => 15 );
		$conditions['wc_order_received'] = array( 'label' => __( 'Order Received Page', 'charity' ), 'score' => 15 );
		$conditions['wc_account']      = array( 'label' => __( 'My Account Page', 'charity' ), 'score' => 15 );
		// Higher score than plain 'wc_account' — use this on a header/footer
		// exclude rule to hide it only for the logged-in dashboard, leaving
		// header/footer visible on the logged-out login/register screen.
		$conditions['wc_account_logged_in'] = array( 'label' => __( 'My Account Page (Logged In)', 'charity' ), 'score' => 16 );
	}

	return $conditions;
}

/**
 * Does a single rule match the current request?
 */
function charity_tb_rule_matches( $rule ) {
	$cond = isset( $rule['cond'] ) ? $rule['cond'] : '';
	$term = isset( $rule['term'] ) ? (int) $rule['term'] : 0;

	switch ( $cond ) {
		case 'entire':
			return true;
		case 'front':
			return is_front_page();
		case 'blog':
			return is_home();
		case 'singular_page':
			return is_page();
		case 'singular_post':
			return is_singular( 'post' );
		case 'archive_post':
			return is_home() || is_category() || is_tag() || is_date() || is_author();
		case 'campaign_single':
			return is_singular( 'charity_campaign' );
		case 'campaign_archive':
			return is_post_type_archive( 'charity_campaign' );
		case 'event_single':
			return is_singular( 'charity_event' );
		case 'event_archive':
			return is_post_type_archive( 'charity_event' );
		case 'post_category':
			// 'category' is WP's built-in taxonomy — is_category(), not
			// is_tax(), is its conditional tag. Matches the same "archive
			// page OR a single post tagged with it" pattern any custom
			// taxonomy condition below would use.
			if ( $term ) {
				return is_category( $term ) || ( is_singular( 'post' ) && has_term( $term, 'category' ) );
			}
			return is_category();
		case 'specific_page':
			// No page picked yet ($term = "— All —") falls back to matching
			// every page, same as 'singular_page'.
			return $term ? is_page( $term ) : is_page();
		case 'specific_post':
			return $term ? ( is_singular( 'post' ) && is_single( $term ) ) : is_singular( 'post' );
		case 'search':
			return is_search();
		case 's404':
			return is_404();
		case 'wc_shop':
			return function_exists( 'is_shop' ) && is_shop();
		case 'wc_product':
			return function_exists( 'is_product' ) && is_product();
		case 'wc_archive':
			return ( function_exists( 'is_shop' ) && is_shop() )
				|| ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() );
		case 'wc_product_cat':
			if ( ! function_exists( 'is_product_category' ) ) {
				return false;
			}
			if ( $term ) {
				return is_product_category( $term )
					|| ( function_exists( 'is_product' ) && is_product() && has_term( $term, 'product_cat' ) );
			}
			return is_product_category();
		case 'wc_product_tag':
			if ( ! function_exists( 'is_product_tag' ) ) {
				return false;
			}
			if ( $term ) {
				return is_product_tag( $term )
					|| ( function_exists( 'is_product' ) && is_product() && has_term( $term, 'product_tag' ) );
			}
			return is_product_tag();
		case 'wc_cart':
			return function_exists( 'is_cart' ) && is_cart();
		case 'wc_checkout':
			return function_exists( 'is_checkout' ) && is_checkout() && ! ( function_exists( 'is_order_received_page' ) && is_order_received_page() );
		case 'wc_order_received':
			return function_exists( 'is_order_received_page' ) && is_order_received_page();
		case 'wc_account':
			return function_exists( 'is_account_page' ) && is_account_page();
		case 'wc_account_logged_in':
			return function_exists( 'is_account_page' ) && is_account_page() && is_user_logged_in();
	}

	return false;
}

/**
 * Evaluate a template's rule set against the current request.
 *
 * @return int -1 excluded / no match, otherwise the best matching score.
 */
function charity_tb_score_rules( $rules ) {
	if ( ! is_array( $rules ) || empty( $rules ) ) {
		return -1;
	}

	$catalog = charity_tb_conditions();
	$best    = -1;

	foreach ( $rules as $rule ) {
		if ( ! is_array( $rule ) || empty( $rule['cond'] ) || ! isset( $catalog[ $rule['cond'] ] ) ) {
			continue;
		}
		if ( ! charity_tb_rule_matches( $rule ) ) {
			continue;
		}
		if ( isset( $rule['mode'] ) && 'exclude' === $rule['mode'] ) {
			return -1; // An exclude match kills the template for this request.
		}
		$best = max( $best, (int) $catalog[ $rule['cond'] ]['score'] );
	}

	return $best;
}

/* ==================================================================
 * 3. Locate + render
 * ================================================================== */

/**
 * Find the best published template of a type for the current request.
 *
 * Winner = highest condition specificity, then highest priority,
 * then most recently modified.
 *
 * @param string $type 'header' or 'footer'.
 * @return int Post ID, or 0 when nothing matches.
 */
function charity_tb_locate( $type ) {
	static $cache = array();

	if ( isset( $cache[ $type ] ) ) {
		return $cache[ $type ];
	}

	$cache[ $type ] = 0;

	// Never inject templates while previewing/editing a template itself.
	if ( is_singular( 'charity_template' ) ) {
		return 0;
	}

	$templates = get_posts(
		array(
			'post_type'      => 'charity_template',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'meta_key'       => '_charity_tpl_type',
			'meta_value'     => $type,
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		)
	);

	$best_id    = 0;
	$best_score = -1;
	$best_prio  = -1;

	foreach ( $templates as $tpl ) {
		$rules = get_post_meta( $tpl->ID, '_charity_tpl_conditions', true );
		$score = charity_tb_score_rules( $rules );
		if ( $score < 0 ) {
			continue;
		}
		$prio = (int) get_post_meta( $tpl->ID, '_charity_tpl_priority', true );
		$prio = $prio > 0 ? $prio : 10;

		if ( $score > $best_score || ( $score === $best_score && $prio > $best_prio ) ) {
			$best_score = $score;
			$best_prio  = $prio;
			$best_id    = $tpl->ID;
		}
	}

	$cache[ $type ] = $best_id;
	return $best_id;
}

/**
 * Same lookup as charity_tb_locate(), but scores templates from SEVERAL
 * type buckets together and returns whichever one wins overall — used to
 * let a 'custom' template (any condition, not tied to one page type)
 * compete fairly against the type-specific templates at every body-
 * content routing point. A Custom template with condition "Entire Site"
 * acts as a genuine catch-all fallback; a Custom template scoped to one
 * specific category still only wins where it's actually more specific
 * than what's already published for that type.
 *
 * @param string[] $types e.g. [ 'archive', 'custom' ].
 * @return int Post ID, or 0 when nothing matches.
 */
function charity_tb_locate_multi( $types ) {
	static $cache = array();

	sort( $types );
	$cache_key = implode( ',', $types );
	if ( isset( $cache[ $cache_key ] ) ) {
		return $cache[ $cache_key ];
	}

	$cache[ $cache_key ] = 0;

	if ( is_singular( 'charity_template' ) ) {
		return 0;
	}

	$templates = get_posts(
		array(
			'post_type'      => 'charity_template',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'meta_query'     => array(
				array( 'key' => '_charity_tpl_type', 'value' => $types, 'compare' => 'IN' ),
			),
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		)
	);

	$best_id    = 0;
	$best_score = -1;
	$best_prio  = -1;

	foreach ( $templates as $tpl ) {
		$rules = get_post_meta( $tpl->ID, '_charity_tpl_conditions', true );
		$score = charity_tb_score_rules( $rules );
		if ( $score < 0 ) {
			continue;
		}
		$prio = (int) get_post_meta( $tpl->ID, '_charity_tpl_priority', true );
		$prio = $prio > 0 ? $prio : 10;

		if ( $score > $best_score || ( $score === $best_score && $prio > $best_prio ) ) {
			$best_score = $score;
			$best_prio  = $prio;
			$best_id    = $tpl->ID;
		}
	}

	$cache[ $cache_key ] = $best_id;
	return $best_id;
}

/**
 * Render a template's Elementor content. Returns false when unavailable.
 */
function charity_tb_render( $template_id ) {
	if ( ! $template_id || ! did_action( 'elementor/loaded' ) ) {
		return false;
	}

	// Also enqueue the template's generated CSS file — some widget styles
	// (incl. newer Elementor style systems) only load through this path.
	if ( class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
		\Elementor\Core\Files\CSS\Post::create( $template_id )->enqueue();
	}

	$content = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $template_id, true );
	if ( '' === trim( (string) $content ) ) {
		return false;
	}

	echo '<div class="charity-tb-area">' . $content . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Elementor builder output.
	return true;
}

/**
 * True when a published template of $type has an explicit "exclude" rule
 * matching the current request. Used by charity_render_header()/_footer()
 * (inc/elementor.php) to tell "no header/footer assigned here" (falls back
 * to the theme's default part) apart from "a header/footer exists but this
 * page is deliberately excluded from it" (render nothing — no fallback).
 * Lets a site owner get a true zero-header/footer page using the same
 * condition rule builder they already use for everything else.
 */
function charity_tb_is_excluded( $type ) {
	if ( is_singular( 'charity_template' ) ) {
		return false;
	}

	$templates = get_posts(
		array(
			'post_type'      => 'charity_template',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'meta_key'       => '_charity_tpl_type',
			'meta_value'     => $type,
			'no_found_rows'  => true,
		)
	);

	foreach ( $templates as $tpl ) {
		$rules = get_post_meta( $tpl->ID, '_charity_tpl_conditions', true );
		if ( ! is_array( $rules ) ) {
			continue;
		}
		foreach ( $rules as $rule ) {
			if ( is_array( $rule ) && isset( $rule['mode'] ) && 'exclude' === $rule['mode'] && charity_tb_rule_matches( $rule ) ) {
				return true;
			}
		}
	}

	return false;
}

/**
 * A real, representative post for "Post Title / Content / Featured Image
 * (Dynamic)" widgets to preview against while EDITING a Theme Builder
 * template — a charity_template post has no real post_content/thumbnail of
 * its own, so without this those widgets would render completely blank
 * in the editor (impossible to see what you're designing). Only used
 * inside the Elementor editor; the live frontend always uses the real
 * current post — see charity_tb_preview_post_for_template().
 *
 * @param string $post_type Defaults to 'post'.
 * @return WP_Post|null
 */
function charity_tb_get_preview_post( $post_type = 'post' ) {
	static $cache = array();

	if ( array_key_exists( $post_type, $cache ) ) {
		return $cache[ $post_type ];
	}

	$posts = get_posts( array(
		'post_type'      => $post_type,
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'no_found_rows'  => true,
	) );

	$cache[ $post_type ] = $posts ? $posts[0] : null;
	return $cache[ $post_type ];
}

/**
 * Which real post type each previewable template type maps to. Shared by
 * charity_tb_preview_post_for_template() and the admin screen's "Preview
 * Post" picker (charity_tb_admin_assets() / charity_tb_ajax_save_conditions()).
 *
 * @return array tpl_type => post_type
 */
function charity_tb_preview_post_type_map() {
	return array(
		'single_post' => 'post',
	);
}

/**
 * Resolve the right preview post TYPE for a given Theme Builder template
 * (by its own _charity_tpl_type meta) and fetch one — a specific post the
 * user picked from the Theme Builder screen ("Preview Post") wins over the
 * automatic "latest post" pick, as long as it still exists and still
 * matches the expected post type.
 *
 * @param int $template_id The charity_template post being edited.
 * @return WP_Post|null
 */
function charity_tb_preview_post_for_template( $template_id ) {
	$tpl_type  = get_post_meta( $template_id, '_charity_tpl_type', true );
	$type_map  = charity_tb_preview_post_type_map();
	$post_type = isset( $type_map[ $tpl_type ] ) ? $type_map[ $tpl_type ] : 'post';

	$chosen_id = (int) get_post_meta( $template_id, '_charity_tpl_preview_post_id', true );
	if ( $chosen_id ) {
		$chosen = get_post( $chosen_id );
		if ( $chosen && $post_type === $chosen->post_type && 'publish' === $chosen->post_status ) {
			return $chosen;
		}
	}

	return charity_tb_get_preview_post( $post_type );
}

/**
 * Is the current request Elementor actively editing (not just previewing)
 * a Theme Builder template — i.e. is get_the_ID() a charity_template post,
 * not a real post/page? Widgets use this to decide whether to substitute
 * charity_tb_preview_post_for_template() in place of the real current post.
 *
 * @return bool
 */
function charity_tb_is_editing_template() {
	return class_exists( '\Elementor\Plugin' )
		&& \Elementor\Plugin::$instance->editor->is_edit_mode()
		&& 'charity_template' === get_post_type();
}

/**
 * Adds a "Preview Post" control to Elementor's own Document Settings panel
 * (left sidebar, gear icon → Settings tab, right under Status) — the
 * standard, discoverable place Elementor users already look for
 * per-document options, instead of a custom overlay. Only added for
 * previewable Theme Builder templates (charity_tb_preview_post_type_map()).
 *
 * Injected straight into Elementor's own "General Settings" section (right
 * after its 'post_title' control, which is always present — see
 * Document::register_document_controls()) instead of declaring a new
 * section: a new section here inherited the wrong tab when tested (another
 * plugin hooking the same `elementor/documents/register_controls` action
 * apparently leaves the controls-stack in a state where a *new* section's
 * own 'tab' arg gets silently reset) — injecting into an existing,
 * already-correctly-tabbed section sidesteps that entirely.
 *
 * The picked value round-trips through Elementor's own settings-save flow
 * (stored under '_elementor_page_settings') and is synced into our own
 * '_charity_tpl_preview_post_id' meta by charity_tb_sync_document_preview_meta()
 * on save — that meta key stays the single source of truth already used by
 * charity_tb_preview_post_for_template() and the Theme Builder screen's
 * Conditions modal, whichever one was used most recently wins.
 *
 * @param \Elementor\Core\Base\Document $document
 */
function charity_tb_document_preview_control( $document ) {
	if ( ! method_exists( $document, 'get_main_id' ) ) {
		return;
	}
	$template_id = $document->get_main_id();
	if ( 'charity_template' !== get_post_type( $template_id ) ) {
		return;
	}
	$tpl_type = get_post_meta( $template_id, '_charity_tpl_type', true );
	$type_map = charity_tb_preview_post_type_map();
	if ( ! isset( $type_map[ $tpl_type ] ) ) {
		return;
	}
	$post_type = $type_map[ $tpl_type ];

	$posts = get_posts( array(
		'post_type'      => $post_type,
		'post_status'    => 'publish',
		'posts_per_page' => 200,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'no_found_rows'  => true,
	) );

	$options = array( '0' => __( '— Most recent (automatic) —', 'charity' ) );
	foreach ( $posts as $p ) {
		$options[ (string) $p->ID ] = $p->post_title ? $p->post_title : __( '(no title)', 'charity' );
	}

	$document->start_injection( array(
		'type' => 'control',
		'at'   => 'after',
		'of'   => 'post_title',
	) );

	$document->add_control( 'charity_preview_post_id', array(
		'label'       => __( 'Preview Post', 'charity' ),
		'type'        => \Elementor\Controls_Manager::SELECT2,
		'options'     => $options,
		'default'     => '0',
		'description' => __( 'Which post shows while you design this template. Doesn’t change anything on the live site — click Update to apply.', 'charity' ),
	) );

	$document->end_injection();
}
add_action( 'elementor/documents/register_controls', 'charity_tb_document_preview_control' );

/**
 * Enqueues the JS that makes the "Preview Post" Document Settings control
 * (charity_tb_document_preview_control() above) actually update the live
 * editor preview when changed — see assets/js/theme-builder-preview-reload.js
 * for why this is needed (Elementor doesn't auto-reload for arbitrary custom
 * document settings, only its own built-in "Page Template" one).
 */
function charity_tb_enqueue_preview_reload_script() {
	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, gates whether to enqueue a script, not a state-changing action.
	if ( ! $post_id || 'charity_template' !== get_post_type( $post_id ) ) {
		return;
	}
	$tpl_type = get_post_meta( $post_id, '_charity_tpl_type', true );
	if ( ! isset( charity_tb_preview_post_type_map()[ $tpl_type ] ) ) {
		return;
	}

	$js = get_template_directory() . '/assets/js/theme-builder-preview-reload.js';
	wp_enqueue_script(
		'charity-tb-preview-reload',
		get_template_directory_uri() . '/assets/js/theme-builder-preview-reload.js',
		array( 'elementor-editor' ),
		file_exists( $js ) ? filemtime( $js ) : CHARITY_VERSION,
		true
	);
}
add_action( 'elementor/editor/after_enqueue_scripts', 'charity_tb_enqueue_preview_reload_script' );

/**
 * Copies the Document Settings panel's "Preview Post" choice (Elementor's
 * own '_elementor_page_settings' meta) into our own '_charity_tpl_preview_post_id'
 * meta after every document save — see charity_tb_document_preview_control().
 *
 * @param \Elementor\Core\Base\Document $document
 */
function charity_tb_sync_document_preview_meta( $document ) {
	if ( ! method_exists( $document, 'get_main_id' ) ) {
		return;
	}
	$template_id = $document->get_main_id();
	if ( 'charity_template' !== get_post_type( $template_id ) ) {
		return;
	}
	$tpl_type = get_post_meta( $template_id, '_charity_tpl_type', true );
	$type_map = charity_tb_preview_post_type_map();
	if ( ! isset( $type_map[ $tpl_type ] ) ) {
		return;
	}

	$settings = get_post_meta( $template_id, '_elementor_page_settings', true );
	$value    = is_array( $settings ) && isset( $settings['charity_preview_post_id'] ) ? absint( $settings['charity_preview_post_id'] ) : 0;

	if ( $value ) {
		$candidate = get_post( $value );
		if ( ! $candidate || $type_map[ $tpl_type ] !== $candidate->post_type ) {
			$value = 0;
		}
	}

	update_post_meta( $template_id, '_charity_tpl_preview_post_id', $value );
}
add_action( 'elementor/document/after_save', 'charity_tb_sync_document_preview_meta' );

/* ==================================================================
 * 4. Admin — Theme Builder screen
 * ================================================================== */

function charity_tb_admin_menu() {
	// Lives under the "Charity" top-level menu — see inc/admin-dashboard.php.
	add_submenu_page(
		'charity-dashboard',
		__( 'Theme Builder', 'charity' ),
		__( 'Theme Builder', 'charity' ),
		'edit_theme_options',
		'charity-theme-builder',
		'charity_tb_render_admin_page'
	);
}
add_action( 'admin_menu', 'charity_tb_admin_menu' );

/**
 * Card on the Charity Dashboard overview page.
 */
function charity_tb_register_dashboard_tool() {
	if ( ! function_exists( 'charity_dashboard_register_tool' ) ) {
		return;
	}
	charity_dashboard_register_tool( 'theme-builder', array(
		'label' => __( 'Theme Builder', 'charity' ),
		'desc'  => __( 'Design headers, footers & post layouts with Elementor and choose exactly where each one appears.', 'charity' ),
		'icon'  => 'dashicons-layout',
		'url'   => admin_url( 'admin.php?page=charity-theme-builder' ),
		'cap'   => 'edit_theme_options',
	) );
}
add_action( 'charity_dashboard_register_tools', 'charity_tb_register_dashboard_tool' );

function charity_tb_admin_assets( $hook ) {
	// The hook suffix for a submenu page is derived from the sanitized
	// MENU TITLE of its top-level parent (see WP core's
	// get_plugin_page_hookname()), not from the parent's slug — the
	// top-level menu is registered with menu title "Charity"
	// (see inc/admin-dashboard.php), so every submenu hook is prefixed
	// "charity_page_", never "charity_page_".
	if ( 'charity_page_charity-theme-builder' !== $hook ) {
		return;
	}

	$css = get_template_directory() . '/assets/css/theme-builder-admin.css';
	$js  = get_template_directory() . '/assets/js/theme-builder-admin.js';

	wp_enqueue_style(
		'charity-tb-admin',
		get_template_directory_uri() . '/assets/css/theme-builder-admin.css',
		array(),
		file_exists( $css ) ? filemtime( $css ) : CHARITY_VERSION
	);
	wp_enqueue_script(
		'charity-tb-admin',
		get_template_directory_uri() . '/assets/js/theme-builder-admin.js',
		array( 'jquery' ),
		file_exists( $js ) ? filemtime( $js ) : CHARITY_VERSION,
		true
	);

	$conditions = array();
	foreach ( charity_tb_conditions() as $key => $cond ) {
		$conditions[ $key ] = array(
			'label' => $cond['label'],
			'terms' => isset( $cond['terms'] ) ? $cond['terms'] : '',
			'posts' => isset( $cond['posts'] ) ? $cond['posts'] : '',
		);
	}

	// Load pickable terms for every condition that declares a taxonomy.
	$term_taxes = array();
	foreach ( charity_tb_conditions() as $cond ) {
		if ( ! empty( $cond['terms'] ) ) {
			$term_taxes[ $cond['terms'] ] = true;
		}
	}

	// Load pickable posts for every condition that declares a post type
	// ('specific_page' / 'specific_post') — same {id, name} shape as the
	// term list above, so the admin JS can reuse one dropdown for both.
	$post_types = array();
	foreach ( charity_tb_conditions() as $cond ) {
		if ( ! empty( $cond['posts'] ) ) {
			$post_types[ $cond['posts'] ] = true;
		}
	}
	$posts = array();
	foreach ( array_keys( $post_types ) as $pt ) {
		$posts[ $pt ] = array();
		$pt_posts     = get_posts( array(
			'post_type'      => $pt,
			'post_status'    => 'publish',
			'posts_per_page' => 300,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		) );
		foreach ( $pt_posts as $p ) {
			$posts[ $pt ][] = array(
				'id'   => $p->ID,
				'name' => $p->post_title ? $p->post_title : __( '(no title)', 'charity' ),
			);
		}
	}

	$terms = array();
	foreach ( array_keys( $term_taxes ) as $tax ) {
		$terms[ $tax ] = array();
		$tax_terms     = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) );
		if ( is_wp_error( $tax_terms ) ) {
			continue;
		}
		foreach ( $tax_terms as $t ) {
			$terms[ $tax ][] = array( 'id' => $t->term_id, 'name' => $t->name );
		}
	}

	// Preview-post picker: a post list per template type that resolves to
	// real dynamic content (currently just "Single Post" → the 'post' type),
	// so the Conditions modal can offer "which post should I preview?".
	$types = charity_tb_types();
	$preview_posts = array();
	foreach ( charity_tb_preview_post_type_map() as $tpl_type => $post_type ) {
		if ( empty( $types[ $tpl_type ]['active'] ) ) {
			continue;
		}
		$items = get_posts( array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		) );
		$preview_posts[ $tpl_type ] = array();
		foreach ( $items as $p ) {
			$preview_posts[ $tpl_type ][] = array(
				'id'    => $p->ID,
				'title' => $p->post_title ? $p->post_title : __( '(no title)', 'charity' ),
			);
		}
	}

	wp_localize_script(
		'charity-tb-admin',
		'charityTB',
		array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( 'charity_tb_nonce' ),
			'conditions'   => $conditions,
			'terms'        => $terms,
			'posts'        => $posts,
			'previewPosts' => $preview_posts,
			'elementor'    => did_action( 'elementor/loaded' ) ? 1 : 0,
			'i18n'       => array(
				'confirmTrash'  => __( 'Move this template to Trash? You can restore it later.', 'charity' ),
				'confirmDelete' => __( 'Delete this template PERMANENTLY? This cannot be undone.', 'charity' ),
				'saved'         => __( 'Saved ✓', 'charity' ),
				'include'       => __( 'Show on', 'charity' ),
				'exclude'       => __( 'Hide on', 'charity' ),
				'allTerms'      => __( '— All —', 'charity' ),
				'noRules'       => __( 'No conditions yet — this template will not appear anywhere.', 'charity' ),
				'sumShow'       => __( 'This template appears on:', 'charity' ),
				'sumHide'       => __( 'except:', 'charity' ),
				'sumNone'       => __( 'Nowhere yet — add at least one "Show on" rule.', 'charity' ),
				'rename'        => __( 'Click to rename', 'charity' ),
				'previewAuto'   => __( '— Most recent post (automatic) —', 'charity' ),
				'statusOn'      => __( 'Active — starts showing as soon as you publish the design', 'charity' ),
				'statusOff'     => __( 'Disabled — will not show until you enable it from the card', 'charity' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'charity_tb_admin_assets' );

/**
 * Human-readable summary pills for a rule set.
 */
function charity_tb_rules_summary( $rules ) {
	if ( ! is_array( $rules ) || empty( $rules ) ) {
		return '<span class="charity-tb-pill charity-tb-pill--warn">' . esc_html__( 'No conditions set', 'charity' ) . '</span>';
	}

	$catalog = charity_tb_conditions();
	$out     = '';

	foreach ( $rules as $rule ) {
		if ( ! is_array( $rule ) || empty( $rule['cond'] ) || ! isset( $catalog[ $rule['cond'] ] ) ) {
			continue;
		}
		$label = $catalog[ $rule['cond'] ]['label'];
		$term  = isset( $rule['term'] ) ? (int) $rule['term'] : 0;
		if ( $term && ! empty( $catalog[ $rule['cond'] ]['terms'] ) ) {
			$t = get_term( $term, $catalog[ $rule['cond'] ]['terms'] );
			if ( $t && ! is_wp_error( $t ) ) {
				$label = str_replace( '…', ': ' . $t->name, $label );
			}
		} elseif ( $term && ! empty( $catalog[ $rule['cond'] ]['posts'] ) ) {
			$p = get_post( $term );
			if ( $p ) {
				$label = str_replace( '…', ': ' . $p->post_title, $label );
			}
		}
		$is_exclude = isset( $rule['mode'] ) && 'exclude' === $rule['mode'];
		$out       .= '<span class="charity-tb-pill' . ( $is_exclude ? ' charity-tb-pill--exclude' : '' ) . '">'
			. ( $is_exclude ? '&minus; ' : '' ) . esc_html( $label ) . '</span>';
	}

	return $out ? $out : '<span class="charity-tb-pill charity-tb-pill--warn">' . esc_html__( 'No conditions set', 'charity' ) . '</span>';
}

/**
 * IDs of active templates whose include rules overlap another active
 * template of the same type (used for the ⚠ conflict hint).
 *
 * @param WP_Post[] $templates All templates on the screen.
 * @return int[]
 */
function charity_tb_find_conflicts( $templates ) {
	$keys = array();

	foreach ( $templates as $tpl ) {
		if ( 'publish' !== $tpl->post_status ) {
			continue;
		}
		$type  = get_post_meta( $tpl->ID, '_charity_tpl_type', true );
		$rules = get_post_meta( $tpl->ID, '_charity_tpl_conditions', true );
		if ( ! is_array( $rules ) ) {
			continue;
		}
		foreach ( $rules as $rule ) {
			if ( ! is_array( $rule ) || empty( $rule['cond'] ) ) {
				continue;
			}
			if ( isset( $rule['mode'] ) && 'exclude' === $rule['mode'] ) {
				continue;
			}
			$key                      = $type . '|' . $rule['cond'] . '|' . ( isset( $rule['term'] ) ? (int) $rule['term'] : 0 );
			$keys[ $key ][ $tpl->ID ] = true;
		}
	}

	$conflicted = array();
	foreach ( $keys as $ids ) {
		if ( count( $ids ) > 1 ) {
			$conflicted = array_merge( $conflicted, array_keys( $ids ) );
		}
	}

	return array_unique( $conflicted );
}

/**
 * Prints one of the small inline action-row SVG icons used on Theme
 * Builder cards (edit / eye / copy / trash). Static, hardcoded markup —
 * no dynamic input — so it is echoed directly.
 */
function charity_tb_icon( $name ) {
	$icons = array(
		'edit'  => '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12.542 6.66667C12.748 6.66667 12.9427 6.57133 13.0687 6.40867C13.1947 6.246 13.2387 6.034 13.188 5.83467C12.9807 5.02333 12.558 4.282 11.966 3.69L9.64267 1.36667C8.76133 0.485333 7.58933 0 6.34267 0H3.33267C1.49533 0 0 1.49533 0 3.33333V12.6667C0 14.5047 1.49533 16 3.33333 16H5.33333C5.70133 16 6 15.7013 6 15.3333C6 14.9653 5.70133 14.6667 5.33333 14.6667H3.33333C2.23067 14.6667 1.33333 13.7693 1.33333 12.6667V3.33333C1.33333 2.23067 2.23067 1.33333 3.33333 1.33333H6.34333C6.452 1.33333 6.56 1.33867 6.66667 1.34867V4.66667C6.66667 5.76933 7.564 6.66667 8.66667 6.66667H12.542ZM8 4.66667V1.77267C8.25267 1.918 8.488 2.098 8.7 2.31L11.0233 4.63333C11.2327 4.84267 11.412 5.07867 11.5587 5.33333H8.66667C8.29933 5.33333 8 5.034 8 4.66667ZM15.4147 7.91933C14.6587 7.16333 13.3413 7.16333 12.586 7.91933L8.11467 12.3907C7.61133 12.894 7.33333 13.564 7.33333 14.2767V15.334C7.33333 15.702 7.632 16.0007 8 16.0007H9.05733C9.77 16.0007 10.4393 15.7227 10.9427 15.2193L15.414 10.748C15.792 10.37 16 9.868 16 9.33333C16 8.79867 15.792 8.29667 15.4147 7.91933ZM14.4713 9.80467L9.99933 14.276C9.748 14.528 9.41333 14.6667 9.05667 14.6667H8.666V14.276C8.666 13.92 8.80467 13.5853 9.05667 13.3333L13.5287 8.862C13.78 8.61 14.2193 8.61 14.4713 8.862C14.5973 8.98733 14.6667 9.15467 14.6667 9.33333C14.6667 9.512 14.5973 9.67867 14.4713 9.80467Z" fill="currentColor"/></svg>',
		'eye'   => '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M15.5131 6.27923C14.9112 5.29372 14.1521 4.4134 13.2657 3.67323L15.1324 1.80657C15.2538 1.68083 15.321 1.51243 15.3195 1.33763C15.318 1.16283 15.2479 0.995625 15.1243 0.87202C15.0007 0.748415 14.8335 0.678302 14.6587 0.676783C14.4839 0.675264 14.3155 0.74246 14.1897 0.863899L12.1597 2.89657C10.9013 2.14911 9.46267 1.75954 7.99906 1.7699C3.87172 1.7699 1.51972 4.59523 0.485058 6.27923C0.16541 6.79624 -0.00390625 7.39206 -0.00390625 7.9999C-0.00390625 8.60774 0.16541 9.20356 0.485058 9.72057C1.0869 10.7061 1.84605 11.5864 2.73239 12.3266L0.865724 14.1932C0.802051 14.2547 0.751263 14.3283 0.716323 14.4096C0.681384 14.491 0.662993 14.5784 0.662224 14.667C0.661455 14.7555 0.678323 14.8433 0.711843 14.9252C0.745364 15.0071 0.794866 15.0816 0.857461 15.1442C0.920056 15.2068 0.994491 15.2563 1.07642 15.2898C1.15835 15.3233 1.24614 15.3402 1.33466 15.3394C1.42318 15.3386 1.51066 15.3202 1.59199 15.2853C1.67333 15.2504 1.74689 15.1996 1.80839 15.1359L3.84306 13.1012C5.0999 13.8486 6.53684 14.2388 7.99906 14.2299C12.1264 14.2299 14.4784 11.4046 15.5131 9.72057C15.8327 9.20356 16.002 8.60774 16.002 7.9999C16.002 7.39206 15.8327 6.79624 15.5131 6.27923ZM1.62106 9.02257C1.43115 8.71526 1.33056 8.36115 1.33056 7.9999C1.33056 7.63865 1.43115 7.28454 1.62106 6.97723C2.51039 5.53323 4.52039 3.10323 7.99906 3.10323C9.10591 3.09703 10.1972 3.36379 11.1764 3.8799L9.83439 5.2219C9.19435 4.79697 8.427 4.60656 7.66255 4.683C6.8981 4.75943 6.18364 5.09799 5.64039 5.64123C5.09715 6.18448 4.75859 6.89894 4.68215 7.66339C4.60572 8.42784 4.79613 9.19519 5.22106 9.83523L3.68106 11.3752C2.86446 10.715 2.16762 9.9192 1.62106 9.02257ZM9.99906 7.9999C9.99906 8.53033 9.78834 9.03904 9.41327 9.41411C9.0382 9.78919 8.52949 9.9999 7.99906 9.9999C7.70207 9.99875 7.40919 9.93037 7.14239 9.7999L9.79906 7.14323C9.92953 7.41003 9.99791 7.70291 9.99906 7.9999ZM5.99906 7.9999C5.99906 7.46947 6.20977 6.96076 6.58484 6.58569C6.95992 6.21061 7.46863 5.9999 7.99906 5.9999C8.29605 6.00105 8.58893 6.06943 8.85572 6.1999L6.19906 8.85657C6.06858 8.58977 6.00021 8.29689 5.99906 7.9999ZM14.3771 9.02257C13.4877 10.4666 11.4777 12.8966 7.99906 12.8966C6.89221 12.9028 5.8009 12.636 4.82172 12.1199L6.16372 10.7779C6.80377 11.2028 7.57112 11.3932 8.33557 11.3168C9.10002 11.2404 9.81448 10.9018 10.3577 10.3586C10.901 9.81532 11.2395 9.10086 11.316 8.33641C11.3924 7.57196 11.202 6.80461 10.7771 6.16457L12.3171 4.62457C13.1337 5.28475 13.8305 6.0806 14.3771 6.97723C14.567 7.28454 14.6676 7.63865 14.6676 7.9999C14.6676 8.36115 14.567 8.71526 14.3771 9.02257Z" fill="currentColor"/></svg>',
		'copy'  => '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M8.66732 13.3333C9.55105 13.3323 10.3983 12.9808 11.0232 12.3559C11.6481 11.731 11.9996 10.8837 12.0007 10V4.16201C12.0017 3.81158 11.9332 3.46444 11.799 3.14069C11.6649 2.81694 11.4679 2.52304 11.2193 2.27601L9.72465 0.781345C9.47762 0.532794 9.18372 0.335747 8.85997 0.201625C8.53623 0.0675033 8.18908 -0.0010253 7.83865 1.15931e-05H4.66732C3.78359 0.00107016 2.93636 0.3526 2.31146 0.977492C1.68657 1.60238 1.33504 2.44961 1.33398 3.33334V10C1.33504 10.8837 1.68657 11.731 2.31146 12.3559C2.93636 12.9808 3.78359 13.3323 4.66732 13.3333H8.66732ZM2.66732 10V3.33334C2.66732 2.80291 2.87803 2.2942 3.2531 1.91913C3.62818 1.54406 4.13688 1.33334 4.66732 1.33334C4.66732 1.33334 7.94665 1.34268 8.00065 1.34934V2.66668C8.00065 3.0203 8.14113 3.35944 8.39118 3.60949C8.64122 3.85954 8.98036 4.00001 9.33398 4.00001H10.6513C10.658 4.05401 10.6673 10 10.6673 10C10.6673 10.5304 10.4566 11.0392 10.0815 11.4142C9.70646 11.7893 9.19775 12 8.66732 12H4.66732C4.13688 12 3.62818 11.7893 3.2531 11.4142C2.87803 11.0392 2.66732 10.5304 2.66732 10ZM14.6673 5.33334V12.6667C14.6663 13.5504 14.3147 14.3976 13.6898 15.0225C13.0649 15.6474 12.2177 15.999 11.334 16H5.33398C5.15717 16 4.9876 15.9298 4.86258 15.8048C4.73756 15.6797 4.66732 15.5102 4.66732 15.3333C4.66732 15.1565 4.73756 14.987 4.86258 14.8619C4.9876 14.7369 5.15717 14.6667 5.33398 14.6667H11.334C11.8644 14.6667 12.3731 14.456 12.7482 14.0809C13.1233 13.7058 13.334 13.1971 13.334 12.6667V5.33334C13.334 5.15653 13.4042 4.98696 13.5292 4.86194C13.6543 4.73692 13.8238 4.66668 14.0007 4.66668C14.1775 4.66668 14.347 4.73692 14.4721 4.86194C14.5971 4.98696 14.6673 5.15653 14.6673 5.33334Z" fill="currentColor"/></svg>',
		'trash' => '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M14.0007 2.66667H11.934C11.7793 1.91428 11.3699 1.23823 10.7748 0.752479C10.1798 0.266727 9.43545 0.000969683 8.66732 0L7.33398 0C6.56585 0.000969683 5.82153 0.266727 5.22648 0.752479C4.63144 1.23823 4.22205 1.91428 4.06732 2.66667H2.00065C1.82384 2.66667 1.65427 2.7369 1.52925 2.86193C1.40422 2.98695 1.33398 3.15652 1.33398 3.33333C1.33398 3.51014 1.40422 3.67971 1.52925 3.80474C1.65427 3.92976 1.82384 4 2.00065 4H2.66732V12.6667C2.66838 13.5504 3.01991 14.3976 3.6448 15.0225C4.26969 15.6474 5.11692 15.9989 6.00065 16H10.0007C10.8844 15.9989 11.7316 15.6474 12.3565 15.0225C12.9814 14.3976 13.3329 13.5504 13.334 12.6667V4H14.0007C14.1775 4 14.347 3.92976 14.4721 3.80474C14.5971 3.67971 14.6673 3.51014 14.6673 3.33333C14.6673 3.15652 14.5971 2.98695 14.4721 2.86193C14.347 2.7369 14.1775 2.66667 14.0007 2.66667ZM7.33398 1.33333H8.66732C9.08083 1.33384 9.48407 1.46225 9.82173 1.70096C10.1594 1.93967 10.4149 2.27699 10.5533 2.66667H5.44798C5.58637 2.27699 5.84192 1.93967 6.17958 1.70096C6.51723 1.46225 6.92047 1.33384 7.33398 1.33333ZM12.0007 12.6667C12.0007 13.1971 11.7899 13.7058 11.4149 14.0809C11.0398 14.456 10.5311 14.6667 10.0007 14.6667H6.00065C5.47022 14.6667 4.96151 14.456 4.58644 14.0809C4.21136 13.7058 4.00065 13.1971 4.00065 12.6667V4H12.0007V12.6667ZM6.66667 12.0001C6.84348 12.0001 7.01305 11.9298 7.13807 11.8048C7.2631 11.6798 7.33333 11.5102 7.33333 11.3334V7.33341C7.33333 7.1566 7.2631 6.98703 7.13807 6.86201C7.01305 6.73699 6.84348 6.66675 6.66667 6.66675C6.48986 6.66675 6.32029 6.73699 6.19526 6.86201C6.07024 6.98703 6 7.1566 6 7.33341V11.3334C6 11.5102 6.07024 11.6798 6.19526 11.8048C6.32029 11.9298 6.48986 12.0001 6.66667 12.0001ZM9.33268 12.0001C9.50949 12.0001 9.67906 11.9298 9.80409 11.8048C9.92911 11.6798 9.99935 11.5102 9.99935 11.3334V7.33341C9.99935 7.1566 9.92911 6.98703 9.80409 6.86201C9.67906 6.73699 9.50949 6.66675 9.33268 6.66675C9.15587 6.66675 8.9863 6.73699 8.86128 6.86201C8.73625 6.98703 8.66602 7.1566 8.66602 7.33341V11.3334C8.66602 11.5102 8.73625 11.6798 8.86128 11.8048C8.9863 11.9298 9.15587 12.0001 9.33268 12.0001Z" fill="currentColor"/></svg>',
	);
	echo isset( $icons[ $name ] ) ? $icons[ $name ] : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- static, hardcoded SVG markup, no dynamic input.
}

/**
 * The Theme Builder admin screen.
 */
function charity_tb_render_admin_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	$templates = get_posts(
		array(
			'post_type'      => 'charity_template',
			'post_status'    => array( 'publish', 'draft', 'trash' ),
			'posts_per_page' => 100,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	$types      = charity_tb_types();
	$conflicts  = charity_tb_find_conflicts( $templates );
	$counts     = array( 'all' => 0, 'trash' => 0 );
	$elementor  = did_action( 'elementor/loaded' );

	foreach ( $templates as $tpl ) {
		$t = get_post_meta( $tpl->ID, '_charity_tpl_type', true );
		if ( ! isset( $types[ $t ] ) ) {
			continue;
		}
		if ( 'trash' === $tpl->post_status ) {
			$counts['trash']++;
			continue;
		}
		$counts['all']++;
		$counts[ $t ] = isset( $counts[ $t ] ) ? $counts[ $t ] + 1 : 1;
	}
	?>
	<div class="wrap charity-tb">

		<div class="charity-tb-hero">
			<div>
				<h1><?php esc_html_e( 'Theme Builder', 'charity' ); ?></h1>
				<p><?php esc_html_e( 'Design any page type — Header, Footer, Single Post, Archive, Search, 404, and more — with Elementor, and choose exactly where each one appears. When no template matches, the theme\'s own default layout is used.', 'charity' ); ?></p>
			</div>
			<span class="charity-tb-hero__badge dashicons dashicons-layout"></span>
		</div>

		<?php if ( ! $elementor ) : ?>
			<div class="notice notice-warning" style="margin: 0 0 20px;">
				<p><?php esc_html_e( 'Elementor is not active — templates cannot be edited or rendered until you activate the Elementor plugin.', 'charity' ); ?></p>
			</div>
		<?php endif; ?>

		<!-- Toolbar: add / filter tabs / search -->
		<div class="charity-tb-bar">
			<div class="charity-tb-bar__top">
				<button type="button" class="button button-primary charity-tb-open-new">
					<span class="charity-tb-plus" aria-hidden="true">+</span> <?php esc_html_e( 'Add New Template', 'charity' ); ?>
				</button>
				<input type="search" class="charity-tb-search" placeholder="<?php esc_attr_e( 'Search templates…', 'charity' ); ?>">
			</div>

			<div class="charity-tb-tabs" role="tablist">
				<button type="button" class="charity-tb-tab is-active" data-filter="all">
					<?php esc_html_e( 'All', 'charity' ); ?> <span class="charity-tb-tab__count"><?php echo (int) $counts['all']; ?></span>
				</button>
				<?php
				foreach ( $types as $type_key => $type ) :
					// A type's filter tab only earns a place in the bar once it's
					// actually in use — otherwise a fresh install (or one that's
					// only used 2-3 of the 17+ available types) shows a wall of
					// "Whatever 0" tabs that force horizontal scrolling before a
					// single template even exists. "+ Add New Template" still
					// lists every type regardless, so nothing here becomes harder
					// to discover — it just stops cluttering the filter bar.
					if ( ! $type['active'] || empty( $counts[ $type_key ] ) ) {
						continue;
					}
					?>
					<button type="button" class="charity-tb-tab" data-filter="<?php echo esc_attr( $type_key ); ?>">
						<?php echo esc_html( isset( $type['label_plural'] ) ? $type['label_plural'] : $type['label'] ); ?>
						<span class="charity-tb-tab__count"><?php echo (int) $counts[ $type_key ]; ?></span>
					</button>
				<?php endforeach; ?>
				<?php if ( ! empty( $counts['trash'] ) ) : ?>
					<button type="button" class="charity-tb-tab charity-tb-tab--trash" data-filter="trash">
						<?php esc_html_e( 'Trash', 'charity' ); ?>
						<span class="charity-tb-tab__count"><?php echo (int) $counts['trash']; ?></span>
					</button>
				<?php endif; ?>
			</div>
		</div>

		<!-- Cards grid -->
		<div class="charity-tb-grid">
			<?php foreach ( $templates as $tpl ) :
				$type_key = get_post_meta( $tpl->ID, '_charity_tpl_type', true );
				if ( ! isset( $types[ $type_key ] ) ) {
					continue;
				}
				$type      = $types[ $type_key ];
				$rules     = get_post_meta( $tpl->ID, '_charity_tpl_conditions', true );
				$priority  = (int) get_post_meta( $tpl->ID, '_charity_tpl_priority', true );
				$priority  = $priority > 0 ? $priority : 10;
				$preview_post_id = (int) get_post_meta( $tpl->ID, '_charity_tpl_preview_post_id', true );
				$is_active = 'publish' === $tpl->post_status;
				$is_trash  = 'trash' === $tpl->post_status;
				$edit_url  = admin_url( 'post.php?post=' . $tpl->ID . '&action=elementor' );
				$title     = $tpl->post_title ? $tpl->post_title : __( '(untitled)', 'charity' );
				?>
				<div class="charity-tb-card<?php echo $is_active ? '' : ' is-disabled'; ?><?php echo $is_trash ? ' is-trash' : ''; ?>"
					data-id="<?php echo esc_attr( $tpl->ID ); ?>"
					data-type="<?php echo esc_attr( $type_key ); ?>"
					data-status="<?php echo esc_attr( $tpl->post_status ); ?>"
					data-title="<?php echo esc_attr( strtolower( $title ) ); ?>"
					data-rules="<?php echo esc_attr( wp_json_encode( is_array( $rules ) ? array_values( $rules ) : array() ) ); ?>"
					data-priority="<?php echo esc_attr( $priority ); ?>"
					data-preview-post="<?php echo esc_attr( $preview_post_id ); ?>"
					<?php echo $is_trash ? 'style="display:none"' : ''; ?>>

					<div class="charity-tb-card__thumb charity-tb-card__thumb--<?php echo esc_attr( $type_key ); ?>" title="<?php echo esc_attr( $type['label'] ); ?>">
						<span class="dashicons <?php echo esc_attr( $type['icon'] ); ?>"></span>

						<?php if ( in_array( $tpl->ID, $conflicts, true ) ) : ?>
							<span class="charity-tb-warn dashicons dashicons-warning"
								title="<?php esc_attr_e( 'Another active template targets the same pages — the higher Priority wins.', 'charity' ); ?>"></span>
						<?php endif; ?>
					</div>

					<div class="charity-tb-card__body">
						<div class="charity-tb-card__row">
							<span class="charity-tb-title"<?php echo $is_trash ? '' : ' title="' . esc_attr__( 'Click to rename', 'charity' ) . '"'; ?>><?php echo esc_html( $title ); ?></span>
							<?php if ( $is_trash ) : ?>
								<span class="charity-tb-status is-trashed"><?php esc_html_e( 'Trashed', 'charity' ); ?></span>
							<?php else : ?>
								<label class="charity-tb-switch" title="<?php esc_attr_e( 'Active / Disabled', 'charity' ); ?>">
									<input type="checkbox" class="charity-tb-status-input" <?php checked( $is_active ); ?>>
									<span class="charity-tb-switch__track"></span>
								</label>
							<?php endif; ?>
						</div>
						<div class="charity-tb-card__meta">
							<?php esc_html_e( 'Priority', 'charity' ); ?>: <b class="charity-tb-prio-label"><?php echo (int) $priority; ?></b>
						</div>
						<div class="charity-tb-card__conds"><?php echo charity_tb_rules_summary( $rules ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					</div>

					<div class="charity-tb-card__divider"></div>

					<div class="charity-tb-card__actions">
						<?php if ( $is_trash ) : ?>
							<button type="button" class="charity-tb-act2 charity-tb-restore" title="<?php esc_attr_e( 'Restore', 'charity' ); ?>">
								<span class="dashicons dashicons-undo"></span>
							</button>
							<span class="charity-tb-act2__divider"></span>
							<button type="button" class="charity-tb-act2 charity-tb-act2--danger charity-tb-delete-perm" title="<?php esc_attr_e( 'Delete Permanently', 'charity' ); ?>">
								<span class="dashicons dashicons-trash"></span>
							</button>
						<?php else : ?>
							<?php if ( $elementor ) : ?>
								<a class="charity-tb-act2" href="<?php echo esc_url( $edit_url ); ?>" title="<?php esc_attr_e( 'Edit with Elementor', 'charity' ); ?>">
									<?php charity_tb_icon( 'edit' ); ?>
								</a>
								<span class="charity-tb-act2__divider"></span>
							<?php endif; ?>
							<button type="button" class="charity-tb-act2 charity-tb-conds-open" title="<?php esc_attr_e( 'Display Conditions', 'charity' ); ?>">
								<?php charity_tb_icon( 'eye' ); ?>
							</button>
							<span class="charity-tb-act2__divider"></span>
							<button type="button" class="charity-tb-act2 charity-tb-duplicate" title="<?php esc_attr_e( 'Duplicate', 'charity' ); ?>">
								<?php charity_tb_icon( 'copy' ); ?>
							</button>
							<span class="charity-tb-act2__divider"></span>
							<button type="button" class="charity-tb-act2 charity-tb-act2--danger charity-tb-delete" title="<?php esc_attr_e( 'Move to Trash', 'charity' ); ?>">
								<?php charity_tb_icon( 'trash' ); ?>
							</button>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<!-- Empty states -->
		<div class="charity-tb-empty" <?php echo $counts['all'] ? 'hidden' : ''; ?> data-empty="none">
			<span class="dashicons dashicons-layout"></span>
			<h2><?php esc_html_e( 'Create your first template', 'charity' ); ?></h2>
			<p><?php esc_html_e( 'Build a custom Header or Footer with Elementor and choose where it appears.', 'charity' ); ?></p>
			<button type="button" class="button button-primary charity-tb-open-new">+ <?php esc_html_e( 'Add New Template', 'charity' ); ?></button>
		</div>
		<div class="charity-tb-empty" hidden data-empty="filter">
			<span class="dashicons dashicons-search"></span>
			<p><?php esc_html_e( 'No templates match this filter.', 'charity' ); ?></p>
		</div>

		<!-- ══ Add New modal (2 steps) ══ -->
		<div class="charity-tb-modal" id="charity-tb-new-modal" hidden>
			<div class="charity-tb-modal__backdrop"></div>
			<div class="charity-tb-modal__box charity-tb-modal__box--xwide" role="dialog" aria-modal="true">
				<button type="button" class="charity-tb-modal__close" aria-label="<?php esc_attr_e( 'Close', 'charity' ); ?>">
					<span class="dashicons dashicons-no-alt"></span>
				</button>

				<!-- Step 1: choose type -->
				<div class="charity-tb-step" data-step="1">
					<h2><?php esc_html_e( 'What do you want to build?', 'charity' ); ?></h2>
					<p class="charity-tb-step__sub"><?php esc_html_e( 'Pick a template type to get started.', 'charity' ); ?></p>
					<div class="charity-tb-typegrid">
						<?php foreach ( charity_tb_types() as $type_key => $type ) : ?>
							<button type="button"
								class="charity-tb-typecard<?php echo $type['active'] ? '' : ' is-soon'; ?>"
								data-type="<?php echo esc_attr( $type_key ); ?>"
								<?php disabled( ! $type['active'] ); ?>>
								<span class="charity-tb-typecard__icon">
									<span class="dashicons <?php echo esc_attr( $type['icon'] ); ?>"></span>
								</span>
								<strong><?php echo esc_html( $type['label'] ); ?></strong>
								<small><?php echo esc_html( $type['desc'] ); ?></small>
								<?php if ( ! $type['active'] ) : ?>
									<em class="charity-tb-soon"><?php esc_html_e( 'Coming Soon', 'charity' ); ?></em>
								<?php endif; ?>
							</button>
						<?php endforeach; ?>
					</div>
				</div>

				<!-- Step 2: name + optional condition -->
				<div class="charity-tb-step" data-step="2" hidden>
					<button type="button" class="charity-tb-step__back">&larr; <?php esc_html_e( 'Back', 'charity' ); ?></button>
					<h2 class="charity-tb-step2-title"><?php esc_html_e( 'Name your template', 'charity' ); ?></h2>
					<input type="text" class="charity-tb-new-name regular-text" placeholder="<?php esc_attr_e( 'e.g. "Shop Pages Header"', 'charity' ); ?>">

					<label class="charity-tb-new-cond-label"><?php esc_html_e( 'Where should it appear?', 'charity' ); ?></label>
					<div class="charity-tb-new-cond-row">
						<select class="charity-tb-new-cond">
							<?php foreach ( charity_tb_conditions() as $charity_ck => $charity_cv ) : ?>
								<option value="<?php echo esc_attr( $charity_ck ); ?>"><?php echo esc_html( $charity_cv['label'] ); ?></option>
							<?php endforeach; ?>
							<option value="later"><?php esc_html_e( 'I’ll set conditions later', 'charity' ); ?></option>
						</select>
						<select class="charity-tb-new-term" hidden></select>
					</div>
					<p class="charity-tb-step__note"><?php esc_html_e( 'You can change this anytime from the card’s Conditions button. "Set later" keeps the template hidden until you add a condition.', 'charity' ); ?></p>

					<div class="charity-tb-new-status">
						<label class="charity-tb-switch">
							<input type="checkbox" class="charity-tb-new-status-input" checked>
							<span class="charity-tb-switch__track"></span>
						</label>
						<span class="charity-tb-new-status-text"><?php esc_html_e( 'Active — starts showing as soon as you publish the design', 'charity' ); ?></span>
					</div>

					<div class="charity-tb-new-actions">
						<button type="button" class="button button-primary button-hero charity-tb-new-go">
							<?php esc_html_e( 'Design with Elementor →', 'charity' ); ?>
						</button>
						<button type="button" class="button button-hero charity-tb-new-save-only">
							<?php esc_html_e( 'Save Only (design later)', 'charity' ); ?>
						</button>
					</div>
				</div>
			</div>
		</div>

		<!-- ══ Conditions modal ══ -->
		<div class="charity-tb-modal" id="charity-tb-conds-modal" hidden>
			<div class="charity-tb-modal__backdrop"></div>
			<div class="charity-tb-modal__box charity-tb-modal__box--wide" role="dialog" aria-modal="true">
				<button type="button" class="charity-tb-modal__close" aria-label="<?php esc_attr_e( 'Close', 'charity' ); ?>">
					<span class="dashicons dashicons-no-alt"></span>
				</button>

				<h2><?php esc_html_e( 'Where should this template appear?', 'charity' ); ?></h2>
				<p class="charity-tb-step__sub"><?php esc_html_e( 'Add one or more rules. "Hide on" rules always win over "Show on".', 'charity' ); ?></p>

				<div class="charity-tb-rules"></div>

				<button type="button" class="button charity-tb-add-rule">+ <?php esc_html_e( 'Add Rule', 'charity' ); ?></button>

				<div class="charity-tb-summary">
					<span class="dashicons dashicons-info-outline"></span>
					<span class="charity-tb-summary__text"></span>
				</div>

				<div class="charity-tb-priority">
					<label>
						<?php esc_html_e( 'Priority', 'charity' ); ?>
						<input type="number" class="charity-tb-priority__input" min="1" max="100" step="1" value="10">
					</label>
					<small><?php esc_html_e( 'When two templates target the same page, the higher number wins.', 'charity' ); ?></small>
				</div>

				<div class="charity-tb-preview-post" hidden>
					<label>
						<?php esc_html_e( 'Preview Post (Editor)', 'charity' ); ?>
						<select class="charity-tb-preview-post__input">
							<option value="0"><?php esc_html_e( '— Most recent post (automatic) —', 'charity' ); ?></option>
						</select>
					</label>
					<small><?php esc_html_e( 'Which post shows while you design this template in Elementor. Doesn’t change anything on the live site — each real post still shows its own content there.', 'charity' ); ?></small>
				</div>

				<div class="charity-tb-modal__foot">
					<button type="button" class="button button-primary charity-tb-save-rules"><?php esc_html_e( 'Save Conditions', 'charity' ); ?></button>
					<span class="charity-tb-save-msg" aria-live="polite"></span>
				</div>
			</div>
		</div>

	</div>
	<?php
}

/* ==================================================================
 * 5. AJAX endpoints
 * ================================================================== */

function charity_tb_ajax_guard() {
	check_ajax_referer( 'charity_tb_nonce', 'nonce' );
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
	}
}

function charity_tb_valid_id() {
	$id = isset( $_POST['tpl_id'] ) ? absint( $_POST['tpl_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- verified in guard.
	if ( ! $id || 'charity_template' !== get_post_type( $id ) ) {
		wp_send_json_error( array( 'message' => 'bad id' ), 400 );
	}
	return $id;
}

function charity_tb_ajax_create() {
	charity_tb_ajax_guard();

	$type = isset( $_POST['tpl_type'] ) ? sanitize_key( wp_unslash( $_POST['tpl_type'] ) ) : '';
	$name = isset( $_POST['tpl_name'] ) ? sanitize_text_field( wp_unslash( $_POST['tpl_name'] ) ) : '';

	$types = charity_tb_types();
	if ( ! isset( $types[ $type ] ) || ! $types[ $type ]['active'] ) {
		wp_send_json_error( array( 'message' => 'bad type' ), 400 );
	}
	if ( '' === $name ) {
		$name = $types[ $type ]['label'] . ' ' . gmdate( 'Y-m-d H:i' );
	}

	$status = ( isset( $_POST['tpl_status'] ) && 'draft' === $_POST['tpl_status'] ) ? 'draft' : 'publish';

	$id = wp_insert_post(
		array(
			'post_type'   => 'charity_template',
			'post_title'  => $name,
			'post_status' => $status,
		),
		true
	);

	if ( is_wp_error( $id ) ) {
		wp_send_json_error( array( 'message' => $id->get_error_message() ), 500 );
	}

	// Initial condition chosen in the create modal ('later' = none yet).
	$cond    = isset( $_POST['tpl_cond'] ) ? sanitize_key( wp_unslash( $_POST['tpl_cond'] ) ) : 'later';
	$term    = isset( $_POST['tpl_term'] ) ? absint( $_POST['tpl_term'] ) : 0;
	$catalog = charity_tb_conditions();
	$rules   = ( 'later' !== $cond && isset( $catalog[ $cond ] ) )
		? array( array( 'mode' => 'include', 'cond' => $cond, 'term' => $term ) )
		: array();

	update_post_meta( $id, '_charity_tpl_type', $type );
	update_post_meta( $id, '_charity_tpl_conditions', $rules );
	update_post_meta( $id, '_charity_tpl_priority', 10 );

	wp_send_json_success(
		array(
			'id'      => $id,
			'editUrl' => admin_url( 'post.php?post=' . $id . '&action=elementor' ),
		)
	);
}
add_action( 'wp_ajax_charity_tb_create', 'charity_tb_ajax_create' );

function charity_tb_ajax_save_conditions() {
	charity_tb_ajax_guard();
	$id = charity_tb_valid_id();

	$rules    = isset( $_POST['rules'] ) ? json_decode( wp_unslash( $_POST['rules'] ), true ) : null;
	$priority = isset( $_POST['priority'] ) ? max( 1, min( 100, absint( $_POST['priority'] ) ) ) : 10;

	$catalog = charity_tb_conditions();
	$clean   = array();
	if ( is_array( $rules ) ) {
		foreach ( $rules as $rule ) {
			if ( ! is_array( $rule ) || empty( $rule['cond'] ) || ! isset( $catalog[ $rule['cond'] ] ) ) {
				continue;
			}
			$clean[] = array(
				'mode' => ( isset( $rule['mode'] ) && 'exclude' === $rule['mode'] ) ? 'exclude' : 'include',
				'cond' => sanitize_key( $rule['cond'] ),
				'term' => isset( $rule['term'] ) ? absint( $rule['term'] ) : 0,
			);
		}
	}

	update_post_meta( $id, '_charity_tpl_conditions', $clean );
	update_post_meta( $id, '_charity_tpl_priority', $priority );

	// Manually chosen "Preview Post" — only stored if it actually matches the
	// post type this template's type resolves to (see charity_tb_preview_post_type_map()).
	$preview_map = charity_tb_preview_post_type_map();
	$tpl_type    = get_post_meta( $id, '_charity_tpl_type', true );
	$preview_id  = 0;
	if ( isset( $preview_map[ $tpl_type ] ) ) {
		$posted_id = isset( $_POST['preview_post_id'] ) ? absint( $_POST['preview_post_id'] ) : 0;
		if ( $posted_id ) {
			$candidate = get_post( $posted_id );
			if ( $candidate && $preview_map[ $tpl_type ] === $candidate->post_type ) {
				$preview_id = $posted_id;
			}
		}
	}
	update_post_meta( $id, '_charity_tpl_preview_post_id', $preview_id );

	wp_send_json_success(
		array(
			'summary'        => charity_tb_rules_summary( $clean ),
			'priority'       => $priority,
			'previewPostId'  => $preview_id,
		)
	);
}
add_action( 'wp_ajax_charity_tb_save_conditions', 'charity_tb_ajax_save_conditions' );

function charity_tb_ajax_toggle() {
	charity_tb_ajax_guard();
	$id = charity_tb_valid_id();

	$new = 'publish' === get_post_status( $id ) ? 'draft' : 'publish';
	wp_update_post( array( 'ID' => $id, 'post_status' => $new ) );
	wp_send_json_success( array( 'status' => $new ) );
}
add_action( 'wp_ajax_charity_tb_toggle', 'charity_tb_ajax_toggle' );

function charity_tb_ajax_rename() {
	charity_tb_ajax_guard();
	$id = charity_tb_valid_id();

	$name = isset( $_POST['tpl_name'] ) ? sanitize_text_field( wp_unslash( $_POST['tpl_name'] ) ) : '';
	if ( '' === $name ) {
		wp_send_json_error( array( 'message' => 'empty' ), 400 );
	}

	wp_update_post( array( 'ID' => $id, 'post_title' => $name ) );
	wp_send_json_success( array( 'title' => $name ) );
}
add_action( 'wp_ajax_charity_tb_rename', 'charity_tb_ajax_rename' );

function charity_tb_ajax_duplicate() {
	charity_tb_ajax_guard();
	$id = charity_tb_valid_id();

	$src = get_post( $id );

	$new_id = wp_insert_post(
		array(
			'post_type'   => 'charity_template',
			'post_title'  => $src->post_title . ' ' . __( '(Copy)', 'charity' ),
			'post_status' => 'draft', // Start disabled so it cannot conflict immediately.
		),
		true
	);

	if ( is_wp_error( $new_id ) ) {
		wp_send_json_error( array( 'message' => $new_id->get_error_message() ), 500 );
	}

	// Copy all meta (incl. Elementor data) — wp_slash protects JSON strings.
	foreach ( get_post_meta( $id ) as $key => $values ) {
		if ( in_array( $key, array( '_edit_lock', '_edit_last' ), true ) ) {
			continue;
		}
		foreach ( $values as $value ) {
			update_post_meta( $new_id, $key, wp_slash( maybe_unserialize( $value ) ) );
		}
	}

	wp_send_json_success( array( 'id' => $new_id ) );
}
add_action( 'wp_ajax_charity_tb_duplicate', 'charity_tb_ajax_duplicate' );

function charity_tb_ajax_delete() {
	charity_tb_ajax_guard();
	$id = charity_tb_valid_id();

	$force = ! empty( $_POST['force'] ); // phpcs:ignore WordPress.Security.NonceVerification -- verified in guard.

	if ( $force ) {
		wp_delete_post( $id, true );  // Permanent (from the Trash tab).
	} else {
		wp_trash_post( $id );         // Recoverable.
	}

	wp_send_json_success();
}
add_action( 'wp_ajax_charity_tb_delete', 'charity_tb_ajax_delete' );

function charity_tb_ajax_restore() {
	charity_tb_ajax_guard();
	$id = charity_tb_valid_id();

	wp_untrash_post( $id );
	// Restore as Disabled so it cannot start rendering unexpectedly.
	wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );

	wp_send_json_success();
}
add_action( 'wp_ajax_charity_tb_restore', 'charity_tb_ajax_restore' );
