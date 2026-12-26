// v1.5.0 WordPress.org banner. Writes banner-1544x500.png and banner-772x250.png.
//
//   node banner-1.5.0.mjs <out-dir> <site-render.png>
//
// <site-render.png> is a real render of the Restaurant starter site, 1180x900 at 2x.
// Needs Node 22 or later and Microsoft Edge, nothing to install.
import { spawn } from 'node:child_process';
import { readFileSync, writeFileSync, mkdtempSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';

const [ , , OUT, SITE ] = process.argv;
const EDGE = process.env.MSH_BROWSER || 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const root = path.join( import.meta.dirname, '../..' );
const b64 = ( f ) => readFileSync( f ).toString( 'base64' );

const hand = `<svg width="34" height="42" viewBox="0 0 160 200" fill="#fff"><path d="M38 24h24v82H38zM70 8h24v98H70zM102 18h24v88h-24zM134 44h24v62h-24zM38 106h120v86H38zM0 118h42v34H0z"/></svg>`;

const html = `<!doctype html><meta charset="utf-8"><style>
@font-face{font-family:FG;src:url(data:font/woff2;base64,${ b64( path.join( root, 'assets/fonts/familjen-grotesk-latin.woff2' ) ) });font-weight:400 700}
*{margin:0;box-sizing:border-box}
body{width:1544px;height:500px;overflow:hidden;background:#1b4fd8;color:#fff;font-family:FG;position:relative}
.name{position:absolute;left:68px;top:50px;display:flex;align-items:center;gap:15px;font-weight:700;font-size:31px;letter-spacing:-.02em}
h1{position:absolute;left:68px;top:132px;font-size:66px;line-height:1.03;letter-spacing:-.035em;font-weight:700;white-space:nowrap}
.sub{position:absolute;left:68px;top:366px;width:600px;font-size:28px;line-height:1.36;color:#e6edff}
.win{position:absolute;left:800px;top:96px;width:680px;height:440px;background:#fff;border-radius:16px 16px 0 0;overflow:hidden;box-shadow:0 26px 60px -18px rgba(6,16,60,.6)}
.bar{height:34px;background:#dfe6f7;display:flex;align-items:center;gap:8px;padding-left:16px}
.bar i{width:10px;height:10px;border-radius:50%;background:#a3b1d3}
.win img{display:block;width:100%}
.say{position:absolute;padding:17px 24px;font-size:26px;font-weight:600;letter-spacing:-.01em;border-radius:20px;white-space:nowrap;box-shadow:0 18px 40px -14px rgba(6,16,60,.6)}
.me{left:1082px;top:36px;background:#0c1426;border-bottom-right-radius:5px}
.ai{left:740px;top:414px;background:#fff;color:#0c1426;border-bottom-left-radius:5px;display:flex;align-items:center;gap:20px;padding:15px 16px 15px 24px}
.ai b{background:#0a7a4f;color:#fff;border-radius:11px;padding:10px 18px;font-size:23px}
</style>
<div class="name">${ hand }My Site Hand</div>
<h1>Ask AI for a website.<br>See it before<br>it goes live.</h1>
<p class="sub">Connect Claude or another AI app to WordPress, or build it by hand.</p>
<div class="win"><div class="bar"><i></i><i></i><i></i></div><img src="data:image/png;base64,${ b64( SITE ) }"></div>
<div class="say me">Build a website for my restaurant.</div>
<div class="say ai">It is ready. Only you can see it.<b>Put it live</b></div>`;

const sleep = ( ms ) => new Promise( ( r ) => setTimeout( r, ms ) );
const edge = spawn( EDGE, [ '--headless=new', '--remote-debugging-port=9342', '--user-data-dir=' + mkdtempSync( path.join( tmpdir(), 'msh-banner-' ) ), 'about:blank' ], { stdio: 'ignore' } );
let up;
for ( let i = 0; i < 60 && ! up; i++ ) {
	await sleep( 300 );
	up = await fetch( 'http://127.0.0.1:9342/json/version' ).then( ( r ) => r.json() ).catch( () => null );
}
const tab = await ( await fetch( 'http://127.0.0.1:9342/json/new?about:blank', { method: 'PUT' } ) ).json();
const ws = new WebSocket( tab.webSocketDebuggerUrl );
await new Promise( ( r ) => ( ws.onopen = r ) );
let n = 0;
const wait = {};
ws.onmessage = ( m ) => {
	const d = JSON.parse( m.data );
	wait[ d.id ]?.( d.result );
};
const send = ( method, params = {} ) => new Promise( ( r ) => {
	wait[ ++n ] = r;
	ws.send( JSON.stringify( { id: n, method, params } ) );
} );
const frame = ( await send( 'Page.getFrameTree' ) ).frameTree.frame.id;
await send( 'Page.setDocumentContent', { frameId: frame, html } );
for ( const [ w, h, scale ] of [ [ 1544, 500, 1 ], [ 772, 250, 0.5 ] ] ) {
	await send( 'Emulation.setDeviceMetricsOverride', { width: 1544, height: 500, deviceScaleFactor: scale, mobile: false } );
	await send( 'Runtime.evaluate', { expression: 'Promise.all([document.fonts.ready,...[...document.images].map(i=>i.decode())])', awaitPromise: true } );
	await sleep( 500 );
	const shot = await send( 'Page.captureScreenshot', { format: 'png' } );
	writeFileSync( path.join( OUT, `banner-${ w }x${ h }.png` ), Buffer.from( shot.data, 'base64' ) );
}
send( 'Browser.close' );
await sleep( 800 );
edge.kill();
process.exit();
