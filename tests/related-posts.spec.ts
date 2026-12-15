import { expect, test } from '@playwright/test';
import { expectElementScreenshot, go, skipUnlessLocal, URLS } from './fixtures';

const block = '.crp-list-container';

// Values of the "More from Spotlight" callout and the Figma frame (LS-4851).
const BOX = {
	'background-color': 'rgb(249, 250, 251)', // neutral-200
	'border-top-width': '1px',
	'border-top-style': 'solid',
	'border-top-color': 'rgb(216, 216, 216)', // neutral-300
	'border-top-left-radius': '8px', // border-radius-200
	'padding-top': '20px',
};

test.describe('Article: Custom Related Posts block (LS-4851)', () => {
	test('LS-4851: the block box matches the "More from Spotlight" callout', async ({ page }) => {
		await go(page, URLS.articleWithRelatedPosts);
		const box = page.locator(block).first();
		await expect(box).toBeVisible();
		for (const [property, value] of Object.entries(BOX)) {
			await expect(box).toHaveCSS(property, value);
		}
	});

	test('LS-4851: heading keeps its text and uses the callout heading style', async ({ page }) => {
		await go(page, URLS.articleWithRelatedPosts);
		const title = page.locator(`${block} .crp-list-title`).first();
		await expect(title).toHaveText('Related Posts');
		await expect(title).toHaveCSS('font-family', /Libre Baskerville/);
		await expect(title).toHaveCSS('font-size', '24px');
		await expect(title).toHaveCSS('font-weight', '500');
		await expect(title).toHaveCSS('color', 'rgb(8, 18, 34)'); // accent-700
	});

	test('LS-4851: links are a plain list with red chevrons, semibold navy titles', async ({ page }) => {
		await go(page, URLS.articleWithRelatedPosts);
		await expect(page.locator(`${block} .crp-list`).first()).toHaveCSS('list-style-type', 'none');
		const link = page.locator(`${block} .crp-list-item-title a`).first();
		await expect(link).toHaveCSS('font-size', '16px');
		await expect(link).toHaveCSS('font-weight', '600');
		await expect(link).toHaveCSS('color', 'rgb(16, 35, 63)'); // accent-500
		await expect(link).toHaveCSS('text-decoration-line', 'none');
		const chevron = await page
			.locator(`${block} .crp-list-item`)
			.first()
			.evaluate((el) => {
				const style = getComputedStyle(el, '::before');
				return { width: style.width, color: style.backgroundColor };
			});
		expect(chevron).toEqual({ width: '8px', color: 'rgb(217, 33, 49)' }); // brand-500
	});

	test('LS-4851: lists elsewhere in the article content keep their bullets', async ({ page }) => {
		await go(page, URLS.articleWithRelatedPosts);
		const bullet = await page.evaluate(() => {
			const list = document.createElement('ul');
			list.innerHTML = '<li>Plain content list</li>';
			document.querySelector('.wp-block-post-content')!.appendChild(list);
			return getComputedStyle(list).listStyleType;
		});
		expect(bullet).toBe('disc');
	});

	test('LS-4851: the "More from Spotlight" pattern has the same border [local-only]', async ({ page }, testInfo) => {
		skipUnlessLocal(testInfo);
		await go(page, URLS.localOnlyNoTypeArticle);
		const callout = page.locator('.related-coverage-callout').first();
		for (const [property, value] of Object.entries(BOX)) {
			await expect(callout).toHaveCSS(property, value);
		}
	});

	test('LS-4851: Custom Related Posts block visual baseline', async ({ page }) => {
		await go(page, URLS.articleWithRelatedPosts);
		await expectElementScreenshot(page, page.locator(block).first(), 'related-posts-block');
	});
});
