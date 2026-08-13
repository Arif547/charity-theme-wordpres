<?php
/**
 * The footer — renders the site footer and closes the document.
 *
 * The actual footer markup lives in template-parts/footer-default.php so
 * that Elementor Pro's Theme Builder can replace it via charity_render_footer().
 *
 * @package Charity
 */

?>
</div><!-- .site-content-wrapper -->

<?php charity_render_footer(); ?>

<?php wp_footer(); ?>
</body>
</html>
