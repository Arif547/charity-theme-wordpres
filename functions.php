<?php
/**
 * Charity functions and definitions.
 *
 * @package Charity
 */

if (!defined('ABSPATH')) {
	exit; // Prevent direct access.
}

define('CHARITY_VERSION', '1.0.0');
define('CHARITY_THEME_DIR', get_template_directory());
define('CHARITY_THEME_URI', get_template_directory_uri());
define('CHARITY_ASSETS_URI', CHARITY_THEME_URI . '/assets');

/**
 * Content width — also read by Elementor as a section-width hint.
 */
if (!isset($content_width)) {
	$content_width = 1200;
}

/**
 * Theme setup.
 */
if (!function_exists('charity_setup')) {
	function charity_setup()
	{

		load_theme_textdomain('charity', get_template_directory() . '/languages');

		add_theme_support('title-tag');
		add_theme_support('post-thumbnails');
		add_theme_support('automatic-feed-links');
		add_theme_support('customize-selective-refresh-widgets');
		add_theme_support('align-wide');
		add_theme_support('responsive-embeds');

		add_theme_support(
			'html5',
			array('search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script')
		);

		add_theme_support(
			'custom-logo',
			array(
				'height' => 80,
				'width' => 240,
				'flex-height' => true,
				'flex-width' => true,
			)
		);

		// Declares official WooCommerce compatibility — without this WC shows
		// an admin notice telling buyers the theme doesn't support it, even
		// though the whole checkout flow is built on WC underneath.
		add_theme_support('woocommerce');
		add_theme_support('wc-product-gallery-zoom');
		add_theme_support('wc-product-gallery-lightbox');
		add_theme_support('wc-product-gallery-slider');

		register_nav_menus(
			array(
				'primary' => __('Primary Menu', 'charity'),
				'footer' => __('Footer Pages Column', 'charity'),
				'footer_social' => __('Footer Social Column', 'charity'),
				'footer_legal' => __('Footer Legal Links', 'charity'),
			)
		);
	}
}
add_action('after_setup_theme', 'charity_setup');

/**
 * Build the inline CSS that applies every Customizer typography / color
 * choice through CSS custom properties on :root.
 *
 * @return string
 */
