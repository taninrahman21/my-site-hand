/**
 * Render the shop starter site's 3D scenes (scenes.html) to PNG.
 *
 *   MSH_PLAYWRIGHT=<path to playwright> node render.cjs <out-dir> <samples> <scale> <scene>...
 *
 * Path traced in Chrome with three-gpu-pathtracer; 80 s per picture, 200 s for the noisy night scenes.
 * Convert to WebP afterwards. Dev tooling only, never shipped.
 */
const fs = require('fs');
const path = require('path');
const { chromium } = require(process.env.MSH_PLAYWRIGHT || 'playwright');

const WIDE = ['hero', 'day', 'dusk', 'studio', 'kiln'];
const [out, samples, scale, ...scenes] = process.argv.slice(2);

(async () => {
	const browser = await chromium.launch({ channel: 'chrome', args: ['--use-angle=metal', '--enable-gpu'] });
	for (const name of scenes) {
		const page = await browser.newPage({ viewport: { width: 1600, height: 900 } });
		page.on('pageerror', (e) => console.log('ERR', name, e.message));
		await page.goto('file://' + path.join(__dirname, 'scenes.html'));
		await page.waitForFunction(() => window.ready, null, { timeout: 30000 });
		const [w, h] = WIDE.includes(name) ? [1920, 1000] : [900, 1100];
		const url = await page.evaluate(([n, s, W, H, cap]) => window.go(n, s, W, H, cap), [name, +samples, Math.floor(w * scale), Math.floor(h * scale), ['dusk', 'd1'].includes(name) ? 200000 : 80000]);
		fs.writeFileSync(path.join(out, name + '.png'), Buffer.from(url.split(',')[1], 'base64'));
		console.log(name, await page.evaluate(() => window.info));
		await page.close();
	}
	await browser.close();
})().catch((e) => { console.log(e.message); process.exit(1); });
