<?php
/**
 * The header — opens the document and renders the site header.
 *
 * The actual header markup lives in template-parts/header-default.php so
 * that Elementor Pro's Theme Builder can replace it via charity_render_header().
 *
 * @package Charity
 */

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#content">
	<?php esc_html_e( 'Skip to content', 'charity' ); ?>
</a>

<?php charity_render_urgent_banner(); ?>
<?php charity_render_header(); ?>
<?php charity_render_impact_stats(); ?>

<div id="content" class="site-content-wrapper">
