<?php
/**
 * Spotlight Theme 2026 functions and definitions.
 *
 * @package spotlight-theme-2026
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sets up theme supports.
 */
function spotlight_theme_2026_setup() {
	// Make theme available for translation.
	load_theme_textdomain( 'spotlight-theme-2026', get_template_directory() . '/languages' );

	// Add support for block styles.
	add_theme_support( 'wp-block-styles' );

	// Add support for editor styles.
	add_theme_support( 'editor-styles' );

	// Enqueue editor styles.
	add_editor_style( 'style.css' );

	// Add support for a custom logo in the header/footer wp:site-logo blocks.
	// No width/height constraints here — each wp:site-logo instance is sized
	// directly in its own pattern markup instead.
	add_theme_support( 'custom-logo' );

	// Pages don't have excerpt support by default. page-intro-banner.php uses
	// core/post-excerpt for its intro copy so editors can write dedicated,
	// separate intro text per page; without this, the Excerpt field never
	// appears in the editor and the block silently falls back to
	// auto-generated content trimmed from the page body.
	add_post_type_support( 'page', 'excerpt' );
}
add_action( 'after_setup_theme', 'spotlight_theme_2026_setup' );

/**
 * Registers the theme's block pattern category.
 *
 * Guarded against an already-registered "spotlight" slug — registering a
 * duplicate category name triggers a PHP notice, and another plugin or a
 * future centralized registration could plausibly claim the same slug.
 */
function spotlight_theme_2026_register_pattern_categories() {
	if ( WP_Block_Pattern_Categories_Registry::get_instance()->is_registered( 'spotlight' ) ) {
		return;
	}

	register_block_pattern_category(
		'spotlight',
		array( 'label' => __( 'Spotlight', 'spotlight-theme-2026' ) )
	);
}
add_action( 'init', 'spotlight_theme_2026_register_pattern_categories' );

/**
 * Resolves the "featured" tag's real term ID into the Hero Lead Story
 * pattern's query at render time.
 *
 * The core/query block's taxQuery attribute only accepts numeric term IDs,
 * never slugs, and the "featured" tag's ID isn't known when the pattern file is
 * authored (it varies per install and doesn't exist until an editor
 * creates it). This filter looks the ID up by slug just before the block
 * renders, so patterns/hero-lead-story.php can stay portable and
 * slug-based instead of hardcoding an ID.
 *
 * If the "featured" tag doesn't exist yet (a fresh install, or before an
 * editor has tagged anything), the query is forced to return zero results
 * rather than left unfiltered — otherwise the hero would silently show the
 * latest post as if it were featured, which is incorrect on every install
 * until the tag is actually created and used.
 *
 * @param array $parsed_block The block being rendered.
 * @return array
 */
function spotlight_theme_2026_resolve_hero_featured_tag( $parsed_block ) {
	if (
		'core/query' !== $parsed_block['blockName']
		|| 'spotlight/hero-lead-story' !== ( $parsed_block['attrs']['namespace'] ?? '' )
	) {
		return $parsed_block;
	}

	$featured_tag = get_term_by( 'slug', 'featured', 'post_tag' );

	// A term ID of 0 never matches a real term, forcing zero results instead
	// of an unfiltered (and therefore incorrectly "featured") query.
	$parsed_block['attrs']['query']['taxQuery'] = array(
		'post_tag' => array( $featured_tag instanceof WP_Term ? $featured_tag->term_id : 0 ),
	);

	return $parsed_block;
}
add_filter( 'render_block_data', 'spotlight_theme_2026_resolve_hero_featured_tag' );

/**
 * Resolves a "{taxonomy}/{slug}" pair encoded in a query block's namespace
 * (e.g. "spotlight/term-query/category/perspectives") into a real term ID,
 * queued for spotlight_theme_2026_apply_term_query_tax_query() via a
 * global — same relay technique as the taxonomy-wide query below.
 *
 * Setting attrs.query.taxQuery directly here (WP's native taxQuery
 * mapping) resolves correctly but never reaches the real query for a
 * block living in a template rather than a fresh pattern — confirmed via
 * debug output, hence the relay.
 *
 * @param array $parsed_block The block being rendered.
 * @return array
 */
function spotlight_theme_2026_resolve_term_query_namespace( $parsed_block ) {
	if ( 'core/query' !== $parsed_block['blockName'] ) {
		return $parsed_block;
	}

	$namespace = $parsed_block['attrs']['namespace'] ?? '';
	$prefix    = 'spotlight/term-query/';

	if ( ! str_starts_with( $namespace, $prefix ) ) {
		$GLOBALS['spotlight_pending_term_query'] = null;
		return $parsed_block;
	}

	list( $taxonomy, $slug ) = array_pad( explode( '/', substr( $namespace, strlen( $prefix ) ), 2 ), 2, '' );
	$term                    = taxonomy_exists( $taxonomy ) ? get_term_by( 'slug', $slug, $taxonomy ) : false;

	$GLOBALS['spotlight_pending_term_query'] = array(
		'taxonomy' => $taxonomy,
		'term_id'  => $term instanceof WP_Term ? $term->term_id : 0,
	);

	return $parsed_block;
}
add_filter( 'render_block_data', 'spotlight_theme_2026_resolve_term_query_namespace' );

/**
 * Applies the taxonomy/term ID queued by
 * spotlight_theme_2026_resolve_term_query_namespace() to the real
 * tax_query. A term ID of 0 (term not found) forces zero results instead
 * of an unfiltered query.
 *
 * @param array    $query WP_Query args being built for this query loop.
 * @param WP_Block $block The query loop block instance.
 * @return array
 */
