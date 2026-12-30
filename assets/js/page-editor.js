/**
 * Site Builder: editing on the page.
 *
 * Shows the private draft full size and lets the user click words, pictures
 * and sections to change them. This side owns the bar at the top, the small
 * page on the left and all saving (through site-builder.js); page-panel.js
 * draws the white side, and preview-edit.js runs inside the frames and only
 * reports what was changed.
 */
(function () {
	'use strict';

	const { __, _n, sprintf } = wp.i18n;

	/**
	 * @param {Object} X What site-builder.js shares: state, helpers and cards.
	 */
	window.mysitehandPageEditor = function (X) {
		const { S, D, el, api, toast, modal } = X;
		let V = null;
		let frames = 0;

		/** Narrower than this there is no room for the page and its side. */
		const SMALL = 782;
		/** The width a website is laid out at on a computer. */
		const WIDE = 1240;

		const strings = () => ({
			bold: __('Bold', 'my-site-hand'),
			italic: __('Italic', 'my-site-hand'),
			link: __('Link', 'my-site-hand'),
			linkAddress: __('Link address', 'my-site-hand'),
			useLink: __('Use link', 'my-site-hand'),
			removeLink: __('Remove link', 'my-site-hand'),
			selectFirst: __('Select the words for the link first.', 'my-site-hand'),
			back: __('Back', 'my-site-hand'),
			original: __('Original text', 'my-site-hand'),
			done: __('Done', 'my-site-hand'),
			everywhere: __('Changes on every page', 'my-site-hand'),
			changePhoto: __('Change photo', 'my-site-hand'),
			originalPhoto: __('Original photo', 'my-site-hand'),
			whichPhoto: __('Which photo?', 'my-site-hand'),
			describe: __('Describe the photo for people who cannot see it', 'my-site-hand'),
			up: __('Move up', 'my-site-hand'),
			down: __('Move down', 'my-site-hand'),
			add: __('Add a section below', 'my-site-hand'),
			hide: __('Hide', 'my-site-hand'),
			remove: __('Remove', 'my-site-hand'),
			duplicate: __('Duplicate', 'my-site-hand'),
			changeLink: __('Change link', 'my-site-hand'),
			change: __('Change', 'my-site-hand'),
			addBelow: __('Add something below', 'my-site-hand'),
			removeThis: __('Remove this', 'my-site-hand'),
			card: __('Card', 'my-site-hand'),
			question: __('Question', 'my-site-hand'),
			button: __('Button', 'my-site-hand'),
			divider: __('Line', 'my-site-hand'),
			earlier: __('Move earlier', 'my-site-hand'),
			later: __('Move later', 'my-site-hand'),
		});

		const details = () => S.details[S.staged.slug];
		const slotById = (id) => details().slots.find((slot) => slot.id === id);
		const layoutOf = (page) => details().layout[page] || [];
		const frontPage = () => (details().page_list.find((p) => p.is_front_page) || details().page_list[0]).slug;

		/* -------------------------------------------------------------- */
		/* The frame                                                      */
		/* -------------------------------------------------------------- */

		const post = (type, data) => V && V.frame && V.frame.contentWindow && V.frame.contentWindow.postMessage(Object.assign({ msh: type }, data || {}), V.origin);

		function pageUrl(page, id, small) {
			const url = new URL(V.url);
			url.searchParams.set('msh_frame', '1');
			if (id) {
				url.searchParams.set('msh_edit', id);
			}
			if (small) {
				url.searchParams.set('msh_mini', '1');
			}
			if (page !== frontPage()) {
				url.searchParams.set('msh_page', page);
			}
			return url.toString();
		}

		/**
		 * Load a page behind the one on screen, then swap, so a change never
		 * flashes a blank page or loses the user's place.
		 */
		function load(page, options) {
			if (!V) {
				return;
			}
			const same = page === V.page;
			V.page = page;
			V.pageSelect.value = page;
			if (V.next) {
				V.next.frame.remove();
				clearTimeout(V.next.timer);
			}
			const id = String(++frames);
			const frame = el('iframe', { class: 'msh-pe-frame is-next', title: V.see ? __('Your website, as a visitor sees it', 'my-site-hand') : __('Your website, ready to edit', 'my-site-hand'), src: pageUrl(page, V.see ? '' : id) });
			if (V.see) {
				// A visitor's page has nothing of the editor in it, so it cannot report back.
				frame.addEventListener('load', () => V && V.next && V.next.frame === frame && shown());
			}
			V.next = Object.assign({ frame, id, settled: same && !!V.frame, anchor: same ? V.anchor : null }, options || {});
			V.next.timer = setTimeout(failed, 20000);
			V.scaler.append(frame);
			V.node.classList.add('is-loading');
			fit();
		}

		function failed() {
			if (!V || !V.next) {
				return;
			}
			V.next.frame.remove();
			V.next = null;
			V.node.classList.remove('is-loading');
			modal({
				title: __('The page could not be shown', 'my-site-hand'),
				body: el('p', {}, __('Your changes are saved. Another plugin may be blocking the preview, or you may have been logged out. You can try again, or edit your website as a form.', 'my-site-hand')),
				actions: [
					{ label: __('Edit as a form', 'my-site-hand'), value: 'form' },
					{ label: __('Try again', 'my-site-hand'), value: 'again', class: 'msh-btn--primary' },
				],
			}).then((answer) => {
				if ('again' === answer) {
					refreshUrl().then(() => load(V.page));
				} else if ('form' === answer) {
					X.setMode('form');
				}
			});
		}

		async function refreshUrl() {
			const data = await api('POST', 'preview');
			V.url = data.url;
			V.origin = new URL(data.url).origin;
			V.devices = data.devices;
		}

		function sectionInfo() {
			const out = {};
			const entries = layoutOf(V.page);
			const visible = entries.filter((entry) => !entry.hidden);
			visible.forEach((entry, i) => {
				out[V.page + '/' + entry.id] = { label: entry.label, movable: true, added: !!entry.type || !!entry.copy, first: 0 === i, last: i === visible.length - 1 };
			});
			['site/header', 'site/footer'].forEach((id) => {
				const group = details().groups.find((g) => g.id === id);
				if (group) {
					out[id] = { label: group.label, site: 'site/header' === id };
				}
			});
			return out;
		}

		function pieceNames() {
			const out = {};
			(details().piece_types || []).forEach((t) => (out[t.type] = t.label));
			return out;
		}

		function slotInfo() {
			const shared = {};
			details().groups.forEach((g) => (shared[g.id] = 'site' === g.page));
			const out = {};
			details().slots.forEach((slot) => {
				out[slot.id] = { label: slot.label, type: slot.type, max: slot.max || 0, shared: !!shared[slot.group], edited: X.isEdited(slot) };
			});
			return out;
		}

		function onMessage(event) {
			const m = event.data;
			if (!V || !m || !m.msh || event.origin !== V.origin) {
				return;
			}
			// Pages say who they are: Safari can name the wrong sender.
			if (V.next && m.from === V.next.id) {
				if ('ready' === m.msh) {
					V.next.frame.contentWindow.postMessage({ msh: 'init', strings: strings(), slots: slotInfo(), sections: sectionInfo(), anchor: V.next.anchor, settled: V.next.settled, section: V.next.section, pick: V.next.pick, types: pieceNames(), scale: V.scale, small: small() }, V.origin);
				} else if ('shown' === m.msh) {
					shown();
				}
				return;
			}
			if (V.mini && m.from === V.mini.id) {
				if ('ready' === m.msh) {
					V.mini.frame.contentWindow.postMessage({ msh: 'init', strings: strings(), slots: slotInfo(), sections: sectionInfo(), mini: true, settled: true }, V.origin);
				} else if ('map' === m.msh) {
					V.map = m;
					V.mini.ready = true;
					Object.values(V.mini.late).forEach(toMini);
					V.mini.late = {};
					V.mini.frame.style.height = m.height + 'px';
					if (V.mini.old) {
						V.mini.old.remove();
						V.mini.old = null;
					}
					V.mini.frame.classList.remove('is-next');
					tiles();
				}
				return;
			}
			if (!V.frame || m.from !== V.id || !Object.prototype.hasOwnProperty.call(handlers, m.msh)) {
				return;
			}
			handlers[m.msh](m);
		}

		/** The page that was loading is ready: take away the old one. */
		function shown() {
			clearTimeout(V.next.timer);
			const old = V.frame;
			const next = V.next;
			V.frame = next.frame;
			V.id = next.id;
			V.anchor = next.anchor;
			V.next = null;
			V.frame.classList.remove('is-next');
			if (old) {
				// Firefox keeps the keyboard in a removed page otherwise.
				if (document.activeElement === old) {
					old.blur();
				}
				old.remove();
			}
			V.node.classList.remove('is-loading');
			if (V.see) {
				return;
			}
			post('scale', { scale: V.scale });
			if (next.pick) {
				// The keyboard goes along, so new words can be typed at once.
				if (next.pick.open) {
					V.frame.focus();
				}
				post('pick', next.pick);
			} else if (next.choose) {
				select(next.section);
			} else if ('section' === V.tab) {
				post('mark', { section: V.sel.section });
			} else if ('text' === V.tab || 'picture' === V.tab) {
				home();
			}
			// Anything typed while the page was loading.
			Object.keys(S.pending).forEach((id) => sync(id));
			loadMini();
		}

		const handlers = {
			input(m) {
				const slot = slotById(m.slot);
				if (slot) {
					X.change(slot, m.value);
					refreshField(slot.id);
					toMini({ slot: slot.id, value: m.value, edited: true });
					touch(slot.id);
				}
			},
			reset(m) {
				const slot = slotById(m.slot);
				if (slot) {
					X.resetSlot(slot);
					sync(slot.id, true);
					X.scheduleSave(true);
					touch(slot.id);
				}
			},
			image(m) {
				const slot = slotById(m.slot);
				if (slot) {
					X.pickImage(slot, () => refreshField(slot.id));
				}
			},
			section(m) {
				const cut = m.section.indexOf('/');
				const page = m.section.slice(0, cut);
				const id = m.section.slice(cut + 1);
				if ('details' === m.action || 'select' === m.action) {
					// On a phone the side covers half the page: only when asked for.
					if ('details' === m.action || !small()) {
						openPanel('section', { section: m.section });
					}
					post('mark', { section: m.section });
					return;
				}
				if ('duplicate' === m.action) {
					X.commit({ op: { do: 'duplicate', page, section: id } }, (res) => ({ section: res.focus, choose: true }));
					return;
				}
				const entries = layoutOf(page);
				const at = entries.findIndex((entry) => entry.id === id);
				if (at < 0) {
					return;
				}
				if ('add' === m.action) {
					addAt(at + 1);
				} else if ('hide' === m.action) {
					leaveSection(m.section);
					X.saveLayout(page, entries.map((e, i) => (i === at ? Object.assign({}, e, { hidden: true }) : e)))
						.then((ok) => ok && toast(__('Hidden. Its words are kept. Press Undo, or show it again in the list of sections.', 'my-site-hand')));
				} else if ('remove' === m.action) {
					leaveSection(m.section);
					X.saveLayout(page, entries.filter((e, i) => i !== at))
						.then((ok) => ok && toast(__('Section removed. Press Undo to bring it back.', 'my-site-hand')));
				} else {
					// Swap with the next section that is shown, past hidden ones.
					const dir = 'up' === m.action ? -1 : 1;
					let to = at + dir;
					while (entries[to] && entries[to].hidden) {
						to += dir;
					}
					if (entries[to]) {
						const next = entries.slice();
						next.splice(to, 0, next.splice(at, 1)[0]);
						V.goTo = m.section;
						X.saveLayout(page, next);
					}
				}
			},
			/** Cards, questions, buttons and pieces: copy, move, remove. */
			op(m) {
				const cut = m.section.indexOf('/');
				X.commit({ op: { do: m.do, page: m.section.slice(0, cut), section: m.section.slice(cut + 1), block: m.block } },
					(res) => (res.focus ? { pick: { section: m.section, block: res.focus } } : {}))
					.then((res) => res && /^remove/.test(m.do) && toast(__('Removed. Press Undo to bring it back.', 'my-site-hand')));
			},
			async add(m) {
				const type = await X.parts().choosePiece();
				if (type) {
					const cut = m.section.indexOf('/');
					X.commit({ op: { do: 'add', type, page: m.section.slice(0, cut), section: m.section.slice(cut + 1), block: m.block } },
						(res) => ({ pick: { section: m.section, block: res.focus, open: true } }));
				}
			},
			link(m) {
				const slot = slotById(m.slot);
				if (slot) {
					X.parts().editLink(slot);
				}
			},
			element(m) {
				X.parts().editElement(m.type, m.slots);
			},
			stale(m) {
				stale(m.slot);
			},
			goto(m) {
				const page = m.page || frontPage();
				if (page !== V.page && details().page_list.some((p) => p.slug === page)) {
					goTo(page);
				}
			},
			key(m) {
				if ('undo' === m.key) {
					X.travel(-1);
				} else if ('redo' === m.key) {
					X.travel(1);
				} else {
					home();
				}
			},
			scroll(m) {
				V.anchor = m.anchor;
			},
			/** Words, a picture or a piece was chosen on the page. */
			focus(m) {
				clearTimeout(V.leaving);
				if (small()) {
					return;
				}
				if ('text' === m.kind) {
					openPanel('text', { slot: m.slot, section: m.section, link: m.link });
				} else if ('picture' === m.kind) {
					openPanel('picture', { slots: m.slots, alt: m.alt, section: m.section, link: m.link });
				} else if ('text' === V.tab || 'picture' === V.tab) {
					home();
				}
			},
			blur() {
				clearTimeout(V.leaving);
				V.leaving = setTimeout(() => V && ('text' === V.tab || 'picture' === V.tab) && home(), 60);
			},
		};

		/** Show a saved value on the page. */
		function sync(id, force) {
			if (!V || !V.frame) {
				return;
			}
			const slot = slotById(id);
			if (!slot) {
				return;
			}
			if (X.parts().LOGO === id) {
				stale(id);
				return;
			}
			let value = X.value(slot);
			if ('image' === slot.type && X.isEdited(slot)) {
				value = S.imageFull && S.imageFull[id] && S.imageFull[id].id === Number(value) ? S.imageFull[id].url : null;
				if (!value) {
					load(V.page);
					return;
				}
			}
			const change = { slot: id, value: String(value), edited: X.isEdited(slot), force: !!force };
			post('set', change);
			toMini(change);
			touch(id);
		}

		/** Something the page can only show once it is drawn again was changed. */
		function stale(id) {
			if (!V || !V.node || S.quiet) {
				return;
			}
			clearTimeout(V.stale);
			const mine = V;
			V.stale = setTimeout(async () => {
				busy(true);
				await X.flush();
				if (V !== mine) {
					return;
				}
				load(V.page);
				if (X.parts().LOGO === id && 'details' === V.tab) {
					drawPanel();
				}
			}, 700);
		}

		/** Save first: the next page may show the words just typed. */
		async function goTo(page) {
			const mine = V;
			busy(true);
			await X.flush();
			if (V !== mine) {
				return;
			}
			if (!['pages', 'look', 'details', 'sections'].includes(V.tab)) {
				V.tab = 'home';
				V.sel = null;
			}
			V.map = null;
			load(page);
			drawPanel();
			address();
		}

		/* -------------------------------------------------------------- */
		/* Size                                                           */
		/* -------------------------------------------------------------- */

		const small = () => window.innerWidth <= SMALL;

		function fit() {
			if (!V || !V.stage) {
				return;
			}
			const room = V.stage.clientWidth;
			const height = V.stage.clientHeight;
			const desktop = 'desktop' === V.device;
			let width = desktop ? Math.max(WIDE, room) : V.devices[V.device];
			if (small()) {
				width = room;
			}
			const scale = Math.min(1, room / width);
			V.scale = scale;
			V.scaler.style.width = width * scale + 'px';
			V.scaler.style.height = height + 'px';
			V.stage.classList.toggle('is-device', !desktop && !small());
			[V.frame, V.next && V.next.frame].filter(Boolean).forEach((frame) => {
				frame.style.width = width + 'px';
				frame.style.height = height / scale + 'px';
				frame.style.transform = 1 === scale ? '' : 'scale(' + scale + ')';
			});
			// The tools on the page keep their size when the page is made smaller.
			post('scale', { scale });
			tiles();
		}

		/* -------------------------------------------------------------- */
		/* The small page on the left                                     */
		/* -------------------------------------------------------------- */

		/** Show a change there too; what comes while it loads is kept for when it is ready. */
		function toMini(change) {
			if (!V || !V.mini) {
				return;
			}
			if (V.mini.ready) {
				V.mini.frame.contentWindow.postMessage(Object.assign({ msh: 'set' }, change), V.origin);
			} else {
				V.mini.late[change.slot] = change;
			}
		}

		/** After the page itself, so the page is never kept waiting. */
		function loadMini() {
			clearTimeout(V.miniTimer);
			if (small() || V.see) {
				return;
			}
			V.miniTimer = setTimeout(() => {
				if (!V || !V.node) {
					return;
				}
				const id = String(++frames);
				const frame = el('iframe', { class: 'msh-pe-mini is-next', title: __('Small copy of the page', 'my-site-hand'), tabindex: '-1', 'aria-hidden': 'true', style: 'width:' + WIDE + 'px;height:900px', src: pageUrl(V.page, id, true) });
				const old = V.mini && (V.mini.ready ? V.mini.frame : V.mini.old);
				if (V.mini && !V.mini.ready) {
					V.mini.frame.remove();
				}
				V.mini = { id, frame, old, ready: false, late: {} };
				V.sheet.prepend(frame);
				tiles();
			}, 250);
		}

		/** The sections lie over the small page as handles. */
		function tiles() {
			if (!V || !V.sheet) {
				return;
			}
			const scale = V.sheet.clientWidth / WIDE;
			V.sheet.querySelectorAll('.msh-pe-mini').forEach((frame) => (frame.style.transform = 'scale(' + scale + ')'));
			if (V.drag || !V.map || !scale) {
				return;
			}
			V.sheet.style.height = V.map.height * scale + 'px';
			const names = sectionInfo();
			const chosen = 'section' === V.tab ? V.sel.section : V.sel && V.sel.section;
			const held = document.activeElement && document.activeElement.dataset ? document.activeElement.dataset.tile : null;
			V.tiles.replaceChildren(...V.map.sections.filter((s) => names[s.id]).map((s) => el('button', {
				type: 'button',
				class: (s.id === chosen ? 'is-current' : '') + (names[s.id].movable ? ' is-movable' : ''),
				dataset: { tile: s.id },
				style: 'top:' + s.top * scale + 'px;height:' + s.height * scale + 'px',
				'aria-label': names[s.id].label,
			}, el('span', {}, names[s.id].label))));
			if (held) {
				const again = V.tiles.querySelector('[data-tile="' + CSS.escape(held) + '"]');
				if (again) {
					again.focus({ preventScroll: true });
				}
			}
		}

		function dragStart(event) {
			const tile = event.target.closest('[data-tile]');
			if (tile && !event.button) {
				V.drag = { tile, id: tile.dataset.tile, x: event.clientX, y: event.clientY, pointer: event.pointerId, on: false };
			}
		}

		function dragMove(event) {
			const d = V && V.drag;
			if (!d || !d.tile.classList.contains('is-movable')) {
				return;
			}
			if (!d.on) {
				if (Math.abs(event.clientY - d.y) < 6) {
					return;
				}
				d.on = true;
				V.tiles.setPointerCapture(d.pointer);
				d.tile.classList.add('is-held');
				V.node.classList.add('is-dragging');
				d.from = V.rail.scrollTop;
			}
			const view = V.rail.getBoundingClientRect();
			if (event.clientY > view.bottom - 50) {
				V.rail.scrollTop += 14;
			} else if (event.clientY < view.top + 40) {
				V.rail.scrollTop -= 14;
			}
			const box = V.tiles.getBoundingClientRect();
			const scale = V.sheet.clientWidth / WIDE;
			const at = (event.clientY - box.top) / scale;
			const list = movable();
			let place = list.findIndex((s) => at < s.top + s.height / 2);
			place = place < 0 ? list.length : place;
			d.place = place;
			const last = list[list.length - 1];
			V.line.style.top = (place < list.length ? list[place].top : last.top + last.height) * scale + 'px';
			d.tile.style.transform = 'translateY(' + (event.clientY - d.y + V.rail.scrollTop - d.from) + 'px)';
			V.hand.style.transform = 'translate(' + (box.right - 30) + 'px,' + event.clientY + 'px)';
		}

		const movable = () => {
			const names = sectionInfo();
			return V.map.sections.filter((s) => names[s.id] && names[s.id].movable);
		};

		function dragEnd(event) {
			const d = V && V.drag;
			if (!d) {
				return;
			}
			V.drag = null;
			V.node.classList.remove('is-dragging');
			d.tile.classList.remove('is-held');
			d.tile.style.transform = '';
			if ('pointercancel' === event.type || !d.on) {
				return;
			}
			// The click that follows a drag is not a click.
			V.dragged = Date.now();
			const list = movable();
			const from = list.findIndex((s) => s.id === d.id);
			if (undefined === d.place || d.place === from || d.place === from + 1) {
				return;
			}
			const id = (section) => section.slice(section.indexOf('/') + 1);
			const entries = layoutOf(V.page).slice();
			const moved = entries.splice(entries.findIndex((e) => e.id === id(d.id)), 1)[0];
			const before = list[d.place];
			const to = before ? entries.findIndex((e) => e.id === id(before.id)) : entries.findIndex((e) => e.id === id(list[list.length - 1].id)) + 1;
			entries.splice(to, 0, moved);
			X.saveLayout(V.page, entries, { section: d.id, choose: true });
		}

		/* -------------------------------------------------------------- */
		/* The white side                                                 */
		/* -------------------------------------------------------------- */

		let touched = [];
		/** A value changed: letters left and "go back" follow. */
		const touch = (id) => {
			touched.forEach((run) => run(id));
			count();
		};

		const panel = window.mysitehandPagePanel(X, {
			home: () => home(true),
			open: (view) => openPanel(view),
			select: (section) => select(section),
			act: (section, action) => handlers.section({ section, action }),
			add: (at) => addAt(at),
			place: (type) => addSection(type),
			page: () => V.page,
			sync: (id, force) => sync(id, force),
			touch: (id) => touch(id),
			onTouch: (run) => touched.push(run),
			count: () => count(),
			sectionName: (id) => (sectionInfo()[id] || {}).label || '',
		});

		function openPanel(view, sel) {
			clearTimeout(V.leaving);
			if (V.see) {
				see(false);
			}
			const again = V.tab === view && JSON.stringify(V.sel) === JSON.stringify(sel || null);
			if (again && 'review' !== view) {
				return;
			}
			V.tab = view;
			V.sel = sel || null;
			if (!['text', 'picture', 'section'].includes(view)) {
				post('leave');
				post('mark', {});
			}
			drawPanel();
			V.panel.scrollTop = 0;
			// Opened from the side itself: the keyboard follows. From the page it stays there.
			if (V.panel.contains(document.activeElement) || document.activeElement === document.body || 'review' === view) {
				V.panel.focus({ preventScroll: true });
			}
			tiles();
		}

		/** Nothing chosen: the side shows what belongs to the whole website. */
		function home(byHand) {
			if ('home' === V.tab) {
				return;
			}
			openPanel('home');
			if (byHand) {
				V.panel.focus({ preventScroll: true });
			}
		}

		/** Choose a section: go to it on the page and show what can be done. */
		function select(section) {
			openPanel('section', { section });
			post('leave');
			post('mark', { section });
			post('scrollTo', { section });
		}

		/** A section is about to go away. */
		function leaveSection(section) {
			if ('section' === V.tab && V.sel.section === section) {
				home();
			}
		}

		function drawPanel() {
			// What was chosen may be gone after an undo.
			if ('section' === V.tab && !sectionInfo()[V.sel.section]) {
				V.tab = 'home';
				V.sel = null;
			}
			const place = V.tab + JSON.stringify(V.sel);
			const at = V.drawn === place ? V.panel.scrollTop : 0;
			const active = V.panel.contains(document.activeElement) && document.activeElement !== V.panel ? document.activeElement : null;
			const key = active && (active.id ? '#' + CSS.escape(active.id) : active.dataset.k ? '[data-k="' + CSS.escape(active.dataset.k) + '"]' : null);
			const open = V.drawn === place ? [...V.panel.querySelectorAll('details')].map((d) => d.open) : [];
			V.drawn = place;
			touched = [];
			V.panel.className = 'msh-pe-panel is-' + V.tab;
			V.panel.setAttribute('aria-label', panel.names[V.tab] || panel.names.home);
			V.panel.replaceChildren(...panel.draw(V.tab, V.sel));
			V.panel.querySelectorAll('details').forEach((d, i) => open[i] && (d.open = true));
			V.panel.scrollTop = at;
			touch();
			const again = key && V.panel.querySelector(key);
			if (again && !again.disabled) {
				again.focus({ preventScroll: true });
			} else if (active) {
				V.panel.focus({ preventScroll: true });
			}
		}

		function refreshField(id) {
			const wrap = V.panel.querySelector('.msh-sb-field[data-slot="' + CSS.escape(id) + '"]');
			if (wrap && wrap._refreshValue && !wrap.contains(document.activeElement)) {
				wrap._refreshValue();
			}
		}

		function addAt(at) {
			V.addAt = at;
			openPanel('add');
		}

		function addSection(type) {
			const entries = layoutOf(V.page).slice();
			const before = entries.map((e) => e.id);
			entries.splice(Math.min(undefined === V.addAt ? entries.length : V.addAt, entries.length), 0, { id: 'new', type });
			V.goToNew = before;
			V.tab = 'home';
			V.sel = null;
			X.saveLayout(V.page, entries);
		}

		/* -------------------------------------------------------------- */
		/* The bar                                                        */
		/* -------------------------------------------------------------- */

		function listPages() {
			V.pageSelect.replaceChildren(
				...details().page_list.map((p) => el('option', { value: p.slug }, p.title)),
				el('option', { value: '+' }, __('Add a page…', 'my-site-hand')));
			V.pageSelect.value = V.page;
			address();
		}

		function address() {
			const page = details().page_list.find((p) => p.slug === V.page);
			V.address.textContent = String(D.homeUrl || '').replace(/^https?:\/\//, '').replace(/\/$/, '') + (page && !page.is_front_page ? ' / ' + page.title : '');
		}

		/** How many things visitors would see change, on the button itself. */
		function count() {
			if (!V || !V.go) {
				return;
			}
			const list = panel.changes();
			const waiting = Object.keys(S.pending).length + S.resets.size;
			V.badge.hidden = !list || !(list.length || waiting);
			V.badge.textContent = list ? Math.max(list.length, waiting ? 1 : 0) : '';
			V.go.setAttribute('aria-label', V.words + (V.badge.hidden ? '' : ', ' + sprintf(
				/* translators: %d: number of changes */
				_n('%d change', '%d changes', Number(V.badge.textContent), 'my-site-hand'), Number(V.badge.textContent))));
		}

		const svg = (paths) => {
			const ns = 'http://www.w3.org/2000/svg';
			const node = document.createElementNS(ns, 'svg');
			Object.entries({ width: 24, height: 24, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 1.7, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true' }).forEach(([key, value]) => node.setAttribute(key, value));
			paths.forEach(([tag, attrs]) => {
				const shape = document.createElementNS(ns, tag);
				Object.entries(attrs).forEach(([key, value]) => shape.setAttribute(key, value));
				node.append(shape);
			});
			return node;
		};

		/** Computer, tablet, phone. The marker slides to the chosen one and its icon fills in. */
		function devices() {
			const all = [
				['desktop', __('Computer', 'my-site-hand'), [['rect', { class: 'is-body', x: 2.5, y: 4, width: 19, height: 12.5, rx: 2.2 }], ['path', { d: 'M8.5 20.2h7' }]]],
				['tablet', __('Tablet', 'my-site-hand'), [['rect', { class: 'is-body', x: 4.5, y: 2.5, width: 15, height: 19, rx: 2.6 }], ['path', { class: 'is-bar', d: 'M10.5 18.4h3' }]]],
				['mobile', __('Phone', 'my-site-hand'), [['rect', { class: 'is-body', x: 6.5, y: 2.5, width: 11, height: 19, rx: 2.8 }], ['path', { class: 'is-bar', d: 'M11 18.4h2' }]]],
			].filter(([key]) => V.devices[key]);
			const box = el('div', { class: 'msh-pe-devices', role: 'group', 'aria-label': __('Screen size', 'my-site-hand') });
			const choose = (key) => {
				V.device = key;
				box.style.setProperty('--at', all.findIndex((d) => d[0] === key));
				[...box.children].forEach((b) => b.setAttribute('aria-pressed', b.dataset.device === key ? 'true' : 'false'));
				fit();
			};
			box.append(...all.map(([key, label, paths]) => el('button', { type: 'button', title: label, 'aria-label': label, dataset: { device: key }, onclick: () => choose(key) }, svg(paths))));
			choose(V.device);
			return box;
		}

		/** The page as a visitor gets it, with nothing of the editor. */
		async function see(on) {
			if (V.see === on) {
				return;
			}
			V.see = on;
			V.node.classList.toggle('is-see', on);
			V.seeButton.setAttribute('aria-pressed', on ? 'true' : 'false');
			V.seeButton.textContent = on ? __('Back to editing', 'my-site-hand') : __('See it as a visitor', 'my-site-hand');
			if (on) {
				V.tab = 'home';
				V.sel = null;
				drawPanel();
				const mine = V;
				busy(true);
				await X.flush();
				if (V !== mine || !V.see) {
					return;
				}
			}
			V.anchor = null;
			load(V.page);
		}

		function toolbar() {
			V.pageSelect = el('select', { class: 'msh-pe-page', 'aria-label': __('Page', 'my-site-hand'), onchange: (e) => {
				if ('+' === e.target.value) {
					e.target.value = V.page;
					X.parts().addPage();
				} else {
					goTo(e.target.value);
				}
			} });
			V.words = X.continuing() ? __('Update website', 'my-site-hand') : __('Put it live', 'my-site-hand');
			V.badge = el('span', { class: 'msh-pe-count', hidden: true });
			V.go = el('button', { type: 'button', class: 'msh-pe-go', id: 'msh-sb-apply-btn', onclick: () => openPanel('review') },
				el('span', { class: 'is-long' }, V.words),
				el('span', { class: 'is-short', 'aria-hidden': 'true' }, X.continuing() ? __('Update', 'my-site-hand') : V.words),
				V.badge);
			V.seeButton = el('button', { type: 'button', class: 'msh-pe-b is-wide-only', 'aria-pressed': 'false', id: 'msh-pe-see', onclick: () => see(!V.see) }, __('See it as a visitor', 'my-site-hand'));
			return el('div', { class: 'msh-pe-bar' },
				el('button', { type: 'button', class: 'msh-pe-b is-close', onclick: async () => { await X.flush(); X.leave(); } }, __('Close', 'my-site-hand')),
				V.pageSelect,
				el('span', { class: 'msh-pe-status', id: 'msh-sb-status', role: 'status' }),
				devices(),
				el('span', { class: 'msh-pe-gap' }),
				el('button', { type: 'button', class: 'msh-pe-b', dataset: { history: 'undo' }, disabled: !S.past.length, onclick: () => X.travel(-1) }, __('Undo', 'my-site-hand')),
				el('button', { type: 'button', class: 'msh-pe-b is-redo', dataset: { history: 'redo' }, disabled: !S.future.length, onclick: () => X.travel(1) }, __('Redo', 'my-site-hand')),
				V.seeButton,
				V.go);
		}

		/* -------------------------------------------------------------- */
		/* Opening and closing                                            */
		/* -------------------------------------------------------------- */

		function onKey(event) {
			if (!V || !V.node || document.querySelector('.msh-sb-overlay, .msh-sb-preview, .media-modal')) {
				return;
			}
			const typing = event.target.matches && event.target.matches('input:not([type="color"]):not([type="checkbox"]), textarea, select, [contenteditable="true"]');
			if ('Escape' === event.key) {
				if (V.see) {
					see(false);
				} else {
					post('leave');
					home(true);
				}
			} else if ((event.metaKey || event.ctrlKey) && 'z' === event.key.toLowerCase() && !typing) {
				event.preventDefault();
				X.travel(event.shiftKey ? 1 : -1);
			}
		}

		function onSaved() {
			count();
			if (V && 'review' === V.tab) {
				drawPanel();
			}
		}

		async function open(root) {
			close();
			const page = S.page && details().page_list.some((p) => p.slug === S.page) ? S.page : frontPage();
			V = { page, device: window.innerWidth < 700 ? 'mobile' : 'desktop', anchor: null, tab: 'home', sel: null, see: false, scale: 1, frame: null, next: null };
			const mine = V;
			try {
				await refreshUrl();
			} catch (e) {
				if (V === mine) {
					V = null;
				}
				toast(e.message, 'error');
				X.setMode('form', true);
				return;
			}
			if (V !== mine) {
				return;
			}
			V.scaler = el('div', { class: 'msh-pe-scaler' });
			V.stage = el('div', { class: 'msh-pe-stage' }, V.scaler);
			V.address = el('span', {});
			V.panel = el('aside', { class: 'msh-pe-panel', tabindex: '-1' });
			V.tiles = el('div', { class: 'msh-pe-tiles' });
			V.line = el('i', { class: 'msh-pe-line' });
			V.sheet = el('div', { class: 'msh-pe-sheet' }, V.tiles, V.line);
			V.rail = el('nav', { class: 'msh-pe-rail', 'aria-label': __('Sections of this page', 'my-site-hand') }, V.sheet,
				el('button', { type: 'button', class: 'msh-pe-plus', onclick: () => addAt(layoutOf(V.page).length) }, __('Add a section', 'my-site-hand')));
			V.hand = el('div', { class: 'msh-pe-hand', 'aria-hidden': 'true' }, el('img', { src: D.imagesUrl + 'hand-grip.webp', alt: '', width: 620, height: 310 }));
			V.node = el('div', { class: 'msh-pe', 'aria-label': __('Website editor', 'my-site-hand'), role: 'region' },
				toolbar(),
				el('div', { class: 'msh-pe-progress' }),
				V.rail,
				el('div', { class: 'msh-pe-window' },
					el('div', { class: 'msh-pe-address' }, el('b', {}, __('Private', 'my-site-hand')), V.address),
					V.stage),
				V.panel,
				V.hand);
			V.tiles.addEventListener('pointerdown', dragStart);
			V.tiles.addEventListener('pointermove', dragMove);
			V.tiles.addEventListener('pointerup', dragEnd);
			V.tiles.addEventListener('pointercancel', dragEnd);
			V.tiles.addEventListener('click', (e) => {
				const tile = e.target.closest('[data-tile]');
				if (tile && !(Date.now() - V.dragged < 300)) {
					select(tile.dataset.tile);
				}
			});
			listPages();
			drawPanel();
			root.replaceChildren(V.node);
			document.documentElement.classList.add('msh-pe-open');
			window.addEventListener('message', onMessage);
			document.addEventListener('keydown', onKey);
			document.addEventListener('msh-sb:saved', onSaved);
			V.resize = new ResizeObserver(fit);
			V.resize.observe(V.stage);
			X.setStatus(S.status);
			load(page);
		}

		function close() {
			if (!V) {
				return;
			}
			S.page = V.page;
			clearTimeout(V.stale);
			clearTimeout(V.leaving);
			clearTimeout(V.miniTimer);
			if (V.next) {
				clearTimeout(V.next.timer);
			}
			if (V.resize) {
				V.resize.disconnect();
			}
			V = null;
			document.documentElement.classList.remove('msh-pe-open');
			window.removeEventListener('message', onMessage);
			document.removeEventListener('keydown', onKey);
			document.removeEventListener('msh-sb:saved', onSaved);
		}

		/** The sections or design changed: show the page again, same place. */
		function reload(where) {
			if (!V || !V.node) {
				return;
			}
			clearTimeout(V.stale);
			const options = Object.assign({}, where);
			let page = options.page || V.page;
			delete options.page;
			if (!details().page_list.some((p) => p.slug === page)) {
				page = frontPage();
			}
			if (page !== V.page) {
				V.sel = null;
				V.tab = 'pages' === V.tab ? 'pages' : 'home';
				V.map = null;
			}
			if (V.goToNew) {
				const added = layoutOf(V.page).find((e) => !V.goToNew.includes(e.id));
				options.section = added ? V.page + '/' + added.id : undefined;
				options.choose = !!added;
			} else if (V.goTo) {
				options.section = V.goTo;
			}
			V.goTo = null;
			V.goToNew = null;
			listPages();
			load(page, options);
			drawPanel();
		}

		/** Go to a page from the panel. */
		function show(page) {
			if (page !== V.page) {
				goTo(page);
			}
		}

		/** A change is on its way: say so from the first click. */
		function busy(on) {
			if (V && V.node && (on || !V.next)) {
				V.node.classList.toggle('is-loading', on);
			}
		}

		return { open, close, reload, busy, sync, stale, show, count, review: () => V && openPanel('review'), refreshField: (id) => V && V.node && refreshField(id), isOpen: () => !!V };
	};
})();
