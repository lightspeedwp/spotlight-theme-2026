<?php
/**
 * Title: Article Header
 * Slug: spotlight-theme-2026/article-header
 * Categories: spotlight
 * Keywords: single post, article, header, hero, badge, byline, featured image
 * Description: single.html's full-width intro section — badge + category, title, author/article-type/date meta row, and featured image with caption.
 * Inserter: true
 * Template Types: single
 *
 * @package spotlight-theme-2026
 *
 * Self-contained singular-post context (post-title/post-terms/post-author/
 * post-date/post-featured-image all resolve against the currently queried
 * post directly, not a query loop) — safe to reference via wp:pattern from
 * single.html, unlike story-card's query-loop case.
 *
 * Badge reused via require() (this is a .php pattern, unlike single.html
 * itself) instead of duplicated raw markup. It's conditional on the post's
 * special_project term (renders nothing if unset) and independent of the
 * plain-text category label beside it — same dual-label convention used
 * on story-card.php/story-card-editorial.php.
 *
 * The small text below the author name is the post's ACF "Article Type"
 * field (article_type, confirmed with Zared 2026-10-16), read through a
 * core Block Binding (acf/field), not hardcoded. A post with no type, or
 * ACF inactive, renders an empty paragraph that article-header.css hides.
 * The field is a checkbox, so a post with both types shows them comma-joined.
 *
 * Meta row's border and the featured image's radius are real CSS
 * (assets/css/article-header.css), not block style attributes — same
 * fix as republish-notice.php/newsletter-signup.php for borders, and
 * post-featured-image's own border support being unavailable as an
 * attribute (see story-card-editorial.php).
 *
 * Featured image uses the same fixed 3/2 ratio as the story cards
 * (block aspectRatio attribute), so a 3:2 upload shows uncropped in both
 * places. Client request on ZEN-64, replacing Figma's 550px height.
 *
 * Image caption comes from the attachment's own Caption field, not alt
 * text (alt is accessibility-only, not editorial copy) — appended via
 * spotlight_theme_2026_add_article_header_image_caption() in
 * functions.php, since core/post-featured-image has no native caption
 * display. Renders nothing until an editor fills that field in.
 */

?>
<!-- wp:group {"className":"article-header","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
<div class="wp-block-group article-header" style="margin-bottom:var(--wp--preset--spacing--40)">
	<!-- wp:group {"className":"article-header__intro","style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"default"}} -->
	<div class="wp-block-group article-header__intro">
		<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|50"}}},"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
		<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--50)">
<?php require __DIR__ . '/spotlight-badge.php'; ?>

			<!-- wp:post-terms {"term":"category","className":"is-style-card-links","textColor":"brand-500","fontSize":"200","style":{"typography":{"fontWeight":"600","textTransform":"uppercase","letterSpacing":"0.5px"},"elements":{"link":{"color":{"text":"var:preset|color|brand-500"},"typography":{"textDecoration":"none"}}}}} /-->
		</div>
		<!-- /wp:group -->

		<!-- wp:post-title {"level":1,"textColor":"surface-dark-inner","fontSize":"600","style":{"typography":{"fontWeight":"600","lineHeight":"var:custom|line-height|heading","letterSpacing":"0.5px"}}} /-->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"article-header__meta","style":{"spacing":{"padding":{"top":"var:preset|spacing|20","bottom":"var:preset|spacing|20"},"margin":{"top":"var:preset|spacing|20"}}},"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"center"}} -->
	<div class="wp-block-group article-header__meta" style="margin-top:var(--wp--preset--spacing--20);padding-top:var(--wp--preset--spacing--20);padding-bottom:var(--wp--preset--spacing--20)">
		<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|5"}},"layout":{"type":"default"}} -->
		<div class="wp-block-group">
			<!-- wp:post-author {"showAvatar":false,"fontSize":"200","textColor":"neutral-700","style":{"typography":{"fontWeight":"600"}}} /-->

			<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"acf/field","args":{"key":"article_type"}}}},"className":"article-header__section-tag","textColor":"brand-500","fontSize":"100","style":{"typography":{"fontWeight":"600","letterSpacing":"0.5px"}}} -->
			<p class="article-header__section-tag has-brand-500-color has-text-color has-100-font-size" style="font-weight:600;letter-spacing:0.5px"></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->

		<!-- wp:post-date {"fontSize":"200","textColor":"neutral-600","style":{"typography":{"fontWeight":"600"}}} /-->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"article-header__media","style":{"spacing":{"blockGap":"var:preset|spacing|10","margin":{"top":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
	<div class="wp-block-group article-header__media" style="margin-top:var(--wp--preset--spacing--40)">
		<!-- wp:post-featured-image {"className":"article-header__featured-image","isLink":false,"aspectRatio":"3/2","scale":"cover"} /-->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