function spotlight_theme_2026_apply_term_query_tax_query( $query, $block ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $block is part of the query_loop_block_query_vars filter signature.
	$pending = $GLOBALS['spotlight_pending_term_query'] ?? null;

	if ( null === $pending ) {
		return $query;
	}

	$query['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- scoped to a single term on the Query Loop block.
		array(
			'taxonomy' => $pending['taxonomy'],
			'field'    => 'term_id',
			'terms'    => array( $pending['term_id'] ),
		),
	);

	return $query;
}
add_filter( 'query_loop_block_query_vars', 'spotlight_theme_2026_apply_term_query_tax_query', 10, 2 );

/**
 * Reads a taxonomy-wide query namespace off a core/query block and hands
 * it off to spotlight_theme_2026_apply_taxonomy_query_tax_query() via a
 * plain global.
 *
 * A query using this mechanism sets its own "namespace" attribute to
 * "spotlight/taxonomy-query/{taxonomy-slug}" (e.g.
 * "spotlight/taxonomy-query/special_project") — matches ANY post with at
 * least one term in that taxonomy, since Special Projects membership is
 * one term per post, picked freely by editors, not a single fixed term
 * (unlike spotlight_theme_2026_resolve_term_query_namespace() above).
 *
 * Two real constraints forced the global-relay approach over the more
 * obvious options, both confirmed by direct testing rather than assumed:
 * 1. core/query's native taxQuery -> tax_query mapping
 *    (block_core_query_build_tax_query()) only honors taxonomies
 *    registered with show_in_rest=true — special_project deliberately
 *    ships with show_in_rest=false (its own native Gutenberg sidebar
 *    panel would let editors multi-select terms there, bypassing the ACF
 *    Radio Buttons field that's meant to be the only way to set it — see
 *    the "Special Project" ACF field group). Setting attrs.query.taxQuery
 *    here would simply be dropped for this taxonomy.
 * 2. Stashing an extra key on the query attribute itself (e.g.
 *    attrs.query.spotlightTaxonomy) to read back later in
 *    query_loop_block_query_vars doesn't survive either — WP_Block's own
 *    attribute preparation strips it before it reaches that hook's
 *    $block->context['query'], confirmed empirically (logged the stashed
 *    key vanishing between the two hooks).
 *
 * The global works because block rendering is synchronous and
 * depth-first: this core/query block's render_block_data fires, then its
 * own descendant post-template's (and query-no-results') calls to
 * query_loop_block_query_vars fire immediately after, before any other
 * top-level query block starts rendering. Every core/query block (not
 * just ones using this namespace) resets the global, so a later
 * non-matching query block can never read a stale value left by an
 * earlier one.
 *
 * @param array $parsed_block The block being rendered.
 * @return array
 */
function spotlight_theme_2026_resolve_taxonomy_query_namespace( $parsed_block ) {
	if ( 'core/query' !== $parsed_block['blockName'] ) {
		return $parsed_block;
	}

	$namespace = $parsed_block['attrs']['namespace'] ?? '';
	$prefix    = 'spotlight/taxonomy-query/';

	$GLOBALS['spotlight_pending_taxonomy_query'] = str_starts_with( $namespace, $prefix )
		? substr( $namespace, strlen( $prefix ) )
		: null;

	return $parsed_block;
}
add_filter( 'render_block_data', 'spotlight_theme_2026_resolve_taxonomy_query_namespace' );

/**
 * Applies the taxonomy queued by
 * spotlight_theme_2026_resolve_taxonomy_query_namespace() directly to
 * WP_Query's tax_query, once WP_Query's real args are being assembled.
 *
 * Uses operator "EXISTS" — matches any post with at least one term in the
 * taxonomy, without fetching every term ID first (a taxonomy with no
 * terms yet naturally matches zero posts, no explicit fallback needed).
 *
 * @param array    $query WP_Query args being built for this query loop.
 * @param WP_Block $block The query loop block instance.
 * @return array
 */
function spotlight_theme_2026_apply_taxonomy_query_tax_query( $query, $block ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $block is part of the query_loop_block_query_vars filter signature.
	$taxonomy = $GLOBALS['spotlight_pending_taxonomy_query'] ?? null;

	if ( ! $taxonomy ) {
		return $query;
	}

	$query['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- matches posts that have any term in the queued taxonomy (EXISTS); only runs for the query block that opted in via its namespace.
		array(
			'taxonomy' => $taxonomy,
			'operator' => 'EXISTS',
		),
	);

	return $query;
}
add_filter( 'query_loop_block_query_vars', 'spotlight_theme_2026_apply_taxonomy_query_tax_query', 10, 2 );

/**
 * Decides which posts each homepage section shows, so no post appears twice
 * on the homepage (LS-4851, client request on ZEN-64).
 *
 * Priority: hero → Special Projects → Perspectives → Latest News; each
 * section skips what a higher one already shows. Worked out once per
 * request because the template renders Latest News before the sections
 * it has to skip.
 *
 * - Hero: newest sticky post tagged "featured" (unchanged rule).
 * - Special Projects: newest post of each of the 3 most recently active
 *   sub-projects (special_project terms), never two from the same one.
 * - Perspectives: newest 3 in the Perspectives category (and its children).
 * - Latest News: newest 4 posts, sticky or not.
 *
 * @return array<string, int[]> Post IDs keyed by section.
 */
