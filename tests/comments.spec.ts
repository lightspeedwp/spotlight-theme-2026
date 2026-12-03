import { expect, test } from '@playwright/test';
import { expectElementScreenshot, go, skipUnlessLocal, URLS } from './fixtures';

const section = '.article-comments';

test.describe('Article: comments (ZEN-72)', () => {
	test('ZEN-72: comments sit in the article column, after the article navigation', async ({ page }) => {
		await go(page, URLS.articleWithComments);
		const comments = page.locator(`.wp-block-column article ${section}`);
		await expect(comments).toBeVisible();
		const followsNav = await comments.evaluate((el) => {
			const nav = el.closest('article')!.querySelector('.article-nav')!;
			return !!(nav.compareDocumentPosition(el) & Node.DOCUMENT_POSITION_FOLLOWING);
		});
		expect(followsNav).toBe(true);
		// Before "Recent stories" (agreed with Zared).
		await expect(page.locator('.related-coverage')).toBeVisible();
	});

	test('ZEN-72: heading reads "Comments (N)" as an h2', async ({ page }) => {
		await go(page, URLS.articleWithComments);
		const title = page.locator(`${section} .wp-block-comments-title`);
		await expect(title).toHaveText(/^Comments \(\d+\)$/);
		expect(await title.evaluate((el) => el.tagName)).toBe('H2');
	});

	test('ZEN-72: approved comments show, with threaded replies nested', async ({ page }) => {
		await go(page, URLS.articleWithComments);
		await expect(page.locator(`${section} .article-comments__list > li`).first()).toBeVisible();
		await expect(page.locator(`${section} .article-comments__list li > ol > li`).first()).toBeVisible();
		await expect(page.locator(`${section} .comment-reply-link`).first()).toBeVisible();
	});

	test('ZEN-72: lists inside a comment keep normal list styling (PR #32 review)', async ({ page }) => {
		await go(page, URLS.articleWithComments);
		const styles = await page.evaluate((selector) => {
			const content = document.querySelector(`${selector} .wp-block-comment-content`)!;
			const list = document.createElement('ol');
			list.innerHTML = '<li id="pw-content-li">First<ol><li>Nested</li></ol></li>';
			content.appendChild(list);
			const li = getComputedStyle(document.getElementById('pw-content-li')!);
			const nested = getComputedStyle(list.querySelector('li > ol')!);
			return {
				liBorder: li.borderBottomStyle,
				listStyle: getComputedStyle(list).listStyleType,
				nestedBorder: nested.borderLeftStyle,
				nestedListStyle: nested.listStyleType,
			};
		}, section);
		expect(styles.liBorder).toBe('none');
		expect(styles.listStyle).toBe('decimal');
		expect(styles.nestedBorder).toBe('none');
		expect(styles.nestedListStyle).toBe('decimal');
	});

	test('ZEN-72: comment date and text match the article header date and body', async ({ page }) => {
		await go(page, URLS.articleWithComments);
		const date = page.locator(`${section} .wp-block-comment-date`).first();
		await expect(date).toHaveCSS('font-size', '16px');
		await expect(date).toHaveCSS('font-weight', '600');
		await expect(date).toHaveCSS('color', 'rgb(112, 112, 112)');
		const text = page.locator(`${section} .wp-block-comment-content p`).first();
		await expect(text).toHaveCSS('font-size', '20px');
		await expect(text).toHaveCSS('color', 'rgb(24, 24, 24)');
	});

	test('ZEN-72: reply form has required comment, name and email fields', async ({ page }) => {
		await go(page, URLS.articleWithComments);
		const form = page.locator(`${section} #commentform`);
		await expect(form).toBeVisible();
		for (const id of ['comment', 'author', 'email']) {
			await expect(form.locator(`#${id}`)).toHaveAttribute('required', /.*/);
			await expect(form.locator(`label[for="${id}"]`)).toBeVisible();
		}
	});

	test('ZEN-72: form is titled "Leave a comment" and has no Website field', async ({ page }) => {
		await go(page, URLS.articleWithComments);
		await expect(page.locator(`${section} #reply-title`)).toContainText('Leave a comment');
		await expect(page.locator(`${section} #commentform #url`)).toHaveCount(0);
	});

	test('ZEN-72: submit button matches the Republish article button', async ({ page }) => {
		await go(page, URLS.articleWithComments);
		const props = ['backgroundColor', 'color', 'borderRadius', 'padding', 'fontFamily', 'fontSize', 'fontWeight', 'lineHeight'];
		const read = (selector: string) =>
			page.locator(selector).first().evaluate((el, keys) => {
				const style = getComputedStyle(el) as unknown as Record<string, string>;
				return keys.map((key) => style[key]);
			}, props);
		expect(await read(`${section} #commentform [type="submit"]`)).toEqual(
			await read('.republish-notice #cc-post-republisher-modal-button-open'),
		);
	});

	test('ZEN-72: a post without comments shows only the form [local-only]', async ({ page }, testInfo) => {
		skipUnlessLocal(testInfo);
		await go(page, URLS.localOnlyNoTypeArticle);
		await expect(page.locator(`${section} #commentform`)).toBeVisible();
		await expect(page.locator(`${section} .wp-block-comments-title`)).toHaveCount(0);
		await expect(page.locator(`${section} .article-comments__list > li`)).toHaveCount(0);
	});

	test('ZEN-72: no horizontal scroll on mobile with nested replies', async ({ page }) => {
		await page.setViewportSize({ width: 390, height: 844 });
		await go(page, URLS.articleWithComments);
		await expect(page.locator(section)).toBeVisible();
		const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
		expect(overflow).toBe(false);
	});

	test('ZEN-72: reply form visual baseline', async ({ page }) => {
		await go(page, URLS.articleWithComments);
		await expectElementScreenshot(page, page.locator(`${section} #respond`), 'comments-form');
	});
});
