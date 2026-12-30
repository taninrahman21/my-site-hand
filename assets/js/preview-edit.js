/**
 * Editing on the page: runs inside the editor's private preview frame.
 *
 * It turns marked text into editable text, offers controls on pictures and
 * sections, and reports every change to the editor around it, which does the
 * saving. It never talks to the server. Loaded only for the owner, only
 * inside the editor, never on the public site.
 */
(function () {
	'use strict';

	const E = window.mysitehandEdit;
	const Rich = window.mysitehandRichText;
	if (!E || !Rich || window.parent === window) {
		return;
	}

	const TEXT_TAGS = 'h1,h2,h3,h4,h5,h6,p,a,summary,cite,li,figcaption,blockquote';
	const BLUE = '#1b4fd8';
	const PINK = '#ff9cc4';
	const INK = '#0c1426';

	let T = {};
	let slots = {};
	let sections = {};
	let ready = false;
	let active = null;
	let picture = null;
	let piece = null;
	let hoverItem = null;
	let types = {};
	let hovered = null;
	let hoverSection = null;
	let bar = null;
	let chosenSection = null;
	let small = false;

	const from = new URL(window.location.href).searchParams.get('msh_edit');
	const send = (type, data) => window.parent.postMessage(Object.assign({ msh: type, from }, data || {}), E.origin);
	const all = (id) => document.querySelectorAll('[data-msh-slot="' + CSS.escape(id) + '"]');
	const info = (id) => slots[id] || { label: '', type: 'text' };
	const isRich = (id) => 'richtext' === info(id).type;
	const textOf = (node) => node.textContent.replace(/\u00a0/g, ' ');
	const read = (node) => (isRich(node.dataset.mshSlot) ? Rich.serialize(node) : textOf(node).replace(/\s*\n\s*/g, ' '));

	function write(node, value) {
		if (isRich(node.dataset.mshSlot)) {
			node.replaceChildren(...Rich.cleanNodes(value));
		} else {
			node.textContent = value;
		}
	}

	function el(tag, attrs, ...children) {
		const node = document.createElement(tag);
		Object.entries(attrs || {}).forEach(([key, value]) => {
			if (null === value || undefined === value || false === value) {
				return;
			}
			if (key.startsWith('on')) {
				node.addEventListener(key.slice(2), value);
			} else {
				node.setAttribute(key, true === value ? '' : value);
			}
		});
		node.append(...children.flat().filter((c) => null !== c && undefined !== c && false !== c));
		return node;
	}

	/* ------------------------------------------------------------------ */
	/* Overlay: a shadow root, so the site's styles cannot reach it        */
	/* ------------------------------------------------------------------ */

	const host = document.createElement('div');
	host.id = 'msh-edit-layer';
	host.style.cssText = 'all:initial;position:fixed;inset:0;z-index:2147483000;pointer-events:none';
	host.style.setProperty('--z', 1);
	const shadow = host.attachShadow({ mode: 'open' });
	shadow.append(el('style', {}, `
		*{box-sizing:border-box}
		.box{position:fixed;display:none;border-radius:4px;pointer-events:none}
		.hover{outline:calc(2px*var(--z)) dashed ${BLUE};outline-offset:4px;box-shadow:0 0 0 4px #ffffff66}
		.pick{outline:calc(3px*var(--z)) solid ${BLUE};outline-offset:3px;box-shadow:0 0 0 3px #ffffffd0}
		.pic.hover,.pic.pick{outline-offset:calc(-3px*var(--z));box-shadow:inset 0 0 0 6px #ffffffb0}
		.sec{outline:calc(2px*var(--z)) solid ${BLUE};outline-offset:calc(-2px*var(--z))}
		.own{border-radius:0;box-shadow:inset 0 0 0 calc(4px*var(--z)) ${PINK},inset 0 0 0 calc(6px*var(--z)) ${INK}}
		.card{outline:calc(2px*var(--z)) dotted ${BLUE};outline-offset:5px;box-shadow:0 0 0 5px #ffffff70}
		.tag{position:absolute;left:50%;bottom:16px;translate:-50% 0;background:${INK};color:#fff;border-radius:.6em;padding:.6em 1em;font:600 calc(14px*var(--z))/1.2 system-ui,sans-serif;white-space:nowrap}
		.tag:empty{display:none}
		.bar{position:fixed;display:none;width:max-content;pointer-events:auto;align-items:center;gap:.15em;flex-wrap:wrap;max-width:calc(100vw - 16px);padding:.3em;border-radius:.8em;background:${INK};color:#fff;font:500 calc(14px*var(--z))/1.3 system-ui,-apple-system,"Segoe UI",sans-serif;box-shadow:0 0 0 1px #ffffff40}
		.bar.on{display:flex}
		.bar p{margin:0;padding:0 .7em;max-width:18em}
		.count{padding:0 .6em;color:#b5c0d6;font-variant-numeric:tabular-nums}
		.count.full{color:#ffc27a;font-weight:700}
		button{all:unset;box-sizing:border-box;display:inline-flex;align-items:center;justify-content:center;min-width:2.7em;min-height:2.7em;padding:0 .8em;border-radius:.6em;cursor:pointer;font:600 1em/1.2 system-ui,-apple-system,"Segoe UI",sans-serif;color:#fff}
		button:hover{background:#2a3658}
		button:focus-visible,input:focus-visible{outline:calc(2px*var(--z)) solid #9db6ff;outline-offset:1px}
		button.main{background:${PINK};color:${INK}}
		button.main:hover{background:#ffb3d1}
		button[disabled]{opacity:.35;cursor:default;background:none}
		button svg{width:1.3em;height:1.3em;display:block}
		label{display:flex;flex-direction:column;gap:.3em;flex:1 1 100%;padding:.4em .6em .6em;color:#b5c0d6;font-size:.95em}
		input{all:unset;box-sizing:border-box;width:100%;min-width:17em;min-height:2.6em;padding:0 .7em;border-radius:.5em;background:#fff;color:${INK};font:400 1.1em/1.3 system-ui,sans-serif}
		@media (pointer:coarse){button{min-width:44px;min-height:44px}}
	`));

	const hoverTag = el('span', { class: 'tag' });
	const hoverBox = el('div', { class: 'box hover' }, hoverTag);
	const pickBox = el('div', { class: 'box pick' });
	const sectionBox = el('div', { class: 'box sec' });
	const itemBar = el('div', { class: 'bar', role: 'toolbar' });
	const sectionBar = el('div', { class: 'bar', role: 'toolbar' });
	const ownBox = el('div', { class: 'box own' });
	const cardBox = el('div', { class: 'box card' });
	const cardBar = el('div', { class: 'bar', role: 'toolbar' });
	shadow.append(sectionBox, ownBox, cardBox, hoverBox, pickBox, sectionBar, cardBar, itemBar);

	// Using a bar must not take the cursor out of the text being edited.
	shadow.addEventListener('mousedown', (e) => {
		if (!e.target.closest('input')) {
			e.preventDefault();
		}
	});

	const icon = (path) => {
		const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
		svg.setAttribute('viewBox', '0 0 24 24');
		svg.setAttribute('aria-hidden', 'true');
		const p = document.createElementNS('http://www.w3.org/2000/svg', 'path');
		p.setAttribute('d', path);
		p.setAttribute('fill', 'none');
		p.setAttribute('stroke', 'currentColor');
		p.setAttribute('stroke-width', '2');
		p.setAttribute('stroke-linecap', 'round');
		p.setAttribute('stroke-linejoin', 'round');
		svg.append(p);
		return svg;
	};
	const BIN = 'M5 7h14M10 7V4h4v3M7 7l1 13h8l1-13';
	const COPY = 'M9 9h11v11H9zM5 15H4V4h11v1';
	const HIDE = 'M3 3l18 18M10.600 6.200A9.600 9.600 0 0 1 12 6c5 0 8.500 4 9.500 6a13 13 0 0 1-2.600 3.300M6.600 7.600A13 13 0 0 0 2.500 12c1 2 4.500 6 9.500 6a9.300 9.300 0 0 0 4.200-1';
	const button = (label, run, options) => el('button', {
		type: 'button',
		class: (options && options.main) ? 'main' : null,
		disabled: options && options.disabled,
		title: options && options.icon ? label : null,
		'aria-label': options && options.icon ? label : null,
		onclick: run,
	}, options && options.icon ? icon(options.icon) : label);

	/* ------------------------------------------------------------------ */
	/* Pieces, cards and what can be done with them                       */
	/* ------------------------------------------------------------------ */

	const sectionOf = (node) => {
		const section = node.closest('[data-msh-section]');
		return section ? section.dataset.mshSection : '';
	};
	const op = (action, node, block) => () => {
		const section = sectionOf(node);
		leave();
		send('op', { do: action, section, block });
	};

	/** Where the button or link around something goes, if that can be changed. */
	const linkOf = (node) => {
		const link = node.closest('a[data-msh-link]');
		return link && slots[link.dataset.mshLink] ? link.dataset.mshLink : null;
	};

	/** The section whose choices are open beside the page. */
	function mark(id) {
		chosenSection = id || null;
	}

	/** Link, add and remove, for whatever is being edited. */
	function pieceButtons(node) {
		const link = linkOf(node);
		const under = node.closest('[data-msh-a]');
		const gone = node.closest('[data-msh-b]');
		return [
			link ? button(T.changeLink, () => send('link', { slot: link })) : null,
			under ? button(T.addBelow, () => {
				const section = sectionOf(node);
				const block = under.dataset.mshA;
				leave();
				send('add', { section, block });
			}, { icon: 'M12 5v14M5 12h14' }) : null,
			gone ? button(T.removeThis, op('remove', node, gone.dataset.mshB), { icon: BIN }) : null,
		];
	}

	/** A video, map, form, gallery, icon or line: its settings open in the editor. */
	function pickPiece(node) {
		leave();
		piece = node;
		bar = 'piece';
		const type = node.dataset.mshEl || 'divider';
		const ids = (node.dataset.mshSlots || '').split(' ').filter(Boolean);
		itemBar.setAttribute('aria-label', types[type] || T.divider);
		itemBar.replaceChildren(...[
			el('p', {}, types[type] || T.divider),
			ids.length ? button(T.change, () => send('element', { type, slots: ids }), { main: true }) : null,
			...pieceButtons(node),
			button(T.done, () => leave()),
		].filter(Boolean));
		send('focus', {});
	}

	function pieceAt(target, x, y) {
		const found = target.closest('[data-msh-el]');
		if (found) {
			return found;
		}
		// A line is too thin to hit exactly.
		for (const by of [0, -6, 6]) {
			const near = document.elementFromPoint(x, y + by);
			const line = near && near.closest('hr[data-msh-b]');
			if (line) {
				return line;
			}
		}
		return null;
	}

	/** The card, question or button under the pointer. */
	function showItem(node) {
		if (node === hoverItem) {
			return;
		}
		hoverItem = node;
		if (!node) {
			cardBar.replaceChildren();
			return;
		}
		const [at, place, count] = node.dataset.mshI.split('|');
		const next = node.nextElementSibling || node.previousElementSibling;
		const a = node.getBoundingClientRect();
		const b = next ? next.getBoundingClientRect() : a;
		const down = Math.abs(a.top - b.top) > Math.abs(a.left - b.left);
		const name = node.matches('.wp-block-button') ? T.button : node.matches('details') ? T.question : T.card;
		cardBar.setAttribute('aria-label', name);
		cardBar.replaceChildren(
			el('p', {}, name),
			button(T.earlier, op('left', node, at), { icon: down ? 'M12 19V5M6 11l6-6 6 6' : 'M19 12H5M11 6l-6 6 6 6', disabled: 0 === Number(place) }),
			button(T.later, op('right', node, at), { icon: down ? 'M12 5v14M6 13l6 6 6-6' : 'M5 12h14M13 6l6 6-6 6', disabled: Number(place) >= Number(count) - 1 }),
			button(T.duplicate, op('copy-item', node, at), { icon: COPY }),
			button(T.remove, op('remove-item', node, at), { icon: BIN }));
	}

	/** How much of a list of rectangles a bar would hide. */
	const hides = (rects, left, top, w, h) => rects.reduce((sum, r) => sum + Math.max(0, Math.min(left + w, r.right) - Math.max(left, r.left)) * Math.max(0, Math.min(top + h, r.bottom) - Math.max(top, r.top)), 0);

	/** The lines of words inside an element, as they lie on the screen. */
	function wordsIn(root) {
		const words = [];
		root.querySelectorAll('[data-msh-slot]').forEach((node) => {
			const range = document.createRange();
			range.selectNodeContents(node);
			words.push(...range.getClientRects());
		});
		return words;
	}

	/**
	 * Where a card's bar goes, from the card's corner: under the card if that
	 * is free, otherwise where it hides the fewest words. In a tight list the
	 * place under a card belongs to the next one.
	 */
	let spotFor = null;
	function cardSpot(c) {
		const w = cardBar.offsetWidth;
		const h = cardBar.offsetHeight;
		const key = [Math.round(c.width), Math.round(c.height), w, window.innerWidth].join();
		// Looked at again now and then: an answer below may have opened.
		const same = spotFor && spotFor.item === hoverItem && spotFor.key === key;
		if (same && Date.now() - spotFor.time < 200) {
			return spotFor.at;
		}
		const words = wordsIn(hoverItem.closest('[data-msh-section]') || document.body);
		if (sectionBar.classList.contains('on')) {
			words.push(sectionBar.getBoundingClientRect());
		}
		const middle = (c.height - h) / 2;
		const spots = [
			[(c.width - w) / 2, c.height + 7],
			[c.width - w, c.height + 7],
			[0, c.height + 7],
			[c.width + 7, middle],
			[-w - 7, middle],
			[c.width - w - 6, middle],
			[c.width - w - 6, c.height - h - 6],
			[c.width - w - 6, 6],
			[(c.width - w) / 2, middle],
			[(c.width - w) / 2, -h - 7],
		];
		// Any gap between the words of a row will do, from the right.
		for (let x = c.width - w - 6; x > 0; x -= 24) {
			spots.push([x, middle], [x, c.height + 7]);
		}
		if (same) {
			spots.unshift(spotFor.at);
		}
		let best = spots[0];
		let least = Infinity;
		spots.forEach((spot) => {
			const left = c.left + spot[0];
			const top = c.top + spot[1];
			if (left < 4 || left + w > window.innerWidth - 4) {
				return;
			}
			const hidden = hides(words, left, top, w, h);
			if (hidden < least) {
				least = hidden;
				best = spot;
			}
		});
		spotFor = { item: hoverItem, key, at: best, time: Date.now() };
		return best;
	}

	/**
	 * Where a section's bar goes: its top right corner, or the first other
	 * place on its edges that hides fewer words. Every place touches the
	 * section, so the pointer can reach the bar without leaving it.
	 */
	let sectionSpotFor = null;
	function sectionSpot(s, top) {
		const w = sectionBar.offsetWidth;
		const h = sectionBar.offsetHeight;
		const spots = [];
		[top, s.top - h + 8, s.bottom - h - 4, s.bottom - 8].forEach((y) => {
			[s.right - w - 14, (s.left + s.right - w) / 2, s.left + 14].forEach((x) => spots.push([x, y]));
		});
		const key = [hoverSection, w, window.innerWidth].join();
		const same = sectionSpotFor && sectionSpotFor.key === key;
		if (same && Date.now() - sectionSpotFor.time < 200) {
			return spots[sectionSpotFor.at];
		}
		const words = wordsIn(document);
		const header = document.querySelector('[data-msh-section="site/header"]');
		if (header) {
			words.push(header.getBoundingClientRect());
		}
		// Nor over the words being edited and their bar.
		[[itemBar, itemBar.classList.contains('on')], [active, active]].forEach(([node, on]) => {
			if (on) {
				words.push(node.getBoundingClientRect());
			}
		});
		const cost = (i) => {
			const [x, y] = spots[i];
			return i && (y < 8 || y + h > window.innerHeight - 8) ? Infinity : hides(words, x, y, w, h);
		};
		// The bar stays where it is unless another place is better.
		let best = same ? sectionSpotFor.at : 0;
		let least = cost(best);
		spots.forEach((spot, i) => {
			const hidden = cost(i);
			if (hidden < least) {
				least = hidden;
				best = i;
			}
		});
		sectionSpotFor = { key, at: best, time: Date.now() };
		return spots[best];
	}

	/** On the way from a card to its bar, the pointer may leave the card. */
	function nearItem(x, y) {
		return hoverItem && hoverItem.isConnected && [hoverItem, cardBar].some((n) => {
			const r = n.getBoundingClientRect();
			return r.width && x > r.left - 8 && x < r.right + 8 && y > r.top - 8 && y < r.bottom + 8;
		});
	}

	/* ------------------------------------------------------------------ */
	/* Text                                                               */
	/* ------------------------------------------------------------------ */

	function selectionLength() {
		const sel = window.getSelection();
		return sel.rangeCount && active && active.contains(sel.anchorNode) ? sel.toString().length : 0;
	}

	function room() {
		const max = active ? info(active.dataset.mshSlot).max || 0 : 0;
		return max ? max - (textOf(active).length - selectionLength()) : Infinity;
	}

	function updateCount() {
		const node = itemBar.querySelector('.count');
		const max = active && info(active.dataset.mshSlot).max;
		if (node && max) {
			const length = textOf(active).length;
			node.textContent = length + ' / ' + max;
			node.classList.toggle('full', length >= max);
		}
	}

	function textChanged() {
		const id = active.dataset.mshSlot;
		const value = read(active);
		if (!info(id).edited) {
			info(id).edited = true;
			if ('text' === bar) {
				textBar();
			}
		}
		all(id).forEach((other) => other !== active && write(other, value));
		updateCount();
		send('input', { slot: id, value });
	}

	function textBar() {
		const id = active.dataset.mshSlot;
		const slot = info(id);
		const rich = isRich(id);
		const run = (command, value) => {
			document.execCommand(command, false, value);
			textChanged();
		};
		bar = 'text';
		itemBar.setAttribute('aria-label', slot.label);
		itemBar.replaceChildren(...[
			slot.max ? el('span', { class: 'count' }) : null,
			rich ? button(T.bold, () => run('bold'), { icon: 'M7 5h6a3.5 3.5 0 0 1 0 7H7zM7 12h7a3.5 3.5 0 0 1 0 7H7z' }) : null,
			rich ? button(T.italic, () => run('italic'), { icon: 'M10 5h8M6 19h8M14 5l-4 14' }) : null,
			rich ? button(T.link, linkBar, { icon: 'M10 14a4 4 0 0 0 6 .5l3-3a4 4 0 0 0-5.700-5.700l-1.500 1.500M14 10a4 4 0 0 0-6-.5l-3 3a4 4 0 0 0 5.700 5.700l1.500-1.500' }) : null,
			// With room for the side, this is there.
			slot.edited && small ? button(T.original, () => send('reset', { slot: id })) : null,
			...pieceButtons(active),
			button(T.done, () => leave(), { main: true }),
		].filter(Boolean));
		updateCount();
	}

	function linkBar() {
		const sel = window.getSelection();
		if (!sel.rangeCount || !active.contains(sel.anchorNode)) {
			return;
		}
		const range = sel.getRangeAt(0).cloneRange();
		const node = active;
		const current = (1 === sel.anchorNode.nodeType ? sel.anchorNode : sel.anchorNode.parentElement).closest('a');
		const inside = current && node.contains(current) ? current : null;
		if (range.collapsed && inside) {
			range.selectNodeContents(inside);
		}
		const input = el('input', { type: 'url', placeholder: 'https://', 'aria-label': T.linkAddress });
		input.value = inside ? inside.getAttribute('href') : '';
		const back = (command, value) => {
			node.focus();
			sel.removeAllRanges();
			sel.addRange(range);
			if (command) {
				document.execCommand(command, false, value);
				textChanged();
			}
			textBar();
		};
		const add = () => {
			let url = input.value.trim();
			if (/^[^\s@/:]+@[^\s@]+\.[^\s@]+$/.test(url)) {
				url = 'mailto:' + url;
			} else if (url && !/^(https?:\/\/|mailto:|tel:|\/)/i.test(url)) {
				url = 'https://' + url;
			}
			if (!url || /\s/.test(url)) {
				input.focus();
				return;
			}
			back('createLink', url);
		};
		input.addEventListener('keydown', (e) => {
			if ('Enter' === e.key) {
				e.preventDefault();
				add();
			} else if ('Escape' === e.key) {
				e.stopPropagation();
				back();
			}
		});
		if (range.collapsed) {
			itemBar.replaceChildren(el('p', {}, T.selectFirst), button(T.back, () => back(), { main: true }));
			return;
		}
		bar = 'link';
		itemBar.replaceChildren(...[
			el('label', {}, T.linkAddress, input),
			button(T.useLink, add, { main: true }),
			inside ? button(T.removeLink, () => back('unlink')) : null,
			button(T.back, () => back()),
		].filter(Boolean));
		input.focus();
	}

	function enter(node) {
		if (active === node) {
			return;
		}
		leave(true);
		active = node;
		const details = node.closest('details');
		if (details) {
			details.open = true;
		}
		textBar();
		showItem(node.closest('[data-msh-i]'));
		mark(null);
		send('focus', { kind: 'text', slot: node.dataset.mshSlot, section: sectionOf(node), link: linkOf(node) });
	}

	function leave(keepFocus) {
		const node = active;
		active = null;
		picture = null;
		piece = null;
		bar = null;
		itemBar.replaceChildren();
		if (!node) {
			return;
		}
		const id = node.dataset.mshSlot;
		if (!keepFocus && document.activeElement === node) {
			node.blur();
		}
		// Clearing a text brings its original back, as it does in the form.
		if ('' === textOf(node).trim()) {
			send('reset', { slot: id });
		} else if (isRich(id)) {
			write(node, read(node));
		}
		send('blur', { slot: id });
	}

	function makeEditable(node) {
		const slot = info(node.dataset.mshSlot);
		if (!slots[node.dataset.mshSlot]) {
			return;
		}
		if (isRich(node.dataset.mshSlot)) {
			node.contentEditable = 'true';
		} else {
			try {
				node.contentEditable = 'plaintext-only';
			} catch (e) {
				node.contentEditable = 'true';
			}
		}
		node.setAttribute('role', 'textbox');
		node.setAttribute('aria-label', slot.label);
		node.spellcheck = true;
	}

	/* ------------------------------------------------------------------ */
	/* Pictures                                                           */
	/* ------------------------------------------------------------------ */

	/** One or more pictures lying on top of each other, such as day and night. */
	function pickPictures(images) {
		leave();
		picture = images[0];
		bar = 'picture';
		mark(null);
		send('focus', { kind: 'picture', slots: images.map((img) => img.dataset.mshImage), alt: picture.dataset.mshAlt, section: sectionOf(picture), link: linkOf(picture) });
		const many = images.length > 1;
		const alt = picture.dataset.mshAlt;
		const rows = images.map((img) => button(many ? info(img.dataset.mshImage).label : T.changePhoto, () => send('image', { slot: img.dataset.mshImage }), { main: true }));
		const input = alt && !many ? el('input', { type: 'text', maxlength: info(alt).max || 160 }) : null;
		if (input) {
			input.value = picture.alt;
			input.addEventListener('input', () => {
				document.querySelectorAll('img[data-msh-alt="' + CSS.escape(alt) + '"]').forEach((img) => (img.alt = input.value));
				send('input', { slot: alt, value: input.value });
			});
			input.addEventListener('keydown', (e) => 'Enter' === e.key && leave());
		}
		itemBar.setAttribute('aria-label', info(picture.dataset.mshImage).label);
		itemBar.replaceChildren(...[
			many ? el('p', {}, T.whichPhoto) : null,
			...rows,
			!many && small && info(picture.dataset.mshImage).edited ? button(T.originalPhoto, () => send('reset', { slot: picture.dataset.mshImage })) : null,
			...pieceButtons(picture),
			button(T.done, () => leave()),
			input && small ? el('label', {}, T.describe, input) : null,
		].filter(Boolean));
		const first = itemBar.querySelector('button');
		if (first && first.focus) {
			first.focus({ preventScroll: true });
		}
	}

	/* ------------------------------------------------------------------ */
	/* Sections                                                           */
	/* ------------------------------------------------------------------ */

	/** Sections are marked by comments, so the page's own layout is untouched. */
	function findSections() {
		const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_COMMENT);
		const marks = [];
		while (walker.nextNode()) {
			const m = /^\s*msh:section (\S+)\s*$/.exec(walker.currentNode.data);
			if (m) {
				marks.push([walker.currentNode, m[1]]);
			}
		}
		marks.forEach(([node, id]) => {
			let next = node.nextSibling;
			while (next && !(8 === next.nodeType && /^\s*msh:section /.test(next.data))) {
				if (1 === next.nodeType) {
					next.dataset.mshSection = id;
				}
				next = next.nextSibling;
			}
		});
		['header', 'footer'].forEach((part) => {
			const node = document.querySelector('.wp-site-blocks > ' + part);
			if (node) {
				node.dataset.mshSection = 'site/' + part;
			}
		});
	}

	function sectionNodes(id) {
		return [...document.querySelectorAll('[data-msh-section="' + CSS.escape(id) + '"]')];
	}

	function sectionRect(id) {
		const rects = sectionNodes(id).map((n) => n.getBoundingClientRect()).filter((r) => r.height);
		if (!rects.length) {
			return null;
		}
		const top = Math.min(...rects.map((r) => r.top));
		const left = Math.min(...rects.map((r) => r.left));
		return {
			top, left,
			bottom: Math.max(...rects.map((r) => r.bottom)),
			right: Math.max(...rects.map((r) => r.right)),
		};
	}

	function showSection(id) {
		if (id === hoverSection) {
			return;
		}
		hoverSection = id;
		const s = id && sections[id];
		if (!s) {
			hoverSection = null;
			sectionBar.replaceChildren();
			return;
		}
		const act = (action) => () => send('section', { section: id, action });
		sectionBar.setAttribute('aria-label', s.label);
		sectionBar.replaceChildren(...[
			button(s.label, act('details')),
			s.movable ? button(T.up, act('up'), { icon: 'M12 19V5M6 11l6-6 6 6', disabled: s.first }) : null,
			s.movable ? button(T.down, act('down'), { icon: 'M12 5v14M6 13l6 6 6-6', disabled: s.last }) : null,
			s.movable ? button(T.add, act('add'), { icon: 'M12 5v14M5 12h14' }) : null,
			s.movable ? button(T.duplicate, act('duplicate'), { icon: COPY }) : null,
			s.movable ? button(s.added ? T.remove : T.hide, act(s.added ? 'remove' : 'hide'), { icon: s.added ? BIN : HIDE }) : null,
		].filter(Boolean));
	}

	/* ------------------------------------------------------------------ */
	/* Finding what is under the pointer                                  */
	/* ------------------------------------------------------------------ */

	function slotFrom(target) {
		if (!target || !target.closest) {
			return null;
		}
		const direct = target.closest('[data-msh-slot]');
		if (direct) {
			return slots[direct.dataset.mshSlot] ? direct : null;
		}
		// The padding of a button, or the empty end of a line.
		const block = target.closest(TEXT_TAGS);
		const inside = block ? block.querySelectorAll('[data-msh-slot]') : [];
		return 1 === inside.length && slots[inside[0].dataset.mshSlot] ? inside[0] : null;
	}

	function picturesAt(x, y) {
		// An open phone menu lies over the page.
		const top = document.elementFromPoint(x, y);
		if (top && top.closest('.is-menu-open')) {
			return [];
		}
		const found = document.elementsFromPoint(x, y).filter((n) => n.matches('img[data-msh-image]') && slots[n.dataset.mshImage]);
		// Cards can lie on top of each other: only the one in front counts.
		const card = found[0] && found[0].closest('[data-msh-i]');
		return card ? found.filter((n) => card.contains(n)) : found;
	}

	document.addEventListener('mousemove', (e) => {
		if (!ready || e.target === host) {
			return;
		}
		const slot = slotFrom(e.target);
		const target = e.target.closest ? e.target : document.body;
		hovered = slot || picturesAt(e.clientX, e.clientY)[0] || pieceAt(target, e.clientX, e.clientY);
		const item = target.closest('[data-msh-i]');
		if (item || !nearItem(e.clientX, e.clientY)) {
			showItem(item);
		}
		if (hovered === active || (hovered && (hovered === picture || hovered === piece))) {
			hovered = null;
		}
		hoverTag.textContent = hovered && hovered.matches('img') ? T.changePhoto : '';
		const section = e.target.closest && e.target.closest('[data-msh-section]');
		showSection(section ? section.dataset.mshSection : null);
	}, { passive: true });
	document.documentElement.addEventListener('mouseleave', () => {
		hovered = null;
	});

	document.addEventListener('mousedown', (e) => {
		if (!ready || e.target === host || e.button) {
			return;
		}
		const slot = slotFrom(e.target);
		if (slot && !slot.contains(e.target)) {
			// Clicked beside the words: put the cursor at their end.
			e.preventDefault();
			window.focus();
			slot.focus({ preventScroll: true });
			const range = document.createRange();
			range.selectNodeContents(slot);
			range.collapse(false);
			window.getSelection().removeAllRanges();
			window.getSelection().addRange(range);
		} else if (!slot && (active || picture || piece)) {
			leave();
		}
	}, true);

	/** A click always starts editing, even when the browser did not move the cursor. */
	function ensureFocus(slot, e) {
		if (document.hasFocus() && document.activeElement === slot && active === slot) {
			return;
		}
		window.focus();
		slot.focus({ preventScroll: true });
		const at = document.caretPositionFromPoint && document.caretPositionFromPoint(e.clientX, e.clientY);
		if (at && slot.contains(at.offsetNode)) {
			window.getSelection().collapse(at.offsetNode, at.offset);
		}
		enter(slot);
	}

	document.addEventListener('click', (e) => {
		if (!ready || e.target === host) {
			return;
		}
		const link = e.target.closest && e.target.closest('a[href]');
		const slot = slotFrom(e.target);
		if (slot) {
			e.preventDefault();
			ensureFocus(slot, e);
			return;
		}
		if (link) {
			e.preventDefault();
		}
		// Menu links have no text of their own to edit, so they open the page.
		if (link && link.closest('.wp-block-navigation, .wp-block-site-title')) {
			const url = new URL(link.href, window.location.href);
			if (url.searchParams.has('msh_preview')) {
				send('goto', { page: url.searchParams.get('msh_page') || '' });
			}
			return;
		}
		const images = e.target.closest('button, summary') ? [] : picturesAt(e.clientX, e.clientY);
		if (images.length) {
			e.preventDefault();
			pickPictures(images);
			return;
		}
		const found = pieceAt(e.target, e.clientX, e.clientY);
		if (found) {
			e.preventDefault();
			pickPiece(found);
			return;
		}
		// An empty spot: the section itself.
		const section = e.target.closest && !e.target.closest('summary, .wp-block-navigation__responsive-container-open, .wp-block-navigation__responsive-container-close') && e.target.closest('[data-msh-section]');
		if (section && sections[section.dataset.mshSection]) {
			send('section', { section: section.dataset.mshSection, action: 'select' });
		}
	}, true);

	document.addEventListener('submit', (e) => e.preventDefault(), true);
	document.addEventListener('dragstart', (e) => e.preventDefault(), true);
	document.addEventListener('drop', (e) => e.preventDefault(), true);

	document.addEventListener('focusin', (e) => {
		const node = e.target.closest && e.target.closest('[data-msh-slot]');
		if (ready && node && node.isContentEditable) {
			enter(node);
		}
	});
	document.addEventListener('focusout', (e) => {
		// Moving on with the Tab key. The bar and other windows keep it open.
		if (active && e.target === active && e.relatedTarget && e.relatedTarget !== host) {
			leave(true);
		}
	});

	document.addEventListener('beforeinput', (e) => {
		if (!active || !e.target.closest || e.target.closest('[data-msh-slot]') !== active) {
			return;
		}
		if (/^format/.test(e.inputType) && !isRich(active.dataset.mshSlot)) {
			e.preventDefault();
		} else if ('insertParagraph' === e.inputType || 'insertLineBreak' === e.inputType) {
			e.preventDefault();
			if (isRich(active.dataset.mshSlot) && room() > 0) {
				document.execCommand('insertHTML', false, '<br>');
			}
		} else if ('insertText' === e.inputType && e.data && room() < e.data.length) {
			e.preventDefault();
			updateCount();
		}
	});
	document.addEventListener('input', (e) => {
		if (active && e.target === active) {
			textChanged();
		}
	});
	document.addEventListener('paste', (e) => {
		if (!active || e.target === host) {
			return;
		}
		e.preventDefault();
		const text = e.clipboardData.getData('text/plain').replace(/\s+/g, ' ');
		document.execCommand('insertText', false, text.slice(0, Math.max(0, Math.min(room(), text.length))));
	});

	document.addEventListener('keydown', (e) => {
		if (!ready) {
			return;
		}
		const mod = e.metaKey || e.ctrlKey;
		const typing = active || e.target === host;
		if ('Escape' === e.key) {
			if (active || picture || piece) {
				leave();
			} else {
				send('key', { key: 'escape' });
			}
		} else if ('Enter' === e.key && active && !isRich(active.dataset.mshSlot) && !e.isComposing) {
			e.preventDefault();
			leave();
		} else if (mod && !typing && 'z' === e.key.toLowerCase()) {
			e.preventDefault();
			send('key', { key: e.shiftKey ? 'redo' : 'undo' });
		} else if (mod && 's' === e.key.toLowerCase()) {
			e.preventDefault();
		} else if (('Enter' === e.key || ' ' === e.key) && e.target.matches && e.target.matches('img[data-msh-image]')) {
			e.preventDefault();
			pickPictures([e.target]);
		} else if (('Enter' === e.key || ' ' === e.key) && e.target.matches && e.target.matches('[data-msh-el], hr[data-msh-b]')) {
			e.preventDefault();
			pickPiece(e.target);
		}
	});
	// A space typed in a question must not open or close it.
	document.addEventListener('keyup', (e) => {
		if (' ' === e.key && active && active.closest('summary')) {
			e.preventDefault();
		}
	});

	/* ------------------------------------------------------------------ */
	/* Placing the boxes and bars                                         */
	/* ------------------------------------------------------------------ */

	function place(box, node) {
		const r = node && node.isConnected ? node.getBoundingClientRect() : null;
		if (!r || !r.width || r.bottom < 0 || r.top > window.innerHeight) {
			box.style.display = 'none';
			return null;
		}
		box.style.cssText = 'display:block;left:' + r.left + 'px;top:' + r.top + 'px;width:' + r.width + 'px;height:' + r.height + 'px';
		return r;
	}

	const clamp = (n, min, max) => Math.max(min, Math.min(n, Math.max(min, max)));

	function placeBar(node, left, top) {
		node.style.left = clamp(left, 8, window.innerWidth - node.offsetWidth - 8) + 'px';
		node.style.top = clamp(top, 8, window.innerHeight - node.offsetHeight - 8) + 'px';
	}

	function draw() {
		hoverBox.classList.toggle('pic', !!hovered && hovered.matches('img'));
		place(hoverBox, hovered);
		const chosen = active || picture || piece;
		pickBox.classList.toggle('pic', !!picture);
		const r = place(pickBox, chosen);
		itemBar.classList.toggle('on', !!(chosen && bar && r));
		if (chosen && r) {
			if (picture || (piece && r.height > 160)) {
				placeBar(itemBar, r.left + r.width / 2 - itemBar.offsetWidth / 2, Math.min(r.bottom, window.innerHeight) - itemBar.offsetHeight - 16);
			} else {
				const above = r.top - itemBar.offsetHeight - 14;
				placeBar(itemBar, r.left - 4, above > 8 ? above : r.bottom + 14);
			}
		}

		const c = hoverItem ? place(cardBox, hoverItem) : null;
		if (!c) {
			cardBox.style.display = 'none';
		}
		cardBar.classList.toggle('on', !!c);
		if (c) {
			const spot = cardSpot(c);
			placeBar(cardBar, c.left + spot[0], c.top + spot[1]);
			const b = cardBar.getBoundingClientRect();
			const over = (o) => o.width && b.left < o.right && b.right > o.left && b.top < o.bottom && b.bottom > o.top;
			cardBar.style.visibility = chosen && r && (over(itemBar.getBoundingClientRect()) || (active && over(r))) ? 'hidden' : 'visible';
		}

		const own = chosenSection ? sectionRect(chosenSection) : null;
		ownBox.style.cssText = own ? 'display:block;left:' + own.left + 'px;top:' + own.top + 'px;width:' + (own.right - own.left) + 'px;height:' + (own.bottom - own.top) + 'px' : 'display:none';

		const s = hoverSection ? sectionRect(hoverSection) : null;
		sectionBox.style.display = s ? 'block' : 'none';
		sectionBar.classList.toggle('on', !!s);
		if (s) {
			sectionBox.style.cssText = 'display:block;left:' + s.left + 'px;top:' + s.top + 'px;width:' + (s.right - s.left) + 'px;height:' + (s.bottom - s.top) + 'px';
			let top = Math.max(s.top, 0) + 10;
			// The site's header can lie on top of the first picture.
			const header = document.querySelector('[data-msh-section="site/header"]');
			if (header && 'site/header' !== hoverSection) {
				const h = header.getBoundingClientRect();
				if (h.bottom > top && h.top < top + 46) {
					top = h.bottom + 6;
				}
			}
			top = Math.min(top, Math.max(s.bottom - sectionBar.offsetHeight - 4, 8));
			let left = s.right - sectionBar.offsetWidth - 14;
			if ('site/header' === hoverSection) {
				top = s.bottom + 4;
			} else {
				[left, top] = sectionSpot(s, top);
			}
			// Never lie over the bar of the text being edited.
			if (chosen && r) {
				const b = itemBar.getBoundingClientRect();
				if (b.width && top < b.bottom + 4 && top + sectionBar.offsetHeight > b.top - 4 && left < b.right + 4) {
					left = b.right + 8 + sectionBar.offsetWidth < window.innerWidth ? b.right + 8 : left;
					top = left > b.right ? top : b.bottom + 6;
				}
			}
			placeBar(sectionBar, left, top);
			// On a small screen there may be no free spot: the words come first.
			if (chosen && r) {
				const b = sectionBar.getBoundingClientRect();
				const covers = (o) => b.left < o.right && b.right > o.left && b.top < o.bottom && b.bottom > o.top;
				sectionBar.style.visibility = active && (covers(r) || covers(itemBar.getBoundingClientRect())) ? 'hidden' : 'visible';
			} else {
				sectionBar.style.visibility = 'visible';
			}
		}
		window.requestAnimationFrame(draw);
	}

	/* ------------------------------------------------------------------ */
	/* Messages from the editor                                           */
	/* ------------------------------------------------------------------ */

	/** Entrance effects are for visitors; an edit should not replay them. */
	function settle() {
		(document.getAnimations ? document.getAnimations() : []).forEach((a) => {
			if (a.timeline === document.timeline && a.effect && Infinity !== a.effect.getComputedTiming().endTime) {
				a.finish();
			}
		});
	}

	/* ------------------------------------------------------------------ */
	/* The small copy of the page beside the editor                       */
	/* ------------------------------------------------------------------ */

	/**
	 * The small copy is as tall as the whole page, so heights that follow
	 * the window are fixed first at the size of a real one.
	 */
	function fixHeights() {
		const unit = window.innerHeight / 100;
		const fix = (style) => {
			if (/\d(s|l|d)?vh\b/.test(style.cssText)) {
				style.cssText = style.cssText.replace(/(\d*\.?\d+)(?:s|l|d)?vh\b/g, (all, n) => (n * unit).toFixed(2) + 'px');
			}
		};
		const walk = (rules) => [...rules].forEach((rule) => {
			if (rule.style) {
				fix(rule.style);
			}
			if (rule.cssRules) {
				walk(rule.cssRules);
			}
		});
		[...document.styleSheets].forEach((sheet) => {
			try {
				walk(sheet.cssRules);
			} catch (e) {
				// Styles from another server cannot be read.
			}
		});
		document.querySelectorAll('[style*="vh"]').forEach((node) => fix(node.style));
	}

	function drawMini() {
		fixHeights();
		document.documentElement.style.overflow = 'hidden';
		document.querySelectorAll('img[loading="lazy"]').forEach((img) => (img.loading = 'eager'));
		settle();
		// Nothing scrolls here, so what appears on scrolling is simply there.
		(document.getAnimations ? document.getAnimations() : []).forEach((a) => a.timeline !== document.timeline && a.cancel());
		let last = '';
		const report = () => {
			const list = Object.keys(sections).map((id) => {
				const r = sectionRect(id);
				return r ? { id, top: Math.round(r.top + window.scrollY), height: Math.round(r.bottom - r.top) } : null;
			}).filter(Boolean).sort((a, b) => a.top - b.top);
			// Not the page's own height: that is never less than the frame's.
			const map = { sections: list, height: Math.max(200, ...list.map((s) => s.top + s.height)) };
			if (JSON.stringify(map) !== last) {
				last = JSON.stringify(map);
				send('map', map);
			}
		};
		new ResizeObserver(report).observe(document.body);
		window.addEventListener('load', report);
		if (document.fonts) {
			document.fonts.ready.then(report);
		}
		report();
	}

	/** The piece or card at an address. */
	function blockNode(pick) {
		const at = CSS.escape(pick.block);
		return sectionNodes(pick.section).map((n) => {
			const query = '[data-msh-b="' + at + '"],[data-msh-i^="' + at + '|"]';
			return n.matches(query) ? n : n.querySelector(query);
		}).find(Boolean) || null;
	}

	/** Show what was just added or moved, ready for its next change. */
	function choose(node, open) {
		if (!node) {
			return;
		}
		if (!open) {
			showItem(node.closest('[data-msh-i]'));
			return;
		}
		const img = node.matches('img') ? node : node.querySelector('img[data-msh-image]');
		const text = node.matches('[data-msh-slot]') ? node : node.querySelector('[data-msh-slot]');
		if (node.dataset.mshEl) {
			pickPiece(node);
			if (node.dataset.mshSlots) {
				send('element', { type: node.dataset.mshEl, slots: node.dataset.mshSlots.split(' ').filter(Boolean) });
			}
		} else if (img) {
			pickPictures([img]);
		} else if (text) {
			window.focus();
			text.focus({ preventScroll: true });
			window.getSelection().selectAllChildren(text);
			enter(text);
		} else {
			pickPiece(node);
		}
	}

	const on = {
		init(m) {
			small = !!m.small;
			on.scale(m);
			T = m.strings;
			slots = m.slots;
			sections = m.sections;
			types = m.types || {};
			// The site title and tagline are blocks of their own.
			[['.wp-block-site-title', 'site.title'], ['.wp-block-site-tagline', 'site.tagline']].forEach(([selector, id]) => {
				document.querySelectorAll(selector).forEach((node) => {
					const inner = node.querySelector('a') || node;
					if (slots[id] && !inner.querySelector('[data-msh-slot]')) {
						inner.replaceChildren(el('span', { 'data-msh-slot': id }, inner.textContent));
					}
				});
			});
			if (m.mini) {
				drawMini();
				return;
			}
			document.querySelectorAll('[data-msh-slot]').forEach(makeEditable);
			document.querySelectorAll('img[data-msh-image]').forEach((img) => {
				if (slots[img.dataset.mshImage]) {
					img.tabIndex = 0;
					img.setAttribute('role', 'button');
				}
			});
			document.querySelectorAll('[data-msh-el], hr[data-msh-b]').forEach((node) => {
				node.tabIndex = 0;
				node.setAttribute('role', 'button');
				node.setAttribute('aria-label', types[node.dataset.mshEl] || T.divider);
			});
			document.head.append(el('style', {}, '[data-msh-el]{cursor:pointer;outline-offset:-4px}[data-msh-el] *{pointer-events:none!important}hr[data-msh-b]{cursor:pointer}.msh-pe-empty{display:flex;align-items:center;justify-content:center;min-height:180px;padding:24px;border:2px dashed currentColor;border-radius:12px;opacity:.75;text-align:center;font:500 16px/1.5 system-ui,sans-serif}[data-msh-slot]{outline:0!important;cursor:text;user-select:text;-webkit-user-select:text}[data-msh-slot]:empty{display:inline-block;min-width:2ch}img[data-msh-image]{cursor:pointer;outline-offset:-4px}*::before,*::after{pointer-events:none!important}html{scroll-behavior:auto!important}'));
			document.body.append(host);
			if (m.settled) {
				settle();
			}
			const restore = () => {
				const r = m.anchor && sectionRect(m.anchor.section);
				if (m.pick && blockNode(m.pick)) {
					const b = blockNode(m.pick).getBoundingClientRect();
					if (r) {
						window.scrollBy(0, r.top - m.anchor.top);
					}
					const now = blockNode(m.pick).getBoundingClientRect();
					if (now.top < 60 || now.bottom > window.innerHeight - 60) {
						window.scrollBy(0, now.top - Math.max(80, (window.innerHeight - b.height) / 2));
					}
				} else if (m.section) {
					on.scrollTo({ section: m.section });
				} else if (r) {
					window.scrollBy(0, r.top - m.anchor.top);
				}
			};
			// Pictures above would push the page down as they arrive.
			document.querySelectorAll('img[loading="lazy"]').forEach((img) => (img.loading = 'eager'));
			restore();
			const loaded = 'complete' === document.readyState ? null : new Promise((done) => window.addEventListener('load', done, { once: true }));
			Promise.race([
				Promise.all([loaded, document.fonts ? document.fonts.ready : null]),
				new Promise((done) => setTimeout(done, 1500)),
			]).then(() => {
				restore();
				ready = true;
				draw();
				setTimeout(() => {
					send('shown');
				}, 60);
			});
		},
		pick(m) {
			choose(blockNode(m), m.open);
		},
		set(m) {
			if (!slots[m.slot]) {
				return;
			}
			slots[m.slot].edited = m.edited;
			if ('image' === slots[m.slot].type) {
				document.querySelectorAll('img[data-msh-image="' + CSS.escape(m.slot) + '"]').forEach((img) => {
					img.removeAttribute('srcset');
					img.src = m.value;
				});
				if (picture && picture.dataset.mshImage === m.slot) {
					pickPictures([picture]);
				}
				return;
			}
			// Drawn from its settings: the editor shows the page again.
			if (document.querySelector('[data-msh-slots~="' + CSS.escape(m.slot) + '"]')) {
				send('stale', { slot: m.slot });
				return;
			}
			all(m.slot).forEach((node) => {
				if ((node !== active || m.force) && read(node) !== m.value) {
					write(node, m.value);
				}
			});
			document.querySelectorAll('img[data-msh-alt="' + CSS.escape(m.slot) + '"]').forEach((img) => (img.alt = m.value));
			if (active && active.dataset.mshSlot === m.slot && 'text' === bar) {
				textBar();
			}
		},
		scrollTo(m) {
			const r = sectionRect(m.section);
			if (r) {
				window.scrollTo({ top: window.scrollY + r.top - 40, behavior: ready ? 'smooth' : 'instant' });
			}
		},
		leave: () => leave(),
		mark(m) {
			mark(m.section);
			showItem(null);
			showSection(m.section || null);
		},
		/** The page is shown smaller than it is; the tools on it are not. */
		scale(m) {
			host.style.setProperty('--z', m.scale ? 1 / m.scale : 1);
		},
	};

	window.addEventListener('message', (e) => {
		if (e.origin === E.origin && e.data && Object.prototype.hasOwnProperty.call(on, e.data.msh)) {
			on[e.data.msh](e.data);
		}
	});

	let scrollTimer = null;
	window.addEventListener('scroll', () => {
		clearTimeout(scrollTimer);
		scrollTimer = setTimeout(() => {
			const middle = document.elementFromPoint(window.innerWidth / 2, window.innerHeight / 2);
			const section = middle && middle.closest('[data-msh-section]');
			const rect = section && sectionRect(section.dataset.mshSection);
			send('scroll', { anchor: rect ? { section: section.dataset.mshSection, top: rect.top } : null });
		}, 80);
	}, { passive: true });

	findSections();
	send('ready', { page: E.page });
})();