function spotlight_theme_2026_homepage_sections() {
	static $sections = null;

	if ( null !== $sections ) {
		return $sections;
	}

	$base = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'orderby'             => 'date',
		'order'               => 'DESC',
		'fields'              => 'ids',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);

	$shown    = array();
	$sections = array();

	$featured = get_term_by( 'slug', 'featured', 'post_tag' );
	$sticky   = array_map( 'intval', (array) get_option( 'sticky_posts', array() ) );

	$sections['hero'] = ( $featured instanceof WP_Term && $sticky )
		? get_posts(
			$base + array(
				'post__in'       => $sticky,
				'tag_id'         => $featured->term_id,
				'posts_per_page' => 1,
			)
		)
		: array();

	$shown = $sections['hero'];

	$sections['special-projects'] = array();
	$used_projects                = array();
	// Batches of 50 until three distinct sub-projects are found or posts run out.
	for ( $batch = 1; ; $batch++ ) {
		$candidates = get_posts(
			$base + array(
				'posts_per_page' => 50,
				'paged'          => $batch,
				'post__not_in'   => $shown,
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- posts in any Special Project; batched, stops at three.
					array(
						'taxonomy' => 'special_project',
						'operator' => 'EXISTS',
					),
				),
			)
		);
		foreach ( $candidates as $post_id ) {
			$projects = wp_get_post_terms( $post_id, 'special_project', array( 'fields' => 'ids' ) );
			if ( is_wp_error( $projects ) || ! $projects || array_intersect( $projects, $used_projects ) ) {
				continue;
			}
			$sections['special-projects'][] = $post_id;
			$used_projects                  = array_merge( $used_projects, $projects );
			if ( 3 === count( $sections['special-projects'] ) ) {
				break;
			}
		}
		if ( 3 === count( $sections['special-projects'] ) || count( $candidates ) < 50 ) {
			break;
		}
	}
	$shown = array_merge( $shown, $sections['special-projects'] );

	$perspectives             = get_term_by( 'slug', 'perspectives', 'category' );
	$sections['perspectives'] = $perspectives instanceof WP_Term
		? get_posts(
			$base + array(
				'posts_per_page' => 3,
				'cat'            => $perspectives->term_id,
				'post__not_in'   => $shown,
			)
		)
		: array();

	$shown = array_merge( $shown, $sections['perspectives'] );

	$sections['latest-news'] = get_posts(
		$base + array(
			'posts_per_page' => 4,
			'post__not_in'   => $shown, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- at most 7 IDs.
		)
	);

	return $sections;
}

/**
 * Tags the homepage query block being rendered with its section, read back
 * by spotlight_theme_2026_apply_homepage_section() (same relay as the
 * taxonomy queries above). Homepage only: the same namespaces are reused on
 * other templates, such as the Special Projects page.
 *
 * @param array $parsed_block The block being rendered.
 * @return array
 */
function spotlight_theme_2026_resolve_homepage_section( $parsed_block ) {
	if ( 'core/query' !== $parsed_block['blockName'] ) {
		return $parsed_block;
	}

	$map = array(
		'spotlight/hero-lead-story'                  => 'hero',
		'spotlight/taxonomy-query/special_project'   => 'special-projects',
		'spotlight/term-query/category/perspectives' => 'perspectives',
		'spotlight/homepage/latest-news'             => 'latest-news',
	);

	$namespace = $parsed_block['attrs']['namespace'] ?? '';

	$GLOBALS['spotlight_pending_homepage_section'] = ( is_front_page() && isset( $map[ $namespace ] ) )
		? $map[ $namespace ]
		: null;

	return $parsed_block;
}
add_filter( 'render_block_data', 'spotlight_theme_2026_resolve_homepage_section' );

/**
 * Makes a homepage section show exactly the posts chosen by
 * spotlight_theme_2026_homepage_sections(). Runs after the term and
 * taxonomy filters above.
 *
 * @param array    $query WP_Query args being built for this query loop.
 * @param WP_Block $block The query loop block instance.
 * @return array
 */
function spotlight_theme_2026_apply_homepage_section( $query, $block ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $block is part of the query_loop_block_query_vars filter signature.
	$section = $GLOBALS['spotlight_pending_homepage_section'] ?? null;

	if ( ! $section ) {
		return $query;
	}

	$ids = spotlight_theme_2026_homepage_sections()[ $section ] ?? array();

	unset( $query['tax_query'], $query['tag_id'], $query['cat'], $query['post__not_in'], $query['offset'] );

	$query['post__in']            = $ids ? $ids : array( 0 );
	$query['orderby']             = 'post__in';
	$query['posts_per_page']      = max( 1, count( $ids ) );
	$query['ignore_sticky_posts'] = true;

	return $query;
}
add_filter( 'query_loop_block_query_vars', 'spotlight_theme_2026_apply_homepage_section', 20, 2 );

/**
 * Resolves a topic-band tile's target category into its real name, link,
 * and post count at render time.
 *
 * Each tile in patterns/topic-band.php and patterns/topic-band-compact.php
 * is a wp:group whose real WordPress `anchor` attribute (e.g.
 * "topic-band-hiv-aids") names which category slug it represents — a
 * curated, easy-to-edit list living directly in the pattern markup, not
 * this function. This filter looks that category up and swaps in its
 * live name/link/post-count, so a renamed category or a growing post
 * count is always shown correctly without ever needing a pattern-file
 * edit. Adding, removing, or reordering topics is done entirely in the
 * pattern files; this function only resolves whichever anchors it finds.
 *
 * If the named category doesn't exist yet (e.g. a fresh install), the
 * tile falls back to the pattern's own static placeholder content
 * instead of being resolved — matching this design's Figma content
 * exactly until the real category is created.
 *
 * The optional "topic-band__term-info--with-count" class on the same
 * group opts a tile into showing its post count (topic-band.php's
 * grid-with-counts variant); without it, only the name/link renders
 * (topic-band-compact.php's sidebar-list variant, which never shows a
 * count in the Figma design).
 *
 * @param array $parsed_block The block being rendered.
 * @return array
 */
