import { expect, test } from '@playwright/test';
import { go, skipUnlessLocal, URLS } from './fixtures';

const excerptOf = (title: RegExp) => async (page: import('@playwright/test').Page) => {
	const card = page.locator('.wp-block-post', { hasText: title }).first();
	await expect(card).toBeVisible();
	return (await card.locator('.wp-block-post-excerpt__excerpt').textContent())!.trim();
};

const words = (text: string) => text.split(/\s+/).filter(Boolean).length;

test.describe('Cards: post excerpts (LS-4851)', () => {
	test('LS-4851: a manual excerpt longer than 55 words shows in full', async ({ page }) => {
		await go(page, URLS.searchLongExcerpt);
		const excerpt = await excerptOf(/To make PIMART work/)(page);
		expect(words(excerpt)).toBeGreaterThan(55);
		expect(excerpt).not.toMatch(/(…|\.\.\.)$/);
	});

	test('LS-4851: an empty excerpt shows the whole first paragraph [local-only]', async ({ page }, testInfo) => {
		skipUnlessLocal(testInfo);
		await go(page, URLS.localOnlyEmptyExcerptArchive);
		const excerpt = await excerptOf(/Playwright excerpt fixture/)(page);
		expect(excerpt).toMatch(/^Playwright fixture intro: this whole bold opening paragraph/);
		expect(excerpt).toMatch(/every time\.$/);
		expect(excerpt).not.toContain('Body paragraph');
		expect(words(excerpt)).toBeGreaterThan(55);
	});
});
