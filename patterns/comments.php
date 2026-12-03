<?php
/**
 * Title: Article Comments
 * Slug: spotlight-theme-2026/comments
 * Categories: spotlight
 * Keywords: comments, discussion, replies, reply form
 * Description: single.html's comments section — approved comments (threaded) and the reply form, below the article navigation.
 * Inserter: false
 * Block Types: core/comments
 * Template Types: single
 *
 * @package spotlight-theme-2026
 *
 * Restores comments to articles (ZEN-72); they were left out of the
 * redesign (LS-1728). No Figma frame exists, so the title reuses the
 * section-header heading styles and the form fields mirror the
 * newsletter field (assets/css/comments.css). Order, threading, paging
 * and moderation follow Settings → Discussion.
 */

?>
<!-- wp:comments {"className":"article-comments","style":{"spacing":{"margin":{"top":"var:preset|spacing|50"}}}} -->
<div class="wp-block-comments article-comments" style="margin-top:var(--wp--preset--spacing--50)">
	<!-- wp:comments-title {"showPostTitle":false,"level":2,"textColor":"accent-500","fontSize":"500","style":{"typography":{"fontWeight":"var(--wp--custom--font-weight--medium)","lineHeight":"var(--wp--custom--line-height--heading)","letterSpacing":"0.3px"}}} /-->

	<!-- wp:comment-template {"className":"article-comments__list"} -->
		<!-- wp:group {"className":"article-comments__item","style":{"spacing":{"blockGap":"var:preset|spacing|10"}},"layout":{"type":"default"}} -->
		<div class="wp-block-group article-comments__item">
			<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|10"}},"layout":{"type":"flex","flexWrap":"wrap","verticalAlignment":"center"}} -->
			<div class="wp-block-group">
				<!-- wp:comment-author-name {"isLink":false,"textColor":"neutral-700","fontSize":"200","style":{"typography":{"fontWeight":"600"}}} /-->

				<!-- wp:comment-date {"isLink":false,"textColor":"neutral-600","fontSize":"200","style":{"typography":{"fontWeight":"600"}}} /-->
			</div>
			<!-- /wp:group -->

			<!-- wp:comment-content {"textColor":"neutral-900","fontSize":"300"} /-->

			<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"flex","flexWrap":"wrap"}} -->
			<div class="wp-block-group">
				<!-- wp:comment-reply-link {"fontSize":"100"} /-->

				<!-- wp:comment-edit-link {"fontSize":"100"} /-->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:group -->
	<!-- /wp:comment-template -->

	<!-- wp:comments-pagination {"layout":{"type":"flex","justifyContent":"space-between"}} -->
		<!-- wp:comments-pagination-previous /-->

		<!-- wp:comments-pagination-numbers /-->

		<!-- wp:comments-pagination-next /-->
	<!-- /wp:comments-pagination -->

	<!-- wp:post-comments-form {"className":"article-comments__form"} /-->
</div>
<!-- /wp:comments -->
