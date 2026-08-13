<?php
/**
 * The template for displaying comments.
 *
 * @package Charity
 */

if ( post_password_required() ) {
	return;
}
?>

<div id="comments" class="comments-area">

	<?php if ( have_comments() ) : ?>
		<h2 class="comments-title">
			<?php
			$charity_comment_count = get_comments_number();
			if ( 1 === (int) $charity_comment_count ) {
				esc_html_e( 'One comment', 'charity' );
			} else {
				printf(
					/* translators: %s: comment count. */
					esc_html( _n( '%s comment', '%s comments', $charity_comment_count, 'charity' ) ),
					esc_html( number_format_i18n( $charity_comment_count ) )
				);
			}
			?>
		</h2>

		<ol class="comment-list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 48,
				)
			);
			?>
		</ol>

		<?php
		the_comments_navigation();

		if ( ! comments_open() ) :
			?>
			<p class="no-comments"><?php esc_html_e( 'Comments are closed.', 'charity' ); ?></p>
			<?php
		endif;

	endif;

	comment_form();
	?>

</div><!-- #comments -->
