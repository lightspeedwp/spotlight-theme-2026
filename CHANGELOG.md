# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [Unreleased]

---

## [1.0.4] - 2026-12-15

### Added

- `patterns/comments.php` and `assets/css/comments.css` — article comments are back (ZEN-72; they were left out of the redesign in LS-1728). Built with `core/comments`: a "Comments (N)" heading, approved comments oldest first with threaded replies, and the reply form, placed after the article navigation in `templates/single.html` (before "Recent stories", agreed with Zared). No Figma frame exists, so dates and text reuse the article header date and body styles, and form fields reuse the newsletter field style. A `render_block_core/comments-title` filter in `functions.php` prints the heading as "Comments (17)", since the core block can only print "17 responses". Two more filters title the form "Leave a comment" ("Reply to %s" when replying) and drop the Website field, and the submit button reuses the Republish article button values without its icon.
- `assets/css/custom-related-posts.css` — the Custom Related Posts block now looks like the "More from Spotlight" callout (LS-4851, estimate 3453): grey box, heading, red chevron list and link styles, using the callout's values and only the plugin's output classes. The Figma 1px `neutral-300` border is added to both the block and the callout pattern from one shared rule. The chevron is the callout's own SVG path (`assets/icons/chevron-right.svg`). `tests/related-posts.spec.ts` covers the box, heading, links, chevron, the callout border and a screenshot baseline.
- Post cards show the whole first paragraph (the bold intro) when a post's excerpt is empty, instead of WordPress's first 55 words (LS-4851). A `get_the_excerpt` filter in `functions.php` takes the first paragraph with text, skipping a leading image or caption, paragraphs that hold only spaces or `&nbsp;`, and classic `<pre>` blocks, and looking inside Groups and Columns in document order (PR #43 review); posts only, so page intro banners are unchanged. `core/post-excerpt` blocks without their own length now trim at 100 words instead of 55, so intros and longer manual excerpts (up to ~80 words on recent posts) show in full. `tests/excerpts.spec.ts` covers a 60-word manual excerpt and, locally, a fixture post with an empty excerpt.
- Homepage section rules (LS-4851, estimate 3453): no article appears twice on the homepage. `spotlight_theme_2026_homepage_sections()` in `functions.php` picks each section's posts once per request, in priority order: the hero (newest sticky post tagged "featured", unchanged), then Special Projects (the newest post of each of the 3 most recently active sub-projects, never two from the same one), then Perspectives (newest 3), then Latest News (newest 4, sticky or not). Each section skips what a higher one shows, and the query blocks then show exactly those posts. Homepage only; the Special Projects page and other listings are unchanged. Latest News gets a `spotlight/homepage/latest-news` namespace in `templates/front-page.html` so it can be identified. `tests/homepage-sections.spec.ts` covers duplicates (desktop and mobile), distinct sub-projects, order, section counts, the unchanged Special Projects page and the archive card copy.
- `parts/header.html`: a "Spotlight Podcasts" link to `/podcasts/`, the archive of the new "Spotlight Podcasts" category (slug `podcasts`, LS-4880, ZEN-64). It sits in the Special Projects menu, between "Women in Health" and "Where Children Die". It is a menu link only, not a Special Project term.
- `tests/podcasts.spec.ts`: eight specs for LS-4880. They cover the category archive and its title, cards from that category only, newest-first order, `/podcast/` and old episode URLs redirecting to `/podcasts/`, and the menu position on desktop and mobile. There is also an archive header screenshot baseline.
- `tests/comments.spec.ts` — eleven specs for ZEN-72 (placement, heading, threading, styles, lists inside comments, form title and fields, button, empty state, mobile overflow) plus a reply form screenshot baseline.

### Changed

- The article header image now uses a fixed 3:2 frame on all screen sizes, the same as the story cards, instead of a fixed 550px height on desktop (client request on ZEN-64, LS-4816). It is set with the featured image block's own `aspectRatio` attribute in `patterns/article-header.php`; a 3:2 upload shows uncropped in both places. `tests/article.spec.ts` covers the frame on desktop and mobile, with a new screenshot baseline.
- The "Republish article" button (`assets/css/republish-notice.css`) now uses the theme font (Source Sans 3) and line height; it was rendering in the browser's default Arial because a `<button>` doesn't inherit the page font.
- The dashboards card in the archive and listing headers (`patterns/dashboard-promo-hero.php`) now reads "Key indicators, province breakdowns and downloadable graphs.", the wording the client set in the live `archive` Site Editor copy, so it isn't lost when that copy is reset.
- Regenerated three screenshot baselines (`article-header-image`, `article-header-meta`, `home-dashboard-promo-cards`) with the site logo loading: they were made on a local database whose logo image was missing, which shifted everything below the header and made them fail on staging.
- Theme version 1.0.4 in `style.css`, `readme.txt` and `package.json`. WordPress caches the theme's pattern list until the theme version changes, so this bump is what makes live register the new `patterns/comments.php`.

---

## [1.0.3] - 2026-12-04

### Fixed

- `composer run lint:php` failed with a parse error on every Linux CI run because the shell expanded `$it` inside the double-quoted inline script. The lint now lives in `bin/lint-php.php` and the `lint:php` script calls it, so the PHP Code Quality check can pass.
- `composer run phpcs`, the step after the lint in the PHP Code Quality check, failed on existing code: `patterns/newsletter-signup-compact.php` used double quotes for a plain string, and the two `query_loop_block_query_vars` callbacks in `functions.php` raised unused-parameter and `tax_query` warnings that are intended and now annotated with the reason. `bin/` (development tooling) is excluded from the sniff, refuses to run outside the command line and is `export-ignore`d in `.gitattributes`.
- `package.json` and `package-lock.json` were still at version 1.0.0; they now match the theme version, so the release version gate agrees across `style.css`, `readme.txt`, `package.json` and this changelog.

---

## [1.0.2] - 2026-12-04

### Fixed

- The CC Post Republisher modal script no longer loads the block-editor script stack (about sixty scripts) on every public page, which also stops the `401 rest_not_logged_in` error on `/wp-json/wp/v2/users/me` in the console of every page load (ZEN-76). `functions.php` removes the plugin's unneeded `wp-blocks`, `wp-element` and `wp-editor` dependencies from the modal script; the republish button and modal are unchanged. The 1.0.2 tag was not deployed on its own because the release gates (CI, changelog and version agreement) were not yet satisfied; 1.0.3 carries it to production.

---

## [1.0.1] - 2026-11-11

### Added

- `templates/page-special-projects.html` — the Special Projects landing page (LS-4717): the same layout as the category archives, listing every post that carries a Special Project label, with all projects as filters. It needs a Page with the slug `special-projects`. The home "Read more" button in the Special Projects section now points to it instead of `/special-investigations/`.
- `parts/header.html` and `parts/footer.html` now carry their menu links inline instead of a `ref` to a Navigation menu post, so the menus no longer depend on environment-specific IDs. The links are copied from staging's "Pages" and "Footer" menus, with the Special Projects items normalised to plain links.
- Removed the Access to Medicines tile from `patterns/topic-band.php` and `patterns/topic-band-compact.php`, its icon, and its ID from the topic filters in `archive.html` and `home.html`; the category is being merged into Healthcare System (LS-4717).
- Sidebar copy in `patterns/dashboard-promo-compact.php` and `patterns/newsletter-signup-compact.php` now matches the text edited on staging ("Key indicators, province breakdowns and downloadable data." and "Our journalism and expert insights will keep you informed...").
- `tests/special-projects.spec.ts` — six specs for LS-4717: the Special Projects page, its filters and badges, the home button, the header menu and the topic grid.

- Playwright end-to-end setup (LS-4683): `playwright.config.ts` with `staging` and `local` projects, the npm scripts `test:e2e`, `test:e2e:local` and `test:e2e:update`, and specs under `tests/` organised by area (`home`, `article`, `global`) that cover the BugHerd round 3 changes, with three element-level screenshot baselines generated from the local site. The baselines are Windows-specific and the suite is not run in CI yet; see `tests/README.md`.

- `assets/css/newsletter-popup.css` — restyles the Gravity Form (ID 2, Name/Surname/Email) embedded in the "Newsletter Subscribe Pop Up" Popup Maker popup, the same CSS-bridge approach as `newsletter-signup.css`. Also forces `justify-content: center` on the popup's header-bar group: Popup Maker renders that popup's content through its own hook rather than the main page's content flow, so WordPress's per-request block CSS detection never registers the group's flex-layout centering rule on that render pass — only a narrower Buttons-block-scoped rule loads. The popup's own content (header bar, copy, form embed), its dedicated "Spotlight Newsletter Popup" Popup Theme (container/close-button styling), and its Click Open trigger are all authored directly in wp-admin per Zared's direction to use Popup Maker natively, not as a theme pattern file — see `patterns/newsletter-signup.php`'s header comment.
- `newsletter-signup__cta` class on `patterns/newsletter-signup.php`'s "Subscribe for the latest news" button — the CSS selector configured as that popup's Click Open trigger.
- `styles.blocks."core/navigation".elements.link` in `theme.json` — `core/navigation` has no Style panel control for a hover state, so its links previously had none at all. Base text colour `accent-700`, hover `brand-500`. Applies to every `core/navigation` block theme-wide — both the header's existing menu and the new footer menu — from one place.
- `assets/css/core-navigation.css` — the `theme.json` navigation link colours above weren't actually rendering: WordPress core's own `core/navigation-link` stylesheet sets a doubled-class `.wp-block-navigation-item__content.wp-block-navigation-item__content { color: inherit }` rule that out-specifies `theme.json`'s generated link-colour selector. This stylesheet matches core's selector at the same specificity, `(0,3,0)`, rather than exceeding it, and wins the tie on source order (enqueued after core's block styles) — going a class deeper would also override a real per-instance link colour a user picks for a single Navigation block in the Site Editor's Style panel (see `docs/foundation-exceptions.md`).
- A new WordPress Navigation menu ("Footer", `wp_navigation` post 34013) with the footer's four links (Latest News, Data Desk, Republish, Contact us) as real `wp:navigation-link` items, created directly via the database per Zared's request to make the footer links a proper nav menu rather than plain paragraph links.

- Nothing — a manually-added "Skip to content" link (in response to CodeRabbit's PR review) was reverted after discovering WordPress core already provides one automatically for block themes (`_block_template_add_skip_link()`, since 6.4), including its own guaranteed-loading stylesheet. The hand-rolled version duplicated core's, sharing its `.skip-link` class but without core's `screen-reader-text` hiding, so it rendered visibly instead of only on focus.
- `.wp-block-search__button` border in `template-parts.css`, closing the visual gap between the built `header` part and the Figma design (found during LS-1712's front-end review). This is the only rule left in that file — the trust-bar divider/spacing helpers it originally shipped with were later superseded by a `core/columns` rebuild (see further down this section).
- `docs/foundation-exceptions.md` — documents every custom CSS exception beyond native `theme.json`/block-support styling (button icon states in `custom-button.css`/`core-button.css`, and the `core/quote`/`core/pullquote` citation `css` overrides in `theme.json`), why each is necessary, and where it lives (see LS-1713).
- `.github/reports/2026-08-12-editor-styling-parity-verification.md` — verifies typography/spacing/width/core-style parity between the front end and the block editor across the real templates and parts landed under LS-1714–1718, confirming the `enqueue_block_assets` strategy from LS-1709–1711 holds up; documents the accepted phase-1 limitation that placeholder pattern content can't be fully parity-checked until the patterns phase (see LS-1712).
- `templates/front-page.html` — the curated homepage: hero, "Explore by topic," "Latest news," "Special Projects," and "Perspectives" sections are now built with real patterns and `core/query` loops (`hero-lead-story`, `topic-band`, and the `story-card` variants — see LS-1719/LS-1720); the dashboard-CTA banner and provincial coverage + newsletter sections remain structural placeholders pending later PRs; `header`/`trust-bar`/`footer` parts (see LS-1718).
- `templates/search.html` — reuses the home/archive card-grid structure with an inherited `core/query` block bound to the search query and a `core/query-title` showing the search term, no topic-filter pills (see LS-1718).
- `templates/404.html` — a calm "Page not found" message plus a `core/search` form, no post query loop (see LS-1718).
- `templates/single.html` — post content (category, title, byline/date, featured image, content) plus the shared `sidebar-editorial` template part and a single-post-specific "Explore topics" module — a `core/terms-query` scoped via `termQuery.include` to the 7 real categories matching the design's curated topic list (Latest, HIV/AIDS, TB, NHI, Access to Medicines, Healthcare system, NCDs), per Zared's PR #6 review feedback, rather than a static hand-typed list — a `[Republish pattern placeholder]` (the CC-licence republish box from the design, deferred to the patterns phase per `design.md`'s stated non-goals), previous/next post navigation, and a "Recent stories" query using the Advanced Query Loop plugin's "exclude current post" option, so the post being viewed never appears in its own recent-stories list (see LS-1717). No custom category matching — this is a plain latest-posts query, per Zared's PR #6 review feedback.
- `templates/page.html` — prose content plus the shared `sidebar-editorial` template part, with no post-meta elements (see LS-1717).
- `templates/home.html` — the site's Posts Page: page header (title + search), a real `core/categories` topic-filter list, an inherited/paginated `core/query` post grid, `header`/`trust-bar`/`footer` template parts (see LS-1716). Each card is a `[Blog Card pattern placeholder]`, pending the design-system pattern Zared confirmed will be authored in the upcoming patterns phase, per his review feedback on PR #5.
- `templates/archive.html` — shares `home.html`'s grid structure for category/tag/date archive URLs, with a dynamic `core/query-title` in place of the static "Latest news" heading; no separate `category.html`/`tag.html` needed yet (see LS-1716).
- Reworked `parts/header.html`: a utility bar (newsletter/republish links), the site logo, an icon-only `core/search` trigger, and a "Dashboards" CTA button (reusing the existing `is-style-dashboard` variation) (see LS-1714/LS-1715).
- Reworked `parts/footer.html`: site logo, a secondary-navigation links row, and a `core/social-links` row, alongside the existing copyright line (see LS-1714/LS-1715).
- `parts/trust-bar.html` — the five-item credibility band (Independent, Evidence-based reporting, 10 years of impact, Free to republish, Focused on public health), included above the footer (see LS-1714/LS-1715).
- `parts/sidebar-editorial.html` — the reusable dashboard-promo/newsletter-subscribe sidebar module, shared by `single.html`/`page.html`. Its inner content is explicitly placeholder pending pattern-authoring work; the "Explore topics" module seen in the same design frames is single-post-specific and lives in `single.html` itself, not this shared part (see LS-1714/LS-1715, corrected under LS-1717).
- `assets/logos/site-logo.svg` for the header/footer `wp:site-logo` blocks. Icons (header utility bar, trust-bar) are rendered via the Icon Block plugin (`outermost/icon-block`) directly in each template's markup, per Zared's review feedback on PR #4 — no custom CSS icon styling.
- `add_theme_support( 'custom-logo' )` in `functions.php` for the header/footer `wp:site-logo` blocks (no width/height constraints — each instance is sized in its own pattern markup, per Zared's review feedback on PR #4).
- `openspec/changes/spotlight-template-hierarchy/` proposal, design, `templates`/`template-parts` capability specs, and task list for LS-1714/LS-1715's template hierarchy work.
- Audited Spotlight design-token foundations in `theme.json`: colour palette (Brand Red, Accent Navy, and Neutral 9-step ramps, system colours, surface colours), self-hosted Libre Baskerville/Source Sans 3 variable fonts, a 7-step font-size scale, an 11-step spacing scale, a 7-step border-radius scale, and a `settings.custom.borderWidth` token family.
- `openspec/specs/design-tokens/` capability spec, documenting the design-token requirements for future template/pattern work to build on.
- Base element styling in `theme.json`: default button look, `core/quote`/`core/pullquote` border accent and citation styling, `core/list`/`core/list-item` marker colour and spacing, and heading top/bottom margin rhythm (see LS-1711). List marker/spacing and heading/paragraph spacing rhythm values are provisional (no design source yet) pending design confirmation.
- Three named `core/button` block-style variations — `styles/blocks/button/primary.json`, `dark.json`, `dark-pill.json` — matching the dashboard CTA, article action, and header nav CTA button treatments confirmed in Figma dev-mode frames.
- `openspec/specs/base-styles/` capability spec, documenting the base element/block styling requirements this change adds.
- `openspec/changes/archive/2026-08-05-spotlight-global-styles-and-block-rules/` proposal, design, and task artifacts for LS-1711.
- GitHub Spec Kit (`/speckit-*`) as the repo's active spec-driven workflow: `.specify/` (config, templates, `memory/constitution.md` ratified v1.0.1 from `AGENTS.md`) plus Claude Code and GitHub Copilot skills (`.claude/skills/speckit-*/`, `.github/skills/speckit-*/`). `AGENTS.md` documents the new workflow and folder conventions (see LS-4126).

### Changed

- `parts/footer.html` — the footer's four links are now a real `<!-- wp:navigation {"ref":34013} /-->` block (the new "Footer" menu) instead of plain `wp:paragraph`/`<a>` markup, matching the header nav's typography (`fontSize:"300"`, `fontWeight:"500"`). Removed the now-redundant per-instance `elements.link`/`:hover` override on the wrapping group — the new `theme.json` `core/navigation` rule covers it globally.
- `parts/header.html` — the utility-links group (newsletter/republish links) now lays out with `verticalAlignment:"center"` on a vertical flex orientation, matching the design's centered stack.

- `parts/trust-bar.html` — reduced the columns' padding from `spacing|60` to `spacing|40` to match the design more closely; item titles now use `fontFamily:"heading"` on a `<p>` (Libre Baskerville, matching the design) instead of an `<h5>`, keeping the CodeRabbit-flagged heading-outline fix while still getting the right typeface.

- `parts/footer.html` — the Press Council/FAIR certification badge now references a real Media Library attachment (uploaded via the Site Editor) instead of `patterns/fair-badge.php`'s `get_theme_file_uri()` workaround. Removed `patterns/fair-badge.php` and the now-unused `assets/logos/fair-logo.png` entirely — a real upload has nothing left to work around.
- `parts/trust-bar.html` — the four column-divider borders (`border-left-width` only, no `style`) never actually rendered: confirmed against WordPress core's own border block-support code (`wp-includes/block-supports/border.php`, `class-wp-style-engine.php`) that an omitted `style` value emits no `border-*-style` CSS at all, leaving the browser default of `none` in effect — there's no core fallback to `solid`. Added `"style":"solid"` and a `neutral-100` colour to all four (flagged by CodeRabbit's PR review).
- `parts/trust-bar.html` — added a wrapping `constrained` group with `contentSize:"1320px"` around the columns block, fixing the content spreading too wide on large screens. `align:"full"` and the `trust-bar` class moved onto this new outer group (now the file's actual root, one level further out); the columns block itself is no longer aligned, so it's naturally capped to the wrapper's 1320px `contentSize` — meaning the coloured band itself is now boxed rather than full-bleed edge-to-edge on very wide screens, matching the intent of capping the content. Synced to file, database, and cleared the cache.
- `parts/trust-bar.html` rebuilt as a real `core/columns` block (five columns, one per item) matching a further round of Site Editor edits — the item dividers are now each column's native `border-left` instead of the custom `.trust-bar__item:not(:first-child)` CSS rule, and the background/text colour and padding now live on the columns block itself rather than a separate wrapping group. `align:"full"` and the `trust-bar` class moved onto the columns block (the file's own root) to preserve the full-bleed red band, since the wrapping group they used to live on no longer exists. This one *did* pick up a new `wp_template_part` database override (it didn't have one before), which is now synced along with the file; removed the now-dead `.trust-bar__item { align-items: center; }` rule (superseded by the group layout's own `verticalAlignment:"center"`) from `template-parts.css`.
- `parts/trust-bar.html` — the "10 years of impact" item's numeral was a plain `<p>` text element while its four sibling items are `outermost/icon-block` SVGs in a fixed 60×60 box; the mismatched box model was causing it to size and vertically center differently from the rest of the row. Replaced it with a real inline SVG (an SVG `<text>` element set in the heading typeface, same 60×60 box, same `#F5F4F8` fill as the icon paths) so it participates in the row identically to the other four. Removed the now-dead `.trust-bar__icon`/`.trust-bar__icon--number` rules from `template-parts.css` that existed only to size the old text version; updated `docs/foundation-exceptions.md` accordingly. No database override exists for `trust-bar`, so this only needed a file change plus a cache clear.
- `parts/header.html` — added left/right padding to match the footer's, per a further round of Site Editor edits. Synced to the file, the live `wp_template_part` database row, and cleared the Perfmatters cache.
- `parts/footer.html` restructured again to a `core/columns` layout (logo | nav links | FAIR badge, three vertically-centered columns) matching a further round of edits made directly in the Site Editor; added left/right padding to the footer; the FAIR badge now uses native `align:"right"` instead of relying on its container's `justifyContent`. Synced straight to both the theme file and the live `wp_template_part` database row (see below), and cleared the Perfmatters cache directory, so this round doesn't repeat the previous file/DB/cache mismatch.
- `parts/footer.html` finalized against a version adjusted directly in the Site Editor, and fixed the same width bug the header had: the `align:"wide"` was set on the footer's own root block (as it's naturally set via the Site Editor's alignment control), which doesn't take effect there for the reason described below — moved to the `<!-- wp:template-part {"slug":"footer",...} /-->` invocation across all eight templates, and added `align:"wide"` to the footer's own two rows (the logo/links/FAIR-badge row and the copyright row) so they actually fill that width. Also picked up from the editor: a larger logo (`width:242`), explicit zeroed side borders on the copyright row's border config, and `fontSize:"200"` on three of the four footer nav links.
- `parts/header.html` finalized against a version built and adjusted directly in the Site Editor: the utility links, logo, and search/Dashboards row now use a `core/columns` layout (three vertically-centered columns) instead of a plain flex group; the site logo is larger (`width:290`, centered); the search block uses `isSearchFieldHidden` plus native `backgroundColor:"base"`/`textColor:"contrast"` attributes instead of relying on custom CSS for its color; the nav row explicitly zeroes its left/right border via block attributes; the nav references a real saved Navigation menu (`ref`) with its own type scale/spacing. Simplified the header search-button CSS in `template-parts.css` to add only the border (the one thing with no block-attribute equivalent) now that color comes from the block's own native attributes — the earlier `!important`-laden rule fighting over background/text color is gone.
- Fixed the actual root cause of the header's `align:"wide"` not taking effect: WordPress wraps a template part's rendered content in its own outer tag (`render_block_core_template_part()`), so `align` has to be set on the `<!-- wp:template-part /-->` **invocation** in each template — the direct child of the site's root content area — not on the part file's own internal root block, which sits one level too deep to ever match the alignment CSS. Moved `align:"wide"` onto every `<!-- wp:template-part {"slug":"header",...} /-->` call across all eight templates; `parts/header.html`'s own root group no longer sets its own `align`, and its two child rows (`site-header__top`, `site-header__nav`) now both carry `align:"wide"` so they fill that corrected width. The nav row's apparent "border on all four sides" was this same bug — it was centered and narrower than the row above it, not actually bordered on the sides.
- Removed the duplicate `wp:site-tagline` from the header — the tagline is already baked into the logo image; added `verticalAlignment:"center"` to the header's flex rows so the utility links, logo, and search/Dashboards line up now that the duplicate tagline isn't throwing off the row's height.
- `parts/header.html` restructured to match the design's actual two-row layout, corrected after a second front-end review: previously the utility bar (newsletter/republish links) was its own top row with the logo/nav/search/Dashboards bundled into a second row. The design instead puts utility links + logo/tagline + search + Dashboards together in **one** row, with the nav menu as a **separate** row below it, boxed in its own top-and-bottom border. `site-utility-bar` was folded into the header's single top row (`site-header__top`); the bordered band moved from under the utility links onto the new dedicated nav row (`site-header__nav`), and the nav itself now centers instead of right-aligning (LS-1712 follow-up).
- Every template's outer `<main>` group, plus its direct content children (post-listing header, `core/categories`, `core/query`, the single/page two-column grid, and each `front-page.html` section), now use `align:"wide"` instead of defaulting to the 800px `contentSize` column — the same "content too narrow" root cause as the header/footer/trust-bar fix below, found to apply site-wide once checked. `front-page.html`'s dashboard-CTA band now uses `align:"full"` for its coloured background with an inner `align:"wide"` wrapper around its text, matching the trust-bar's full-bleed-colour/wide-content pattern (LS-1712 follow-up).
- `parts/header.html`, `parts/footer.html`, `parts/trust-bar.html` — corrected against the Figma design after a front-end review flagged them as visually off (LS-1712 follow-up): the utility bar, header row, footer, and trust-bar's inner content row now use `align:"wide"` (the trust-bar's coloured band uses `align:"full"`) instead of defaulting to the 800px `contentSize` column, which was also why the trust bar's five items wrapped into two rows. Added a divider border under the header utility bar and above the footer copyright row; added the footer's site tagline; moved `core/social-links` into the copyright row with the built-in "Logos Only" style, forced to a monochrome `contrast` icon colour to match the design instead of each service's brand colour; un-styled the footer nav links' and header utility-bar links' default blue/underline via a block-level `elements.link` override; added vertical padding to the header row and utility bar for breathing room; set `fontFamily:"heading"` on the trust-bar's five item titles, which were rendering in the body typeface. Fixed the Press Council/FAIR badge — previously an empty, CSS-`background-image`-styled `<p>` (a `wp:html` block) — to a real `wp:image` referencing `assets/logos/fair-logo.png`. Fixed a spacing regression in the footer copyright row (©/2026/site-title/"All rights reserved." rendering with large gaps instead of a normal reading rhythm) introduced by an earlier restructuring that dropped its `blockGap` override.
- `functions.php` — the three enqueued custom stylesheets (`custom-button.css`, `core-button.css`, `template-parts.css`) are now versioned by `filemtime()` instead of the static theme version string, so front-end edits to these files aren't indefinitely browser-cached during active development.
- Replaced the placeholder colour palette, font sizes, and spacing scale in `theme.json` with the audited Spotlight values (see LS-1704/LS-1709/LS-1710).
- Updated `settings.layout.contentSize`/`wideSize` to 800px/1320px.
- Cleaned up `styles/light.json` and `styles/dark.json`, which duplicated the old placeholder palette; `dark.json`'s background/text inversion is preserved with updated colours.
- Corrected `styles.elements.link` colour from the brand ramp (`brand-500`/`brand-600`) to `accent-200`/`accent-300`, confirmed against real body-copy links; `brand-500` remains reserved for category badges/labels (see LS-1711).
- Updated `AGENTS.md`'s guidance on `styles/blocks/`/`styles/sections/` files: WordPress core auto-registers these as selectable block style variations (confirmed working), correcting the previous claim that they required manual PHP registration.

### Deprecated

### Removed

- `assets/css/template-parts.css` and its `wp_enqueue_style()` call in `functions.php` — its one remaining rule (the header search-button's outline-circle border) was removed per design feedback; the trust-bar and FAIR-badge rules it used to carry were already superseded earlier. Nothing left in the file to keep it around for (see `docs/foundation-exceptions.md`).
- OpenSpec's active tooling, superseded by Spec Kit: `.github/prompts/opsx-*.prompt.md`, `.claude/skills/openspec-*/`, `.github/skills/openspec-*/`, `.claude/commands/opsx/*.md`. `openspec/` itself (specs and archived changes) is untouched and kept as a frozen historical record (see LS-4126).

### Fixed

- `hero-lead-story.php`'s author name had no colour set, rendering black instead of the `neutral-600` used on every other story card (BugHerd #18).
- Legacy `[caption]` shortcode text (`.wp-caption-text`) had no theme styling; now matches the featured-image caption's look (BugHerd #28).
- TablePress table-name headings inherited the theme's global `h2` size (40px) instead of reading as an in-article cross-head (BugHerd #31).
- `article-header.php`'s author meta had no colour/weight set, off the Figma spec (`neutral-700`/600) (BugHerd #32).
- Article meta divider lines were darker than Figma's spec; updated to the exact `#ececef` value (BugHerd #33).
- HIV/TB dashboard embeds were capped at the default ~800px content width despite the page being full-width; now match the theme's wide width responsively (BugHerd #36).
- `page-intro-banner`'s bottom padding left excess empty space on Dashboards, HIV/TB dashboards, and About Us, which lack the search/promo block it was sized for (BugHerd #37).
- Post/page body copy rendered at the sitewide default (16px) instead of the approved 20px for long-form content (BugHerd #46/#47).
- Bluesky embeds rendered at their own inline 600px cap; reduced to 500px (BugHerd #50).
- `dashboard-promo.php`'s HIV and TB card copy was the original placeholder text; it now carries the client-approved wording that previously lived only in the staging database copy of `front-page` (BugHerd #41, #42).
- `provincial-map.php`'s heading and paragraph were placeholder copy; they now read "Province by Province" and the client-approved paragraph, with the "Click on a province" caption added under the map (BugHerd #48, #49).
- `article-header.php`'s "News & Features" line was hardcoded text shown on every post. It now reads the post's ACF `article_type` field through a core Block Binding (`acf/field`), is hidden when the post has none, and is styled `brand-500`, 12px, 600 as in Figma. The date is now 16px/600/`neutral-600`, and the hardcoded placeholder subtitle paragraph was removed (BugHerd #32).
- Body paragraphs in post content now use `neutral-900` (`#181818`) as in Figma, via `post-content.css`. It targets paragraphs only, so headings and quotes stay black, and it keeps any colour an editor picked (BugHerd #46).
- Excerpts in the story cards and the hero lead story inherited the sitewide black; they now use `neutral-900` like the rest of the body copy, via `story-card.css` (BugHerd #46).
- The `core/quote` citation `css` in `theme.json` targeted `.wp-block-quote__citation`, a class only the editor outputs, so the front-end `<cite>` kept core's `currentColor`, 400 weight and Libre Baskerville. It now targets `cite`, giving `neutral-600`, 16px/600 and Source Sans 3 as in the Figma single-post frame (BugHerd #46).
- Header navigation now uses the mobile overlay menu to keep narrow-screen navigation accessible.
- Footer markup no longer nests the Site Title block inside a paragraph, preventing invalid heading-in-paragraph output.
- Fixed `theme-utils.mjs`'s `validate-schema` command to check block-style-variation partial files (`styles/blocks/**/*.json`) at their real runtime position instead of the flat root `styles` shape, and to work around a confirmed upstream schema/`ajv` limitation with pseudo-selector property names.
- `parts/footer.html`'s root block no longer sets `tagName:"footer"` — every template already wraps this part's `<!-- wp:template-part /-->` call in its own `tagName:"footer"`, so the part's own root was producing two nested `<footer>` landmarks on every page (CodeRabbit PR #8 review).
- `parts/header.html`'s root block no longer sets `tagName:"header"`, for the same reason — every template's `<!-- wp:template-part /-->` call for the header already provides its own `tagName:"header"`, so this was producing two nested `<header>` landmarks too.
- FAIR certification badge image in `parts/footer.html`: added descriptive `alt` text (was empty) and changed the `<img src>` from an absolute `http://spotlight.local/...` URL to a domain-relative path, so it isn't tied to one hostname (CodeRabbit PR #8 review; see `docs/foundation-exceptions.md` for the remaining environment-portability caveat this can't fully solve).

### Security

---

## [1.0.0] - 2026-07-24

### Added

- Initial starter repository scaffold for LightSpeed WordPress block themes.
- Root theme files: `style.css`, `theme.json`, `functions.php`, `readme.txt`.
- Block template: `templates/index.html`.
- Block template parts: `parts/header.html`, `parts/footer.html`.
- Style variations: `styles/light.json`, `styles/dark.json`.
- Asset folders: `assets/fonts/`, `assets/icons/`, `assets/logos/`, `assets/images/`, `assets/css/`, `assets/js/`.
- Validation and utility script: `theme-utils.mjs`.
- Node-based tooling: `package.json`, `.lintstagedrc.json`, `.nvmrc`.
- PHP tooling: `composer.json`.
- GitHub config: `.editorconfig`, `.gitignore`, `.gitattributes`, `.coderabbit.yml`, `CODEOWNERS`.
- AI guidance: `AGENTS.md`, `CLAUDE.md`.
- GitHub Copilot instructions: `.github/copilot-instructions.md`, `.github/instructions/`.
- GitHub prompts: `.github/prompts/`.
- GitHub reports folder: `.github/reports/`.
- GitHub tasks folder: `.github/tasks/`.
- GitHub Actions workflows: `ci.yml`, `code-quality.yml`, `release.yml`.
- Portable agent assets: `.agents/skills/`, `.agents/agents/`.
- End-user documentation folder: `docs/`.

---

[Unreleased]: https://github.com/lightspeedwp/spotlight-theme-2026/compare/v1.0.4...HEAD
[1.0.4]: https://github.com/lightspeedwp/spotlight-theme-2026/compare/v1.0.3...v1.0.4
[1.0.0]: https://github.com/lightspeedwp/spotlight-theme-2026/releases/tag/v1.0.0
