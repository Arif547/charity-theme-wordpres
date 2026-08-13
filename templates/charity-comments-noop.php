<?php
/**
 * Intentionally blank.
 *
 * comments_template() is WordPress core's own function for fetching the
 * current post's comments into $wp_query (queries, threading, pagination,
 * password-protection — all of it) — it just also insists on `require`-ing
 * a template FILE afterward. Pointing it at this empty file lets the
 * Post Comments widget (inc/elementor-widgets/widget-post-comments.php)
 * reuse all of that core logic for free while rendering its own markup
 * itself, right after the comments_template() call returns.
 *
 * @package Charity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
