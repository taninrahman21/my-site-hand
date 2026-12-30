/**
 * The Website screen: shows the real pages and puts the number of each thing
 * to do on the exact spot.
 *
 * The page stands in a frame without scripts, so looking here counts no visit
 * and starts nothing. The numbers lie on top of the frame and follow it. The
 * list, the scan and the saving belong to health-scan.js.
 *
 * @package MySiteHand
 */

/* global wp, mysitehandWebsite, mysitehand */

(function () {
	'use strict';

	const { __, _n, sprintf } = wp.i18n;
	const D = window.mysitehandWebsite;
	const root = document.getElementById('msh-site');
	if (!D || !root) {
		return;
	}

	const WIDE = 1440;
	const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	const screen = document.getElementById('msh-site-screen');
	const tabs = root.querySelector('.msh-site-tabs');
	const list = document.getElementById('msh-health-checks');
	const pins = document.createElement('div');
	const pages = D.pages.slice();
	const things = D.things && D.things.pages ? D.things : { pages: {}, pictures: {} };
	const V = { page: 0, frame: null, scale: 1, spots: [], now: null, texts: {}, where: {} };

	const make = (tag, cls, text) => {
		const node = document.createElement(tag);
		if (cls) {
			node.className = cls;
		}
		if (text) {
			node.textContent = text;
		}
		return node;
	};

	/* ------------------------------------------------------------------ */
	/* The page                                                           */
	/* ------------------------------------------------------------------ */

	function doc() {
		try {
			const d = V.frame && V.frame.contentDocument;
			return d && d.body && d.body.childElementCount ? d : null;
		} catch (e) {
			return null;
		}
	}

	function fit() {
		V.scale = screen.clientWidth / WIDE;
		screen.style.setProperty('--k', V.scale);
		screen.style.setProperty('--h', Math.ceil(screen.clientHeight / V.scale) + 'px');
	}

	const plain = (address) => {
		try {
			const u = new URL(address, window.location.href);
			return (u.origin + u.pathname.replace(/\/+$/, '') + u.search).toLowerCase();
		} catch (e) {
			return '';
		}
	};

	function markTab() {
		tabs.querySelectorAll('[data-page]').forEach((b) => {
			if (Number(b.dataset.page) === V.page) {
				b.setAttribute('aria-current', 'page');
				b.scrollIntoView({ block: 'nearest', inline: 'nearest' });
			} else {
				b.removeAttribute('aria-current');
			}
		});
		const page = pages[V.page];
		document.getElementById('msh-site-open').href = page.open;
		if (!D.draft) {
			document.getElementById('msh-site-address').textContent = decodeURI(page.open).replace(/^https?:\/\//, '').replace(/\/$/, '');
		}
		const edit = document.getElementById('msh-site-edit');
		if (edit) {
			if (D.builder && page.slug) {
				edit.href = D.builder + '&msh-edit=' + encodeURIComponent(page.slug);
				edit.textContent = __('Edit website', 'my-site-hand');
			} else if (page.edit) {
				edit.href = page.edit;
				edit.textContent = __('Edit this page', 'my-site-hand');
			}
		}
	}

	/** Show a page. Resolves once it is there. */
	function show(index, again) {
		if (index === V.page && V.frame && !again) {
			return V.loaded;
		}
		const back = again && doc() ? V.frame.contentWindow.scrollY : 0;
		V.page = index;
		V.spots = [];
		draw();
		markTab();
		const old = V.frame;
		const frame = document.createElement('iframe');
		frame.className = 'is-next';
		frame.title = pages[index].title;
		frame.setAttribute('sandbox', D.draft ? 'allow-same-origin allow-scripts' : 'allow-same-origin');
		frame.src = pages[index].url;
		screen.querySelectorAll('iframe.is-next').forEach((f) => f.remove());
		V.loaded = new Promise((resolve) => {
			frame.addEventListener('load', () => {
				if (V.frame !== frame) {
					resolve(false);
					return;
				}
				const d = doc();
				document.getElementById('msh-site-blocked').hidden = !!d;
				if (d) {
					const style = d.createElement('style');
					style.textContent = '#wpadminbar{display:none!important}html{margin-top:0!important;scroll-padding-top:0!important}';
					d.head.append(style);
					// A link to another website would leave the frame empty.
					d.querySelectorAll('a[href]').forEach((a) => {
						if (a.origin !== window.location.origin) {
							a.target = '_blank';
						}
					});
					follow(d);
					if (back) {
						frame.contentWindow.scrollTo({ top: back, behavior: 'instant' });
					}
				}
				if (old && old !== frame) {
					old.remove();
				}
				frame.classList.remove('is-next');
				find();
				resolve(!!d);
			});
		});
		V.frame = frame;
		screen.insertBefore(frame, pins);
		return V.loaded;
	}

	/** Someone clicked a link inside the page: the tab follows. */
	function follow(d) {
		const here = plain(d.location.href);
		if (here === plain(pages[V.page].url)) {
			return;
		}
		const at = pages.findIndex((p) => plain(p.url) === here);
		if (at > -1) {
			V.page = at;
			markTab();
		}
	}

	/* ------------------------------------------------------------------ */
	/* Where things are                                                   */
	/* ------------------------------------------------------------------ */

	const meta = (row) => {
		try {
			return JSON.parse(row.dataset.fixMeta || '{}');
		} catch (e) {
			return {};
		}
	};

	/** The elements on a page that one finding is about. */
	function spotsOf(row, d, pageId) {
		const m = meta(row);
		if (m.old_url) {
			if (Number(row.dataset.objectId) !== pageId) {
				return [];
			}
			const wanted = plain(new URL(m.old_url, d.baseURI || window.location.href).href);
			return [...d.querySelectorAll('a[href]')].filter((a) => a.getAttribute('href') === m.old_url || plain(new URL(a.getAttribute('href'), d.baseURI || window.location.href).href) === wanted);
		}
		if (m.attachment_id) {
			const id = Number(m.attachment_id);
			const file = (things.pictures[id] || '').split('/').pop().replace(/(-\d+x\d+)?\.\w+$/, '');
			return [...d.querySelectorAll('img')].filter((img) => img.classList.contains('wp-image-' + id)
				|| (file && (img.getAttribute('src') || '').split('/').pop().replace(/(-\d+x\d+)?\.\w+(\?.*)?$/, '') === file));
		}
		if (m.post_id && Number(m.post_id) === pageId) {
			const spot = d.querySelector('main h1, h1, main h2, main');
			return spot ? [spot] : [];
		}
		return [];
	}

	const rows = (check) => [...check.querySelectorAll('.msh-hissue:not(.msh-hissue--fixed)')];
	const checks = () => (list ? [...list.querySelectorAll('.msh-todo .msh-hcheck')].filter((c) => !c.closest('[hidden]')) : []);
	const numberOf = (check) => check.querySelector('.msh-num-spot').textContent.trim();

	/** Look for every finding on the page in the frame. */
	function find() {
		const d = doc();
		V.spots = [];
		if (d && !D.draft) {
			checks().forEach((check) => rows(check).forEach((row) => {
				spotsOf(row, d, pages[V.page].id).filter((node) => node.getClientRects().length).forEach((node, i) => {
					if (i < 3) {
						V.spots.push({ node, row, check, number: numberOf(check) });
					}
				});
			}));
			// One number for each place, even when a check found several things there.
			const seen = new Map();
			V.spots = V.spots.filter((s) => {
				const key = seen.get(s.node) || new Set();
				if (key.has(s.check)) {
					return false;
				}
				seen.set(s.node, key.add(s.check));
				return true;
			});
		}
		V.spots.forEach(nameLink);
		draw();
	}

	/** A broken link is known by its words, not by its address. */
	function nameLink(spot) {
		const words = meta(spot.row).old_url && spot.node.textContent.trim().replace(/\s+/g, ' ');
		const title = spot.row.querySelector('.msh-hissue-title');
		if (words && !spot.row.dataset.named) {
			spot.row.dataset.named = '1';
			title.title = meta(spot.row).old_url;
			title.textContent = sprintf(
				/* translators: %s: words of a link on the page */
				__('“%s” leads to an error page', 'my-site-hand'), words.length > 60 ? words.slice(0, 60) + '…' : words);
		}
	}

	function draw() {
		pins.replaceChildren(...V.spots.map((spot) => {
			const b = make('button', 'msh-pin', spot.number);
			b.type = 'button';
			b.setAttribute('aria-label', spot.number + ': ' + spot.check.querySelector('.msh-hcheck-name').textContent);
			b.addEventListener('click', () => open(spot.check, spot.row, true));
			spot.pin = b;
			return b;
		}));
		V.ring = make('div', 'msh-ring');
		V.ring.hidden = true;
		pins.append(V.ring);
		place();
	}

	/** Keep the numbers on their spots while the page scrolls. */
	function place() {
		const taken = [];
		let ringed = false;
		V.spots.forEach((spot) => {
			const r = spot.node.getBoundingClientRect();
			const x = Math.min(r.right * V.scale, screen.clientWidth - 16);
			let y = r.top * V.scale;
			const seen = r.width && r.bottom * V.scale > 0 && y < screen.clientHeight;
			taken.forEach(([tx, ty]) => {
				if (Math.abs(tx - x) < 40 && Math.abs(ty - y) < 40) {
					y = ty + 44;
				}
			});
			spot.pin.hidden = !seen;
			if (seen) {
				taken.push([x, y]);
				spot.pin.style.left = Math.round(x) + 'px';
				spot.pin.style.top = Math.round(Math.max(y, 18)) + 'px';
			}
			const on = V.now === spot.row;
			spot.pin.classList.toggle('is-on', on);
			if (on && !ringed && r.width) {
				ringed = true;
				V.ring.hidden = !seen;
				V.ring.style.cssText = 'left:' + (r.left * V.scale - 8) + 'px;top:' + (r.top * V.scale - 8) + 'px;width:' + (r.width * V.scale + 16) + 'px;height:' + (r.height * V.scale + 16) + 'px';
			}
		});
		if (!ringed && V.ring) {
			V.ring.hidden = true;
		}
	}

	(function loop() {
		if (V.spots.length && !document.hidden) {
			try {
				place();
			} catch (e) { /* The page is being replaced. */ }
		}
		window.requestAnimationFrame(loop);
	})();

	/** Which page a finding is on: the one it belongs to, or where its picture was seen. */
	function pageOf(row) {
		const m = meta(row);
		if (m.attachment_id) {
			return V.where[m.attachment_id];
		}
		const id = Number(row.dataset.objectId);
		let at = pages.findIndex((p) => p.id && p.id === id);
		if (at < 0 && id && things.pages[id]) {
			at = pages.push(things.pages[id]) - 1;
			addTab(at);
		}
		return at < 0 ? undefined : at;
	}

	function addTab(at) {
		const b = make('button', '', pages[at].title);
		b.type = 'button';
		b.dataset.page = at;
		tabs.append(b);
	}

	/** Pictures do not say which page they are on, so read the pages once, one after another. */
	async function readPages() {
		const wanted = [...root.querySelectorAll('.msh-todo .msh-hissue')].filter((row) => meta(row).attachment_id);
		for (let i = 0; wanted.length && i < pages.length; i++) {
			let d = null;
			try {
				const res = await fetch(pages[i].url, { credentials: 'same-origin' });
				d = new DOMParser().parseFromString(await res.text(), 'text/html');
			} catch (e) {
				continue;
			}
			wanted.forEach((row) => {
				const id = meta(row).attachment_id;
				if (undefined === V.where[id] && spotsOf(row, d, pages[i].id).length) {
					V.where[id] = i;
				}
			});
		}
		// Pictures that visitors see come before those that only sit in the library.
		checks().forEach((check) => {
			const box = check.querySelector('.msh-hissues');
			const mine = [...box.children].filter((row) => meta(row).attachment_id);
			if (mine.length && 'true' !== check.querySelector('.msh-hcheck-head').getAttribute('aria-expanded')) {
				const at = (row) => (undefined === V.where[meta(row).attachment_id] ? 999 : V.where[meta(row).attachment_id]);
				mine.sort((x, y) => at(x) - at(y)).forEach((row) => box.append(row));
			}
		});
		counts();
	}

	/** A small number on each tab: how many things wait there. */
	function counts() {
		const sum = {};
		checks().forEach((check) => {
			new Set(rows(check).map(pageOf).filter((at) => undefined !== at)).forEach((at) => {
				sum[at] = (sum[at] || 0) + 1;
			});
		});
		tabs.querySelectorAll('[data-page]').forEach((b) => {
			const n = sum[b.dataset.page];
			const old = b.querySelector('em');
			if (old) {
				old.remove();
			}
			if (n) {
				const em = make('em', '', String(n));
				em.setAttribute('aria-label', sprintf(
					/* translators: %d: number of things to do on a page */
					_n('%d thing to do', '%d things to do', n, 'my-site-hand'), n));
				b.append(em);
			}
		});
	}

	/** Take people to the spot. */
	async function go(row) {
		V.now = row;
		const at = pageOf(row);
		if (undefined !== at && at !== V.page) {
			await show(at);
		} else {
			await V.loaded;
		}
		if (V.now !== row) {
			return;
		}
		const spot = V.spots.find((s) => s.row === row);
		if (!spot) {
			return;
		}
		const view = V.frame.contentWindow;
		const r = spot.node.getBoundingClientRect();
		view.scrollTo({ top: Math.max(0, view.scrollY + r.top + r.height / 2 - view.innerHeight / 2), behavior: calm ? 'instant' : 'smooth' });
		place();
	}

	/* ------------------------------------------------------------------ */
	/* The list                                                           */
	/* ------------------------------------------------------------------ */

	/** One job at a time: opening one closes the others. */
	function open(check, row, fromPage) {
		list.querySelectorAll('.msh-hcheck-head[aria-expanded="true"]').forEach((head) => {
			if (!check.contains(head)) {
				close(head);
			}
		});
		const head = check.querySelector('.msh-hcheck-head');
		if ('true' !== head.getAttribute('aria-expanded')) {
			head.setAttribute('aria-expanded', 'true');
			document.getElementById(head.getAttribute('aria-controls')).hidden = false;
		}
		const chosen = row || rows(check)[0];
		if (chosen) {
			step(check, chosen);
			go(chosen);
		}
		if (fromPage) {
			head.focus({ preventScroll: true });
			reveal(check);
		}
	}

	function close(head) {
		head.setAttribute('aria-expanded', 'false');
		document.getElementById(head.getAttribute('aria-controls')).hidden = true;
	}

	/** On a phone the page stays on top, so keep the open job just below it. */
	function reveal(check) {
		const stage = root.querySelector('.msh-site-stage');
		if ('sticky' === window.getComputedStyle(stage).position) {
			window.scrollBy({ top: check.getBoundingClientRect().top - stage.getBoundingClientRect().bottom - 6, behavior: calm ? 'instant' : 'smooth' });
		} else {
			check.scrollIntoView({ block: 'nearest' });
		}
	}

	/** Findings that can be repaired here are shown one after another. */
	function step(check, row) {
		const all = [...check.querySelectorAll('.msh-hissue')];
		const mendable = all.some((r) => r.dataset.fixType && 'delete' !== r.dataset.fixType);
		check.classList.toggle('is-stepping', mendable && all.length > 1);
		all.forEach((r) => r.classList.toggle('is-now', r === row));
		enrich(row);
		let bar = check.querySelector('.msh-steps');
		if (!mendable || all.length < 2) {
			return;
		}
		if (!bar) {
			bar = make('div', 'msh-steps');
			const count = make('span', 'msh-steps-count');
			const prev = make('button', 'msh-textlink', __('Back', 'my-site-hand'));
			const next = make('button', 'msh-textlink', __('Next', 'my-site-hand'));
			prev.type = 'button';
			next.type = 'button';
			prev.dataset.step = '-1';
			next.dataset.step = '1';
			bar.append(count, prev, next);
			check.querySelector('.msh-hissues').before(bar);
			bar.addEventListener('click', (e) => {
				const b = e.target.closest('[data-step]');
				if (!b) {
					return;
				}
				const rowsNow = [...check.querySelectorAll('.msh-hissue')];
				const at = rowsNow.findIndex((r) => r.classList.contains('is-now'));
				const to = rowsNow[at + Number(b.dataset.step)];
				if (to) {
					step(check, to);
					go(to);
					if (b.disabled) {
						bar.querySelector('button:not(:disabled)').focus();
					}
				}
			});
		}
		const at = all.indexOf(row);
		bar.querySelector('.msh-steps-count').textContent = sprintf(
			/* translators: 1: position of this item, 2: number of items */
			__('%1$d of %2$d', 'my-site-hand'), at + 1, all.length);
		bar.querySelector('[data-step="-1"]').disabled = 0 === at;
		bar.querySelector('[data-step="1"]').disabled = at === all.length - 1;
	}

	/** Show what the words are for: the picture, the result on Google, or the pages to link to. */
	function enrich(row) {
		const host = row && row.querySelector('.msh-hissue-fix');
		const input = host && host.querySelector('.msh-hissue-input');
		if (!input || row.dataset.rich) {
			return;
		}
		row.dataset.rich = '1';
		const m = meta(row);
		if (m.attachment_id && things.pictures[m.attachment_id]) {
			const pic = make('img', 'msh-hissue-pic');
			pic.src = things.pictures[m.attachment_id];
			pic.alt = '';
			row.prepend(pic);
			row.classList.add('has-pic');
		} else if (m.old_url) {
			const select = make('select', 'msh-select');
			select.setAttribute('aria-label', __('Choose one of your pages', 'my-site-hand'));
			select.append(new Option(__('Choose one of your pages', 'my-site-hand'), ''));
			const links = D.links || [];
			links.forEach(([title, url]) => {
				// Two pages can share a name; the address tells them apart.
				const twin = links.filter((other) => other[0] === title).length > 1;
				select.append(new Option(twin ? title + ' (' + decodeURI(new URL(url).pathname) + ')' : title, url));
			});
			select.addEventListener('change', () => {
				if (select.value) {
					input.value = select.value;
				}
			});
			host.prepend(select);
		} else if (m.post_id) {
			const page = things.pages[m.post_id];
			const box = make('div', 'msh-google');
			const text = make('span');
			const count = make('p', 'msh-google-count');
			box.append(make('small', '', page ? decodeURI(page.open).replace(/^https?:\/\//, '').replace(/\/$/, '').replace(/\//g, ' › ') : ''), make('b', '', page ? page.title : row.querySelector('.msh-hissue-title').textContent), text);
			const write = () => {
				const n = [...input.value].length;
				text.textContent = input.value || __('Google picks random words from the page.', 'my-site-hand');
				count.textContent = !n ? '' : n > 155
					? sprintf(
						/* translators: %d: number of letters */
						__('%d letters. Google may cut it after about 155.', 'my-site-hand'), n)
					: sprintf(
						/* translators: %d: number of letters */
						_n('%d letter. It fits.', '%d letters. It fits.', n, 'my-site-hand'), n);
			};
			input.addEventListener('input', write);
			write();
			host.prepend(box);
			host.append(count);
		}
	}

	/** Something was repaired: the number goes away and the next one comes up. */
	function repaired(row) {
		const check = row.closest('.msh-hcheck');
		const left = rows(check);
		counts();
		if (meta(row).old_url || meta(row).attachment_id) {
			show(V.page, true);
		} else {
			find();
		}
		window.setTimeout(() => {
			if (left.length) {
				step(check, left[0]);
				go(left[0]);
				const input = left[0].querySelector('.msh-hissue-input');
				if (input) {
					input.focus({ preventScroll: true });
				}
				return;
			}
			const next = checks().find((c) => rows(c).length);
			if (next) {
				open(next, null, true);
			} else {
				close(check.querySelector('.msh-hcheck-head'));
				V.now = null;
				place();
			}
		}, 900);
	}

	/* ------------------------------------------------------------------ */
	/* Start                                                              */
	/* ------------------------------------------------------------------ */

	tabs.addEventListener('click', (e) => {
		const b = e.target.closest('[data-page]');
		if (!b) {
			return;
		}
		const at = Number(b.dataset.page);
		const waiting = checks().map((c) => [c, rows(c).find((r) => pageOf(r) === at)]).find(([, r]) => r);
		if (waiting) {
			open(waiting[0], waiting[1]);
		} else {
			V.now = null;
			show(at);
		}
	});

	pins.className = 'msh-pins';
	screen.append(pins);
	new ResizeObserver(() => {
		fit();
		place();
	}).observe(screen);
	fit();
	if (pages.length) {
		show(0);
	} else {
		document.getElementById('msh-site-blocked').hidden = false;
	}

	if (list) {
		list.addEventListener('click', (e) => {
			const head = e.target.closest('.msh-hcheck-head');
			const row = e.target.closest('.msh-hissue');
			// health-scan.js opens and closes; it runs after this.
			if (head) {
				const check = head.closest('.msh-hcheck');
				window.setTimeout(() => {
					if ('true' === head.getAttribute('aria-expanded')) {
						open(check);
						reveal(check);
					} else {
						V.now = null;
						place();
					}
				}, 0);
			} else if (row && V.now !== row && row.closest('.msh-todo')) {
				step(row.closest('.msh-hcheck'), row);
				go(row);
			}
		});
		document.addEventListener('msh-health:fixed', (e) => repaired(e.detail.row));
		// The new report has new places: draw the screen from it.
		document.addEventListener('msh-health:done', () => {
			const url = new URL(window.location.href);
			url.searchParams.delete('msh-autoscan');
			url.searchParams.delete('msh-news');
			window.location.replace(url);
		});
		const first = list.querySelector('.msh-hcheck-head[aria-expanded="true"]');
		if (first) {
			step(first.closest('.msh-hcheck'), rows(first.closest('.msh-hcheck'))[0]);
			const row = rows(first.closest('.msh-hcheck'))[0];
			if (row) {
				V.loaded.then(() => go(row));
			}
		}
		readPages();
	}

	const said = {
		live: __('Your new website is live', 'my-site-hand'),
		updated: __('Your website is updated', 'my-site-hand'),
		undone: __('Your website is back the way it was', 'my-site-hand'),
		dropped: __('The draft is thrown away', 'my-site-hand'),
	}[D.news];
	if (said) {
		const url = new URL(window.location.href);
		url.searchParams.delete('msh-news');
		window.history.replaceState(null, '', url);
		const bar = make('div', 'msh-news');
		bar.setAttribute('role', 'status');
		bar.append(make('span', '', said));
		if (D.undoUrl) {
			const undo = make('a', '', __('Undo', 'my-site-hand'));
			undo.href = D.undoUrl;
			bar.append(undo);
		}
		root.append(bar);
		window.setTimeout(() => bar.classList.add('is-gone'), D.undoUrl ? 9000 : 4000);
	}
})();