function spotlight_theme_2026_resolve_topic_band_term( $parsed_block ) {
	if ( 'core/group' !== $parsed_block['blockName'] ) {
		return $parsed_block;
	}

	$anchor = $parsed_block['attrs']['anchor'] ?? '';

	if ( ! str_starts_with( $anchor, 'topic-band-' ) ) {
		return $parsed_block;
	}

	$slug = substr( $anchor, strlen( 'topic-band-' ) );
	$term = get_term_by( 'slug', $slug, 'category' );

	if ( ! ( $term instanceof WP_Term ) ) {
		return $parsed_block;
	}

	$class_name = $parsed_block['attrs']['className'] ?? '';
	$name_html  = sprintf(
		'<a class="topic-band__term-name" href="%1$s">%2$s</a>',
		esc_url( get_term_link( $term ) ),
		esc_html( $term->name )
	);
	$count_html = '';

	if ( str_contains( $class_name, 'topic-band__term-info--with-count' ) ) {
		$count_html = sprintf(
			'<span class="topic-band__term-count">%s</span>',
			esc_html(
				sprintf(
					/* translators: %s: number of articles in this topic (already formatted, e.g. "1,234"). */
					_n( '%s article', '%s articles', $term->count, 'spotlight-theme-2026' ),
					number_format_i18n( $term->count )
				)
			)
		);
	}

	$markup = sprintf(
		'<div id="%1$s" class="wp-block-group %2$s">%3$s%4$s</div>',
		esc_attr( $anchor ),
		esc_attr( $class_name ),
		$name_html,
		$count_html
	);

	$parsed_block['innerHTML']    = $markup;
	$parsed_block['innerContent'] = array( $markup );
	$parsed_block['innerBlocks']  = array();

	return $parsed_block;
}
add_filter( 'render_block_data', 'spotlight_theme_2026_resolve_topic_band_term' );

/**
 * Resolves a category slug into its real archive URL, for
 * patterns/provincial-map.php's nine province links and its "View our
 * Provincial hub" CTA.
 *
 * Plain PHP, not a render-time filter — unlike
 * spotlight_theme_2026_resolve_term_query_namespace() above, a term link
 * doesn't depend on the current query/post, so it's safe to resolve once
 * when the pattern registers (see the wp-pattern-runtime-pitfalls
 * distinction between query-dependent and query-independent lookups).
 *
 * Falls back to "#" if the category doesn't exist yet on a fresh
 * install, rather than a fatal error or an unescaped null.
 *
 * @param string $slug Category slug (e.g. "eastern-cape").
 * @return string
 */
function spotlight_theme_2026_get_province_term_url( $slug ) {
	$term = get_term_by( 'slug', $slug, 'category' );

	if ( ! ( $term instanceof WP_Term ) ) {
		return '#';
	}

	$url = get_term_link( $term );

	return is_wp_error( $url ) ? '#' : esc_url( $url );
}

/**
 * Marks the topic-filter pill matching the current category archive.
 *
 * Core/term-template has no "current" class the way wp_list_categories()
 * does, so this compares the pill's own termId context against the page
 * actually being viewed.
 *
 * @param string   $block_content Rendered block HTML.
 * @param array    $parsed_block  The block being rendered.
 * @param WP_Block $block         Block instance (context is resolved by now).
 * @return string
 */
function spotlight_theme_2026_mark_current_topic_filter_pill( $block_content, $parsed_block, $block ) {
	$term_id = $block->context['termId'] ?? 0;

	if ( ! $term_id || ! is_category( $term_id ) ) {
		return $block_content;
	}

	$tags = new WP_HTML_Tag_Processor( $block_content );

	if ( $tags->next_tag( 'a' ) ) {
		$tags->add_class( 'is-current' );
	}

	return $tags->get_updated_html();
}
add_filter( 'render_block_core/term-name', 'spotlight_theme_2026_mark_current_topic_filter_pill', 10, 3 );

/**
 * Hides a story-card's featured-image link from assistive technology.
 *
 * Each story-card variant links both its featured image and its title to
 * the same post — a sighted user sees one obvious card, but a screen
 * reader announces the same destination twice per card. The title link
 * already provides an accessible, clearly-labelled way to reach the post,
 * so the image's own link is hidden from assistive tech rather than
 * removed outright (sighted/mouse users still get the larger, familiar
 * click target).
 *
 * Scoped to post-featured-image blocks carrying the "story-card__featured-image"
 * class, not applied globally — other patterns (e.g. hero-lead-story.php)
 * that link both an image and a title make their own accessibility
 * decisions independently.
 *
 * @param string $block_content The block's rendered HTML.
 * @param array  $block         The block being rendered.
 * @return string
 */
function spotlight_theme_2026_hide_duplicate_card_image_link( $block_content, $block ) {
	if ( 'core/post-featured-image' !== $block['blockName'] ) {
		return $block_content;
	}

	if ( ! str_contains( $block['attrs']['className'] ?? '', 'story-card__featured-image' ) ) {
		return $block_content;
	}

	$processor = new WP_HTML_Tag_Processor( $block_content );

	if ( $processor->next_tag( 'a' ) ) {
		$processor->set_attribute( 'aria-hidden', 'true' );
		$processor->set_attribute( 'tabindex', '-1' );
	}

	return $processor->get_updated_html();
}
add_filter( 'render_block', 'spotlight_theme_2026_hide_duplicate_card_image_link', 10, 2 );

/**
 * Appends the featured image's own Caption field below
 * article-header.php's featured image — core/post-featured-image has no
 * native caption display. Uses Caption, not alt text: alt is
 * accessibility-only (describes the image for screen readers), while
 * Caption is the editorial field meant for visible copy like this.
 *
 * Scoped to post-featured-image blocks carrying the
 * "article-header__featured-image" class. Renders nothing if the image
 * has no caption set — a real editorial field, not a placeholder.
 *
 * @param string $block_content The block's rendered HTML.
 * @param array  $block         The block being rendered.
 * @return string
 */
