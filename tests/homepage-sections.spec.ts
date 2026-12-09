import { expect, test, type Page } from '@playwright/test';
import { go, URLS } from './fixtures';

const SECTIONS = {
	hero: '.front-page__hero',
	latestNews: '.front-page__latest-news',
	specialProjects: '.front-page__special-projects',
	perspectives: '.front-page__perspectives',
} as const;

/** Article links shown in a homepage section, in order. */
async function links(page: Page, section: string) {
	return page
		.locator(`${section} .wp-block-post .wp-block-post-title a`)
		.evaluateAll((anchors) => anchors.map((a) => (a as HTMLAnchorElement).pathname));
}

test.describe('Home: section rules (LS-4851)', () => {
	test.beforeEach(async ({ page }) => {
		await go(page, URLS.home);
	});

	test('LS-4851: no article appears twice across hero, Latest News, Special Projects and Perspectives', async ({ page }) => {
		const all: string[] = [];
		for (const section of Object.values(SECTIONS)) {
			all.push(...(await links(page, section)));
		}
		expect(all.length).toBeGreaterThan(0);
		expect(new Set(all).size).toBe(all.length);
	});

	test('LS-4851: Special Projects shows 3 articles, each from a different sub-project', async ({ page }) => {
		const badges = await page
			.locator(`${SECTIONS.specialProjects} .wp-block-post .spotlight-badge`)
			.evaluateAll((els) => els.map((el) => el.textContent!.trim()));
		expect(badges).toHaveLength(3);
		expect(new Set(badges).size).toBe(3);
	});

	test('LS-4851: Special Projects is newest first', async ({ page }) => {
		const dates = await page
			.locator(`${SECTIONS.specialProjects} .wp-block-post time`)
			.evaluateAll((els) => els.map((el) => el.getAttribute('datetime')!));
		expect(dates).toEqual([...dates].sort().reverse());
	});

	test('LS-4851: Latest News keeps 4 stories and Perspectives keeps 3', async ({ page }) => {
		expect(await links(page, SECTIONS.latestNews)).toHaveLength(4);
		expect(await links(page, SECTIONS.perspectives)).toHaveLength(3);
	});
});

test.describe('Home: section rules on mobile (LS-4851)', () => {
	test.use({ viewport: { width: 390, height: 844 } });

	test('LS-4851: no article appears twice and Special Projects keeps 3 sub-projects on mobile', async ({ page }) => {
		await go(page, URLS.home);
		const all: string[] = [];
		for (const section of Object.values(SECTIONS)) {
			all.push(...(await links(page, section)));
		}
		expect(new Set(all).size).toBe(all.length);
		const badges = await page
			.locator(`${SECTIONS.specialProjects} .wp-block-post .spotlight-badge`)
			.evaluateAll((els) => els.map((el) => el.textContent!.trim()));
		expect(new Set(badges).size).toBe(3);
	});
});

test.describe('Special Projects page: unchanged by the homepage rules (LS-4851)', () => {
	test('LS-4851: lists 12 articles a page with pagination', async ({ page }) => {
		await go(page, URLS.specialProjects);
		await expect(page.locator('.post-listing-query .wp-block-post')).toHaveCount(12);
		await expect(page.locator('.wp-block-query-pagination')).toBeVisible();
	});
});

test.describe('Archive header: dashboards card copy (LS-4851)', () => {
	test("LS-4851: uses the client's wording from the live archive template", async ({ page }) => {
		await go(page, URLS.latestNews);
		await expect(page.locator('.dashboard-promo-hero').first()).toContainText(
			'Key indicators, province breakdowns and downloadable graphs.',
		);
	});
});
