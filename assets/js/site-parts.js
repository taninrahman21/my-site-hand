/**
 * Site Builder: links, pages, menu, logo, social links, the look of a
 * section and the pieces inside it. Used by both ways of editing.
 */
(function () {
	'use strict';

	const { __, sprintf } = wp.i18n;
	const LOGO = 'image:site.logo';

	/**
	 * @param {Object} X What site-builder.js shares: state, helpers and saving.
	 */
	window.mysitehandSiteParts = function (X) {
		const { S, D, el, toast, modal } = X;

		const details = () => S.details[S.staged.slug];
		const slotById = (id) => details().slots.find((slot) => slot.id === id);
		const pages = () => details().page_list;
		const site = () => S.staged.state.site || {};
		const state = () => S.staged.state;

		/* -------------------------------------------------------------- */
		/* Links                                                          */
		/* -------------------------------------------------------------- */

		/** What a stored link is: a page, a website, an email or a phone number. */
		function parseLink(raw) {
			let link = String(raw || '').replace(/\{\{\s*([a-z0-9_.:-]+)\s*\}\}/gi, (m, id) => {
				const slot = slotById(id);
				return slot ? String(X.value(slot)) : '';
			});
			const tab = link.startsWith('new:');
			link = tab ? link.slice(4) : link;
			if (link.startsWith('page:')) {
				return { kind: 'page', to: link.slice(5), tab };
			}
			if (/^mailto:/i.test(link)) {
				return { kind: 'email', to: link.slice(7), tab: false };
			}
			if (/^tel:/i.test(link)) {
				return { kind: 'phone', to: link.slice(4), tab: false };
			}
			return { kind: 'web', to: link, tab };
		}

		function describeLink(raw) {
			const link = parseLink(raw);
			if ('page' === link.kind) {
				const page = pages().find((p) => p.slug === link.to);
				return page
					? sprintf(
						/* translators: %s: page title */
						__('Page: %s', 'my-site-hand'), page.title)
					: __('Home page (the page it led to was deleted)', 'my-site-hand');
			}
			return link.to || __('Nowhere yet', 'my-site-hand');
		}

		/** The fields to choose where a link goes. node._get() gives the link, or null when it is not right yet. */
		function linkForm(raw) {
			const link = parseLink(raw);
			if ('page' === link.kind && !pages().some((p) => p.slug === link.to)) {
				link.to = pages()[0].slug;
			}
			const kinds = {
				page: __('A page on this website', 'my-site-hand'),
				web: __('Another website', 'my-site-hand'),
				email: __('Write an email', 'my-site-hand'),
				phone: __('Call a phone number', 'my-site-hand'),
			};
			const kind = el('select', { class: 'msh-sb-input', id: 'msh-link-kind' },
				Object.keys(kinds).map((key) => el('option', { value: key, selected: key === link.kind }, kinds[key])));
			const page = el('select', { class: 'msh-sb-input', id: 'msh-link-page' },
				pages().map((p) => el('option', { value: p.slug, selected: p.slug === link.to }, p.title)));
			const input = el('input', { class: 'msh-sb-input', id: 'msh-link-to', type: 'text', autocomplete: 'off' });
			input.value = 'page' === link.kind ? '' : link.to;
			const tab = el('input', { type: 'checkbox', id: 'msh-link-tab', checked: link.tab });
			const error = el('p', { class: 'msh-sb-error', role: 'alert', hidden: true });
			const label = el('label', { class: 'msh-sb-label' });
			const field = el('div', { class: 'msh-sb-field' });
			const tabRow = el('label', { class: 'msh-sb-check', for: 'msh-link-tab' }, tab, ' ', __('Open in a new tab', 'my-site-hand'));

			const draw = () => {
				const isPage = 'page' === kind.value;
				label.textContent = { page: __('Page', 'my-site-hand'), web: __('Web address', 'my-site-hand'), email: __('Email address', 'my-site-hand'), phone: __('Phone number', 'my-site-hand') }[kind.value];
				label.setAttribute('for', isPage ? 'msh-link-page' : 'msh-link-to');
				input.placeholder = { web: 'https://', email: 'name@example.com', phone: '+1 555 010 0199' }[kind.value] || '';
				field.replaceChildren(label, isPage ? page : input);
				tabRow.hidden = !['page', 'web'].includes(kind.value);
				error.hidden = true;
			};
			kind.addEventListener('change', () => {
				input.value = kind.value === link.kind ? link.to : '';
				draw();
			});
			draw();

			const node = el('div', { class: 'msh-sb-fields' },
				el('div', { class: 'msh-sb-field' }, el('label', { class: 'msh-sb-label', for: 'msh-link-kind' }, __('Where does it go?', 'my-site-hand')), kind),
				field, tabRow, error);
			node._get = () => {
				const to = input.value.trim();
				const tests = {
					page: () => 'page:' + page.value,
					web: () => (/^(https?:\/\/)?[^\s/]+\.[^\s]{2,}$/i.test(to) || /^\/[^\s/]\S*$/.test(to) ? (/^(https?:\/\/|\/)/i.test(to) ? to : 'https://' + to) : null),
					email: () => (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(to) ? 'mailto:' + to : null),
					phone: () => (/^\+?[\d\s().\/-]{5,24}$/.test(to) ? 'tel:' + to.replace(/[^\d+]/g, '') : null),
				};
				const link = tests[kind.value]();
				if (null === link) {
					error.textContent = {
						web: __('Enter a web address, such as https://example.com', 'my-site-hand'),
						email: __('Enter an email address, such as name@example.com', 'my-site-hand'),
						phone: __('Enter a phone number. Digits, spaces and + are fine.', 'my-site-hand'),
					}[kind.value];
					error.hidden = false;
					input.focus();
					return null;
				}
				return (tab.checked && ['page', 'web'].includes(kind.value) ? 'new:' : '') + link;
			};
			return node;
		}

		/** A dialog around a form: Enter saves, and it stays open until the form is right. */
		function formDialog(title, form, get, options) {
			const save = (close) => {
				const value = get();
				if (null !== value) {
					close(value);
				}
			};
			form.addEventListener('keydown', (event) => {
				if ('Enter' === event.key && event.target.matches('input:not([type="checkbox"]):not([type="radio"])')) {
					event.preventDefault();
					save(form.closest('.msh-sb-modal')._choose);
				}
			});
			const actions = [{ label: __('Cancel', 'my-site-hand'), value: null }];
			if (options && options.extra) {
				actions.push(options.extra);
			}
			actions.push({ label: (options && options.save) || __('Save', 'my-site-hand'), class: 'msh-btn--primary', onClick: save });
			const answer = modal({ title, body: form, actions, wide: options && options.wide });
			const first = form.querySelector('input:not([type="checkbox"]):not([type="radio"]), select');
			if (first) {
				first.focus();
				if (first.select) {
					first.select();
				}
			}
			return answer;
		}

		/** Change where a button or link goes. */
		async function editLink(slot) {
			const form = linkForm(X.value(slot));
			const link = await formDialog(slot.label, form, form._get, {
				extra: X.isEdited(slot) ? { label: __('Original link', 'my-site-hand'), value: 'reset' } : null,
			});
			if (null === link) {
				return false;
			}
			if ('reset' === link) {
				X.resetSlot(slot);
				X.scheduleSave(true);
			} else {
				X.change(slot, link);
				X.refreshField(slot.id);
			}
			return true;
		}

		function linkField(slot, id, refresh) {
			const text = el('span', { class: 'msh-sb-link-to' });
			const box = el('div', { class: 'msh-sb-link-field' }, text,
				el('button', { type: 'button', id, class: 'msh-btn', onclick: async () => {
					await editLink(slot);
					box._set();
					refresh();
				} }, __('Change link', 'my-site-hand')));
			box._set = () => (text.textContent = describeLink(X.value(slot)));
			box._set();
			return box;
		}

		/* -------------------------------------------------------------- */
		/* Galleries, icons and videos                                    */
		/* -------------------------------------------------------------- */

		function mediaFrame(options) {
			if (!window.wp || !wp.media) {
				toast(__('The media library could not be loaded.', 'my-site-hand'), 'error');
				return null;
			}
			return wp.media(options);
		}

		/** Choose the pictures of a gallery. */
		function pickImages(slot, done) {
			const frame = mediaFrame({ title: slot.label, library: { type: 'image' }, multiple: 'add', button: { text: __('Use these pictures', 'my-site-hand') } });
			if (!frame) {
				return;
			}
			frame.on('open', () => {
				String(X.value(slot) || '').split(',').filter(Boolean).forEach((id) => {
					const attachment = wp.media.attachment(id);
					attachment.fetch();
					frame.state().get('selection').add(attachment);
				});
			});
			frame.on('select', () => {
				const chosen = frame.state().get('selection').toJSON();
				S.imageUrls = S.imageUrls || {};
				S.imageUrls[slot.id] = chosen.map((att) => (att.sizes && att.sizes.thumbnail && att.sizes.thumbnail.url) || att.url);
				if (chosen.length) {
					X.change(slot, chosen.map((att) => att.id).join(','));
				} else {
					X.resetSlot(slot);
				}
				done();
			});
			frame.open();
		}

		function imagesField(slot, id, refresh) {
			const thumbs = el('div', { class: 'msh-sb-thumbs' });
			const box = el('div', {}, thumbs, el('button', { type: 'button', id, class: 'msh-btn', onclick: () => pickImages(slot, () => {
				box._set();
				refresh();
				X.stale(slot.id);
			}) }, __('Choose pictures', 'my-site-hand')));
			box._set = () => {
				const urls = X.isEdited(slot) ? ((S.imageUrls && S.imageUrls[slot.id]) || (S.staged.images && S.staged.images[slot.id]) || []) : [];
				thumbs.replaceChildren(...urls.slice(0, 12).map((src) => el('img', { src, alt: '' })));
			};
			box._set();
			return box;
		}

		const icons = () => D.icons || {};

		/** Icons come from WordPress itself, as pictures, so nothing in them can run. */
		const iconPicture = (name) => el('img', { alt: '', src: 'data:image/svg+xml;utf8,' + encodeURIComponent((icons()[name] || {}).svg || '') });

		function pickIcon(current) {
			return modal({
				title: __('Choose an icon', 'my-site-hand'),
				wide: true,
				body: el('div', { class: 'msh-sb-icons' }, Object.keys(icons()).map((name) => el('button', {
					type: 'button',
					class: 'msh-sb-icon-choice' + (name === current ? ' is-current' : ''),
					title: icons()[name].label,
					'aria-label': icons()[name].label,
					onclick: (event) => event.currentTarget.closest('.msh-sb-modal')._choose(name),
				}, iconPicture(name)))),
				actions: [{ label: __('Cancel', 'my-site-hand'), value: null }],
			});
		}

		function iconField(slot, id, refresh) {
			const now = el('span', { class: 'msh-sb-icon-now' });
			const box = el('div', { class: 'msh-sb-link-field' }, now, el('button', { type: 'button', id, class: 'msh-btn', onclick: async () => {
				const name = await pickIcon(X.value(slot));
				if (name) {
					X.change(slot, name);
					box._set();
					refresh();
					X.stale(slot.id);
				}
			} }, __('Choose an icon', 'my-site-hand')));
			box._set = () => now.replaceChildren(iconPicture(X.value(slot)));
			box._set();
			return box;
		}

		/** A video can also be a file from the media library. */
		function videoButton(slot, set) {
			return el('button', { type: 'button', class: 'msh-btn', onclick: () => {
				const frame = mediaFrame({ title: slot.label, library: { type: 'video' }, multiple: false, button: { text: __('Use this video', 'my-site-hand') } });
				if (frame) {
					frame.on('select', () => set(frame.state().get('selection').first().toJSON().url));
					frame.open();
				}
			} }, __('Choose from media library', 'my-site-hand'));
		}

		/** The settings of a video, map, form, gallery or icon clicked on the page. */
		async function editElement(type, ids) {
			const slots = ids.map(slotById).filter(Boolean);
			if (!slots.length) {
				return;
			}
			if ('gallery' === type) {
				pickImages(slots[0], () => X.saved());
				return;
			}
			if ('icon' === type) {
				const name = await pickIcon(X.value(slots[0]));
				if (name) {
					X.change(slots[0], name);
					X.saved();
				}
				return;
			}
			const kind = (details().piece_types || []).find((t) => t.type === type);
			const to = slots.find((slot) => /\.to$/.test(slot.id));
			const error = el('p', { class: 'msh-sb-error', role: 'alert', hidden: true }, __('That is not an email address. Messages would not arrive.', 'my-site-hand'));
			const done = (close) => {
				error.hidden = !to || !X.value(to) || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(X.value(to)).trim());
				if (error.hidden) {
					close(true);
				}
			};
			S.quiet = true;
			await modal({
				title: kind ? kind.label : slots[0].label,
				body: el('div', {},
					X.groupFields(slots),
					error,
					'form' === type ? el('p', { class: 'msh-sb-hint' }, __('Messages are also kept in WordPress, under My Site Hand. The form needs this plugin to stay active.', 'my-site-hand')) : null,
					'map' === type ? el('p', { class: 'msh-sb-hint' }, __('The map comes from Google. Visitors load it from Google when they see it.', 'my-site-hand')) : null),
				actions: [{ label: __('Done', 'my-site-hand'), class: 'msh-btn--primary', onClick: done }],
			});
			S.quiet = false;
			X.saved();
		}

		function typeGrid(types) {
			return el('div', { class: 'msh-pe-types' }, types.map((t) => el('button', {
				type: 'button',
				class: 'msh-pe-type',
				dataset: { type: t.type },
				onclick: (event) => event.currentTarget.closest('.msh-sb-modal')._choose(t.type),
			}, el('strong', {}, t.label), el('span', {}, t.description))));
		}

		function choosePiece() {
			return modal({
				title: __('What do you want to add?', 'my-site-hand'),
				wide: true,
				body: typeGrid(details().piece_types || []),
				actions: [{ label: __('Cancel', 'my-site-hand'), value: null }],
			});
		}

		/* -------------------------------------------------------------- */
		/* Cards for the whole site                                       */
		/* -------------------------------------------------------------- */

		const card = (id, title, text, ...body) => el('section', { class: 'msh-card msh-sb-group msh-sb-site', id: 'msh-sb-site-' + id },
			el('div', { class: 'msh-card-header' }, el('div', {}, el('h3', {}, title), text ? el('p', {}, text) : null)),
			el('div', { class: 'msh-card-body msh-card-body--pad' }, body));
		const link = (label, run, options) => el('button', { type: 'button', class: 'msh-sb-link' + (options && options.danger ? ' msh-sb-danger' : ''), 'aria-label': options && options.name, onclick: run }, label);
		const arrow = (label, sign, run, disabled) => el('button', { type: 'button', class: 'msh-sb-icon', title: label, 'aria-label': label, disabled, onclick: run }, sign);

		async function addPage() {
			const name = el('input', { class: 'msh-sb-input', id: 'msh-page-name', type: 'text', maxlength: 80 });
			const starts = details().page_starts || {};
			const from = el('select', { class: 'msh-sb-input', id: 'msh-page-from' },
				el('optgroup', { label: __('Ready-made', 'my-site-hand') }, Object.keys(starts).map((key) => el('option', { value: key }, starts[key].label + ': ' + starts[key].description))),
				el('optgroup', { label: __('Copy a page', 'my-site-hand') }, pages().map((p) => el('option', { value: 'copy:' + p.slug }, sprintf(
					/* translators: %s: page title */
					__('Copy of %s', 'my-site-hand'), p.title)))));
			const menu = el('input', { type: 'checkbox', id: 'msh-page-menu', checked: true });
			const error = el('p', { class: 'msh-sb-error', role: 'alert', hidden: true }, __('Give the page a name.', 'my-site-hand'));
			const form = el('div', { class: 'msh-sb-fields' },
				el('div', { class: 'msh-sb-field' }, el('label', { class: 'msh-sb-label', for: 'msh-page-name' }, __('Page name', 'my-site-hand')), name, error),
				el('div', { class: 'msh-sb-field' }, el('label', { class: 'msh-sb-label', for: 'msh-page-from' }, __('Start with', 'my-site-hand')), from),
				el('label', { class: 'msh-sb-check', for: 'msh-page-menu' }, menu, ' ', __('Add it to the menu', 'my-site-hand')));
			const made = await formDialog(__('Add a page', 'my-site-hand'), form, () => {
				error.hidden = !!name.value.trim();
				if (!name.value.trim()) {
					name.focus();
					return null;
				}
				return { title: name.value.trim(), from: from.value, menu: menu.checked };
			}, { save: __('Add page', 'my-site-hand') });
			if (made) {
				const res = await X.commit({ op: Object.assign({ do: 'page-add' }, made) }, (r) => ({ page: r.focus }));
				if (res) {
					toast(__('Page added. Only you see it until you update your site.', 'my-site-hand'));
				}
			}
		}

		async function renamePage(p) {
			const name = el('input', { class: 'msh-sb-input', id: 'msh-page-name', type: 'text', maxlength: 80 });
			name.value = p.title;
			const form = el('div', { class: 'msh-sb-fields' }, el('div', { class: 'msh-sb-field' },
				el('label', { class: 'msh-sb-label', for: 'msh-page-name' }, __('Page name', 'my-site-hand')), name,
				el('p', { class: 'msh-sb-hint' }, __('Shown in the browser tab and in search results. The web address stays the same, so old links keep working.', 'my-site-hand'))));
			const title = await formDialog(__('Rename page', 'my-site-hand'), form, () => name.value.trim() || null);
			if (title && title !== p.title) {
				X.commit({ op: { do: 'page-rename', page: p.slug, title } });
			}
		}

		async function removePage(p) {
			const ok = await X.confirmDialog(
				sprintf(
					/* translators: %s: page title */
					__('Delete %s?', 'my-site-hand'), p.title),
				__('It also leaves the menu, and buttons that led to it go to your home page. Press Undo if you change your mind. On your live site nothing changes until you update; then the page moves to the trash.', 'my-site-hand'),
				__('Delete page', 'my-site-hand'), true);
			if (ok) {
				const home = pages().find((one) => one.is_front_page) || pages()[0];
				X.commit({ op: { do: 'page-remove', page: p.slug } }, () => (S.page === p.slug ? { page: home.slug } : {}));
			}
		}

		function pagesCard() {
			const gone = details().removed_pages || [];
			return card('pages', __('Pages', 'my-site-hand'), null,
				el('ul', { class: 'msh-sb-site-list' }, pages().map((p) => el('li', { dataset: { page: p.slug } },
					el('span', { class: 'msh-sb-site-name' }, link(p.title, () => X.showPage(p.slug)), p.is_front_page ? el('span', { class: 'msh-sb-tag' }, __('Home', 'my-site-hand')) : null),
					el('span', { class: 'msh-sb-layout-tools' },
						link(__('Rename', 'my-site-hand'), () => renamePage(p), { name: sprintf(
							/* translators: %s: page title */
							__('Rename %s', 'my-site-hand'), p.title) }),
						p.is_front_page ? null : link(__('Delete', 'my-site-hand'), () => removePage(p), { danger: true, name: sprintf(
							/* translators: %s: page title */
							__('Delete %s', 'my-site-hand'), p.title) }))))),
				gone.length ? el('div', { class: 'msh-sb-hint' }, __('Deleted:', 'my-site-hand'), ' ', gone.map((p) => el('span', { class: 'msh-sb-gone' }, p.title, ' ', link(__('Bring back', 'my-site-hand'), () => X.commit({ op: { do: 'page-restore', page: p.slug } }, { page: p.slug }), { name: sprintf(
					/* translators: %s: page title */
					__('Bring back %s', 'my-site-hand'), p.title) }), ' '))) : null,
				el('button', { type: 'button', class: 'msh-btn', id: 'msh-sb-add-page', onclick: addPage }, __('Add a page', 'my-site-hand')));
		}

		function menuCard() {
			const menu = details().menu || [];
			const save = (next) => X.commit({ site: { menu: next } });
			const edit = async (item, i) => {
				const label = el('input', { class: 'msh-sb-input', id: 'msh-menu-label', type: 'text', maxlength: 40 });
				label.value = item ? item.label : '';
				const form = linkForm(item ? item.link : 'page:' + pages()[0].slug);
				const get = form._get;
				form.prepend(el('div', { class: 'msh-sb-field' }, el('label', { class: 'msh-sb-label', for: 'msh-menu-label' }, __('Words in the menu', 'my-site-hand')), label));
				const made = await formDialog(item ? __('Menu item', 'my-site-hand') : __('Add to the menu', 'my-site-hand'), form, () => {
					const to = get();
					if (null === to) {
						return null;
					}
					let words = label.value.trim();
					if (!words && /^(new:)?page:/.test(to)) {
						words = (pages().find((p) => p.slug === to.replace(/^(new:)?page:/, '')) || {}).title || '';
					}
					if (!words) {
						label.focus();
						return null;
					}
					return { label: words, link: to };
				});
				if (made) {
					const next = menu.slice();
					next.splice(item ? i : menu.length, item ? 1 : 0, made);
					save(next);
				}
			};
			const move = (i, dir) => {
				const next = menu.slice();
				next.splice(i + dir, 0, next.splice(i, 1)[0]);
				save(next);
			};
			return card('menu', __('Menu', 'my-site-hand'), __('The links at the top of every page.', 'my-site-hand'),
				el('ol', { class: 'msh-sb-site-list' }, menu.map((item, i) => el('li', {},
					el('span', { class: 'msh-sb-site-name' }, link(item.label, () => edit(item, i)), el('small', {}, describeLink(item.link))),
					el('span', { class: 'msh-sb-layout-tools' },
						arrow(sprintf(
							/* translators: %s: menu item */
							__('Move %s up', 'my-site-hand'), item.label), '↑', () => move(i, -1), 0 === i),
						arrow(sprintf(
							/* translators: %s: menu item */
							__('Move %s down', 'my-site-hand'), item.label), '↓', () => move(i, 1), i === menu.length - 1),
						menu.length > 1 ? link(__('Remove', 'my-site-hand'), () => save(menu.filter((m, k) => k !== i)), { danger: true, name: sprintf(
							/* translators: %s: menu item */
							__('Remove %s from the menu', 'my-site-hand'), item.label) }) : null)))),
				el('div', { class: 'msh-sb-site-actions' },
					menu.length < 12 ? el('button', { type: 'button', class: 'msh-btn', id: 'msh-sb-add-menu', onclick: () => edit(null) }, __('Add a menu item', 'my-site-hand')) : null,
					site().menu ? link(__('Original menu', 'my-site-hand'), () => save(null)) : null));
		}

		function logoCard() {
			const slot = slotById(LOGO);
			if (!slot) {
				return null;
			}
			let size = null;
			if (X.isEdited(slot)) {
				const out = el('output', {}, site().logo_size + ' px');
				const range = el('input', { type: 'range', id: 'msh-logo-size', min: 24, max: 320, step: 4,
					oninput: (e) => (out.textContent = e.target.value + ' px'),
					onchange: (e) => X.commit({ site: { logo_size: Number(e.target.value) } }) });
				range.value = site().logo_size;
				size = el('div', { class: 'msh-sb-field' }, el('label', { class: 'msh-sb-label', for: 'msh-logo-size' }, __('Width', 'my-site-hand')), el('div', { class: 'msh-sb-range' }, range, out));
			}
			return card('logo', __('Logo', 'my-site-hand'), null, X.groupFields([slot]), size);
		}

		function socialCard() {
			const list = site().social || [];
			const save = (next) => X.commit({ site: { social: next } });
			const input = el('input', { class: 'msh-sb-input', id: 'msh-social-new', type: 'url', placeholder: 'https://instagram.com/yourname', 'aria-label': __('Address of your profile', 'my-site-hand') });
			const error = el('p', { class: 'msh-sb-error', role: 'alert', hidden: true }, __('Enter the full address of your profile, such as https://instagram.com/yourname', 'my-site-hand'));
			const add = () => {
				let url = input.value.trim();
				url = url && !/^https?:\/\//i.test(url) ? 'https://' + url : url;
				const ok = /^https?:\/\/[^\s/]+\.[^\s]{2,}$/i.test(url);
				error.hidden = ok;
				if (ok) {
					save(list.concat([url]));
				} else {
					input.focus();
				}
			};
			input.addEventListener('keydown', (e) => {
				if ('Enter' === e.key) {
					e.preventDefault();
					add();
				}
			});
			return card('social', __('Social links', 'my-site-hand'), __('Small icons at the bottom of every page. The right icon is chosen from the address.', 'my-site-hand'),
				list.length ? el('ul', { class: 'msh-sb-site-list' }, list.map((url, i) => el('li', {},
					el('span', { class: 'msh-sb-site-name' }, url.replace(/^(https?:\/\/(www\.)?|mailto:)/, '')),
					el('span', { class: 'msh-sb-layout-tools' }, link(__('Remove', 'my-site-hand'), () => save(list.filter((u, k) => k !== i)), { danger: true, name: sprintf(
						/* translators: %s: web address */
						__('Remove %s', 'my-site-hand'), url) }))))) : null,
				list.length < 12 ? el('div', { class: 'msh-sb-site-add' }, input, el('button', { type: 'button', class: 'msh-btn', onclick: add }, __('Add', 'my-site-hand'))) : null,
				error);
		}

		const siteCards = () => [pagesCard(), menuCard(), logoCard(), socialCard()].filter(Boolean);

		/* -------------------------------------------------------------- */
		/* The look of one section                                        */
		/* -------------------------------------------------------------- */

		function styleCard(page, entry) {
			const style = entry.style || {};
			const colors = S.staged.colors || {};
			const own = __('As designed', 'my-site-hand');
			const names = {
				bg: { '': own, base: __('Plain', 'my-site-hand'), surface: __('Soft', 'my-site-hand'), accent: __('Tint', 'my-site-hand'), primary: __('Main colour', 'my-site-hand'), contrast: __('Strong', 'my-site-hand') },
				space: { '': own, none: __('None', 'my-site-hand'), small: __('Small', 'my-site-hand'), medium: __('Medium', 'my-site-hand'), large: __('Large', 'my-site-hand') },
				align: { '': own, left: __('Left', 'my-site-hand'), center: __('Centre', 'my-site-hand'), right: __('Right', 'my-site-hand') },
			};
			const titles = { bg: __('Background', 'my-site-hand'), space: __('Space above and below', 'my-site-hand'), align: __('Text', 'my-site-hand') };
			const set = (key, value) => {
				const next = Object.assign({}, style, { [key]: value });
				const entries = details().layout[page].map((e) => (e.id === entry.id ? Object.assign({}, e, { style: next }) : e));
				X.saveLayout(page, entries, { section: page + '/' + entry.id });
			};
			return el('div', { class: 'msh-sb-look', dataset: { section: page + '/' + entry.id } },
				Object.entries(details().style_options || {}).filter(([key]) => !('bg' === key && entry.photo)).map(([key, options]) => el('div', { class: 'msh-sb-design-row' },
					el('p', { class: 'msh-sb-label' }, titles[key]),
					el('div', { class: 'msh-sb-filter', role: 'radiogroup', 'aria-label': titles[key] }, options.map((value) => {
						const on = (style[key] || '') === value;
						return el('button', {
							type: 'button',
							role: 'radio',
							'aria-checked': on ? 'true' : 'false',
							class: 'msh-sb-chip' + (on ? ' is-current' : ''),
							dataset: { look: key + ':' + value },
							onclick: () => on || set(key, value),
						}, 'bg' === key && value ? el('span', { class: 'msh-sb-dot', style: 'background:' + colors[value] }) : null, ' ', names[key][value]);
					})))));
		}

		return { LOGO, cards: { pages: pagesCard, menu: menuCard, logo: logoCard, social: socialCard }, describeLink, editLink, linkField, imagesField, iconField, videoButton, editElement, choosePiece, typeGrid, siteCards, addPage, styleCard, state };
	};
})();
