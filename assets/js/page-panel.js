/**
 * Site Builder: the white side of the page editor.
 *
 * It shows what can be done with the thing that was clicked, and otherwise
 * the few choices that belong to the whole website. page-editor.js decides
 * which view is open; everything here only draws it.
 */
(function () {
	'use strict';

	const { __, _n, sprintf } = wp.i18n;

	/**
	 * @param {Object} X What site-builder.js shares: state, helpers and saving.
	 * @param {Object} P What page-editor.js shares: the open view and ways to change it.
	 */
	window.mysitehandPagePanel = function (X, P) {
		const { S, D, el, toast } = X;

		const details = () => S.details[S.staged.slug];
		const slotById = (id) => details().slots.find((slot) => slot.id === id);
		const layoutOf = (page) => details().layout[page] || [];
		const pageOf = (slug) => details().page_list.find((p) => p.slug === slug) || details().page_list[0];
		const same = (a, b) => JSON.stringify(a) === JSON.stringify(b);
		const plain = (html) => {
			const box = document.createElement('div');
			box.append(...window.mysitehandRichText.cleanNodes(String(html).replace(/<br\s*\/?>/gi, ' ')));
			return box.textContent.replace(/\s+/g, ' ').trim();
		};

		const button = (label, run, options) => el('button', Object.assign({ type: 'button', class: 'msh-pp-btn', onclick: run }, options || {}), label);
		const link = (label, run, options) => button(label, run, Object.assign({ class: 'msh-pp-link' }, options || {}));
		const back = () => link(__('Back', 'my-site-hand'), () => P.home(), { class: 'msh-pp-link msh-pp-back' });
		const title = (text) => el('h2', { class: 'msh-pp-title' }, text);
		const sub = (text) => el('h3', { class: 'msh-pp-sub' }, text);
		const note = (text) => el('p', { class: 'msh-pp-note' }, text);
		const part = (label, ...nodes) => el('div', { class: 'msh-pp-part' }, sub(label), nodes);

		/** A row of choices, one of them on. */
		function choices(label, options, current, choose, extra) {
			return el('div', { class: 'msh-pp-seg' + (extra ? ' ' + extra : ''), role: 'group', 'aria-label': label, style: '--n:' + options.length },
				options.map(([value, text, attrs]) => button(text, () => value !== current && choose(value), Object.assign({
					class: '',
					'aria-pressed': value === current ? 'true' : 'false',
					dataset: { k: label + value },
				}, attrs || {}))));
		}

		/* -------------------------------------------------------------- */
		/* Nothing chosen                                                 */
		/* -------------------------------------------------------------- */

		function home() {
			const places = [
				['look', __('Colours and letters', 'my-site-hand')],
				['details', __('Phone, address, hours', 'my-site-hand')],
				['pages', __('Pages and menu', 'my-site-hand')],
				['sections', __('Sections on this page', 'my-site-hand')],
				D.ai ? ['ai', __('Let AI do the first draft', 'my-site-hand')] : null,
			].filter(Boolean);
			return [
				el('div', { class: 'msh-pp-hello' },
					title(__('Click anything to change it', 'my-site-hand')),
					note(X.continuing()
						? __('Words, pictures, buttons, whole sections. Visitors see nothing until you press Update.', 'my-site-hand')
						: __('Words, pictures, buttons, whole sections. Nobody sees it until you put it live.', 'my-site-hand'))),
				el('ul', { class: 'msh-pp-places' }, places.map(([view, label]) => el('li', {}, button(label, () => P.open(view), { class: '', dataset: { k: view } })))),
				el('div', { class: 'msh-pp-quiet' },
					link(__('Edit as a form', 'my-site-hand'), async () => {
						await X.flush();
						X.setMode('form');
					}),
					link(__('Delete this draft', 'my-site-hand'), () => X.discard(), { class: 'msh-pp-link is-danger' })),
				el('div', { class: 'msh-pp-hand', 'aria-hidden': 'true' }, el('img', { src: D.imagesUrl + 'hand-one.webp', alt: '' })),
			];
		}

		/* -------------------------------------------------------------- */
		/* Words and pictures                                             */
		/* -------------------------------------------------------------- */

		/** The page and section something is in, or that it is everywhere. */
		function whereIs(slot) {
			const group = details().groups.find((g) => g.id === slot.group);
			if (!group || 'site' === group.page) {
				return __('Every page', 'my-site-hand');
			}
			const page = details().page_list.find((p) => p.slug === group.page);
			const entry = layoutOf(group.page).find((e) => group.page + '/' + e.id === group.id);
			return (page ? page.title : group.page) + ', ' + (entry ? entry.label : group.label);
		}

		function room(slot) {
			const left = slot.max - plain(X.value(slot)).length;
			return left > 0
				? sprintf(
					/* translators: %d: number of letters */
					_n('%d letter left.', '%d letters left.', left, 'my-site-hand'), left)
				: __('That is as long as it can get here.', 'my-site-hand');
		}

		function sectionLink(section) {
			return section && P.sectionName(section) ? link(sprintf(
				/* translators: %s: section name */
				__('The whole section: %s', 'my-site-hand'), P.sectionName(section)), () => P.select(section)) : null;
		}

		function text(sel) {
			const slot = slotById(sel.slot);
			if (!slot) {
				return home();
			}
			const count = slot.max ? el('span', { class: 'msh-pp-room' }) : null;
			const first = link(__('Go back to the first words', 'my-site-hand'), () => {
				X.resetSlot(slot);
				P.sync(slot.id, true);
				X.scheduleSave(true);
			});
			const wrap = el('div', { class: 'msh-pp-part', dataset: { slot: slot.id } });
			wrap._refreshValue = () => P.touch(slot.id);
			const target = sel.link && slotById(sel.link);
			const shared = details().groups.some((g) => g.id === slot.group && 'site' === g.page);
			P.onTouch((id) => {
				if (!id || id === slot.id) {
					if (count) {
						count.textContent = room(slot) + ' ';
					}
					first.hidden = !X.isEdited(slot);
				}
			});
			return [
				back(),
				title(slot.label),
				el('p', { class: 'msh-pp-note' }, count, shared ? __('This is on every page. Change it once, here.', 'my-site-hand') : __('Type straight on the page.', 'my-site-hand')),
				slot.hint ? note(slot.hint) : null,
				target ? part(__('Where does it go?', 'my-site-hand'), X.parts().linkField(target, 'msh-pp-link-to', () => {})) : null,
				D.ai && X.aiWritable(slot) ? el('div', { class: 'msh-pp-part' }, button(__('Say it another way', 'my-site-hand'), () => X.aiRewrite(slot, wrap)), wrap) : wrap,
				el('div', { class: 'msh-pp-acts' }, first, sectionLink(sel.section)),
			];
		}

		/** The last pictures added to the media library, one click away. */
		let library = null;
		function recent(slot) {
			const list = el('ul', { class: 'msh-pp-photos' });
			const show = (items) => {
				const now = Number(X.value(slot));
				list.replaceChildren(...items.map((item) => el('li', {}, button(el('img', { src: item.small, alt: '', loading: 'lazy' }), () => {
					X.useImage(slot, item.id, item.full, item.small);
					show(items);
				}, { class: '', 'aria-label': item.name, 'aria-pressed': item.id === now ? 'true' : 'false' }))));
				list.hidden = !items.length;
			};
			list.hidden = true;
			if (library) {
				show(library);
			}
			const url = new URL(D.mediaUrl, window.location.href);
			url.searchParams.set('media_type', 'image');
			url.searchParams.set('per_page', '12');
			url.searchParams.set('_fields', 'id,title,alt_text,source_url,media_details');
			fetch(url, { credentials: 'same-origin', headers: { 'X-WP-Nonce': D.nonce } })
				.then((res) => (res.ok ? res.json() : []))
				.then((items) => {
					library = items.filter((item) => item.source_url).map((item) => {
						const sizes = (item.media_details && item.media_details.sizes) || {};
						return {
							id: item.id,
							full: item.source_url,
							small: ((sizes.medium || sizes.thumbnail) || {}).source_url || item.source_url,
							name: item.alt_text || plain((item.title && item.title.rendered) || '') || __('Picture', 'my-site-hand'),
						};
					});
					show(library);
				})
				.catch(() => {});
			return list;
		}

		function picture(sel) {
			const slots = sel.slots.map(slotById).filter(Boolean);
			if (!slots.length) {
				return home();
			}
			const alt = 1 === slots.length && sel.alt && slotById(sel.alt);
			const target = sel.link && slotById(sel.link);
			return [
				back(),
				title(__('Change the picture', 'my-site-hand')),
				slots.map((slot) => {
					const first = link(__('Go back to the first picture', 'my-site-hand'), () => {
						X.resetSlot(slot);
						X.scheduleSave(true);
					});
					P.onTouch((id) => {
						if (!id || id === slot.id) {
							first.hidden = !X.isEdited(slot);
						}
					});
					return el('div', { class: 'msh-pp-part' },
						slots.length > 1 ? sub(slot.label) : null,
						button(__('Choose or upload a picture', 'my-site-hand'), () => X.pickImage(slot, () => P.touch(slot.id)), { class: 'msh-pp-btn is-main' }),
						1 === slots.length ? recent(slot) : null,
						first);
				}),
				alt ? el('div', { class: 'msh-pp-part' }, X.field(alt), note(__('Read out loud to blind visitors, and read by Google.', 'my-site-hand'))) : null,
				target ? part(__('Where does it go?', 'my-site-hand'), X.parts().linkField(target, 'msh-pp-link-to', () => {})) : null,
				el('div', { class: 'msh-pp-acts' }, sectionLink(sel.section)),
			];
		}

		/* -------------------------------------------------------------- */
		/* One section                                                    */
		/* -------------------------------------------------------------- */

		const groupSlots = (id) => details().slots.filter((slot) => slot.group === id && slot.id !== X.parts().LOGO);

		function fold(label, fill, open) {
			const box = el('details', { class: 'msh-pp-fold', open }, el('summary', {}, label));
			const draw = () => {
				if (box.open && 1 === box.children.length) {
					box.append(el('div', { class: 'msh-pp-fold-body' }, fill()));
				}
			};
			box.addEventListener('toggle', draw);
			draw();
			return box;
		}

		function section(sel) {
			if ('site/header' === sel.section || 'site/footer' === sel.section) {
				const top = 'site/header' === sel.section;
				return [
					back(),
					title(top ? __('Top of every page', 'my-site-hand') : __('Bottom of every page', 'my-site-hand')),
					note(__('Click any words on the page, or change them here. It is the same on every page.', 'my-site-hand')),
					X.groupFields(groupSlots(sel.section)),
					el('div', { class: 'msh-pp-row' },
						button(__('Pages and menu', 'my-site-hand'), () => P.open('pages')),
						button(top ? __('Logo', 'my-site-hand') : __('Phone, address, hours', 'my-site-hand'), () => P.open('details'))),
				];
			}

			const cut = sel.section.indexOf('/');
			const page = sel.section.slice(0, cut);
			const entries = layoutOf(page);
			const entry = entries.find((e) => page + '/' + e.id === sel.section);
			if (!entry) {
				return home();
			}
			const shown = entries.filter((e) => !e.hidden);
			const at = shown.indexOf(entry);
			const style = entry.style || {};
			const colors = S.staged.colors || {};
			const act = (action) => () => P.act(sel.section, action);
			const set = (key) => (value) => X.saveLayout(page, entries.map((e) => (e === entry ? Object.assign({}, e, { style: Object.assign({}, style, { [key]: value }) }) : e)));
			const options = details().style_options || {};
			const own = __('As designed', 'my-site-hand');
			const names = {
				bg: { '': own, base: __('Plain', 'my-site-hand'), surface: __('Soft', 'my-site-hand'), accent: __('Tint', 'my-site-hand'), primary: __('Main', 'my-site-hand'), contrast: __('Strong', 'my-site-hand') },
				space: { '': own, none: __('None', 'my-site-hand'), small: __('Small', 'my-site-hand'), medium: __('Medium', 'my-site-hand'), large: __('Large', 'my-site-hand') },
				align: { '': own, left: __('Left', 'my-site-hand'), center: __('Centre', 'my-site-hand'), right: __('Right', 'my-site-hand') },
			};
			const on = { primary: 'on-primary', contrast: 'base' };
			const row = (key, label, extra) => part(label, choices(label, options[key].map((value) => [value, names[key][value], {
				dataset: { k: key + value, look: key + ':' + value },
				style: 'bg' === key && value ? 'background:' + colors[value] + ';color:' + colors[on[value] || 'contrast'] : null,
			}]), style[key] || '', set(key), extra));
			const slots = groupSlots(sel.section);
			return [
				back(),
				title(entry.label),
				el('div', { class: 'msh-pp-row' },
					button(__('Move up', 'my-site-hand'), act('up'), { disabled: at < 1, dataset: { k: 'up' } }),
					button(__('Move down', 'my-site-hand'), act('down'), { disabled: at > shown.length - 2, dataset: { k: 'down' } })),
				options.bg && !entry.photo ? row('bg', __('Background', 'my-site-hand'), 'is-tiles') : null,
				options.space ? row('space', __('Space above and below', 'my-site-hand'), 'is-first') : null,
				options.align ? row('align', __('Words sit', 'my-site-hand'), 'is-first') : null,
				slots.length ? fold(__('All its words and pictures', 'my-site-hand'), () => X.groupFields(slots)) : null,
				el('div', { class: 'msh-pp-acts' },
					link(__('Add a section below', 'my-site-hand'), act('add')),
					link(__('Make a copy', 'my-site-hand'), act('duplicate')),
					link(__('Hide it', 'my-site-hand'), act('hide')),
					entry.type || entry.copy ? link(__('Remove it', 'my-site-hand'), act('remove'), { class: 'msh-pp-link is-danger' }) : null),
			];
		}

		/* -------------------------------------------------------------- */
		/* The whole website                                              */
		/* -------------------------------------------------------------- */

		function look() {
			const all = details();
			const state = S.staged.state;
			const design = state.design || {};
			const options = all.design_options || {};
			X.loadFonts(all);
			const brand = el('input', { type: 'color', id: 'msh-pp-brand', value: state.custom_color || (S.staged.colors && S.staged.colors.primary) || '#1b4fd8',
				onchange: (e) => X.saveDesign({ custom_color: e.target.value, design: { palette: null } }) });
			const set = (key) => (value) => X.saveDesign({ design: { [key]: value } });
			return [
				back(),
				title(__('Colours and letters', 'my-site-hand')),
				el('ul', { class: 'msh-pp-pals' }, all.palettes.map((p) => {
					const on = !state.custom_color && !design.palette && state.palette === p.id;
					return el('li', {}, button(el('span', { style: 'color:' + p.colors.contrast }, p.name), () => on || X.saveDesign({ palette: p.id, design: { palette: null } }), {
						class: '',
						'aria-pressed': on ? 'true' : 'false',
						dataset: { k: 'pal' + p.id },
						style: 'background:linear-gradient(90deg,' + p.colors.base + ' 0 46%,' + p.colors.accent + ' 0 70%,' + p.colors.primary + ' 0)',
					}));
				})),
				el('div', { class: 'msh-pp-part' },
					el('label', { class: 'msh-pp-own', for: 'msh-pp-brand' }, brand, __('Use my own brand colour', 'my-site-hand')),
					state.custom_color ? link(__('Forget my colour', 'my-site-hand'), () => X.saveDesign({ palette: state.palette, design: { palette: null } })) : null,
					D.ai ? link(__('Let AI suggest colours', 'my-site-hand'), () => X.aiColors()) : null,
					X.paletteEditor()),
				options.mode ? part(__('Light or dark', 'my-site-hand'),
					design.palette ? note(__('You picked every colour yourself, so they are used as they are.', 'my-site-hand')) : null,
					choices(__('Light or dark', 'my-site-hand'), options.mode.map((v) => [v, X.optionLabel('mode', v), { disabled: !!design.palette }]), design.mode, set('mode'))) : null,
				part(__('Letters', 'my-site-hand'), el('div', { class: 'msh-pp-fonts' }, all.font_pairs.map((f) => button(
					el('span', { style: 'font-family:' + f.heading.fontFamily + ';font-weight:' + (f.heading.fontWeight || 600) }, 'Aa'),
					() => state.font_pair === f.id || X.saveDesign({ font_pair: f.id }), {
						class: '',
						'aria-pressed': state.font_pair === f.id ? 'true' : 'false',
						'aria-label': f.name,
						dataset: { k: 'font' + f.id, name: f.name },
					})))),
				options.corners ? part(__('Corners', 'my-site-hand'), el('div', { class: 'msh-pp-corners' }, options.corners.map((v) => button(
					[el('i', { class: 'is-' + v }), X.optionLabel('corners', v)], () => design.corners === v || set('corners')(v), {
						class: '',
						'aria-pressed': design.corners === v ? 'true' : 'false',
						dataset: { k: 'corner' + v },
					})))) : null,
				options.spacing ? part(__('Space between things', 'my-site-hand'), choices(__('Space between things', 'my-site-hand'), options.spacing.map((v) => [v, X.optionLabel('spacing', v)]), design.spacing, set('spacing'), 'is-first')) : null,
			];
		}

		function business() {
			const cards = X.parts().cards;
			const groups = X.sharedGroups(details().groups).filter((g) => !['site/header', 'site/footer'].includes(g.id));
			return [
				back(),
				title(__('Change it once, everywhere', 'my-site-hand')),
				groups.filter((g) => 'site/basics' === g.id).map((g) => X.groupFields(groupSlots(g.id))),
				cards.logo(),
				groups.filter((g) => 'site/basics' !== g.id).map((g) => fold(g.label, () => X.groupFields(groupSlots(g.id)))),
				cards.social(),
			];
		}

		const pages = () => [
			back(),
			title(__('Pages and menu', 'my-site-hand')),
			X.parts().cards.menu(),
			X.parts().cards.pages(),
		];

		function sections() {
			const page = P.page();
			const entries = layoutOf(page);
			const shown = entries.filter((e) => !e.hidden);
			return [
				back(),
				title(sprintf(
					/* translators: %s: page title */
					__('Sections on %s', 'my-site-hand'), pageOf(page).title)),
				el('p', { class: 'msh-pp-note is-wide-only' }, __('You can also drag them in the small page on the left.', 'my-site-hand')),
				el('ol', { class: 'msh-pp-list' }, entries.map((entry) => {
					const id = page + '/' + entry.id;
					const at = shown.indexOf(entry);
					return el('li', { class: entry.hidden ? 'is-hidden' : '' },
						button(entry.label, () => P.select(id), { class: 'msh-pp-name', disabled: entry.hidden, dataset: { k: 'name' + id } }),
						el('span', {}, entry.hidden
							? link(__('Show it', 'my-site-hand'), () => X.saveLayout(page, entries.map((e) => (e === entry ? Object.assign({}, e, { hidden: false }) : e)), { section: id }), { 'aria-label': sprintf(
								/* translators: %s: section name */
								__('Show %s', 'my-site-hand'), entry.label) })
							: [
								link(__('Up', 'my-site-hand'), () => P.act(id, 'up'), { disabled: 0 === at, dataset: { k: 'up' + id }, 'aria-label': sprintf(
									/* translators: %s: section name */
									__('Move %s up', 'my-site-hand'), entry.label) }),
								link(__('Down', 'my-site-hand'), () => P.act(id, 'down'), { disabled: at === shown.length - 1, dataset: { k: 'down' + id }, 'aria-label': sprintf(
									/* translators: %s: section name */
									__('Move %s down', 'my-site-hand'), entry.label) }),
							]));
				})),
				button(__('Add a section', 'my-site-hand'), () => P.add(entries.length)),
			];
		}

		function add() {
			return [
				back(),
				title(__('What should come here?', 'my-site-hand')),
				el('ul', { class: 'msh-pp-types' }, (details().section_types || []).map((t) => el('li', {}, button([
					el('img', { src: D.imagesUrl + 'sections/' + t.type + '.webp', alt: '', width: 480, height: 270, loading: 'lazy', onerror: (e) => e.target.remove() }),
					el('strong', {}, t.label),
					el('small', {}, t.description),
				], () => P.place(t.type), { class: '', dataset: { type: t.type } })))),
			];
		}

		const ai = () => [
			back(),
			title(__('Let AI do the first draft', 'my-site-hand')),
			note(__('It works in this draft only. You see every line before you keep it, and Undo takes it all back.', 'my-site-hand')),
			el('ul', { class: 'msh-pp-places' },
				el('li', {}, button(__('Write the words for me', 'my-site-hand'), () => X.aiFill(details()), { class: '' })),
				el('li', {}, button(__('Try another layout and colours', 'my-site-hand'), () => X.aiRedesign(), { class: '' }))),
		];

		/* -------------------------------------------------------------- */
		/* What visitors will see change                                  */
		/* -------------------------------------------------------------- */

		/** How a value reads to a person. */
		function words(slot, value) {
			if ('' === String(value || '')) {
				return '';
			}
			if ('link' === slot.type) {
				return X.parts().describeLink(value);
			}
			if ('icon' === slot.type) {
				return ((D.icons || {})[value] || {}).label || String(value);
			}
			if ('images' === slot.type) {
				const n = String(value).split(',').filter(Boolean).length;
				return sprintf(
					/* translators: %d: number of pictures */
					_n('%d picture', '%d pictures', n, 'my-site-hand'), n);
			}
			return plain(value);
		}

		function sectionChange(slug, was, is) {
			const names = {};
			layoutOf(slug).forEach((e) => (names[e.id] = e.label));
			const old = {};
			was.forEach((e) => (old[e.id] = e));
			const now = {};
			is.forEach((e) => (now[e.id] = e));
			const both = (list, other) => list.map((e) => e.id).filter((id) => other[id]);
			const label = (list) => list.map((e) => names[e.id] || e.id).join(', ');
			const lines = [];
			const say = (list, text) => list.length && lines.push(sprintf(text, label(list)));
			/* translators: %s: section names */
			say(is.filter((e) => !old[e.id] && !e.hidden), __('New: %s.', 'my-site-hand'));
			/* translators: %s: section names */
			say(is.filter((e) => old[e.id] && old[e.id].hidden && !e.hidden), __('Shown again: %s.', 'my-site-hand'));
			/* translators: %s: section names */
			say(is.filter((e) => old[e.id] && !old[e.id].hidden && e.hidden), __('Hidden: %s.', 'my-site-hand'));
			/* translators: %s: section names */
			say(is.filter((e) => old[e.id] && !e.hidden && (!same(old[e.id].style, e.style) || !same(old[e.id].edit, e.edit))), __('Arranged differently: %s.', 'my-site-hand'));
			const gone = was.filter((e) => !now[e.id]).length;
			if (gone) {
				lines.push(sprintf(
					/* translators: %d: number of sections */
					_n('%d section taken out.', '%d sections taken out.', gone, 'my-site-hand'), gone));
			}
			if (!same(both(was, now), both(is, old))) {
				lines.push(__('In a new order.', 'my-site-hand'));
			}
			return lines.join(' ');
		}

		/**
		 * Every difference between the live site and the draft, each with a
		 * way to put it back. Null when there is no live site to compare with.
		 */
		function changes() {
			const live = details() && details().live;
			if (!live || !X.continuing()) {
				return null;
			}
			const from = live.state;
			const to = S.staged.state;
			const was = from.values || {};
			const is = to.values || {};
			const has = (values, id) => Object.prototype.hasOwnProperty.call(values, id);
			const known = {};
			details().slots.forEach((slot) => (known[slot.id] = slot));
			// Words in a section that is new are part of that section.
			const fresh = new Set();
			Object.keys(to.layout).forEach((slug) => {
				const old = from.layout[slug] || [];
				to.layout[slug].forEach((e) => old.some((o) => o.id === e.id) || fresh.add(slug + '/' + e.id));
			});
			const out = [];

			[...new Set(Object.keys(was).concat(Object.keys(is)))].forEach((id) => {
				const slot = known[id];
				if (!slot || fresh.has(slot.group) || (has(was, id) === has(is, id) && was[id] === is[id])) {
					return;
				}
				const image = 'image' === slot.type;
				const picture = (values, images, extra) => (has(values, id) ? (extra && extra[id]) || (images && images[id]) || '' : slot.default);
				out.push({
					title: slot.label,
					where: whereIs(slot),
					image,
					old: image ? picture(was, live.images) : words(slot, has(was, id) ? was[id] : slot.default),
					now: image ? picture(is, S.staged.images, S.imageUrls) : words(slot, has(is, id) ? is[id] : slot.default),
					back: (state) => {
						if (has(was, id)) {
							state.values[id] = was[id];
						} else {
							delete state.values[id];
						}
					},
				});
			});

			Object.keys(to.layout).forEach((slug) => {
				const page = details().page_list.find((p) => p.slug === slug);
				if (!page || !from.layout[slug] || same(from.layout[slug], to.layout[slug])) {
					return;
				}
				out.push({
					title: __('Sections', 'my-site-hand'),
					where: page.title,
					now: sectionChange(slug, from.layout[slug], to.layout[slug]),
					back: (state) => {
						state.layout[slug] = from.layout[slug];
						// The words of a section that was taken out come back with it.
						Object.keys(was).forEach((id) => known[id] || (state.values[id] = was[id]));
					},
				});
			});

			const looks = ['design', 'palette', 'custom_color', 'font_pair'];
			if (looks.some((key) => !same(from[key], to[key]))) {
				const name = (list, id) => (list.find((one) => one.id === id) || {}).name || '';
				const say = (state) => [
					state.design.palette || state.custom_color ? __('your own colours', 'my-site-hand') : name(details().palettes, state.palette),
					name(details().font_pairs, state.font_pair),
				].filter(Boolean).join(', ');
				const old = say(from);
				const now = say(to);
				out.push({
					title: __('Colours and letters', 'my-site-hand'),
					where: __('Every page', 'my-site-hand'),
					old: old === now ? '' : old,
					now: old === now ? __('Changed', 'my-site-hand') : now,
					back: (state) => looks.forEach((key) => (state[key] = from[key])),
				});
			}

			if (!same(from.pages, to.pages)) {
				const old = from.pages;
				const now = to.pages;
				const added = now.added.filter((p) => !old.added.some((o) => o.slug === p.slug)).map((p) => p.title);
				const gone = now.removed.filter((slug) => !old.removed.includes(slug)).map((slug) => ((details().removed_pages || []).find((p) => p.slug === slug) || {}).title || slug)
					.concat(old.added.filter((p) => !now.added.some((n) => n.slug === p.slug)).map((p) => p.title));
				const lines = [];
				if (added.length) {
					/* translators: %s: page titles */
					lines.push(sprintf(__('New: %s.', 'my-site-hand'), added.join(', ')));
				}
				if (gone.length) {
					/* translators: %s: page titles */
					lines.push(sprintf(__('Deleted: %s.', 'my-site-hand'), gone.join(', ')));
				}
				if (!lines.length) {
					lines.push(__('A page has a new name.', 'my-site-hand'));
				}
				out.push({
					title: __('Pages', 'my-site-hand'),
					where: __('The whole website', 'my-site-hand'),
					now: lines.join(' '),
					back: (state) => {
						state.pages = old;
						old.added.forEach((p) => state.layout[p.slug] || (state.layout[p.slug] = from.layout[p.slug]));
					},
				});
			}

			const site = { menu: __('Menu', 'my-site-hand'), social: __('Social links', 'my-site-hand'), logo_size: __('Logo width', 'my-site-hand') };
			Object.keys(site).forEach((key) => {
				if (!same(from.site[key], to.site[key])) {
					const say = (value) => ('menu' === key ? (value || []).map((m) => m.label).join(', ') : 'social' === key ? (value || []).map((u) => u.replace(/^https?:\/\/(www\.)?/, '')).join(', ') : value + ' px');
					out.push({
						title: site[key],
						where: __('Every page', 'my-site-hand'),
						old: 'menu' === key && !from.site.menu ? '' : say(from.site[key]),
						now: 'menu' === key && !to.site.menu ? __('The first menu again', 'my-site-hand') : say(to.site[key]),
						back: (state) => (state.site[key] = from.site[key]),
					});
				}
			});
			return out;
		}

		function changeRow(change) {
			return el('li', {},
				el('div', {}, el('strong', {}, change.title), el('small', {}, change.where)),
				link(__('Put back', 'my-site-hand'), () => X.putBack(change.back), { 'aria-label': sprintf(
					/* translators: 1: what was changed, 2: where */
					__('Put back: %1$s, %2$s', 'my-site-hand'), change.title, change.where) }),
				change.image
					? el('div', { class: 'msh-pp-two' }, [[change.old, __('Before', 'my-site-hand')], [change.now, __('After', 'my-site-hand')]].map(([src, alt]) => (src ? el('img', { src, alt }) : el('span', {}, __('None', 'my-site-hand')))))
					: el('div', { class: 'msh-pp-diff' }, change.old ? el('del', {}, change.old) : null, change.now ? el('ins', {}, change.now) : null));
		}

		/** The plan comes from the server, so what is promised is what happens. */
		function review() {
			const list = changes();
			const box = el('div', { class: 'msh-pp-plan', 'aria-live': 'polite' }, note(__('Checking your website...', 'my-site-hand')));
			const first = !X.continuing();
			const go = button(first ? __('Put it live', 'my-site-hand') : __('Update website', 'my-site-hand'), () => {}, { class: 'msh-pp-btn is-go', disabled: true, id: 'msh-pp-go' });
			const drawn = S.staged;
			X.applyPlan().then((ready) => {
				if (!box.isConnected) {
					return;
				}
				if (ready.nothing) {
					box.replaceChildren(note(__('Visitors already see everything in this draft.', 'my-site-hand')));
					go.hidden = true;
					return;
				}
				go.disabled = false;
				go.addEventListener('click', () => {
					go.disabled = true;
					X.applyNow(ready);
				});
				box.replaceChildren(...[ready.asks, fold(first ? __('What happens when it goes live?', 'my-site-hand') : __('What happens when you update?', 'my-site-hand'), () => ready.body)].filter(Boolean));
				// Something typed just before was saved on the way.
				if (S.staged !== drawn) {
					P.count();
				}
			}).catch((e) => {
				box.replaceChildren(el('p', { class: 'msh-sb-error', role: 'alert' }, e.message), button(__('Try again', 'my-site-hand'), () => P.open('review')));
			});

			let heading = __('Ready to go live?', 'my-site-hand');
			if (!first) {
				heading = null === list
					? __('Update your website?', 'my-site-hand')
					: list.length
						? sprintf(
							/* translators: %d: number of changes */
							_n('%d change visitors will see', '%d changes visitors will see', list.length, 'my-site-hand'), list.length)
						: __('Nothing has changed yet', 'my-site-hand');
			}
			return [
				back(),
				title(heading),
				first ? note(__('Your old website is kept. If you change your mind, put it back from History.', 'my-site-hand')) : null,
				go,
				box,
				list && list.length ? el('ul', { class: 'msh-pp-changes' }, list.map(changeRow)) : null,
			];
		}

		const views = { home, text, picture, section, look, details: business, pages, sections, add, ai, review };

		return {
			changes,
			/** The nodes of a view. */
			draw: (view, sel) => (views[view] || home)(sel).flat(2).filter(Boolean),
			names: {
				home: __('What you can change', 'my-site-hand'),
				review: __('Before you update', 'my-site-hand'),
			},
			failed: (e) => toast(e.message, 'error'),
		};
	};
})();
