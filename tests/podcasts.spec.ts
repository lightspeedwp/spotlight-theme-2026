import { expect, test } from '@playwright/test';
import { expectElementScreenshot, go, URLS } from './fixtures';

// LS-4880 (ZEN-64): podcasts are regular posts in the "Spotlight Podcasts"
// category, listed on its archive at /podcasts/. Checks work with or without posts.
test.describe('Spotlight Podcasts category archive (LS-4880)', () => {
	test('LS-4880: /podcasts/ is the Spotlight Podcasts category archive', async ({ page }) => {
		const response = await go(page, URLS.podcasts);
		expect(response?.status()).toBe(200);
		await expect(page).toHaveURL(new RegExp(`${URLS.podcasts}$`));
		await expect(page.getByRole('heading', { level: 1, name: 'Spotlight Podcasts' })).toBeVisible();
		await expect(page.locator('.archive-listing-header')).toBeVisible();
		await expect(page.locator('body')).toHaveClass(/category-podcasts/);
	});

	// The card label shows only the Yoast primary category, so check the
	// post's assigned categories through the post_class() on each <li>.
	test('LS-4880: lists only Spotlight Podcasts posts', async ({ page }) => {
		await go(page, URLS.podcasts);
		const posts = page.locator('.post-listing-query li.wp-block-post');
		test.skip((await posts.count()) === 0, 'Needs at least one Spotlight Podcasts post.');
		for (const post of await posts.all()) {
			await expect(post).toHaveClass(/\bcategory-podcasts\b/);
		}
	});

	test('LS-4880: Spotlight Podcasts posts are listed newest first', async ({ page }) => {
		await go(page, URLS.podcasts);
		const dates = await page
			.locator('.post-listing-query .story-card-editorial time')
			.evaluateAll((els) => els.map((el) => el.getAttribute('datetime') ?? ''));
		test.skip(dates.length < 2, 'Needs at least two Spotlight Podcasts posts.');
		expect(dates).toEqual([...dates].sort().reverse());
	});

	for (const [name, url] of [
		['/podcast/', URLS.oldPodcastPage],
		['old episode URLs', URLS.oldPodcastEpisode],
	]) {
		test(`LS-4880: ${name} redirects to /podcasts/`, async ({ page }) => {
			const response = await go(page, url);
			expect(response?.status()).toBe(200);
			// Walk back to the first request of the redirect chain.
			let original = response?.request().redirectedFrom() ?? null;
			expect(original).not.toBeNull();
			while (original?.redirectedFrom()) {
				original = original.redirectedFrom();
			}
			expect((await original?.response())?.status()).toBe(301);
			await expect(page).toHaveURL(new RegExp(`${URLS.podcasts}$`));
		});
	}

	for (const viewport of [
		{ name: 'desktop', width: 1440, height: 900 },
		{ name: 'mobile', width: 390, height: 844 },
	]) {
		test(`LS-4880: "Spotlight Podcasts" sits between Women in Health and Where Children Die (${viewport.name})`, async ({ page }) => {
			await page.setViewportSize({ width: viewport.width, height: viewport.height });
			await go(page, URLS.home);
			const projects = page.locator('header nav').first().locator('li', { hasText: 'Special Projects' }).first();
			const labels = await projects
				.locator('.wp-block-navigation__submenu-container a')
				.evaluateAll((links) => links.map((a) => a.textContent?.trim()));
			const index = labels.indexOf('Spotlight Podcasts');
			expect(index).toBeGreaterThan(0);
			expect(labels[index - 1]).toBe('Women in Health');
			expect(labels[index + 1]).toBe('Where Children Die');
			await expect(projects.getByRole('link', { name: 'Spotlight Podcasts', includeHidden: true })).toHaveAttribute('href', URLS.podcasts);
		});
	}

	test('LS-4880: Spotlight Podcasts archive header visual baseline', async ({ page }) => {
		await go(page, URLS.podcasts);
		await expectElementScreenshot(page, page.locator('.archive-listing-header'), 'podcasts-archive-header');
	});
});
