import { expect, test, type Locator, type Page, type TestInfo } from '@playwright/test';

/** Stable URLs and IDs. Extend here, not inside specs. */
export const URLS = {
	home: '/',
	latestNews: '/latest-news/',
	specialProjects: '/special-projects/',
	contact: '/contact-us/',
	/** "Spotlight Podcasts" category archive (LS-4880). */
	podcasts: '/podcasts/',
	/** Old podcast page URL; 301-redirects to /podcasts/ (LS-4880). */
	oldPodcastPage: '/podcast/',
	/** Old Seriously Simple Podcasting episode URL; 301-redirects to /podcasts/ (LS-4880). */
	oldPodcastEpisode: '/podcast/episode-2-life-esidimeni-revisited/',
	/** "News & Features", post ID 33263, one <h2>, no blockquotes. */
	article: '/2026/07/01/in-the-spotlight-what-is-in-sas-vaccination-schedule-and-how-does-it-measure-up/',
	/** Post ID 33875: 5 blockquotes, no <cite>, News & Features. Redirects to the permalink. */
	articleWithQuotes: '/?p=33875',
	/** Post ID 33791: article type "Comment & Analysis". */
	articleCommentAnalysis: '/?p=33791',
	/** Client's cropped-image example (ZEN-64): 4:3 featured image, in every environment. */
	articleLandscapeImage: '/2026/06/08/abba-mallum-the-nigerian-oncologist-helping-to-fight-cancer-in-kzn-and-across-africa/',
	/** Post ID 5982: 17 approved comments, 3 of them threaded replies (ZEN-72). */
	articleWithComments: '/2017/12/17/state-prep-access-sa/',
	/** Custom Related Posts block in its content, 3 hand-picked links (LS-4851). */
	articleWithRelatedPosts: '/2025/02/14/no-clear-government-plan-yet-to-confront-us-aid-cuts/',
	/** Search that lists post 33754 ("To make PIMART work…"), whose manual excerpt is 60 words. */
	searchLongExcerpt: '/?s=PIMART',
	/**
	 * Local database only: tag archive for post 34136, a fixture with an empty excerpt,
	 * a leading image and a 64-word bold intro (LS-4851). Created directly in the DB,
	 * not via wp_insert_post, so no publish hooks (e.g. Bluesky) fire.
	 */
	localOnlyEmptyExcerptArchive: '/tag/pw-excerpt-fixture/',
	/** Local database only: no article type, and a blockquote with a <cite>. */
	localOnlyNoTypeArticle: '/2026/08/11/test/',
} as const;

export const LOCAL_ONLY_REASON =
	'Needs data that only exists in the local database; run with npm run test:e2e:local.';

/** Skip the running test unless it belongs to the `local` project. */
export function skipUnlessLocal(testInfo: TestInfo) {
	test.skip(testInfo.project.name !== 'local', LOCAL_ONLY_REASON);
}

/** Navigate without waiting for `load`: third-party scripts make it slow or never fire. */
export async function go(page: Page, path: string) {
	return page.goto(path, { waitUntil: 'domcontentloaded' });
}

/**
 * Element-level screenshot check. Scrolls into view and waits for the network to
 * settle (best effort: analytics can keep it busy) before comparing to the shared baseline.
 */
export async function expectElementScreenshot(page: Page, target: Locator, name: string) {
	await expect(target).toBeVisible();
	await target.scrollIntoViewIfNeeded();
	await expect(target).toHaveScreenshot(`${name}.png`);
}
