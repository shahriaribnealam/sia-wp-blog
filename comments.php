<?php
/**
 * Comments.
 *
 * @package SIA_Blog
 */

if ( post_password_required() ) {
	return;
}
$sia_count = get_comments_number();
?>
<section id="comments" class="card comments-area">
	<?php
	if ( $sia_count ) {
		/* translators: %s: number of comments */
		sia_section_title( sprintf( _n( '%s Response', '%s Responses', $sia_count, 'sia-blog' ), number_format_i18n( $sia_count ) ), 'h2' );
	} else {
		sia_section_title( sia_opt( 'no_comments_text' ), 'h2' );
	}
	?>

	<?php if ( have_comments() ) : ?>
		<ol class="comment-list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 42,
				)
			);
			?>
		</ol>
		<?php the_comments_pagination(); ?>
	<?php endif; ?>

	<?php if ( comments_open() ) : ?>
		<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<?php $sia_open = isset( $_GET['replytocom'] ); ?>
		<button type="button" class="btn btn-block comment-open"<?php echo $sia_open ? ' hidden' : ''; ?> aria-controls="respond-wrap" aria-expanded="<?php echo $sia_open ? 'true' : 'false'; ?>"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i> <?php echo esc_html( sia_opt( 'comment_button_text' ) ); ?></button>
		<div id="respond-wrap"<?php echo $sia_open ? '' : ' hidden'; ?>>
			<?php
			comment_form(
				array(
					'title_reply_before' => '<h3 id="reply-title" class="comment-reply-title">',
					'title_reply_after'  => '</h3>',
					'class_submit'       => 'btn',
				)
			);
			?>
		</div>
	<?php else : ?>
		<p class="no-comments"><?php esc_html_e( 'Comments are closed.', 'sia-blog' ); ?></p>
	<?php endif; ?>
</section>