function spotlight_theme_2026_add_article_header_image_caption( $block_content, $block ) {
	if ( 'core/post-featured-image' !== $block['blockName'] ) {
		return $block_content;
	}

	if ( ! str_contains( $block['attrs']['className'] ?? '', 'article-header__featured-image' ) ) {
		return $block_content;
	}

	$attachment_id = get_post_thumbnail_id();
	$caption       = $attachment_id ? wp_get_attachment_caption( $attachment_id ) : '';

	if ( ! $caption ) {
		return $block_content;
	}

	return $block_content . '<p class="has-neutral-700-color has-text-color has-100-font-size">' . esc_html( $caption ) . '</p>';
}
add_filter( 'render_block', 'spotlight_theme_2026_add_article_header_image_caption', 10, 2 );

/**
 * Suppresses the CC Post Republisher plugin's own `cc/post-republisher`
 * block wherever editors have inserted it directly into post content.
 *
 * `patterns/republish-notice.php` already renders the plugin's button/modal
 * markup with the site's own design, appended once per single.html via
 * `wp:pattern`. Editors are used to placing the plugin's default block
 * inline in the article body too, which duplicates the button (and its
 * element IDs) on the page. The pattern doesn't use this block, so
 * suppressing it here only ever removes the redundant inline copy.
 *
 * @return string
 */
function spotlight_theme_2026_suppress_inline_republish_block() {
	return '';
}
add_filter( 'render_block_cc/post-republisher', 'spotlight_theme_2026_suppress_inline_republish_block' );

/**
 * Shows the comments heading as "Comments (17)" (agreed with Zared, ZEN-72).
 *
 * The core comments title block can only print "17 responses", so this swaps the
 * heading text and keeps the block's tag, classes and styles. The block
 * already renders nothing when a post has no comments.
 *
 * @param string $block_content Rendered block HTML.
 * @return string
 */
function spotlight_theme_2026_comments_title_with_count( $block_content ) {
	if ( '' === trim( $block_content ) ) {
		return $block_content;
	}

	$title = sprintf(
		/* translators: %s: Number of approved comments. */
		__( 'Comments (%s)', 'spotlight-theme-2026' ),
		number_format_i18n( get_comments_number() )
	);

	return preg_replace_callback(
		'#(<h[1-6][^>]*>).*?(</h[1-6]>)#s',
		static function ( $matches ) use ( $title ) {
			return $matches[1] . esc_html( $title ) . $matches[2];
		},
		$block_content,
		1
	);
}
add_filter( 'render_block_core/comments-title', 'spotlight_theme_2026_comments_title_with_count' );

/**
 * Comment form wording (ZEN-72): "Leave a comment" / "Reply to %s".
 *
 * @param array $defaults comment_form() defaults.
 * @return array
 */
function spotlight_theme_2026_comment_form_titles( $defaults ) {
	$defaults['title_reply'] = __( 'Leave a comment', 'spotlight-theme-2026' );
	/* translators: %s: Name of the comment author being replied to. */
	$defaults['title_reply_to'] = __( 'Reply to %s', 'spotlight-theme-2026' );

	return $defaults;
}
add_filter( 'comment_form_defaults', 'spotlight_theme_2026_comment_form_titles' );

/**
 * Drops the Website field from the comment form (ZEN-72): it adds nothing
 * on a news site and is the field spam bots fill with links.
 *
 * @param array $fields Default comment form fields.
 * @return array
 */
function spotlight_theme_2026_remove_comment_url_field( $fields ) {
	unset( $fields['url'] );

	return $fields;
}
add_filter( 'comment_form_default_fields', 'spotlight_theme_2026_remove_comment_url_field' );

/**
 * Empty post excerpt → the article's whole first paragraph (LS-4851).
 *
 * Spotlight articles open with a bold intro paragraph, which editors use as
 * the excerpt. Runs before core's wp_trim_excerpt(), which would otherwise
 * build one from the first 55 words. Posts only: pages use their excerpt
 * as the intro banner copy.
 *
 * @param string       $excerpt The post excerpt.
 * @param WP_Post|null $post    The post.
 * @return string
 */
function spotlight_theme_2026_excerpt_from_first_paragraph( $excerpt, $post = null ) {
	$post = get_post( $post );

	if ( '' !== trim( $excerpt ) || ! $post || 'post' !== $post->post_type ) {
		return $excerpt;
	}

	if ( has_blocks( $post->post_content ) ) {
		$text = spotlight_theme_2026_first_paragraph_text( parse_blocks( $post->post_content ) );
		return '' !== $text ? $text : $excerpt;
	}

	// Classic content has no <p> tags until wpautop(); drop leading images and captions.
	$html = wpautop( strip_shortcodes( $post->post_content ) );
	if ( preg_match_all( '#<p(?:\s[^>]*)?>(.*?)</p>#s', $html, $paragraphs ) ) {
		foreach ( $paragraphs[1] as $paragraph ) {
			$text = spotlight_theme_2026_visible_text( $paragraph );
			if ( '' !== $text ) {
				return $text;
			}
		}
	}

	return $excerpt;
}
add_filter( 'get_the_excerpt', 'spotlight_theme_2026_excerpt_from_first_paragraph', 5, 2 );

/**
 * First paragraph with visible text, in document order, including paragraphs
 * nested in Groups, Columns and other container blocks.
 *
 * @param array $blocks Parsed blocks.
 * @return string Empty when none has text.
 */
