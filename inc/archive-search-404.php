<?php
/**
 * Theme Builder wiring for Archive, Blog Archive, Search Results, and
 * 404 — same `template_include` swap pattern as inc/checkout.php
 * (checkout/order_received) and inc/my-account.php (my_account): confirm
 * the matching WP conditional, confirm a published Theme Builder template
 * actually exists for that type (OR a 'custom' template that also
 * matches this request — see charity_tb_locate_multi()), then hand off to
 * a thin wrapper that calls get_header() / charity_tb_render() /
 * get_footer(). Falls straight back to the theme's own
 * archive.php/search.php/404.php when nothing matches, so nothing breaks
 * the moment these types are activated in charity_tb_types().
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Archive — any post type or taxonomy archive that ISN'T the blog archive
 * (post type archives, product archives, custom taxonomy term pages, etc.
 * — no allowlist of specific types/taxonomies). The Blog Archive hook
 * below claims the blog-specific subset instead.
 *
 * Campaign and Event archives are ALSO excluded here — they're
 * technically post-type archives ( is_archive() is true for them ) so
 * without this exclusion a generic "Archive" Theme Builder template
 * targeting "Entire Site" would silently hijack them before
 * archive-charity_campaign.php / archive-charity_event.php ever loads.
 * They get their own dedicated 'campaign_archive' / 'event_archive'
 * types instead — wired inline in those two template files, the same
 * locate+render+fallback pattern single.php uses for 'single_post'.
 */
function charity_archive_template_include( $template ) {
	$is_blog_archive = is_home() || is_category() || is_tag() || is_date() || is_author();
	$is_dedicated_cpt_archive = is_post_type_archive( array( 'charity_campaign', 'charity_event' ) );
	if ( ! is_archive() || $is_blog_archive || $is_dedicated_cpt_archive ) {
		return $template;
	}
	if ( ! function_exists( 'charity_tb_locate_multi' ) || ! charity_tb_locate_multi( array( 'archive', 'custom' ) ) ) {
		return $template;
	}

	$override = get_template_directory() . '/template-parts/archive/archive-tb.php';
	return file_exists( $override ) ? $override : $template;
}
add_filter( 'template_include', 'charity_archive_template_include', 23 );

/**
 * Blog Archive — the blog index plus post Category / Tag / Date / Author
 * archives (mirrors the 'archive_post' condition). Deliberately excludes
 * anything the Archive hook above already claims.
 */
function charity_blog_archive_template_include( $template ) {
	if ( ! is_home() && ! is_category() && ! is_tag() && ! is_date() && ! is_author() ) {
		return $template;
	}
	if ( ! function_exists( 'charity_tb_locate_multi' ) || ! charity_tb_locate_multi( array( 'blog_archive', 'custom' ) ) ) {
		return $template;
	}

	$override = get_template_directory() . '/template-parts/archive/blog-archive-tb.php';
	return file_exists( $override ) ? $override : $template;
}
add_filter( 'template_include', 'charity_blog_archive_template_include', 24 );

/**
 * Search Results.
 */
function charity_search_template_include( $template ) {
	if ( ! is_search() ) {
		return $template;
	}
	if ( ! function_exists( 'charity_tb_locate_multi' ) || ! charity_tb_locate_multi( array( 'search', 'custom' ) ) ) {
		return $template;
	}

	$override = get_template_directory() . '/template-parts/search/search-tb.php';
	return file_exists( $override ) ? $override : $template;
}
add_filter( 'template_include', 'charity_search_template_include', 25 );

/**
 * 404 Page.
 */
function charity_404_template_include( $template ) {
	if ( ! is_404() ) {
		return $template;
	}
	if ( ! function_exists( 'charity_tb_locate_multi' ) || ! charity_tb_locate_multi( array( 'error', 'custom' ) ) ) {
		return $template;
	}

	$override = get_template_directory() . '/template-parts/404/404-tb.php';
	return file_exists( $override ) ? $override : $template;
}
add_filter( 'template_include', 'charity_404_template_include', 26 );