function charity_dynamic_css()
{

	$fonts = charity_font_choices();
	$body = get_theme_mod('charity_body_font', 'lora');
	$heading = get_theme_mod('charity_heading_font', 'poppins');

	$body_stack = isset($fonts[$body]) ? $fonts[$body]['stack'] : 'Georgia, serif';
	$heading_stack = isset($fonts[$heading]) ? $fonts[$heading]['stack'] : 'sans-serif';

	// Numeric values, clamped to safe bounds.
	$body_size = max(12, min(24, (int) get_theme_mod('charity_body_font_size', 17)));
	$heading_scale = max(70, min(150, (int) get_theme_mod('charity_heading_scale', 100))) / 100;

	// Colors, sanitized; fall back to defaults if a value is invalid.
	$body_color = sanitize_hex_color(get_theme_mod('charity_body_color', '#1d1d1f'));
	$heading_color = sanitize_hex_color(get_theme_mod('charity_heading_color', '#1d1d1f'));
	$link_color = sanitize_hex_color(get_theme_mod('charity_link_color', '#0b66c3'));
	$header_bg = sanitize_hex_color(get_theme_mod('charity_header_bg', '#ffffff'));
	$footer_bg = sanitize_hex_color(get_theme_mod('charity_footer_bg', '#3b573d'));
	$footer_text = sanitize_hex_color(get_theme_mod('charity_footer_text', '#ffffff'));
	$ft_img = esc_url_raw(get_theme_mod('charity_footer_bg_image', ''));
	$ft_overlay = max(0, min(80, (int) get_theme_mod('charity_footer_overlay', 30)));
	$ft_logo_size = max(24, min(72, (int) get_theme_mod('charity_footer_logo_size', 44)));
	$ft_logo_color = sanitize_hex_color(get_theme_mod('charity_footer_logo_color', ''));
	$ft_tag_size = max(12, min(32, (int) get_theme_mod('charity_footer_tagline_size', 22)));
	$ft_tag_color = sanitize_hex_color(get_theme_mod('charity_footer_tagline_color', ''));
	$ft_pay_size = max(10, min(28, (int) get_theme_mod('charity_footer_pay_title_size', 18)));
	$ft_title_size = max(12, min(28, (int) get_theme_mod('charity_footer_col_title_size', 18)));
	$ft_title_color = sanitize_hex_color(get_theme_mod('charity_footer_col_title_color', ''));
	$ft_link_size = max(12, min(40, (int) get_theme_mod('charity_footer_link_size', 28)));
	$ft_link_color = sanitize_hex_color(get_theme_mod('charity_footer_link_color', ''));
	$ft_link_hover = sanitize_hex_color(get_theme_mod('charity_footer_link_hover', ''));
	$ft_bottom_size = max(10, min(24, (int) get_theme_mod('charity_footer_bottom_size', 16)));
	$ft_bottom_color = sanitize_hex_color(get_theme_mod('charity_footer_bottom_color', ''));
	$nav_color = sanitize_hex_color(get_theme_mod('charity_header_nav_color', '#1f2937'));
	$nav_active = sanitize_hex_color(get_theme_mod('charity_header_nav_active', '#1a1a1a'));
	$cta_bg = sanitize_hex_color(get_theme_mod('charity_header_cta_bg', '#1a1a1a'));
	$cta_color = sanitize_hex_color(get_theme_mod('charity_header_cta_color', '#ffffff'));
	$cta_icon_color = sanitize_hex_color(get_theme_mod('charity_header_cta_icon_color', '#1a1a1a'));
	$logo_h = max(20, min(120, (int) get_theme_mod('charity_logo_height', 40)));
	$nav_size = max(12, min(22, (int) get_theme_mod('charity_nav_font_size', 16)));
	$nav_gap = max(8, min(48, (int) get_theme_mod('charity_nav_gap', 28)));
	$cta_radius = max(0, min(100, (int) get_theme_mod('charity_header_cta_radius', 30)));
	$cta_size = max(10, min(20, (int) get_theme_mod('charity_header_cta_text_size', 16)));
	$cta_circle_bg = sanitize_hex_color(get_theme_mod('charity_header_cta_circle_bg', '#ffffff'));
	$cta_circle_border = sanitize_hex_color(get_theme_mod('charity_header_cta_circle_border', ''));
	$hd_width = max(960, min(1920, (int) get_theme_mod('charity_header_width', 1240)));
	$cta_hover_bg = sanitize_hex_color(get_theme_mod('charity_header_cta_hover_bg', ''));
	$nav_font = charity_sanitize_font_choice(get_theme_mod('charity_nav_font_family', 'inherit'));
	$nav_stack = ('inherit' !== $nav_font && isset($fonts[$nav_font])) ? $fonts[$nav_font]['stack'] : 'var(--charity-body-font)';
	$nav_weight = charity_sanitize_font_weight(get_theme_mod('charity_nav_font_weight', '500'));
	$nav_lh = max(1, min(3, (float) get_theme_mod('charity_nav_line_height', 1.5)));
	$nav_transform = charity_sanitize_text_transform(get_theme_mod('charity_nav_transform', 'none'));
	$cta_weight = charity_sanitize_font_weight(get_theme_mod('charity_header_cta_font_weight', '600'));
	$cta_font = charity_sanitize_font_choice(get_theme_mod('charity_header_cta_font_family', 'open-sans'));
	$cta_stack = ('inherit' !== $cta_font && isset($fonts[$cta_font])) ? $fonts[$cta_font]['stack'] : 'var(--charity-body-font)';
	$cta_pad = charity_get_dimensions('charity_header_cta_padding', array('top' => 4, 'right' => 4, 'bottom' => 4, 'left' => 16));
	$cta_margin = charity_get_dimensions('charity_header_cta_margin', array('top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0));
	$cta_icon_size = max(10, min(24, (int) get_theme_mod('charity_header_cta_icon_size', 20)));
	$cta_circle_size = max(24, min(56, (int) get_theme_mod('charity_header_cta_circle_size', 40)));

	// Header Account Button
	$ha_bg = sanitize_hex_color(get_theme_mod('charity_header_account_bg', '#1a1a1a'));
	$ha_bg_hover = sanitize_hex_color(get_theme_mod('charity_header_account_bg_hover', '#000000'));
	$ha_color = sanitize_hex_color(get_theme_mod('charity_header_account_color', '#ffffff'));
	$ha_icon_bg = sanitize_hex_color(get_theme_mod('charity_header_account_icon_bg', '#ffffff'));
	$ha_icon_color = sanitize_hex_color(get_theme_mod('charity_header_account_icon_color', '#112b23'));
	$ha_circle_size = max(20, min(70, (int) get_theme_mod('charity_header_account_circle_size', 36)));
	$ha_radius = max(0, min(999, (int) get_theme_mod('charity_header_account_radius', 999)));

	$css = ':root{';
	$css .= '--charity-body-font:' . $body_stack . ';';
	$css .= '--charity-heading-font:' . $heading_stack . ';';
	$css .= '--charity-body-size:' . $body_size . 'px;';
	$css .= '--charity-heading-scale:' . $heading_scale . ';';
	$css .= '--charity-body-color:' . ($body_color ? $body_color : '#1d1d1f') . ';';
	$css .= '--charity-heading-color:' . ($heading_color ? $heading_color : '#1d1d1f') . ';';
	$css .= '--charity-link-color:' . ($link_color ? $link_color : '#0b66c3') . ';';
	$css .= '--charity-header-bg:' . ($header_bg ? $header_bg : '#ffffff') . ';';
	$css .= '--charity-footer-bg:' . ($footer_bg ? $footer_bg : '#3b573d') . ';';
	$css .= '--charity-footer-text:' . ($footer_text ? $footer_text : '#ffffff') . ';';
	$css .= '--charity-ft-img:' . ($ft_img ? 'url(' . $ft_img . ')' : 'none') . ';';
	// Overlay only matters when an image is set.
	$css .= '--charity-ft-overlay:rgba(0,0,0,' . ($ft_img ? $ft_overlay / 100 : 0) . ');';
	$css .= '--charity-ft-logo-size:' . $ft_logo_size . 'px;';
	$css .= '--charity-ft-logo-color:' . ($ft_logo_color ? $ft_logo_color : 'var(--charity-footer-text)') . ';';
	$css .= '--charity-ft-tag-size:' . $ft_tag_size . 'px;';
	$css .= '--charity-ft-tag-color:' . ($ft_tag_color ? $ft_tag_color : 'var(--charity-footer-text)') . ';';
	$css .= '--charity-ft-pay-size:' . $ft_pay_size . 'px;';
	$css .= '--charity-ft-title-size:' . $ft_title_size . 'px;';
	$css .= '--charity-ft-title-color:' . ($ft_title_color ? $ft_title_color : 'var(--charity-footer-text)') . ';';
	$css .= '--charity-ft-link-size:' . $ft_link_size . 'px;';
	$css .= '--charity-ft-link-color:' . ($ft_link_color ? $ft_link_color : 'var(--charity-footer-text)') . ';';
	$css .= '--charity-ft-link-hover:' . ($ft_link_hover ? $ft_link_hover : 'var(--charity-ft-link-color)') . ';';
	$css .= '--charity-ft-bottom-size:' . $ft_bottom_size . 'px;';
	$css .= '--charity-ft-bottom-color:' . ($ft_bottom_color ? $ft_bottom_color : 'var(--charity-footer-text)') . ';';
	$css .= '--charity-nav-color:' . ($nav_color ? $nav_color : '#1f2937') . ';';
	$css .= '--charity-nav-active:' . ($nav_active ? $nav_active : '#1a1a1a') . ';';
	$css .= '--charity-cta-bg:' . ($cta_bg ? $cta_bg : '#1a1a1a') . ';';
	$css .= '--charity-cta-color:' . ($cta_color ? $cta_color : '#ffffff') . ';';
	// Icon color falls back to the button text color when not set.
	$css .= '--charity-cta-icon-color:' . ($cta_icon_color ? $cta_icon_color : 'var(--charity-cta-color)') . ';';
	$css .= '--charity-logo-h:' . $logo_h . 'px;';
	$css .= '--charity-nav-size:' . $nav_size . 'px;';
	$css .= '--charity-nav-gap:' . $nav_gap . 'px;';
	$css .= '--charity-cta-radius:' . $cta_radius . 'px;';
	$css .= '--charity-cta-size:' . $cta_size . 'px;';
	$css .= '--charity-cta-circle-bg:' . ($cta_circle_bg ? $cta_circle_bg : '#ffffff') . ';';
	$css .= '--charity-cta-circle-border:' . ($cta_circle_border ? $cta_circle_border : 'rgba(255,255,255,.65)') . ';';
	// Custom hover color = exact color; empty = keep the auto brighten filter.
	$css .= '--charity-cta-hover-bg:' . ($cta_hover_bg ? $cta_hover_bg : ($cta_bg ? $cta_bg : '#1a1a1a')) . ';';
	$css .= '--charity-cta-hover-filter:' . ($cta_hover_bg ? 'none' : 'brightness(1.15)') . ';';
	$css .= '--charity-cta-icon-size:' . $cta_icon_size . 'px;';
	$css .= '--charity-cta-circle-size:' . $cta_circle_size . 'px;';
	$css .= '--charity-hd-w:' . $hd_width . 'px;';
	$css .= '--charity-cta-font:' . $cta_stack . ';';
	$css .= '--charity-nav-font:' . $nav_stack . ';';
	$css .= '--charity-nav-weight:' . $nav_weight . ';';
	$css .= '--charity-nav-lh:' . $nav_lh . ';';
	$css .= '--charity-nav-transform:' . $nav_transform . ';';
	$css .= '--charity-cta-weight:' . $cta_weight . ';';
	$css .= '--charity-cta-pad-t:' . $cta_pad['top'] . 'px;';
	$css .= '--charity-cta-pad-r:' . $cta_pad['right'] . 'px;';
	$css .= '--charity-cta-pad-b:' . $cta_pad['bottom'] . 'px;';
	$css .= '--charity-cta-pad-l:' . $cta_pad['left'] . 'px;';
	$css .= '--charity-cta-m-t:' . $cta_margin['top'] . 'px;';
	$css .= '--charity-cta-m-r:' . $cta_margin['right'] . 'px;';
	$css .= '--charity-cta-m-b:' . $cta_margin['bottom'] . 'px;';
	$css .= '--charity-cta-m-l:' . $cta_margin['left'] . 'px;';
	$css .= '--charity-ha-bg:' . ($ha_bg ? $ha_bg : '#1a1a1a') . ';';
	$css .= '--charity-ha-bg-hover:' . ($ha_bg_hover ? $ha_bg_hover : '#000000') . ';';
	$css .= '--charity-ha-color:' . ($ha_color ? $ha_color : '#ffffff') . ';';
	$css .= '--charity-ha-icon-bg:' . ($ha_icon_bg ? $ha_icon_bg : '#ffffff') . ';';
	$css .= '--charity-ha-icon-color:' . ($ha_icon_color ? $ha_icon_color : '#112b23') . ';';
	$css .= '--charity-ha-circle-size:' . $ha_circle_size . 'px;';
	$css .= '--charity-ha-radius:' . $ha_radius . 'px;';

	// Blog Archive
	$blog_img_h = max(100, min(400, (int) get_theme_mod('charity_blog_image_height', 220)));
	$blog_card_bg = sanitize_hex_color(get_theme_mod('charity_blog_card_bg', '#ffffff'));
	$blog_card_radius = max(0, min(32, (int) get_theme_mod('charity_blog_card_radius', 16)));
	$blog_title_color = sanitize_hex_color(get_theme_mod('charity_blog_title_color', ''));
	$blog_meta_color = sanitize_hex_color(get_theme_mod('charity_blog_meta_color', ''));
	$blog_accent = sanitize_hex_color(get_theme_mod('charity_blog_accent_color', '#1a1a1a'));
	$css .= '--charity-blog-img-h:' . $blog_img_h . 'px;';
	$css .= '--charity-blog-card-bg:' . ($blog_card_bg ? $blog_card_bg : '#ffffff') . ';';
	$css .= '--charity-blog-card-radius:' . $blog_card_radius . 'px;';
	$css .= '--charity-blog-title-color:' . ($blog_title_color ? $blog_title_color : 'var(--charity-heading-color)') . ';';
	$css .= '--charity-blog-meta-color:' . ($blog_meta_color ? $blog_meta_color : '#6e6e73') . ';';
	$css .= '--charity-blog-accent:' . ($blog_accent ? $blog_accent : '#1a1a1a') . ';';

	// Single Post
	$single_accent = sanitize_hex_color(get_theme_mod('charity_single_accent_color', '#1a1a1a'));
	$css .= '--charity-single-accent:' . ($single_accent ? $single_accent : '#1a1a1a') . ';';

	// Typography: H1-H6 — font family, weight, size, line height, letter
	// spacing, transform, color per heading level (mirrors the settings
	// registered in inc/customizer.php's $charity_heading_levels loop).
	$heading_level_defaults = array(
		'h1' => array('weight' => '700', 'size' => 36, 'lh' => 1.15, 'ls' => -0.5, 'transform' => 'none'),
		'h2' => array('weight' => '700', 'size' => 30, 'lh' => 1.2, 'ls' => -0.3, 'transform' => 'none'),
		'h3' => array('weight' => '600', 'size' => 24, 'lh' => 1.25, 'ls' => 0, 'transform' => 'none'),
		'h4' => array('weight' => '600', 'size' => 20, 'lh' => 1.3, 'ls' => 0, 'transform' => 'none'),
		'h5' => array('weight' => '600', 'size' => 18, 'lh' => 1.35, 'ls' => 0, 'transform' => 'none'),
		'h6' => array('weight' => '600', 'size' => 16, 'lh' => 1.4, 'ls' => 0.3, 'transform' => 'none'),
	);
	foreach ($heading_level_defaults as $level => $d) {
		$h_font = charity_sanitize_font_choice(get_theme_mod("charity_{$level}_font", 'inherit'));
		$h_stack = ('inherit' !== $h_font && isset($fonts[$h_font])) ? $fonts[$h_font]['stack'] : 'var(--charity-heading-font)';
		$h_weight = charity_sanitize_font_weight(get_theme_mod("charity_{$level}_weight", $d['weight']));
		$h_size = max(10, min(96, (int) get_theme_mod("charity_{$level}_size", $d['size'])));
		$h_lh = max(1, min(2, (float) get_theme_mod("charity_{$level}_lh", $d['lh'])));
		$h_ls = max(-2, min(5, (float) get_theme_mod("charity_{$level}_ls", $d['ls'])));
		$h_transform = charity_sanitize_text_transform(get_theme_mod("charity_{$level}_transform", $d['transform']));
		$h_color = sanitize_hex_color(get_theme_mod("charity_{$level}_color", ''));
		$css .= "--charity-{$level}-font:{$h_stack};";
		$css .= "--charity-{$level}-weight:{$h_weight};";
		$css .= "--charity-{$level}-size:{$h_size}px;";
		$css .= "--charity-{$level}-lh:{$h_lh};";
		$css .= "--charity-{$level}-ls:{$h_ls}px;";
		$css .= "--charity-{$level}-transform:{$h_transform};";
		$css .= '--charity-' . $level . '-color:' . ($h_color ? $h_color : 'var(--charity-heading-color)') . ';';
	}

	// Fundraising — donate button, impact stats bar, urgent banner
	$donate_bg = sanitize_hex_color(get_theme_mod('charity_donate_bg', '#e8722c'));
	$donate_color = sanitize_hex_color(get_theme_mod('charity_donate_color', '#ffffff'));
	$donate_hover_bg = sanitize_hex_color(get_theme_mod('charity_donate_hover_bg', ''));
	$impact_bg = sanitize_hex_color(get_theme_mod('charity_impact_bg', '#0f3327'));
	$impact_text = sanitize_hex_color(get_theme_mod('charity_impact_text', '#ffffff'));
	$urgent_bg = sanitize_hex_color(get_theme_mod('charity_urgent_bg', '#b8501a'));
	$urgent_text = sanitize_hex_color(get_theme_mod('charity_urgent_text_color', '#ffffff'));
	$css .= '--charity-donate-bg:' . ($donate_bg ? $donate_bg : '#e8722c') . ';';
	$css .= '--charity-donate-color:' . ($donate_color ? $donate_color : '#ffffff') . ';';
	$css .= '--charity-donate-hover-bg:' . ($donate_hover_bg ? $donate_hover_bg : ($donate_bg ? $donate_bg : '#e8722c')) . ';';
	$css .= '--charity-donate-hover-filter:' . ($donate_hover_bg ? 'none' : 'brightness(1.1)') . ';';
	$css .= '--charity-impact-bg:' . ($impact_bg ? $impact_bg : '#0f3327') . ';';
	$css .= '--charity-impact-text:' . ($impact_text ? $impact_text : '#ffffff') . ';';
	$css .= '--charity-urgent-bg:' . ($urgent_bg ? $urgent_bg : '#b8501a') . ';';
	$css .= '--charity-urgent-text:' . ($urgent_text ? $urgent_text : '#ffffff') . ';';

	// Donate button — font, radius, padding, margin
	$donate_font = charity_sanitize_font_choice(get_theme_mod('charity_donate_font_family', 'inherit'));
	$donate_stack = ('inherit' !== $donate_font && isset($fonts[$donate_font])) ? $fonts[$donate_font]['stack'] : 'var(--charity-body-font)';
	$donate_weight = charity_sanitize_font_weight(get_theme_mod('charity_donate_font_weight', '600'));
	$donate_size = max(10, min(20, (int) get_theme_mod('charity_donate_font_size', 15)));
	$donate_radius = max(0, min(999, (int) get_theme_mod('charity_donate_radius', 999)));
	$donate_pad = charity_get_dimensions('charity_donate_padding', array('top' => 12, 'right' => 24, 'bottom' => 12, 'left' => 24));
	$donate_margin = charity_get_dimensions('charity_donate_margin', array('top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0));
	$css .= '--charity-donate-font:' . $donate_stack . ';';
	$css .= '--charity-donate-weight:' . $donate_weight . ';';
	$css .= '--charity-donate-size:' . $donate_size . 'px;';
	$css .= '--charity-donate-radius:' . $donate_radius . 'px;';
	$css .= '--charity-donate-pad-t:' . $donate_pad['top'] . 'px;';
	$css .= '--charity-donate-pad-r:' . $donate_pad['right'] . 'px;';
	$css .= '--charity-donate-pad-b:' . $donate_pad['bottom'] . 'px;';
	$css .= '--charity-donate-pad-l:' . $donate_pad['left'] . 'px;';
	$css .= '--charity-donate-m-t:' . $donate_margin['top'] . 'px;';
	$css .= '--charity-donate-m-r:' . $donate_margin['right'] . 'px;';
	$css .= '--charity-donate-m-b:' . $donate_margin['bottom'] . 'px;';
	$css .= '--charity-donate-m-l:' . $donate_margin['left'] . 'px;';

	// Donate popup (the shared "Make a Donation" modal — its Donate button
	// already comes from --charity-donate-* above, these cover the rest of
	// what donate-modal.css previously hardcoded: dialog, title, subtitle,
	// amount tiles, custom amount field).
	$dm_width           = max( 280, min( 720, (int) get_theme_mod( 'charity_donate_modal_width', 420 ) ) );
	$dm_bg               = sanitize_hex_color( get_theme_mod( 'charity_donate_modal_bg', '#ffffff' ) );
	$dm_radius           = max( 0, min( 40, (int) get_theme_mod( 'charity_donate_modal_radius', 16 ) ) );
	$dm_pad              = charity_get_dimensions( 'charity_donate_modal_padding', array( 'top' => 28, 'right' => 24, 'bottom' => 24, 'left' => 24 ) );
	$dm_overlay          = sanitize_hex_color( get_theme_mod( 'charity_donate_modal_overlay', '#0f3327' ) );
	$dm_overlay          = $dm_overlay ? $dm_overlay : '#0f3327';
	$dm_overlay_rgb      = sscanf( $dm_overlay, '#%02x%02x%02x' );
	$dm_title_color      = sanitize_hex_color( get_theme_mod( 'charity_donate_modal_title_color', '#1d1d1f' ) );
	$dm_title_font       = charity_sanitize_font_choice( get_theme_mod( 'charity_donate_modal_title_font_family', 'inherit' ) );
	$dm_title_stack      = ( 'inherit' !== $dm_title_font && isset( $fonts[ $dm_title_font ] ) ) ? $fonts[ $dm_title_font ]['stack'] : 'var(--charity-heading-font)';
	$dm_title_weight     = charity_sanitize_font_weight( get_theme_mod( 'charity_donate_modal_title_weight', '700' ) );
	$dm_title_size       = max( 14, min( 40, (int) get_theme_mod( 'charity_donate_modal_title_size', 20 ) ) );
	$dm_subtitle_color   = sanitize_hex_color( get_theme_mod( 'charity_donate_modal_subtitle_color', '#6e6e73' ) );
	$dm_subtitle_size    = max( 10, min( 20, (int) get_theme_mod( 'charity_donate_modal_subtitle_size', 14 ) ) );
	$dm_tile_bg          = sanitize_hex_color( get_theme_mod( 'charity_donate_modal_tile_bg', '#f5f4f0' ) );
	$dm_tile_color       = sanitize_hex_color( get_theme_mod( 'charity_donate_modal_tile_color', '#1d1d1f' ) );
	$dm_tile_border      = sanitize_hex_color( get_theme_mod( 'charity_donate_modal_tile_border', '#e5e7eb' ) );
	$dm_tile_size        = max( 10, min( 24, (int) get_theme_mod( 'charity_donate_modal_tile_size', 15 ) ) );
	$dm_tile_radius      = max( 0, min( 999, (int) get_theme_mod( 'charity_donate_modal_tile_radius', 10 ) ) );
	$dm_input_border     = sanitize_hex_color( get_theme_mod( 'charity_donate_modal_input_border', '#e5e7eb' ) );
	$dm_input_radius     = max( 0, min( 999, (int) get_theme_mod( 'charity_donate_modal_input_radius', 10 ) ) );
	$css .= '--charity-donate-modal-width:' . $dm_width . 'px;';
	$css .= '--charity-donate-modal-bg:' . ($dm_bg ? $dm_bg : '#ffffff') . ';';
	$css .= '--charity-donate-modal-radius:' . $dm_radius . 'px;';
	$css .= '--charity-donate-modal-pad-t:' . $dm_pad['top'] . 'px;';
	$css .= '--charity-donate-modal-pad-r:' . $dm_pad['right'] . 'px;';
	$css .= '--charity-donate-modal-pad-b:' . $dm_pad['bottom'] . 'px;';
	$css .= '--charity-donate-modal-pad-l:' . $dm_pad['left'] . 'px;';
	$css .= '--charity-donate-modal-overlay:rgba(' . implode( ',', $dm_overlay_rgb ) . ',.55);';
	$css .= '--charity-donate-modal-title:' . ($dm_title_color ? $dm_title_color : '#1d1d1f') . ';';
	$css .= '--charity-donate-modal-title-font:' . $dm_title_stack . ';';
	$css .= '--charity-donate-modal-title-weight:' . $dm_title_weight . ';';
	$css .= '--charity-donate-modal-title-size:' . $dm_title_size . 'px;';
	$css .= '--charity-donate-modal-subtitle-color:' . ($dm_subtitle_color ? $dm_subtitle_color : '#6e6e73') . ';';
	$css .= '--charity-donate-modal-subtitle-size:' . $dm_subtitle_size . 'px;';
	$css .= '--charity-donate-modal-tile-bg:' . ($dm_tile_bg ? $dm_tile_bg : '#f5f4f0') . ';';
	$css .= '--charity-donate-modal-tile-color:' . ($dm_tile_color ? $dm_tile_color : '#1d1d1f') . ';';
	$css .= '--charity-donate-modal-tile-border:' . ($dm_tile_border ? $dm_tile_border : '#e5e7eb') . ';';
	$css .= '--charity-donate-modal-tile-size:' . $dm_tile_size . 'px;';
	$css .= '--charity-donate-modal-tile-radius:' . $dm_tile_radius . 'px;';
	$css .= '--charity-donate-modal-input-border:' . ($dm_input_border ? $dm_input_border : '#e5e7eb') . ';';
	$css .= '--charity-donate-modal-input-radius:' . $dm_input_radius . 'px;';

	$dm_close_bg    = sanitize_hex_color( get_theme_mod( 'charity_donate_modal_close_bg', '#f5f4f0' ) );
	$dm_close_color = sanitize_hex_color( get_theme_mod( 'charity_donate_modal_close_color', '#1d1d1f' ) );
	$dm_close_size  = max( 24, min( 48, (int) get_theme_mod( 'charity_donate_modal_close_size', 32 ) ) );
	$css .= '--charity-donate-modal-close-bg:' . ($dm_close_bg ? $dm_close_bg : '#f5f4f0') . ';';
	$css .= '--charity-donate-modal-close-color:' . ($dm_close_color ? $dm_close_color : '#1d1d1f') . ';';
	$css .= '--charity-donate-modal-close-size:' . $dm_close_size . 'px;';

	// Impact stats — number/label typography, gap, padding
	$impact_num_font = charity_sanitize_font_choice(get_theme_mod('charity_impact_number_font', 'inherit'));
	$impact_num_stack = ('inherit' !== $impact_num_font && isset($fonts[$impact_num_font])) ? $fonts[$impact_num_font]['stack'] : 'var(--charity-heading-font)';
	$impact_num_weight = charity_sanitize_font_weight(get_theme_mod('charity_impact_number_weight', '700'));
	$impact_num_size = max(18, min(56, (int) get_theme_mod('charity_impact_number_size', 32)));
	$impact_lbl_font = charity_sanitize_font_choice(get_theme_mod('charity_impact_label_font', 'inherit'));
	$impact_lbl_stack = ('inherit' !== $impact_lbl_font && isset($fonts[$impact_lbl_font])) ? $fonts[$impact_lbl_font]['stack'] : 'var(--charity-body-font)';
	$impact_lbl_size = max(10, min(20, (int) get_theme_mod('charity_impact_label_size', 13)));
	$impact_lbl_color = sanitize_hex_color(get_theme_mod('charity_impact_label_color', ''));
	$impact_gap = max(12, min(80, (int) get_theme_mod('charity_impact_gap', 40)));
	$impact_pad = charity_get_dimensions('charity_impact_padding', array('top' => 28, 'right' => 20, 'bottom' => 28, 'left' => 20));
	$css .= '--charity-impact-number-font:' . $impact_num_stack . ';';
	$css .= '--charity-impact-number-weight:' . $impact_num_weight . ';';
	$css .= '--charity-impact-number-size:' . $impact_num_size . 'px;';
	$css .= '--charity-impact-label-font:' . $impact_lbl_stack . ';';
	$css .= '--charity-impact-label-size:' . $impact_lbl_size . 'px;';
	$css .= '--charity-impact-label-color:' . ($impact_lbl_color ? $impact_lbl_color : 'inherit') . ';';
	$css .= '--charity-impact-label-opacity:' . ($impact_lbl_color ? '1' : '.85') . ';';
	$css .= '--charity-impact-gap:' . $impact_gap . 'px;';
	$css .= '--charity-impact-pad-t:' . $impact_pad['top'] . 'px;';
	$css .= '--charity-impact-pad-r:' . $impact_pad['right'] . 'px;';
	$css .= '--charity-impact-pad-b:' . $impact_pad['bottom'] . 'px;';
	$css .= '--charity-impact-pad-l:' . $impact_pad['left'] . 'px;';

	// Urgent banner — typography, padding
	$urgent_font = charity_sanitize_font_choice(get_theme_mod('charity_urgent_font_family', 'inherit'));
	$urgent_stack = ('inherit' !== $urgent_font && isset($fonts[$urgent_font])) ? $fonts[$urgent_font]['stack'] : 'var(--charity-body-font)';
	$urgent_weight = charity_sanitize_font_weight(get_theme_mod('charity_urgent_font_weight', '500'));
	$urgent_size = max(12, min(20, (int) get_theme_mod('charity_urgent_font_size', 15)));
	$urgent_pad = charity_get_dimensions('charity_urgent_padding', array('top' => 10, 'right' => 20, 'bottom' => 10, 'left' => 20));
	$css .= '--charity-urgent-font:' . $urgent_stack . ';';
	$css .= '--charity-urgent-weight:' . $urgent_weight . ';';
	$css .= '--charity-urgent-size:' . $urgent_size . 'px;';
	$css .= '--charity-urgent-pad-t:' . $urgent_pad['top'] . 'px;';
	$css .= '--charity-urgent-pad-r:' . $urgent_pad['right'] . 'px;';
	$css .= '--charity-urgent-pad-b:' . $urgent_pad['bottom'] . 'px;';
	$css .= '--charity-urgent-pad-l:' . $urgent_pad['left'] . 'px;';

	// Footer Trust & Credibility block
	$ft_trust_bg = sanitize_hex_color(get_theme_mod('charity_footer_trust_bg', ''));
	$ft_trust_font = charity_sanitize_font_choice(get_theme_mod('charity_footer_trust_font', 'inherit'));
	$ft_trust_stack = ('inherit' !== $ft_trust_font && isset($fonts[$ft_trust_font])) ? $fonts[$ft_trust_font]['stack'] : 'var(--charity-body-font)';
	$ft_trust_reg_weight = charity_sanitize_font_weight(get_theme_mod('charity_footer_trust_reg_weight', '600'));
	$ft_trust_reg_size = max(10, min(24, (int) get_theme_mod('charity_footer_trust_reg_size', 14)));
	$ft_trust_reg_color = sanitize_hex_color(get_theme_mod('charity_footer_trust_reg_color', ''));
	$ft_trust_disc_size = max(10, min(20, (int) get_theme_mod('charity_footer_trust_disclaimer_size', 13)));
	$ft_trust_disc_color = sanitize_hex_color(get_theme_mod('charity_footer_trust_disclaimer_color', ''));
	$ft_trust_seal_size = max(32, min(120, (int) get_theme_mod('charity_footer_trust_seal_size', 56)));
	$ft_trust_gap = max(4, min(40, (int) get_theme_mod('charity_footer_trust_gap', 16)));
	$ft_trust_pad = charity_get_dimensions('charity_footer_trust_padding', array('top' => 20, 'right' => 0, 'bottom' => 20, 'left' => 0));
	$ft_trust_divider_color = sanitize_hex_color(get_theme_mod('charity_footer_trust_divider_color', ''));
	$css .= '--charity-ft-trust-bg:' . ($ft_trust_bg ? $ft_trust_bg : 'transparent') . ';';
	$css .= '--charity-ft-trust-font:' . $ft_trust_stack . ';';
	$css .= '--charity-ft-trust-reg-weight:' . $ft_trust_reg_weight . ';';
	$css .= '--charity-ft-trust-reg-size:' . $ft_trust_reg_size . 'px;';
	$css .= '--charity-ft-trust-reg-color:' . ($ft_trust_reg_color ? $ft_trust_reg_color : 'inherit') . ';';
	$css .= '--charity-ft-trust-disc-size:' . $ft_trust_disc_size . 'px;';
	$css .= '--charity-ft-trust-disc-color:' . ($ft_trust_disc_color ? $ft_trust_disc_color : 'inherit') . ';';
	$css .= '--charity-ft-trust-disc-opacity:' . ($ft_trust_disc_color ? '1' : '.8') . ';';
	$css .= '--charity-ft-trust-seal-size:' . $ft_trust_seal_size . 'px;';
	$css .= '--charity-ft-trust-gap:' . $ft_trust_gap . 'px;';
	$css .= '--charity-ft-trust-pad-t:' . $ft_trust_pad['top'] . 'px;';
	$css .= '--charity-ft-trust-pad-r:' . $ft_trust_pad['right'] . 'px;';
	$css .= '--charity-ft-trust-pad-b:' . $ft_trust_pad['bottom'] . 'px;';
	$css .= '--charity-ft-trust-pad-l:' . $ft_trust_pad['left'] . 'px;';
	$css .= '--charity-ft-trust-divider-color:' . ($ft_trust_divider_color ? $ft_trust_divider_color : 'rgba(255,255,255,.15)') . ';';

	// Footer — base font, section padding/gap, per-part font family/weight
	$ft_font = charity_sanitize_font_choice(get_theme_mod('charity_footer_font', 'inherit'));
	$ft_stack = ('inherit' !== $ft_font && isset($fonts[$ft_font])) ? $fonts[$ft_font]['stack'] : 'var(--charity-body-font)';
	$ft_pad_top = max(0, min(200, (int) get_theme_mod('charity_footer_pad_top', 88)));
	$ft_pad_bottom = max(0, min(100, (int) get_theme_mod('charity_footer_pad_bottom', 20)));
	$ft_gap = max(0, min(100, (int) get_theme_mod('charity_footer_gap', 40)));
	$ft_logo_font = charity_sanitize_font_choice(get_theme_mod('charity_footer_logo_font', 'inherit'));
	$ft_logo_stack = ('inherit' !== $ft_logo_font && isset($fonts[$ft_logo_font])) ? $fonts[$ft_logo_font]['stack'] : 'var(--charity-heading-font)';
	$ft_logo_weight = charity_sanitize_font_weight(get_theme_mod('charity_footer_logo_weight', '500'));
	$ft_tagline_font = charity_sanitize_font_choice(get_theme_mod('charity_footer_tagline_font', 'inherit'));
	$ft_tagline_stack = ('inherit' !== $ft_tagline_font && isset($fonts[$ft_tagline_font])) ? $fonts[$ft_tagline_font]['stack'] : 'var(--charity-footer-font, var(--charity-body-font))';
	$ft_tagline_weight = charity_sanitize_font_weight(get_theme_mod('charity_footer_tagline_weight', '400'));
	$ft_col_title_font = charity_sanitize_font_choice(get_theme_mod('charity_footer_col_title_font', 'inherit'));
	$ft_col_title_stack = ('inherit' !== $ft_col_title_font && isset($fonts[$ft_col_title_font])) ? $fonts[$ft_col_title_font]['stack'] : 'var(--charity-footer-font, var(--charity-body-font))';
	$ft_col_title_weight = charity_sanitize_font_weight(get_theme_mod('charity_footer_col_title_weight', '600'));
	$ft_menu_font = charity_sanitize_font_choice(get_theme_mod('charity_footer_menu_font', 'inherit'));
	$ft_menu_stack = ('inherit' !== $ft_menu_font && isset($fonts[$ft_menu_font])) ? $fonts[$ft_menu_font]['stack'] : 'var(--charity-footer-font, var(--charity-body-font))';
	$ft_menu_weight = charity_sanitize_font_weight(get_theme_mod('charity_footer_menu_weight', '600'));
	$ft_bottom_font = charity_sanitize_font_choice(get_theme_mod('charity_footer_bottom_font', 'inherit'));
	$ft_bottom_stack = ('inherit' !== $ft_bottom_font && isset($fonts[$ft_bottom_font])) ? $fonts[$ft_bottom_font]['stack'] : 'var(--charity-footer-font, var(--charity-body-font))';
	$css .= '--charity-footer-font:' . $ft_stack . ';';
	$css .= '--charity-ft-pad-top:' . $ft_pad_top . 'px;';
	$css .= '--charity-ft-pad-bottom:' . $ft_pad_bottom . 'px;';
	$css .= '--charity-ft-gap:' . $ft_gap . 'px;';
	$css .= '--charity-ft-logo-font:' . $ft_logo_stack . ';';
	$css .= '--charity-ft-logo-weight:' . $ft_logo_weight . ';';
	$css .= '--charity-ft-tagline-font:' . $ft_tagline_stack . ';';
	$css .= '--charity-ft-tagline-weight:' . $ft_tagline_weight . ';';
	$css .= '--charity-ft-col-title-font:' . $ft_col_title_stack . ';';
	$css .= '--charity-ft-col-title-weight:' . $ft_col_title_weight . ';';
	$css .= '--charity-ft-menu-font:' . $ft_menu_stack . ';';
	$css .= '--charity-ft-menu-weight:' . $ft_menu_weight . ';';
	$css .= '--charity-ft-bottom-font:' . $ft_bottom_stack . ';';

	$css .= '}';

	return $css;
}

/**
 * Enqueue scripts and styles, including Customizer-selected Google Fonts.
 *
 * NOTE: This function is declared exactly ONCE. Do not paste a second copy
 * below it — that causes a "Cannot redeclare" fatal error.
 */
if (!function_exists('charity_assets')) {
	function charity_assets()
	{

		$fonts = charity_font_choices();
		$body = get_theme_mod('charity_body_font', 'lora');
		$heading = get_theme_mod('charity_heading_font', 'poppins');
		$nav = get_theme_mod('charity_nav_font_family', 'inherit');
		$cta = get_theme_mod('charity_header_cta_font_family', 'open-sans');

		// Only load the webfont stylesheet if a non-system font was actually
		// selected somewhere. Self-hosted (see assets/fonts + assets/css/fonts.css,
		// generated by fetch-fonts.mjs) — not loaded from fonts.googleapis.com,
		// so font rendering no longer depends on reaching Google's CDN. Each
		// @font-face still declares its own unicode-range, so the browser only
		// downloads the specific weight/subset files actually used on the page.
		$needs_webfont = false;
		foreach (array($body, $heading, $nav, $cta) as $key) {
			if (isset($fonts[$key]) && !empty($fonts[$key]['google'])) {
				$needs_webfont = true;
				break;
			}
		}

		if ($needs_webfont) {
			$charity_fonts_css = CHARITY_THEME_DIR . '/assets/css/fonts.css';
			wp_enqueue_style(
				'charity-fonts',
				CHARITY_ASSETS_URI . '/css/fonts.css',
				array(),
				file_exists($charity_fonts_css) ? filemtime($charity_fonts_css) : CHARITY_VERSION
			);
		}

		wp_enqueue_style(
			'charity-style',
			get_stylesheet_uri(),
			array(),
			CHARITY_VERSION
		);

		$charity_main_css = CHARITY_THEME_DIR . '/assets/css/main.css';
		wp_enqueue_style(
			'charity-main-css',
			CHARITY_ASSETS_URI . '/css/main.css',
			array('charity-style'),
			file_exists($charity_main_css) ? filemtime($charity_main_css) : CHARITY_VERSION
		);

		// Apply every Customizer choice as CSS variables. Attached to
		// charity-main-css (not charity-style) so it prints AFTER main.css's
		// own :root defaults — same-specificity :root rules follow source
		// order, so the dynamic values must load last to actually win.
		wp_add_inline_style('charity-main-css', charity_dynamic_css());

		// Blog Archive / Single Post — only where the theme's own fallback
		// templates can actually render (a published Theme Builder template
		// takes over instead when one exists, same rule as Header/Footer;
		// this stays harmless dead weight on those pages otherwise).
		if (is_home() || is_archive() || is_singular('post')) {
			$blog_archive_css = get_template_directory() . '/assets/css/blog-archive.css';
			wp_enqueue_style(
				'charity-blog-archive',
				get_template_directory_uri() . '/assets/css/blog-archive.css',
				array('charity-style'),
				file_exists($blog_archive_css) ? filemtime($blog_archive_css) : CHARITY_VERSION
			);
		}

		// Header Account Button — loaded unconditionally (not just via the
		// Elementor widget's get_style_depends()) since the Customizer-driven
		// default header (template-parts/header-default.php) uses the same
		// markup/classes without ever going through Elementor.
		$header_account_css = get_template_directory() . '/assets/css/header-account.css';
		wp_enqueue_style(
			'charity-header-account',
			get_template_directory_uri() . '/assets/css/header-account.css',
			array(),
			file_exists($header_account_css) ? filemtime($header_account_css) : CHARITY_VERSION
		);

		// Fundraising — donate button, impact stats bar, urgent banner.
		// Loaded unconditionally: the urgent banner and impact stats bar
		// both render from header.php itself, before any Theme Builder
		// override point, so they can appear on every page.
		$fundraising_css = get_template_directory() . '/assets/css/fundraising.css';
		wp_enqueue_style(
			'charity-fundraising',
			get_template_directory_uri() . '/assets/css/fundraising.css',
			array('charity-style'),
			file_exists($fundraising_css) ? filemtime($fundraising_css) : CHARITY_VERSION
		);

		// Campaign archive/single templates — the Campaign Card/Grid Elementor
		// widgets load this same handle themselves via get_style_depends(),
		// so it's only conditional here for the plain (non-Elementor) pages.
		if (is_post_type_archive('charity_campaign') || is_singular('charity_campaign')) {
			$campaigns_css = get_template_directory() . '/assets/css/campaigns.css';
			wp_enqueue_style(
				'charity-campaigns',
				get_template_directory_uri() . '/assets/css/campaigns.css',
				array('charity-style'),
				file_exists($campaigns_css) ? filemtime($campaigns_css) : CHARITY_VERSION
			);
		}

		// Event archive/single templates — same pattern as Campaigns above.
		if (is_post_type_archive('charity_event') || is_singular('charity_event')) {
			$events_css = get_template_directory() . '/assets/css/events.css';
			wp_enqueue_style(
				'charity-events',
				get_template_directory_uri() . '/assets/css/events.css',
				array('charity-style'),
				file_exists($events_css) ? filemtime($events_css) : CHARITY_VERSION
			);
		}

		wp_enqueue_script(
			'charity-main',
			get_template_directory_uri() . '/assets/js/main.js',
			array(),
			CHARITY_VERSION,
			true
		);

		if (is_singular() && comments_open() && get_option('thread_comments')) {
			wp_enqueue_script('comment-reply');
		}
	}
}
add_action('wp_enqueue_scripts', 'charity_assets');

/**
 * Register widget areas.
 */
function charity_widgets()
{
	register_sidebar(
		array(
			'name' => __('Sidebar', 'charity'),
			'id' => 'sidebar-1',
			'description' => __('Main sidebar shown on posts and archives.', 'charity'),
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget' => '</div>',
			'before_title' => '<h3 class="widget-title">',
			'after_title' => '</h3>',
		)
	);

	register_sidebar(
		array(
			'name' => __('Footer', 'charity'),
			'id' => 'footer-1',
			'description' => __('Widgets shown in the footer.', 'charity'),
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget' => '</div>',
			'before_title' => '<h3 class="widget-title">',
			'after_title' => '</h3>',
		)
	);
}
add_action('widgets_init', 'charity_widgets');




/**
 * Load theme includes.
 */
require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/fundraising.php';
require_once get_template_directory() . '/inc/campaigns.php';
require_once get_template_directory() . '/inc/campaigns-admin.php';
require_once get_template_directory() . '/inc/events.php';
require_once get_template_directory() . '/inc/donations.php';
require_once get_template_directory() . '/inc/donations-admin.php';
require_once get_template_directory() . '/inc/donation-form-settings.php';
require_once get_template_directory() . '/inc/donors-admin.php';
require_once get_template_directory() . '/inc/volunteers.php';
require_once get_template_directory() . '/inc/volunteers-ajax.php';
require_once get_template_directory() . '/inc/volunteers-admin.php';
require_once get_template_directory() . '/inc/structured-data.php';
require_once get_template_directory() . '/inc/asset-delivery.php';
require_once get_template_directory() . '/inc/elementor.php';
require_once get_template_directory() . '/inc/admin-dashboard.php';
require_once get_template_directory() . '/inc/admin-accent.php';
require_once get_template_directory() . '/inc/required-plugins.php';
require_once get_template_directory() . '/inc/theme-builder.php';
require_once get_template_directory() . '/inc/demo-import.php';
require_once get_template_directory() . '/inc/elementor-fixes.php';


/**
 * Elementor widgets + account/checkout wiring
 */
require_once get_template_directory() . '/inc/elementor-registry.php';
require_once get_template_directory() . '/inc/product-render.php';
require_once get_template_directory() . '/inc/product.php';
require_once get_template_directory() . '/inc/product-grid-render.php';
require_once get_template_directory() . '/inc/cart-render.php';
require_once get_template_directory() . '/inc/cart.php';
require_once get_template_directory() . '/inc/checkout-render.php';
require_once get_template_directory() . '/inc/checkout.php';
require_once get_template_directory() . '/inc/my-account-render.php';
require_once get_template_directory() . '/inc/my-account.php';
require_once get_template_directory() . '/inc/google-auth.php';
require_once get_template_directory() . '/inc/two-factor-auth.php';
require_once get_template_directory() . '/inc/email-verification.php';
require_once get_template_directory() . '/inc/widget-manager-admin.php';
require_once get_template_directory() . '/inc/archive-search-404.php';
require_once get_template_directory() . '/inc/contact-submissions.php';
require_once get_template_directory() . '/inc/contact-ajax.php';