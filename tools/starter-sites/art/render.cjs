/**
 * Render a starter site's own 3D pictures to PNG.
 *
 *   MSH_PLAYWRIGHT=<path to playwright> node render.cjs <site-folder> <out-dir> <samples> <scale> [scene…]
 *
 * <site-folder>/scenes.js exports SCENES: { name: { size: [w, h], make() } }.
 * Path traced in Chrome with three-gpu-pathtracer. Convert to WebP afterwards.
 * Dev tooling only, never shipped.
 */
const fs = require('fs');
const path = require('path');
const { chromium } = require(process.env.MSH_PLAYWRIGHT || 'playwright');

const CDN = 'https://cdn.jsdelivr.net/npm/';
const MAP = { imports: { three: CDN + 'three@0.165.0/build/three.module.js', 'three/addons/': CDN + 'three@0.165.0/examples/jsm/', 'three/examples/jsm/': CDN + 'three@0.165.0/examples/jsm/', 'three-mesh-bvh': CDN + 'three-mesh-bvh@0.7.8/build/index.module.js', 'three-gpu-pathtracer': CDN + 'three-gpu-pathtracer@0.0.23/build/index.module.js' } };
const [site, out, samples, scale, ...only] = process.argv.slice(2);
const HTML = `<!doctype html><meta charset=utf-8><body style="margin:0"><script type="importmap">${JSON.stringify(MAP)}</script><script type="module">import {picture} from '/engine.js';import {SCENES} from '/${site}/scenes.js';window.names=Object.keys(SCENES);window.size=n=>SCENES[n].size;window.go=async(n,N,W,H,cap)=>picture(await SCENES[n].make(),N,W,H,cap)</script>`;

(async () => {
	fs.mkdirSync(out, { recursive: true });
	const browser = await chromium.launch({ channel: 'chrome', args: ['--use-angle=metal', '--enable-gpu'] });
	const open = async () => {
		const page = await browser.newPage({ viewport: { width: 1600, height: 900 } });
		page.on('pageerror', (e) => console.log('ERR', e.message));
		await page.route('http://art.local/**', (r) => {
			const p = new URL(r.request().url()).pathname;
			return '/' === p ? r.fulfill({ contentType: 'text/html', body: HTML }) : r.fulfill({ contentType: 'text/javascript', body: fs.readFileSync(path.join(__dirname, p)) });
		});
		await page.goto('http://art.local/');
		await page.waitForFunction(() => window.names, null, { timeout: 30000 });
		return page;
	};
	const first = await open();
	const names = only.length ? only : await first.evaluate(() => window.names);
	await first.close();
	for (const name of names) {
		const page = await open();
		const [w, h] = await page.evaluate((n) => window.size(n), name);
		const url = await page.evaluate(([n, s, W, H, cap]) => window.go(n, s, W, H, cap), [name, +samples, Math.floor(w * scale), Math.floor(h * scale), 240000]);
		fs.writeFileSync(path.join(out, name + '.png'), Buffer.from(url.split(',')[1], 'base64'));
		console.log(name, await page.evaluate(() => window.info));
		await page.close();
	}
	await browser.close();
})().catch((e) => { console.log(e.message); process.exit(1); });
