import { test, expect } from '@playwright/test';
import { GENERIC_BASE_URL } from '../../helpers.js';

/**
 * Functional tests for asset bundles, registered in a page render and in a callback,
 * under the policy `script-src 'self' NONCE`.
 *
 * The bundle `bundle-late` requires `bundle-dep` and `bundle-remote`. It has a deferred
 * script, a stylesheet for all media, and a print stylesheet. The script of
 * `bundle-remote` is cross-origin and has an integrity. Each script appends its name to
 * `window.__bundleOrder`.
 */
const BUNDLE_PAGE = GENERIC_BASE_URL + 'HttpHeaders/index.php?page=BundlePage';

const bundleScripts = (page) => page.evaluate(() => Array.from(document.querySelectorAll('script[src]'))
	.filter((s) => /dep\.js|late\.js|bundle-remote-asset\.php/.test(s.src))
	.map((s) => ({
		name: s.src.replace(/^.*\//, '').replace(/\?.*$/, ''),
		integrity: s.getAttribute('integrity'),
		crossorigin: s.getAttribute('crossorigin'),
		defer: s.hasAttribute('defer'),
	})));

const bundleLinks = (page) => page.evaluate(() => Array.from(document.querySelectorAll('link[rel=stylesheet]'))
	.filter((l) => /late\.css|print\.css/.test(l.href))
	.map((l) => ({ name: l.href.replace(/^.*\//, ''), media: l.getAttribute('media') })));

test.describe('TAssetBundleTestCase', () => {

	/**
	 * 1. A page render loads the requirements first, keeps `defer` on the script nothing
	 *    requires, and renders the integrity of the cross-origin script.
	 */
	test('page render loads the bundle and its requirements in order', async ({ page }) => {
		await page.goto(BUNDLE_PAGE + '&bundle=page', { waitUntil: 'load' });

		const scripts = await bundleScripts(page);
		expect(scripts.map((s) => s.name)).toEqual(['dep.js', 'bundle-remote-asset.php', 'late.js']);
		expect(scripts[0]).toMatchObject({ integrity: null, defer: false });
		expect(scripts[1].integrity).toMatch(/^sha384-/);
		expect(scripts[1]).toMatchObject({ crossorigin: 'anonymous', defer: false });
		expect(scripts[2]).toMatchObject({ integrity: null, defer: true });

		expect(await bundleLinks(page)).toEqual([{ name: 'late.css', media: null }, { name: 'print.css', media: 'print' }]);
		expect(await page.evaluate(() => window.__bundleOrder)).toEqual(['dep', 'remote', 'late']);
		expect(await page.evaluate(() => window.__cspViolations)).toEqual([]);

		const target = page.locator('#bundle-target');
		await expect(target).toHaveCSS('border-top-width', '7px');
		await expect(target).not.toHaveCSS('border-bottom-width', '9px');
	});

	/**
	 * 2. A callback loads the scripts of a bundle the page did not load, in order and with
	 *    their attributes, before the end script of the callback runs.
	 */
	test('callback loads the bundle and its requirements in order', async ({ page }) => {
		await page.goto(BUNDLE_PAGE, { waitUntil: 'load' });
		expect(await bundleScripts(page)).toEqual([]);
		expect(await bundleLinks(page)).toEqual([]);

		await page.locator('#RunCallback').click();
		await expect(page.locator('html')).toHaveAttribute('data-bundle-order', 'dep,remote,late');

		const scripts = await bundleScripts(page);
		expect(scripts.map((s) => s.name)).toEqual(['dep.js', 'bundle-remote-asset.php', 'late.js']);
		expect(scripts[1].integrity).toMatch(/^sha384-/);
		expect(scripts[1].crossorigin).toBe('anonymous');
		expect(scripts[2].defer).toBe(true);

		expect(await bundleLinks(page)).toEqual([{ name: 'late.css', media: null }, { name: 'print.css', media: 'print' }]);
		const target = page.locator('#bundle-target');
		await expect(target).toHaveCSS('border-top-width', '7px');
		await expect(target).not.toHaveCSS('border-bottom-width', '9px');
		expect(await page.evaluate(() => window.__cspViolations)).toEqual([]);
	});

	/**
	 * 3. A second callback loads nothing again.
	 */
	test('second callback does not load the bundle again', async ({ page }) => {
		await page.goto(BUNDLE_PAGE, { waitUntil: 'load' });
		await page.locator('#RunCallback').click();
		await expect(page.locator('html')).toHaveAttribute('data-bundle-order', 'dep,remote,late');

		const callback = page.waitForResponse((r) => r.request().method() === 'POST');
		await page.locator('#RunCallback').click();
		await callback;
		await expect(page.locator('html')).toHaveAttribute('data-bundle-order', 'dep,remote,late');
		expect(await bundleScripts(page)).toHaveLength(3);
		expect(await bundleLinks(page)).toHaveLength(2);
	});

	/**
	 * 4. The browser blocks a callback script that does not match its integrity, and the
	 *    scripts after it still load.
	 */
	test('callback script with a wrong integrity is blocked', async ({ page }) => {
		await page.goto(BUNDLE_PAGE + '&integrity=wrong', { waitUntil: 'load' });
		await page.locator('#RunCallback').click();
		await expect(page.locator('html')).toHaveAttribute('data-bundle-order', 'dep,late');
	});
});
