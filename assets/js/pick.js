/**
 * Choosing a design: one at a time, large, in every colour.
 *
 * What people see is the design itself, drawn by their own WordPress, so they
 * can scroll it and open its pages before anything is saved. The screenshot
 * only fills the moment until the page has loaded.
 *
 * @package MySiteHand
 */

/* global wp */

(function () {
	'use strict';

	const { __, _n, sprintf } = wp.i18n;

	/** Words people may type for each kind of business. */
	const words = () => ({
		health: __('dentist doctor clinic health teeth medical physio vet therapy', 'my-site-hand'),
		restaurant: __('restaurant cafe food bar bistro pizza chef catering bakery cakes', 'my-site-hand'),
		shop: __('shop store ceramics clothes fashion candles gifts sell products handmade', 'my-site-hand'),
		hospitality: __('hotel bed breakfast guest house villa resort rooms holiday', 'my-site-hand'),
		construction: __('builder architect construction house carpenter interior renovation garden', 'my-site-hand'),
		legal: __('law lawyer finance accountant tax attorney notary insurance adviser', 'my-site-hand'),
		education: __('school academy courses teacher lessons tutor music yoga training', 'my-site-hand'),
		travel: __('travel tours trips agency guide adventure walks', 'my-site-hand'),
		portfolio: __('designer portfolio studio photographer artist freelance illustrator', 'my-site-hand'),
		startup: __('startup app software saas tech product company', 'my-site-hand'),
	});

	window.mysitehandPick = function (X) {
		const { S, D, el, modal } = X;
		const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		const WIDE = 1440;
		const V = { slug: null, palettes: {}, asked: '', job: 0 };

		const site = () => S.sites.find((s) => s.slug === V.slug);
		const palette = () => V.palettes[V.slug] || (site().palettes[0] || {}).id || '';
		const isFirstPalette = () => !site().palettes.length || palette() === site().palettes[0].id;

		/** Designs that match what was typed, best first. All of them when nothing was typed. */
		function found() {
			const typed = V.asked.toLowerCase().split(/[^\p{L}\p{N}]+/u).filter((w) => w.length > 2);
			if (!typed.length) {
				return S.sites;
			}
			const known = words();
			const score = (s) => {
				const text = (s.name + ' ' + s.category + ' ' + s.description + ' ' + (known[s.category] || '')).toLowerCase().split(/[^\p{L}\p{N}]+/u);
				return typed.reduce((n, w) => n + (text.some((t) => t === w || (w.length > 3 && t.startsWith(w)) || (t.length > 3 && w.startsWith(t))) ? 1 : 0), 0);
			};
			return S.sites.map((s) => [score(s), s]).filter(([n]) => n).sort((a, b) => b[0] - a[0]).map(([, s]) => s);
		}

		function kinds() {
			const hits = found();
			const order = hits.concat(S.sites.filter((s) => !hits.includes(s)));
			V.list.replaceChildren(...order.map((s) => el('li', {},
				el('button', {
					type: 'button',
					dataset: { kind: s.slug },
					'aria-pressed': s.slug === V.slug ? 'true' : 'false',
					onclick: () => choose(s.slug),
				}, s.name))));
			V.none.hidden = !!hits.length;
			const on = V.list.querySelector('[aria-pressed="true"]');
			if (on && V.list.scrollWidth > V.list.clientWidth) {
				V.list.scrollLeft = on.offsetLeft - V.list.offsetLeft - 18;
			}
		}

		/** Name, colours and the one button. */
		function about() {
			const s = site();
			const chosen = palette();
			const current = s.palettes.find((p) => p.id === chosen);
			V.about.replaceChildren(...[
				el('div', {},
					el('h2', {}, s.name),
					el('p', {}, s.description.split(/(?<=\.)\s/).slice(0, 2).join(' '), ' ', sprintf(
						/* translators: %d: number of pages in a design */
						_n('%d page.', '%d pages.', s.pages.length, 'my-site-hand'), s.pages.length))),
				el('button', { type: 'button', class: 'msh-choose-use', onclick: use }, __('Use this design', 'my-site-hand')),
				D.isBlockTheme && s.palettes.length > 1
					? el('div', { class: 'msh-choose-colours', role: 'group', 'aria-label': __('Colours', 'my-site-hand') },
						s.palettes.map((p) => el('button', {
							type: 'button',
							dataset: { pal: p.id },
							'aria-pressed': p.id === chosen ? 'true' : 'false',
							'aria-label': p.name,
							title: p.name,
							onclick: () => colour(p.id),
						}, el('i', { style: '--a:' + (p.colors.accent || p.colors.base) + ';--b:' + p.colors.primary }))),
						el('span', {}, current ? current.name : ''))
					: null,
			].filter(Boolean));
		}

		function address() {
			const url = new URL(D.lookUrl);
			url.searchParams.set('msh_look', V.slug);
			url.searchParams.set('msh_palette', palette());
			url.searchParams.set('msh_frame', '1');
			return url.toString();
		}

		function fit() {
			if (!V.screen || !V.screen.isConnected) {
				return;
			}
			const scale = V.screen.clientWidth / WIDE;
			V.screen.style.setProperty('--k', scale);
			V.screen.style.setProperty('--h', Math.ceil(V.screen.clientHeight / scale) + 'px');
		}

		/** Load the real design behind what is shown, then swap. */
		function load(keepPlace) {
			V.screen.querySelectorAll('iframe.is-next').forEach((f) => f.remove());
			if (!D.isBlockTheme) {
				return;
			}
			const old = V.screen.querySelector('iframe');
			let top = 0;
			try {
				top = keepPlace && old ? old.contentWindow.scrollY : 0;
			} catch (e) { /* Another origin. */ }
			const frame = el('iframe', {
				class: 'is-next',
				src: address(),
				title: sprintf(
					/* translators: %s: name of a design */
					__('The %s design. Scroll it, and open its pages from the menu.', 'my-site-hand'), site().name),
				sandbox: 'allow-same-origin allow-scripts',
			});
			frame.addEventListener('load', () => {
				if (!frame.classList.contains('is-next')) {
					return;
				}
				let ok = false;
				try {
					ok = !!frame.contentDocument.querySelector('.wp-site-blocks, main');
					frame.contentWindow.scrollTo({ top, behavior: 'instant' });
				} catch (e) { /* It may not be shown in a frame. The picture stays. */ }
				if (!ok) {
					frame.remove();
					return;
				}
				frame.classList.remove('is-next');
				if (old) {
					old.remove();
				}
				V.screen.classList.add('is-live');
				V.node.classList.remove('is-colouring');
			});
			V.screen.append(frame);
			fit();
		}

		function poster() {
			const s = site();
			const base = (s.palettes.find((p) => p.id === palette()) || { colors: {} }).colors.base;
			V.screen.style.backgroundColor = base || '';
			V.picture.hidden = !s.screenshots[0] || !isFirstPalette();
			if (s.screenshots[0]) {
				V.picture.src = s.screenshots[0];
			}
			V.picture.alt = sprintf(
				/* translators: %s: name of a design */
				__('Home page of the %s design', 'my-site-hand'), s.name);
		}

		async function choose(slug) {
			if (slug === V.slug) {
				return;
			}
			const job = ++V.job;
			V.slug = slug;
			V.list.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', b.dataset.kind === slug ? 'true' : 'false'));
			about();
			if (!calm) {
				V.carry.classList.add('is-away');
			}
			const next = new Image();
			next.src = site().screenshots[0] || '';
			await Promise.all([
				Promise.race([next.decode().catch(() => {}), new Promise((r) => setTimeout(r, 1500))]),
				new Promise((r) => setTimeout(r, calm ? 0 : 330)),
			]);
			if (job !== V.job || !V.node.isConnected) {
				return;
			}
			V.screen.querySelectorAll('iframe').forEach((f) => f.remove());
			V.screen.classList.remove('is-live');
			poster();
			load();
			V.carry.classList.remove('is-away');
		}

		function colour(id) {
			V.palettes[V.slug] = id;
			about();
			V.about.querySelector('[data-pal="' + CSS.escape(id) + '"]').focus();
			V.node.classList.add('is-colouring');
			load(true);
		}

		async function use() {
			const s = site();
			if (!D.isBlockTheme) {
				const note = document.getElementById('msh-sb-theme-notice');
				if (note) {
					note.scrollIntoView({ block: 'center' });
					const go = note.querySelector('button');
					if (go) {
						go.focus();
					}
				}
				return;
			}
			const input = el('input', { type: 'text', id: 'msh-choose-name', class: 'msh-sb-input', maxlength: 60, autocomplete: 'organization' });
			const asked = modal({
				title: __('What is it called?', 'my-site-hand'),
				body: el('div', { class: 'msh-choose-ask' },
					el('label', { for: 'msh-choose-name' }, __('Name of your business', 'my-site-hand')),
					input,
					el('p', {}, S.live
						? __('It opens as a private draft. Your live website stays as it is.', 'my-site-hand')
						: __('It opens as a private draft. Nobody sees it until you say so.', 'my-site-hand'))),
				actions: [
					{ label: __('Not yet', 'my-site-hand'), value: null },
					{ label: __('Open my draft', 'my-site-hand'), class: 'msh-btn--primary', value: true },
				],
			});
			input.value = S.live || !D.siteName || /^(my )?(wordpress|site|blog|website)( website| site)?$/i.test(D.siteName) ? '' : D.siteName;
			input.focus();
			input.select();
			input.addEventListener('keydown', (e) => {
				if ('Enter' === e.key && !e.isComposing) {
					e.preventDefault();
					input.closest('.msh-sb-modal').querySelector('.msh-btn--primary').click();
				}
			});
			if (await asked) {
				X.useSite(s, { palette: palette(), name: input.value.trim() });
			}
		}

		function draw(root) {
			const start = V.slug || (S.staged && S.sites.some((s) => s.slug === S.staged.slug) ? S.staged.slug : null)
				|| (S.live && S.sites.some((s) => s.slug === S.live.slug) ? S.live.slug : null)
				|| (S.sites.find((s) => 'dental-clinic' === s.slug) || S.sites[0] || {}).slug;
			if (!start) {
				root.replaceChildren(el('p', {}, __('No designs were found. Install the plugin again to get them back.', 'my-site-hand')));
				return;
			}
			V.slug = start;
			V.list = el('ul', { class: 'msh-choose-kinds' });
			V.none = el('p', { hidden: true, role: 'status' }, __('No exact match. Any of these can become yours: change the words and pictures.', 'my-site-hand'));
			V.about = el('div', { class: 'msh-choose-about' });
			V.picture = el('img', { alt: '' });
			V.screen = el('div', { class: 'msh-choose-screen' }, V.picture);
			V.carry = el('div', { class: 'msh-choose-carry' },
				V.screen,
				el('img', { class: 'msh-choose-hand', src: D.imagesUrl + 'hand-grip.webp', alt: '' }));
			const input = el('input', {
				type: 'text',
				id: 'msh-choose-q',
				autocomplete: 'off',
				placeholder: __('I bake wedding cakes', 'my-site-hand'),
				value: V.asked,
				oninput: () => {
					V.asked = input.value;
					kinds();
					const hits = found();
					clearTimeout(V.typing);
					if (V.asked.trim().length > 2 && hits.length && !hits.includes(site())) {
						V.typing = setTimeout(() => choose(hits[0].slug), 350);
					}
				},
			});
			const link = (label, href, first) => el('a', { href, dataset: first ? { mshWelcome: '1' } : {} }, label);
			const other = S.staged
				? [link(__('Back to my draft', 'my-site-hand'), D.websiteUrl)]
				: S.live || !D.isFirst
				? [link(__('Back to my website', 'my-site-hand'), D.websiteUrl)]
				: [
					el('p', {}, __('Already have a website?', 'my-site-hand')),
					link(__('Check it for problems', 'my-site-hand'), D.websiteUrl + '&msh-autoscan=1', true),
					link(__('Connect an AI app', 'my-site-hand'), D.appsUrl, true),
				];

			V.node = el('div', { class: 'msh-choose' },
				el('div', { class: 'msh-choose-ask-side' },
					el('h1', {}, __('What is your website for?', 'my-site-hand')),
					el('label', { for: 'msh-choose-q' }, __('Say it in your own words, or pick one below', 'my-site-hand'), input),
					V.none,
					V.list,
					el('div', { class: 'msh-choose-other' }, ...other)),
				el('div', { class: 'msh-choose-show' }, V.about, V.carry));
			root.replaceChildren(V.node);
			kinds();
			about();
			poster();
			load();
			if (V.watch) {
				V.watch.disconnect();
			}
			V.watch = new ResizeObserver(fit);
			V.watch.observe(V.screen);
		}

		return { draw };
	};
})();