function spotlight_theme_2026_first_paragraph_text( $blocks ) {
	foreach ( $blocks as $block ) {
		if ( 'core/paragraph' === $block['blockName'] ) {
			$text = spotlight_theme_2026_visible_text( $block['innerHTML'] );
		} else {
			$text = spotlight_theme_2026_first_paragraph_text( $block['innerBlocks'] ?? array() );
		}
		if ( '' !== $text ) {
			return $text;
		}
	}
	return '';
}

/**
 * Paragraph text without tags; empty when only whitespace remains (any
 * Unicode space, &nbsp;, &emsp;, zero-width space).
 *
 * @param string $html Paragraph HTML.
 * @return string
 */
function spotlight_theme_2026_visible_text( $html ) {
	$text    = trim( wp_strip_all_tags( $html ) );
	$visible = preg_replace( '/[\s\p{Z}\x{200B}\x{FEFF}]+/u', '', html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	return '' !== (string) $visible ? $text : '';
}

/**
 * Raises core/post-excerpt's default 55-word trim to 100 (LS-4851), so the
 * whole intro paragraph shows in cards (they run 20–80 words). A block that
 * sets its own excerptLength keeps it.
 *
 * @param array $parsed_block The block being rendered.
 * @return array
 */
function spotlight_theme_2026_post_excerpt_length( $parsed_block ) {
	if ( 'core/post-excerpt' === $parsed_block['blockName'] && ! isset( $parsed_block['attrs']['excerptLength'] ) ) {
		$parsed_block['attrs']['excerptLength'] = 100;
	}

	return $parsed_block;
}
add_filter( 'render_block_data', 'spotlight_theme_2026_post_excerpt_length' );

/**
 * Stops the CC Post Republisher modal script from pulling the block-editor
 * script stack onto every public page (ZEN-76).
 *
 * The plugin registers `cc-post-republisher-modal` with `wp-blocks`,
 * `wp-element` and `wp-editor` as dependencies and enqueues it on `init`, so
 * on the front end WordPress prints about sixty editor scripts (block-editor,
 * components, core-data, api-fetch and others). core-data then requests
 * `/wp/v2/users/me?context=edit`, which answers 401 `rest_not_logged_in` for
 * every anonymous visitor. The modal script itself only uses jQuery, so the
 * editor dependencies are dropped here; any other dependency the plugin adds
 * later is left alone. Dependencies are resolved at print time, so changing
 * them on `wp_enqueue_scripts` is early enough.
 */
function spotlight_theme_2026_slim_republisher_modal_deps() {
	$scripts = wp_scripts();
	$handle  = 'cc-post-republisher-modal';

	if ( ! isset( $scripts->registered[ $handle ] ) ) {
		return;
	}

	$scripts->registered[ $handle ]->deps = array_values(
		array_diff(
			$scripts->registered[ $handle ]->deps,
			array( 'wp-blocks', 'wp-element', 'wp-editor' )
		)
	);
}
add_action( 'wp_enqueue_scripts', 'spotlight_theme_2026_slim_republisher_modal_deps', 100 );

/**
 * Collapses a card's category list down to its Yoast Primary Category.
 *
 * The core/post-terms block always renders every category assigned to a
 * post, joined by a separator, with no native concept of a "primary" one.
 * Scoped to
 * blocks carrying the "is-style-card-links" style (see
 * styles/blocks/post-terms/card-links.json) so this only touches the
 * plain-text category label used on story-card/-editorial/-featured, not
 * every core/post-terms instance on the site (e.g. spotlight-badge.php's
 * pill, which now points at the single-select special_project taxonomy
 * instead of category and never needs this).
 *
 * Provided by Zared (2026-09-01) — kept verbatim apart from converting the
 * inline closure to a named function per this file's convention.
 *
 * @param string   $block_content Rendered block HTML.
 * @param array    $block         The block being rendered.
 * @param WP_Block $instance      Block instance (context is resolved by now).
 * @return string
 */
function spotlight_theme_2026_show_primary_category_only( $block_content, $block, $instance ) {
	if (
		empty( $block['attrs']['term'] ) ||
		'category' !== $block['attrs']['term']
	) {
		return $block_content;
	}

	$has_card_links_style =
		! empty( $block['attrs']['className'] ) &&
		false !== strpos(
			$block['attrs']['className'],
			'is-style-card-links'
		);

	if ( ! $has_card_links_style ) {
		return $block_content;
	}

	/*
	 * The Post Terms block receives the current post through
	 * block context. This is important when the block is rendered
	 * inside a Query Loop. Fall back to the global current post when
	 * there is no Query Loop context (e.g. a singular template), so
	 * this block still resolves a primary category there instead of
	 * showing every category unfiltered.
	 */
	$post_id = ! empty( $instance->context['postId'] )
		? absint( $instance->context['postId'] )
		: get_the_ID();

	if ( ! $post_id ) {
		return $block_content;
	}

	/*
	 * Get all category links from the already-rendered block.
	 *
	 * PREG_OFFSET_CAPTURE lets us later replace the entire rendered
	 * terms section, including separators, with only the selected link.
	 */
	preg_match_all(
		'/<a\b[^>]*\bhref=(["\'])(.*?)\1[^>]*>.*?<\/a>/is',
		$block_content,
		$anchors,
		PREG_SET_ORDER | PREG_OFFSET_CAPTURE
	);

	if ( empty( $anchors ) ) {
		return $block_content;
	}

	/*
	 * Default to the first category.
	 *
	 * This preserves the old behaviour when no Yoast Primary Category
	 * has been selected.
	 */
	$selected_anchor = $anchors[0][0][0];

	/*
	 * Retrieve the Yoast Primary Category.
	 */
	$primary_term_id = 0;

	if ( function_exists( 'yoast_get_primary_term_id' ) ) {
		$primary_term_id = (int) yoast_get_primary_term_id(
			'category',
			$post_id
		);
	} elseif ( class_exists( 'WPSEO_Primary_Term' ) ) {
		/*
		 * Compatibility fallback for older Yoast versions.
		 */
		$primary_term = new WPSEO_Primary_Term(
			'category',
			$post_id
		);

		$primary_term_id = (int) $primary_term->get_primary_term();
	}

	if ( $primary_term_id ) {
		$primary_term = get_term(
			$primary_term_id,
			'category'
		);

		/*
		 * Make sure Yoast's stored primary category still exists
		 * and is actually assigned to this post.
		 */
		if (
			$primary_term instanceof WP_Term &&
			has_term(
				$primary_term_id,
				'category',
				$post_id
			)
		) {
			$primary_url = get_term_link(
				$primary_term,
				'category'
			);

			if ( ! is_wp_error( $primary_url ) ) {
				$charset = get_bloginfo( 'charset' );

				$primary_url = untrailingslashit(
					html_entity_decode(
						$primary_url,
						ENT_QUOTES | ENT_HTML5,
						$charset
					)
				);

				/*
				 * Find Yoast's Primary Category in the links
				 * WordPress has already rendered.
				 *
				 * Keeping WordPress's original anchor means any
				 * other filters affecting category link markup
				 * remain intact.
				 */
				foreach ( $anchors as $anchor ) {
					$anchor_url = untrailingslashit(
						html_entity_decode(
							$anchor[2][0],
							ENT_QUOTES | ENT_HTML5,
							$charset
						)
					);

					if ( $anchor_url === $primary_url ) {
						$selected_anchor = $anchor[0][0];
						break;
					}
				}
			}
		}
	}

	/*
	 * Replace everything between the first and last category links
	 * with the selected category.
	 *
	 * This also removes separators between the original terms.
	 */
	$first_anchor = $anchors[0][0];
	$last_anchor  = $anchors[ count( $anchors ) - 1 ][0];

	$start  = $first_anchor[1];
	$length =
		( $last_anchor[1] + strlen( $last_anchor[0] ) ) - $start;

	return substr_replace(
		$block_content,
		$selected_anchor,
		$start,
		$length
	);
}
add_filter( 'render_block_core/post-terms', 'spotlight_theme_2026_show_primary_category_only', 10, 3 );

/**
 * Returns a cache-busting version string for a theme file.
 *
 * Uses the file's own last-modified time — the theme `Version` header isn't
 * bumped per asset edit, so it goes stale exactly like a literal would.
 * Falls back to the theme version if the file isn't readable (a partial
 * deploy, a permissions issue), so enqueueing never triggers a PHP warning.
 * Matches the same pattern used in kwv-theme-2026.
 *
 * @param string $relative_path Path relative to the theme root.
 * @return string
 */
function spotlight_theme_2026_asset_version( $relative_path ) {
	$file  = get_theme_file_path( $relative_path );
	$mtime = is_readable( $file ) ? filemtime( $file ) : false;

	return (string) ( false !== $mtime ? $mtime : wp_get_theme()->get( 'Version' ) );
}

/**
 * Enqueues block assets on both the front end and in the editor (post
 * editor and Site Editor canvas alike).
 *
 * Add CSS and JS files to assets/css/ and assets/js/ and uncomment
 * the relevant lines below once those files exist.
 */
function spotlight_theme_2026_enqueue_assets() {
	// Zeroes the root-level margin WP core adds between top-level template
	// blocks (header/main/template parts/footer) — see the CSS file.
	wp_enqueue_style(
		'spotlight-theme-2026-site-blocks-gap',
		get_theme_file_uri( 'assets/css/site-blocks-gap.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/site-blocks-gap.css' )
	);

	// Icon and hover states for Spotlight's own custom core/button block-style variations.
	// No dependency on 'global-styles' here — that handle is only registered
	// during the front end's wp_enqueue_scripts flow, which never runs in
	// wp-admin, so declaring it as a dependency silently drops this
	// stylesheet from the block editor's iframe.
	wp_enqueue_style(
		'spotlight-theme-2026-custom-button',
		get_theme_file_uri( 'assets/css/custom-button.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/custom-button.css' )
	);

	// Icon and hover states for WordPress core/button's own "Fill"/"Outline" styles.
	wp_enqueue_style(
		'spotlight-theme-2026-core-button',
		get_theme_file_uri( 'assets/css/core-button.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/core-button.css' )
	);

	// Overrides core/navigation-link's own color:inherit rule, which out-specifies
	// theme.json's generated link color styles.
	wp_enqueue_style(
		'spotlight-theme-2026-core-navigation',
		get_theme_file_uri( 'assets/css/core-navigation.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/core-navigation.css' )
	);

	// Makes the Spotlight Badge (core/post-terms) hug its content width
	// instead of stretching to fill its block-level <div> wrapper.
	wp_enqueue_style(
		'spotlight-theme-2026-spotlight-badge',
		get_theme_file_uri( 'assets/css/spotlight-badge.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/spotlight-badge.css' )
	);

	// core/search's border support doesn't reliably serialize via block
	// attributes, and core/group has no max-width attribute — both need
	// real CSS for the archive-listing-header patterns' width/radius/icon.
	wp_enqueue_style(
		'spotlight-theme-2026-archive-listing-header',
		get_theme_file_uri( 'assets/css/archive-listing-header.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/archive-listing-header.css' )
	);

	// Shared line-height:0 fix for the breadcrumb separator icon
	// (core/image has no style support for it), reused by
	// archive-listing-header, archive-listing-header-archive, and
	// page-intro-banner instead of duplicating the rule per pattern.
	wp_enqueue_style(
		'spotlight-theme-2026-breadcrumb-icon',
		get_theme_file_uri( 'assets/css/spotlight-breadcrumb-icon.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/spotlight-breadcrumb-icon.css' )
	);

	// core/post-featured-image's border support doesn't reliably serialize
	// via block attributes, and core/group has no "position" attribute —
	// both needed for story-card/-editorial/-featured's image radius and
	// badge-overlay placement.
	wp_enqueue_style(
		'spotlight-theme-2026-story-card',
		get_theme_file_uri( 'assets/css/story-card.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/story-card.css' )
	);

	// spotlight_theme_2026_resolve_topic_band_term()'s render-time markup
	// has no inline styling of its own; tile alignment and name/count
	// typography live here instead.
	wp_enqueue_style(
		'spotlight-theme-2026-topic-band',
		get_theme_file_uri( 'assets/css/topic-band.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/topic-band.css' )
	);

	// core/query has no spacing support at all — home.html/archive.html's
	// post-listing query needs real CSS for its own padding.
	wp_enqueue_style(
		'spotlight-theme-2026-post-listing',
		get_theme_file_uri( 'assets/css/post-listing.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/post-listing.css' )
	);

	wp_enqueue_style(
		'spotlight-theme-2026-topic-filter',
		get_theme_file_uri( 'assets/css/topic-filter.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/topic-filter.css' )
	);

	wp_enqueue_style(
		'spotlight-theme-2026-pagination',
		get_theme_file_uri( 'assets/css/pagination.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/pagination.css' )
	);

	// cc-post-republisher-style is only ever auto-enqueued by WordPress when
	// a real cc/post-republisher block is detected in the content; our
	// pattern embeds the plugin's markup as plain HTML instead (see
	// patterns/republish-notice.php), so it never gets picked up on its
	// own. Declaring it as a dependency here enqueues the plugin's own
	// modal styling — already registered by the plugin — ahead of ours.
	wp_enqueue_style(
		'spotlight-theme-2026-republish-notice',
		get_theme_file_uri( 'assets/css/republish-notice.css' ),
		array( 'cc-post-republisher-style' ),
		spotlight_theme_2026_asset_version( 'assets/css/republish-notice.css' )
	);

	wp_enqueue_style(
		'spotlight-theme-2026-newsletter-signup',
		get_theme_file_uri( 'assets/css/newsletter-signup.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/newsletter-signup.css' )
	);

	// The "Newsletter Subscribe Pop Up" Popup Maker popup preloads its
	// content into the front page's own markup, so this loads on the
	// same page load as everything else — no separate popup-page hook
	// needed.
	wp_enqueue_style(
		'spotlight-theme-2026-newsletter-popup',
		get_theme_file_uri( 'assets/css/newsletter-popup.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/newsletter-popup.css' )
	);

	// The "Republish Articles Pop Up" Popup Maker popup, opened from the
	// header and footer "Republish" links (.republish-cta trigger class).
	wp_enqueue_style(
		'spotlight-theme-2026-republish-popup',
		get_theme_file_uri( 'assets/css/republish-popup.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/republish-popup.css' )
	);

	wp_enqueue_style(
		'spotlight-theme-2026-article-header',
		get_theme_file_uri( 'assets/css/article-header.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/article-header.css' )
	);

	wp_enqueue_style(
		'spotlight-theme-2026-custom-related-posts',
		get_theme_file_uri( 'assets/css/custom-related-posts.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/custom-related-posts.css' )
	);

	wp_enqueue_style(
		'spotlight-theme-2026-comments',
		get_theme_file_uri( 'assets/css/comments.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/comments.css' )
	);

	wp_enqueue_style(
		'spotlight-theme-2026-post-content',
		get_theme_file_uri( 'assets/css/post-content.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/post-content.css' )
	);

	wp_enqueue_style(
		'spotlight-theme-2026-page-intro-banner',
		get_theme_file_uri( 'assets/css/page-intro-banner.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/page-intro-banner.css' )
	);

	wp_enqueue_style(
		'spotlight-theme-2026-dashboard-promo',
		get_theme_file_uri( 'assets/css/dashboard-promo.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/dashboard-promo.css' )
	);

	wp_enqueue_style(
		'spotlight-theme-2026-dashboard-promo-compact',
		get_theme_file_uri( 'assets/css/dashboard-promo-compact.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/dashboard-promo-compact.css' )
	);

	wp_enqueue_style(
		'spotlight-theme-2026-dashboard-promo-hero',
		get_theme_file_uri( 'assets/css/dashboard-promo-hero.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/dashboard-promo-hero.css' )
	);

	wp_enqueue_style(
		'spotlight-theme-2026-columns-vertical-align',
		get_theme_file_uri( 'assets/css/columns-vertical-align.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/columns-vertical-align.css' )
	);

	wp_enqueue_style(
		'spotlight-theme-2026-section-header',
		get_theme_file_uri( 'assets/css/section-header.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/section-header.css' )
	);

	// core/search's collapsed-input state (isSearchFieldHidden) has no
	// block-attribute way to take the input out of flex flow, so the
	// header's "Dashboards" button gets pushed around when it opens —
	// needs real CSS, same is-style-header-search approach as ati-theme-2026.
	wp_enqueue_style(
		'spotlight-theme-2026-header-search',
		get_theme_file_uri( 'assets/css/header-search.css' ),
		array(),
		spotlight_theme_2026_asset_version( 'assets/css/header-search.css' )
	);

	// Add wp_enqueue_script() here when assets/js/main.js exists.
}
add_action( 'enqueue_block_assets', 'spotlight_theme_2026_enqueue_assets' );
